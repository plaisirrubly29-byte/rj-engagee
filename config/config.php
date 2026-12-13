<?php
/**
 * Configuration générale — Réseau Jeunesse Engagée (RJE)
 */

return [
    'app_name' => 'Réseau Jeunesse Engagée',
    'app_short' => 'RJE',
    'base_url' => '', // auto-détecté si vide
    'default_lang' => 'fr',
    'supported_langs' => ['fr', 'ht', 'en'],
    'timezone' => 'America/Port-au-Prince',
    'mail' => [
        'from' => 'noreply@rje.local',
        'from_name' => 'Réseau Jeunesse Engagée',
        'notify_to' => 'admin@rje.local', // à configurer avant production
        'enabled' => false, // true quand le serveur SMTP est prêt
    ],
    'contact' => [
        'email' => 'contact@rje.local',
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
