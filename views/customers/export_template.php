<?php
/**
 * Lojistik Otomasyon Sistemi Müşteri İçe Aktarma Şablonu
 */

// Doğrudan erişimi engelleme
if (!defined('ROOT_PATH')) {
    die('Doğrudan erişim engellendi.');
}

// CSV başlık ve içerik ayarları
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="musteri_import_sablonu.csv"');

// CSV çıktısı için output buffer'ı temizleme
ob_end_clean();

// CSV dosyasını oluşturma
$output = fopen('php://output', 'w');

// UTF-8 BOM ekleme
fprintf($output, "\xEF\xBB\xBF");

// Başlık satırını yazma
fputcsv($output, [
    'company_name', 'contact_name', 'email', 'phone', 'tax_number', 'tax_office',
    'address', 'city', 'country', 'postal_code', 'website', 'notes', 'status'
]);

// Örnek satır ekleme
fputcsv($output, [
    'ABC Lojistik', 'Ahmet Yılmaz', 'ahmet@abclojistik.com', '05321234567', '1234567890', 'İstanbul',
    'Merkez Mah. Ana Cad. No:123', 'İstanbul', 'Türkiye', '34000', 'https://abclojistik.com', 'Önemli müşteri', 'active'
]);

fputcsv($output, [
    'XYZ Taşımacılık', 'Mehmet Kaya', 'mehmet@xyztasima.com', '05331234567', '9876543210', 'Ankara',
    'Atatürk Cad. No:45', 'Ankara', 'Türkiye', '06000', 'https://xyztasima.com', '', 'active'
]);

fclose($output);
exit;