<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hakkımızda - NeonPazar</title>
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
                <!-- YENİ EKLENEN BUTON -->
                <a href="iletisim.php" class="text-sm font-bold opacity-70 hover:opacity-100 transition hidden md:flex items-center gap-2">
                    <i data-lucide="mail" class="w-4 h-4"></i> İletişim
                </a>
                
                <a href="index.php" class="text-sm font-bold opacity-70 hover:opacity-100 transition flex items-center gap-2">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> NeonPazara Dön
                </a>
            </div>
        </div>
    </nav>

    <!-- İçerik -->
    <div class="flex-grow">
        
        <!-- Hero Bölümü -->
        <div class="relative overflow-hidden py-20 md:py-32 text-center">
            <div class="absolute top-0 left-0 w-full h-full bg-gradient-to-b from-transparent to-black/5 pointer-events-none"></div>
            <div class="container mx-auto px-4 relative z-10">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full border <?= $tema['border'] ?> <?= $tema['card_bg'] ?> mb-6">
                    <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                    <span class="text-xs font-bold uppercase tracking-widest opacity-70">Geleceğin Alışveriş Deneyimi</span>
                </div>
                <h1 class="text-4xl md:text-6xl font-black mb-6 leading-tight <?= $tema['accent_text'] ?>">
                    Alışverişi Yeniden <br class="hidden md:block" /> Tanımlıyoruz.
                </h1>
                <p class="text-lg md:text-xl opacity-60 max-w-2xl mx-auto leading-relaxed">
                    NeonPazar, teknolojiyi estetikle buluşturan, kullanıcı dostu ve güvenilir bir pazar yeridir. Biz sadece ürün satmıyoruz, bir yaşam tarzı sunuyoruz.
                </p>
            </div>
        </div>

        <!-- İstatistikler / Değerler -->
        <div class="container mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl border <?= $tema['border'] ?> text-center transform hover:-translate-y-2 transition duration-300 shadow-xl">
                    <div class="w-16 h-16 mx-auto mb-6 rounded-2xl <?= $tema['primary'] ?> flex items-center justify-center text-white shadow-lg">
                        <i data-lucide="rocket" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Hızlı Teslimat</h3>
                    <p class="text-sm opacity-60">Siparişleriniz ışık hızında hazırlanır ve en güvenli kargo firmalarıyla kapınıza kadar ulaştırılır.</p>
                </div>
                <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl border <?= $tema['border'] ?> text-center transform hover:-translate-y-2 transition duration-300 shadow-xl">
                    <div class="w-16 h-16 mx-auto mb-6 rounded-2xl <?= $tema['primary'] ?> flex items-center justify-center text-white shadow-lg">
                        <i data-lucide="shield-check" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Güvenli Alışveriş</h3>
                    <p class="text-sm opacity-60">Uçtan uca şifreleme ve güvenli ödeme altyapımızla bilgileriniz her zaman koruma altındadır.</p>
                </div>
                <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl border <?= $tema['border'] ?> text-center transform hover:-translate-y-2 transition duration-300 shadow-xl">
                    <div class="w-16 h-16 mx-auto mb-6 rounded-2xl <?= $tema['primary'] ?> flex items-center justify-center text-white shadow-lg">
                        <i data-lucide="heart-handshake" class="w-8 h-8"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-3">Müşteri Odaklı</h3>
                    <p class="text-sm opacity-60">7/24 destek hattımız ve kullanıcı dostu iade politikamızla her zaman yanınızdayız.</p>
                </div>
            </div>
        </div>

        <!-- Hikayemiz -->
        <div class="container mx-auto px-4 py-16 md:py-24">
            <div class="max-w-4xl mx-auto <?= $tema['card_bg'] ?> rounded-[3rem] border <?= $tema['border'] ?> p-8 md:p-16 shadow-2xl relative overflow-hidden">
                <!-- Dekoratif Arka Plan -->
                <div class="absolute -top-24 -right-24 w-64 h-64 rounded-full <?= $tema['primary'] ?> opacity-10 blur-3xl"></div>
                <div class="absolute -bottom-24 -left-24 w-64 h-64 rounded-full <?= $tema['accent_text'] ?> opacity-10 blur-3xl"></div>

                <div class="relative z-10">
                    <h2 class="text-3xl md:text-4xl font-black mb-8 <?= $tema['accent_text'] ?>">Hikayemiz</h2>
                    <div class="space-y-6 text-lg opacity-80 leading-relaxed">
                        <p>
                            2025 yılında, e-ticaret dünyasındaki karmaşadan sıkılan bir grup vizyoner yazılımcı ve tasarımcı tarafından İstanbul'da kurulduk. Amacımız basitti: Karmaşık menülerden, yavaş yüklenen sayfalardan ve güven vermeyen satıcılardan arınmış bir platform yaratmak.
                        </p>
                        <p>
                            <strong>NeonPazar</strong> ismi, dijital dünyanın canlılığını ve pazar yerinin samimiyetini birleştirme arzumuzdan geliyor. "Neon" modern teknolojiyi ve hızı, "Pazar" ise güveni ve çeşitliliği temsil ediyor.
                        </p>
                        <p>
                            Bugün binlerce mutlu müşterimiz ve yüzlerce seçkin satıcımızla büyümeye devam ediyoruz. Teknoloji, moda ve ev yaşam kategorilerinde en trend ürünleri en uygun fiyatlarla sunmak için var gücümüzle çalışıyoruz.
                        </p>
                    </div>
                    
                    <div class="mt-12 pt-8 border-t <?= $tema['border'] ?> flex flex-col md:flex-row items-center justify-between gap-6">
                        <div class="text-center md:text-left">
                            <div class="text-3xl font-black <?= $tema['accent_text'] ?>">10K+</div>
                            <div class="text-xs font-bold uppercase opacity-50 tracking-widest">Mutlu Müşteri</div>
                        </div>
                        <div class="text-center md:text-left">
                            <div class="text-3xl font-black <?= $tema['accent_text'] ?>">500+</div>
                            <div class="text-xs font-bold uppercase opacity-50 tracking-widest">Onaylı Satıcı</div>
                        </div>
                        <div class="text-center md:text-left">
                            <div class="text-3xl font-black <?= $tema['accent_text'] ?>">%99</div>
                            <div class="text-xs font-bold uppercase opacity-50 tracking-widest">Memnuniyet</div>
                        </div>
                    </div>
                </div>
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