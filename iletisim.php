<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// Footer linklerini çekmek zorundayız, yoksa footer.php hata verir
$footerLinks = getFooterLinks($db); 

// Ayarları çek
$settingsQuery = $db->query("SELECT * FROM settings");
$settings = [];
while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$mesajDurumu = "";

// FORM GÖNDERİLDİ Mİ?
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = htmlspecialchars(trim($_POST['name']));
    $surname = htmlspecialchars(trim($_POST['surname']));
    $email = htmlspecialchars(trim($_POST['email']));
    $subject = htmlspecialchars(trim($_POST['subject']));
    $message = htmlspecialchars(trim($_POST['message']));

    if (!empty($name) && !empty($email) && !empty($message)) {
        try {
            $stmt = $db->prepare("INSERT INTO contact_messages (name, surname, email, subject, message) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $surname, $email, $subject, $message]);
            $mesajDurumu = "success";
        } catch (PDOException $e) {
            $mesajDurumu = "error"; 
        }
    } else {
        $mesajDurumu = "error"; 
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İletişim - NeonPazar</title>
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
        
        <div class="text-center mb-12">
            <h1 class="text-4xl md:text-5xl font-black mb-4 <?= $tema['accent_text'] ?>">Bize Ulaşın</h1>
            <p class="opacity-60 max-w-2xl mx-auto">Sorularınız, önerileriniz veya iş birlikleri için bizimle iletişime geçmekten çekinmeyin.</p>
        </div>

        <?php if($mesajDurumu == 'success'): ?>
            <div class="max-w-6xl mx-auto mb-8 bg-green-500/20 border border-green-500/50 text-green-600 p-4 rounded-xl flex items-center gap-3 animate-bounce">
                <i data-lucide="check-circle"></i> Mesajınız başarıyla iletildi! En kısa sürede dönüş yapacağız.
            </div>
        <?php elseif($mesajDurumu == 'error'): ?>
            <div class="max-w-6xl mx-auto mb-8 bg-red-500/20 border border-red-500/50 text-red-600 p-4 rounded-xl flex items-center gap-3">
                <i data-lucide="alert-triangle"></i> Lütfen tüm alanları eksiksiz doldurunuz.
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 max-w-6xl mx-auto">
            
            <!-- İletişim Bilgileri -->
            <div class="space-y-8">
                <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl border <?= $tema['border'] ?> shadow-xl h-full relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br <?= $tema['gradient'] ?> opacity-10 rounded-bl-full"></div>
                    
                    <h3 class="text-2xl font-bold mb-8 flex items-center gap-3">
                        <span class="p-3 rounded-xl <?= $tema['primary'] ?> text-white shadow-lg"><i data-lucide="map-pin"></i></span>
                        Merkez Ofis
                    </h3>

                    <div class="space-y-6">
                        <div class="flex items-start gap-4">
                            <div class="mt-1 opacity-70"><i data-lucide="navigation"></i></div>
                            <div>
                                <strong class="block text-lg mb-1">Adres</strong>
                                <p class="opacity-60 leading-relaxed"><?= nl2br(htmlspecialchars($settings['contact_address'] ?? 'Adres girilmedi')) ?></p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <div class="mt-1 opacity-70"><i data-lucide="phone"></i></div>
                            <div>
                                <strong class="block text-lg mb-1">Telefon</strong>
                                <p class="opacity-60"><?= htmlspecialchars($settings['contact_phone'] ?? 'Belirtilmedi') ?></p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <div class="mt-1 opacity-70"><i data-lucide="mail"></i></div>
                            <div>
                                <strong class="block text-lg mb-1">E-Posta</strong>
                                <p class="opacity-60"><?= htmlspecialchars($settings['contact_email'] ?? 'Belirtilmedi') ?></p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4 pt-4 border-t <?= $tema['border'] ?>">
                            <div class="mt-1 opacity-70"><i data-lucide="clock"></i></div>
                            <div>
                                <strong class="block text-lg mb-1">Çalışma Saatleri</strong>
                                <p class="opacity-60 text-sm">Hafta İçi: <?= htmlspecialchars($settings['contact_work_weekday'] ?? '-') ?></p>
                                <p class="opacity-60 text-sm">Hafta Sonu: <?= htmlspecialchars($settings['contact_work_weekend'] ?? '-') ?></p>
                            </div>
                        </div>
                    </div>                
                </div>
            </div>

            <!-- İletişim Formu -->
            <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl border <?= $tema['border'] ?> shadow-xl">
                <h3 class="text-2xl font-bold mb-6 flex items-center gap-3">
                    <span class="p-3 rounded-xl <?= $tema['primary'] ?> text-white shadow-lg"><i data-lucide="send"></i></span>
                    Bize Yazın
                </h3>
                
                <form method="POST" action="" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Adınız</label><input type="text" name="name" required class="w-full p-4 rounded-xl bg-black/5 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition" placeholder="Adınız"></div>
                        <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Soyadınız</label><input type="text" name="surname" required class="w-full p-4 rounded-xl bg-black/5 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition" placeholder="Soyadınız"></div>
                    </div>
                    <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">E-Posta Adresi</label><input type="email" name="email" required class="w-full p-4 rounded-xl bg-black/5 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition" placeholder="ornek@mail.com"></div>
                    <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Konu</label><select name="subject" class="w-full p-4 rounded-xl bg-black/5 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition [&>option]:text-black"><option value="Genel Soru">Genel Soru</option><option value="Sipariş Durumu">Sipariş Durumu</option><option value="İade / Değişim">İade / Değişim</option><option value="Satıcı Başvurusu">Satıcı Başvurusu</option><option value="Diğer">Diğer</option></select></div>
                    <div><label class="block text-xs font-bold uppercase opacity-50 mb-2">Mesajınız</label><textarea name="message" rows="4" required class="w-full p-4 rounded-xl bg-black/5 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition" placeholder="Mesajınızı buraya yazın..."></textarea></div>
                    <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-4 rounded-xl shadow-lg transition hover:scale-105 active:scale-95 mt-4 flex items-center justify-center gap-2">GÖNDER <i data-lucide="arrow-right" class="w-5 h-5"></i></button>
                </form>
            </div>
        </div>
    </div>

    <!-- FOOTER ÇAĞIRILIYOR -->
    <?php include 'footer.php'; ?>

    <script>lucide.createIcons();</script>
</body>
</html>