<?php
/**
 * Lojistik Otomasyon Sistemi Müşteri Düzenleme Sayfası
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

// Form gönderildi mi kontrolü
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
        redirect(BASE_URL . '?page=customers&action=edit&id=' . $customerId);
        exit;
    }
    
    // Form verilerini alma
    $companyName = isset($_POST['company_name']) ? sanitizeInput($_POST['company_name']) : '';
    $contactName = isset($_POST['contact_name']) ? sanitizeInput($_POST['contact_name']) : '';
    $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitizeInput($_POST['phone']) : '';
    $taxNumber = isset($_POST['tax_number']) ? sanitizeInput($_POST['tax_number']) : '';
    $taxOffice = isset($_POST['tax_office']) ? sanitizeInput($_POST['tax_office']) : '';
    $address = isset($_POST['address']) ? sanitizeInput($_POST['address']) : '';
    $city = isset($_POST['city']) ? sanitizeInput($_POST['city']) : '';
    $country = isset($_POST['country']) ? sanitizeInput($_POST['country']) : 'Türkiye';
    $postalCode = isset($_POST['postal_code']) ? sanitizeInput($_POST['postal_code']) : '';
    $website = isset($_POST['website']) ? sanitizeInput($_POST['website']) : '';
    $notes = isset($_POST['notes']) ? sanitizeInput($_POST['notes']) : '';
    $status = isset($_POST['status']) ? sanitizeInput($_POST['status']) : 'active';
    
    // Zorunlu alanları kontrol etme
    $errors = [];
    
    if (empty($companyName)) {
        $errors[] = 'Firma adı gereklidir.';
    }
    
    if (empty($contactName)) {
        $errors[] = 'İletişim kişisi gereklidir.';
    }
    
    if (empty($email)) {
        $errors[] = 'E-posta adresi gereklidir.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Geçerli bir e-posta adresi giriniz.';
    }
    
    if (empty($phone)) {
        $errors[] = 'Telefon numarası gereklidir.';
    }
    
    // E-posta adresi benzersiz mi kontrolü (kendi e-postası hariç)
    $query = "SELECT COUNT(*) as count FROM customers WHERE email = ? AND id != ?";
    $result = executeQuery($db, $query, [$email, $customerId]);
    $emailCount = fetchOne($result)['count'];
    
    if ($emailCount > 0) {
        $errors[] = 'Bu e-posta adresi zaten başka bir müşteri tarafından kullanılıyor.';
    }
    
    // Hata yoksa müşteriyi güncelleme
    if (empty($errors)) {
        $data = [
            'company_name' => $companyName,
            'contact_name' => $contactName,
            'email' => $email,
            'phone' => $phone,
            'tax_number' => $taxNumber,
            'tax_office' => $taxOffice,
            'address' => $address,
            'city' => $city,
            'country' => $country,
            'postal_code' => $postalCode,
            'website' => $website,
            'notes' => $notes,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $updated = update('customers', $data, 'id = ?', [$customerId]);
        
        if ($updated) {
            // Aktivite günlüğüne kayıt ekleme
            logActivity('update', 'customer', $customerId, 'Müşteri güncellendi: ' . $companyName);
            
            setFlashMessage('success', 'Müşteri bilgileri başarıyla güncellendi.');
            redirect(BASE_URL . '?page=customers&action=view&id=' . $customerId);
            exit;
        } else {
            setFlashMessage('error', 'Müşteri güncellenirken bir hata oluştu.');
        }
    }
}

// Sayfa başlığı
$pageTitle = 'Müşteri Düzenle: ' . $customer['company_name'];
?>

<div class="container-fluid">
    <!-- Sayfa Başlığı -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Müşteri Düzenle: <?php echo htmlspecialchars($customer['company_name']); ?></h1>
        <div>
            <a href="<?php echo BASE_URL; ?>?page=customers&action=view&id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-info shadow-sm">
                <i class="fas fa-eye fa-sm text-white-50"></i> Müşteri Detayları
            </a>
            <a href="<?php echo BASE_URL; ?>?page=customers" class="btn btn-sm btn-secondary shadow-sm ml-2">
                <i class="fas fa-arrow-left fa-sm text-white-50"></i> Müşteri Listesine Dön
            </a>
        </div>
    </div>
    
    <!-- İçerik -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Müşteri Bilgileri</h6>
        </div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <form action="<?php echo BASE_URL; ?>?page=customers&action=edit&id=<?php echo $customer['id']; ?>" method="post" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                
                <div class="row">
                    <!-- Temel Bilgiler -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="company_name" class="form-label">Firma Adı <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="company_name" name="company_name" value="<?php echo htmlspecialchars($customer['company_name']); ?>" required>
                            <div class="invalid-feedback">Firma adı gereklidir.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="contact_name" class="form-label">İletişim Kişisi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="contact_name" name="contact_name" value="<?php echo htmlspecialchars($customer['contact_name']); ?>" required>
                            <div class="invalid-feedback">İletişim kişisi gereklidir.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">E-posta <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                            <div class="invalid-feedback">Geçerli bir e-posta adresi giriniz.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">Telefon <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                            <div class="invalid-feedback">Telefon numarası gereklidir.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="website" class="form-label">Web Sitesi</label>
                            <input type="url" class="form-control" id="website" name="website" value="<?php echo htmlspecialchars($customer['website']); ?>">
                        </div>
                    </div>
                    
                    <!-- Vergi ve Adres Bilgileri -->
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="tax_number" class="form-label">Vergi Numarası</label>
                            <input type="text" class="form-control" id="tax_number" name="tax_number" value="<?php echo htmlspecialchars($customer['tax_number']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="tax_office" class="form-label">Vergi Dairesi</label>
                            <input type="text" class="form-control" id="tax_office" name="tax_office" value="<?php echo htmlspecialchars($customer['tax_office']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Adres</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($customer['address']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="city" class="form-label">Şehir</label>
                                    <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($customer['city']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="postal_code" class="form-label">Posta Kodu</label>
                                    <input type="text" class="form-control" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($customer['postal_code']); ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="country" class="form-label">Ülke</label>
                            <input type="text" class="form-control" id="country" name="country" value="<?php echo htmlspecialchars($customer['country']); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Ek Bilgiler -->
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notlar</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo htmlspecialchars($customer['notes']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Durum</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?php echo ($customer['status'] == 'active') ? 'selected' : ''; ?>>Aktif</option>
                                <option value="inactive" <?php echo ($customer['status'] == 'inactive') ? 'selected' : ''; ?>>Pasif</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <a href="<?php echo BASE_URL; ?>?page=customers&action=view&id=<?php echo $customer['id']; ?>" class="btn btn-secondary me-md-2">İptal</a>
                    <button type="submit" class="btn btn-primary">Değişiklikleri Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Form doğrulama
(function() {
    'use strict';
    
    // Fetch all the forms we want to apply custom Bootstrap validation styles to
    var forms = document.querySelectorAll('.needs-validation');
    
    // Loop over them and prevent submission
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
})();
</script>