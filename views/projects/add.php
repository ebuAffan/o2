<?php
/**
 * Lojistik Otomasyon Sistemi Proje Ekleme
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Form gönderildi mi kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!validateCsrfToken($_POST['csrf_token'])) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
    } else {
        // Form verilerini al ve temizle
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        $customer_id = (int)$_POST['customer_id'];
        $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $budget = !empty($_POST['budget']) ? (float)$_POST['budget'] : null;
        $status = sanitizeInput($_POST['status']);
        $priority = sanitizeInput($_POST['priority']);
        $notes = sanitizeInput($_POST['notes']);
        
        // Doğrulama
        $errors = [];
        
        if (empty($name)) {
            $errors[] = 'Proje adı zorunludur.';
        }
        
        if ($customer_id <= 0) {
            $errors[] = 'Müşteri seçimi zorunludur.';
        }
        
        if (!empty($start_date) && !empty($end_date)) {
            if (strtotime($start_date) > strtotime($end_date)) {
                $errors[] = 'Başlangıç tarihi bitiş tarihinden sonra olamaz.';
            }
        }
        
        // Müşterinin aktif olup olmadığını kontrol et
        if ($customer_id > 0) {
            $customerCheck = fetchOne("SELECT id FROM customers WHERE id = ? AND is_active = 1", [$customer_id]);
            if (!$customerCheck) {
                $errors[] = 'Seçilen müşteri bulunamadı veya aktif değil.';
            }
        }
        
        if (empty($errors)) {
            // Projeyi veritabanına ekle
            $projectData = [
                'name' => $name,
                'description' => $description,
                'customer_id' => $customer_id,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'budget' => $budget,
                'status' => $status,
                'priority' => $priority,
                'notes' => $notes,
                'created_by' => $_SESSION['user_id'],
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $projectId = insert('projects', $projectData);
            
            if ($projectId) {
                // Aktivite günlüğüne kayıt ekleme
                logActivity('create', 'project', $projectId, 'Yeni proje oluşturuldu: ' . $name);
                
                setFlashMessage('success', 'Proje başarıyla eklendi.');
                redirect(BASE_URL . '?page=projects&action=view&id=' . $projectId);
                exit;
            } else {
                setFlashMessage('error', 'Proje eklenirken bir hata oluştu.');
            }
        } else {
            foreach ($errors as $error) {
                setFlashMessage('error', $error);
            }
        }
    }
}

// Müşteri listesini al
$customersQuery = "SELECT id, company_name FROM customers WHERE is_active = 1 ORDER BY company_name";
$customersResult = executeQuery($db, $customersQuery);
$customers = fetchAll($customersResult);

// Sayfa başlığı
$pageTitle = 'Yeni Proje Ekle';

include ROOT_PATH . '/views/layout/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Yeni Proje Ekle</h1>
                <a href="<?= BASE_URL ?>?page=projects" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Geri Dön
                </a>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" id="projectForm">
                                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">Proje Adı <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" 
                                                   required maxlength="255">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="priority" class="form-label">Öncelik</label>
                                            <select class="form-select" id="priority" name="priority">
                                                <option value="low" <?= (isset($_POST['priority']) && $_POST['priority'] === 'low') ? 'selected' : '' ?>>Düşük</option>
                                                <option value="medium" <?= (isset($_POST['priority']) && $_POST['priority'] === 'medium') || !isset($_POST['priority']) ? 'selected' : '' ?>>Orta</option>
                                                <option value="high" <?= (isset($_POST['priority']) && $_POST['priority'] === 'high') ? 'selected' : '' ?>>Yüksek</option>
                                                <option value="urgent" <?= (isset($_POST['priority']) && $_POST['priority'] === 'urgent') ? 'selected' : '' ?>>Acil</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Açıklama</label>
                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                              maxlength="1000"><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                                    <div class="form-text">Maksimum 1000 karakter</div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="customer_id" class="form-label">Müşteri <span class="text-danger">*</span></label>
                                            <select class="form-select" id="customer_id" name="customer_id" required>
                                                <option value="">Müşteri Seçin</option>
                                                <?php foreach ($customers as $customer): ?>
                                                    <option value="<?= $customer['id'] ?>" 
                                                            <?= (isset($_POST['customer_id']) && $_POST['customer_id'] == $customer['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($customer['company_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="status" class="form-label">Durum</label>
                                            <select class="form-select" id="status" name="status">
                                                <option value="planning" <?= (isset($_POST['status']) && $_POST['status'] === 'planning') || !isset($_POST['status']) ? 'selected' : '' ?>>Planlama</option>
                                                <option value="active" <?= (isset($_POST['status']) && $_POST['status'] === 'active') ? 'selected' : '' ?>>Aktif</option>
                                                <option value="completed" <?= (isset($_POST['status']) && $_POST['status'] === 'completed') ? 'selected' : '' ?>>Tamamlandı</option>
                                                <option value="cancelled" <?= (isset($_POST['status']) && $_POST['status'] === 'cancelled') ? 'selected' : '' ?>>İptal Edildi</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="start_date" class="form-label">Başlangıç Tarihi</label>
                                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                                   value="<?= isset($_POST['start_date']) ? $_POST['start_date'] : '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="end_date" class="form-label">Bitiş Tarihi</label>
                                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                                   value="<?= isset($_POST['end_date']) ? $_POST['end_date'] : '' ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="budget" class="form-label">Bütçe (₺)</label>
                                            <input type="number" class="form-control" id="budget" name="budget" 
                                                   value="<?= isset($_POST['budget']) ? $_POST['budget'] : '' ?>" 
                                                   step="0.01" min="0">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notlar</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                                              maxlength="2000"><?= isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : '' ?></textarea>
                                    <div class="form-text">Maksimum 2000 karakter</div>
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="<?= BASE_URL ?>?page=projects" class="btn btn-secondary me-md-2">
                                        <i class="fas fa-times"></i> İptal
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Projeyi Kaydet
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-info-circle"></i> Bilgilendirme
                            </h5>
                        </div>
                        <div class="card-body">
                            <h6>Proje Durumları:</h6>
                            <ul class="list-unstyled">
                                <li><span class="badge bg-info">Planlama</span> - Proje planlanıyor</li>
                                <li><span class="badge bg-primary">Aktif</span> - Proje devam ediyor</li>
                                <li><span class="badge bg-success">Tamamlandı</span> - Proje tamamlandı</li>
                                <li><span class="badge bg-danger">İptal Edildi</span> - Proje iptal edildi</li>
                            </ul>
                            
                            <hr>
                            
                            <h6>Öncelik Seviyeleri:</h6>
                            <ul class="list-unstyled">
                                <li><span class="badge bg-secondary">Düşük</span> - Normal öncelik</li>
                                <li><span class="badge bg-info">Orta</span> - Orta öncelik</li>
                                <li><span class="badge bg-warning">Yüksek</span> - Yüksek öncelik</li>
                                <li><span class="badge bg-danger">Acil</span> - Acil öncelik</li>
                            </ul>
                            
                            <hr>
                            
                            <h6>İpuçları:</h6>
                            <ul class="small">
                                <li>Proje adı benzersiz olmalıdır</li>
                                <li>Başlangıç tarihi bitiş tarihinden önce olmalıdır</li>
                                <li>Bütçe alanı isteğe bağlıdır</li>
                                <li>Notlar alanında proje hakkında detaylı bilgi verebilirsiniz</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form doğrulama
document.getElementById('projectForm').addEventListener('submit', function(e) {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (startDate && endDate && new Date(startDate) > new Date(endDate)) {
        e.preventDefault();
        alert('Başlangıç tarihi bitiş tarihinden sonra olamaz.');
        return false;
    }
});

// Karakter sayacı
function updateCharacterCount(textareaId, maxLength) {
    const textarea = document.getElementById(textareaId);
    const currentLength = textarea.value.length;
    const remaining = maxLength - currentLength;
    
    let countElement = textarea.nextElementSibling;
    if (countElement && countElement.classList.contains('form-text')) {
        countElement.textContent = `${remaining} karakter kaldı (${currentLength}/${maxLength})`;
        
        if (remaining < 50) {
            countElement.classList.add('text-warning');
        } else {
            countElement.classList.remove('text-warning');
        }
        
        if (remaining < 0) {
            countElement.classList.add('text-danger');
            countElement.classList.remove('text-warning');
        } else {
            countElement.classList.remove('text-danger');
        }
    }
}

// Karakter sayacını başlat
document.getElementById('description').addEventListener('input', function() {
    updateCharacterCount('description', 1000);
});

document.getElementById('notes').addEventListener('input', function() {
    updateCharacterCount('notes', 2000);
});

// Sayfa yüklendiğinde karakter sayacını güncelle
document.addEventListener('DOMContentLoaded', function() {
    updateCharacterCount('description', 1000);
    updateCharacterCount('notes', 2000);
});
</script>

<?php include ROOT_PATH . '/views/layout/footer.php'; ?>