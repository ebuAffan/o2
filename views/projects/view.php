<?php
/**
 * Lojistik Otomasyon Sistemi Proje Görüntüleme
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Proje ID kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    setFlashMessage('error', 'Geçersiz proje ID.');
    redirect(BASE_URL . '?page=projects');
    exit;
}

$projectId = (int)$_GET['id'];

// Proje bilgilerini alma
$query = "SELECT p.*, c.company_name as customer_name, c.contact_name, c.email as customer_email, c.phone as customer_phone,
                 u.full_name as created_by_name
          FROM projects p 
          LEFT JOIN customers c ON p.customer_id = c.id 
          LEFT JOIN users u ON p.created_by = u.id
          WHERE p.id = ?";
$result = executeQuery($db, $query, [$projectId]);
$project = fetchOne($result);

if (!$project) {
    setFlashMessage('error', 'Proje bulunamadı.');
    redirect(BASE_URL . '?page=projects');
    exit;
}

// Proje sevkiyatlarını alma
$shipmentsQuery = "SELECT s.*, 
                          CONCAT(da.address_line_1, ', ', da.city) as delivery_address,
                          CONCAT(pa.address_line_1, ', ', pa.city) as pickup_address
                   FROM shipments s
                   LEFT JOIN addresses da ON s.delivery_address_id = da.id
                   LEFT JOIN addresses pa ON s.pickup_address_id = pa.id
                   WHERE s.project_id = ?
                   ORDER BY s.created_at DESC
                   LIMIT 10";
$shipmentsResult = executeQuery($db, $shipmentsQuery, [$projectId]);
$shipments = fetchAll($shipmentsResult);

// Proje istatistikleri
$statsQuery = "SELECT 
                   COUNT(*) as total_shipments,
                   SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_shipments,
                   SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as in_transit_shipments,
                   SUM(CASE WHEN status = 'planned' THEN 1 ELSE 0 END) as planned_shipments
               FROM shipments 
               WHERE project_id = ?";
$statsResult = executeQuery($db, $statsQuery, [$projectId]);
$stats = fetchOne($statsResult);

// Son aktiviteler
$activitiesQuery = "SELECT * FROM activity_logs 
                    WHERE entity_type = 'project' AND entity_id = ?
                    ORDER BY created_at DESC 
                    LIMIT 5";
$activitiesResult = executeQuery($db, $activitiesQuery, [$projectId]);
$activities = fetchAll($activitiesResult);

// Sayfa başlığı
$pageTitle = 'Proje Detayı - ' . $project['name'];

include ROOT_PATH . '/views/layout/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0"><?= htmlspecialchars($project['name']) ?></h1>
                <div>
                    <a href="<?= BASE_URL ?>?page=projects&action=edit&id=<?= $project['id'] ?>" class="btn btn-warning">
                        <i class="fas fa-edit"></i> Düzenle
                    </a>
                    <a href="<?= BASE_URL ?>?page=shipments&action=add&project_id=<?= $project['id'] ?>" class="btn btn-success">
                        <i class="fas fa-plus"></i> Sevkiyat Ekle
                    </a>
                    <a href="<?= BASE_URL ?>?page=projects" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Geri Dön
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- Proje Bilgileri -->
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-project-diagram"></i> Proje Bilgileri
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Proje Adı:</strong></td>
                                            <td><?= htmlspecialchars($project['name']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Müşteri:</strong></td>
                                            <td>
                                                <a href="<?= BASE_URL ?>?page=customers&action=view&id=<?= $project['customer_id'] ?>" class="text-decoration-none">
                                                    <?= htmlspecialchars($project['customer_name']) ?>
                                                </a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Durum:</strong></td>
                                            <td>
                                                <span class="badge bg-<?= getStatusColorClass($project['status']) ?> fs-6">
                                                    <?= translateStatus($project['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Öncelik:</strong></td>
                                            <td>
                                                <?php
                                                $priorityColors = [
                                                    'low' => 'secondary',
                                                    'medium' => 'info',
                                                    'high' => 'warning',
                                                    'urgent' => 'danger'
                                                ];
                                                $priorityTexts = [
                                                    'low' => 'Düşük',
                                                    'medium' => 'Orta',
                                                    'high' => 'Yüksek',
                                                    'urgent' => 'Acil'
                                                ];
                                                ?>
                                                <span class="badge bg-<?= $priorityColors[$project['priority']] ?> fs-6">
                                                    <?= $priorityTexts[$project['priority']] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Başlangıç Tarihi:</strong></td>
                                            <td><?= $project['start_date'] ? formatDate($project['start_date']) : '-' ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Bitiş Tarihi:</strong></td>
                                            <td><?= $project['end_date'] ? formatDate($project['end_date']) : '-' ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Bütçe:</strong></td>
                                            <td><?= $project['budget'] ? formatCurrency($project['budget']) : '-' ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Oluşturan:</strong></td>
                                            <td><?= htmlspecialchars($project['created_by_name']) ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <?php if (!empty($project['description'])): ?>
                                <hr>
                                <h6>Açıklama:</h6>
                                <p class="text-muted"><?= nl2br(htmlspecialchars($project['description'])) ?></p>
                            <?php endif; ?>
                            
                            <?php if (!empty($project['notes'])): ?>
                                <hr>
                                <h6>Notlar:</h6>
                                <p class="text-muted"><?= nl2br(htmlspecialchars($project['notes'])) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Sevkiyatlar -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-shipping-fast"></i> Son Sevkiyatlar
                            </h5>
                            <a href="<?= BASE_URL ?>?page=shipments&project_id=<?= $project['id'] ?>" class="btn btn-sm btn-outline-primary">
                                Tümünü Görüntüle
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($shipments)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-shipping-fast fa-2x text-muted mb-3"></i>
                                    <h6 class="text-muted">Henüz sevkiyat bulunmuyor</h6>
                                    <p class="text-muted">Bu proje için henüz sevkiyat eklenmemiş.</p>
                                    <a href="<?= BASE_URL ?>?page=shipments&action=add&project_id=<?= $project['id'] ?>" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> İlk Sevkiyatı Ekle
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Sevkiyat Kodu</th>
                                                <th>Alış Adresi</th>
                                                <th>Teslimat Adresi</th>
                                                <th>Durum</th>
                                                <th>Tarih</th>
                                                <th>İşlemler</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($shipments as $shipment): ?>
                                                <tr>
                                                    <td>
                                                        <a href="<?= BASE_URL ?>?page=shipments&action=view&id=<?= $shipment['id'] ?>" class="text-decoration-none">
                                                            <?= htmlspecialchars($shipment['shipment_code']) ?>
                                                        </a>
                                                    </td>
                                                    <td><?= htmlspecialchars($shipment['pickup_address'] ?: '-') ?></td>
                                                    <td><?= htmlspecialchars($shipment['delivery_address'] ?: '-') ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= getStatusColorClass($shipment['status']) ?>">
                                                            <?= translateStatus($shipment['status']) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= formatDateTime($shipment['created_at']) ?></td>
                                                    <td>
                                                        <a href="<?= BASE_URL ?>?page=shipments&action=view&id=<?= $shipment['id'] ?>" 
                                                           class="btn btn-sm btn-outline-primary" title="Görüntüle">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Yan Panel -->
                <div class="col-lg-4">
                    <!-- İstatistikler -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-chart-bar"></i> Proje İstatistikleri
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <h4 class="text-primary mb-1"><?= $stats['total_shipments'] ?></h4>
                                        <small class="text-muted">Toplam Sevkiyat</small>
                                    </div>
                                </div>
                                <div class="col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <h4 class="text-success mb-1"><?= $stats['delivered_shipments'] ?></h4>
                                        <small class="text-muted">Teslim Edildi</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-3">
                                        <h4 class="text-warning mb-1"><?= $stats['in_transit_shipments'] ?></h4>
                                        <small class="text-muted">Yolda</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="border rounded p-3">
                                        <h4 class="text-info mb-1"><?= $stats['planned_shipments'] ?></h4>
                                        <small class="text-muted">Planlandı</small>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($stats['total_shipments'] > 0): ?>
                                <hr>
                                <div class="progress mb-2">
                                    <?php 
                                    $deliveredPercentage = ($stats['delivered_shipments'] / $stats['total_shipments']) * 100;
                                    $inTransitPercentage = ($stats['in_transit_shipments'] / $stats['total_shipments']) * 100;
                                    $plannedPercentage = ($stats['planned_shipments'] / $stats['total_shipments']) * 100;
                                    ?>
                                    <div class="progress-bar bg-success" style="width: <?= $deliveredPercentage ?>%" title="Teslim Edildi: <?= number_format($deliveredPercentage, 1) ?>%"></div>
                                    <div class="progress-bar bg-primary" style="width: <?= $inTransitPercentage ?>%" title="Yolda: <?= number_format($inTransitPercentage, 1) ?>%"></div>
                                    <div class="progress-bar bg-info" style="width: <?= $plannedPercentage ?>%" title="Planlandı: <?= number_format($plannedPercentage, 1) ?>%"></div>
                                </div>
                                <small class="text-muted">Sevkiyat durumu dağılımı</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Müşteri Bilgileri -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-user-tie"></i> Müşteri Bilgileri
                            </h5>
                        </div>
                        <div class="card-body">
                            <h6><?= htmlspecialchars($project['customer_name']) ?></h6>
                            <?php if (!empty($project['contact_name'])): ?>
                                <p class="mb-1"><strong>İletişim:</strong> <?= htmlspecialchars($project['contact_name']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($project['customer_email'])): ?>
                                <p class="mb-1">
                                    <strong>E-posta:</strong> 
                                    <a href="mailto:<?= htmlspecialchars($project['customer_email']) ?>">
                                        <?= htmlspecialchars($project['customer_email']) ?>
                                    </a>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($project['customer_phone'])): ?>
                                <p class="mb-1">
                                    <strong>Telefon:</strong> 
                                    <a href="tel:<?= htmlspecialchars($project['customer_phone']) ?>">
                                        <?= htmlspecialchars($project['customer_phone']) ?>
                                    </a>
                                </p>
                            <?php endif; ?>
                            <hr>
                            <a href="<?= BASE_URL ?>?page=customers&action=view&id=<?= $project['customer_id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i> Müşteri Detayı
                            </a>
                        </div>
                    </div>

                    <!-- Son Aktiviteler -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-history"></i> Son Aktiviteler
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($activities)): ?>
                                <p class="text-muted text-center">Henüz aktivite bulunmuyor.</p>
                            <?php else: ?>
                                <div class="timeline">
                                    <?php foreach ($activities as $activity): ?>
                                        <div class="timeline-item mb-3">
                                            <div class="d-flex">
                                                <div class="flex-shrink-0">
                                                    <i class="fas fa-circle text-primary" style="font-size: 8px;"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <p class="mb-1 small"><?= htmlspecialchars($activity['description']) ?></p>
                                                    <small class="text-muted"><?= formatDateTime($activity['created_at']) ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 6px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}

.timeline-item {
    position: relative;
}
</style>

<?php include ROOT_PATH . '/views/layout/footer.php'; ?>