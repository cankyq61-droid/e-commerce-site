<?php
include 'baglanti.php';
$tema = getActiveTheme($db, $THEMES);

$mesaj = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $adsoyad = $_POST['full_name'];
    $kadi = $_POST['username'];
    $sifre = $_POST['password'];
    $tel = $_POST['phone'];
    $mail = $_POST['email'];
    
    // Güvenlik Sorusu Verileri
    $sec_question = $_POST['security_question'];
    $sec_answer = trim($_POST['security_answer']);

    // Sözleşme Onayları (Checkbox'lar işaretli gelmezse işlem yapılmaz)
    $gizlilik_onay = isset($_POST['privacy_confirm']);
    $satis_onay = isset($_POST['sales_confirm']);

    if (!$gizlilik_onay || !$satis_onay) {
        $mesaj = "Lütfen sözleşmeleri onaylayınız.";
    } elseif ($adsoyad && $kadi && $sifre && $sec_answer) {
        // Kullanıcı adı veya e-posta çakışma kontrolü
        $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$kadi, $mail]);
        
        if ($check->rowCount() > 0) {
            $mesaj = "Bu kullanıcı adı veya e-posta zaten kullanımda.";
        } else {
            $stmt = $db->prepare("INSERT INTO users (username, password, full_name, phone, email, role, balance, security_question, security_answer) VALUES (?, ?, ?, ?, ?, 'customer', 0, ?, ?)");
            $sonuc = $stmt->execute([$kadi, $sifre, $adsoyad, $tel, $mail, $sec_question, $sec_answer]);
            
            if ($sonuc) {
                header("Location: giris.php?kayit=basarili");
                exit;
            } else {
                $mesaj = "Kayıt sırasında bir hata oluştu.";
            }
        }
    } else {
        $mesaj = "Lütfen tüm alanları doldurun.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col items-center justify-center p-4">

    <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl shadow-2xl w-full max-w-md border <?= $tema['border'] ?> relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r <?= $tema['gradient'] ?>"></div>
        
        <div class="text-center mb-6">
            <h2 class="text-2xl font-black <?= $tema['accent_text'] ?>">Aramıza Katıl</h2>
            <p class="text-xs opacity-60 mt-1">NeonPazar dünyasına hoşgeldiniz.</p>
        </div>

        <?php if($mesaj): ?>
            <div class="bg-red-500/20 text-red-400 p-3 rounded-xl mb-4 text-xs font-bold text-center border border-red-500/30"><?= $mesaj ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div><label class="text-[10px] font-bold opacity-50 uppercase">Ad Soyad</label><input type="text" name="full_name" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
            <div><label class="text-[10px] font-bold opacity-50 uppercase">Kullanıcı Adı</label><input type="text" name="username" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
            <div><label class="text-[10px] font-bold opacity-50 uppercase">Şifre</label><input type="password" name="password" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
            
            <div class="grid grid-cols-2 gap-4">
                <div><label class="text-[10px] font-bold opacity-50 uppercase">Telefon</label><input type="text" name="phone" placeholder="05..." class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
                <div><label class="text-[10px] font-bold opacity-50 uppercase">E-Posta</label><input type="email" name="email" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition"></div>
            </div>

            <!-- GÜVENLİK SORUSU -->
            <div class="pt-4 border-t border-white/10">
                <div class="text-xs font-bold text-yellow-500 mb-2 flex items-center gap-2"><i data-lucide="shield-check" class="w-4 h-4"></i> Güvenlik Sorusu (Şifre Yenileme İçin)</div>
                <div class="space-y-2">
                    <select name="security_question" class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition [&>option]:text-black">
                        <option value="1">1. İlk Okulunuzun adı nedir?</option>
                        <option value="2">2. En sevdiğin yemek nedir?</option>
                        <option value="3">3. En yakın arkadaşın kimdir?</option>
                    </select>
                    <input type="text" name="security_answer" required placeholder="Cevabınız..." class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition">
                </div>
            </div>

            <!-- SÖZLEŞME ONAYLARI -->
            <div class="pt-4 border-t border-white/10 space-y-3">
                
                <!-- Gizlilik Sözleşmesi -->
                <div class="flex items-start gap-3 p-3 rounded-xl bg-black/10 border border-white/5 hover:border-white/10 transition">
                    <input type="checkbox" name="privacy_confirm" id="privacy_confirm" required class="mt-1 w-4 h-4 rounded border-gray-300 text-purple-600 focus:ring-purple-500 transition cursor-pointer">
                    <div>
                        <label for="privacy_confirm" class="text-xs font-bold cursor-pointer hover:text-white transition">Gizlilik Sözleşmesini onaylıyorum.</label>
                        <a href="gizlilik.php" target="_blank" class="block text-[10px] text-blue-400 hover:text-blue-300 hover:underline mt-0.5 flex items-center gap-1">
                            <i data-lucide="external-link" class="w-3 h-3"></i> Sözleşmeyi Oku
                        </a>
                    </div>
                </div>

                <!-- Satış Sözleşmesi -->
                <div class="flex items-start gap-3 p-3 rounded-xl bg-black/10 border border-white/5 hover:border-white/10 transition">
                    <input type="checkbox" name="sales_confirm" id="sales_confirm" required class="mt-1 w-4 h-4 rounded border-gray-300 text-purple-600 focus:ring-purple-500 transition cursor-pointer">
                    <div>
                        <label for="sales_confirm" class="text-xs font-bold cursor-pointer hover:text-white transition">Satış Sözleşmesini onaylıyorum.</label>
                        <a href="satis-sozlesmesi.php" target="_blank" class="block text-[10px] text-blue-400 hover:text-blue-300 hover:underline mt-0.5 flex items-center gap-1">
                            <i data-lucide="external-link" class="w-3 h-3"></i> Sözleşmeyi Oku
                        </a>
                    </div>
                </div>

            </div>

            <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl shadow-lg transition hover:scale-105 mt-2">KAYIT OL</button>
        </form>

        <div class="mt-6 text-center">
            <a href="giris.php" class="text-xs opacity-50 hover:opacity-100 transition">Zaten hesabın var mı? Giriş Yap</a>
        </div>
    </div>

    <script>lucide.createIcons();</script>
    
</body>
</html>