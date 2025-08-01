<?php
/**
 * Lojistik Otomasyon Sistemi - Sayfa Bulunamadı
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// HTTP 404 başlığı gönder
http_response_code(404);

// Sayfa başlığı
$pageTitle = 'Sayfa Bulunamadı';

include ROOT_PATH . '/views/layout/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="text-center py-5">
                <div class="error-page">
                    <h1 class="display-1 text-muted">404</h1>
                    <h2 class="mb-4">Sayfa Bulunamadı</h2>
                    <p class="lead mb-4">
                        Aradığınız sayfa bulunamadı. Sayfa taşınmış, silinmiş veya geçici olarak kullanılamıyor olabilir.
                    </p>
                    <div class="mb-4">
                        <a href="<?= BASE_URL ?>?page=dashboard" class="btn btn-primary me-2">
                            <i class="fas fa-home"></i> Ana Sayfaya Dön
                        </a>
                        <button onclick="history.back()" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Geri Git
                        </button>
                    </div>
                    
                    <div class="text-muted">
                        <small>
                            Eğer bu hatanın yanlış olduğunu düşünüyorsanız, 
                            lütfen sistem yöneticisi ile iletişime geçin.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.error-page {
    max-width: 600px;
    margin: 0 auto;
    padding: 2rem;
}

.error-page h1 {
    font-size: 8rem;
    font-weight: bold;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
}

.error-page h2 {
    color: #6c757d;
    font-weight: 300;
}

.error-page .lead {
    color: #6c757d;
    font-size: 1.1rem;
}

@media (max-width: 768px) {
    .error-page h1 {
        font-size: 4rem;
    }
    
    .error-page {
        padding: 1rem;
    }
}
</style>

<?php include ROOT_PATH . '/views/layout/footer.php'; ?>