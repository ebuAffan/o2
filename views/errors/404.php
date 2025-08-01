<?php
/**
 * Lojistik Otomasyon Sistemi 404 Sayfa Bulunamadı Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Sayfa başlığı
$pageTitle = 'Sayfa Bulunamadı';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card text-center">
                <div class="card-header bg-warning">
                    <h4 class="mb-0"><i class="fas fa-exclamation-circle me-2"></i>Sayfa Bulunamadı</h4>
                </div>
                <div class="card-body py-5">
                    <div class="mb-4">
                        <i class="fas fa-search fa-5x text-warning"></i>
                    </div>
                    <h1 class="display-1 fw-bold mb-3">404</h1>
                    <h2 class="mb-3">Aradığınız Sayfa Bulunamadı</h2>
                    <p class="lead mb-4">İstediğiniz sayfa taşınmış, kaldırılmış veya hiç var olmamış olabilir.</p>
                    <a href="<?php echo BASE_URL; ?>?page=dashboard" class="btn btn-primary">
                        <i class="fas fa-home me-2"></i>Ana Sayfaya Dön
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>