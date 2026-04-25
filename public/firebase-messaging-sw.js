// Firebase Messaging Service Worker
// This runs in the background and receives push notifications even when the tab is closed.
// IMPORTANT: All event handlers must be registered at top level during initial evaluation.

importScripts('https://www.gstatic.com/firebasejs/10.12.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.12.0/firebase-messaging-compat.js');

// Firebase config — must be initialized immediately at top level
firebase.initializeApp({
    apiKey: "AIzaSyDUwJSpwQZNuEPUxBarmz4t7ZczA2QdHUw",
    authDomain: "ssau-lms.firebaseapp.com",
    projectId: "ssau-lms",
    storageBucket: "ssau-lms.firebasestorage.app",
    messagingSenderId: "484556991508",
    appId: "1:484556991508:web:8ea505c02dd23150354b01",
});

const messaging = firebase.messaging();

// Handle background push notifications (tab closed or not focused)
messaging.onBackgroundMessage((payload) => {
    const title = payload.notification?.title || 'New Notification';
    const options = {
        body: payload.notification?.body || '',
        icon: '/ssau_v2/public/assets/img/favicon/favicon-96x96.png',
        badge: '/ssau_v2/public/assets/img/favicon/favicon-32x32.png',
        tag: payload.data?.type || 'general',
        data: {
            click_url: payload.data?.click_url || '/',
        },
        requireInteraction: true,
    };

    self.registration.showNotification(title, options);
});

// Handle notification click — open the relevant page
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = event.notification.data?.click_url || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url.includes(url) && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(url);
            }
        })
    );
});
