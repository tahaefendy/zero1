<?php
/**
 * Veritabanı Yapılandırma Dosyası
 */

return [
    'host' => '127.0.0.1:3306',
    'dbname' => 'u741904765_zero1',
    'username' => 'u741904765_zero1',
    'password' => 'G83f`3!Q.',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    ]
];
