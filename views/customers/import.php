<?php
/**
 * Lojistik Otomasyon Sistemi Müşteri İçe Aktarma Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Yükleme dizini kontrolü
if (!file_exists(UPLOAD_PATH . '/temp')) {
    mkdir(UPLOAD_PATH . '/temp', 0755, true);
}

$importedCount = 0;
$errors = [];
$preview = [];
$hasPreview = false;

// Form gönderildi mi kontrolü
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        setFlashMessage('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
        redirect(BASE_URL . '?page=customers&action=import');
        exit;
    }
    
    // Dosya yükleme işlemi
    if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] == 0) {
        $fileName = $_FILES['import_file']['name'];
        $fileType = $_FILES['import_file']['type'];
        $fileSize = $_FILES['import_file']['size'];
        $fileTmpName = $_FILES['import_file']['tmp_name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        // Dosya türü kontrolü
        if ($fileExt != 'csv') {
            $errors[] = 'Sadece CSV dosyaları yüklenebilir.';
        } else {
            // Dosyayı geçici dizine taşıma
            $newFileName = 'customer_import_' . date('YmdHis') . '.csv';
            $uploadPath = UPLOAD_PATH . '/temp/' . $newFileName;
            
            if (move_uploaded_file($fileTmpName, $uploadPath)) {
                // CSV dosyasını okuma
                $file = fopen($uploadPath, 'r');
                
                if ($file) {
                    // Başlık satırını okuma
                    $headers = fgetcsv($file, 0, ',');
                    
                    // Gerekli sütunların varlığını kontrol etme
                    $requiredColumns = ['company_name', 'contact_name', 'email', 'phone'];
                    $missingColumns = [];
                    
                    foreach ($requiredColumns as $column) {
                        if (!in_array($column, $headers)) {
                            $missingColumns[] = $column;
                        }
                    }
                    
                    if (!empty($missingColumns)) {
                        $errors[] = 'CSV dosyasında gerekli sütunlar eksik: ' . implode(', ', $missingColumns);
                    } else {
                        // Önizleme için ilk 5 satırı okuma
                        $rowCount = 0;
                        $preview = [];
                        
                        while (($row = fgetcsv($file, 0, ',')) !== false && $rowCount < 5) {
                            $rowData = [];
                            foreach ($headers as $index => $header) {
                                $rowData[$header] = isset($row[$index]) ? $row[$index] : '';
                            }
                            $preview[] = $rowData;
                            $rowCount++;
                        }
                        
                        $hasPreview = true;
                        
                        // İçe aktarma işlemi
                        if (isset($_POST['confirm_import']) && $_POST['confirm_import'] == '1') {
                            // Dosyayı baştan okuma
                            fseek($file, 0);
                            // Başlık satırını atlama
                            fgetcsv($file, 0, ',');
                            
                            $importedCount = 0;
                            $errorCount = 0;
                            
                            while (($row = fgetcsv($file, 0, ',')) !== false) {
                                $rowData = [];
                                foreach ($headers as $index => $header) {
                                    $rowData[$header] = isset($row[$index]) ? sanitizeInput($row[$index]) : '';
                                }
                                
                                // Zorunlu alanları kontrol etme
                                if (empty($rowData['company_name']) || empty($rowData['contact_name']) || 
                                    empty($rowData['email']) || empty($rowData['phone'])) {
                                    $errorCount++;
                                    continue;
                                }
                                
                                // E-posta formatını kontrol etme
                                if (!filter_var($rowData['email'], FILTER_VALIDATE_EMAIL)) {
                                    $errorCount++;
                                    continue;
                                }
                                
                                // E-posta adresi benzersiz mi kontrolü
                                $query = "SELECT COUNT(*) as count FROM customers WHERE email = ?";
                                $result = executeQuery($db, $query, [$rowData['email']]);
                                $emailCount = fetchOne($result)['count'];
                                
                                if ($emailCount > 0) {
                                    $errorCount++;
                                    continue;
                                }
                                
                                // Müşteri verilerini hazırlama
                                $customerData = [
                                    'company_name' => $rowData['company_name'],
                                    'contact_name' => $rowData['contact_name'],
                                    'email' => $rowData['email'],
                                    'phone' => $rowData['phone'],
                                    'tax_number' => isset($rowData['tax_number']) ? $rowData['tax_number'] : '',
                                    'tax_office' => isset($rowData['tax_office']) ? $rowData['tax_office'] : '',
                                    'address' => isset($rowData['address']) ? $rowData['address'] : '',
                                    'city' => isset($rowData['city']) ? $rowData['city'] : '',
                                    'country' => isset($rowData['country']) ? $rowData['country'] : 'Türkiye',
                                    'postal_code' => isset($rowData['postal_code']) ? $rowData['postal_code'] : '',
                                    'website' => isset($rowData['website']) ? $rowData['website'] : '',
                                    'notes' => isset($rowData['notes']) ? $rowData['notes'] : '',
                                    'status' => isset($rowData['status']) && in_array($rowData['status'], ['active', 'inactive']) ? $rowData['status'] : 'active',
                                    'created_at' => date('Y-m-d H:i:s'),
                                    'updated_at' => date('Y-m-d H:i:s')
                                ];
                                
                                // Müşteriyi veritabanına ekleme
                                $customerId = insert('customers', $customerData);
                                
                                if ($customerId) {
                                    $importedCount++;
                                } else {
                                    $errorCount++;
                                }
                            }
                            
                            // Aktivite günlüğüne kayıt ekleme
                            logActivity('import', 'customer', 0, $importedCount . ' müşteri içe aktarıldı');
                            
                            setFlashMessage('success', $importedCount . ' müşteri başarıyla içe aktarıldı. ' . 
                                            ($errorCount > 0 ? $errorCount . ' müşteri içe aktarılamadı.' : ''));
                            
                            // Geçici dosyayı silme
                            unlink($uploadPath);
                            
                            redirect(BASE_URL . '?page=customers');
                            exit;
                        }
                    }
                    
                    fclose($file);
                } else {
                    $errors[] = 'CSV dosyası açılamadı.';
                }
            } else {
                $errors[] = 'Dosya yüklenirken bir hata oluştu.';
            }
        }
    } else {
        $errors[] = 'Lütfen bir CSV dosyası seçin.';
    }
}

// Sayfa başlığı
$pageTitle = 'Müşteri İçe Aktarma';
?>

<div class="container-fluid">
    <!-- Sayfa Başlığı -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Müşteri İçe Aktarma</h1>
        <a href="<?php echo BASE_URL; ?>?page=customers" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
            <i class="fas fa-arrow-left fa-sm text-white-50"></i> Müşteri Listesine Dön
        </a>
    </div>
    
    <!-- İçerik -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">CSV Dosyası Yükle</h6>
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
            
            <?php if (!$hasPreview): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> CSV dosyanız aşağıdaki sütunları içermelidir: <strong>company_name, contact_name, email, phone</strong>. 
                İsteğe bağlı sütunlar: tax_number, tax_office, address, city, country, postal_code, website, notes, status.
            </div>
            
            <form action="<?php echo BASE_URL; ?>?page=customers&action=import" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                
                <div class="mb-3">
                    <label for="import_file" class="form-label">CSV Dosyası Seçin</label>
                    <input type="file" class="form-control" id="import_file" name="import_file" accept=".csv" required>
                    <div class="form-text">Sadece CSV formatındaki dosyalar kabul edilir.</div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Dosyayı Yükle ve Önizle
                    </button>
                </div>
            </form>
            
            <div class="mt-4">
                <h5>Örnek CSV Formatı:</h5>
                <pre class="bg-light p-3 border rounded">
company_name,contact_name,email,phone,tax_number,tax_office,address,city,country,postal_code,website,notes,status
ABC Lojistik,Ahmet Yılmaz,ahmet@abclojistik.com,05321234567,1234567890,İstanbul,Merkez Mah. Ana Cad. No:123,İstanbul,Türkiye,34000,https://abclojistik.com,Önemli müşteri,active
XYZ Taşımacılık,Mehmet Kaya,mehmet@xyztasima.com,05331234567,9876543210,Ankara,Atatürk Cad. No:45,Ankara,Türkiye,06000,https://xyztasima.com,,active
                </pre>
                <div class="mt-3">
                    <a href="<?php echo BASE_URL; ?>?page=customers&action=export_template" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-download"></i> Boş Şablon İndir
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> Aşağıda içe aktarılacak müşterilerin önizlemesi gösteriliyor. Devam etmek için "İçe Aktarmayı Onayla" düğmesine tıklayın.
            </div>
            
            <div class="table-responsive mb-4">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <?php foreach (array_keys($preview[0]) as $header): ?>
                            <th><?php echo htmlspecialchars($header); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($preview as $row): ?>
                        <tr>
                            <?php foreach ($row as $value): ?>
                            <td><?php echo htmlspecialchars($value); ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="form-text">Toplam <?php echo count($preview); ?> satır gösteriliyor (önizleme).</div>
            </div>
            
            <form action="<?php echo BASE_URL; ?>?page=customers&action=import" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="import_file" value="<?php echo isset($newFileName) ? $newFileName : ''; ?>">
                <input type="hidden" name="confirm_import" value="1">
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="<?php echo BASE_URL; ?>?page=customers&action=import" class="btn btn-secondary me-md-2">İptal</a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-import"></i> İçe Aktarmayı Onayla
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>