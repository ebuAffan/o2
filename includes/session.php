<?php
/**
 * Lojistik Otomasyon Sistemi Oturum Yönetimi
 */

/**
 * Kullanıcı girişi yapma
 * @param string $username Kullanıcı adı
 * @param string $password Şifre
 * @return bool|array Başarılı ise kullanıcı bilgileri, başarısız ise false
 */
function loginUser($username, $password) {
    // Kullanıcıyı veritabanında arama
    $user = fetchOne("SELECT * FROM users WHERE username = ? AND is_active = 1", [$username]);
    
    if (!$user) {
        return false;
    }
    
    // Şifre doğrulama
    if (!password_verify($password, $user['password'])) {
        return false;
    }
    
    // Oturum bilgilerini kaydetme
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_full_name'] = $user['full_name'];
    $_SESSION['last_activity'] = time();
    
    // Aktivite günlüğüne kayıt ekleme
    logActivity('login', 'user', $user['id'], 'Kullanıcı girişi yapıldı');
    
    return $user;
}

/**
 * Kullanıcı çıkışı yapma
 */
function logoutUser() {
    // Aktivite günlüğüne kayıt ekleme (oturum kapanmadan önce)
    if (isset($_SESSION['user_id'])) {
        logActivity('logout', 'user', $_SESSION['user_id'], 'Kullanıcı çıkışı yapıldı');
    }
    
    // Oturum değişkenlerini temizleme
    $_SESSION = [];
    
    // Oturum çerezini silme
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    // Oturumu sonlandırma
    session_destroy();
}

/**
 * Kullanıcının giriş yapmış olup olmadığını kontrol etme
 * @return bool Giriş yapmış ise true, yapmamış ise false
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Kullanıcının belirli bir role sahip olup olmadığını kontrol etme
 * @param string|array $roles Kontrol edilecek rol veya roller
 * @return bool Role sahip ise true, değilse false
 */
function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    return in_array($_SESSION['user_role'], $roles);
}

/**
 * Kullanıcının belirli bir sayfaya erişim yetkisi olup olmadığını kontrol etme
 * @param string $page Sayfa adı
 * @return bool Erişim yetkisi varsa true, yoksa false
 */
function hasPageAccess($page) {
    // Herkesin erişebileceği sayfalar
    $publicPages = ['login', 'logout', 'error', 'unauthorized'];
    
    if (in_array($page, $publicPages)) {
        return true;
    }
    
    if (!isLoggedIn()) {
        return false;
    }
    
    // Rol bazlı sayfa erişim kontrolü
    $roleAccess = [
        'admin' => ['*'], // Yöneticiler tüm sayfalara erişebilir
        'manager' => [
            'dashboard', 'profile', 'projects', 'customers', 'vehicles', 'drivers',
            'warehouses', 'inventory', 'routes', 'shipments', 'reports'
        ],
        'staff' => [
            'dashboard', 'profile', 'projects', 'customers', 'vehicles',
            'warehouses', 'inventory', 'shipments'
        ],
        'driver' => [
            'dashboard', 'profile', 'shipments', 'vehicles'
        ],
        'customer' => [
            'dashboard', 'profile', 'projects', 'shipments'
        ]
    ];
    
    $userRole = $_SESSION['user_role'];
    
    // Kullanıcının rolü tanımlı değilse erişim yok
    if (!isset($roleAccess[$userRole])) {
        return false;
    }
    
    // Yöneticiler tüm sayfalara erişebilir
    if ($userRole === 'admin' || in_array('*', $roleAccess[$userRole])) {
        return true;
    }
    
    return in_array($page, $roleAccess[$userRole]);
}

/**
 * Oturum süresini kontrol etme ve gerekirse oturumu sonlandırma
 * @param int $maxIdleTime Maksimum hareketsiz kalma süresi (saniye)
 * @return bool Oturum geçerli ise true, sonlandırıldı ise false
 */
function checkSessionTimeout($maxIdleTime = 1800) { // Varsayılan: 30 dakika
    if (!isLoggedIn()) {
        return false;
    }
    
    $currentTime = time();
    $lastActivity = isset($_SESSION['last_activity']) ? $_SESSION['last_activity'] : 0;
    
    if (($currentTime - $lastActivity) > $maxIdleTime) {
        // Oturum zaman aşımına uğradı, kullanıcıyı çıkış yaptır
        logoutUser();
        return false;
    }
    
    // Son aktivite zamanını güncelle
    $_SESSION['last_activity'] = $currentTime;
    
    return true;
}

/**
 * Kullanıcı bilgilerini getirme
 * @param int $userId Kullanıcı ID'si (belirtilmezse mevcut kullanıcı)
 * @return array|null Kullanıcı bilgileri
 */
function getUserInfo($userId = null) {
    if ($userId === null) {
        if (!isLoggedIn()) {
            return null;
        }
        $userId = $_SESSION['user_id'];
    }
    
    return fetchOne("SELECT id, username, email, full_name, role, phone, profile_image, is_active, created_at, updated_at FROM users WHERE id = ?", [$userId]);
}

/**
 * Kullanıcı şifresini değiştirme
 * @param int $userId Kullanıcı ID'si
 * @param string $currentPassword Mevcut şifre
 * @param string $newPassword Yeni şifre
 * @return bool|string Başarılı ise true, başarısız ise hata mesajı
 */
function changeUserPassword($userId, $currentPassword, $newPassword) {
    // Kullanıcıyı veritabanında arama
    $user = fetchOne("SELECT * FROM users WHERE id = ?", [$userId]);
    
    if (!$user) {
        return 'Kullanıcı bulunamadı.';
    }
    
    // Mevcut şifreyi doğrulama
    if (!password_verify($currentPassword, $user['password'])) {
        return 'Mevcut şifre yanlış.';
    }
    
    // Yeni şifreyi karma
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Şifreyi güncelleme
    $result = update('users', ['password' => $hashedPassword], 'id = ?', [$userId]);
    
    if ($result) {
        // Aktivite günlüğüne kayıt ekleme
        logActivity('password_change', 'user', $userId, 'Kullanıcı şifresi değiştirildi');
        return true;
    }
    
    return 'Şifre güncellenirken bir hata oluştu.';
}

/**
 * Kullanıcının okunmamış bildirimlerini getirme
 * @param int $userId Kullanıcı ID'si (belirtilmezse mevcut kullanıcı)
 * @param int $limit Maksimum bildirim sayısı
 * @return array Bildirimler
 */
function getUnreadNotifications($userId = null, $limit = 10) {
    if ($userId === null) {
        if (!isLoggedIn()) {
            return [];
        }
        $userId = $_SESSION['user_id'];
    }
    
    return fetchAll("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT ?", [$userId, $limit]);
}

/**
 * Kullanıcının toplam okunmamış bildirim sayısını getirme
 * @param int $userId Kullanıcı ID'si (belirtilmezse mevcut kullanıcı)
 * @return int Okunmamış bildirim sayısı
 */
function getUnreadNotificationCount($userId = null) {
    if ($userId === null) {
        if (!isLoggedIn()) {
            return 0;
        }
        $userId = $_SESSION['user_id'];
    }
    
    $result = fetchOne("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0", [$userId]);
    
    return $result ? $result['count'] : 0;
}

/**
 * Bildirimi okundu olarak işaretleme
 * @param int $notificationId Bildirim ID'si
 * @param int $userId Kullanıcı ID'si (belirtilmezse mevcut kullanıcı)
 * @return bool Başarılı ise true, başarısız ise false
 */
function markNotificationAsRead($notificationId, $userId = null) {
    if ($userId === null) {
        if (!isLoggedIn()) {
            return false;
        }
        $userId = $_SESSION['user_id'];
    }
    
    $result = update('notifications', ['is_read' => 1], 'id = ? AND user_id = ?', [$notificationId, $userId]);
    
    return $result ? true : false;
}

/**
 * Tüm bildirimleri okundu olarak işaretleme
 * @param int $userId Kullanıcı ID'si (belirtilmezse mevcut kullanıcı)
 * @return bool Başarılı ise true, başarısız ise false
 */
function markAllNotificationsAsRead($userId = null) {
    if ($userId === null) {
        if (!isLoggedIn()) {
            return false;
        }
        $userId = $_SESSION['user_id'];
    }
    
    $result = update('notifications', ['is_read' => 1], 'user_id = ? AND is_read = 0', [$userId]);
    
    return $result ? true : false;
}