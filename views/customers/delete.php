<?php
/**
 * Lojistik Otomasyon Sistemi Müşteri Silme İşlemi
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Müşteri ID kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('error', 'Geçersiz müşteri ID.');
    redirect(BASE_URL . '?page=customers');
    exit;
}

$customerId = (int)$_GET['id'];

// CSRF token kontrolü
if (!isset($_GET['csrf_token']) || !validateCsrfToken($_GET['csrf_token'])) {
    setFlashMessage('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
    redirect(BASE_URL . '?page=customers');
    exit;
}

// Müşteri bilgilerini alma
$query = "SELECT * FROM customers WHERE id = ?";
$result = executeQuery($db, $query, [$customerId]);
$customer = fetchOne($result);

if (!$customer) {
    setFlashMessage('error', 'Müşteri bulunamadı.');
    redirect(BASE_URL . '?page=customers');
    exit;
}

// Müşteriye bağlı projeleri kontrol etme
$query = "SELECT COUNT(*) as count FROM projects WHERE customer_id = ?";
$result = executeQuery($db, $query, [$customerId]);
$projectCount = fetchOne($result)['count'];

if ($projectCount > 0) {
    setFlashMessage('error', 'Bu müşteriye ait ' . $projectCount . ' proje bulunmaktadır. Müşteriyi silmeden önce projeleri silmeniz gerekmektedir.');
    redirect(BASE_URL . '?page=customers');
    exit;
}

// Müşteriyi silme
$deleted = delete('customers', 'id = ?', [$customerId]);

if ($deleted) {
    // Aktivite günlüğüne kayıt ekleme
    logActivity('delete', 'customer', $customerId, 'Müşteri silindi: ' . $customer['company_name']);
    
    setFlashMessage('success', 'Müşteri başarıyla silindi.');
} else {
    setFlashMessage('error', 'Müşteri silinirken bir hata oluştu.');
}

redirect(BASE_URL . '?page=customers');
exit;