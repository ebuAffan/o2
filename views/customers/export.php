<?php
/**
 * Lojistik Otomasyon Sistemi Müşteri Dışa Aktarma Sayfası
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// Veritabanı bağlantısı
$db = getDbConnection();

// Dışa aktarma formatı
$format = isset($_GET['format']) ? sanitizeInput($_GET['format']) : 'csv';

// Durum filtresi
$status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : 'all';

// Sorgu oluşturma
$query = "SELECT * FROM customers";
$params = [];

// Durum filtresi ekleme
if ($status !== 'all') {
    $query .= " WHERE status = ?";
    $params[] = $status;
}

// Sıralama
$query .= " ORDER BY company_name ASC";

// Sorguyu çalıştırma
$result = executeQuery($db, $query, $params);
$customers = fetchAll($result);

// Dışa aktarma işlemi
if ($format === 'csv') {
    // CSV başlık ve içerik ayarları
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="musteriler_' . date('Y-m-d') . '.csv"');
    
    // CSV çıktısı için output buffer'ı temizleme
    ob_end_clean();
    
    // CSV dosyasını oluşturma
    $output = fopen('php://output', 'w');
    
    // UTF-8 BOM ekleme
    fprintf($output, "\xEF\xBB\xBF");
    
    // Başlık satırını yazma
    fputcsv($output, [
        'id', 'company_name', 'contact_name', 'email', 'phone', 'tax_number', 'tax_office',
        'address', 'city', 'country', 'postal_code', 'website', 'notes', 'status', 'created_at', 'updated_at'
    ]);
    
    // Müşteri verilerini yazma
    foreach ($customers as $customer) {
        fputcsv($output, [
            $customer['id'],
            $customer['company_name'],
            $customer['contact_name'],
            $customer['email'],
            $customer['phone'],
            $customer['tax_number'],
            $customer['tax_office'],
            $customer['address'],
            $customer['city'],
            $customer['country'],
            $customer['postal_code'],
            $customer['website'],
            $customer['notes'],
            $customer['status'],
            $customer['created_at'],
            $customer['updated_at']
        ]);
    }
    
    fclose($output);
    
    // Aktivite günlüğüne kayıt ekleme
    logActivity('export', 'customer', 0, count($customers) . ' müşteri dışa aktarıldı');
    
    exit;
} elseif ($format === 'excel') {
    // Excel için PhpSpreadsheet kütüphanesi gereklidir
    // Bu örnek için basit bir CSV çıktısı verilecektir
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="musteriler_' . date('Y-m-d') . '.csv"');
    
    // CSV çıktısı için output buffer'ı temizleme
    ob_end_clean();
    
    // CSV dosyasını oluşturma
    $output = fopen('php://output', 'w');
    
    // UTF-8 BOM ekleme
    fprintf($output, "\xEF\xBB\xBF");
    
    // Başlık satırını yazma
    fputcsv($output, [
        'id', 'company_name', 'contact_name', 'email', 'phone', 'tax_number', 'tax_office',
        'address', 'city', 'country', 'postal_code', 'website', 'notes', 'status', 'created_at', 'updated_at'
    ]);
    
    // Müşteri verilerini yazma
    foreach ($customers as $customer) {
        fputcsv($output, [
            $customer['id'],
            $customer['company_name'],
            $customer['contact_name'],
            $customer['email'],
            $customer['phone'],
            $customer['tax_number'],
            $customer['tax_office'],
            $customer['address'],
            $customer['city'],
            $customer['country'],
            $customer['postal_code'],
            $customer['website'],
            $customer['notes'],
            $customer['status'],
            $customer['created_at'],
            $customer['updated_at']
        ]);
    }
    
    fclose($output);
    
    // Aktivite günlüğüne kayıt ekleme
    logActivity('export', 'customer', 0, count($customers) . ' müşteri dışa aktarıldı');
    
    exit;
} elseif ($format === 'pdf') {
    // PDF için TCPDF veya FPDF kütüphanesi gereklidir
    // Bu örnek için basit bir HTML çıktısı verilecektir
    
    // Sayfa başlığı
    $pageTitle = 'Müşteri Listesi';
    
    // PDF içeriği için HTML oluşturma
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <title>Müşteri Listesi</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #333; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .footer { margin-top: 20px; font-size: 12px; color: #777; text-align: center; }
        </style>
    </head>
    <body>
        <h1>Müşteri Listesi</h1>
        <p>Oluşturma Tarihi: <?php echo date('d.m.Y H:i'); ?></p>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Firma Adı</th>
                    <th>İletişim Kişisi</th>
                    <th>E-posta</th>
                    <th>Telefon</th>
                    <th>Şehir</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                <tr>
                    <td><?php echo $customer['id']; ?></td>
                    <td><?php echo htmlspecialchars($customer['company_name']); ?></td>
                    <td><?php echo htmlspecialchars($customer['contact_name']); ?></td>
                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                    <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                    <td><?php echo htmlspecialchars($customer['city']); ?></td>
                    <td>
                        <?php if ($customer['status'] == 'active'): ?>
                            Aktif
                        <?php else: ?>
                            Pasif
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Lojistik Otomasyon Sistemi - <?php echo date('Y'); ?></p>
        </div>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    
    // HTML çıktısını gösterme
    echo $html;
    
    // Aktivite günlüğüne kayıt ekleme
    logActivity('export', 'customer', 0, count($customers) . ' müşteri dışa aktarıldı');
    
    exit;
} else {
    // Geçersiz format
    setFlashMessage('error', 'Geçersiz dışa aktarma formatı.');
    redirect(BASE_URL . '?page=customers');
    exit;
}