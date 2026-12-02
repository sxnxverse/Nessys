import { createInertiaApp, router } from '@inertiajs/svelte';
import { getBasePath, withBasePath } from './utils/url';

const basePath = getBasePath();
const mediaSelector = 'img[src^="/"], video[src^="/"], audio[src^="/"], source[src^="/"], iframe[src^="/"], a[href^="/"]';

if (basePath) {
    router.on('before', (event) => {
        const visitUrl = event.detail?.visit?.url;
        if (visitUrl && visitUrl.origin === window.location.origin) {
            const nextPath = withBasePath(visitUrl.pathname);
            if (nextPath !== visitUrl.pathname) {
                visitUrl.pathname = nextPath;
            }
        }
    });

    const originalFetch = window.fetch.bind(window);
    window.fetch = (input, init) => {
        if (typeof input === 'string') {
            return originalFetch(withBasePath(input), init);
        }
        if (input instanceof Request && input.url.startsWith(window.location.origin)) {
            const parsed = new URL(input.url);
            const nextPath = withBasePath(parsed.pathname);
            if (nextPath !== parsed.pathname) {
                parsed.pathname = nextPath;
                return originalFetch(new Request(parsed.toString(), input), init);
            }
        }
        return originalFetch(input, init);
    };

    const originalXhrOpen = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function (method, url, ...rest) {
        return originalXhrOpen.call(this, method, withBasePath(url), ...rest);
    };

    const rewriteElement = (el) => {
        const attr = el.tagName === 'A' ? 'href' : 'src';
        const val = el.getAttribute(attr);
        const next = withBasePath(val);
        if (next && next !== val) {
            el.setAttribute(attr, next);
            if (el.tagName === 'SOURCE' && el.parentElement && typeof el.parentElement.load === 'function') {
                el.parentElement.load();
            }
        }
    };

    const rewriteMediaElements = (root) => {
        if (!root || !root.querySelectorAll) {
            return;
        }
        root.querySelectorAll(mediaSelector).forEach(rewriteElement);
    };

    const observer = new MutationObserver((mutations) => {
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (node.nodeType === 1) {
                    if (node.matches?.(mediaSelector)) {
                        rewriteElement(node);
                    }
                    rewriteMediaElements(node);
                }
            }
        }
    });

    observer.observe(document.documentElement, { childList: true, subtree: true });
    document.addEventListener('DOMContentLoaded', () => rewriteMediaElements(document));
}

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.svelte', { eager: true });
        return pages[`./Pages/${name}.svelte`];
    },
});
