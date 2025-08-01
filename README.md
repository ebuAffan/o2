# Lojistik Otomasyon Sistemi

Bu proje, PHP ve MySQL kullanılarak geliştirilmiş kapsamlı bir lojistik otomasyon sistemidir. Sistem, proje bazlı lojistik süreçleri yönetmek için tasarlanmıştır.

## Özellikler

- Proje Yönetimi
- Araç Takibi
- Depo Yönetimi
- Müşteri Yönetimi
- Rota ve Adres Yönetimi
- Yükleme ve Sevk Yönetimi
- Raporlama ve Analiz

## Kurulum

1. Proje dosyalarını web sunucunuza yükleyin

2. **Config dosyalarını oluşturun:**
   ```bash
   # Config klasöründe template dosyalarını kopyalayın
   cp config/config.example.php config/config.php
   cp config/database.example.php config/database.php
   ```

3. **Veritabanı ayarlarını yapılandırın:**
   - `config/database.php` dosyasını açın
   - Veritabanı bağlantı bilgilerinizi girin:
     ```php
     define('DB_HOST', 'localhost');        // Veritabanı sunucusu
     define('DB_NAME', 'your_database');    // Veritabanı adı
     define('DB_USER', 'your_username');    // Kullanıcı adı
     define('DB_PASS', 'your_password');    // Şifre
     ```

4. **Genel ayarları yapılandırın:**
   - `config/config.php` dosyasını açın
   - BASE_URL'i sitenizin adresine göre ayarlayın:
     ```php
     define('BASE_URL', 'https://yourdomain.com/path');
     ```

5. **Veritabanını kurun:**
   - `database/setup.sql` dosyasını MySQL veritabanınızda çalıştırın
   - Gerekirse `database/setup2.sql` dosyasını da çalıştırın

6. **Dosya izinlerini ayarlayın:**
   ```bash
   chmod 755 uploads/
   chmod 644 config/*.php
   ```

7. Tarayıcınızdan projeye erişin

## Sistem Gereksinimleri

- PHP 7.4 veya üzeri
- MySQL 5.7 veya üzeri
- Web Sunucusu (Apache/Nginx)

## Lisans

Bu proje özel lisans altında dağıtılmaktadır. Tüm hakları saklıdır.