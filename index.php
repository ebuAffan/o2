<?php
/**
 * Lojistik Otomasyon Sistemi Ana Giriş Noktası
 */

// Yapılandırma dosyasını dahil etme
require_once 'config/config.php';

// Oturum zaman aşımı kontrolü
checkSessionTimeout();

// Bakım modu kontrolü
if (isMaintenanceMode() && !hasRole('admin')) {
    include 'views/maintenance.php';
    exit;
}

// Sayfa parametresini alma
$page = isset($_GET['page']) ? sanitizeInput($_GET['page']) : 'dashboard';



// Giriş yapmamış kullanıcıları giriş sayfasına yönlendirme
if (!isLoggedIn() && $page != 'login') {
    redirect(BASE_URL . '?page=login');
}

// Giriş yapmış kullanıcıları dashboard'a yönlendirme
if (isLoggedIn() && $page == 'login') {
    redirect(BASE_URL . '?page=dashboard');
}

// Sayfa erişim kontrolü
if (!hasPageAccess($page)) {
    redirect(BASE_URL . '?page=unauthorized');
}

// Sayfa dosya yolunu belirleme
$pageFile = '';

switch ($page) {
    // Kimlik doğrulama sayfaları
    case 'login':
        $pageFile = 'views/auth/login.php';
        break;
    case 'logout':
        logoutUser();
        redirect(BASE_URL . '?page=login');
        break;
    
    // Ana sayfalar
    case 'dashboard':
        $pageFile = 'views/dashboard/index.php';
        break;
    case 'profile':
        $pageFile = 'views/auth/profile.php';
        break;
    
    // Proje yönetimi
    case 'projects':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/projects/add.php';
                break;
            case 'edit':
                $pageFile = 'views/projects/edit.php';
                break;
            case 'view':
                $pageFile = 'views/projects/view.php';
                break;
            default:
                $pageFile = 'views/projects/index.php';
                break;
        }
        break;
    
    // Araç yönetimi
    case 'vehicles':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/vehicles/add.php';
                break;
            case 'edit':
                $pageFile = 'views/vehicles/edit.php';
                break;
            case 'view':
                $pageFile = 'views/vehicles/view.php';
                break;
            case 'maintenance':
                $pageFile = 'views/vehicles/maintenance.php';
                break;
            case 'tracking':
                $pageFile = 'views/vehicles/tracking.php';
                break;
            default:
                $pageFile = 'views/vehicles/index.php';
                break;
        }
        break;
    
    // Depo yönetimi
    case 'warehouses':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/warehouse/add.php';
                break;
            case 'edit':
                $pageFile = 'views/warehouse/edit.php';
                break;
            case 'view':
                $pageFile = 'views/warehouse/view.php';
                break;
            case 'sections':
                $pageFile = 'views/warehouse/sections.php';
                break;
            default:
                $pageFile = 'views/warehouse/index.php';
                break;
        }
        break;
    
    // Envanter yönetimi
    case 'inventory':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/inventory/add.php';
                break;
            case 'edit':
                $pageFile = 'views/inventory/edit.php';
                break;
            case 'view':
                $pageFile = 'views/inventory/view.php';
                break;
            case 'transfer':
                $pageFile = 'views/inventory/transfer.php';
                break;
            case 'count':
                $pageFile = 'views/inventory/count.php';
                break;
            default:
                $pageFile = 'views/inventory/index.php';
                break;
        }
        break;
    
    // Müşteri yönetimi
    case 'customers':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/customers/add.php';
                break;
            case 'edit':
                $pageFile = 'views/customers/edit.php';
                break;
            case 'view':
                $pageFile = 'views/customers/view.php';
                break;
            default:
                $pageFile = 'views/customers/index.php';
                break;
        }
        break;
    
    // Rota ve adres yönetimi
    case 'routes':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/routes/add.php';
                break;
            case 'edit':
                $pageFile = 'views/routes/edit.php';
                break;
            case 'view':
                $pageFile = 'views/routes/view.php';
                break;
            case 'map':
                $pageFile = 'views/routes/map.php';
                break;
            default:
                $pageFile = 'views/routes/index.php';
                break;
        }
        break;
    
    // Adres yönetimi
    case 'addresses':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/addresses/add.php';
                break;
            case 'edit':
                $pageFile = 'views/addresses/edit.php';
                break;
            case 'view':
                $pageFile = 'views/addresses/view.php';
                break;
            default:
                $pageFile = 'views/addresses/index.php';
                break;
        }
        break;
    
    // Sevkiyat yönetimi
    case 'shipments':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/shipments/add.php';
                break;
            case 'edit':
                $pageFile = 'views/shipments/edit.php';
                break;
            case 'view':
                $pageFile = 'views/shipments/view.php';
                break;
            case 'track':
                $pageFile = 'views/shipments/track.php';
                break;
            default:
                $pageFile = 'views/shipments/index.php';
                break;
        }
        break;
    
    // Sürücü yönetimi
    case 'drivers':
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/drivers/add.php';
                break;
            case 'edit':
                $pageFile = 'views/drivers/edit.php';
                break;
            case 'view':
                $pageFile = 'views/drivers/view.php';
                break;
            default:
                $pageFile = 'views/drivers/index.php';
                break;
        }
        break;
    
    // Raporlar
    case 'reports':
        $report = isset($_GET['report']) ? sanitizeInput($_GET['report']) : 'overview';
        switch ($report) {
            case 'projects':
                $pageFile = 'views/reports/projects.php';
                break;
            case 'vehicles':
                $pageFile = 'views/reports/vehicles.php';
                break;
            case 'inventory':
                $pageFile = 'views/reports/inventory.php';
                break;
            case 'shipments':
                $pageFile = 'views/reports/shipments.php';
                break;
            case 'customers':
                $pageFile = 'views/reports/customers.php';
                break;
            default:
                $pageFile = 'views/reports/index.php';
                break;
        }
        break;
    
    // Kullanıcı yönetimi (sadece admin)
    case 'users':
        if (!hasRole('admin')) {
            redirect(BASE_URL . '?page=unauthorized');
        }
        
        $action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : 'list';
        switch ($action) {
            case 'add':
                $pageFile = 'views/users/add.php';
                break;
            case 'edit':
                $pageFile = 'views/users/edit.php';
                break;
            case 'view':
                $pageFile = 'views/users/view.php';
                break;
            default:
                $pageFile = 'views/users/index.php';
                break;
        }
        break;
    
    // Sistem ayarları (sadece admin)
    case 'settings':
        if (!hasRole('admin')) {
            redirect(BASE_URL . '?page=unauthorized');
        }
        
        $section = isset($_GET['section']) ? sanitizeInput($_GET['section']) : 'general';
        switch ($section) {
            case 'system':
                $pageFile = 'views/settings/system.php';
                break;
            case 'backup':
                $pageFile = 'views/settings/backup.php';
                break;
            case 'logs':
                $pageFile = 'views/settings/logs.php';
                break;
            default:
                $pageFile = 'views/settings/index.php';
                break;
        }
        break;
    
    // Hata ve bilgi sayfaları
    case 'unauthorized':
        $pageFile = 'views/errors/unauthorized.php';
        break;
    case 'not_found':
        $pageFile = 'views/errors/not_found.php';
        break;
    
    // Varsayılan sayfa
    default:
        $pageFile = 'views/errors/not_found.php';
        break;
}

// Sayfa dosyasını kontrol etme ve dahil etme
if (!empty($pageFile) && file_exists($pageFile)) {
    // Sayfa başlığını belirleme
    $pageTitle = ucfirst(str_replace('_', ' ', $page));
    
    // Sayfa içeriğini dahil etme
    include 'views/layout/header.php';
    include $pageFile;
    include 'views/layout/footer.php';
} else {
    // Sayfa bulunamadı
    include 'views/errors/not_found.php';
}