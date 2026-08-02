<?php
declare(strict_types=1);

/**
 * MyATX Gallery configuration sample
 *
 * Copy this file to config.php, then replace the example values below with
 * the settings for your own server. Never publish or share config.php because
 * it may contain a database password.
 */
return [
    // Used as the fallback name before branding is configured in the admin area.
    'app_name' => 'My Gallery',

    // Full public address with no trailing slash, used in password-reset emails.
    'app_url' => getenv('GALLERY_APP_URL') ?: 'https://gallery.example.com',

    // Use an address on your own domain. Your server must be able to send PHP mail.
    'mail' => [
        'from_email' => getenv('GALLERY_FROM_EMAIL') ?: 'no-reply@example.com',
        'from_name' => getenv('GALLERY_FROM_NAME') ?: 'My Gallery',
    ],

    'db' => [
        // Standard XAMPP installations normally use 127.0.0.1 and port 3306.
        'host' => getenv('GALLERY_DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('GALLERY_DB_PORT') ?: 3306),
        'name' => getenv('GALLERY_DB_NAME') ?: 'gallery',
        'user' => getenv('GALLERY_DB_USER') ?: 'your_database_user',
        'pass' => getenv('GALLERY_DB_PASS') ?: 'your_database_password',
    ],

    // Uploaded photographs are stored here by default.
    'uploads_dir' => __DIR__ . '/uploads',

    // Maximum photograph upload size: 8 MB.
    'max_upload_bytes' => 8 * 1024 * 1024,
];
