<?php
/**
 * Admin Yetkilendirme Sistemi
 */

require __DIR__ . '/../../includes/init.php';

// Admin kontrolü
function requireAdmin() {
    if (!isLoggedIn()) {
        setFlashMessage('error', 'Lütfen giriş yapın.');
        redirect('login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    }
    
    if (!isAdmin()) {
        setFlashMessage('error', 'Bu sayfaya erişim yetkiniz yok.');
        redirect('');
    }
}

// Admin kontrolünü yap
requireAdmin();

// Aktif admin bilgisi
$currentAdmin = getCurrentUser();

