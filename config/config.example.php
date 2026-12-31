<?php
declare(strict_types=1);

/**
 * Shree Digital - backend configuration.
 *
 * SETUP ON HOSTINGER
 * 1. Copy this file to config/config.php (same folder).
 * 2. Fill in the database details from hPanel > Databases > MySQL Databases.
 * 3. Set a private setup.key (at least 8 random characters).
 * 4. Open https://YOUR-DOMAIN/admin/install.php and run the setup once.
 * 5. Add your SMTP details below and set smtp.enabled to true.
 *
 * Never share config/config.php or commit it to Git.
 */

return [
    'site' => [
        'name' => 'Shree Digital',
        'timezone' => 'Asia/Kolkata',
    ],

    // hPanel > Databases > MySQL Databases.
    // Hostinger usually uses host "localhost" and names like u123456789_dbname.
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'u123456789_shree',
        'user' => 'u123456789_user',
        'pass' => 'DB_PASSWORD_HERE',
        'charset' => 'utf8mb4',
    ],

    // SMTP mailbox used to send enquiry notifications.
    // The mail goes to to_email (owner) and cc_email gets a copy (client).
    // For Gmail: host smtp.gmail.com, port 465, secure ssl, user = the Gmail that made the App Password.
    'smtp' => [
        'enabled' => false,          // Set to true after filling host, user and pass.
        'host' => 'smtp.gmail.com',
        'port' => 465,
        'secure' => 'ssl',           // 'ssl' (port 465), 'tls' (port 587) or '' (no encryption).
        'user' => 'mitramsolutions@gmail.com',
        'pass' => 'SMTP_PASSWORD_HERE',
        'from_email' => 'mitramsolutions@gmail.com',
        'from_name' => 'Shree Digital Website',
        'to_email' => 'mitramsolutions@gmail.com',          // You get the mail here.
        'to_name' => 'Shree Digital',
        'cc_email' => 'shreeenter22@gmail.com',         // Client gets the copy in CC.
        'timeout' => 15,
    ],

    // Anti-spam limits for the contact form.
    'security' => [
        'rate_limit_max' => 5,       // Max stored messages per IP...
        'rate_limit_window' => 15,   // ...inside this many minutes.
    ],

    // One-time installer password. Change it to a private value before install.
    'setup' => [
        'key' => 'change-this-setup-key',
    ],

    // Keep false on the live site. Set true only while debugging on your own machine.
    'debug' => false,
];
