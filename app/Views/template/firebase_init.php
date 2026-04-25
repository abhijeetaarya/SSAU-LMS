<?php
/**
 * Firebase Push Notification Initializer
 *
 * Include this partial in your main layout (before </body>).
 * It registers the service worker, requests notification permission,
 * and sends the FCM token to the server.
 *
 * Required: Firebase config values in Config\Firebase
 */
$fbConfig = config('Firebase');

// Only render if Firebase is configured
if (empty($fbConfig->apiKey) || empty($fbConfig->vapidKey)) {
    return;
}
?>

<!-- Firebase SDK -->
<script src="https://www.gstatic.com/firebasejs/10.12.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.0/firebase-messaging-compat.js"></script>

<script>
(function() {
    'use strict';

    const firebaseConfig = {
        apiKey: <?= json_encode($fbConfig->apiKey) ?>,
        authDomain: <?= json_encode($fbConfig->authDomain) ?>,
        projectId: <?= json_encode($fbConfig->projectId) ?>,
        storageBucket: <?= json_encode($fbConfig->storageBucket) ?>,
        messagingSenderId: <?= json_encode($fbConfig->messagingSenderId) ?>,
        appId: <?= json_encode($fbConfig->appId) ?>,
    };

    const vapidKey = <?= json_encode($fbConfig->vapidKey) ?>;
    const csrfName = <?= json_encode(csrf_token()) ?>;
    const csrfHash = <?= json_encode(csrf_hash()) ?>;
    const baseUrl  = <?= json_encode(base_url()) ?>;

    // Check browser support
    if (!('serviceWorker' in navigator) || !('Notification' in window)) {
        console.log('Push notifications not supported in this browser.');
        return;
    }

    // Initialize Firebase
    firebase.initializeApp(firebaseConfig);
    const messaging = firebase.messaging();

    // Register service worker and get token
    navigator.serviceWorker.register(baseUrl + 'public/firebase-messaging-sw.js')
        .then((registration) => requestPermissionAndGetToken(registration))
        .catch((err) => console.error('Service worker registration failed:', err));

    function requestPermissionAndGetToken(registration) {
        // Check current permission state
        if (Notification.permission === 'granted') {
            return getTokenAndRegister(registration);
        }

        if (Notification.permission === 'denied') {
            console.log('Notifications denied by user.');
            return;
        }

        // Ask for permission
        Notification.requestPermission().then((permission) => {
            if (permission === 'granted') {
                getTokenAndRegister(registration);
            }
        });
    }

    function getTokenAndRegister(registration) {
        messaging.getToken({
            vapidKey: vapidKey,
            serviceWorkerRegistration: registration,
        })
        .then((token) => {
            if (token) {
                sendTokenToServer(token);
                localStorage.setItem('fcm_token', token);
            }
        })
        .catch((err) => {
            console.error('Failed to get FCM token:', err);
        });
    }

    function sendTokenToServer(token) {
        // Skip if already registered in this session
        const lastToken = localStorage.getItem('fcm_token_registered');
        if (lastToken === token) return;

        const formData = new FormData();
        formData.append(csrfName, csrfHash);
        formData.append('token', token);
        formData.append('device_info', navigator.userAgent);

        fetch(baseUrl + 'notifications/register-token', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
        .then((res) => res.json())
        .then((data) => {
            if (data.error === 'No') {
                localStorage.setItem('fcm_token_registered', token);
            }
        })
        .catch((err) => console.error('Token registration failed:', err));
    }

    // Handle foreground notifications (tab is open)
    messaging.onMessage((payload) => {
        const title = payload.notification?.title || 'New Notification';
        const body  = payload.notification?.body || '';

        // Show browser notification
        if (Notification.permission === 'granted') {
            const notification = new Notification(title, {
                body: body,
                icon: baseUrl + 'public/assets/img/favicon/favicon-96x96.png',
                tag: payload.data?.type || 'general',
            });

            notification.onclick = function() {
                window.focus();
                const url = payload.data?.click_url;
                if (url) window.location.href = url;
                notification.close();
            };
        }

        // Update notification badge count
        updateNotificationBadge();
    });

    // Expose badge updater globally
    window.updateNotificationBadge = function() {
        fetch(baseUrl + 'notifications/unread-count', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
        .then((res) => res.json())
        .then((data) => {
            const badge = document.getElementById('notification-badge');
            if (badge && data.unread_count !== undefined) {
                badge.textContent = data.unread_count > 0 ? data.unread_count : '';
                badge.style.display = data.unread_count > 0 ? 'inline-block' : 'none';
            }
        })
        .catch(() => {});
    };

    // Initial badge update on page load
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.updateNotificationBadge === 'function') {
            window.updateNotificationBadge();
        }
    });
})();
</script>
