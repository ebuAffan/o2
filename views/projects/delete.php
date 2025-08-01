<?php
/**
 * Lojistik Otomasyon Sistemi Proje Silme İşlemi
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

// CSRF token kontrolü
if (!isset($_GET['csrf_token']) || !validateCsrfToken($_GET['csrf_token'])) {
    setFlashMessage('error', 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
    redirect(BASE_URL . '?page=projects');
    exit;
}

// Proje bilgilerini alma
$query = "SELECT * FROM projects WHERE id = ?";
$result = executeQuery($db, $query, [$projectId]);
$project = fetchOne($result);

if (!$project) {
    setFlashMessage('error', 'Proje bulunamadı.');
    redirect(BASE_URL . '?page=projects');
    exit;
}

// Projeye bağlı sevkiyatları kontrol etme
$query = "SELECT COUNT(*) as count FROM shipments WHERE project_id = ?";
$result = executeQuery($db, $query, [$projectId]);
$shipmentCount = fetchOne($result)['count'];

if ($shipmentCount > 0) {
    setFlashMessage('error', 'Bu projeye ait ' . $shipmentCount . ' sevkiyat bulunmaktadır. Projeyi silmeden önce sevkiyatları silmeniz gerekmektedir.');
    redirect(BASE_URL . '?page=projects');
    exit;
}

// Projeye bağlı belgeleri kontrol etme
$query = "SELECT COUNT(*) as count FROM documents WHERE entity_type = 'project' AND entity_id = ?";
$result = executeQuery($db, $query, [$projectId]);
$documentCount = fetchOne($result)['count'];

if ($documentCount > 0) {
    // Belgeleri sil
    $documentsQuery = "SELECT file_path FROM documents WHERE entity_type = 'project' AND entity_id = ?";
    $documentsResult = executeQuery($db, $documentsQuery, [$projectId]);
    $documents = fetchAll($documentsResult);
    
    // Dosyaları fiziksel olarak sil
    foreach ($documents as $document) {
        if (!empty($document['file_path']) && file_exists($document['file_path'])) {
            unlink($document['file_path']);
        }
    }
    
    // Veritabanından belgeleri sil
    delete('documents', 'entity_type = ? AND entity_id = ?', ['project', $projectId]);
}

// Projeye bağlı aktivite günlüklerini sil
delete('activity_logs', 'entity_type = ? AND entity_id = ?', ['project', $projectId]);

// Projeye bağlı bildirimleri sil
delete('notifications', 'entity_type = ? AND entity_id = ?', ['project', $projectId]);

// Projeyi silme
$deleted = delete('projects', 'id = ?', [$projectId]);

if ($deleted) {
    // Aktivite günlüğüne kayıt ekleme
    logActivity('delete', 'project', $projectId, 'Proje silindi: ' . $project['name']);
    
    setFlashMessage('success', 'Proje ve ilgili tüm veriler başarıyla silindi.');
} else {
    setFlashMessage('error', 'Proje silinirken bir hata oluştu.');
}

redirect(BASE_URL . '?page=projects');
exit;