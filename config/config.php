<?php
/**
 * Configuration générale — Réseau Jeunesse Engagée (RJE)
 */

require_once __DIR__ . '/load_env.php';
rje_load_env(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

return [
    'app_name' => 'Réseau Jeunesse Engagée',
    'app_short' => 'RJE',
    'base_url' => '', // auto-détecté si vide
    // Adresse du back-office. Une fois définie, /admin/ y redirige (voir README).
    'admin_url' => rtrim(rje_env('ADMIN_URL', ''), '/'),
    'default_lang' => 'fr',
    'supported_langs' => ['fr', 'ht', 'en'],
    'timezone' => 'America/Port-au-Prince',
    // Courriels — valeurs dans .env (voir .env.example)
    'mail' => [
        'enabled' => rje_env('MAIL_ENABLED', '0') === '1',
        'driver' => rje_env('MAIL_DRIVER', 'smtp'), // smtp | mail | log
        'host' => rje_env('MAIL_HOST', 'smtp.hostinger.com'),
        'port' => (int) rje_env('MAIL_PORT', '465'),
        'encryption' => rje_env('MAIL_ENCRYPTION', 'ssl'), // ssl (465) | tls (587) | none
        'username' => rje_env('MAIL_USERNAME', 'contact@rj-engagee.com'),
        'password' => rje_env('MAIL_PASSWORD', ''),
        'from' => rje_env('MAIL_FROM', 'contact@rj-engagee.com'),
        'from_name' => 'Réseau Jeunesse Engagée',
        // Demandes d'adhésion : approbation par contact@, copie à admin@
        'membership_to' => rje_env('MAIL_MEMBERSHIP_TO', 'contact@rj-engagee.com'),
        'admin_cc' => rje_env('MAIL_ADMIN', 'admin@rj-engagee.com'),
        // Autres notifications (contact, partenariats, formations…)
        'notify_to' => rje_env('MAIL_ADMIN', 'admin@rj-engagee.com'),
        'site_url' => rje_env('SITE_URL', ''),
    ],
    'contact' => [
        'email' => 'contact@rj-engagee.com',
        'phone' => '',
        'address' => 'Haïti',
    ],
    'social' => [
        'facebook' => '',
        'instagram' => '',
        'linkedin' => '',
        'x' => '',
    ],
    'session_name' => 'RJESESSID',
    'csrf_key' => 'rje_csrf_token',
];
