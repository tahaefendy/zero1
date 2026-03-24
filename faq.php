<?php
require __DIR__ . '/includes/init.php';

$pageTitle = 'Sık Sorulan Sorular';
include __DIR__ . '/views/layouts/header.php';

// FAQ soruları ve cevapları
$faqs = [
    [
        'category' => 'Sipariş',
        'questions' => [
            [
                'question' => 'Siparişimi nasıl verebilirim?',
                'answer' => 'Sipariş vermek için öncelikle ürünleri sepete ekleyin. Sepetinizi kontrol ettikten sonra "Sipariş Tamamla" butonuna tıklayarak ödeme sayfasına geçebilirsiniz. Ödeme işlemini tamamladıktan sonra siparişiniz onaylanacaktır.'
            ],
            [
                'question' => 'Siparişimi nasıl takip edebilirim?',
                'answer' => 'Sipariş takibi için hesabınıza giriş yaparak "Siparişlerim" bölümünden sipariş durumunuzu görebilirsiniz. Ayrıca sipariş onay e-postasında bulunan takip numarası ile de siparişinizi takip edebilirsiniz.'
            ],
            [
                'question' => 'Siparişimi iptal edebilir miyim?',
                'answer' => 'Siparişiniz henüz kargoya verilmediyse iptal edebilirsiniz. İptal işlemi için müşteri hizmetlerimizle iletişime geçmeniz gerekmektedir. Kargoya verilen siparişler için iade süreci uygulanır.'
            ]
        ]
    ],
    [
        'category' => 'Kargo ve Teslimat',
        'questions' => [
            [
                'question' => 'Kargo ücreti ne kadar?',
                'answer' => '150 TL ve üzeri siparişlerde kargo ücretsizdir. 150 TL altındaki siparişlerde kargo ücreti 25 TL\'dir. Kargo ücreti sipariş özetinde gösterilmektedir.'
            ],
            [
                'question' => 'Siparişim ne zaman kargoya verilir?',
                'answer' => 'Siparişleriniz ödeme onayından sonra 1-2 iş günü içinde kargoya verilir. Hafta sonu verilen siparişler pazartesi günü işleme alınır.'
            ],
            [
                'question' => 'Hangi kargo firması ile gönderim yapıyorsunuz?',
                'answer' => 'Siparişleriniz güvenilir kargo firmaları ile gönderilmektedir. Kargo firması siparişinizin bulunduğu bölgeye göre belirlenir ve sipariş takip bilgilerinizde belirtilir.'
            ],
            [
                'question' => 'Yurtdışına kargo gönderimi yapıyor musunuz?',
                'answer' => 'Şu anda sadece Türkiye içi kargo gönderimi yapmaktayız. Yurtdışı gönderimler için lütfen müşteri hizmetlerimizle iletişime geçin.'
            ]
        ]
    ],
    [
        'category' => 'İade ve Değişim',
        'questions' => [
            [
                'question' => 'Ürün iadesi nasıl yapılır?',
                'answer' => 'Ürünlerinizi 14 gün içinde iade edebilirsiniz. İade için ürünün kullanılmamış, etiketli ve orijinal ambalajında olması gerekmektedir. İade talebinizi "Siparişlerim" bölümünden oluşturabilirsiniz.'
            ],
            [
                'question' => 'İade ücreti kim tarafından karşılanır?',
                'answer' => 'Ürün hatası veya yanlış ürün gönderimi durumunda iade kargo ücreti tarafımızca karşılanır. Diğer durumlarda iade kargo ücreti müşteriye aittir.'
            ],
            [
                'question' => 'İade işlemi ne kadar sürer?',
                'answer' => 'İade edilen ürünlerin kontrolü 3-5 iş günü içinde tamamlanır. Onaylandıktan sonra ödeme 5-7 iş günü içinde hesabınıza iade edilir.'
            ],
            [
                'question' => 'Beden değişimi yapabilir miyim?',
                'answer' => 'Evet, ürün kullanılmamış ve etiketli ise beden değişimi yapabilirsiniz. Değişim talebinizi "Siparişlerim" bölümünden oluşturabilirsiniz.'
            ]
        ]
    ],
    [
        'category' => 'Ödeme',
        'questions' => [
            [
                'question' => 'Hangi ödeme yöntemlerini kabul ediyorsunuz?',
                'answer' => 'Kredi kartı, banka kartı, havale/EFT ve kapıda ödeme seçeneklerini kabul ediyoruz. Tüm ödemeler SSL şifreleme ile güvenli bir şekilde işlenmektedir.'
            ],
            [
                'question' => 'Kapıda ödeme yapabilir miyim?',
                'answer' => 'Evet, kapıda nakit veya kredi kartı ile ödeme yapabilirsiniz. Kapıda ödeme seçeneği sipariş özetinde mevcuttur.'
            ],
            [
                'question' => 'Ödeme güvenliği nasıl sağlanıyor?',
                'answer' => 'Tüm ödeme işlemleri 256-bit SSL şifreleme ile korunmaktadır. Kredi kartı bilgileriniz saklanmaz ve güvenli ödeme altyapısı kullanılmaktadır.'
            ]
        ]
    ],
    [
        'category' => 'Hesap ve Üyelik',
        'questions' => [
            [
                'question' => 'Nasıl üye olabilirim?',
                'answer' => 'Sağ üst köşedeki "Giriş Yap" butonuna tıklayarak kayıt sayfasına ulaşabilirsiniz. E-posta adresiniz ve şifrenizle kolayca üye olabilirsiniz.'
            ],
            [
                'question' => 'Şifremi unuttum, ne yapmalıyım?',
                'answer' => 'Giriş sayfasında "Şifremi Unuttum" linkine tıklayarak e-posta adresinizi girebilirsiniz. Size şifre sıfırlama linki gönderilecektir.'
            ],
            [
                'question' => 'Hesap bilgilerimi nasıl güncelleyebilirim?',
                'answer' => 'Hesabınıza giriş yaptıktan sonra "Hesabım" bölümünden tüm bilgilerinizi güncelleyebilirsiniz.'
            ]
        ]
    ]
];
?>

<div class="faq-section">
    <div class="container">
        <!-- Hero Section -->
        <div class="faq-hero">
            <h1>Sık Sorulan Sorular</h1>
            <p class="faq-subtitle">Merak ettiğiniz soruların cevaplarını burada bulabilirsiniz</p>
        </div>

        <!-- FAQ Categories -->
        <div class="faq-content">
            <?php foreach ($faqs as $category): ?>
            <div class="faq-category">
                <h2 class="faq-category-title">
                    <i class="fas fa-folder"></i>
                    <?php echo e($category['category']); ?>
                </h2>
                
                <div class="faq-accordion">
                    <?php foreach ($category['questions'] as $index => $faq): ?>
                    <div class="faq-item">
                        <button class="faq-question" onclick="toggleFaq(this)">
                            <span><?php echo e($faq['question']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="faq-answer">
                            <p><?php echo nl2br(e($faq['answer'])); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Contact CTA -->
        <div class="faq-cta">
            <h2>Cevabını bulamadınız mı?</h2>
            <p>Bizimle iletişime geçin, size yardımcı olmaktan mutluluk duyarız.</p>
            <a href="<?php echo url('contact'); ?>" class="btn btn-primary">
                <span>İletişime Geç</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<script>
function toggleFaq(button) {
    const faqItem = button.closest('.faq-item');
    const answer = faqItem.querySelector('.faq-answer');
    const icon = button.querySelector('i');
    const isOpen = faqItem.classList.contains('active');
    
    // Tüm FAQ'ları kapat
    document.querySelectorAll('.faq-item').forEach(item => {
        item.classList.remove('active');
        item.querySelector('.faq-answer').style.maxHeight = null;
        item.querySelector('.faq-question i').style.transform = 'rotate(0deg)';
    });
    
    // Eğer tıklanan açık değilse aç
    if (!isOpen) {
        faqItem.classList.add('active');
        answer.style.maxHeight = answer.scrollHeight + 'px';
        icon.style.transform = 'rotate(180deg)';
    }
}
</script>

<?php include __DIR__ . '/views/layouts/footer.php'; ?>

