<?php
/**
 * Copy this file to config.php and fill in your real database details.
 * config.php is git-ignored and is the ONLY file you edit when deploying.
 */
return [
    // 'mysql' = production (any cPanel / shared host). 'sqlite' = instant local preview, no MySQL needed.
    'driver' => 'mysql',

    'db' => [
        'host'    => 'localhost',
        'port'    => '3306',
        'name'    => 'neetportal',      // create this DB in cPanel -> MySQL Databases
        'user'    => 'neetportal_user', // DB user attached to the database above
        'pass'    => 'change-me',
        'socket'  => '',                // some hosts need '/var/run/mysqld/mysqld.sock'
        'charset' => 'utf8mb4',
    ],

    // SQLite is only used when driver = 'sqlite' (local dev / demo). Path must be writable.
    'sqlite_path' => __DIR__ . '/../storage/portal.sqlite',

    // Writable folder for runtime files. Must be writable if you use sqlite; unused
    // for MySQL except as a fallback for the installer lock. Set to /tmp/neet-portal on
    // serverless hosts (NEET_STORAGE_PATH).
    'storage_path'    => dirname(__DIR__) . '/storage',

    // Shown on every page. Change these two lines to re-brand the whole site.
    'brand' => [
        'name'    => 'NEET',            // first half of the wordmark, bold black
        'suffix'  => 'Society',         // second half, in brand red
        'tagline' => 'Start your journey to become a Doctor',
        'domain'  => 'neetsociety.in',
    ],

    // Full https:// URL, no trailing slash. Leave '' for auto-detect.
    'app_url' => '',

    'support_email' => 'help@neetsociety.in',
    'whatsapp_url'  => '',              // e.g. https://wa.me/91XXXXXXXXXX

    // Optional: Google sign-in. Leave empty until you create OAuth credentials.
    'google' => [
        'client_id'     => '',
        'client_secret' => '',
        'redirect_uri'  => '',          // e.g. https://yourdomain.in/portal/auth/google-callback.php
    ],

    // Firebase Authentication (email/password). All values are from Firebase Console
    // -> Project settings -> General -> Your apps -> Web app. The API key is public.
    // On Render set the equivalent NEET_FIREBASE_* environment variables.
    'firebase' => [
        'api_key' => '',
        'auth_domain' => '',
        'project_id' => '',
        'app_id' => '',
        'messaging_sender_id' => '',
    ],

    // Free-for-everyone switch. Set false later if you ever want to gate content.
    'free_access'    => true,

    // Private portal? Set false (NEET_OPEN_SIGNUP=0) and only the admin can create
    // accounts — Admin -> Students -> 'Add a student'. signup.php, the landing CTAs and
    // Google sign-in all follow this one switch.
    'public_registration' => true,
    // Kanika-only deployment: set NEET_KANIKA_ONLY=1 in Render. It forces private
    // registration, disables Google auto-provisioning, caps student accounts at one,
    // and only allows the student display name Kanika to be created.
    'kanika_only'    => false,
    // 0 = no limit. 1 = exactly one student account can exist - enforced on admin-created
    // accounts too, not just public signup.
    'max_students'   => 0,
    // Google sign-in creating brand-new accounts. Leave false: it is a side door around
    // public_registration. (NEET_GOOGLE_SIGNUP=1 to opt in.)
    'google_auto_signup' => false,
    'require_verify' => false,          // true = students must click an email link before entering
    'session_name'   => 'NEETPORTAL',
    // 'auto' = store sessions in the database when the sessions table exists (required on
    // serverless/container hosts, where each instance has its own private filesystem),
    // 'files' = classic PHP files, 'db' = database only, never fall back.
    'session_handler' => 'auto',
    'debug'          => false,          // NEVER leave true on a live site
];
