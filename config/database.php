<?php
/**
 * Lojistik Otomasyon Sistemi Veritabanı Ayarları
 */

// Veritabanı bağlantı ayarları
define('DB_HOST', 'localhost');
define('DB_USER', 'qroniqac_agl');
define('DB_PASS', 'byppen-xibwo2-Farfys');
define('DB_NAME', 'qroniqac_al');
define('DB_CHARSET', 'utf8mb4');

/**
 * Veritabanı bağlantısını oluşturan fonksiyon
 * @return mysqli Veritabanı bağlantı nesnesi
 */
function getDbConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Bağlantı hatası kontrolü
    if ($conn->connect_error) {
        die("Veritabanı bağlantı hatası: " . $conn->connect_error);
    }
    
    // Karakter seti ayarı
    $conn->set_charset(DB_CHARSET);
    
    return $conn;
}

/**
 * SQL sorgularını güvenli bir şekilde hazırlayan fonksiyon
 * @param string $sql SQL sorgusu
 * @param array $params Sorgu parametreleri
 * @return array|bool Sorgu sonucu veya hata durumunda false
 */
function executeQuery($sql, $params = []) {
    $conn = getDbConnection();
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        error_log("Sorgu hazırlama hatası: " . $conn->error);
        $conn->close();
        return false;
    }
    
    // Parametreleri bağlama
    if (!empty($params)) {
        $types = '';
        $bindParams = [];
        
        // Parametre tiplerini belirleme
        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif (is_string($param)) {
                $types .= 's';
            } else {
                $types .= 'b';
            }
            $bindParams[] = $param;
        }
        
        // Referans dizisi oluşturma
        $bindParamsRef = [];
        $bindParamsRef[] = &$types;
        
        for ($i = 0; $i < count($bindParams); $i++) {
            $bindParamsRef[] = &$bindParams[$i];
        }
        
        call_user_func_array([$stmt, 'bind_param'], $bindParamsRef);
    }
    
    // Sorguyu çalıştırma
    if (!$stmt->execute()) {
        error_log("Sorgu çalıştırma hatası: " . $stmt->error);
        $stmt->close();
        $conn->close();
        return false;
    }
    
    $result = $stmt->get_result();
    
    // SELECT sorgusu ise sonuçları dizi olarak döndür
    if ($result) {
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        $conn->close();
        return $data;
    }
    
    // INSERT, UPDATE, DELETE sorguları için etkilenen satır sayısını döndür
    $affectedRows = $stmt->affected_rows;
    $insertId = $conn->insert_id;
    
    $stmt->close();
    $conn->close();
    
    return [
        'affected_rows' => $affectedRows,
        'insert_id' => $insertId
    ];
}

/**
 * Tek bir kayıt getiren fonksiyon
 * @param string $sql SQL sorgusu
 * @param array $params Sorgu parametreleri
 * @return array|null Bulunan kayıt veya null
 */
function fetchOne($sql, $params = []) {
    $result = executeQuery($sql, $params);
    
    if ($result && is_array($result) && count($result) > 0) {
        return $result[0];
    }
    
    return null;
}

/**
 * Birden fazla kayıt getiren fonksiyon
 * @param string $sql SQL sorgusu
 * @param array $params Sorgu parametreleri
 * @return array Bulunan kayıtlar
 */
function fetchAll($sql, $params = []) {
    $result = executeQuery($sql, $params);
    
    if ($result && is_array($result)) {
        return $result;
    }
    
    return [];
}

/**
 * Kayıt ekleme fonksiyonu
 * @param string $table Tablo adı
 * @param array $data Eklenecek veriler [sütun => değer]
 * @return int|bool Eklenen kaydın ID'si veya hata durumunda false
 */
function insert($table, $data) {
    $columns = array_keys($data);
    $values = array_values($data);
    
    $columnStr = implode(', ', $columns);
    $placeholders = implode(', ', array_fill(0, count($values), '?'));
    
    $sql = "INSERT INTO {$table} ({$columnStr}) VALUES ({$placeholders})";
    
    $result = executeQuery($sql, $values);
    
    if ($result && isset($result['insert_id'])) {
        return $result['insert_id'];
    }
    
    return false;
}

/**
 * Kayıt güncelleme fonksiyonu
 * @param string $table Tablo adı
 * @param array $data Güncellenecek veriler [sütun => değer]
 * @param string $whereClause WHERE koşulu (örn: "id = ?")
 * @param array $whereParams WHERE koşulu parametreleri
 * @return int|bool Etkilenen satır sayısı veya hata durumunda false
 */
function update($table, $data, $whereClause, $whereParams = []) {
    $columns = array_keys($data);
    $values = array_values($data);
    
    $setClause = '';
    foreach ($columns as $column) {
        $setClause .= "{$column} = ?, ";
    }
    $setClause = rtrim($setClause, ', ');
    
    $sql = "UPDATE {$table} SET {$setClause} WHERE {$whereClause}";
    
    $params = array_merge($values, $whereParams);
    
    $result = executeQuery($sql, $params);
    
    if ($result && isset($result['affected_rows'])) {
        return $result['affected_rows'];
    }
    
    return false;
}

/**
 * Kayıt silme fonksiyonu
 * @param string $table Tablo adı
 * @param string $whereClause WHERE koşulu (örn: "id = ?")
 * @param array $whereParams WHERE koşulu parametreleri
 * @return int|bool Etkilenen satır sayısı veya hata durumunda false
 */
function delete($table, $whereClause, $whereParams = []) {
    $sql = "DELETE FROM {$table} WHERE {$whereClause}";
    
    $result = executeQuery($sql, $whereParams);
    
    if ($result && isset($result['affected_rows'])) {
        return $result['affected_rows'];
    }
    
    return false;
}