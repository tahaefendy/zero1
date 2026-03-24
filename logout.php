<?php
require __DIR__ . '/includes/init.php';

// Oturumu sonlandır
startSession();

// Tüm session değişkenlerini temizle
$_SESSION = array();

// Session cookie'sini sil
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Session'ı yok et
session_destroy();

// Başarı mesajı
setFlashMessage('success', 'Başarıyla çıkış yaptınız.');

// Ana sayfaya yönlendir
redirect('');

