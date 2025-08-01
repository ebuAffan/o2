<?php
/**
 * Lojistik Otomasyon Sistemi Müşteri Yönetimi Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Sayfalama için parametreler
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Arama parametresi
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';

// Sıralama parametreleri
$orderBy = isset($_GET['order_by']) ? sanitizeInput($_GET['order_by']) : 'company_name';
$orderDir = isset($_GET['order_dir']) ? sanitizeInput($_GET['order_dir']) : 'ASC';

// Geçerli sıralama alanları
$validOrderColumns = ['id', 'company_name', 'contact_name', 'email', 'phone', 'status', 'created_at'];
if (!in_array($orderBy, $validOrderColumns)) {
    $orderBy = 'company_name';
}

// Geçerli sıralama yönleri
$validOrderDirs = ['ASC', 'DESC'];
if (!in_array(strtoupper($orderDir), $validOrderDirs)) {
    $orderDir = 'ASC';
}

// Müşteri silme işlemi
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $customerId = (int)$_GET['id'];
    
    // CSRF token kontrolü
    if (!isset($_GET['csrf_token']) || !validateCsrfToken($_GET['csrf_token'])) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
        redirect(BASE_URL . '?page=customers');
        exit;
    }
    
    // Müşterinin projelerini kontrol etme
    $query = "SELECT COUNT(*) as count FROM projects WHERE customer_id = ?";
    $result = executeQuery($db, $query, [$customerId]);
    $projectCount = fetchOne($result)['count'];
    
    if ($projectCount > 0) {
        setFlashMessage('error', 'Bu müşteriye ait projeler bulunduğu için silinemez.');
    } else {
        // Müşteriyi silme
        $result = delete('customers', 'id = ?', [$customerId]);
        
        if ($result) {
            // Aktivite günlüğüne kayıt ekleme
            logActivity('delete', 'customer', $customerId, 'Müşteri silindi');
            
            setFlashMessage('success', 'Müşteri başarıyla silindi.');
        } else {
            setFlashMessage('error', 'Müşteri silinirken bir hata oluştu.');
        }
    }
    
    redirect(BASE_URL . '?page=customers');
    exit;
}

// Müşteri sayısını alma
$countQuery = "SELECT COUNT(*) as total FROM customers";
$countParams = [];

// Arama filtresi ekleme
if (!empty($search)) {
    $countQuery .= " WHERE company_name LIKE ? OR contact_name LIKE ? OR email LIKE ? OR phone LIKE ? OR tax_number LIKE ?";
    $searchParam = "%$search%";
    $countParams = [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam];
}

$countResult = executeQuery($db, $countQuery, $countParams);
$totalRecords = fetchOne($countResult)['total'];

// Toplam sayfa sayısını hesaplama
$totalPages = ceil($totalRecords / $perPage);

// Müşterileri alma
$query = "SELECT * FROM customers";
$params = [];

// Arama filtresi ekleme
if (!empty($search)) {
    $query .= " WHERE company_name LIKE ? OR contact_name LIKE ? OR email LIKE ? OR phone LIKE ? OR tax_number LIKE ?";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam];
}

// Sıralama ekleme
$query .= " ORDER BY $orderBy $orderDir";

// Sayfalama ekleme
$query .= " LIMIT $offset, $perPage";

$result = executeQuery($db, $query, $params);
$customers = fetchAll($result);

// Sayfa başlığı
$pageTitle = 'Müşteri Yönetimi';
?>

<div class="container-fluid">
    <!-- Sayfa Başlığı -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Müşteri Yönetimi</h1>
        <a href="<?php echo BASE_URL; ?>?page=customers&action=add" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
            <i class="fas fa-plus fa-sm text-white-50"></i> Yeni Müşteri Ekle
        </a>
    </div>
    
    <!-- İçerik -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Müşteri Listesi</h6>
            <div class="dropdown no-arrow">
                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                    <div class="dropdown-header">İşlemler:</div>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>?page=customers&action=export"><i class="fas fa-file-export fa-sm fa-fw me-2 text-gray-400"></i>Dışa Aktar</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>?page=customers&action=import"><i class="fas fa-file-import fa-sm fa-fw me-2 text-gray-400"></i>İçe Aktar</a>
                </div>
            </div>
        </div>
        <div class="card-body">
            <!-- Arama Formu -->
            <div class="row mb-3">
                <div class="col-md-6 offset-md-6">
                    <form action="<?php echo BASE_URL; ?>?page=customers" method="get" class="d-flex">
                        <input type="hidden" name="page" value="customers">
                        <input type="text" name="search" class="form-control" placeholder="Müşteri ara..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary ms-2"><i class="fas fa-search"></i></button>
                        <?php if (!empty($search)): ?>
                        <a href="<?php echo BASE_URL; ?>?page=customers" class="btn btn-secondary ms-2"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            
            <!-- Müşteri Tablosu -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>
                                <a href="<?php echo BASE_URL; ?>?page=customers&order_by=company_name&order_dir=<?php echo $orderBy == 'company_name' && $orderDir == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">
                                    Firma Adı
                                    <?php if ($orderBy == 'company_name'): ?>
                                    <i class="fas fa-sort-<?php echo $orderDir == 'ASC' ? 'up' : 'down'; ?> ms-1"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="<?php echo BASE_URL; ?>?page=customers&order_by=contact_name&order_dir=<?php echo $orderBy == 'contact_name' && $orderDir == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">
                                    İletişim Kişisi
                                    <?php if ($orderBy == 'contact_name'): ?>
                                    <i class="fas fa-sort-<?php echo $orderDir == 'ASC' ? 'up' : 'down'; ?> ms-1"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="<?php echo BASE_URL; ?>?page=customers&order_by=email&order_dir=<?php echo $orderBy == 'email' && $orderDir == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">
                                    E-posta
                                    <?php if ($orderBy == 'email'): ?>
                                    <i class="fas fa-sort-<?php echo $orderDir == 'ASC' ? 'up' : 'down'; ?> ms-1"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="<?php echo BASE_URL; ?>?page=customers&order_by=phone&order_dir=<?php echo $orderBy == 'phone' && $orderDir == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">
                                    Telefon
                                    <?php if ($orderBy == 'phone'): ?>
                                    <i class="fas fa-sort-<?php echo $orderDir == 'ASC' ? 'up' : 'down'; ?> ms-1"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>
                                <a href="<?php echo BASE_URL; ?>?page=customers&order_by=status&order_dir=<?php echo $orderBy == 'status' && $orderDir == 'ASC' ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>">
                                    Durum
                                    <?php if ($orderBy == 'status'): ?>
                                    <i class="fas fa-sort-<?php echo $orderDir == 'ASC' ? 'up' : 'down'; ?> ms-1"></i>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($customers) > 0): ?>
                            <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?php echo $customer['id']; ?></td>
                                <td>
                                    <a href="<?php echo BASE_URL; ?>?page=customers&action=view&id=<?php echo $customer['id']; ?>">
                                        <?php echo htmlspecialchars($customer['company_name']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($customer['contact_name']); ?></td>
                                <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $customer['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo $customer['status'] == 'active' ? 'Aktif' : 'Pasif'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="<?php echo BASE_URL; ?>?page=customers&action=view&id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-info" data-bs-toggle="tooltip" title="Görüntüle">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="<?php echo BASE_URL; ?>?page=customers&action=edit&id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="Düzenle">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="javascript:void(0);" onclick="confirmDelete(<?php echo $customer['id']; ?>)" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="Sil">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">Kayıtlı müşteri bulunamadı.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Sayfalama -->
            <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-center mt-4">
                <nav aria-label="Müşteri Sayfaları">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo BASE_URL; ?>?page=customers&p=1&search=<?php echo urlencode($search); ?>&order_by=<?php echo $orderBy; ?>&order_dir=<?php echo $orderDir; ?>" aria-label="İlk">
                                <span aria-hidden="true">&laquo;&laquo;</span>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo BASE_URL; ?>?page=customers&p=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&order_by=<?php echo $orderBy; ?>&order_dir=<?php echo $orderDir; ?>" aria-label="Önceki">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo BASE_URL; ?>?page=customers&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&order_by=<?php echo $orderBy; ?>&order_dir=<?php echo $orderDir; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo BASE_URL; ?>?page=customers&p=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&order_by=<?php echo $orderBy; ?>&order_dir=<?php echo $orderDir; ?>" aria-label="Sonraki">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo BASE_URL; ?>?page=customers&p=<?php echo $totalPages; ?>&search=<?php echo urlencode($search); ?>&order_by=<?php echo $orderBy; ?>&order_dir=<?php echo $orderDir; ?>" aria-label="Son">
                                <span aria-hidden="true">&raquo;&raquo;</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Müşteri silme onayı
function confirmDelete(customerId) {
    if (confirm('Bu müşteriyi silmek istediğinizden emin misiniz?')) {
        window.location.href = '<?php echo BASE_URL; ?>?page=customers&action=delete&id=' + customerId + '&csrf_token=<?php echo generateCsrfToken(); ?>';
    }
}
</script>