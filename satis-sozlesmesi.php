<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$footerLinks = getFooterLinks($db); 
$settingsQuery = $db->query("SELECT * FROM settings");
$settings = [];
while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) { $settings[$row['setting_key']] = $row['setting_value']; }

$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Satış Sözleşmesi ve Kurallar - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <!-- Navbar -->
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
        
        <div class="max-w-4xl mx-auto">
            <div class="text-center mb-10">
                <h1 class="text-3xl md:text-4xl font-black mb-2 <?= $tema['accent_text'] ?>">Mesafeli Satış Sözleşmesi</h1>
                <p class="opacity-60 text-sm">ve Kullanıcı Davranış Kuralları</p>
            </div>

            <div class="<?= $tema['card_bg'] ?> p-8 md:p-12 rounded-3xl border <?= $tema['border'] ?> shadow-2xl leading-relaxed text-sm md:text-base opacity-90 space-y-8">
                
                <!-- 1. Genel Kurallar -->
                <section>
                    <h3 class="text-xl font-bold mb-3 flex items-center gap-2 text-blue-400">
                        <i data-lucide="scale" class="w-5 h-5"></i> 1. TARAFLAR VE KONU
                    </h3>
                    <p>İşbu sözleşme, NeonPazar (bundan böyle "PLATFORM" olarak anılacaktır) ile platforma üye olan, ürün satan veya satın alan kişi (bundan böyle "KULLANICI" veya "SATICI" olarak anılacaktır) arasında akdedilmiştir. Sözleşmenin konusu, platform üzerinden yapılan alışverişler ve kullanıcıların uyması gereken kurallardır.</p>
                </section>

                <hr class="border-white/10">

                <!-- 2. Yasaklı İçerik Maddesi -->
                <section class="bg-red-500/10 border border-red-500/30 p-6 rounded-2xl">
                    <h3 class="text-xl font-bold mb-4 flex items-center gap-2 text-red-500">
                        <i data-lucide="alert-octagon" class="w-6 h-6"></i> 2. YASAKLI İÇERİKLER VE DAVRANIŞLAR
                    </h3>
                    <p class="mb-4 font-bold">Kullanıcılar ve Satıcılar, platformu kullanırken aşağıdaki kurallara uymakla yükümlüdür. Bu kuralların ihlali durumunda tüm hukuki ve cezai sorumluluk tamamen şahsa aittir.</p>
                    
                    <ul class="list-disc pl-5 space-y-2 marker:text-red-500">
                        <li>
                            <strong>+18 ve Müstehcen İçerik:</strong> Ürün görsellerinde, ürün açıklamalarında, profil fotoğraflarında veya sohbet (mesajlaşma) kısmında cinsel içerikli, +18, pornografik veya genel ahlaka aykırı materyallerin paylaşılması kesinlikle yasaktır.
                        </li>
                        <li>
                            <strong>Küfür, Hakaret ve Zorbalık:</strong> Platform üzerindeki sohbet sisteminde veya ürün yorumlarında diğer kullanıcılara, satıcılara veya platform yöneticilerine karşı küfür, hakaret, tehdit veya aşağılayıcı ifadeler kullanmak yasaktır.
                        </li>
                        <li>
                            <strong>Siyasi ve İdeolojik Propaganda:</strong> Ürünlerin tanıtımında veya kullanıcılar arası iletişimde herhangi bir siyasi partiyi, ideolojiyi, örgütü övmek veya yermek; siyasi propaganda yapmak, ayrımcı ve nefret söylemi içeren ifadeler kullanmak yasaktır.
                        </li>
                        <li>
                            <strong>Yasa Dışı Ürünler:</strong> Satışı kanunen yasak olan (silah, uyuşturucu, çalıntı mal vb.) ürünlerin siteye eklenmesi yasaktır.
                        </li>
                    </ul>
                </section>

                <hr class="border-white/10">

                <!-- 3. Yasal Sorumluluk -->
                <section>
                    <h3 class="text-xl font-bold mb-3 flex items-center gap-2 text-yellow-500">
                        <i data-lucide="shield-alert" class="w-5 h-5"></i> 3. YASAL SORUMLULUK VE YAPTIRIMLAR
                    </h3>
                    <p class="mb-4">NeonPazar, 5651 sayılı kanun kapsamında "Yer Sağlayıcı" konumundadır. Platformda paylaşılan içeriklerin (ürünler, görseller, mesajlar) hukuki ve cezai sorumluluğu <strong>tamamen içeriği oluşturan kullanıcıya aittir.</strong></p>
                    <p class="mb-4">Yukarıda belirtilen yasaklı içeriklerin tespiti halinde:</p>
                    <ul class="list-decimal pl-5 space-y-2 opacity-80">
                        <li>İlgili içerik (ürün, yorum, mesaj) derhal yayından kaldırılır.</li>
                        <li>Kullanıcının hesabı süresiz olarak kapatılır (banlanır).</li>
                        <li>Gerekli durumlarda kullanıcının IP adresi, kayıtlı telefon numarası ve kimlik bilgileri <strong>resmi makamlarla ve savcılıkla paylaşılır.</strong></li>
                        <li>Doğacak maddi ve manevi zararlardan kullanıcı sorumlu tutulacaktır.</li>
                    </ul>
                </section>

                <hr class="border-white/10">

                <!-- 4. Satış ve İade -->
                <section>
                    <h3 class="text-xl font-bold mb-3 flex items-center gap-2 text-green-400">
                        <i data-lucide="shopping-cart" class="w-5 h-5"></i> 4. SATIŞ VE İADE POLİTİKASI
                    </h3>
                    <p class="mb-2">Satıcılar, sattıkları ürünün ayıplı veya görselden farklı çıkması durumunda iadeyi kabul etmekle yükümlüdür.</p>
                    <p class="opacity-80 bg-black/20 p-4 rounded-xl border border-white/5">
                        <?= nl2br(htmlspecialchars($settings['policy_sales'] ?? 'Varsayılan satış politikası.')) ?>
                    </p>
                </section>

                <hr class="border-white/10">

                <!-- 5. Gizlilik -->
                <section>
                    <h3 class="text-xl font-bold mb-3 flex items-center gap-2 text-purple-400">
                        <i data-lucide="lock" class="w-5 h-5"></i> 5. GİZLİLİK VE KİŞİSEL VERİLERİN KORUNMASI
                    </h3>
                    <div class="space-y-4">
                        <p class="opacity-80 bg-black/20 p-4 rounded-xl border border-white/5">
                            <?= nl2br(htmlspecialchars($settings['policy_privacy'] ?? 'Kullanıcı verileri 3. şahıslarla paylaşılmaz.')) ?>
                        </p>
                        <p>Platform, kullanıcıların kişisel verilerini 6698 sayılı Kişisel Verilerin Korunması Kanunu (KVKK) kapsamında korumayı taahhüt eder. Kullanıcı verileri, yasal zorunluluklar haricinde üçüncü şahıslarla paylaşılmaz.</p>
                        <p>Kullanıcı, üyelik formunda belirttiği bilgilerin doğru olduğunu kabul eder. Yanlış beyanlardan doğacak sorumluluk kullanıcıya aittir.</p>
                    </div>
                </section>

                <hr class="border-white/10">

                <!-- 6. Ödeme Güvenliği -->
                <section>
                    <h3 class="text-xl font-bold mb-3 flex items-center gap-2 text-blue-500">
                        <i data-lucide="credit-card" class="w-5 h-5"></i> 6. ÖDEME VE GÜVENLİK
                    </h3>
                    <p>NeonPazar, kullanıcılar arasındaki para transferi ve bakiye işlemlerinde güvenliği en üst düzeyde tutar. Ancak, kullanıcıların kendi hesap şifrelerini ve güvenlik bilgilerini koruma yükümlülüğü kendilerine aittir.</p>
                </section>

                <hr class="border-white/10">

                <!-- 7. Uyuşmazlık Çözümü -->
                <section>
                    <h3 class="text-xl font-bold mb-3 flex items-center gap-2 text-gray-400">
                        <i data-lucide="gavel" class="w-5 h-5"></i> 7. UYUŞMAZLIKLARIN ÇÖZÜMÜ
                    </h3>
                    <p>İşbu sözleşmeden doğabilecek ihtilaflarda, NeonPazar kayıtları (bilgisayar-ses kayıtları gibi manyetik ortamdaki kayıtlar dahil) kesin delil oluşturur. İhtilafların çözümünde Tüketici Hakem Heyetleri ve Mahkemeleri yetkilidir.</p>
                </section>
                
                <div class="mt-8 pt-8 border-t border-white/20 text-center text-xs opacity-50">
                    <p>Bu siteye üye olan ve alışveriş yapan herkes işbu sözleşmeyi okumuş ve kabul etmiş sayılır.</p>
                </div>

            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'footer.php'; ?>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>