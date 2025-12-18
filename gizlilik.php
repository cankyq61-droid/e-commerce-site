<?php
include 'baglanti.php';

// Temayı Çek
$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gizlilik Politikası - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        /* Metin Okunabilirliği İçin */
        .prose h3 { font-weight: 800; margin-top: 1.5rem; margin-bottom: 0.5rem; }
        .prose p { margin-bottom: 1rem; line-height: 1.7; opacity: 0.8; }
        .prose ul { list-style-type: disc; padding-left: 1.5rem; margin-bottom: 1rem; opacity: 0.8; }
        .prose li { margin-bottom: 0.5rem; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <!-- Navbar (Diğer sayfalarla aynı) -->
    <nav class="sticky top-0 z-50 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md">
        <div class="container mx-auto px-4 h-16 md:h-20 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2 md:gap-3 group">
                <div class="<?= $tema['primary'] ?> p-1.5 md:p-2 rounded-xl text-white shadow-lg group-hover:rotate-12 transition">
                    <i data-lucide="shopping-bag" class="w-5 h-5 md:w-6 md:h-6"></i>
                </div>
                <span class="text-lg md:text-2xl font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">
                    Neon<span class="<?= $tema['text'] ?>">Pazar</span>
                </span>
            </a>
            <div class="flex items-center gap-4">
                <a href="index.php" class="text-sm font-bold opacity-70 hover:opacity-100 transition flex items-center gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> NeonPazara Dön
                </a>
            </div>
        </div>
    </nav>

    <!-- İçerik -->
    <div class="container mx-auto px-4 py-12 flex-grow">
        <div class="max-w-4xl mx-auto <?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 md:p-12 shadow-2xl">
            
            <h1 class="text-3xl md:text-4xl font-black mb-2 <?= $tema['accent_text'] ?>">Gizlilik Politikası</h1>
            <div class="text-xs font-mono opacity-50 mb-8 border-b <?= $tema['border'] ?> pb-4">
                SON GÜNCELLEME TARİHİ: 10/05/2025
            </div>

            <div class="prose max-w-none text-sm md:text-base">
                <p><strong>NeonPazar E-Ticaret Anonim Şirketi</strong> (“NeonPazar’’ veya ‘’Şirket”), olarak siz değerli müşterilerimizin kişisel verilerinin hukuka uygun olarak işlenmesine son derece önem veriyoruz.</p>
                <p>Bu kapsamda Şirket, kişisel verilerinizin, Veri Sorumlusu sıfatıyla başta Avrupa Birliği Genel Veri Koruma Tüzüğü ("GDPR") olmak üzere yürürlükte bulunan ulusal ve uluslararası mevzuatlar ile uyumlu olarak işlenmesini hedeflemektedir. Lütfen, işbu Gizlilik Politikası’nı (‘’Politika’’) dikkatli bir şekilde okumak için zaman ayırın.</p>

                <h3>1. Bu Politika Hakkında</h3>
                <p>İşbu Politika’nın amacı, Şirket tarafından işletilmekte olan <strong>www.neonpazar.com</strong> (“NeonPazar Platformu”) uzantılı internet sitesi ile mobil uygulamanın işletilmesi sırasında NeonPazar Platformu üyeleri/ziyaretçileri/kullanıcıları (“İlgili Kişi”) tarafından Şirket ile paylaşılan veya Şirket’in İlgili Kişi’nin Hizmetler’i kullanımı sırasında ürettiği kişisel verilerin kullanımına ilişkin koşul ve şartları kapsamaktadır.</p>

                <h3>2. İşlenen Kişisel Veriler</h3>
                <p>2.1. Biz ve hizmet sağlayıcılarımız, işbu Politika’da bahsedilen şekillerde Hizmetler aracılığıyla kişisel verilerinizi toplayabiliriz. İşbu Politika kapsamında arz edilen hüküm ve koşullar kapsamında "kişisel veri" ifadesi aşağıda yer alan bilgileri kapsayacaktır:</p>
                <ul>
                    <li>Kimlik Bilgisi</li>
                    <li>İletişim Bilgisi</li>
                    <li>Kullanıcı Bilgisi</li>
                    <li>Müşteri İşlem Bilgisi</li>
                    <li>İşlem Güvenliği Bilgisi</li>
                    <li>Finans Bilgisi</li>
                    <li>Konum Bilgisi</li>
                </ul>

                <h3>3. Kişisel Verilerin İşlenme Amaçları</h3>
                <p>NeonPazar olarak müşterilerimizin kişisel verilerini; kanunlarda açıkça öngörülmesi, bir sözleşmenin kurulması veya ifasıyla doğrudan doğruya ilgili olması, hukuki yükümlülüklerin yerine getirilmesi ve meşru menfaatlerimiz kapsamında işliyoruz.</p>
                <p>Kişisel verileriniz aşağıdaki amaçlar dâhilinde işlenmektedir:</p>
                <ul>
                    <li>Üyelik işlemlerinin sağlanması ve yürütülmesi</li>
                    <li>Ürün satış ve listeleme faaliyetlerinin yürütülmesi</li>
                    <li>Pazarlama, promosyon ve reklam faaliyetleri</li>
                    <li>Müşteri ilişkileri yönetimi ve talep/şikâyet takibi</li>
                    <li>Yasal yükümlülüklerin yerine getirilmesi</li>
                </ul>

                <h3>4. Kişisel Verilerin Aktarımı</h3>
                <p>Şirket, kişisel verilerinizi hukuken izin verilen hallerde; iş ortaklarına, hizmet alınan tedarikçilere (kargo, ödeme sistemleri, bulut bilişim vb.), yetkili kamu kurum ve kuruluşlarına aktarabilmektedir.</p>

                <h3>5. Üyelik ve Kayıt</h3>
                <p>Hizmetleri kullanmak için NeonPazar platformuna kayıt olmanız gerekmektedir. Kayıt sırasında adınız, e-posta adresiniz, telefon numaranız gibi temel bilgileri talep edebiliriz. Bu bilgiler, size daha iyi hizmet sunabilmek ve hesabınızın güvenliğini sağlamak amacıyla kullanılacaktır.</p>

                <h3>6. İletişim Bilgileri</h3>
                <p>Gizlilik politikamızla ilgili her türlü soru ve görüşünüz için bizimle iletişime geçebilirsiniz.</p>
                <ul class="list-none pl-0 mt-4 space-y-2 font-mono text-xs opacity-100">
                    <li><strong>Şirket Unvanı:</strong> NeonPazar E-Ticaret A.Ş.</li>
                    <li><strong>E-Posta:</strong> privacy@neonpazar.com</li>
                    <li><strong>Adres:</strong> Teknoloji Vadisi, Yazılım Cad. No: 1, Trabzon</li>
                </ul>
            </div>

            <div class="mt-8 pt-6 border-t <?= $tema['border'] ?> text-center">
                <a href="index.php" class="inline-flex items-center gap-2 <?= $tema['primary'] ?> text-white px-6 py-3 rounded-xl font-bold shadow-lg transition hover:scale-105">
                    <i data-lucide="check"></i> Okudum, Anladım
                </a>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="border-t <?= $tema['border'] ?> <?= $tema['card_bg'] ?> mt-auto">
        <div class="container mx-auto px-4 py-8 text-center">
            <div class="text-[10px] opacity-40">
                &copy; <?= date('Y') ?> NeonPazar. Tüm hakları saklıdır.
            </div>
        </div>
    </footer>

    <script>lucide.createIcons();</script>
</body>
</html>