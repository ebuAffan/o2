<?php
/**
 * Lojistik Otomasyon Sistemi Sayfa Başlığı
 */

// Oturum kontrolü
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Kullanıcı bilgilerini alma
$currentUser = null;
if (isLoggedIn()) {
    $currentUser = getUserInfo();
}

// Okunmamış bildirim sayısını alma
$unreadNotificationCount = isLoggedIn() ? getUnreadNotificationCount() : 0;

// Sistem ayarlarını alma
$companyName = getSetting('company_name', 'Lojistik Otomasyon Sistemi');

// Sayfa başlığını belirleme
if (!isset($pageTitle)) {
    $pageTitle = 'Ana Sayfa';
}

// Tam sayfa başlığı
$fullPageTitle = $pageTitle . ' | ' . $companyName;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?php echo $fullPageTitle; ?></title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>/assets/img/favicon.ico" type="image/x-icon">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Leaflet CSS (Haritalar için) -->
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    
    <!-- Özel CSS -->
    <link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
    
    <!-- Sayfa özel CSS -->
    <?php if (file_exists(ROOT_PATH . '/assets/css/pages/' . $page . '.css')): ?>
    <link href="<?php echo BASE_URL; ?>/assets/css/pages/<?php echo $page; ?>.css" rel="stylesheet">
    <?php endif; ?>
</head>
<body>

<?php if (isLoggedIn()): ?>
<!-- Sol Sidebar -->
<div class="sidebar bg-dark" id="sidebar">
    <div class="sidebar-header p-3">
        <a href="<?php echo BASE_URL; ?>?page=dashboard" class="text-white text-decoration-none">
            <i class="fas fa-truck-moving me-2"></i>
            <span class="fw-bold"><?php echo $companyName; ?></span>
        </a>
    </div>
    
    <nav class="sidebar-nav">
        <ul class="nav flex-column">
        
            <!-- Ana Sayfa -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'dashboard') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=dashboard">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    <span>Ana Sayfa</span>
                </a>
            </li>
                
            <?php if (hasPageAccess('projects')): ?>
            <!-- Projeler -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'projects') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=projects">
                    <i class="fas fa-project-diagram me-2"></i>
                    <span>Projeler</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPageAccess('customers')): ?>
            <!-- Müşteriler -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'customers') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=customers">
                    <i class="fas fa-users me-2"></i>
                    <span>Müşteriler</span>
                </a>
            </li>
            <?php endif; ?>
                
            <?php if (hasPageAccess('vehicles')): ?>
            <!-- Araçlar -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'vehicles') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=vehicles">
                    <i class="fas fa-truck me-2"></i>
                    <span>Araçlar</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPageAccess('drivers')): ?>
            <!-- Sürücüler -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'drivers') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=drivers">
                    <i class="fas fa-user-tie me-2"></i>
                    <span>Sürücüler</span>
                </a>
            </li>
            <?php endif; ?>
                
            <?php if (hasPageAccess('warehouses')): ?>
            <!-- Depolar -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'warehouses') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=warehouses">
                    <i class="fas fa-warehouse me-2"></i>
                    <span>Depolar</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPageAccess('inventory')): ?>
            <!-- Envanter -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'inventory') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=inventory">
                    <i class="fas fa-boxes me-2"></i>
                    <span>Envanter</span>
                </a>
            </li>
            <?php endif; ?>
                
            <?php if (hasPageAccess('routes')): ?>
            <!-- Rotalar -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'routes') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=routes">
                    <i class="fas fa-route me-2"></i>
                    <span>Rotalar</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPageAccess('addresses')): ?>
            <!-- Adresler -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'addresses') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=addresses">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    <span>Adresler</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasPageAccess('shipments')): ?>
            <!-- Sevkiyat -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'shipments') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=shipments">
                    <i class="fas fa-shipping-fast me-2"></i>
                    <span>Sevkiyat</span>
                </a>
            </li>
            <?php endif; ?>
                
            <?php if (hasPageAccess('reports')): ?>
            <!-- Raporlar -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'reports') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=reports">
                    <i class="fas fa-chart-bar me-2"></i>
                    <span>Raporlar</span>
                </a>
            </li>
            <?php endif; ?>
                
            <?php if (hasRole('admin')): ?>
            <!-- Kullanıcılar -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'users') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=users">
                    <i class="fas fa-user-cog me-2"></i>
                    <span>Kullanıcılar</span>
                </a>
            </li>
            
            <!-- Ayarlar -->
            <li class="nav-item">
                <a class="nav-link text-white <?php echo ($page == 'settings') ? 'bg-primary' : ''; ?>" href="<?php echo BASE_URL; ?>?page=settings">
                    <i class="fas fa-sliders-h me-2"></i>
                    <span>Ayarlar</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>

<!-- Üst Header -->
<header class="bg-white shadow-sm border-bottom">
    <div class="container-fluid">
        <div class="row align-items-center py-2">
            <div class="col-md-6 d-flex align-items-center">
                 <button class="btn btn-outline-secondary sidebar-toggle me-3 d-lg-none" type="button">
                     <i class="fas fa-bars"></i>
                 </button>
                 <h5 class="mb-0 text-dark">Lojistik Yönetim Sistemi</h5>
             </div>
            <div class="col-md-6">
                <ul class="navbar-nav ms-auto d-flex flex-row">
                    <!-- Bildirimler -->
                    <li class="nav-item dropdown me-3">
                        <a class="nav-link position-relative text-dark" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-bell fs-5"></i>
                            <?php if ($unreadNotificationCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount; ?>
                            </span>
                            <?php endif; ?>
                        </a>
                    <ul class="dropdown-menu dropdown-menu-end notification-dropdown shadow" aria-labelledby="notificationDropdown">
                        <li class="px-3 py-2 border-bottom">
                            <h6 class="mb-0 fw-bold">Bildirimler</h6>
                        </li>
                        <?php 
                        $notifications = getUnreadNotifications();
                        if (count($notifications) > 0):
                            foreach ($notifications as $notification):
                        ?>
                        <li class="notification-item">
                            <a href="#" class="dropdown-item" data-id="<?php echo $notification['id']; ?>">
                                <div class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></div>
                                <div class="notification-message"><?php echo htmlspecialchars(truncateText($notification['message'], 50)); ?></div>
                                <div class="notification-time"><?php echo formatDateTime($notification['created_at'], 'd.m.Y H:i'); ?></div>
                            </a>
                        </li>
                        <?php 
                            endforeach;
                        else:
                        ?>
                        <li class="px-3 py-4 text-center text-muted">
                            <i class="fas fa-bell-slash fs-1 mb-2 d-block"></i>
                            <small>Henüz bildirim yok</small>
                        </li>
                        <?php endif; ?>
                        <?php if (count($notifications) > 0): ?>
                        <li><hr class="dropdown-divider my-0"></li>
                        <li class="text-center py-2">
                            <a href="#" class="dropdown-item mark-all-read">
                                <small class="text-primary fw-bold">Tümünü Okundu İşaretle</small>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                
                    <!-- Kullanıcı Menüsü -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-dark" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle me-1"></i>
                            <span><?php echo $currentUser['full_name']; ?></span>
                        </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userDropdown">
                        <li>
                            <a class="dropdown-item" href="<?php echo BASE_URL; ?>?page=profile">
                                <i class="fas fa-user me-2 text-primary"></i>Profil
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?php echo BASE_URL; ?>?page=logout">
                                <i class="fas fa-sign-out-alt me-2 text-danger"></i>Çıkış
                            </a>
                        </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>
<?php endif; ?>

<!-- Ana İçerik -->
<main class="container-fluid py-4" style="min-height: calc(100vh - 120px);">
    <?php if (isset($_SESSION['flash_message'])): ?>
    <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['flash_message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>
    </div>
    <?php 
    // Flash mesajını gösterdikten sonra temizleme
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
    endif; 
    ?>