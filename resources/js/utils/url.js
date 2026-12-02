const basePath = (
    document.querySelector('meta[name="app-base-path"]')?.getAttribute('content') || ''
).replace(/\/+$/, '');

export function getBasePath() {
    return basePath;
}

export function withBasePath(url) {
    if (!basePath || typeof url !== 'string') {
        return url;
    }
    if (url.startsWith('/') && !url.startsWith('//') && url !== basePath && !url.startsWith(`${basePath}/`)) {
        return `${basePath}${url}`;
    }
    return url;
}
