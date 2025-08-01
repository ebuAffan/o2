<?php
/**
 * Lojistik Otomasyon Sistemi Genel Yapılandırma Dosyası
 */

// Oturum başlatma
session_start();

// Hata raporlama ayarları (geliştirme ortamında açık, canlı ortamda kapalı olmalı)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Zaman dilimi ayarı
date_default_timezone_set('Europe/Istanbul');

// Temel URL ve yollar
define('BASE_URL', 'https://adatepelojistik.com/o2'); // Projenin URL'si
define('ROOT_PATH', dirname(__DIR__)); // Projenin kök dizini
define('UPLOADS_PATH', ROOT_PATH . '/uploads'); // Dosya yükleme dizini

// Veritabanı yapılandırma dosyasını dahil etme
require_once ROOT_PATH . '/config/database.php';

// Yardımcı fonksiyonlar dosyasını dahil etme
require_once ROOT_PATH . '/includes/functions.php';

// Oturum yönetimi dosyasını dahil etme
require_once ROOT_PATH . '/includes/session.php';

// Flash mesaj yönetimi dosyasını dahil etme
require_once ROOT_PATH . '/includes/flash.php';

/**
 * Sistem ayarlarını veritabanından yükleme
 * @return array Sistem ayarları
 */
function loadSystemSettings() {
    static $settings = null;
    
    if ($settings === null) {
        $settingsData = fetchAll("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        
        foreach ($settingsData as $setting) {
            $settings[$setting['setting_key']] = $setting['setting_value'];
        }
    }
    
    return $settings;
}

/**
 * Belirli bir ayarın değerini getirme
 * @param string $key Ayar anahtarı
 * @param mixed $default Varsayılan değer
 * @return mixed Ayar değeri
 */
function getSetting($key, $default = null) {
    $settings = loadSystemSettings();
    
    return isset($settings[$key]) ? $settings[$key] : $default;
}

/**
 * Sistem bakım modunda mı kontrolü
 * @return bool Bakım modu durumu
 */
function isMaintenanceMode() {
    return getSetting('maintenance_mode', '0') === '1';
}

/**
 * Kullanıcı girdilerini temizleme
 * @param mixed $data Temizlenecek veri
 * @return mixed Temizlenmiş veri
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitizeInput($value);
        }
        return $data;
    }
    
    // HTML özel karakterlerini dönüştürme
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Güvenli URL yönlendirmesi
 * @param string $url Yönlendirilecek URL
 */
function redirect($url) {
    if (!headers_sent()) {
        header("Location: {$url}");
        exit;
    }
    
    echo '<script>window.location.href="' . $url . '";</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $url . '"></noscript>';
    exit;
}

/**
 * CSRF token oluşturma
 * @return string CSRF token
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token doğrulama
 * @param string $token Doğrulanacak token
 * @return bool Doğrulama sonucu
 */
function validateCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Aktivite günlüğüne kayıt ekleme
 * @param string $action Yapılan işlem
 * @param string $entityType İşlem yapılan varlık türü
 * @param int $entityId İşlem yapılan varlık ID'si
 * @param string $description İşlem açıklaması
 */
function logActivity($action, $entityType, $entityId = null, $description = '') {
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    
    $data = [
        'user_id' => $userId,
        'action' => $action,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'description' => $description,
        'ip_address' => $ipAddress,
        'user_agent' => $userAgent
    ];
    
    insert('activity_logs', $data);
}

/**
 * Bildirim oluşturma
 * @param int $userId Bildirim gönderilecek kullanıcı ID'si
 * @param string $title Bildirim başlığı
 * @param string $message Bildirim mesajı
 * @param string $type Bildirim türü
 * @param string $entityType İlgili varlık türü
 * @param int $entityId İlgili varlık ID'si
 */
function createNotification($userId, $title, $message, $type = null, $entityType = null, $entityId = null) {
    $data = [
        'user_id' => $userId,
        'title' => $title,
        'message' => $message,
        'notification_type' => $type,
        'related_entity_type' => $entityType,
        'related_entity_id' => $entityId,
        'is_read' => 0
    ];
    
    insert('notifications', $data);
}