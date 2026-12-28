<?php

/**
 * Configura la conexión y las opciones de Social Club.
 */

return [
    'api_url' => env('SOCIALCLUB_API_URL', 'https://social-club.codice.com/api'),
    'connect_timeout' => 5,
    'timeout' => 20,
    'catalog_ttl' => 300,
    'qr_ttl' => 300,
    'concierge_phone' => '525513125972',
    'concierge_whatsapp' => '525579482837',
];
