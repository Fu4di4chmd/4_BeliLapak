<?php
// Template konfigurasi API: salin .env.example menjadi .env di root proyek
// dan (jika belum ada) salin file ini menjadi src/config/api_config.php.
// Jangan pernah mengunggah .env atau src/config/api_config.php ke GitHub.
require_once __DIR__ . '/env.php';

if (!defined('MIDTRANS_SERVER_KEY')) {
    define('MIDTRANS_SERVER_KEY', (string) belilapak_env('MIDTRANS_SERVER_KEY', 'ISI_SERVER_KEY_DARI_BAGIAN_SERVER_KEYS'));
}
if (!defined('MIDTRANS_CLIENT_KEY')) {
    define('MIDTRANS_CLIENT_KEY', (string) belilapak_env('MIDTRANS_CLIENT_KEY', 'ISI_CLIENT_KEY_SANDBOX'));
}
if (!defined('MIDTRANS_SIGNATURE_KEY')) {
    define('MIDTRANS_SIGNATURE_KEY', (string) belilapak_env('MIDTRANS_SIGNATURE_KEY', 'ISI_SIGNATURE_SECRET_KEY_OPSIONAL'));
}
if (!defined('MIDTRANS_IS_PRODUCTION')) {
    $isProd = strtolower((string) belilapak_env('MIDTRANS_IS_PRODUCTION', 'false'));
    define('MIDTRANS_IS_PRODUCTION', in_array($isProd, ['1', 'true', 'yes', 'on'], true));
}
if (!defined('MIDTRANS_NOTIFICATION_URL')) {
    define(
        'MIDTRANS_NOTIFICATION_URL',
        (string) belilapak_env('MIDTRANS_NOTIFICATION_URL', 'http://localhost/BeliLapak/src/payment_notification.php')
    );
}

// Konfigurasi RajaOngkir (Komerce API v1)
if (!defined('RAJAONGKIR_API_KEY')) {
    define('RAJAONGKIR_API_KEY', (string) belilapak_env('RAJAONGKIR_API_KEY', 'ISI_API_KEY_RAJAONGKIR'));
}
if (!defined('RAJAONGKIR_BASE_URL')) {
    define('RAJAONGKIR_BASE_URL', (string) belilapak_env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'));
}
if (!defined('RAJAONGKIR_ORIGIN_ID')) {
    define('RAJAONGKIR_ORIGIN_ID', (string) belilapak_env('RAJAONGKIR_ORIGIN_ID', '70196'));
}
if (!defined('RAJAONGKIR_COURIERS')) {
    define('RAJAONGKIR_COURIERS', (string) belilapak_env('RAJAONGKIR_COURIERS', 'jne:jnt:sicepat:pos:tiki'));
}
