<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Firebase extends BaseConfig
{
    /**
     * Path to the Firebase Service Account JSON key file.
     * Download from: Firebase Console → Project Settings → Service Accounts
     */
    public string $serviceAccountPath = WRITEPATH . 'keys/firebase-service-account.json';

    /**
     * Firebase Web Config — used in frontend JS.
     * Get from: Firebase Console → Project Settings → General → Your apps → Web app
     *
     * Override via .env:
     *   firebase.apiKey = AIzaSy...
     *   firebase.projectId = ssau-lms
     *   etc.
     */
    public string $apiKey = '';
    public string $authDomain = '';
    public string $projectId = '';
    public string $storageBucket = '';
    public string $messagingSenderId = '';
    public string $appId = '';

    /**
     * VAPID key for Web Push.
     * Get from: Firebase Console → Cloud Messaging → Web Push certificates
     */
    public string $vapidKey = '';

    /**
     * Default notification icon (relative to public/)
     */
    public string $defaultIcon = 'public/assets/img/favicon/favicon-96x96.png';

    /**
     * Notification click base URL
     */
    public string $clickBaseUrl = '';

    public function __construct()
    {
        parent::__construct();

        if ($this->clickBaseUrl === '') {
            $this->clickBaseUrl = rtrim(config('App')->baseURL, '/');
        }
    }
}
