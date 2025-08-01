<?php
/**
 * Lojistik Otomasyon Sistemi Yardımcı Fonksiyonlar
 */

/**
 * Tarih formatını değiştirme
 * @param string $date Tarih string'i
 * @param string $format Çıktı formatı
 * @return string Formatlanmış tarih
 */
function formatDate($date, $format = 'd.m.Y') {
    if (empty($date)) {
        return '';
    }
    
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

/**
 * Tarih ve saat formatını değiştirme
 * @param string $datetime Tarih ve saat string'i
 * @param string $format Çıktı formatı
 * @return string Formatlanmış tarih ve saat
 */
function formatDateTime($datetime, $format = 'd.m.Y H:i') {
    if (empty($datetime)) {
        return '';
    }
    
    $dateObj = new DateTime($datetime);
    return $dateObj->format($format);
}

/**
 * Para birimi formatını değiştirme
 * @param float $amount Miktar
 * @param string $currency Para birimi
 * @return string Formatlanmış para birimi
 */
function formatCurrency($amount, $currency = 'TL') {
    return number_format($amount, 2, ',', '.') . ' ' . $currency;
}

/**
 * Dosya boyutunu okunabilir formata dönüştürme
 * @param int $bytes Bayt cinsinden boyut
 * @param int $precision Hassasiyet
 * @return string Formatlanmış boyut
 */
function formatFileSize($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Metni belirli bir uzunlukta kısaltma
 * @param string $text Metin
 * @param int $length Maksimum uzunluk
 * @param string $append Kısaltma sonrası eklenecek metin
 * @return string Kısaltılmış metin
 */
function truncateText($text, $length = 100, $append = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    
    $text = substr($text, 0, $length);
    $text = substr($text, 0, strrpos($text, ' '));
    
    return $text . $append;
}

/**
 * Slug oluşturma (URL dostu string)
 * @param string $text Metin
 * @return string Slug
 */
function createSlug($text) {
    // Türkçe karakterleri dönüştürme
    $text = str_replace(
        ['ı', 'ğ', 'ü', 'ş', 'ö', 'ç', 'İ', 'Ğ', 'Ü', 'Ş', 'Ö', 'Ç'],
        ['i', 'g', 'u', 's', 'o', 'c', 'i', 'g', 'u', 's', 'o', 'c'],
        $text
    );
    
    // Küçük harfe dönüştürme
    $text = strtolower($text);
    
    // Alfanumerik olmayan karakterleri tire ile değiştirme
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    
    // Başta ve sonda tire varsa kaldırma
    $text = trim($text, '-');
    
    return $text;
}

/**
 * Rastgele string oluşturma
 * @param int $length Uzunluk
 * @param bool $specialChars Özel karakterler dahil edilsin mi
 * @return string Rastgele string
 */
function generateRandomString($length = 10, $specialChars = false) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    
    if ($specialChars) {
        $characters .= '!@#$%^&*()_-=+;:,.?';
    }
    
    $randomString = '';
    $charactersLength = strlen($characters);
    
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    
    return $randomString;
}

/**
 * Benzersiz kod oluşturma
 * @param string $prefix Ön ek
 * @param int $length Uzunluk
 * @return string Benzersiz kod
 */
function generateUniqueCode($prefix = '', $length = 8) {
    $code = strtoupper($prefix) . strtoupper(substr(uniqid(), -$length));
    return $code;
}

/**
 * İki tarih arasındaki farkı hesaplama
 * @param string $date1 Birinci tarih
 * @param string $date2 İkinci tarih
 * @param string $differenceFormat Fark formatı
 * @return string Tarih farkı
 */
function dateDifference($date1, $date2, $differenceFormat = '%a') {
    $datetime1 = new DateTime($date1);
    $datetime2 = new DateTime($date2);
    
    $interval = $datetime1->diff($datetime2);
    
    return $interval->format($differenceFormat);
}

/**
 * Dosya uzantısını alma
 * @param string $filename Dosya adı
 * @return string Dosya uzantısı
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Dosya MIME türünü alma
 * @param string $filePath Dosya yolu
 * @return string MIME türü
 */
function getFileMimeType($filePath) {
    if (function_exists('mime_content_type')) {
        return mime_content_type($filePath);
    }
    
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        return $mime;
    }
    
    return 'application/octet-stream';
}

/**
 * Dosya yükleme
 * @param array $file $_FILES dizisi elemanı
 * @param string $uploadDir Yükleme dizini
 * @param array $allowedTypes İzin verilen dosya türleri
 * @param int $maxSize Maksimum dosya boyutu (bayt)
 * @return array Sonuç bilgileri
 */
function uploadFile($file, $uploadDir, $allowedTypes = [], $maxSize = 5242880) {
    // Hata kontrolü
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'Dosya boyutu php.ini içinde izin verilen maksimum boyutu aşıyor.',
            UPLOAD_ERR_FORM_SIZE => 'Dosya boyutu form içinde belirtilen maksimum boyutu aşıyor.',
            UPLOAD_ERR_PARTIAL => 'Dosya sadece kısmen yüklendi.',
            UPLOAD_ERR_NO_FILE => 'Dosya yüklenmedi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Geçici klasör bulunamadı.',
            UPLOAD_ERR_CANT_WRITE => 'Dosya diske yazılamadı.',
            UPLOAD_ERR_EXTENSION => 'Bir PHP uzantısı dosya yüklemeyi durdurdu.'
        ];
        
        return [
            'success' => false,
            'error' => isset($errorMessages[$file['error']]) ? $errorMessages[$file['error']] : 'Bilinmeyen bir hata oluştu.'
        ];
    }
    
    // Dosya boyutu kontrolü
    if ($file['size'] > $maxSize) {
        return [
            'success' => false,
            'error' => 'Dosya boyutu çok büyük. Maksimum ' . formatFileSize($maxSize) . ' olmalıdır.'
        ];
    }
    
    // Dosya türü kontrolü
    $fileExtension = getFileExtension($file['name']);
    if (!empty($allowedTypes) && !in_array($fileExtension, $allowedTypes)) {
        return [
            'success' => false,
            'error' => 'Dosya türü izin verilen türlerden biri değil. İzin verilen türler: ' . implode(', ', $allowedTypes)
        ];
    }
    
    // Yükleme dizini kontrolü
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            return [
                'success' => false,
                'error' => 'Yükleme dizini oluşturulamadı.'
            ];
        }
    }
    
    // Benzersiz dosya adı oluşturma
    $fileName = pathinfo($file['name'], PATHINFO_FILENAME);
    $fileName = createSlug($fileName); // URL dostu hale getirme
    $uniqueName = $fileName . '_' . time() . '.' . $fileExtension;
    $targetPath = $uploadDir . '/' . $uniqueName;
    
    // Dosyayı taşıma
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return [
            'success' => false,
            'error' => 'Dosya yüklenirken bir hata oluştu.'
        ];
    }
    
    return [
        'success' => true,
        'file_name' => $uniqueName,
        'original_name' => $file['name'],
        'file_path' => $targetPath,
        'file_size' => $file['size'],
        'file_type' => $file['type'],
        'file_extension' => $fileExtension
    ];
}

/**
 * İki koordinat arasındaki mesafeyi hesaplama (Haversine formülü)
 * @param float $lat1 Birinci enlem
 * @param float $lon1 Birinci boylam
 * @param float $lat2 İkinci enlem
 * @param float $lon2 İkinci boylam
 * @param string $unit Birim (K: Kilometre, M: Mil, N: Deniz mili)
 * @return float Mesafe
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2, $unit = 'K') {
    $theta = $lon1 - $lon2;
    $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
    $dist = acos($dist);
    $dist = rad2deg($dist);
    $miles = $dist * 60 * 1.1515;
    
    if ($unit == 'K') {
        return $miles * 1.609344; // Kilometre
    } elseif ($unit == 'N') {
        return $miles * 0.8684; // Deniz mili
    } else {
        return $miles; // Mil
    }
}

/**
 * Sayfa numaralandırma HTML'i oluşturma
 * @param int $totalItems Toplam öğe sayısı
 * @param int $currentPage Mevcut sayfa
 * @param int $perPage Sayfa başına öğe sayısı
 * @param string $url Sayfa URL'si
 * @return string Sayfa numaralandırma HTML'i
 */
function generatePagination($totalItems, $currentPage, $perPage, $url) {
    $totalPages = ceil($totalItems / $perPage);
    
    if ($totalPages <= 1) {
        return '';
    }
    
    $html = '<ul class="pagination">';
    
    // Önceki sayfa
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '?page=' . ($currentPage - 1) . '">&laquo; Önceki</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo; Önceki</span></li>';
    }
    
    // Sayfa numaraları
    $startPage = max(1, $currentPage - 2);
    $endPage = min($totalPages, $currentPage + 2);
    
    if ($startPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '?page=1">1</a></li>';
        if ($startPage > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $startPage; $i <= $endPage; $i++) {
        if ($i == $currentPage) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . $url . '?page=' . $i . '">' . $i . '</a></li>';
        }
    }
    
    if ($endPage < $totalPages) {
        if ($endPage < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '?page=' . $totalPages . '">' . $totalPages . '</a></li>';
    }
    
    // Sonraki sayfa
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '?page=' . ($currentPage + 1) . '">Sonraki &raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">Sonraki &raquo;</span></li>';
    }
    
    $html .= '</ul>';
    
    return $html;
}

/**
 * Durum metni rengini belirleme
 * @param string $status Durum metni
 * @return string Bootstrap renk sınıfı
 */
function getStatusColorClass($status) {
    $statusMap = [
        // Proje durumları
        'planning' => 'info',
        'active' => 'primary',
        'completed' => 'success',
        'cancelled' => 'danger',
        
        // Araç durumları
        'available' => 'success',
        'in_use' => 'primary',
        'maintenance' => 'warning',
        'out_of_service' => 'danger',
        
        // Sevkiyat durumları
        'planned' => 'info',
        'loading' => 'warning',
        'in_transit' => 'primary',
        'delivered' => 'success',
        
        // Genel durumlar
        'active' => 'success',
        'inactive' => 'secondary',
        'pending' => 'warning',
        'error' => 'danger'
    ];
    
    return isset($statusMap[$status]) ? $statusMap[$status] : 'secondary';
}

/**
 * Durum metnini Türkçe'ye çevirme
 * @param string $status Durum metni
 * @return string Türkçe durum metni
 */
function translateStatus($status) {
    $translations = [
        // Proje durumları
        'planning' => 'Planlama',
        'active' => 'Aktif',
        'completed' => 'Tamamlandı',
        'cancelled' => 'İptal Edildi',
        
        // Araç durumları
        'available' => 'Müsait',
        'in_use' => 'Kullanımda',
        'maintenance' => 'Bakımda',
        'out_of_service' => 'Hizmet Dışı',
        
        // Sevkiyat durumları
        'planned' => 'Planlandı',
        'loading' => 'Yükleniyor',
        'in_transit' => 'Taşınıyor',
        'delivered' => 'Teslim Edildi',
        
        // Depo durumları
        'under_maintenance' => 'Bakım Altında',
        
        // Genel durumlar
        'inactive' => 'Pasif',
        'pending' => 'Beklemede',
        'error' => 'Hata'
    ];
    
    return isset($translations[$status]) ? $translations[$status] : $status;
}

/**
 * Rol metnini Türkçe'ye çevirme
 * @param string $role Rol metni
 * @return string Türkçe rol metni
 */
function translateRole($role) {
    $translations = [
        'admin' => 'Yönetici',
        'manager' => 'Müdür',
        'staff' => 'Personel',
        'driver' => 'Sürücü',
        'customer' => 'Müşteri'
    ];
    
    return isset($translations[$role]) ? $translations[$role] : $role;
}

/**
 * Belge türünü Türkçe'ye çevirme
 * @param string $documentType Belge türü
 * @return string Türkçe belge türü
 */
function translateDocumentType($documentType) {
    $translations = [
        'invoice' => 'Fatura',
        'waybill' => 'İrsaliye',
        'contract' => 'Sözleşme',
        'certificate' => 'Sertifika',
        'report' => 'Rapor',
        'other' => 'Diğer'
    ];
    
    return isset($translations[$documentType]) ? $translations[$documentType] : $documentType;
}

/**
 * Araç türünü Türkçe'ye çevirme
 * @param string $vehicleType Araç türü
 * @return string Türkçe araç türü
 */
function translateVehicleType($vehicleType) {
    $translations = [
        'truck' => 'Kamyon',
        'van' => 'Van',
        'pickup' => 'Pikap',
        'car' => 'Otomobil',
        'other' => 'Diğer'
    ];
    
    return isset($translations[$vehicleType]) ? $translations[$vehicleType] : $vehicleType;
}

/**
 * Depo bölüm türünü Türkçe'ye çevirme
 * @param string $sectionType Bölüm türü
 * @return string Türkçe bölüm türü
 */
function translateSectionType($sectionType) {
    $translations = [
        'general' => 'Genel',
        'refrigerated' => 'Soğutmalı',
        'hazardous' => 'Tehlikeli Madde',
        'bulk' => 'Dökme Yük',
        'other' => 'Diğer'
    ];
    
    return isset($translations[$sectionType]) ? $translations[$sectionType] : $sectionType;
}

/**
 * Durum için CSS sınıfı döndürür
 * @param string $status Durum
 * @return string CSS sınıfı
 */
function getStatusBadgeClass($status) {
    $classes = [
        'active' => 'badge-success',
        'inactive' => 'badge-secondary',
        'pending' => 'badge-warning',
        'completed' => 'badge-success',
        'cancelled' => 'badge-danger',
        'preparing' => 'badge-info',
        'in_transit' => 'badge-primary',
        'delivered' => 'badge-success',
        'delayed' => 'badge-warning'
    ];
    
    return isset($classes[$status]) ? $classes[$status] : 'badge-secondary';
}

/**
 * Sevkiyat durumunu Türkçeye çevirir
 * @param string $status Sevkiyat durumu
 * @return string Türkçe durum
 */
function translateShipmentStatus($status) {
    $translations = [
        'preparing' => 'Hazırlanıyor',
        'in_transit' => 'Yolda',
        'delivered' => 'Teslim Edildi',
        'delayed' => 'Gecikmiş',
        'cancelled' => 'İptal Edildi',
        'pending' => 'Beklemede',
        'completed' => 'Tamamlandı'
    ];
    
    return isset($translations[$status]) ? $translations[$status] : $status;
}

/**
 * Aktivite türü için ikon döndürür
 * @param string $action Aktivite türü
 * @return string İkon sınıfı
 */
function getActivityIcon($action) {
    $icons = [
        'create' => 'fas fa-plus-circle text-success',
        'update' => 'fas fa-edit text-primary',
        'delete' => 'fas fa-trash text-danger',
        'login' => 'fas fa-sign-in-alt text-info',
        'logout' => 'fas fa-sign-out-alt text-secondary',
        'export' => 'fas fa-download text-warning',
        'import' => 'fas fa-upload text-info',
        'view' => 'fas fa-eye text-primary'
    ];
    
    return isset($icons[$action]) ? $icons[$action] : 'fas fa-circle text-secondary';
}