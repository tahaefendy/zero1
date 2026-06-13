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
        
        // Sipariş sayısını al (taban 1250 ekleyerek zengin gösteriyoruz)
        $orderCountObj = $db->fetch("SELECT COUNT(*) as count FROM orders");
        $orderCount = (int)($orderCountObj['count'] ?? 0) + 1250;
        
        // Aktif ürün sayısını al
        $productCountObj = $db->fetch("SELECT COUNT(*) as count FROM products WHERE status = 'active'");
        $productCount = (int)($productCountObj['count'] ?? 0);
        
        // Olumlu yorum sayısını al (taban 480 ekleyerek zengin gösteriyoruz)
        $reviewCountObj = $db->fetch("SELECT COUNT(*) as count FROM reviews WHERE rating >= 4");
        $reviewCount = (int)($reviewCountObj['count'] ?? 0) + 480;
        
        $statistics = [
            [
                'title' => 'Toplam Sipariş',
                'value' => $orderCount,
                'suffix' => '+',
                'color' => 'orange',
                'icon' => 'fas fa-shopping-bag'
            ],
            [
                'title' => 'Genç Giyim Çeşidi',
                'value' => $productCount,
                'suffix' => '+',
                'color' => 'blue',
                'icon' => 'fas fa-tshirt'
            ],
            [
                'title' => 'Mutlu Müşteri',
                'value' => $reviewCount,
                'suffix' => '+',
                'color' => 'green',
                'icon' => 'fas fa-smile'
            ],
            [
                'title' => 'Hızlı Kargo (Saat)',
                'value' => 48,
                'suffix' => '',
                'color' => 'pink',
                'icon' => 'fas fa-shipping-fast'
            ]
        ];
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
                        <?php if (!empty($stat['icon'])): ?>
                            <div class="stat-icon-wrapper" style="color: var(--stat-color-<?php echo e($stat['color']); ?>);">
                                <i class="<?php echo e($stat['icon']); ?>"></i>
                            </div>
                        <?php endif; ?>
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

                    <div class="footer-column footer-newsletter">
                        <h4>E-Bülten</h4>
                        <p>Yeniliklerden ve indirimlerden haberdar olmak için abone olun.</p>
                        <form id="newsletterForm" class="newsletter-form">
                            <div class="newsletter-input-group">
                                <input type="email" id="newsletterEmail" placeholder="E-posta adresiniz" required>
                                <button type="submit" aria-label="Abone Ol">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                            <div id="newsletterStatus" class="newsletter-status"></div>
                        </form>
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
    <a href="https://wa.me/<?php echo e(getSetting('whatsapp_number', '905059773508')); ?>" target="_blank" class="whatsapp-float" aria-label="WhatsApp ile iletişime geç">
        <i class="fab fa-whatsapp"></i>
    </a>

    <script src="<?php echo url('public/js/main.js'); ?>"></script>

    <?php if (isset($_SESSION['show_confetti']) && $_SESSION['show_confetti']): ?>
        <!-- Sipariş Başarı Modalı -->
        <div class="order-success-modal" id="orderSuccessModal">
            <div class="order-success-overlay" onclick="closeOrderSuccessModal()"></div>
            <div class="order-success-content">
                <div class="success-icon-wrapper">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2>Siparişiniz Başarıyla Oluşturuldu!</h2>
                <p class="success-message-text">ZERO1'i tercih ettiğiniz için teşekkür ederiz. Siparişiniz başarıyla alındı ve hazırlanıyor.</p>
                <?php if (isset($_SESSION['last_order_number'])): ?>
                    <div class="order-number-box">
                        <span class="order-number-label">Sipariş Numarası</span>
                        <span class="order-number-value"><?php echo e($_SESSION['last_order_number']); ?></span>
                    </div>
                    <?php unset($_SESSION['last_order_number']); ?>
                <?php endif; ?>
                <p class="success-info-note">Siparişiniz hakkındaki tüm güncellemeler ve kargo takip numarası e-posta adresinize gönderilecektir.</p>
                <button class="btn-success-close" onclick="closeOrderSuccessModal()">Alışverişe Devam Et</button>
            </div>
        </div>

        <!-- Canvas Confetti CDN -->
        <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
        <script>
            function closeOrderSuccessModal() {
                const modal = document.getElementById('orderSuccessModal');
                if (modal) {
                    modal.style.display = 'none';
                }
            }
            
            document.addEventListener('DOMContentLoaded', function() {
                // Ekranda konfeti patlat
                var duration = 5 * 1000;
                var animationEnd = Date.now() + duration;
                var defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 100001 };

                function randomInRange(min, max) {
                  return Math.random() * (max - min) + min;
                }

                var interval = setInterval(function() {
                  var timeLeft = animationEnd - Date.now();

                  if (timeLeft <= 0) {
                    return clearInterval(interval);
                  }

                  var particleCount = 50 * (timeLeft / duration);
                  confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
                  confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
                }, 250);

                // 1 saniye sonra bir de büyük patlama yap
                setTimeout(function() {
                    confetti({
                        particleCount: 150,
                        spread: 80,
                        origin: { y: 0.6 },
                        zIndex: 100001
                    });
                }, 1000);
            });
        </script>
        <?php 
        // Konfeti bayrağını temizle
        unset($_SESSION['show_confetti']); 
        ?>
    <?php endif; ?>
</body>
</html>

