<?php
/**
 * Lojistik Otomasyon Sistemi Kullanıcı Profil Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Kullanıcı bilgilerini alma
$user = getUserInfo();

// Form gönderildi mi kontrolü
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token kontrolü
    if (!isset($_POST['csrf_token']) || !validateCsrfToken($_POST['csrf_token'])) {
        $message = 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
        $messageType = 'danger';
    } else {
        $action = isset($_POST['action']) ? sanitizeInput($_POST['action']) : '';
        
        // Profil bilgilerini güncelleme
        if ($action === 'update_profile') {
            $fullName = isset($_POST['full_name']) ? sanitizeInput($_POST['full_name']) : '';
            $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
            $phone = isset($_POST['phone']) ? sanitizeInput($_POST['phone']) : '';
            
            if (empty($fullName) || empty($email)) {
                $message = 'Ad Soyad ve E-posta alanları gereklidir.';
                $messageType = 'danger';
            } else {
                // Profil bilgilerini güncelleme
                $data = [
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone
                ];
                
                $result = update('users', $data, 'id = ?', [$user['id']]);
                
                // Basit debug
                if (!$result) {
                    error_log('Profile update failed for user ID: ' . $user['id']);
                }
                
                if ($result) {
                    $message = 'Profil bilgileriniz başarıyla güncellendi.';
                    $messageType = 'success';
                    
                    // Oturum bilgilerini güncelleme
                    $_SESSION['user_full_name'] = $fullName;
                    
                    // Güncel kullanıcı bilgilerini alma
                    $user = getUserInfo();
                    
                    // Aktivite günlüğüne kayıt ekleme
                    logActivity('profile_update', 'user', $user['id'], 'Kullanıcı profili güncellendi');
                } else {
                    $message = 'Profil bilgileriniz güncellenirken bir hata oluştu.';
                    $messageType = 'danger';
                }
            }
        }
        
        // Şifre değiştirme
        elseif ($action === 'change_password') {
            $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
            $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
            $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
            
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                $message = 'Tüm şifre alanları gereklidir.';
                $messageType = 'danger';
            } elseif ($newPassword !== $confirmPassword) {
                $message = 'Yeni şifre ve şifre tekrarı eşleşmiyor.';
                $messageType = 'danger';
            } elseif (strlen($newPassword) < 6) {
                $message = 'Yeni şifre en az 6 karakter uzunluğunda olmalıdır.';
                $messageType = 'danger';
            } else {
                // Şifre değiştirme
                $result = changeUserPassword($user['id'], $currentPassword, $newPassword);
                
                if ($result === true) {
                    $message = 'Şifreniz başarıyla değiştirildi.';
                    $messageType = 'success';
                } else {
                    $message = $result; // Hata mesajı
                    $messageType = 'danger';
                }
            }
        }
        
        // Profil resmi yükleme
        elseif ($action === 'upload_profile_image') {
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = UPLOADS_PATH . '/profile_images';
                $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
                
                $result = uploadFile($_FILES['profile_image'], $uploadDir, $allowedTypes);
                
                if ($result['success']) {
                    // Profil resmini güncelleme
                    $data = [
                        'profile_image' => $result['file_name']
                    ];
                    
                    $updateResult = update('users', $data, 'id = ?', [$user['id']]);
                    
                    if ($updateResult) {
                        $message = 'Profil resminiz başarıyla güncellendi.';
                        $messageType = 'success';
                        
                        // Güncel kullanıcı bilgilerini alma
                        $user = getUserInfo();
                        
                        // Aktivite günlüğüne kayıt ekleme
                        logActivity('profile_image_update', 'user', $user['id'], 'Kullanıcı profil resmi güncellendi');
                    } else {
                        $message = 'Profil resminiz güncellenirken bir hata oluştu.';
                        $messageType = 'danger';
                    }
                } else {
                    $message = $result['error'];
                    $messageType = 'danger';
                }
            } else {
                $message = 'Lütfen bir profil resmi seçin.';
                $messageType = 'danger';
            }
        }
    }
}

// Sayfa başlığı
$pageTitle = 'Profil';
?>

<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="fas fa-user me-2"></i>Kullanıcı Profili</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <!-- Sol Sütun: Profil Bilgileri -->
                    <div class="col-md-4 text-center mb-4 mb-md-0">
                        <div class="profile-image-container mb-3">
                            <?php if (!empty($user['profile_image'])): ?>
                            <img src="<?php echo BASE_URL; ?>/uploads/profile_images/<?php echo $user['profile_image']; ?>" alt="Profil Resmi" class="img-fluid rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">
                            <?php else: ?>
                            <div class="profile-image-placeholder rounded-circle d-flex align-items-center justify-content-center bg-light" style="width: 150px; height: 150px; margin: 0 auto;">
                                <i class="fas fa-user fa-4x text-secondary"></i>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <h4><?php echo $user['full_name']; ?></h4>
                        <p class="text-muted"><?php echo translateRole($user['role']); ?></p>
                        
                        <form method="post" action="<?php echo BASE_URL; ?>?page=profile" enctype="multipart/form-data" class="mt-3">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                            <input type="hidden" name="action" value="upload_profile_image">
                            
                            <div class="mb-3">
                                <label for="profile_image" class="form-label">Profil Resmi Yükle</label>
                                <input type="file" class="form-control" id="profile_image" name="profile_image" accept="image/*" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">Resmi Güncelle</button>
                        </form>
                    </div>
                    
                    <!-- Sağ Sütun: Profil Formları -->
                    <div class="col-md-8">
                        <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab">Profil Bilgileri</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">Şifre Değiştir</button>
                            </li>
                        </ul>
                        
                        <div class="tab-content p-3 border border-top-0 rounded-bottom" id="profileTabsContent">
                            <!-- Profil Bilgileri Sekmesi -->
                            <div class="tab-pane fade show active" id="profile" role="tabpanel">
                                <form method="post" action="<?php echo BASE_URL; ?>?page=profile">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Kullanıcı Adı</label>
                                        <input type="text" class="form-control" id="username" value="<?php echo $user['username']; ?>" readonly>
                                        <div class="form-text">Kullanıcı adı değiştirilemez.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Ad Soyad</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo $user['full_name']; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">E-posta</label>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo $user['email']; ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Telefon</label>
                                        <input type="text" class="form-control" id="phone" name="phone" value="<?php echo $user['phone']; ?>">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="role" class="form-label">Rol</label>
                                        <input type="text" class="form-control" id="role" value="<?php echo translateRole($user['role']); ?>" readonly>
                                        <div class="form-text">Rol değiştirilemez.</div>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Bilgileri Güncelle</button>
                                </form>
                            </div>
                            
                            <!-- Şifre Değiştirme Sekmesi -->
                            <div class="tab-pane fade" id="password" role="tabpanel">
                                <form method="post" action="<?php echo BASE_URL; ?>?page=profile">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Mevcut Şifre</label>
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">Yeni Şifre</label>
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                        <div class="form-text">Şifre en az 6 karakter uzunluğunda olmalıdır.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Yeni Şifre (Tekrar)</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Şifreyi Değiştir</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>