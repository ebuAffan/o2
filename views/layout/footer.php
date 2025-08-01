</main>

<!-- Alt Bilgi -->
<footer class="footer mt-auto py-3 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> <?php echo getSetting('company_name', 'Lojistik Otomasyon Sistemi'); ?></p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="mb-0 text-muted">Versiyon 1.0.0</p>
            </div>
        </div>
    </div>
</footer>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap5.min.js"></script>

<!-- Leaflet JS (Haritalar için) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Chart.js (Grafikler için) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Özel JS -->
<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>

<!-- Sayfa özel JS -->
<?php if (file_exists(ROOT_PATH . '/assets/js/pages/' . $page . '.js')): ?>
<script src="<?php echo BASE_URL; ?>/assets/js/pages/<?php echo $page; ?>.js"></script>
<?php endif; ?>

<script>
    // Global değişkenler
    var BASE_URL = '<?php echo BASE_URL; ?>';
    
    // Sidebar Toggle
    $(document).ready(function() {
        $('.sidebar-toggle').click(function() {
            $('.sidebar').toggleClass('show');
        });
        
        // Sidebar dışına tıklandığında kapat (mobil)
        $(document).click(function(e) {
            if ($(window).width() <= 991 && !$(e.target).closest('.sidebar, .sidebar-toggle').length) {
                $('.sidebar').removeClass('show');
            }
        });
    });
    
    // DataTables Türkçe dil ayarı
    $(document).ready(function() {
        if ($.fn.dataTable) {
            $.extend(true, $.fn.dataTable.defaults, {
                language: {
                    url: "//cdn.datatables.net/plug-ins/1.13.5/i18n/tr.json"
                }
            });
            
            // Tablo sınıfına sahip tüm tabloları DataTable olarak başlat
            $('.datatable').DataTable({
                responsive: true
            });
        }
        
        // Bildirim işlemleri
        $('.notification-item').on('click', function(e) {
            e.preventDefault();
            var notificationId = $(this).data('id');
            
            // AJAX ile bildirimi okundu olarak işaretle
            $.post('<?php echo BASE_URL; ?>/controllers/notifications.php', {
                action: 'mark_read',
                notification_id: notificationId,
                csrf_token: '<?php echo generateCsrfToken(); ?>'
            }, function(response) {
                // Başarılı ise bildirimi gizle veya güncelle
                if (response.success) {
                    // Bildirimi gizle
                    $('.notification-item[data-id="' + notificationId + '"]').fadeOut();
                    
                    // Bildirim sayısını güncelle
                    var count = parseInt($('.nav-link .badge').text()) - 1;
                    if (count > 0) {
                        $('.nav-link .badge').text(count);
                    } else {
                        $('.nav-link .badge').remove();
                    }
                }
            }, 'json');
        });
        
        // Tüm bildirimleri okundu olarak işaretle
        $('.mark-all-read').on('click', function(e) {
            e.preventDefault();
            
            // AJAX ile tüm bildirimleri okundu olarak işaretle
            $.post('<?php echo BASE_URL; ?>/controllers/notifications.php', {
                action: 'mark_all_read',
                csrf_token: '<?php echo generateCsrfToken(); ?>'
            }, function(response) {
                // Başarılı ise bildirimleri gizle veya güncelle
                if (response.success) {
                    // Bildirimleri gizle
                    $('.notification-item').fadeOut();
                    
                    // Bildirim sayısını güncelle
                    $('.nav-link .badge').remove();
                    
                    // Bildirim listesini güncelle
                    $('.notification-list').html('<div class="dropdown-item text-center">Bildirim bulunmuyor</div>');
                    $('.mark-all-read').parent().remove();
                }
            }, 'json');
        });
    });
</script>

</body>
</html>