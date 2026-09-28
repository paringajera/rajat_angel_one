// WhatsApp CRM Service Worker for Background & Minimized Mobile Notifications

self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

// Handle notification click when browser app is minimized or backgrounded
self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const targetUrl = (event.notification.data && event.notification.data.url) 
    ? event.notification.data.url 
    : '/dashboard/crm/whatsapp';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if ('focus' in client) {
          client.focus();
          if (event.notification.data && event.notification.data.convData) {
            client.postMessage({
              type: 'SELECT_CONVERSATION',
              convData: event.notification.data.convData
            });
          }
          return;
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});

// Handle incoming background push messages (if Web Push is configured)
self.addEventListener('push', (event) => {
  if (event.data) {
    let payload = {};
    try {
      payload = event.data.json();
    } catch (e) {
      payload = { title: 'New WhatsApp Message', body: event.data.text() };
    }
    const title = payload.title || 'New WhatsApp Message';
    const options = {
      body: payload.body || 'You have received a new WhatsApp message.',
      icon: payload.icon || 'https://cdn-icons-png.flaticon.com/512/733/733585.png',
      badge: payload.badge || 'https://cdn-icons-png.flaticon.com/512/733/733585.png',
      vibrate: [200, 100, 200, 100, 200],
      data: payload.data || { url: '/dashboard/crm/whatsapp' },
      tag: payload.tag || 'wa_msg',
      renotify: true
    };
    event.waitUntil(self.registration.showNotification(title, options));
  }
});
