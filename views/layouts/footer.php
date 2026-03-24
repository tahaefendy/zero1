    </main>

    <!-- Cart Sidebar -->
    <div class="cart-sidebar" id="cartSidebar">
        <div class="cart-sidebar-overlay" onclick="closeCartSidebar()"></div>
        <div class="cart-sidebar-content">
            <div class="cart-sidebar-header">
                <div class="cart-sidebar-title-wrapper">
                    <div class="cart-icon-header">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div>
                        <h2>SEPETİM</h2>
                        <p class="cart-item-count" id="cartItemCount">0 ürün</p>
                    </div>
                </div>
                <button class="cart-sidebar-close" onclick="closeCartSidebar()" aria-label="Kapat">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="cart-sidebar-body" id="cartSidebarBody">
                <div class="cart-loading">
                    <div class="cart-loading-icon">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                    <p>Sepetiniz yükleniyor...</p>
                </div>
            </div>
            <div class="cart-sidebar-footer" id="cartSidebarFooter" style="display: none;">
                <div class="cart-footer-content">
                    <div class="cart-total">
                        <span class="cart-total-label">GENEL TOPLAM</span>
                        <span class="cart-total-price" id="cartTotalPrice">₺0,00</span>
                    </div>
                    <div class="cart-sidebar-actions">
                        <a href="<?php echo url('cart'); ?>" class="btn-cart-view">
                            <i class="fas fa-eye"></i>
                            <span>SEPETİM</span>
                        </a>
                        <a href="<?php echo url('checkout'); ?>" class="btn-cart-checkout">
                            <i class="fas fa-credit-card"></i>
                            <span>SİPARİŞ TAMAMLA</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Section -->
    <?php
    if (class_exists('Database')) {
        $db = Database::getInstance();
        $statistics = $db->fetchAll("
            SELECT * FROM statistics 
            WHERE status = 'active' 
            ORDER BY sort_order ASC, id ASC
            LIMIT 4
        ");
    } else {
        $statistics = [];
    }
    ?>
    <?php if (!empty($statistics)): ?>
    <section class="statistics-section">
        <div class="statistics-container">
            <div class="statistics-grid">
                <?php foreach ($statistics as $stat): ?>
                <div class="statistics-card" data-value="<?php echo $stat['value']; ?>" data-suffix="<?php echo e($stat['suffix']); ?>">
                    <div class="statistics-card-content">
                        <div class="statistics-number">
                            <span class="stat-number">0</span><span class="stat-suffix"><?php echo e($stat['suffix']); ?></span>
                        </div>
                        <div class="statistics-title"><?php echo e($stat['title']); ?></div>
                        <div class="statistics-line" style="background-color: var(--stat-color-<?php echo e($stat['color']); ?>);"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="footer-top">
            <div class="container">
                <div class="footer-grid">
                    <div class="footer-column footer-logo-column">
                        <a href="<?php echo url(); ?>" class="footer-logo">
                            <img src="<?php echo url('public/images/logo-yazı-beyaz.png'); ?>" alt="ZERO1 WEAR" class="footer-logo-image">
                        </a>
                        <p>Modern ve güvenilir alışveriş deneyimi için buradayız. En kaliteli ürünleri en uygun fiyatlarla sizlere sunuyoruz.</p>
                        <div class="social-links">
                        <a href="#" target="_blank" aria-label="Instagram" class="social-link instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="#" target="_blank" aria-label="Facebook" class="social-link facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                        </div>
                    </div>

                    <div class="footer-column">
                        <h4>Kurumsal</h4>
                        <ul>
                            <li><a href="<?php echo url('about'); ?>">Hakkımızda</a></li>
                            <li><a href="<?php echo url('contact'); ?>">İletişim</a></li>
                            <li><a href="<?php echo url('faq'); ?>">SSS</a></li>
                            <li><a href="<?php echo url('terms'); ?>">KVKK</a></li>
                        </ul>
                    </div>

                    <?php
                    // Kategorileri veritabanından çek
                    if (class_exists('Database')) {
                        $db = Database::getInstance();
                        $footerCategories = $db->fetchAll(
                            "SELECT id, name, slug FROM categories WHERE status = 'active' AND parent_id IS NULL ORDER BY sort_order ASC"
                        );
                    } else {
                        $footerCategories = [];
                    }
                    ?>
                    <?php if (!empty($footerCategories)): ?>
                    <div class="footer-column">
                        <h4>Kategoriler</h4>
                        <ul>
                            <?php foreach ($footerCategories as $cat): ?>
                            <li><a href="<?php echo url('category/' . $cat['slug']); ?>"><?php echo e($cat['name']); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <div class="footer-column">
                        <h4>Müşteri Hizmetleri</h4>
                        <ul>
                            <li><a href="<?php echo url('shipping'); ?>">Kargo ve Teslimat</a></li>
                            <li><a href="<?php echo url('returns'); ?>">İade ve Değişim</a></li>
                            <li><a href="<?php echo url('payment'); ?>">Ödeme Yöntemleri</a></li>
                            <li><a href="<?php echo url('track-order'); ?>">Sipariş Takibi</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container">
                <p>© <?php echo date('Y'); ?> ZERO1 WEAR. Tüm hakları saklıdır.</p>
            </div>
        </div>
    </footer>

    <!-- WhatsApp Floating Button -->
    <a href="https://wa.me/905469758455" target="_blank" class="whatsapp-float" aria-label="WhatsApp ile iletişime geç">
        <i class="fab fa-whatsapp"></i>
    </a>

    <script src="<?php echo url('public/js/main.js'); ?>"></script>
</body>
</html>

