const defaultNotificationUrl = '/dashboard';
const defaultNotificationIcon = '/images/pwa-icon-192.png';

const notificationIcon = (value) => {
    try {
        const url = new URL(value || defaultNotificationIcon, self.location.origin);
        return url.origin === self.location.origin ? url.href : defaultNotificationIcon;
    } catch (_) {
        return defaultNotificationIcon;
    }
};

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

// Network-only: authenticated pages and business data must always pass through Laravel authorization.
self.addEventListener('fetch', (event) => {
    const requestUrl = new URL(event.request.url);
    if (event.request.method !== 'GET' || requestUrl.origin !== self.location.origin) return;
    event.respondWith(fetch(event.request).catch(() => new Response('Koneksi ke server tidak tersedia.', {
        status: 503,
        headers: { 'Content-Type': 'text/plain; charset=utf-8', 'Cache-Control': 'no-store' },
    })));
});

self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch (_) {
        payload = { body: event.data?.text() || '' };
    }

    const options = {
        body: payload.body || '',
        icon: notificationIcon(payload.icon),
        badge: notificationIcon(payload.icon),
        data: { url: payload.url || payload.data?.url || defaultNotificationUrl },
    };
    if (payload.tag) options.tag = payload.tag;
    event.waitUntil((async () => {
        await self.registration.showNotification(payload.title || payload.app_name || 'Workspace', options);
        const openWindows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const visibleWindows = openWindows.filter((client) => client.visibilityState === 'visible');
        const activeWindow = visibleWindows.find((client) => client.focused) || visibleWindows[0];
        activeWindow?.postMessage({
            type: 'workspace-web-push',
            title: payload.title || payload.app_name || 'Workspace',
            body: payload.body || '',
            url: options.data.url,
        });
        try {
            const response = await fetch('/workspace/notifications/unread-state', { credentials: 'include', cache: 'no-store' });
            if (!response.ok) return;
            const { unread_count: count } = await response.json();
            if (count > 0) await self.navigator.setAppBadge?.(count);
            else await self.navigator.clearAppBadge?.();
        } catch (_) {}
    })());
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || defaultNotificationUrl, self.location.origin);
    if (target.origin !== self.location.origin) return;

    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
        const existing = windows.find((client) => new URL(client.url).origin === self.location.origin);
        if (existing) {
            return existing.navigate(target.href).then((client) => client?.focus());
        }
        return self.clients.openWindow(target.href);
    }));
});
