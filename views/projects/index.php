<?php
/**
 * Lojistik Otomasyon Sistemi Proje Yönetimi
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Sayfalama ayarları
$perPage = 20;
$page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$offset = ($page - 1) * $perPage;

// Arama ve filtreleme
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$customer = isset($_GET['customer']) ? (int)$_GET['customer'] : 0;

// Sıralama
$sortBy = isset($_GET['sort']) ? sanitizeInput($_GET['sort']) : 'created_at';
$sortOrder = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// İzin verilen sıralama alanları
$allowedSorts = ['name', 'customer_name', 'start_date', 'end_date', 'status', 'created_at'];
if (!in_array($sortBy, $allowedSorts)) {
    $sortBy = 'created_at';
}

// WHERE koşulları oluşturma
$whereConditions = [];
$params = [];

if (!empty($search)) {
    $whereConditions[] = "(p.name LIKE ? OR p.description LIKE ? OR c.company_name LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($status)) {
    $whereConditions[] = "p.status = ?";
    $params[] = $status;
}

if ($customer > 0) {
    $whereConditions[] = "p.customer_id = ?";
    $params[] = $customer;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Toplam kayıt sayısını alma
$countQuery = "SELECT COUNT(*) as total FROM projects p 
               LEFT JOIN customers c ON p.customer_id = c.id 
               $whereClause";
$totalResult = executeQuery($db, $countQuery, $params);
$totalRecords = fetchOne($totalResult)['total'];
$totalPages = ceil($totalRecords / $perPage);

// Projeleri getirme
$query = "SELECT p.*, c.company_name as customer_name,
                 (SELECT COUNT(*) FROM shipments WHERE project_id = p.id) as shipment_count
          FROM projects p 
          LEFT JOIN customers c ON p.customer_id = c.id 
          $whereClause 
          ORDER BY $sortBy $sortOrder 
          LIMIT $perPage OFFSET $offset";

$result = executeQuery($db, $query, $params);
$projects = fetchAll($result);

// Müşteri listesini alma (filtreleme için)
$customersQuery = "SELECT id, company_name FROM customers WHERE is_active = 1 ORDER BY company_name";
$customersResult = executeQuery($db, $customersQuery);
$customers = fetchAll($customersResult);

// Sayfa başlığı
$pageTitle = 'Proje Yönetimi';

include ROOT_PATH . '/views/layout/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Proje Yönetimi</h1>
                <div>
                    <a href="<?= BASE_URL ?>?page=projects&action=add" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Yeni Proje
                    </a>
                    <a href="<?= BASE_URL ?>?page=projects&action=export" class="btn btn-success">
                        <i class="fas fa-download"></i> Dışa Aktar
                    </a>
                </div>
            </div>

            <!-- Arama ve Filtreleme -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="page" value="projects">
                        
                        <div class="col-md-4">
                            <label for="search" class="form-label">Arama</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Proje adı, açıklama veya müşteri adı...">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="status" class="form-label">Durum</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Tüm Durumlar</option>
                                <option value="planning" <?= $status === 'planning' ? 'selected' : '' ?>>Planlama</option>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
                                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Tamamlandı</option>
                                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>İptal Edildi</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="customer" class="form-label">Müşteri</label>
                            <select class="form-select" id="customer" name="customer">
                                <option value="">Tüm Müşteriler</option>
                                <?php foreach ($customers as $cust): ?>
                                    <option value="<?= $cust['id'] ?>" <?= $customer == $cust['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cust['company_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Ara
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Proje Listesi -->
            <div class="card">
                <div class="card-body">
                    <?php if (empty($projects)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Proje bulunamadı</h5>
                            <p class="text-muted">Henüz hiç proje eklenmemiş veya arama kriterlerinize uygun proje bulunmuyor.</p>
                            <a href="<?= BASE_URL ?>?page=projects&action=add" class="btn btn-primary">
                                <i class="fas fa-plus"></i> İlk Projeyi Ekle
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>
                                            <a href="?page=projects&sort=name&order=<?= $sortBy === 'name' && $sortOrder === 'ASC' ? 'desc' : 'asc' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $status ? '&status=' . urlencode($status) : '' ?><?= $customer ? '&customer=' . $customer : '' ?>" 
                                               class="text-decoration-none text-dark">
                                                Proje Adı
                                                <?php if ($sortBy === 'name'): ?>
                                                    <i class="fas fa-sort-<?= $sortOrder === 'ASC' ? 'up' : 'down' ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?page=projects&sort=customer_name&order=<?= $sortBy === 'customer_name' && $sortOrder === 'ASC' ? 'desc' : 'asc' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $status ? '&status=' . urlencode($status) : '' ?><?= $customer ? '&customer=' . $customer : '' ?>" 
                                               class="text-decoration-none text-dark">
                                                Müşteri
                                                <?php if ($sortBy === 'customer_name'): ?>
                                                    <i class="fas fa-sort-<?= $sortOrder === 'ASC' ? 'up' : 'down' ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?page=projects&sort=start_date&order=<?= $sortBy === 'start_date' && $sortOrder === 'ASC' ? 'desc' : 'asc' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $status ? '&status=' . urlencode($status) : '' ?><?= $customer ? '&customer=' . $customer : '' ?>" 
                                               class="text-decoration-none text-dark">
                                                Başlangıç Tarihi
                                                <?php if ($sortBy === 'start_date'): ?>
                                                    <i class="fas fa-sort-<?= $sortOrder === 'ASC' ? 'up' : 'down' ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?page=projects&sort=end_date&order=<?= $sortBy === 'end_date' && $sortOrder === 'ASC' ? 'desc' : 'asc' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $status ? '&status=' . urlencode($status) : '' ?><?= $customer ? '&customer=' . $customer : '' ?>" 
                                               class="text-decoration-none text-dark">
                                                Bitiş Tarihi
                                                <?php if ($sortBy === 'end_date'): ?>
                                                    <i class="fas fa-sort-<?= $sortOrder === 'ASC' ? 'up' : 'down' ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>
                                            <a href="?page=projects&sort=status&order=<?= $sortBy === 'status' && $sortOrder === 'ASC' ? 'desc' : 'asc' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $status ? '&status=' . urlencode($status) : '' ?><?= $customer ? '&customer=' . $customer : '' ?>" 
                                               class="text-decoration-none text-dark">
                                                Durum
                                                <?php if ($sortBy === 'status'): ?>
                                                    <i class="fas fa-sort-<?= $sortOrder === 'ASC' ? 'up' : 'down' ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>Sevkiyat Sayısı</th>
                                        <th>
                                            <a href="?page=projects&sort=created_at&order=<?= $sortBy === 'created_at' && $sortOrder === 'ASC' ? 'desc' : 'asc' ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $status ? '&status=' . urlencode($status) : '' ?><?= $customer ? '&customer=' . $customer : '' ?>" 
                                               class="text-decoration-none text-dark">
                                                Oluşturulma Tarihi
                                                <?php if ($sortBy === 'created_at'): ?>
                                                    <i class="fas fa-sort-<?= $sortOrder === 'ASC' ? 'up' : 'down' ?>"></i>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($projects as $project): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($project['name']) ?></strong>
                                                <?php if (!empty($project['description'])): ?>
                                                    <br><small class="text-muted"><?= htmlspecialchars(truncateText($project['description'], 50)) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($project['customer_name']) ?></td>
                                            <td><?= $project['start_date'] ? formatDate($project['start_date']) : '-' ?></td>
                                            <td><?= $project['end_date'] ? formatDate($project['end_date']) : '-' ?></td>
                                            <td>
                                                <span class="badge bg-<?= getStatusColorClass($project['status']) ?>">
                                                    <?= translateStatus($project['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= $project['shipment_count'] ?></span>
                                            </td>
                                            <td><?= formatDateTime($project['created_at']) ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="<?= BASE_URL ?>?page=projects&action=view&id=<?= $project['id'] ?>" 
                                                       class="btn btn-outline-primary" title="Görüntüle">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="<?= BASE_URL ?>?page=projects&action=edit&id=<?= $project['id'] ?>" 
                                                       class="btn btn-outline-warning" title="Düzenle">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="<?= BASE_URL ?>?page=projects&action=delete&id=<?= $project['id'] ?>&csrf_token=<?= generateCsrfToken() ?>" 
                                                       class="btn btn-outline-danger" title="Sil"
                                                       onclick="return confirm('Bu projeyi silmek istediğinizden emin misiniz?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Sayfalama -->
                        <?php if ($totalPages > 1): ?>
                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <div>
                                    <small class="text-muted">
                                        Toplam <?= $totalRecords ?> kayıttan <?= $offset + 1 ?>-<?= min($offset + $perPage, $totalRecords) ?> arası gösteriliyor
                                    </small>
                                </div>
                                <nav>
                                    <?= generatePagination($totalRecords, $page, $perPage, BASE_URL . '?page=projects' . ($search ? '&search=' . urlencode($search) : '') . ($status ? '&status=' . urlencode($status) : '') . ($customer ? '&customer=' . $customer : '') . '&p') ?>
                                </nav>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/views/layout/footer.php'; ?>