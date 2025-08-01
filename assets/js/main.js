/**
 * Lojistik Otomasyon Sistemi Ana JavaScript Dosyası
 */

// Sayfa yüklendiğinde çalışacak kodlar
document.addEventListener('DOMContentLoaded', function() {
    // Sidebar toggle işlevi
    initSidebar();
    
    // Tooltip ve Popover'ları etkinleştirme
    initTooltipsAndPopovers();
    
    // DataTables'ı etkinleştirme
    initDataTables();
    
    // Form doğrulama
    initFormValidation();
    
    // Bildirim işlemleri
    initNotifications();
    
    // Otomatik kapanan uyarılar
    initAlerts();
    
    // Dosya yükleme önizleme
    initFileUploadPreview();
});

/**
 * Sidebar toggle işlevini başlatır
 */
function initSidebar() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const content = document.getElementById('content');
    const navbar = document.querySelector('.navbar');
    const footer = document.querySelector('.footer');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            // Sidebar durumunu değiştirme
            sidebar.classList.toggle('collapsed');
            
            // İçerik alanını ayarlama
            content.classList.toggle('full-width');
            
            // Navbar ve footer'ı ayarlama
            navbar.classList.toggle('full-width');
            footer.classList.toggle('full-width');
            
            // Sidebar durumunu localStorage'a kaydetme
            if (sidebar.classList.contains('collapsed')) {
                localStorage.setItem('sidebar', 'collapsed');
            } else {
                localStorage.setItem('sidebar', 'expanded');
            }
        });
        
        // Sayfa yüklendiğinde localStorage'dan sidebar durumunu alma
        const sidebarState = localStorage.getItem('sidebar');
        if (sidebarState === 'collapsed') {
            sidebar.classList.add('collapsed');
            content.classList.add('full-width');
            navbar.classList.add('full-width');
            footer.classList.add('full-width');
        }
    }
    
    // Mobil cihazlarda sidebar'ı otomatik gizleme
    if (window.innerWidth < 768) {
        if (sidebar && !sidebar.classList.contains('collapsed')) {
            sidebar.classList.add('collapsed');
            if (content) content.classList.add('full-width');
            if (navbar) navbar.classList.add('full-width');
            if (footer) footer.classList.add('full-width');
        }
    }
    
    // Pencere boyutu değiştiğinde kontrol etme
    window.addEventListener('resize', function() {
        if (window.innerWidth < 768) {
            if (sidebar && !sidebar.classList.contains('collapsed')) {
                sidebar.classList.add('collapsed');
                if (content) content.classList.add('full-width');
                if (navbar) navbar.classList.add('full-width');
                if (footer) footer.classList.add('full-width');
            }
        }
    });
}

/**
 * Bootstrap Tooltip ve Popover'ları başlatır
 */
function initTooltipsAndPopovers() {
    // Tooltip'leri etkinleştirme
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Popover'ları etkinleştirme
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

/**
 * DataTables'ı başlatır
 */
function initDataTables() {
    const dataTables = document.querySelectorAll('.datatable');
    
    if (dataTables.length > 0) {
        dataTables.forEach(function(table) {
            const options = {
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/tr.json'
                },
                responsive: true,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Tümü"]],
                pageLength: 25
            };
            
            // Özel sıralama seçenekleri
            if (table.hasAttribute('data-order')) {
                const orderData = table.getAttribute('data-order').split(',');
                options.order = [[parseInt(orderData[0]), orderData[1]]];
            }
            
            // Sıralama yapılmayacak sütunlar
            if (table.hasAttribute('data-no-sort')) {
                const noSortColumns = table.getAttribute('data-no-sort').split(',').map(Number);
                options.columnDefs = [{
                    targets: noSortColumns,
                    orderable: false
                }];
            }
            
            // DataTable'ı başlatma
            new DataTable(table, options);
        });
    }
}

/**
 * Form doğrulama işlevlerini başlatır
 */
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    // Bootstrap form doğrulama
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
    
    // Şifre eşleşme kontrolü
    const passwordFields = document.querySelectorAll('input[type="password"][data-match]');
    passwordFields.forEach(field => {
        const targetId = field.getAttribute('data-match');
        const targetField = document.getElementById(targetId);
        
        if (targetField) {
            field.addEventListener('input', () => {
                if (field.value !== targetField.value) {
                    field.setCustomValidity('Şifreler eşleşmiyor.');
                } else {
                    field.setCustomValidity('');
                }
            });
            
            targetField.addEventListener('input', () => {
                if (field.value !== targetField.value) {
                    field.setCustomValidity('Şifreler eşleşmiyor.');
                } else {
                    field.setCustomValidity('');
                }
            });
        }
    });
}

/**
 * Bildirim işlevlerini başlatır
 */
function initNotifications() {
    // Bildirimi okundu olarak işaretleme
    const notificationLinks = document.querySelectorAll('.notification-item');
    notificationLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const notificationId = this.getAttribute('data-notification-id');
            if (notificationId) {
                markNotificationAsRead(notificationId);
            }
        });
    });
    
    // Tüm bildirimleri okundu olarak işaretleme
    const markAllReadBtn = document.getElementById('markAllNotificationsRead');
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            markAllNotificationsAsRead();
        });
    }
}

/**
 * Bildirimi okundu olarak işaretler
 * @param {number} id - Bildirim ID'si
 */
function markNotificationAsRead(id) {
    // AJAX isteği gönderme
    fetch(BASE_URL + '?page=notifications&action=mark_read&id=' + id, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'csrf_token=' + document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Bildirim sayısını güncelleme
            updateNotificationCount(data.unread_count);
            
            // Bildirim öğesini güncelleme
            const notificationItem = document.querySelector(`.notification-item[data-notification-id="${id}"]`);
            if (notificationItem) {
                notificationItem.classList.remove('unread');
                notificationItem.classList.add('read');
            }
        }
    })
    .catch(error => console.error('Bildirim işaretleme hatası:', error));
}

/**
 * Tüm bildirimleri okundu olarak işaretler
 */
function markAllNotificationsAsRead() {
    // AJAX isteği gönderme
    fetch(BASE_URL + '?page=notifications&action=mark_all_read', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'csrf_token=' + document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Bildirim sayısını güncelleme
            updateNotificationCount(0);
            
            // Tüm bildirim öğelerini güncelleme
            const notificationItems = document.querySelectorAll('.notification-item.unread');
            notificationItems.forEach(item => {
                item.classList.remove('unread');
                item.classList.add('read');
            });
        }
    })
    .catch(error => console.error('Tüm bildirimleri işaretleme hatası:', error));
}

/**
 * Bildirim sayısını günceller
 * @param {number} count - Okunmamış bildirim sayısı
 */
function updateNotificationCount(count) {
    const notificationBadge = document.getElementById('notificationBadge');
    if (notificationBadge) {
        if (count > 0) {
            notificationBadge.textContent = count;
            notificationBadge.style.display = 'inline-block';
        } else {
            notificationBadge.style.display = 'none';
        }
    }
}

/**
 * Otomatik kapanan uyarıları başlatır
 */
function initAlerts() {
    const autoCloseAlerts = document.querySelectorAll('.alert-dismissible.auto-close');
    autoCloseAlerts.forEach(alert => {
        const delay = alert.getAttribute('data-delay') || 5000;
        setTimeout(() => {
            const closeButton = alert.querySelector('.btn-close');
            if (closeButton) {
                closeButton.click();
            } else {
                alert.remove();
            }
        }, parseInt(delay));
    });
}

/**
 * Dosya yükleme önizleme işlevini başlatır
 */
function initFileUploadPreview() {
    const fileInputs = document.querySelectorAll('input[type="file"][data-preview]');
    fileInputs.forEach(input => {
        const previewId = input.getAttribute('data-preview');
        const previewElement = document.getElementById(previewId);
        
        if (previewElement) {
            input.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        if (previewElement.tagName === 'IMG') {
                            previewElement.src = e.target.result;
                        } else {
                            previewElement.style.backgroundImage = `url(${e.target.result})`;
                        }
                    };
                    
                    reader.readAsDataURL(this.files[0]);
                }
            });
        }
    });
}

/**
 * Yükleme göstergesini gösterir veya gizler
 * @param {boolean} show - Gösterme durumu
 */
function toggleLoadingSpinner(show) {
    let spinner = document.getElementById('loadingSpinner');
    
    if (show) {
        if (!spinner) {
            spinner = document.createElement('div');
            spinner.id = 'loadingSpinner';
            spinner.className = 'loading-overlay';
            spinner.innerHTML = '<div class="loading-spinner"></div>';
            document.body.appendChild(spinner);
        }
        spinner.style.display = 'flex';
    } else if (spinner) {
        spinner.style.display = 'none';
    }
}

/**
 * Onay kutusu gösterir
 * @param {string} message - Gösterilecek mesaj
 * @param {function} callback - Onay sonrası çalışacak fonksiyon
 */
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

/**
 * Tarih formatını düzenler
 * @param {string} dateString - Tarih string'i
 * @returns {string} - Formatlanmış tarih
 */
function formatDate(dateString) {
    if (!dateString) return '';
    
    const date = new Date(dateString);
    return date.toLocaleDateString('tr-TR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

/**
 * Tarih ve saat formatını düzenler
 * @param {string} dateString - Tarih string'i
 * @returns {string} - Formatlanmış tarih ve saat
 */
function formatDateTime(dateString) {
    if (!dateString) return '';
    
    const date = new Date(dateString);
    return date.toLocaleDateString('tr-TR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Para birimi formatını düzenler
 * @param {number} amount - Miktar
 * @param {string} currency - Para birimi (varsayılan: ₺)
 * @returns {string} - Formatlanmış para birimi
 */
function formatCurrency(amount, currency = '₺') {
    return new Intl.NumberFormat('tr-TR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount) + ' ' + currency;
}

/**
 * Aktivite ikonu döndürür
 * @param {string} activityType - Aktivite türü
 * @returns {string} - Font Awesome ikon sınıfı
 */
function getActivityIcon(activityType) {
    const icons = {
        'login': 'sign-in-alt',
        'logout': 'sign-out-alt',
        'create': 'plus-circle',
        'update': 'edit',
        'delete': 'trash-alt',
        'view': 'eye',
        'download': 'download',
        'upload': 'upload',
        'send': 'paper-plane',
        'receive': 'inbox',
        'payment': 'money-bill-wave',
        'shipment': 'shipping-fast',
        'project': 'project-diagram',
        'customer': 'user-tie',
        'vehicle': 'truck',
        'warehouse': 'warehouse',
        'inventory': 'boxes',
        'route': 'route',
        'driver': 'id-card',
        'user': 'user',
        'setting': 'cog',
        'report': 'chart-bar',
        'notification': 'bell',
        'document': 'file-alt',
        'maintenance': 'tools',
        'profile_update': 'user-edit',
        'password_change': 'key',
        'profile_image_update': 'camera'
    };
    
    return icons[activityType] || 'circle';
}

/**
 * Durum rozeti sınıfını döndürür
 * @param {string} status - Durum kodu
 * @returns {string} - Bootstrap rozet sınıfı
 */
function getStatusBadgeClass(status) {
    const classes = {
        'active': 'success',
        'inactive': 'secondary',
        'pending': 'warning',
        'completed': 'primary',
        'cancelled': 'danger',
        'in_transit': 'info',
        'preparing': 'warning',
        'delivered': 'success',
        'returned': 'danger',
        'on_hold': 'secondary',
        'scheduled': 'primary',
        'maintenance': 'warning',
        'available': 'success',
        'unavailable': 'danger',
        'low_stock': 'warning',
        'out_of_stock': 'danger',
        'in_stock': 'success'
    };
    
    return classes[status] || 'secondary';
}