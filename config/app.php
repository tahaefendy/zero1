<?php
/**
 * Uygulama Yapılandırma Dosyası
 */

return [
    'name' => 'ZERO1 WEAR',
    'url' => 'http://localhost/zero1',
    'timezone' => 'Europe/Istanbul',
    'locale' => 'tr_TR',
    'currency' => 'TRY',
    'currency_symbol' => '₺',
    
    // Güvenlik
    'session_lifetime' => 7200, // 2 saat
    
    // Dosya yükleme
    'upload_path' => __DIR__ . '/../public/uploads/',
    'upload_url' => '/zero1/public/uploads/',
    'max_upload_size' => 5242880, // 5MB
    
    // Pagination
    'items_per_page' => 12,
    
    // E-posta
    'mail_from' => 'noreply@zero1.com',
    'mail_from_name' => 'ZERO1 WEAR',
];

