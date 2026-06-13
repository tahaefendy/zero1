// Ana JavaScript Dosyası

// Page Loader - Sayfa yüklendiğinde loading ekranını gizle
let pageLoadStartTime = Date.now();
const MIN_LOADER_DISPLAY_TIME = 1200; 

window.addEventListener('load', function() {
    const pageLoader = document.getElementById('page-loader');
    if (pageLoader) {
        const elapsedTime = Date.now() - pageLoadStartTime;
        const remainingTime = Math.max(0, MIN_LOADER_DISPLAY_TIME - elapsedTime);
        
        // En az 1 saniye gösterilmesini garanti et
        setTimeout(function() {
            pageLoader.classList.add('hidden');
            // Animasyon tamamlandıktan sonra DOM'dan kaldır (opsiyonel)
            setTimeout(function() {
                pageLoader.style.display = 'none';
            }, 500);
        }, remainingTime);
    }
});

// Sayfa yükleme başladığında zamanı kaydet
if (document.readyState === 'loading') {
    pageLoadStartTime = Date.now();
} else {
    // Sayfa zaten yüklenmişse, şimdiki zamanı kaydet
    pageLoadStartTime = Date.now();
}

document.addEventListener('DOMContentLoaded', function() {
    // Flash message kapatma
    const closeFlash = document.querySelector('.close-flash');
    if (closeFlash) {
        closeFlash.addEventListener('click', function() {
            const flashMsg = this.closest('.flash-message');
            flashMsg.style.opacity = '0';
            flashMsg.style.transform = 'translateY(-20px)';
            setTimeout(function() {
                flashMsg.style.display = 'none';
            }, 300);
        });
    }

    // Otomatik flash message kapatma (2.5 saniye sonra)
    const flashMessage = document.querySelector('.flash-message');
    if (flashMessage) {
        // Fade in animasyonu
        flashMessage.style.opacity = '0';
        flashMessage.style.transform = 'translateY(-20px)';
        setTimeout(function() {
            flashMessage.style.transition = 'all 0.3s ease';
            flashMessage.style.opacity = '1';
            flashMessage.style.transform = 'translateY(0)';
        }, 100);

        // Otomatik kapatma (2.5 saniye)
        setTimeout(function() {
            flashMessage.style.opacity = '0';
            flashMessage.style.transform = 'translateY(-20px)';
            setTimeout(function() {
                flashMessage.style.display = 'none';
            }, 300);
        }, 2500);
    }

    // İstatistik animasyonunu başlat
    animateStatistics();

    // Scroll animasyonları
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Scroll ile görünen elementlere animasyon ekle
    document.querySelectorAll('.product-card, .section-title').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'all 0.6s ease-out';
        observer.observe(el);
    });

    // Hover efektleri için
    const productCards = document.querySelectorAll('.product-card');
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        });
    });

    // Lazy loading için
    const lazyImages = document.querySelectorAll('img[loading="lazy"]');
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                    }
                    img.classList.add('loaded');
                    observer.unobserve(img);
                }
            });
        });

        lazyImages.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        lazyImages.forEach(img => {
            img.classList.add('loaded');
        });
    }

    // Mobil yatay scroll için swipe desteği
    const featuredGridWrapper = document.querySelector('.featured-products-grid-wrapper');
    if (featuredGridWrapper && window.innerWidth <= 768) {
        let isDown = false;
        let startX;
        let scrollLeft;

        featuredGridWrapper.addEventListener('mousedown', (e) => {
            isDown = true;
            featuredGridWrapper.style.cursor = 'grabbing';
            startX = e.pageX - featuredGridWrapper.offsetLeft;
            scrollLeft = featuredGridWrapper.scrollLeft;
        });

        featuredGridWrapper.addEventListener('mouseleave', () => {
            isDown = false;
            featuredGridWrapper.style.cursor = 'grab';
        });

        featuredGridWrapper.addEventListener('mouseup', () => {
            isDown = false;
            featuredGridWrapper.style.cursor = 'grab';
        });

        featuredGridWrapper.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - featuredGridWrapper.offsetLeft;
            const walk = (x - startX) * 2;
            featuredGridWrapper.scrollLeft = scrollLeft - walk;
        });

        // Touch events
        let touchStartX = 0;
        let touchScrollLeft = 0;

        featuredGridWrapper.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0].pageX - featuredGridWrapper.offsetLeft;
            touchScrollLeft = featuredGridWrapper.scrollLeft;
        });

        featuredGridWrapper.addEventListener('touchmove', (e) => {
            const x = e.touches[0].pageX - featuredGridWrapper.offsetLeft;
            const walk = (x - touchStartX) * 2;
            featuredGridWrapper.scrollLeft = touchScrollLeft - walk;
        });
    }
});

// Sepet işlemleri
function addToCart(productId, quantity = 1) {
    // AJAX ile sepete ekleme işlemi
    fetch(window.baseUrl + '/api/cart/add.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Sepet badge güncelle
            updateCartBadge();
            // Sepet popup'ını aç ve içeriği yükle
            openCartSidebar();
            loadCartItems();
            // Başarı mesajı göster
            showNotification('Ürün sepete eklendi!', 'success');
        } else {
            showNotification(data.message || 'Bir hata oluştu', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Bir hata oluştu', 'error');
    });
}

// Sepet badge güncelle
function updateCartBadge() {
    fetch(window.baseUrl + '/api/cart/count.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.querySelector('.icon-link[href*="cart"] .badge');
            if (badge) {
                badge.textContent = data.count || 0;
                if (data.count > 0) {
                    badge.style.display = 'block';
                } else {
                    badge.style.display = 'none';
                }
            }
            // Sepet fiyatını güncelle
            updateCartPrice(data.total || 0);
        })
        .catch(error => {
            console.error('Sepet güncelleme hatası:', error);
        });
}

// Sepet fiyatını güncelle
function updateCartPrice(total) {
    const cartPrice = document.querySelector('.cart-price');
    if (cartPrice) {
        const formattedPrice = new Intl.NumberFormat('tr-TR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(total);
        cartPrice.textContent = formattedPrice + ' TL';
    }
}

// Bildirim göster
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `flash-message flash-${type}`;
    notification.innerHTML = `
        <div class="container">
            ${message}
            <button class="close-flash">&times;</button>
        </div>
    `;
    
    document.body.insertBefore(notification, document.body.firstChild);
    
    setTimeout(function() {
        notification.style.opacity = '0';
        setTimeout(function() {
            notification.remove();
        }, 300);
    }, 3000);
}

// Favori işlemleri
function addToWishlist(productId) {
    // Kullanıcı giriş durumunu kontrol et
    const isLoggedIn = window.isLoggedIn === true;
    
    if (!isLoggedIn) {
        showNotification('Favorilere eklemek için giriş yapmanız gerekmektedir', 'warning');
        // Giriş sayfasına yönlendir
        setTimeout(() => {
            window.location.href = window.baseUrl + '/login';
        }, 1500);
        return;
    }
    
    // AJAX ile favori ekleme/çıkarma işlemi
    fetch(window.baseUrl + '/api/wishlist/toggle.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Favori butonunu güncelle
            updateWishlistButton(productId, data.is_favorite);
            // Başarı mesajı göster
            showNotification(data.message, 'success');
        } else {
            if (data.requires_login) {
                showNotification(data.message, 'warning');
                setTimeout(() => {
                    window.location.href = window.baseUrl + '/login';
                }, 1500);
            } else {
                showNotification(data.message || 'Bir hata oluştu', 'error');
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Bir hata oluştu', 'error');
    });
}

// Favori butonunu güncelle
function updateWishlistButton(productId, isFavorite) {
    const wishlistButtons = document.querySelectorAll(`[onclick*="addToWishlist(${productId})"]`);
    wishlistButtons.forEach(btn => {
        const icon = btn.querySelector('i');
        if (icon) {
            if (isFavorite) {
                icon.classList.remove('far');
                icon.classList.add('fas');
                btn.classList.add('active');
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                btn.classList.remove('active');
            }
        }
    });
}

// Ürün sayfası yüklendiğinde favori durumunu kontrol et
function checkWishlistStatus(productId) {
    if (!window.isLoggedIn) {
        return;
    }
    
    fetch(window.baseUrl + `/api/wishlist/check.php?product_id=${productId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.is_favorite) {
                updateWishlistButton(productId, true);
            }
        })
        .catch(error => {
            console.error('Favori durumu kontrol hatası:', error);
        });
}

// Sepet Sidebar İşlemleri
function openCartSidebar() {
    const sidebar = document.getElementById('cartSidebar');
    if (sidebar) {
        sidebar.classList.add('active');
        document.body.style.overflow = 'hidden';
        loadCartItems();
    }
}

function closeCartSidebar() {
    const sidebar = document.getElementById('cartSidebar');
    if (sidebar) {
        sidebar.classList.remove('active');
        document.body.style.overflow = '';
    }
}

function loadCartItems() {
    const cartBody = document.getElementById('cartSidebarBody');
    const cartFooter = document.getElementById('cartSidebarFooter');
    
    if (!cartBody) return;
    
    // Loading göster
    cartBody.innerHTML = `
        <div class="cart-loading">
            <i class="fas fa-spinner fa-spin"></i>
            <p>Yükleniyor...</p>
        </div>
    `;
    cartFooter.style.display = 'none';
    
    fetch(window.baseUrl + '/api/cart/items.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderCartItems(data.items, data.total);
            } else {
                cartBody.innerHTML = `
                    <div class="cart-empty">
                        <i class="fas fa-shopping-bag"></i>
                        <p>Sepetinizde ürün bulunmamaktadır</p>
                    </div>
                `;
                cartFooter.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Sepet yükleme hatası:', error);
            cartBody.innerHTML = `
                <div class="cart-empty">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>Sepet yüklenirken bir hata oluştu</p>
                </div>
            `;
            cartFooter.style.display = 'none';
        });
}

function renderCartItems(items, total) {
    const cartBody = document.getElementById('cartSidebarBody');
    const cartFooter = document.getElementById('cartSidebarFooter');
    const cartTotalPrice = document.getElementById('cartTotalPrice');
    
    if (!cartBody) return;
    
    if (items.length === 0) {
        cartBody.innerHTML = `
            <div class="cart-empty">
                <i class="fas fa-shopping-bag"></i>
                <p>Sepetinizde ürün bulunmamaktadır</p>
            </div>
        `;
        cartFooter.style.display = 'none';
        return;
    }
    
    // Ürünleri render et
    cartBody.innerHTML = items.map(item => {
        const attributes = [];
        if (item.color) attributes.push(item.color);
        if (item.size) attributes.push(item.size);
        const attributeText = attributes.length > 0 ? attributes.join(' - ') : '';
        
        return `
            <div class="cart-item">
                <img src="${item.image_url}" alt="${item.name}" class="cart-item-image" onerror="this.src='${window.baseUrl}/public/images/no-image.svg'">
                <div class="cart-item-details">
                    <h3 class="cart-item-name">${item.name}</h3>
                    ${attributeText ? `<div class="cart-item-attributes">${attributeText}</div>` : ''}
                    <div class="cart-item-price">₺${formatPrice(item.subtotal)}</div>
                </div>
                <div class="cart-item-actions">
                    <button class="cart-item-remove" onclick="removeCartItem(${item.cart_id})" aria-label="Kaldır">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="cart-item-quantity">
                        <button onclick="updateCartItemQuantity(${item.cart_id}, ${item.quantity - 1})">-</button>
                        <input type="number" value="${item.quantity}" min="1" 
                               onchange="updateCartItemQuantity(${item.cart_id}, this.value)" 
                               onblur="if(this.value < 1) this.value = 1; updateCartItemQuantity(${item.cart_id}, this.value)">
                        <button onclick="updateCartItemQuantity(${item.cart_id}, ${item.quantity + 1})">+</button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    // Toplam fiyatı güncelle
    if (cartTotalPrice) {
        cartTotalPrice.textContent = `₺${formatPrice(total)}`;
    }
    
    cartFooter.style.display = 'block';
}

function updateCartItemQuantity(cartId, quantity) {
    quantity = parseInt(quantity);
    if (quantity < 1) quantity = 1;
    
    fetch(window.baseUrl + '/api/cart/update.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            cart_id: cartId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartBadge();
            loadCartItems();
        } else {
            showNotification(data.message || 'Bir hata oluştu', 'error');
        }
    })
    .catch(error => {
        console.error('Miktar güncelleme hatası:', error);
        showNotification('Bir hata oluştu', 'error');
    });
}

function removeCartItem(cartId) {
    if (!confirm('Bu ürünü sepetten çıkarmak istediğinize emin misiniz?')) {
        return;
    }
    
    fetch(window.baseUrl + '/api/cart/remove.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            cart_id: cartId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartBadge();
            loadCartItems();
            showNotification('Ürün sepetten çıkarıldı', 'success');
        } else {
            showNotification(data.message || 'Bir hata oluştu', 'error');
        }
    })
    .catch(error => {
        console.error('Ürün silme hatası:', error);
        showNotification('Bir hata oluştu', 'error');
    });
}

function formatPrice(price) {
    return new Intl.NumberFormat('tr-TR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(price);
}

// Sepet hover timeout değişkeni
let cartHoverTimeout = null;

// Sayfa yüklendiğinde sepet sayısını ve fiyatını güncelle
document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.icon-link[href*="cart"]')) {
        updateCartBadge();
    }
    
    // Sepet ikonuna tıklanınca sepeti aç
    const cartLinks = document.querySelectorAll('.icon-link[href*="cart"]');
    cartLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            openCartSidebar();
        });
        
        // Sepet ikonuna 2 saniye hover yapınca sepeti aç
        link.addEventListener('mouseenter', function() {
            // Önceki timeout'u temizle
            if (cartHoverTimeout) {
                clearTimeout(cartHoverTimeout);
            }
            
            // 2 saniye sonra sepeti aç
            cartHoverTimeout = setTimeout(function() {
                openCartSidebar();
            }, 1200);
        });
        
        // Mouse ayrılınca timeout'u temizle
        link.addEventListener('mouseleave', function() {
            if (cartHoverTimeout) {
                clearTimeout(cartHoverTimeout);
                cartHoverTimeout = null;
            }
        });
    });
    
    // ESC tuşu ile sepeti kapat
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeCartSidebar();
        }
    });
    
    // Hero Slider
    initHeroSlider();
});

// Hero Slider Fonksiyonları
function initHeroSlider() {
    const slider = document.querySelector('.hero-slider');
    if (!slider) return;
    
    const slides = slider.querySelectorAll('.slide');
    
    let currentSlide = 0;
    let slideInterval;
    
    // Slider'ı başlat
    function startSlider() {
        slideInterval = setInterval(() => {
            nextSlide();
        }, 5000); // 5 saniyede bir değiş
    }
    
    // Slider'ı durdur
    function stopSlider() {
        clearInterval(slideInterval);
    }
    
    // Sonraki slide'a geç
    function nextSlide() {
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
    }
    
    // Önceki slide'a geç
    function prevSlide() {
        currentSlide = (currentSlide - 1 + slides.length) % slides.length;
        showSlide(currentSlide);
    }
    
    // Belirli bir slide'ı göster
    function showSlide(index) {
        // Tüm slide'ları gizle
        slides.forEach((slide, i) => {
            slide.classList.remove('active');
            if (i === index) {
                slide.classList.add('active');
            }
        });
        
        // Video varsa oynat/durdur
        slides.forEach((slide, i) => {
            const video = slide.querySelector('.slide-video');
            if (video) {
                if (i === index) {
                    video.play().catch(e => console.log('Video oynatılamadı:', e));
                } else {
                    video.pause();
                }
            }
        });
    }
    
    // Mouse hover'da durdur
    slider.addEventListener('mouseenter', stopSlider);
    slider.addEventListener('mouseleave', startSlider);
    
    // Touch swipe desteği
    let touchStartX = 0;
    let touchEndX = 0;
    
    slider.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].screenX;
        stopSlider();
    });
    
    slider.addEventListener('touchend', (e) => {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
        startSlider();
    });
    
    function handleSwipe() {
        if (touchEndX < touchStartX - 50) {
            // Sola kaydırma - sonraki slide
            nextSlide();
        }
        if (touchEndX > touchStartX + 50) {
            // Sağa kaydırma - önceki slide
            prevSlide();
        }
    }
    
    // Klavye desteği
    document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') {
            stopSlider();
            prevSlide();
            startSlider();
        } else if (e.key === 'ArrowRight') {
            stopSlider();
            nextSlide();
            startSlider();
        }
    });
    
    // İlk slide'ı göster ve slider'ı başlat
    showSlide(0);
    startSlider();
}

// ========================================
// İSTATİSTİK ANİMASYONU
// ========================================
function animateStatistics() {
    const statCards = document.querySelectorAll('.statistics-card');
    
    if (statCards.length === 0) return;
    
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const card = entry.target;
                const targetValue = parseInt(card.dataset.value) || 0;
                const suffix = card.dataset.suffix || '+';
                const numberElement = card.querySelector('.stat-number');
                
                if (numberElement && !card.dataset.animated) {
                    card.dataset.animated = 'true';
                    animateNumber(numberElement, 0, targetValue, 2000, suffix);
                }
            }
        });
    }, observerOptions);
    
    statCards.forEach(card => {
        observer.observe(card);
    });
}

function animateNumber(element, start, end, duration, suffix) {
    const startTime = performance.now();
    const suffixElement = element.nextElementSibling;
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Easing function (ease-out)
        const easeOut = 1 - Math.pow(1 - progress, 3);
        const current = Math.floor(start + (end - start) * easeOut);
        
        element.textContent = current.toLocaleString('tr-TR');
        
        if (progress < 1) {
            requestAnimationFrame(update);
        } else {
            element.textContent = end.toLocaleString('tr-TR');
        }
    }
    
    requestAnimationFrame(update);
}

// ========================================
// KATEGORİ SAYFASI FONKSİYONLARI
// ========================================

// Filtreleri aç/kapat
function toggleFilters() {
    const sidebar = document.getElementById('filterSidebar');
    const overlay = document.getElementById('filterOverlay');
    
    if (sidebar && overlay) {
        const isActive = sidebar.classList.contains('active');
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        // Body scroll'u engelle/aç
        document.body.style.overflow = isActive ? '' : 'hidden';
    }
}

// Sidebar dışına tıklandığında kapat
function handleOverlayClick(e) {
    // Overlay'e tıklandığında sidebar'ı kapat
    // Sidebar içindeki elementlere tıklandığında stopPropagation ile engellenir
    toggleFilters();
}

// Sıralama uygula
function applySort(sortValue) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', sortValue);
    url.searchParams.delete('page'); // Sayfa numarasını sıfırla
    window.location.href = url.toString();
}

// Filtre formu gönderildiğinde sayfa numarasını sıfırla
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            // Sayfa numarasını kaldırmak için hidden input ekle
            const pageInput = filterForm.querySelector('input[name="page"]');
            if (pageInput) {
                pageInput.remove();
            }
            // Form normal şekilde submit edilecek
        });
    }

    // Filtre overlay'e tıklandığında kapat
    const overlay = document.getElementById('filterOverlay');
    if (overlay) {
        overlay.addEventListener('click', handleOverlayClick);
    }

    // Sidebar içindeki elementlere tıklandığında overlay'e event'in yayılmasını engelle
    const sidebar = document.getElementById('filterSidebar');
    if (sidebar) {
        sidebar.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    // ESC tuşu ile filtreleri kapat
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const sidebar = document.getElementById('filterSidebar');
            if (sidebar && sidebar.classList.contains('active')) {
                toggleFilters();
            }
        }
    });
});

// ========================================
// ARAMA ÖNERİLERİ (AUTOCOMPLETE)
// ========================================
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('.search-bar input');
    const searchForm = document.querySelector('.search-bar form');
    
    if (!searchInput) return;

    // Öneri kutusunu oluştur
    const suggestionsContainer = document.createElement('div');
    suggestionsContainer.className = 'search-suggestions';
    searchForm.appendChild(suggestionsContainer);

    let debounceTimer;

    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        clearTimeout(debounceTimer);
        
        if (query.length < 2) {
            suggestionsContainer.innerHTML = '';
            suggestionsContainer.classList.remove('active');
            return;
        }

        debounceTimer = setTimeout(() => {
            fetch(window.baseUrl + `/api/products/search.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(products => {
                    if (products.length > 0) {
                        suggestionsContainer.innerHTML = products.map(p => `
                            <a href="${p.url}" class="suggestion-item">
                                <img src="${p.image_url}" alt="${p.name}">
                                <div class="suggestion-info">
                                    <div class="suggestion-name">${p.name}</div>
                                    <div class="suggestion-price">${p.price_formatted}</div>
                                </div>
                            </a>
                        `).join('');
                        suggestionsContainer.classList.add('active');
                    } else {
                        suggestionsContainer.innerHTML = '';
                        suggestionsContainer.classList.remove('active');
                    }
                });
        }, 300);
    });

    // Dışarı tıklandığında kapat
    document.addEventListener('click', function(e) {
        if (!searchForm.contains(e.target)) {
            suggestionsContainer.classList.remove('active');
        }
    });
});

// ========================================
// E-BÜLTEN ABONELİĞİ
// ========================================
document.addEventListener('DOMContentLoaded', function() {
    const newsletterForm = document.getElementById('newsletterForm');
    const newsletterStatus = document.getElementById('newsletterStatus');
    
    if (!newsletterForm) return;

    newsletterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const email = document.getElementById('newsletterEmail').value;
        const submitBtn = this.querySelector('button');
        
        submitBtn.disabled = true;
        newsletterStatus.textContent = 'İşleniyor...';
        newsletterStatus.className = 'newsletter-status';

        fetch(window.baseUrl + '/api/newsletter/subscribe.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: email })
        })
        .then(response => response.json())
        .then(data => {
            newsletterStatus.textContent = data.message;
            newsletterStatus.className = 'newsletter-status ' + (data.success ? 'success' : 'error');
            if (data.success) {
                newsletterForm.reset();
            }
        })
        .catch(() => {
            newsletterStatus.textContent = 'Bir hata oluştu.';
            newsletterStatus.className = 'newsletter-status error';
        })
        .finally(() => {
            submitBtn.disabled = false;
        });
    });
});
