<?php
/**
 * Lojistik Otomasyon Sistemi Müşteri Görüntüleme Sayfası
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

// Müşteri bilgilerini alma
$query = "SELECT * FROM customers WHERE id = ?";
$result = executeQuery($db, $query, [$customerId]);
$customer = fetchOne($result);

if (!$customer) {
    setFlashMessage('error', 'Müşteri bulunamadı.');
    redirect(BASE_URL . '?page=customers');
    exit;
}

// Müşteriye ait projeleri alma
$query = "SELECT p.*, COUNT(s.id) as shipment_count 
          FROM projects p 
          LEFT JOIN shipments s ON p.id = s.project_id 
          WHERE p.customer_id = ? 
          GROUP BY p.id 
          ORDER BY p.created_at DESC";
$result = executeQuery($db, $query, [$customerId]);
$projects = fetchAll($result);

// Müşteriye ait son sevkiyatları alma
$query = "SELECT s.*, p.name as project_name 
          FROM shipments s 
          JOIN projects p ON s.project_id = p.id 
          WHERE p.customer_id = ? 
          ORDER BY s.created_at DESC 
          LIMIT 5";
$result = executeQuery($db, $query, [$customerId]);
$shipments = fetchAll($result);

// Sayfa başlığı
$pageTitle = 'Müşteri Detayları: ' . $customer['company_name'];
?>

<div class="container-fluid">
    <!-- Sayfa Başlığı -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?php echo htmlspecialchars($customer['company_name']); ?></h1>
        <div>
            <a href="<?php echo BASE_URL; ?>?page=customers&action=edit&id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-primary shadow-sm">
                <i class="fas fa-edit fa-sm text-white-50"></i> Düzenle
            </a>
            <a href="<?php echo BASE_URL; ?>?page=customers" class="btn btn-sm btn-secondary shadow-sm ml-2">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Müşteri Listesine Dön
            </a>
        </div>
    </div>
    
    <!-- Müşteri Bilgileri -->
    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Müşteri Durumu</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php if ($customer['status'] == 'active'): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Pasif</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Toplam Proje</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($projects); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-project-diagram fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Müşteri Kayıt Tarihi</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo formatDate($customer['created_at']); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Müşteri Detay Bilgileri -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Müşteri Bilgileri</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <tbody>
                                <tr>
                                    <th width="30%">Firma Adı</th>
                                    <td><?php echo htmlspecialchars($customer['company_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>İletişim Kişisi</th>
                                    <td><?php echo htmlspecialchars($customer['contact_name']); ?></td>
                                </tr>
                                <tr>
                                    <th>E-posta</th>
                                    <td>
                                        <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>">
                                            <?php echo htmlspecialchars($customer['email']); ?>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Telefon</th>
                                    <td>
                                        <a href="tel:<?php echo htmlspecialchars($customer['phone']); ?>">
                                            <?php echo htmlspecialchars($customer['phone']); ?>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Web Sitesi</th>
                                    <td>
                                        <?php if (!empty($customer['website'])): ?>
                                            <a href="<?php echo htmlspecialchars($customer['website']); ?>" target="_blank">
                                                <?php echo htmlspecialchars($customer['website']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Belirtilmemiş</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Vergi No / Vergi Dairesi</th>
                                    <td>
                                        <?php if (!empty($customer['tax_number']) && !empty($customer['tax_office'])): ?>
                                            <?php echo htmlspecialchars($customer['tax_number']); ?> / <?php echo htmlspecialchars($customer['tax_office']); ?>
                                        <?php elseif (!empty($customer['tax_number'])): ?>
                                            <?php echo htmlspecialchars($customer['tax_number']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Belirtilmemiş</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Durum</th>
                                    <td>
                                        <?php if ($customer['status'] == 'active'): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Pasif</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Son Güncelleme</th>
                                    <td><?php echo formatDateTime($customer['updated_at']); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Adres Bilgileri -->
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Adres Bilgileri</h6>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h5 class="font-weight-bold">Adres:</h5>
                        <p>
                            <?php if (!empty($customer['address'])): ?>
                                <?php echo nl2br(htmlspecialchars($customer['address'])); ?><br>
                                <?php if (!empty($customer['city'])): ?>
                                    <?php echo htmlspecialchars($customer['city']); ?>
                                    <?php if (!empty($customer['postal_code'])): ?>
                                        , <?php echo htmlspecialchars($customer['postal_code']); ?>
                                    <?php endif; ?><br>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($customer['country']); ?>
                            <?php else: ?>
                                <span class="text-muted">Adres bilgisi belirtilmemiş</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <?php if (!empty($customer['notes'])): ?>
                    <div class="mb-4">
                        <h5 class="font-weight-bold">Notlar:</h5>
                        <p><?php echo nl2br(htmlspecialchars($customer['notes'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($customer['address']) && !empty($customer['city'])): ?>
                    <div class="mt-4">
                        <a href="https://www.google.com/maps/search/<?php echo urlencode($customer['address'] . ', ' . $customer['city'] . ', ' . $customer['country']); ?>" 
                           class="btn btn-sm btn-outline-primary" target="_blank">
                            <i class="fas fa-map-marker-alt"></i> Haritada Göster
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Müşteri Projeleri -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Müşteri Projeleri</h6>
            <a href="<?php echo BASE_URL; ?>?page=projects&action=add&customer_id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-primary shadow-sm">
                <i class="fas fa-plus fa-sm text-white-50"></i> Yeni Proje Ekle
            </a>
        </div>
        <div class="card-body">
            <?php if (count($projects) > 0): ?>
            <div class="table-responsive">
                <table class="table table-bordered" id="projectsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Proje Adı</th>
                            <th>Başlangıç Tarihi</th>
                            <th>Bitiş Tarihi</th>
                            <th>Sevkiyat Sayısı</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($project['name']); ?></td>
                            <td><?php echo formatDate($project['start_date']); ?></td>
                            <td>
                                <?php if (!empty($project['end_date'])): ?>
                                    <?php echo formatDate($project['end_date']); ?>
                                <?php else: ?>
                                    <span class="text-muted">Belirtilmemiş</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $project['shipment_count']; ?></td>
                            <td>
                                <?php echo getStatusBadge($project['status']); ?>
                            </td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>?page=projects&action=view&id=<?php echo $project['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="<?php echo BASE_URL; ?>?page=projects&action=edit&id=<?php echo $project['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Bu müşteriye ait proje bulunmamaktadır.
            </div>
            <div class="text-center mt-3">
                <a href="<?php echo BASE_URL; ?>?page=projects&action=add&customer_id=<?php echo $customer['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Yeni Proje Ekle
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Son Sevkiyatlar -->
    <?php if (count($shipments) > 0): ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Son Sevkiyatlar</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Sevkiyat Kodu</th>
                            <th>Proje</th>
                            <th>Yükleme Tarihi</th>
                            <th>Teslimat Tarihi</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shipments as $shipment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($shipment['shipment_code']); ?></td>
                            <td><?php echo htmlspecialchars($shipment['project_name']); ?></td>
                            <td><?php echo formatDateTime($shipment['loading_date']); ?></td>
                            <td>
                                <?php if (!empty($shipment['delivery_date'])): ?>
                                    <?php echo formatDateTime($shipment['delivery_date']); ?>
                                <?php else: ?>
                                    <span class="text-muted">Belirtilmemiş</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo getStatusBadge($shipment['status']); ?>
                            </td>
                            <td>
                                <a href="<?php echo BASE_URL; ?>?page=shipments&action=view&id=<?php echo $shipment['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
$(document).ready(function() {
    $('#projectsTable').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Turkish.json'
        },
        order: [[1, 'desc']],
        pageLength: 10
    });
});
</script>