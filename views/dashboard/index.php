<?php
/**
 * Lojistik Otomasyon Sistemi Dashboard Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// İstatistikleri alma
$stats = [];

// Aktif projeler sayısı
$query = "SELECT COUNT(*) as count FROM projects WHERE status = 'active'";
$result = executeQuery($query);
$stats['active_projects'] = $result ? $result[0]['count'] : 0;

// Toplam müşteri sayısı
$query = "SELECT COUNT(*) as count FROM customers";
$result = executeQuery($query);
$stats['total_customers'] = $result ? $result[0]['count'] : 0;

// Toplam araç sayısı
$query = "SELECT COUNT(*) as count FROM vehicles";
$result = executeQuery($query);
$stats['total_vehicles'] = $result ? $result[0]['count'] : 0;

// Aktif sevkiyat sayısı
$query = "SELECT COUNT(*) as count FROM shipments WHERE status IN ('preparing', 'in_transit')";
$result = executeQuery($query);
$stats['active_shipments'] = $result ? $result[0]['count'] : 0;

// Toplam depo sayısı
$query = "SELECT COUNT(*) as count FROM warehouses";
$result = executeQuery($query);
$stats['total_warehouses'] = $result ? $result[0]['count'] : 0;

// Toplam ürün sayısı
$query = "SELECT COUNT(*) as count FROM products";
$result = executeQuery($query);
$stats['total_products'] = $result ? $result[0]['count'] : 0;

// Son 5 sevkiyat
$query = "SELECT s.*, c.company_name, v.plate_number, u.full_name as driver_name 
          FROM shipments s 
          LEFT JOIN projects p ON s.project_id = p.id 
          LEFT JOIN customers c ON p.customer_id = c.id 
          LEFT JOIN vehicles v ON s.vehicle_id = v.id 
          LEFT JOIN drivers d ON s.driver_id = d.id 
          LEFT JOIN users u ON d.user_id = u.id 
          ORDER BY s.created_at DESC LIMIT 5";
$result = executeQuery($query);
$recentShipments = $result ? $result : [];

// Son 5 aktivite
$query = "SELECT al.*, u.full_name 
          FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.id 
          ORDER BY al.created_at DESC LIMIT 5";
$result = executeQuery($query);
$recentActivities = $result ? $result : [];

// Sayfa başlığı
$pageTitle = 'Dashboard';
?>

<div class="row">
    <!-- İstatistik Kartları -->
    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Aktif Projeler</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['active_projects']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-project-diagram fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Müşteriler</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_customers']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Araçlar</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_vehicles']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-truck fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Aktif Sevkiyatlar</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['active_shipments']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-shipping-fast fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Depolar</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_warehouses']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-warehouse fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card border-left-secondary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">Ürünler</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_products']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-boxes fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Son Sevkiyatlar -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Son Sevkiyatlar</h6>
                <a href="<?php echo BASE_URL; ?>?page=shipments" class="btn btn-sm btn-primary">
                    <i class="fas fa-list fa-sm"></i> Tümünü Gör
                </a>
            </div>
            <div class="card-body">
                <?php if (count($recentShipments) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Sevkiyat No</th>
                                <th>Müşteri</th>
                                <th>Araç/Sürücü</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentShipments as $shipment): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>?page=shipments&action=view&id=<?php echo $shipment['id']; ?>">
                                        <?php echo $shipment['shipment_code']; ?>
                                    </a>
                                </td>
                                <td><?php echo $shipment['company_name']; ?></td>
                                <td>
                                    <?php echo $shipment['plate_number']; ?>
                                    <?php if (!empty($shipment['driver_name'])): ?>
                                    <br><small><?php echo $shipment['driver_name']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo getStatusBadgeClass($shipment['status']); ?>">
                                        <?php echo translateShipmentStatus($shipment['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($shipment['created_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i> Henüz sevkiyat kaydı bulunmamaktadır.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Son Aktiviteler -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Son Aktiviteler</h6>
            </div>
            <div class="card-body">
                <?php if (count($recentActivities) > 0): ?>
                <div class="activity-timeline">
                    <?php foreach ($recentActivities as $activity): ?>
                    <div class="activity-item mb-3 pb-3 border-bottom">
                        <div class="d-flex">
                            <div class="activity-icon me-3">
                                <i class="<?php echo getActivityIcon($activity['action']); ?> fa-fw"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    <?php echo $activity['description']; ?>
                                </div>
                                <div class="activity-subtitle text-muted small">
                                    <span><?php echo $activity['full_name']; ?></span> &bull;
                                    <span><?php echo formatDateTime($activity['created_at']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i> Henüz aktivite kaydı bulunmamaktadır.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Harita -->
    <div class="col-lg-12 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Araç Konumları</h6>
            </div>
            <div class="card-body">
                <div id="vehicleMap" style="height: 400px;"></div>
            </div>
        </div>
    </div>
</div>

<script>
// Harita yükleme
document.addEventListener('DOMContentLoaded', function() {
    // Harita oluşturma
    var map = L.map('vehicleMap').setView([39.9334, 32.8597], 6); // Türkiye merkezi
    
    // OpenStreetMap katmanı ekleme
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    
    // Örnek araç konumları (gerçek uygulamada AJAX ile alınabilir)
    var vehicles = [
        {id: 1, plate: '34ABC123', lat: 41.0082, lng: 28.9784, status: 'active', driver: 'Ahmet Yılmaz'},
        {id: 2, plate: '06DEF456', lat: 39.9334, lng: 32.8597, status: 'active', driver: 'Mehmet Kaya'},
        {id: 3, plate: '35GHI789', lat: 38.4192, lng: 27.1287, status: 'maintenance', driver: 'Ali Demir'},
        {id: 4, plate: '01JKL012', lat: 37.0000, lng: 35.3213, status: 'active', driver: 'Hasan Şahin'}
    ];
    
    // Araç işaretleyicileri ekleme
    vehicles.forEach(function(vehicle) {
        var icon = L.divIcon({
            className: 'vehicle-marker',
            html: '<div class="marker-icon ' + (vehicle.status === 'active' ? 'active' : 'inactive') + '"><i class="fas fa-truck"></i></div>',
            iconSize: [30, 30],
            iconAnchor: [15, 15]
        });
        
        var marker = L.marker([vehicle.lat, vehicle.lng], {icon: icon}).addTo(map);
        
        // Popup içeriği
        var popupContent = '<div class="vehicle-popup">' +
            '<h6>' + vehicle.plate + '</h6>' +
            '<p><strong>Sürücü:</strong> ' + vehicle.driver + '</p>' +
            '<p><strong>Durum:</strong> ' + (vehicle.status === 'active' ? 'Aktif' : 'Bakımda') + '</p>' +
            '<a href="' + BASE_URL + '?page=vehicles&action=view&id=' + vehicle.id + '" class="btn btn-sm btn-primary">Detaylar</a>' +
            '</div>';
        
        marker.bindPopup(popupContent);
    });
});
</script>

<style>
/* Harita işaretleyici stilleri */
.vehicle-marker {
    background: transparent;
}

.marker-icon {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background-color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 0 5px rgba(0, 0, 0, 0.3);
}

.marker-icon.active {
    background-color: #28a745;
    color: white;
}

.marker-icon.inactive {
    background-color: #dc3545;
    color: white;
}

.vehicle-popup h6 {
    margin-bottom: 10px;
    border-bottom: 1px solid #eee;
    padding-bottom: 5px;
}

.vehicle-popup p {
    margin-bottom: 5px;
    font-size: 0.9rem;
}

/* İstatistik kartları */
.border-left-primary {
    border-left: 4px solid #4e73df !important;
}

.border-left-success {
    border-left: 4px solid #1cc88a !important;
}

.border-left-info {
    border-left: 4px solid #36b9cc !important;
}

.border-left-warning {
    border-left: 4px solid #f6c23e !important;
}

.border-left-danger {
    border-left: 4px solid #e74a3b !important;
}

.border-left-secondary {
    border-left: 4px solid #858796 !important;
}

/* Aktivite zaman çizelgesi */
.activity-timeline {
    position: relative;
}

.activity-item {
    position: relative;
}

.activity-icon {
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #f8f9fc;
    border-radius: 50%;
}
</style>