<?php
/**
 * Lojistik Otomasyon Sistemi Flash Mesaj Yönetimi
 */

/**
 * Flash mesajı ayarlama
 * @param string $type Mesaj türü (success, error, warning, info)
 * @param string $message Mesaj içeriği
 * @return void
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_messages'][$type][] = $message;
}

/**
 * Flash mesajlarını alma ve temizleme
 * @return array Flash mesajları
 */
function getFlashMessages() {
    $messages = isset($_SESSION['flash_messages']) ? $_SESSION['flash_messages'] : [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Flash mesajlarını HTML olarak görüntüleme
 * @return string Flash mesajları HTML
 */
function displayFlashMessages() {
    $messages = getFlashMessages();
    $html = '';
    
    if (!empty($messages)) {
        foreach ($messages as $type => $typeMessages) {
            $alertClass = 'alert-info';
            
            switch ($type) {
                case 'success':
                    $alertClass = 'alert-success';
                    break;
                case 'error':
                    $alertClass = 'alert-danger';
                    break;
                case 'warning':
                    $alertClass = 'alert-warning';
                    break;
            }
            
            foreach ($typeMessages as $message) {
                $html .= '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
                $html .= $message;
                $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>';
                $html .= '</div>';
            }
        }
    }
    
    return $html;
}