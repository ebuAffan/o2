<?php
/**
 * Lojistik Otomasyon Sistemi Yetkisiz Erişim Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Sayfa başlığı
$pageTitle = 'Yetkisiz Erişim';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card text-center">
                <div class="card-header bg-danger text-white">
                    <h4 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>Yetkisiz Erişim</h4>
                </div>
                <div class="card-body py-5">
                    <div class="mb-4">
                        <i class="fas fa-lock fa-5x text-danger"></i>
                    </div>
                    <h2 class="mb-3">Erişim Reddedildi</h2>
                    <p class="lead mb-4">Bu sayfaya erişim yetkiniz bulunmamaktadır.</p>
                    <a href="<?php echo BASE_URL; ?>?page=dashboard" class="btn btn-primary">
                        <i class="fas fa-home me-2"></i>Ana Sayfaya Dön
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>