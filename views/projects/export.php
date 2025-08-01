<?php
/**
 * Lojistik Otomasyon Sistemi Proje Dışa Aktarma
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Dışa aktarma formatı
$format = isset($_GET['format']) ? sanitizeInput($_GET['format']) : 'csv';
$status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$customer = isset($_GET['customer']) ? (int)$_GET['customer'] : 0;
$date_from = isset($_GET['date_from']) ? sanitizeInput($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitizeInput($_GET['date_to']) : '';

// WHERE koşulları oluşturma
$whereConditions = [];
$params = [];

if (!empty($status)) {
    $whereConditions[] = "p.status = ?";
    $params[] = $status;
}

if ($customer > 0) {
    $whereConditions[] = "p.customer_id = ?";
    $params[] = $customer;
}

if (!empty($date_from)) {
    $whereConditions[] = "p.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $whereConditions[] = "p.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Projeleri getirme
$query = "SELECT p.id, p.name, p.description, c.company_name as customer_name, 
                 p.start_date, p.end_date, p.budget, p.status, p.priority, 
                 p.notes, p.created_at, p.updated_at,
                 (SELECT COUNT(*) FROM shipments WHERE project_id = p.id) as shipment_count,
                 u.full_name as created_by_name
          FROM projects p 
          LEFT JOIN customers c ON p.customer_id = c.id 
          LEFT JOIN users u ON p.created_by = u.id
          $whereClause 
          ORDER BY p.created_at DESC";

$result = executeQuery($db, $query, $params);
$projects = fetchAll($result);

// Aktivite günlüğüne kayıt ekleme
logActivity('export', 'project', null, 'Projeler dışa aktarıldı (' . $format . ' formatında)');

// Format kontrolü ve dışa aktarma
switch ($format) {
    case 'excel':
    case 'csv':
        // CSV formatında dışa aktarma
        $filename = 'projeler_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        // UTF-8 BOM ekleme (Excel için)
        echo "\xEF\xBB\xBF";
        
        $output = fopen('php://output', 'w');
        
        // Başlık satırı
        $headers = [
            'ID',
            'Proje Adı',
            'Açıklama',
            'Müşteri',
            'Başlangıç Tarihi',
            'Bitiş Tarihi',
            'Bütçe',
            'Durum',
            'Öncelik',
            'Sevkiyat Sayısı',
            'Notlar',
            'Oluşturan',
            'Oluşturulma Tarihi',
            'Güncellenme Tarihi'
        ];
        
        fputcsv($output, $headers, ';');
        
        // Veri satırları
        foreach ($projects as $project) {
            $row = [
                $project['id'],
                $project['name'],
                $project['description'],
                $project['customer_name'],
                $project['start_date'] ? formatDate($project['start_date']) : '',
                $project['end_date'] ? formatDate($project['end_date']) : '',
                $project['budget'] ? formatCurrency($project['budget']) : '',
                translateStatus($project['status']),
                ucfirst($project['priority']),
                $project['shipment_count'],
                $project['notes'],
                $project['created_by_name'],
                formatDateTime($project['created_at']),
                $project['updated_at'] ? formatDateTime($project['updated_at']) : ''
            ];
            
            fputcsv($output, $row, ';');
        }
        
        fclose($output);
        break;
        
    case 'pdf':
        // PDF formatında dışa aktarma (HTML olarak)
        $filename = 'projeler_' . date('Y-m-d_H-i-s') . '.html';
        
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        echo '<!DOCTYPE html>';
        echo '<html><head>';
        echo '<meta charset="utf-8">';
        echo '<title>Proje Listesi</title>';
        echo '<style>';
        echo 'body { font-family: Arial, sans-serif; font-size: 12px; }';
        echo 'table { width: 100%; border-collapse: collapse; margin-top: 20px; }';
        echo 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }';
        echo 'th { background-color: #f2f2f2; font-weight: bold; }';
        echo 'tr:nth-child(even) { background-color: #f9f9f9; }';
        echo '.header { text-align: center; margin-bottom: 20px; }';
        echo '.info { margin-bottom: 10px; }';
        echo '</style>';
        echo '</head><body>';
        
        echo '<div class="header">';
        echo '<h1>Proje Listesi</h1>';
        echo '<p>Dışa Aktarma Tarihi: ' . formatDateTime(date('Y-m-d H:i:s')) . '</p>';
        echo '</div>';
        
        if (!empty($status) || $customer > 0 || !empty($date_from) || !empty($date_to)) {
            echo '<div class="info">';
            echo '<h3>Filtreler:</h3>';
            if (!empty($status)) echo '<p><strong>Durum:</strong> ' . translateStatus($status) . '</p>';
            if ($customer > 0) {
                $customerInfo = fetchOne("SELECT company_name FROM customers WHERE id = ?", [$customer]);
                if ($customerInfo) {
                    echo '<p><strong>Müşteri:</strong> ' . htmlspecialchars($customerInfo['company_name']) . '</p>';
                }
            }
            if (!empty($date_from)) echo '<p><strong>Başlangıç Tarihi:</strong> ' . formatDate($date_from) . '</p>';
            if (!empty($date_to)) echo '<p><strong>Bitiş Tarihi:</strong> ' . formatDate($date_to) . '</p>';
            echo '</div>';
        }
        
        echo '<table>';
        echo '<thead><tr>';
        echo '<th>ID</th>';
        echo '<th>Proje Adı</th>';
        echo '<th>Müşteri</th>';
        echo '<th>Başlangıç</th>';
        echo '<th>Bitiş</th>';
        echo '<th>Bütçe</th>';
        echo '<th>Durum</th>';
        echo '<th>Öncelik</th>';
        echo '<th>Sevkiyat</th>';
        echo '<th>Oluşturulma</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($projects as $project) {
            echo '<tr>';
            echo '<td>' . $project['id'] . '</td>';
            echo '<td>' . htmlspecialchars($project['name']) . '</td>';
            echo '<td>' . htmlspecialchars($project['customer_name']) . '</td>';
            echo '<td>' . ($project['start_date'] ? formatDate($project['start_date']) : '-') . '</td>';
            echo '<td>' . ($project['end_date'] ? formatDate($project['end_date']) : '-') . '</td>';
            echo '<td>' . ($project['budget'] ? formatCurrency($project['budget']) : '-') . '</td>';
            echo '<td>' . translateStatus($project['status']) . '</td>';
            echo '<td>' . ucfirst($project['priority']) . '</td>';
            echo '<td>' . $project['shipment_count'] . '</td>';
            echo '<td>' . formatDateTime($project['created_at']) . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '<div style="margin-top: 20px; text-align: center; font-size: 10px; color: #666;">';
        echo 'Toplam ' . count($projects) . ' proje listelendi.';
        echo '</div>';
        echo '</body></html>';
        break;
        
    default:
        setFlashMessage('error', 'Geçersiz dışa aktarma formatı.');
        redirect(BASE_URL . '?page=projects');
        exit;
}

exit;