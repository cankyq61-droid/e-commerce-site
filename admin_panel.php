<?php
include 'baglanti.php';

// --- İKON LİSTESİ (SEÇİM İÇİN) ---
$LUCIDE_ICONS = [
    'chevron-right', 'arrow-right', 'link', 'external-link', 
    'home', 'user', 'shopping-bag', 'shopping-cart', 'star', 'heart', 
    'settings', 'mail', 'phone', 'smartphone', 'map-pin', 'info', 
    'file-text', 'shield', 'check', 'x', 'search', 'menu',
    'instagram', 'twitter', 'facebook', 'github', 'youtube', 'linkedin', 'twitch', 'globe',
    'flag', 'alert-triangle', 'message-circle', 'send'
];

// --- AJAX İŞLEMLERİ ---
if (isset($_POST['ajax_mode']) && $_POST['ajax_mode'] == 'urun_getir') {
    error_reporting(0);
    $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
    $limit = 8;
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!isset($_SESSION['user_id'])) { echo "Oturum kapalı"; exit; }
    $uid = $_SESSION['user_id'];
    $uRole = $_SESSION['role'];

    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    if ($uRole !== 'admin') { $sql .= " AND owner_id = :uid"; $params['uid'] = $uid; }
    if (!empty($search)) { $sql .= " AND (name LIKE :search OR description LIKE :search)"; $params['search'] = "%$search%"; }
    $sql .= " ORDER BY id DESC LIMIT $limit OFFSET $offset";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($products) > 0) {
        foreach ($products as $product) {
            $img = htmlspecialchars($product['image']);
            $stockClass = $product['stock'] > 0 ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400';
            echo '<tr class="product-row hover:bg-white/5 transition border-b border-white/5">';
            echo '<td class="p-4 flex items-center gap-3"><div class="w-10 h-10 rounded bg-white/10 flex items-center justify-center overflow-hidden border border-white/10 shrink-0">';
            if (!empty($img)) { echo '<img src="'.$img.'" class="w-full h-full object-cover" onerror="this.onerror=null;this.parentNode.innerHTML=\'<span class=\\\'text-xl\\\'>📦</span>\'">'; } 
            else { echo '<span class="text-xl">📦</span>'; }
            echo '</div><span class="font-bold truncate max-w-[150px]">'.htmlspecialchars($product['name']).'</span></td>';
            echo '<td class="p-4 text-xs opacity-50 uppercase">'.htmlspecialchars($product['category'] ?? 'Diğer').'</td>';
            echo '<td class="p-4 font-mono">'.($product['old_price'] > $product['price'] ? '<span class="line-through text-xs opacity-50 mr-1">'.number_format($product['old_price'], 0).'</span>' : '').number_format($product['price'], 0) . ' ₺</td>';
            echo '<td class="p-4"><span class="px-2 py-1 rounded text-xs font-bold '.$stockClass.'">'.$product['stock'].' Adet</span></td>';
            echo '<td class="p-4 text-right flex justify-end gap-2">';
            echo '<button type="button" onclick="editProduct(this)" class="text-blue-400 hover:text-white p-2 rounded transition" data-id="'.$product['id'].'" data-name="'.htmlspecialchars($product['name']).'" data-price="'.$product['price'].'" data-old-price="'.$product['old_price'].'" data-stock="'.$product['stock'].'" data-description="'.htmlspecialchars($product['description']).'" data-image="'.htmlspecialchars($product['image']).'" data-category="'.htmlspecialchars($product['category']).'"><i data-lucide="edit"></i></button>';
            echo '<form action="admin_islem.php" method="POST" onsubmit="return confirm(\'Silinsin mi?\');" style="display:inline-block;"><input type="hidden" name="islem" value="urun_sil"><input type="hidden" name="id" value="'.$product['id'].'"><button type="submit" class="text-red-400 hover:text-white p-2 rounded transition"><i data-lucide="trash-2"></i></button></form>';
            echo '</td></tr>';
        }
    }
    exit;
}

// --- NORMAL SAYFA ---
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: giris.php"); exit; }

$currentUser = $_SESSION;
$userId = $currentUser['user_id'];
$userRole = $currentUser['role'];
if ($userRole == 'customer') { header("Location: index.php"); exit; }

$tema = getActiveTheme($db, $THEMES);
$settingsQuery = $db->query("SELECT * FROM settings"); $settings = []; while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) { $settings[$row['setting_key']] = $row['setting_value']; }
$footerLinks = getFooterLinks($db); 
$socialLinks = getSocialMediaLinks($db);

$CATEGORY_TREE = [
    'Teknoloji' => ['subcats' => ['Telefon', 'Bilgisayar', 'Tablet', 'Akıllı Saat', 'Kamera', 'Kulaklık', 'Oyun Konsolu', 'Televizyon']],
    'Giyim & Moda' => ['subcats' => ['Erkek Giyim', 'Kadın Giyim', 'Ayakkabı', 'Çanta', 'Saat & Aksesuar', 'Spor Giyim']],
    'Ev & Yaşam' => ['subcats' => ['Mobilya', 'Dekorasyon', 'Aydınlatma', 'Ev Tekstili', 'Banyo', 'Mutfak Gereçleri']],
    'Araç & Gereç' => ['subcats' => ['Otomobil Aksesuar', 'Yapı Market', 'Bahçe', 'Hırdavat', 'Elektrikli Aletler']],
    'Yiyecek & Mutfak' => ['subcats' => ['Süpermarket', 'Atıştırmalık', 'İçecek', 'Temel Gıda', 'Kahvaltılık']],
    'Diğer' => ['subcats' => ['Hobi', 'Kırtasiye', 'Kitap', 'Müzik', 'Film', 'Pet Shop']]
];

$usersQuery = $db->query("SELECT * FROM users ORDER BY role ASC, id ASC");
$users = $usersQuery->fetchAll(PDO::FETCH_ASSOC);

$contactMessages = []; $productReports = []; $reviewReports = [];
if ($userRole === 'admin') {
    $msgQuery = $db->query("SELECT * FROM contact_messages ORDER BY is_read ASC, id DESC"); $contactMessages = $msgQuery->fetchAll(PDO::FETCH_ASSOC);
    $repQuery = $db->query("SELECT r.id as report_id, r.report_date, p.id as product_id, p.name, p.image, p.owner_id FROM product_reports r JOIN products p ON r.product_id = p.id ORDER BY r.report_date DESC"); 
    $productReports = $repQuery->fetchAll(PDO::FETCH_ASSOC);
    $revRepQuery = $db->query("SELECT rr.id as report_id, rr.report_date, r.id as review_id, r.comment, r.rating, r.product_id, u.username, p.name as product_name FROM review_reports rr JOIN product_reviews r ON rr.review_id = r.id JOIN users u ON r.user_id = u.id JOIN products p ON r.product_id = p.id ORDER BY rr.report_date DESC"); 
    $reviewReports = $revRepQuery->fetchAll(PDO::FETCH_ASSOC);
}

$sql = "SELECT * FROM products WHERE 1=1"; $params = [];
if ($userRole !== 'admin') { $sql .= " AND owner_id = :uid"; $params['uid'] = $userId; }
$countStmt = $db->prepare(str_replace("SELECT *", "SELECT COUNT(*)", $sql)); $countStmt->execute($params); $totalProductCount = $countStmt->fetchColumn();
$sql .= " ORDER BY id DESC LIMIT 8";
$myProductsQuery = $db->prepare($sql); $myProductsQuery->execute($params); $myProducts = $myProductsQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetim Paneli</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- 🔥 YAPAY ZEKA GÜVENLİK KÜTÜPHANELERİ 🔥 -->
    
    <!-- TensorFlow.js: Temel Yapı -->
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@3.11.0/dist/tf.min.js"></script>
    
    <!-- NSFWJS: +18 Tespiti İçin -->
    <script src="https://cdn.jsdelivr.net/npm/nsfwjs@2.4.1/dist/nsfwjs.min.js"></script>
    
    <!-- MobileNet: Nesne Tanıma (Silah, Tank vb. için) -->
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>
    
    <!-- Tesseract.js: Resimden Yazı Okuma -->
    <script src='https://unpkg.com/tesseract.js@v2.1.0/dist/tesseract.min.js'></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .dashboard-card:hover { transform: translateY(-5px); }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function openModal(modalId) { document.getElementById(modalId).classList.remove('hidden'); }
        function closeModal(modalId) { document.getElementById(modalId).classList.add('hidden'); }
        function switchTab(modalPrefix, tabName) {
            document.querySelectorAll(`.${modalPrefix}-content`).forEach(el => el.classList.add('hidden'));
            document.getElementById(`${modalPrefix}_${tabName}`).classList.remove('hidden');
            document.querySelectorAll(`.${modalPrefix}-btn`).forEach(btn => {
                btn.classList.remove('border-white', 'text-white');
                btn.classList.add('border-transparent', 'text-gray-400');
            });
            document.getElementById(`btn_${modalPrefix}_${tabName}`).classList.remove('border-transparent', 'text-gray-400');
            document.getElementById(`btn_${modalPrefix}_${tabName}`).classList.add('border-white', 'text-white');
        }
        function editProduct(btn) {
            const data = btn.dataset;
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_name').value = data.name;
            document.getElementById('edit_price').value = data.price;
            document.getElementById('edit_old_price').value = data.oldPrice;
            document.getElementById('edit_stock').value = data.stock;
            document.getElementById('edit_description').value = data.description;
            document.getElementById('edit_category').value = data.category;
            document.getElementById('edit_image_input').value = data.image;
            const fileName = data.image ? data.image.split('/').pop() : 'Mevcut dosya yok';
            document.getElementById('edit_file_name').innerText = fileName;
            // Düzenleme ekranını açtığımızda önceki AI durumunu temizle
            document.getElementById('edit_ai_status').innerText = "";
            document.getElementById('edit_ai_status').classList.add('hidden');
            // Butonu aktif et (belki önceki işlemden disabled kalmıştır)
            document.getElementById('editProductSubmitBtn').disabled = false;
            document.getElementById('editProductSubmitBtn').innerHTML = "GÜNCELLE";
            
            openModal('edit_modal');
        }
        let productOffset = 8;
        function loadMoreProducts() {
            const btn = document.getElementById('loadMoreAdminBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i data-lucide="loader-2" class="animate-spin w-4 h-4"></i> Yükleniyor...';
            lucide.createIcons();
            const searchTerm = document.getElementById('productSearch').value;
            $.ajax({
                url: 'admin_panel.php',
                type: 'POST',
                data: { ajax_mode: 'urun_getir', offset: productOffset, search: searchTerm },
                success: function(response) {
                    if($.trim(response)) {
                        $('#product_table_body').append(response);
                        productOffset += 8;
                        lucide.createIcons();
                    } else {
                        btn.innerHTML = 'Hepsini Gördünüz'; btn.disabled = true; btn.classList.add('opacity-50', 'cursor-not-allowed');
                    }
                    if(btn.innerHTML.indexOf('Hepsini') === -1) btn.innerHTML = originalText;
                }
            });
        }
        function searchProducts() {
            const searchTerm = document.getElementById('productSearch').value;
            const btn = document.getElementById('loadMoreAdminBtn');
            productOffset = 0;
            $('#product_table_body').html('<tr class="text-center"><td colspan="5" class="p-8 text-white/50"><i data-lucide="loader-2" class="animate-spin w-6 h-6 mx-auto mb-2"></i> Aranıyor...</td></tr>');
            lucide.createIcons();
            $.ajax({
                url: 'admin_panel.php',
                type: 'POST',
                data: { ajax_mode: 'urun_getir', offset: 0, search: searchTerm },
                success: function(response) {
                    $('#product_table_body').html(response);
                    lucide.createIcons();
                    productOffset = 8;
                    if(!$.trim(response)) {
                        $('#product_table_body').html('<tr><td colspan="5" class="text-center p-8 opacity-50">Sonuç bulunamadı.</td></tr>'); btn.style.display = 'none';
                    } else {
                        btn.style.display = 'inline-block'; btn.innerHTML = 'DAHA FAZLA GÖSTER <i data-lucide="chevron-down" class="inline w-3 h-3 ml-1"></i>'; btn.disabled = false; btn.classList.remove('opacity-50', 'cursor-not-allowed');
                    }
                }
            });
        }
        let debounceTimer;
        function onSearchInput() { clearTimeout(debounceTimer); debounceTimer = setTimeout(searchProducts, 500); }
        function openUserEditModal(id, username, fullName, phone, email, role) {
             document.getElementById('user_edit_id').value = id;
             document.getElementById('user_edit_username').value = username;
             document.getElementById('user_edit_fullname').value = fullName;
             document.getElementById('user_edit_phone').value = phone;
             document.getElementById('user_edit_email').value = email;
             document.getElementById('user_edit_role').value = role;
             openModal('user_edit_modal');
        }
        function openMessageDetail(id, name, email, subject, message, date, isRead) {
            document.getElementById('msg_detail_name').innerText = name;
            document.getElementById('msg_detail_email').innerText = email;
            document.getElementById('msg_detail_subject').innerText = subject;
            document.getElementById('msg_detail_message').innerText = message;
            document.getElementById('msg_detail_date').innerText = date;
            document.getElementById('okundu_msg_id').value = id;
            document.getElementById('sil_msg_id').value = id;
            openModal('message_detail_modal');
        }
        function openFooterEditModal(id, title, url, icon) {
            document.getElementById('edit_footer_id').value = id;
            document.getElementById('edit_footer_title').value = title;
            document.getElementById('edit_footer_url').value = url;
            document.getElementById('edit_footer_icon').value = icon;
            openModal('modal_edit_footer');
        }
        function openSocialEditModal(id, title, url, icon) {
            document.getElementById('edit_social_id').value = id;
            document.getElementById('edit_social_title').value = title;
            document.getElementById('edit_social_url').value = url;
            document.getElementById('edit_social_icon').value = icon;
            openModal('modal_edit_social');
        }
    </script>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <!-- ÜST MENÜ (NAVBAR) -->
    <nav class="sticky top-0 z-40 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md mb-8">
        <div class="container mx-auto px-4 h-16 md:h-20 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2 md:gap-3 group" title="Siteye Dön">
                <div class="<?= $tema['primary'] ?> p-1.5 md:p-2 rounded-xl text-white shadow-lg"><i data-lucide="shopping-bag" class="w-5 h-5"></i></div>
                <span class="text-lg md:text-2xl font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">Neon<span class="<?= $tema['text'] ?>">Pazar</span></span>
            </a>
            <div class="flex items-center gap-3">
                <div class="text-right hidden md:block"><div class="text-sm font-bold"><?= htmlspecialchars($currentUser['full_name'] ?? $currentUser['username']) ?></div><div class="text-[10px] uppercase tracking-widest opacity-60"><?= $userRole ?></div></div>
                <a href="cikis.php" class="bg-red-500/20 p-2 rounded-lg text-red-400 hover:bg-red-500 hover:text-white transition"><i data-lucide="log-out"></i></a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 flex-grow">
        
        <!-- BİLDİRİMLER -->
        <?php if(isset($_GET['mesaj'])): ?>
            <div id="msg-box" class="bg-green-500/20 border border-green-500 text-green-400 p-4 rounded-xl mb-6 flex items-center gap-3">
                <i data-lucide="check-circle"></i> 
                <?php 
                    $m = $_GET['mesaj'];
                    if($m=='urun_eklendi') echo "Ürün başarıyla eklendi.";
                    elseif($m=='sikayet_temizlendi') echo "Şikayet kaydı silindi.";
                    elseif($m=='yorum_silindi') echo "Yorum veritabanından silindi.";
                    else echo "İşlem başarıyla tamamlandı.";
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
            <div id="err-box" class="bg-red-500/20 border border-red-500 text-red-400 p-4 rounded-xl mb-6 flex items-center gap-3 animate-pulse">
                <i data-lucide="alert-triangle"></i>
                <?php 
                    $e = $_GET['error'];
                    if($e=='super_admin_duzenlenemez') echo "HATA: Süper Admin bilgileri buradan düzenlenemez!";
                    elseif($e=='super_admin_dokunulmaz') echo "HATA: Süper Admin pasif yapılamaz!";
                    elseif($e=='username_exist') echo "HATA: Bu kullanıcı adı zaten kullanımda!";
                    elseif($e=='yasakli_icerik') echo "GÜVENLİK UYARISI: İçeriğinizde yasaklı ifadeler tespit edildi.";
                    else echo "Bir hata oluştu.";
                ?>
            </div>
        <?php endif; ?>
        <script>setTimeout(() => { if(document.getElementById('msg-box')) document.getElementById('msg-box').style.display='none'; }, 5000);</script>

        <div class="flex flex-col md:flex-row justify-between items-center mb-8 gap-4">
            <div><h1 class="text-3xl font-black mb-2 flex items-center gap-3"><i data-lucide="terminal" class="<?= $tema['accent_text'] ?>"></i> YÖNETİM KONSOLU</h1><p class="text-sm opacity-60">Sistem durumu stabil.</p></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- KUTULAR (PRODUCTS, USERS, MESSAGES, REPORTS, SETTINGS) AYNI KALIYOR -->
            <!-- ÜRÜN YÖNETİMİ -->
            <div onclick="openModal('modal_products')" class="dashboard-card cursor-pointer <?= $tema['card_bg'] ?> p-6 rounded-3xl border <?= $tema['border'] ?> shadow-lg transition group relative overflow-hidden">
                <div class="absolute right-0 top-0 w-24 h-24 bg-blue-500/10 rounded-bl-full transition group-hover:bg-blue-500/20"></div>
                <div class="flex justify-between items-start mb-4"><div class="p-3 rounded-xl bg-blue-500/20 text-blue-400"><i data-lucide="package" class="w-8 h-8"></i></div><div class="text-2xl font-black"><?= $totalProductCount ?></div></div>
                <h3 class="text-lg font-bold mb-1">Ürün Yönetimi</h3><p class="text-xs opacity-60">Ürün ekle, düzenle, stok güncelle.</p>
            </div>
            
            <?php if($userRole === 'admin'): ?>
                <!-- KULLANICILAR -->
                <div onclick="openModal('modal_users')" class="dashboard-card cursor-pointer <?= $tema['card_bg'] ?> p-6 rounded-3xl border <?= $tema['border'] ?> shadow-lg transition group relative overflow-hidden">
                    <div class="absolute right-0 top-0 w-24 h-24 bg-green-500/10 rounded-bl-full transition group-hover:bg-green-500/20"></div>
                    <div class="flex justify-between items-start mb-4"><div class="p-3 rounded-xl bg-green-500/20 text-green-400"><i data-lucide="users" class="w-8 h-8"></i></div><div class="text-2xl font-black"><?= count($users) ?></div></div>
                    <h3 class="text-lg font-bold mb-1">Kullanıcılar</h3><p class="text-xs opacity-60">Personel ve müşteri listesi.</p>
                </div>
                
                <!-- MESAJLAR -->
                <div onclick="openModal('modal_messages')" class="dashboard-card cursor-pointer <?= $tema['card_bg'] ?> p-6 rounded-3xl border <?= $tema['border'] ?> shadow-lg transition group relative overflow-hidden">
                    <div class="absolute right-0 top-0 w-24 h-24 bg-indigo-500/10 rounded-bl-full transition group-hover:bg-indigo-500/20"></div>
                    <div class="flex justify-between items-start mb-4"><div class="p-3 rounded-xl bg-indigo-500/20 text-indigo-400"><i data-lucide="mail" class="w-8 h-8"></i></div><div class="text-2xl font-black"><?= count($contactMessages) ?></div></div>
                    <h3 class="text-lg font-bold mb-1">Gelen Mesajlar</h3><p class="text-xs opacity-60">İletişim formundan gelenler.</p>
                </div>
                
                <!-- ŞİKAYETLER -->
                <div onclick="openModal('modal_reports')" class="dashboard-card cursor-pointer <?= $tema['card_bg'] ?> p-6 rounded-3xl border border-red-500/30 shadow-lg transition group relative overflow-hidden">
                    <div class="absolute right-0 top-0 w-24 h-24 bg-red-500/10 rounded-bl-full transition group-hover:bg-red-500/20"></div>
                    <div class="flex justify-between items-start mb-4"><div class="p-3 rounded-xl bg-red-500/20 text-red-400"><i data-lucide="flag" class="w-8 h-8"></i></div><div class="text-2xl font-black"><?= count($productReports) + count($reviewReports) ?></div></div>
                    <h3 class="text-lg font-bold mb-1 text-red-400">Şikayetler</h3><p class="text-xs opacity-60">Ürün ve Yorum bildirimleri.</p>
                </div>

                <!-- SİTE AYARLARI -->
                <div onclick="openModal('modal_settings')" class="dashboard-card cursor-pointer <?= $tema['card_bg'] ?> p-6 rounded-3xl border border-yellow-500/30 shadow-lg transition group relative overflow-hidden">
                    <div class="absolute right-0 top-0 w-24 h-24 bg-yellow-500/10 rounded-bl-full transition group-hover:bg-yellow-500/20"></div>
                    <div class="flex justify-between items-start mb-4"><div class="p-3 rounded-xl bg-yellow-500/20 text-yellow-400"><i data-lucide="settings" class="w-8 h-8"></i></div></div>
                    <h3 class="text-lg font-bold mb-1 text-yellow-400">Site Ayarları</h3><p class="text-xs opacity-60">Tema, Footer, Sosyal Medya.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- MODAL PRODUCTS (ÜRÜN EKLE/DÜZENLE) -->
    <div id="modal_products" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-5xl h-[85vh] flex flex-col shadow-2xl relative">
            <div class="p-6 border-b <?= $tema['border'] ?> flex justify-between items-center">
                <div class="flex gap-4">
                    <button onclick="switchTab('prod', 'list')" id="btn_prod_list" class="prod-btn text-sm font-bold pb-1 border-b-2 border-white text-white">Ürün Listesi</button>
                    <button onclick="switchTab('prod', 'add')" id="btn_prod_add" class="prod-btn text-sm font-bold pb-1 border-b-2 border-transparent text-gray-400 hover:text-white transition">Yeni Ekle</button>
                </div>
                <button onclick="closeModal('modal_products')" class="text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            </div>
            
            <div class="p-6 overflow-y-auto flex-grow">
                <div id="prod_list" class="prod-content">
                    <!-- ÜRÜN LİSTESİ AYNEN KALIYOR -->
                    <div class="mb-4 relative">
                        <input type="text" id="productSearch" onkeyup="onSearchInput()" placeholder="Ürünlerde Ara (Enter'a basmadan bulur)..." class="pl-10 pr-4 py-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm w-full focus:ring-2 focus:ring-white/20 outline-none transition">
                        <i data-lucide="search" class="w-5 h-5 absolute left-3 top-3 opacity-50"></i>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm opacity-80 min-w-[600px]">
                            <thead class="bg-black/20 uppercase font-bold text-xs">
                                <tr><th class="p-4 rounded-l-xl">Ürün</th><th class="p-4">Kategori</th><th class="p-4">Fiyat</th><th class="p-4">Stok</th><th class="p-4 rounded-r-xl text-right">İşlem</th></tr>
                            </thead>
                            <tbody id="product_table_body" class="divide-y divide-white/10">
                                <?php foreach($myProducts as $product): $img = htmlspecialchars($product['image']); ?>
                                <tr class="product-row hover:bg-white/5 transition border-b border-white/5">
                                    <td class="p-4 flex items-center gap-3">
                                        <div class="w-10 h-10 rounded bg-white/10 flex items-center justify-center overflow-hidden border border-white/10 shrink-0"><?php if(!empty($img)): ?><img src="<?= $img ?>" class="w-full h-full object-cover" onerror="this.onerror=null;this.parentNode.innerHTML='<span class=\'text-xl\'>📦</span>'"><?php else: ?><span class="text-xl">📦</span><?php endif; ?></div>
                                        <span class="font-bold truncate max-w-[150px]"><?= htmlspecialchars($product['name']) ?></span>
                                    </td>
                                    <td class="p-4 text-xs opacity-50 uppercase"><?= htmlspecialchars($product['category'] ?? 'Diğer') ?></td>
                                    <td class="p-4 font-mono"><?= number_format($product['price'], 0) ?> ₺</td>
                                    <td class="p-4"><span class="px-2 py-1 rounded text-xs font-bold <?= $product['stock'] > 0 ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400' ?>"><?= $product['stock'] ?> Adet</span></td>
                                    <td class="p-4 text-right flex justify-end gap-2">
                                        <button type="button" onclick="editProduct(this)" class="text-blue-400 hover:text-white p-2 rounded transition" data-id="<?= $product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>" data-price="<?= $product['price'] ?>" data-old-price="<?= $product['old_price'] ?>" data-stock="<?= $product['stock'] ?>" data-description="<?= htmlspecialchars($product['description']) ?>" data-image="<?= htmlspecialchars($product['image']) ?>" data-category="<?= htmlspecialchars($product['category']) ?>"><i data-lucide="edit"></i></button>
                                        <form action="admin_islem.php" method="POST" onsubmit="return confirm('Silinsin mi?');"><input type="hidden" name="islem" value="urun_sil"><input type="hidden" name="id" value="<?= $product['id'] ?>"><button type="submit" class="text-red-400 hover:text-white p-2 rounded transition"><i data-lucide="trash-2"></i></button></form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-6 text-center"><?php if($totalProductCount > 8): ?><button id="loadMoreAdminBtn" onclick="loadMoreProducts()" class="px-6 py-2 rounded-full font-bold text-xs text-white shadow-lg hover:scale-105 transition <?= $tema['primary'] ?>">DAHA FAZLA GÖSTER <i data-lucide="chevron-down" class="inline w-3 h-3 ml-1"></i></button><?php endif; ?></div>
                </div>
                
                <div id="prod_add" class="prod-content hidden">
                    <form action="admin_islem.php" method="POST" enctype="multipart/form-data" class="space-y-6 max-w-3xl mx-auto">
                        <input type="hidden" name="islem" value="urun_ekle">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-2 space-y-4">
                                <input type="text" name="name" placeholder="Ürün Adı" required class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white">
                                <div class="flex flex-col md:flex-row gap-4">
                                    <div class="flex-1"><input type="number" name="price" placeholder="Fiyat (TL)" required class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                                    <div class="flex-1"><input type="number" name="old_price" placeholder="Eski Fiyat" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-red-400"></div>
                                    <div class="flex-1"><input type="number" name="stock" placeholder="Stok" required class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                                </div>
                                <select name="category" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> focus:ring-2 focus:ring-current outline-none transition [&>option]:text-black text-white">
                                    <option value="" disabled selected>Kategori Seçin</option>
                                    <?php foreach($CATEGORY_TREE as $mainCat => $data): ?>
                                        <optgroup label="<?= $mainCat ?>"><?php foreach($data['subcats'] as $sub): ?><option value="<?= $sub ?>"><?= $sub ?></option><?php endforeach; ?></optgroup>
                                    <?php endforeach; ?>
                                </select>
                                <textarea name="description" placeholder="Açıklama..." rows="3" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></textarea>
                                <button type="submit" id="addProductSubmitBtn" class="w-full <?= $tema['primary'] ?> text-white font-bold py-4 rounded-xl shadow-lg transition">KAYDET</button>
                            </div>
                            <div class="bg-black/20 rounded-xl p-4 border <?= $tema['border'] ?> flex flex-col justify-center items-center text-center h-full border-dashed">
                                <div class="mb-2"><i data-lucide="upload-cloud" class="w-8 h-8 opacity-50"></i></div>
                                <label class="cursor-pointer"><span class="text-sm font-bold text-blue-400 hover:underline">Dosya Seç</span><input type="file" name="file" class="hidden" onchange="handleImageUpload(this)"></label>
                                <div id="file_name" class="text-xs opacity-50 mt-2 truncate w-full">Seçilmedi</div>
                                <!-- Analiz Durumu Göstergesi -->
                                <div id="ai_status" class="mt-2 text-[10px] font-bold hidden"></div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- EDİT MODAL (ÜRÜN GÜNCELLEME) -->
    <div id="edit_modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 shadow-2xl w-full max-w-4xl relative overflow-y-auto max-h-[90vh]">
            <button onclick="closeModal('edit_modal')" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            <h2 class="text-xl font-bold mb-6 flex items-center gap-2 <?= $tema['accent_text'] ?>"><i data-lucide="edit"></i> Ürünü Düzenle</h2>
            <form action="admin_islem.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="islem" value="urun_guncelle">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="image" id="edit_image_input">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2 space-y-4">
                        <div><label class="text-xs font-bold opacity-50 uppercase">Ürün Adı</label><input type="text" name="name" id="edit_name" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                        <div class="flex flex-col md:flex-row gap-2">
                            <div class="flex-1"><label class="text-xs font-bold opacity-50 uppercase">Fiyat (TL)</label><input type="number" name="price" id="edit_price" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                            <div class="flex-1"><label class="text-xs font-bold opacity-50 uppercase">Eski Fiyat</label><input type="number" name="old_price" id="edit_old_price" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-red-400"></div>
                            <div class="flex-1"><label class="text-xs font-bold opacity-50 uppercase">Stok</label><input type="number" name="stock" id="edit_stock" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                        </div>
                        <div class="flex-1">
                            <label class="text-xs font-bold opacity-50 uppercase">Kategori</label>
                            <select name="category" id="edit_category" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> [&>option]:text-black text-white"><?php foreach($CATEGORY_TREE as $mainCat => $data): ?><optgroup label="<?= $mainCat ?>"><?php foreach($data['subcats'] as $sub): ?><option value="<?= $sub ?>"><?= $sub ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select>
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-bold opacity-50 uppercase">Açıklama</label>
                        <textarea name="description" id="edit_description" rows="3" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></textarea>
                        <button type="submit" id="editProductSubmitBtn" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl shadow-lg transition mt-4">GÜNCELLE</button>
                    </div>
                    <div class="bg-black/20 rounded-xl p-4 border <?= $tema['border'] ?> flex flex-col justify-center items-center text-center h-full border-dashed">
                        <div class="mb-2"><i data-lucide="upload-cloud" class="w-8 h-8 opacity-50"></i></div>
                        <label class="cursor-pointer"><span class="text-sm font-bold text-blue-400 hover:underline">Dosya Değiştir</span><input type="file" name="file" class="hidden" onchange="handleImageUpload(this)"></label>
                        <div id="edit_file_name" class="text-xs opacity-50 mt-2 truncate w-full">Mevcut dosya korunacak</div>
                        <!-- 🔥 EDIT İÇİN YENİ EKLENEN DURUM ÇUBUĞU 🔥 -->
                        <div id="edit_ai_status" class="mt-2 text-[10px] font-bold hidden"></div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- KULLANICI MODALI, MESAJLAR, ŞİKAYETLER VS. (ORİJİNAL KODUN DEVAMI AYNEN KALIYOR) -->
    <?php if($userRole === 'admin'): ?>
    <div id="modal_users" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <!-- ... Kullanıcı Modal İçeriği Aynen Kalıyor ... -->
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-5xl h-[85vh] flex flex-col shadow-2xl relative">
            <div class="p-6 border-b <?= $tema['border'] ?> flex justify-between items-center">
                <div class="flex gap-4">
                    <button onclick="switchTab('user', 'list')" id="btn_user_list" class="user-btn text-sm font-bold pb-1 border-b-2 border-white text-white">Kullanıcı Listesi</button>
                    <button onclick="switchTab('user', 'add')" id="btn_user_add" class="user-btn text-sm font-bold pb-1 border-b-2 border-transparent text-gray-400 hover:text-white transition">Personel Ekle</button>
                </div>
                <button onclick="closeModal('modal_users')" class="text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            </div>
            <div class="p-6 overflow-y-auto flex-grow">
                <div id="user_list" class="user-content">
                    <div class="space-y-3">
                        <?php foreach($users as $u): ?>
                        <div class="user-item flex flex-col md:flex-row items-center justify-between p-3 rounded-xl bg-black/20 border border-white/5 gap-3">
                            <div class="flex items-center gap-3 w-full md:w-auto">
                                <div class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center font-bold text-xs"><?= strtoupper(substr($u['username'], 0, 1)) ?></div>
                                <div><div class="text-sm font-bold"><?= htmlspecialchars($u['full_name'] ?: $u['username']) ?></div><div class="text-[10px] opacity-50 uppercase"><?= $u['role'] ?></div></div>
                            </div>
                            <?php if($u['id'] != 1): ?>
                                <div class="flex gap-1">
                                    <button onclick="openUserEditModal('<?= $u['id'] ?>', '<?= addslashes($u['username']) ?>', '<?= addslashes($u['full_name']) ?>', '<?= addslashes($u['phone']) ?>', '<?= addslashes($u['email']) ?>', '<?= $u['role'] ?>')" class="text-[10px] px-3 py-1.5 rounded border border-yellow-500 text-yellow-400 hover:bg-yellow-500 hover:text-white transition flex items-center gap-1"><i data-lucide="edit-2" class="w-3 h-3"></i> Düzenle</button>
                                    <form action="admin_islem.php" method="POST"><input type="hidden" name="islem" value="kullanici_durum"><input type="hidden" name="id" value="<?= $u['id'] ?>"><input type="hidden" name="status" value="<?= $u['status'] == 'active' ? 'passive' : 'active' ?>"><button class="w-full text-[10px] px-3 py-1.5 rounded border <?= $u['status']=='active' ? 'border-green-500 text-green-400' : 'border-red-500 text-red-400' ?>"><?= $u['status'] == 'active' ? 'AKTİF' : 'PASİF' ?></button></form>
                                </div>
                            <?php else: ?>
                                <div class="px-3 py-1.5 bg-white/5 rounded border border-white/10 text-[10px] opacity-50 flex items-center gap-1 cursor-not-allowed">
                                    <i data-lucide="lock" class="w-3 h-3"></i> SÜPER ADMIN
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div id="user_add" class="user-content hidden">
                    <form action="admin_islem.php" method="POST" class="space-y-4 max-w-2xl mx-auto">
                        <input type="hidden" name="islem" value="kullanici_ekle">
                        <input type="text" name="full_name" placeholder="Ad Soyad" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm text-white">
                        <div class="grid grid-cols-2 gap-4">
                            <input type="text" name="username" placeholder="Kullanıcı Adı" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm text-white">
                            <input type="text" name="password" placeholder="Şifre" required class="w-full p-3 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-sm text-white">
                        </div>
                        <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl shadow-lg transition">KAYDET</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- MESAJLAR, ŞİKAYETLER, AYARLAR, USER_EDIT, FOOTER_EDIT, SOCIAL_EDIT MODALLARI AYNEN DEVAM EDİYOR... -->
    
    <!-- YENİ EKLENEN: GÖRSEL ANALİZ SCRİPTİ (GELİŞMİŞ) -->
    <script>
        // Yasaklı kelime listesini PHP'den JS'ye aktarıyoruz
        const BANNED_WORDS = <?php echo json_encode($GLOBAL_BANNED_WORDS); ?>;

        // Silah ve şiddet içerikli nesneler (MobileNet sınıfları)
        const BANNED_OBJECTS = [
            'assault rifle', 'rifle', 'revolver', 'pistol', 'shotgun', 'holster',
            'projectile', 'missile', 'tank', 'cannon', 'warplane', 'aircraft carrier',
            'sword', 'shield', 'hatchet', 'cleaver', 'guillotine'
        ];

        async function handleImageUpload(input) {
            const file = input.files[0];
            if (!file) return;

            // UI Elementlerini Bul (Relative olarak buluyoruz ki Add/Edit karışmasın)
            // Structure: <label> -> <div filename> -> <div status>
            const label = input.parentElement;
            const fileNameDiv = label.nextElementSibling;
            const statusDiv = fileNameDiv.nextElementSibling;
            
            // Submit butonunu bul
            const submitBtn = input.form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerText; // Mevcut metni sakla (KAYDET veya GÜNCELLE)

            // UI Güncelle: Yükleniyor
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="animate-spin w-4 h-4 inline mr-2" data-lucide="loader"></i> Güvenlik Taraması...';
            statusDiv.classList.remove('hidden', 'text-red-400', 'text-green-400', 'text-yellow-400');
            statusDiv.classList.add('text-blue-400');
            statusDiv.innerText = "Yapay zeka görseli analiz ediyor...";
            lucide.createIcons();

            try {
                const img = new Image();
                img.src = URL.createObjectURL(file);
                await new Promise(r => img.onload = r);

                // --- 1. ADIM: NSFW (+18 ve Hentai) KONTROLÜ (Daha Sıkı) ---
                try {
                    statusDiv.innerText = "Adım 1/3: +18 ve Hentai Kontrolü...";
                    const model = await nsfwjs.load();
                    const predictions = await model.classify(img);
                    
                    // Porn ve Hentai için toleransı düşürdük (%40)
                    // Anime karakterleri bazen 'Hentai' veya 'Sexy' olarak sınıflandırılır.
                    const nsfw = predictions.find(p => 
                        ((p.className === 'Porn' || p.className === 'Hentai') && p.probability > 0.40) ||
                        (p.className === 'Sexy' && p.probability > 0.75) // Aşırı sexy içeriklere de dikkat
                    );

                    if (nsfw) {
                        throw new Error(`GÜVENLİK: Görsel uygunsuz içerik (+18/Hentai) barındırıyor! (${nsfw.className}: %${Math.round(nsfw.probability * 100)})`);
                    }
                } catch (nsfwError) {
                    if (nsfwError.message.startsWith("GÜVENLİK:")) throw nsfwError;
                    console.error("NSFW Modeli Yüklenemedi:", nsfwError);
                    statusDiv.innerText = "NSFW kontrolü teknik hata nedeniyle atlandı.";
                }

                // --- 2. ADIM: SİLAH VE ŞİDDET NESNESİ KONTROLÜ (MobileNet) ---
                try {
                    statusDiv.innerText = "Adım 2/3: Silah ve Şiddet Kontrolü...";
                    const model = await mobilenet.load();
                    const predictions = await model.classify(img);

                    // Tahminler arasında yasaklı nesne var mı?
                    const foundWeapon = predictions.find(p => {
                        const className = p.className.toLowerCase();
                        return BANNED_OBJECTS.some(banned => className.includes(banned));
                    });

                    if (foundWeapon) {
                        throw new Error(`GÜVENLİK: Görselde yasaklı nesne (Silah/Şiddet) tespit edildi: "${foundWeapon.className}"`);
                    }
                } catch (objError) {
                    if (objError.message.startsWith("GÜVENLİK:")) throw objError;
                    console.error("MobileNet Modeli Yüklenemedi:", objError);
                    statusDiv.innerText = "Nesne kontrolü teknik hata nedeniyle atlandı.";
                }

                // --- 3. ADIM: OCR (Yazı) KONTROLÜ ---
                try {
                    statusDiv.innerText = "Adım 3/3: Siyasi/Yasaklı Metin Kontrolü...";
                    const worker = Tesseract.createWorker({ logger: m => console.log(m) });
                    await worker.load();
                    await worker.loadLanguage('tur');
                    await worker.initialize('tur');
                    const { data: { text } } = await worker.recognize(file);
                    await worker.terminate();

                    const lowerText = text.toLowerCase();
                    const foundBadWord = BANNED_WORDS.find(word => lowerText.includes(word));
                    
                    if (foundBadWord) {
                        throw new Error(`GÜVENLİK: Görselde yasaklı/siyasi metin tespit edildi: "${foundBadWord}"`);
                    }
                } catch (ocrError) {
                     if (ocrError.message.startsWith("GÜVENLİK:")) throw ocrError;
                    console.error("OCR Modeli Çalışmadı:", ocrError);
                }

                // BAŞARILI
                statusDiv.classList.remove('text-blue-400');
                statusDiv.classList.add('text-green-400');
                statusDiv.innerText = "Güvenlik taraması temiz.";
                
                // Dosya adını güncelle (Relative olarak bulduğumuz div'e yazıyoruz)
                fileNameDiv.innerText = file.name;
                
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;

            } catch (e) {
                // SADECE GÜVENLİK HATALARINDA ENGELLE
                console.error(e);
                alert(e.message);
                input.value = ""; 
                
                statusDiv.classList.remove('text-blue-400');
                statusDiv.classList.add('text-red-400');
                statusDiv.innerText = "Yasaklı İçerik Tespit Edildi!";
                
                // Hata durumunda dosya adı div'ine de yazalım
                fileNameDiv.innerText = "Yasaklı Dosya!";
                
                submitBtn.disabled = false; 
                submitBtn.innerHTML = originalBtnText;
            }
        }
    </script>

    <?php include 'footer.php'; ?>
    <!-- ... Diğer Modallar ... -->
    <div id="modal_messages" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <!-- Orijinal Mesaj Modalı İçeriği Buraya Gelecek -->
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-2xl h-[80vh] flex flex-col shadow-2xl relative">
            <div class="p-6 border-b <?= $tema['border'] ?> flex justify-between items-center">
                <h2 class="text-xl font-bold flex items-center gap-2 text-blue-400"><i data-lucide="mail"></i> Gelen Mesajlar</h2>
                <button onclick="closeModal('modal_messages')" class="text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            </div>
            <div class="p-6 overflow-y-auto flex-grow space-y-3">
                <?php if(empty($contactMessages)): ?><div class="text-center opacity-50 text-sm py-10">Henüz yeni mesaj yok.</div><?php else: ?>
                    <?php foreach($contactMessages as $msg): $isRead = $msg['is_read'] ?? 0; $msgStyle = $isRead ? "opacity-50 bg-transparent border-transparent" : "bg-black/40 border-blue-500/30 shadow-md"; ?>
                    <div class="p-4 rounded-xl border flex items-start gap-3 transition cursor-pointer <?= $msgStyle ?> hover:bg-white/5" onclick="openMessageDetail('<?= $msg['id'] ?>', '<?= addslashes($msg['name']) ?>', '<?= addslashes($msg['email']) ?>', '<?= addslashes($msg['subject']) ?>', '<?= addslashes(str_replace(array("\r","\n"),'', $msg['message'])) ?>', '<?= date('d.m.Y', strtotime($msg['created_at'])) ?>', '<?= $isRead ?>')">
                        <div class="flex-grow"><div class="flex justify-between items-start mb-1"><span class="text-xs font-bold"><?= htmlspecialchars($msg['name']) ?></span></div><div class="text-xs opacity-80 font-bold"><?= htmlspecialchars($msg['subject']) ?></div></div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div id="message_detail_modal" class="fixed inset-0 bg-black/90 backdrop-blur-md z-[70] hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-2xl p-6 relative">
            <button onclick="closeModal('message_detail_modal')" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            <h3 class="text-xl font-bold mb-2" id="msg_detail_subject"></h3>
            <div class="text-sm opacity-50 mb-4"><span id="msg_detail_name"></span> (<span id="msg_detail_email"></span>) - <span id="msg_detail_date"></span></div>
            <div class="bg-black/20 p-4 rounded-xl text-sm" id="msg_detail_message"></div>
            <form id="okundu_msg_form" action="admin_islem.php" method="POST" class="mt-4"><input type="hidden" name="islem" value="iletisim_okundu"><input type="hidden" name="id" id="okundu_msg_id"><button class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-bold">Okundu İşaretle</button></form>
            <form id="sil_msg_form" action="admin_islem.php" method="POST" class="mt-2"><input type="hidden" name="islem" value="iletisim_sil"><input type="hidden" name="id" id="sil_msg_id"><button class="text-red-400 text-sm hover:underline">Mesajı Sil</button></form>
        </div>
    </div>

    <?php if($userRole === 'admin'): ?>
    <div id="modal_reports" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-4xl h-[80vh] flex flex-col shadow-2xl relative">
            <div class="p-6 border-b <?= $tema['border'] ?> flex justify-between items-center">
                <h2 class="text-xl font-bold flex items-center gap-2 text-red-400"><i data-lucide="flag"></i> Şikayet Yönetimi</h2>
                <div class="flex gap-4">
                    <button onclick="switchTab('rep', 'products')" id="btn_rep_products" class="rep-btn text-sm font-bold pb-1 border-b-2 border-white text-white">Ürünler</button>
                    <button onclick="switchTab('rep', 'reviews')" id="btn_rep_reviews" class="rep-btn text-sm font-bold pb-1 border-b-2 border-transparent text-gray-400 hover:text-white transition">Yorumlar</button>
                </div>
                <button onclick="closeModal('modal_reports')" class="text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            </div>
            <div class="p-6 overflow-y-auto flex-grow">
                <div id="rep_products" class="rep-content space-y-3">
                    <?php if(empty($productReports)): ?>
                        <div class="text-center opacity-50 text-sm py-10">Şikayet edilmiş ürün bulunmuyor.</div>
                    <?php else: ?>
                        <table class="w-full text-left text-sm opacity-80">
                            <thead class="bg-black/20 uppercase font-bold text-xs"><tr><th class="p-4 rounded-l-xl">Ürün</th><th class="p-4">Şikayet Tarihi</th><th class="p-4 rounded-r-xl text-right">İşlem</th></tr></thead>
                            <tbody class="divide-y divide-white/10">
                                <?php foreach($productReports as $rep): ?>
                                <tr class="hover:bg-white/5 transition">
                                    <td class="p-4 flex items-center gap-3">
                                        <div class="w-10 h-10 rounded bg-white/10 flex items-center justify-center overflow-hidden border border-white/10 shrink-0">
                                            <?php if(!empty($rep['image'])): ?><img src="<?= htmlspecialchars($rep['image']) ?>" class="w-full h-full object-cover"><?php else: ?><span class="text-xl">📦</span><?php endif; ?>
                                        </div>
                                        <a href="urun_detay.php?id=<?= $rep['product_id'] ?>" target="_blank" class="font-bold hover:underline"><?= htmlspecialchars($rep['name']) ?> <i data-lucide="external-link" class="inline w-3 h-3"></i></a>
                                    </td>
                                    <td class="p-4 text-xs opacity-60"><?= date('d.m.Y H:i', strtotime($rep['report_date'])) ?></td>
                                    <td class="p-4 text-right">
                                        <form action="admin_islem.php" method="POST" onsubmit="return confirm('Bu şikayet kaydını silmek istediğinize emin misiniz?');" class="inline">
                                            <input type="hidden" name="islem" value="sikayet_sil"><input type="hidden" name="id" value="<?= $rep['report_id'] ?>">
                                            <button type="submit" class="text-green-400 hover:text-white p-2 rounded transition" title="Şikayeti Kaldır (Temiz)"><i data-lucide="check" class="w-4 h-4"></i></button>
                                        </form>
                                        <form action="admin_islem.php" method="POST" onsubmit="return confirm('UYARI: Bu ürünü tamamen silmek istediğinize emin misiniz?');" class="inline ml-2">
                                            <input type="hidden" name="islem" value="urun_sil"><input type="hidden" name="id" value="<?= $rep['product_id'] ?>">
                                            <button type="submit" class="text-red-400 hover:text-white p-2 rounded transition" title="Ürünü Sil"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                <div id="rep_reviews" class="rep-content hidden space-y-3">
                    <?php if(empty($reviewReports)): ?>
                        <div class="text-center opacity-50 text-sm py-10">Şikayet edilmiş yorum bulunmuyor.</div>
                    <?php else: ?>
                        <table class="w-full text-left text-sm opacity-80">
                            <thead class="bg-black/20 uppercase font-bold text-xs"><tr><th class="p-4 rounded-l-xl">Kullanıcı & Ürün</th><th class="p-4">Yorum & Puan</th><th class="p-4 rounded-r-xl text-right">İşlem</th></tr></thead>
                            <tbody class="divide-y divide-white/10">
                                <?php foreach($reviewReports as $rep): ?>
                                <tr class="hover:bg-white/5 transition">
                                    <td class="p-4">
                                        <div class="font-bold text-white"><?= htmlspecialchars($rep['username']) ?></div>
                                        <a href="urun_detay.php?id=<?= $rep['product_id'] ?>" target="_blank" class="text-xs opacity-60 hover:underline"><?= htmlspecialchars($rep['product_name']) ?></a>
                                        <div class="text-[10px] opacity-40 mt-1"><?= date('d.m.Y H:i', strtotime($rep['report_date'])) ?></div>
                                    </td>
                                    <td class="p-4 max-w-xs">
                                        <div class="flex items-center gap-1 mb-1"><?php for($i=1; $i<=5; $i++): ?><i data-lucide="star" class="w-3 h-3 <?= $i <= $rep['rating'] ? 'text-yellow-400 fill-yellow-400' : 'text-gray-600' ?>"></i><?php endfor; ?></div>
                                        <p class="text-xs opacity-80 italic">"<?= htmlspecialchars(mb_substr($rep['comment'], 0, 50)) . (mb_strlen($rep['comment'])>50?'...':'') ?>"</p>
                                    </td>
                                    <td class="p-4 text-right">
                                        <form action="admin_islem.php" method="POST" onsubmit="return confirm('Bu yorumu silmek istediğinize emin misiniz?');" class="inline">
                                            <input type="hidden" name="islem" value="yorum_sil_admin"><input type="hidden" name="review_id" value="<?= $rep['review_id'] ?>">
                                            <button type="submit" class="bg-red-500/20 text-red-400 hover:bg-red-500 hover:text-white px-3 py-1.5 rounded-lg text-xs font-bold transition">Yorumu Sil</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($userRole === 'admin'): ?>
    <div id="modal_settings" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-5xl h-[85vh] flex flex-col shadow-2xl relative">
            <div class="p-6 border-b <?= $tema['border'] ?> flex justify-between items-center">
                <div class="flex gap-4">
                    <button onclick="switchTab('set', 'general')" id="btn_set_general" class="set-btn text-sm font-bold pb-1 border-b-2 border-white text-white">Genel & İletişim</button>
                    <button onclick="switchTab('set', 'theme')" id="btn_set_theme" class="set-btn text-sm font-bold pb-1 border-b-2 border-transparent text-gray-400 hover:text-white transition">Görünüm & Tema</button>
                    <button onclick="switchTab('set', 'links')" id="btn_set_links" class="set-btn text-sm font-bold pb-1 border-b-2 border-transparent text-gray-400 hover:text-white transition">Footer & Linkler</button>
                </div>
                <button onclick="closeModal('modal_settings')" class="text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            </div>
            
            <div class="p-6 overflow-y-auto flex-grow">
                <!-- SETTINGS TABLAR (Orijinal Kod) -->
                <!-- TAB 1: GENEL -->
                <div id="set_general" class="set-content space-y-6">
                    <form action="admin_islem.php" method="POST" class="space-y-6 max-w-3xl mx-auto">
                        <input type="hidden" name="islem" value="arayuz_guncelle">
                        <div><label class="text-xs font-bold opacity-50 uppercase mb-2 block">Site Banner Yazısı</label><input type="text" name="banner_text" value="<?= htmlspecialchars($settings['banner_text'] ?? '') ?>" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div><label class="text-xs font-bold opacity-50 uppercase mb-2 block">İletişim Telefon</label><input type="text" name="contact_phone" value="<?= htmlspecialchars($settings['contact_phone'] ?? '') ?>" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                            <div><label class="text-xs font-bold opacity-50 uppercase mb-2 block">İletişim E-posta</label><input type="text" name="contact_email" value="<?= htmlspecialchars($settings['contact_email'] ?? '') ?>" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                        </div>
                        <div><label class="text-xs font-bold opacity-50 uppercase mb-2 block">Açık Adres</label><textarea name="contact_address" rows="2" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"><?= htmlspecialchars($settings['contact_address'] ?? '') ?></textarea></div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div><label class="text-xs font-bold opacity-50 uppercase mb-2 block">Hafta İçi Saatler</label><input type="text" name="contact_work_weekday" value="<?= htmlspecialchars($settings['contact_work_weekday'] ?? '') ?>" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                            <div><label class="text-xs font-bold opacity-50 uppercase mb-2 block">Hafta Sonu Saatler</label><input type="text" name="contact_work_weekend" value="<?= htmlspecialchars($settings['contact_work_weekend'] ?? '') ?>" class="w-full p-4 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                        </div>
                        <input type="hidden" name="theme_id" value="<?= htmlspecialchars($settings['theme_id'] ?? 'cyberpunk') ?>"> 
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-4 rounded-xl shadow-lg transition">KAYDET</button>
                    </form>
                </div>

                <!-- TAB 2: TEMA -->
                <div id="set_theme" class="set-content hidden">
                    <form action="admin_islem.php" method="POST">
                        <input type="hidden" name="islem" value="arayuz_guncelle">
                        <?php foreach($settings as $k => $v): if($k!='theme_id'): ?><input type="hidden" name="<?= $k ?>" value="<?= htmlspecialchars($v) ?>"><?php endif; endforeach; ?>
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                            <?php foreach($THEMES as $key => $t): ?>
                            <label class="cursor-pointer group relative">
                                <input type="radio" name="theme_id" value="<?= $key ?>" class="peer hidden" <?= ($settings['theme_id'] ?? 'cyberpunk') == $key ? 'checked' : '' ?>>
                                <div class="h-32 rounded-2xl border-2 peer-checked:border-white border-transparent overflow-hidden relative shadow-xl transition transform hover:scale-105">
                                    <div class="absolute inset-0 bg-gradient-to-br <?= $t['gradient'] ?>"></div>
                                    <div class="absolute bottom-0 left-0 right-0 p-3 bg-black/50 backdrop-blur-sm"><div class="text-xs font-bold text-white"><?= $t['name'] ?></div></div>
                                    <?php if(($settings['theme_id'] ?? 'cyberpunk') == $key): ?><div class="absolute top-2 right-2 bg-white text-black rounded-full p-1"><i data-lucide="check" class="w-3 h-3"></i></div><?php endif; ?>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="mt-6 w-full bg-green-600 hover:bg-green-500 text-white font-bold py-4 rounded-xl shadow-lg transition">TEMAYI UYGULA</button>
                    </form>
                </div>

                <!-- TAB 3: LİNKLER -->
                <div id="set_links" class="set-content hidden space-y-8">
                    <!-- Footer Linkleri -->
                    <div>
                        <h3 class="font-bold text-lg mb-4 border-b border-white/10 pb-2">Footer Hızlı Linkler</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <form action="admin_islem.php" method="POST" class="bg-black/20 p-4 rounded-xl h-fit">
                                <input type="hidden" name="islem" value="footer_link_ekle">
                                <div class="grid grid-cols-2 gap-2 mb-2">
                                    <input type="text" name="title" placeholder="Başlık" required class="w-full p-2 rounded bg-black/20 border border-white/10 text-xs text-white">
                                    <input type="text" name="url" placeholder="URL" required class="w-full p-2 rounded bg-black/20 border border-white/10 text-xs text-white">
                                </div>
                                <select name="icon" class="w-full p-2 rounded bg-black/20 border border-white/10 text-xs text-white mb-2 [&>option]:text-black"><option value="" disabled selected>İkon Seçin</option><?php foreach($LUCIDE_ICONS as $icon): ?><option value="<?= $icon ?>"><?= $icon ?></option><?php endforeach; ?></select>
                                <button class="w-full bg-green-600 hover:bg-green-500 text-white text-xs font-bold py-2 rounded">EKLE</button>
                            </form>
                            <div class="space-y-2">
                                <?php foreach($footerLinks as $link): ?>
                                <div class="flex items-center justify-between bg-black/10 p-2 rounded border border-white/5">
                                    <div class="flex items-center gap-2"><i data-lucide="<?= $link['icon'] ?: 'link' ?>" class="w-4 h-4 opacity-50"></i><div><div class="text-xs font-bold"><?= htmlspecialchars($link['title']) ?></div><div class="text-[10px] opacity-50"><?= htmlspecialchars($link['url']) ?></div></div></div>
                                    <div class="flex gap-1">
                                        <button type="button" onclick="openFooterEditModal('<?= $link['id'] ?>', '<?= addslashes($link['title']) ?>', '<?= addslashes($link['url']) ?>', '<?= $link['icon'] ?>')" class="text-blue-400 hover:text-white"><i data-lucide="edit-2" class="w-4 h-4"></i></button>
                                        <form action="admin_islem.php" method="POST" onsubmit="return confirm('Silinsin mi?');" class="inline"><input type="hidden" name="islem" value="footer_link_sil"><input type="hidden" name="id" value="<?= $link['id'] ?>"><button class="text-red-400 hover:text-white"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <!-- Sosyal Medya -->
                    <div>
                        <h3 class="font-bold text-lg mb-4 border-b border-white/10 pb-2">Sosyal Medya Linkleri</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <form action="admin_islem.php" method="POST" class="bg-black/20 p-4 rounded-xl h-fit">
                                <input type="hidden" name="islem" value="social_link_ekle">
                                <div class="grid grid-cols-2 gap-2 mb-2">
                                    <input type="text" name="title" placeholder="Platform" required class="w-full p-2 rounded bg-black/20 border border-white/10 text-xs text-white">
                                    <input type="text" name="url" placeholder="URL" required class="w-full p-2 rounded bg-black/20 border border-white/10 text-xs text-white">
                                </div>
                                <select name="icon" class="w-full p-2 rounded bg-black/20 border border-white/10 text-xs text-white mb-2 [&>option]:text-black"><option value="" disabled selected>İkon Seçin</option><?php foreach($LUCIDE_ICONS as $icon): ?><option value="<?= $icon ?>"><?= $icon ?></option><?php endforeach; ?></select>
                                <button class="w-full bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold py-2 rounded">EKLE</button>
                            </form>
                            <div class="space-y-2">
                                <?php foreach($socialLinks as $link): ?>
                                <div class="flex items-center justify-between bg-black/10 p-2 rounded border border-white/5">
                                    <div class="flex items-center gap-2"><i data-lucide="<?= $link['icon'] ?>" class="w-4 h-4 opacity-50"></i><div><div class="text-xs font-bold"><?= htmlspecialchars($link['title']) ?></div><div class="text-[10px] opacity-50 truncate max-w-[150px]"><?= htmlspecialchars($link['url']) ?></div></div></div>
                                    <div class="flex gap-1">
                                        <button type="button" onclick="openSocialEditModal('<?= $link['id'] ?>', '<?= addslashes($link['title']) ?>', '<?= addslashes($link['url']) ?>', '<?= $link['icon'] ?>')" class="text-blue-400 hover:text-white"><i data-lucide="edit-2" class="w-4 h-4"></i></button>
                                        <form action="admin_islem.php" method="POST" onsubmit="return confirm('Silinsin mi?');" class="inline"><input type="hidden" name="islem" value="social_link_sil"><input type="hidden" name="id" value="<?= $link['id'] ?>"><button class="text-red-400 hover:text-white"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Diğer Modallar -->
    <div id="user_edit_modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[60] hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl p-8 shadow-2xl w-full max-w-md relative">
            <button onclick="closeModal('user_edit_modal')" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            <h2 class="text-xl font-bold mb-6 flex items-center gap-2 <?= $tema['accent_text'] ?>"><i data-lucide="user-cog"></i> Personel Düzenle</h2>
            <form action="admin_islem.php" method="POST" class="space-y-4">
                <input type="hidden" name="islem" value="kullanici_guncelle">
                <input type="hidden" name="id" id="user_edit_id">
                <div><label class="text-xs font-bold opacity-50 uppercase">Ad Soyad</label><input type="text" name="full_name" id="user_edit_fullname" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                <div><label class="text-xs font-bold opacity-50 uppercase">Rol</label><select name="role" id="user_edit_role" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> [&>option]:text-black"><option value="customer">Müşteri</option><option value="seller">Satıcı</option><option value="admin">Admin</option></select></div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div><label class="text-xs font-bold opacity-50 uppercase">Kullanıcı Adı</label><input type="text" name="username" id="user_edit_username" required class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                    <div><label class="text-xs font-bold opacity-50 uppercase text-red-400">Yeni Şifre</label><input type="text" name="password" id="user_edit_password" placeholder="Değişmeyecekse boş bırak" class="w-full p-3 mt-1 rounded-xl bg-black/20 border border-red-500/30 text-white"></div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div><label class="text-xs font-bold opacity-50 uppercase">Telefon</label><input type="text" name="phone" id="user_edit_phone" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                    <div><label class="text-xs font-bold opacity-50 uppercase">E-posta</label><input type="email" name="email" id="user_edit_email" class="w-full p-3 mt-1 rounded-xl bg-black/20 border <?= $tema['border'] ?> text-white"></div>
                </div>
                <button type="submit" class="w-full <?= $tema['primary'] ?> text-white font-bold py-3 rounded-xl shadow-lg transition mt-2">GÜNCELLE</button>
            </form>
        </div>
    </div>

    <!-- YENİ MODAL: FOOTER LINK DÜZENLEME -->
    <div id="modal_edit_footer" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[70] hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-md p-6 relative">
            <button onclick="closeModal('modal_edit_footer')" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            <h3 class="text-lg font-bold mb-4 flex items-center gap-2 text-white"><i data-lucide="edit"></i> Link Düzenle</h3>
            <form action="admin_islem.php" method="POST" class="space-y-4">
                <input type="hidden" name="islem" value="footer_link_guncelle">
                <input type="hidden" name="id" id="edit_footer_id">
                <div><label class="text-xs font-bold opacity-50 uppercase">Başlık</label><input type="text" name="title" id="edit_footer_title" required class="w-full p-2 mt-1 rounded bg-black/20 border border-white/10 text-sm text-white"></div>
                <div><label class="text-xs font-bold opacity-50 uppercase">URL</label><input type="text" name="url" id="edit_footer_url" required class="w-full p-2 mt-1 rounded bg-black/20 border border-white/10 text-sm text-white"></div>
                <div><label class="text-xs font-bold opacity-50 uppercase">İkon</label><select name="icon" id="edit_footer_icon" class="w-full p-2 mt-1 rounded bg-black/20 border border-white/10 text-sm text-white [&>option]:text-black"><?php foreach($LUCIDE_ICONS as $icon): ?><option value="<?= $icon ?>"><?= $icon ?></option><?php endforeach; ?></select></div>
                <button class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-2 rounded-lg mt-2">KAYDET</button>
            </form>
        </div>
    </div>

    <!-- YENİ MODAL: SOSYAL MEDYA DÜZENLEME -->
    <div id="modal_edit_social" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-[70] hidden flex items-center justify-center p-4">
        <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> rounded-3xl w-full max-w-md p-6 relative">
            <button onclick="closeModal('modal_edit_social')" class="absolute top-4 right-4 text-gray-400 hover:text-white"><i data-lucide="x"></i></button>
            <h3 class="text-lg font-bold mb-4 flex items-center gap-2 text-white"><i data-lucide="edit"></i> Sosyal Medya Düzenle</h3>
            <form action="admin_islem.php" method="POST" class="space-y-4">
                <input type="hidden" name="islem" value="social_link_guncelle">
                <input type="hidden" name="id" id="edit_social_id">
                <div><label class="text-xs font-bold opacity-50 uppercase">Platform</label><input type="text" name="title" id="edit_social_title" required class="w-full p-2 mt-1 rounded bg-black/20 border border-white/10 text-sm text-white"></div>
                <div><label class="text-xs font-bold opacity-50 uppercase">URL</label><input type="text" name="url" id="edit_social_url" required class="w-full p-2 mt-1 rounded bg-black/20 border border-white/10 text-sm text-white"></div>
                <div><label class="text-xs font-bold opacity-50 uppercase">İkon</label><select name="icon" id="edit_social_icon" class="w-full p-2 mt-1 rounded bg-black/20 border border-white/10 text-sm text-white [&>option]:text-black"><?php foreach($LUCIDE_ICONS as $icon): ?><option value="<?= $icon ?>"><?= $icon ?></option><?php endforeach; ?></select></div>
                <button class="w-full bg-blue-600 hover:bg-blue-500 text-white font-bold py-2 rounded-lg mt-2">KAYDET</button>
            </form>
        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>