<?php
/**
 * Lojistik Otomasyon Sistemi Bakım Modu Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Bakım modu mesajını alma
$maintenanceMessage = getSetting('maintenance_message', 'Sistem şu anda bakım modundadır. Lütfen daha sonra tekrar deneyin.');

// Sayfa başlığı
$pageTitle = 'Bakım Modu';
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Bakım Modu | <?php echo getSetting('company_name', 'Lojistik Otomasyon Sistemi'); ?></title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>/assets/img/favicon.ico" type="image/x-icon">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .maintenance-container {
            max-width: 600px;
            width: 100%;
            padding: 2rem;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            text-align: center;
        }
        
        .maintenance-icon {
            font-size: 5rem;
            color: #ffc107;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="maintenance-container">
                <div class="maintenance-icon">
                    <i class="fas fa-tools"></i>
                </div>
                
                <h2 class="mb-4">Bakım Modu</h2>
                
                <div class="alert alert-warning" role="alert">
                    <?php echo $maintenanceMessage; ?>
                </div>
                
                <p class="text-muted mt-4">
                    <?php echo getSetting('company_name', 'Lojistik Otomasyon Sistemi'); ?>
                </p>
                
                <?php if (isLoggedIn() && hasRole('admin')): ?>
                <div class="mt-4">
                    <a href="<?php echo BASE_URL; ?>?page=settings&section=system" class="btn btn-primary">
                        <i class="fas fa-cog me-2"></i>Sistem Ayarlarına Git
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>