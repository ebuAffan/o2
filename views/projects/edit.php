<?php
/**
 * Lojistik Otomasyon Sistemi Proje Düzenleme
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
$query = "SELECT * FROM projects WHERE id = ?";
$result = executeQuery($db, $query, [$projectId]);
$project = fetchOne($result);

if (!$project) {
    setFlashMessage('error', 'Proje bulunamadı.');
    redirect(BASE_URL . '?page=projects');
    exit;
}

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
            // Projeyi güncelle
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
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $updated = update('projects', $projectData, 'id = ?', [$projectId]);
            
            if ($updated) {
                // Aktivite günlüğüne kayıt ekleme
                logActivity('update', 'project', $projectId, 'Proje güncellendi: ' . $name);
                
                setFlashMessage('success', 'Proje başarıyla güncellendi.');
                redirect(BASE_URL . '?page=projects&action=view&id=' . $projectId);
                exit;
            } else {
                setFlashMessage('error', 'Proje güncellenirken bir hata oluştu.');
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
$pageTitle = 'Proje Düzenle - ' . $project['name'];

include ROOT_PATH . '/views/layout/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Proje Düzenle</h1>
                <div>
                    <a href="<?= BASE_URL ?>?page=projects&action=view&id=<?= $project['id'] ?>" class="btn btn-info">
                        <i class="fas fa-eye"></i> Görüntüle
                    </a>
                    <a href="<?= BASE_URL ?>?page=projects" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Geri Dön
                    </a>
                </div>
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
                                                   value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : htmlspecialchars($project['name']) ?>" 
                                                   required maxlength="255">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="priority" class="form-label">Öncelik</label>
                                            <select class="form-select" id="priority" name="priority">
                                                <?php 
                                                $currentPriority = isset($_POST['priority']) ? $_POST['priority'] : $project['priority'];
                                                ?>
                                                <option value="low" <?= $currentPriority === 'low' ? 'selected' : '' ?>>Düşük</option>
                                                <option value="medium" <?= $currentPriority === 'medium' ? 'selected' : '' ?>>Orta</option>
                                                <option value="high" <?= $currentPriority === 'high' ? 'selected' : '' ?>>Yüksek</option>
                                                <option value="urgent" <?= $currentPriority === 'urgent' ? 'selected' : '' ?>>Acil</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Açıklama</label>
                                    <textarea class="form-control" id="description" name="description" rows="3" 
                                              maxlength="1000"><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : htmlspecialchars($project['description']) ?></textarea>
                                    <div class="form-text">Maksimum 1000 karakter</div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="customer_id" class="form-label">Müşteri <span class="text-danger">*</span></label>
                                            <select class="form-select" id="customer_id" name="customer_id" required>
                                                <option value="">Müşteri Seçin</option>
                                                <?php 
                                                $currentCustomerId = isset($_POST['customer_id']) ? $_POST['customer_id'] : $project['customer_id'];
                                                foreach ($customers as $customer): 
                                                ?>
                                                    <option value="<?= $customer['id'] ?>" 
                                                            <?= $currentCustomerId == $customer['id'] ? 'selected' : '' ?>>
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
                                                <?php 
                                                $currentStatus = isset($_POST['status']) ? $_POST['status'] : $project['status'];
                                                ?>
                                                <option value="planning" <?= $currentStatus === 'planning' ? 'selected' : '' ?>>Planlama</option>
                                                <option value="active" <?= $currentStatus === 'active' ? 'selected' : '' ?>>Aktif</option>
                                                <option value="completed" <?= $currentStatus === 'completed' ? 'selected' : '' ?>>Tamamlandı</option>
                                                <option value="cancelled" <?= $currentStatus === 'cancelled' ? 'selected' : '' ?>>İptal Edildi</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="start_date" class="form-label">Başlangıç Tarihi</label>
                                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                                   value="<?= isset($_POST['start_date']) ? $_POST['start_date'] : $project['start_date'] ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="end_date" class="form-label">Bitiş Tarihi</label>
                                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                                   value="<?= isset($_POST['end_date']) ? $_POST['end_date'] : $project['end_date'] ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label for="budget" class="form-label">Bütçe (₺)</label>
                                            <input type="number" class="form-control" id="budget" name="budget" 
                                                   value="<?= isset($_POST['budget']) ? $_POST['budget'] : $project['budget'] ?>" 
                                                   step="0.01" min="0">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notlar</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" 
                                              maxlength="2000"><?= isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : htmlspecialchars($project['notes']) ?></textarea>
                                    <div class="form-text">Maksimum 2000 karakter</div>
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="<?= BASE_URL ?>?page=projects&action=view&id=<?= $project['id'] ?>" class="btn btn-secondary me-md-2">
                                        <i class="fas fa-times"></i> İptal
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Değişiklikleri Kaydet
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
                                <i class="fas fa-info-circle"></i> Proje Bilgileri
                            </h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless table-sm">
                                <tr>
                                    <td><strong>Oluşturulma:</strong></td>
                                    <td><?= formatDateTime($project['created_at']) ?></td>
                                </tr>
                                <?php if ($project['updated_at']): ?>
                                <tr>
                                    <td><strong>Son Güncelleme:</strong></td>
                                    <td><?= formatDateTime($project['updated_at']) ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td><strong>Proje ID:</strong></td>
                                    <td>#<?= $project['id'] ?></td>
                                </tr>
                            </table>
                            
                            <hr>
                            
                            <h6>Durum Açıklamaları:</h6>
                            <ul class="list-unstyled small">
                                <li><span class="badge bg-info">Planlama</span> - Proje planlanıyor</li>
                                <li><span class="badge bg-primary">Aktif</span> - Proje devam ediyor</li>
                                <li><span class="badge bg-success">Tamamlandı</span> - Proje tamamlandı</li>
                                <li><span class="badge bg-danger">İptal Edildi</span> - Proje iptal edildi</li>
                            </ul>
                            
                            <hr>
                            
                            <h6>Öncelik Seviyeleri:</h6>
                            <ul class="list-unstyled small">
                                <li><span class="badge bg-secondary">Düşük</span> - Normal öncelik</li>
                                <li><span class="badge bg-info">Orta</span> - Orta öncelik</li>
                                <li><span class="badge bg-warning">Yüksek</span> - Yüksek öncelik</li>
                                <li><span class="badge bg-danger">Acil</span> - Acil öncelik</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-exclamation-triangle"></i> Uyarılar
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-warning" role="alert">
                                <small>
                                    <strong>Dikkat:</strong> Proje durumunu değiştirirken dikkatli olun. 
                                    Tamamlandı veya iptal edildi olarak işaretlenen projeler için yeni sevkiyat eklenemez.
                                </small>
                            </div>
                            
                            <div class="alert alert-info" role="alert">
                                <small>
                                    <strong>Bilgi:</strong> Proje müşterisini değiştirirken, 
                                    mevcut sevkiyatların etkilenebileceğini unutmayın.
                                </small>
                            </div>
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