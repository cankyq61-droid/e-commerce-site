<?php
include 'baglanti.php';
$tema = getActiveTheme($db, $THEMES);
$footerLinks = getFooterLinks($db); 
$settingsQuery = $db->query("SELECT * FROM settings"); $settings = []; while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) { $settings[$row['setting_key']] = $row['setting_value']; }

$kayitMesaji = (isset($_GET['kayit']) && $_GET['kayit'] == 'basarili') ? "Kayıt başarılı! Şimdi giriş yapabilirsiniz." : "";

// --- ŞİFRE SIFIRLAMA MANTIĞI ---
$resetStep = 1; // 1: Kullanıcı Adı Sor, 2: Güvenlik Sorusu Sor
$resetError = "";
$resetSuccess = "";
$foundUser = null;

// SORULAR LİSTESİ (Veritabanındaki ID ile eşleşmeli)
$QUESTIONS = [
    1 => "İlk Okulunuzun adı nedir?",
    2 => "En sevdiğin yemek nedir?",
    3 => "En yakın arkadaşın kimdir?"
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. AŞAMA: Kullanıcıyı Bul
    if (isset($_POST['action']) && $_POST['action'] == 'find_user') {
        $username = $_POST['reset_username'];
        $stmt = $db->prepare("SELECT id, username, security_question FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $foundUser = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($foundUser) {
            $resetStep = 2; // 2. Aşamaya geç
        } else {
            $resetError = "Bu kullanıcı adıyla kayıtlı üye bulunamadı.";
        }
    }
    
    // 2. AŞAMA: Cevabı Doğrula ve Şifreyi Değiştir
    if (isset($_POST['action']) && $_POST['action'] == 'verify_answer') {
        $uid = $_POST['user_id'];
        $answer = trim($_POST['answer']);
        $newPass = $_POST['new_password'];
        
        // Cevabı kontrol et
        $stmt = $db->prepare("SELECT security_answer FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        $realAnswer = $stmt->fetchColumn();
        
        // Büyük/küçük harf duyarsız kontrol (strcasecmp veya strtolower)
        if (mb_strtolower($realAnswer) == mb_strtolower($answer)) {
            // Şifreyi Güncelle
            $update = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$newPass, $uid]);
            $resetSuccess = "Şifreniz başarıyla değiştirildi! Şimdi giriş yapabilirsiniz.";
            $resetStep = 1; // Başa dön
        } else {
            $resetError = "Güvenlik cevabı hatalı!";
            // Tekrar kullanıcı verisini çek ki form 2. adımda kalsın
            $stmt = $db->prepare("SELECT id, username, security_question FROM users WHERE id = ?");
            $stmt->execute([$uid]);
            $foundUser = $stmt->fetch(PDO::FETCH_ASSOC);
            $resetStep = 2;
        }
    }

    // GİRİŞ İŞLEMİ
    if (!isset($_POST['action']) && isset($_POST['username'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];
        $sorgu = $db->prepare("SELECT * FROM users WHERE username = :u AND password = :p");
        $sorgu->execute(['u' => $username, 'p' => $password]);
        $user = $sorgu->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            if ($user['status'] == 'active') {
                $_SESSION['user_id'] = $user['id']; $_SESSION['username'] = $user['username']; $_SESSION['role'] = $user['role']; $_SESSION['full_name'] = $user['full_name'];
                header("Location: " . ($user['role'] == 'customer' ? "index.php" : "admin_panel.php")); exit;
            } else { $hata = "Hesabınız pasif durumda."; }
        } else { $hata = "Kullanıcı adı veya şifre hatalı!"; }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
    <script>
        function openResetModal() { document.getElementById('reset_modal').classList.remove('hidden'); }
        function closeResetModal() { document.getElementById('reset_modal').classList.add('hidden'); }
    </script>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <div class="flex-grow flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> p-10 rounded-3xl shadow-2xl w-full max-w-sm border <?= $tema['border'] ?> relative overflow-hidden animate-in fade-in zoom-in duration-500">
            <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r <?= $tema['gradient'] ?>"></div>

            <div class="text-center mb-8">
                <div class="inline-flex p-3 rounded-2xl mb-4 shadow-lg <?= $tema['primary'] ?> text-white"><i data-lucide="lock" class="w-8 h-8"></i></div>
                <h2 class="text-2xl font-black tracking-tight <?= $tema['accent_text'] ?>">Giriş Yap</h2>
                <p class="text-xs opacity-60 mt-1 font-bold uppercase tracking-widest">NeonPazar</p>
            </div>
            
            <?php if(!empty($kayitMesaji)): ?><div class="bg-green-500/20 text-green-500 p-3 rounded-xl mb-4 text-xs font-bold flex gap-2"><i data-lucide="check-circle" class="w-4 h-4"></i> <?= $kayitMesaji ?></div><?php endif; ?>
            <?php if(!empty($resetSuccess)): ?><div class="bg-green-500/20 text-green-500 p-3 rounded-xl mb-4 text-xs font-bold flex gap-2"><i data-lucide="check-circle" class="w-4 h-4"></i> <?= $resetSuccess ?></div><?php endif; ?>
            <?php if(isset($hata)): ?><div class="bg-red-500/20 text-red-400 p-3 rounded-xl mb-4 text-xs font-bold flex gap-2"><i data-lucide="alert-circle" class="w-4 h-4"></i> <?= $hata ?></div><?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Kullanıcı Adı</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none opacity-50"><i data-lucide="user" class="w-4 h-4"></i></div>
                        <input type="text" name="username" required class="w-full pl-10 p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase opacity-60 mb-1 ml-1">Şifre</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none opacity-50"><i data-lucide="key" class="w-4 h-4"></i></div>
                        <input type="password" name="password" required class="w-full pl-10 p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                    </div>
                    <div class="text-right mt-2">
                        <button type="button" onclick="openResetModal()" class="text-[10px] font-bold opacity-60 hover:opacity-100 hover:text-red-400 transition">Şifremi Unuttum?</button>
                    </div>
                </div>
                <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3.5 rounded-xl shadow-lg transition hover:scale-105 active:scale-95 flex justify-center gap-2">GİRİŞ YAP</button>
            </form>

            <div class="mt-6 text-center border-t <?= $tema['border'] ?> pt-4 border-dashed">
                <p class="text-xs opacity-60 mb-2">Hesabın yok mu?</p>
                <a href="kayit.php" class="text-sm font-bold <?= $tema['accent_text'] ?> hover:underline flex items-center justify-center gap-1">Hemen Kayıt Ol <i data-lucide="arrow-right" class="w-3 h-3"></i></a>
            </div>
            <div class="mt-4 text-center"><a href="index.php" class="text-xs opacity-50 hover:opacity-100 transition flex items-center justify-center gap-1"><i data-lucide="arrow-left" class="w-3 h-3"></i>NeonPazara Dön</a></div>
        </div>
    </div>

    <!-- ŞİFRE SIFIRLAMA MODALI (ADIMLI) -->
    <!-- Eğer post işlemi varsa ve reset step 2 ise modal açık gelsin -->
    <div id="reset_modal" class="fixed inset-0 bg-black/90 backdrop-blur-sm z-50 flex items-center justify-center p-4 <?= $resetStep == 2 || !empty($resetError) ? '' : 'hidden' ?>">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 shadow-2xl w-full max-w-md relative">
            <button type="button" onclick="closeResetModal(); window.location.href='giris.php';" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            
            <div class="text-center mb-6">
                <h3 class="text-xl font-bold <?= $tema['accent_text'] ?>">Şifre Yenileme</h3>
                <?php if($resetError): ?><p class="text-xs text-red-400 font-bold mt-2 bg-red-500/10 p-2 rounded"><?= $resetError ?></p><?php endif; ?>
            </div>

            <form method="POST" class="space-y-4">
                <?php if($resetStep == 1): ?>
                    <!-- ADIM 1: KULLANICI ADI SOR -->
                    <input type="hidden" name="action" value="find_user">
                    <p class="text-sm opacity-70 text-center mb-4">Hesabınızı bulmak için kullanıcı adınızı girin.</p>
                    <div>
                        <label class="text-xs font-bold opacity-50 uppercase">Kullanıcı Adı</label>
                        <input type="text" name="reset_username" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                    </div>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-3 rounded-xl shadow-lg transition">DEVAM ET</button>

                <?php elseif($resetStep == 2 && $foundUser): ?>
                    <!-- ADIM 2: GÜVENLİK SORUSU SOR -->
                    <input type="hidden" name="action" value="verify_answer">
                    <input type="hidden" name="user_id" value="<?= $foundUser['id'] ?>">
                    
                    <div class="bg-yellow-500/10 border border-yellow-500/30 p-4 rounded-xl mb-4">
                        <p class="text-[10px] font-bold text-yellow-500 uppercase mb-1">GÜVENLİK SORUSU</p>
                        <p class="font-bold text-sm text-white">
                            <?= $QUESTIONS[$foundUser['security_question']] ?? 'Soru bulunamadı' ?>
                        </p>
                    </div>

                    <div>
                        <label class="text-xs font-bold opacity-50 uppercase">Cevabınız</label>
                        <input type="text" name="answer" required placeholder="Cevabı buraya yazın" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-yellow-500 outline-none transition">
                    </div>

                    <div class="pt-4 border-t border-white/10 mt-4">
                        <label class="text-xs font-bold opacity-50 uppercase">Yeni Şifre</label>
                        <input type="text" name="new_password" required placeholder="Yeni şifrenizi girin" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-green-500 outline-none transition text-green-400 font-bold">
                    </div>

                    <button type="submit" class="w-full bg-green-600 hover:bg-green-500 text-white font-bold py-3 rounded-xl shadow-lg transition mt-2">ŞİFREYİ DEĞİŞTİR</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script>lucide.createIcons();</script>
</body>
</html>