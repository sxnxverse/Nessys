<?php

namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileStreamService
{
    private const int STREAM_CHUNK_BYTES = 4194304; // 4 MB per range chunk when streaming via PHP

    public function streamFile(
        Request $request,
        string $fullPath,
        string $downloadName,
        ?string $mimeType = null,
        string $disposition = 'inline',
        ?string $etag = null,
    ): SymfonyResponse {
        $resolvedMime = $mimeType !== null && $mimeType !== ''
            ? $mimeType
            : 'application/octet-stream';

        $safeFilename = str_replace(['"', "\r", "\n"], '', $downloadName);
        $contentDisposition = "{$disposition}; filename=\"{$safeFilename}\"; filename*=UTF-8''".rawurlencode($downloadName);

        // On LiteSpeed Web Server, offload file delivery via X-LiteSpeed-Location so large videos/downloads
        // never hit LiteSpeed's Max Dynamic Response Body Size (413) and get native HTTP Range streaming.
        if ($this->isLiteSpeed($request)) {
            $liteSpeedLocation = $this->resolveLiteSpeedLocation($fullPath);
            if ($liteSpeedLocation !== null) {
                $headers = [
                    'X-LiteSpeed-Location' => $liteSpeedLocation,
                    'Content-Type' => $resolvedMime,
                    'Content-Disposition' => $contentDisposition,
                    'Accept-Ranges' => 'bytes',
                    'X-Content-Type-Options' => 'nosniff',
                ];

                if ($etag !== null && $etag !== '') {
                    $headers['ETag'] = '"'.$etag.'"';
                }

                return response('', 200, $headers);
            }
        }

        // For non-LiteSpeed servers streaming large inline video/audio with open-ended Range requests,
        // cap each 206 Partial Content response to 4 MB so players seek smoothly without hitting body limits.
        if (
            $disposition === 'inline'
            && $this->isStreamableMedia($resolvedMime, $downloadName)
            && $request->headers->has('Range')
        ) {
            $chunkedResponse = $this->buildChunkedRangeResponse(
                $request,
                $fullPath,
                $resolvedMime,
                $contentDisposition,
            );

            if ($chunkedResponse !== null) {
                return $chunkedResponse;
            }
        }

        if ($disposition === 'attachment') {
            $response = response()->download(
                $fullPath,
                $downloadName,
                [
                    'Content-Type' => $resolvedMime,
                    'Accept-Ranges' => 'bytes',
                ]
            );
        } else {
            $response = response()->file($fullPath, [
                'Content-Type' => $resolvedMime,
                'Content-Disposition' => $contentDisposition,
                'Accept-Ranges' => 'bytes',
            ]);
        }

        if ($etag !== null && $etag !== '') {
            $response->setEtag($etag);
        } else {
            $response->setAutoEtag();
        }

        $response->setAutoLastModified();

        return $response;
    }

    public function isLiteSpeed(Request $request): bool
    {
        $serverSoftware = strtolower((string) $request->server('SERVER_SOFTWARE', ''));

        return str_contains($serverSoftware, 'litespeed');
    }

    public function resolveLiteSpeedLocation(string $fullPath): ?string
    {
        $realFile = realpath($fullPath);
        $realPrivateFilesRoot = realpath(storage_path('app/private/files'));

        if ($realFile === false || $realPrivateFilesRoot === false) {
            return null;
        }

        $normalizedFile = str_replace('\\', '/', $realFile);
        $normalizedRoot = rtrim(str_replace('\\', '/', $realPrivateFilesRoot), '/');

        if (! str_starts_with($normalizedFile, $normalizedRoot.'/')) {
            return null;
        }

        $relativePath = substr($normalizedFile, strlen($normalizedRoot) + 1);
        $encodedSegments = array_map(
            static fn (string $segment): string => rawurlencode($segment),
            explode('/', $relativePath)
        );

        $basePath = rtrim((string) (parse_url((string) config('app.url'), PHP_URL_PATH) ?: ''), '/');

        return $basePath.'/storage/app/private/files/'.implode('/', $encodedSegments);
    }

    protected function isStreamableMedia(string $mimeType, string $filename): bool
    {
        $mime = strtolower($mimeType);
        if (str_starts_with($mime, 'video/') || str_starts_with($mime, 'audio/')) {
            return true;
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'webm', 'ogg', 'mov', 'm4v', 'mp3', 'wav', 'm4a', 'aac', 'flac'], true);
    }

    protected function buildChunkedRangeResponse(
        Request $request,
        string $fullPath,
        string $mimeType,
        string $contentDisposition,
    ): ?SymfonyResponse {
        $fileSize = @filesize($fullPath);
        if ($fileSize === false || $fileSize <= self::STREAM_CHUNK_BYTES) {
            return null;
        }

        $rangeHeader = trim((string) $request->header('Range', ''));
        if (! preg_match('/^bytes=(\d*)-(\d*)$/', $rangeHeader, $matches)) {
            return null;
        }

        $startRaw = $matches[1];
        $endRaw = $matches[2];

        if ($startRaw === '' && $endRaw === '') {
            return null;
        }

        if ($startRaw === '') {
            $suffixLength = (int) $endRaw;
            if ($suffixLength <= 0) {
                return response('', 416, ['Content-Range' => "bytes */{$fileSize}"]);
            }
            $start = max(0, $fileSize - $suffixLength);
            $end = $fileSize - 1;
        } else {
            $start = (int) $startRaw;
            $end = $endRaw !== ''
                ? min((int) $endRaw, $fileSize - 1)
                : min($start + self::STREAM_CHUNK_BYTES - 1, $fileSize - 1);
        }

        if ($start < 0 || $start >= $fileSize || $end < $start) {
            return response('', 416, ['Content-Range' => "bytes */{$fileSize}"]);
        }

        if (($end - $start + 1) > self::STREAM_CHUNK_BYTES) {
            $end = $start + self::STREAM_CHUNK_BYTES - 1;
        }

        $length = $end - $start + 1;

        return new StreamedResponse(function () use ($fullPath, $start, $length): void {
            $handle = fopen($fullPath, 'rb');
            if ($handle === false) {
                return;
            }

            try {
                fseek($handle, $start);
                $remaining = $length;
                $bufferSize = 65536;

                while ($remaining > 0 && ! feof($handle) && ! connection_aborted()) {
                    $readLength = min($bufferSize, $remaining);
                    $data = fread($handle, $readLength);
                    if ($data === false || $data === '') {
                        break;
                    }
                    echo $data;
                    flush();
                    $remaining -= strlen($data);
                }
            } finally {
                fclose($handle);
            }
        }, 206, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $contentDisposition,
            'Accept-Ranges' => 'bytes',
            'Content-Range' => "bytes {$start}-{$end}/{$fileSize}",
            'Content-Length' => (string) $length,
        ]);
    }
}
