<?php
include 'baglanti.php';

// --- İkon Kütüphanesi ---
if (!isset($ICON_LIBRARY)) {
    $ICON_LIBRARY = [
        'Teknoloji' => ['💻', '📱', '🎧', '📷', '⌚', '⌨️', '🖱️', '🔌', '🔋', '💾', '🖨️', '🎮'],
        'Giyim & Moda' => ['👕', '👗', '👟', '👠', '🧢', '🕶️', '👜', '🎒', '💍', '💄', '👔', '🧦'],
        'Ev & Yaşam' => ['🛋️', '🛏️', '🪑', '🚪', '🪴', '🛁', '💡', '🧹', '🧸', '📚', '🖼️', '⏰'],
        'Araç & Gereç' => ['🚗', '🏍️', '🚲', '🛴', '✈️', '🛥️', '⛽', '🔧', '🔨', '🧰', '🚧', '🛞'],
        'Yiyecek & Mutfak' => ['🍎', '🍔', '🍕', '☕', '🍷', '🍽️', '🍳', '🔪', '🧊', '🥤', '🍫', '🍿'],
        'Diğer' => ['📦', '🎁', '⚽', '🎸', '🎨', '🐶', '🐱', '💊', '🔭', '💎', '🔑', '✈️']
    ];
}

// --- KATEGORİ AĞACI ---
$CATEGORY_TREE = [
    'Teknoloji' => [
        'icon' => 'monitor',
        'subcats' => ['Telefon', 'Bilgisayar', 'Tablet', 'Akıllı Saat', 'Kamera', 'Kulaklık', 'Oyun Konsolu', 'Televizyon']
    ],
    'Giyim & Moda' => [
        'icon' => 'shirt',
        'subcats' => ['Erkek Giyim', 'Kadın Giyim', 'Ayakkabı', 'Çanta', 'Saat & Aksesuar', 'Spor Giyim']
    ],
    'Ev & Yaşam' => [
        'icon' => 'armchair',
        'subcats' => ['Mobilya', 'Dekorasyon', 'Aydınlatma', 'Ev Tekstili', 'Banyo', 'Mutfak Gereçleri']
    ],
    'Araç & Gereç' => [
        'icon' => 'wrench',
        'subcats' => ['Otomobil Aksesuar', 'Yapı Market', 'Bahçe', 'Hırdavat', 'Elektrikli Aletler']
    ],
    'Yiyecek & Mutfak' => [
        'icon' => 'utensils',
        'subcats' => ['Süpermarket', 'Atıştırmalık', 'İçecek', 'Temel Gıda', 'Kahvaltılık']
    ],
    'Diğer' => [
        'icon' => 'box',
        'subcats' => ['Hobi', 'Kırtasiye', 'Kitap', 'Müzik', 'Film', 'Pet Shop']
    ]
];

$tema = getActiveTheme($db, $THEMES);
$footerLinks = getFooterLinks($db); 
$socialLinks = getSocialMediaLinks($db); 
$settingsQuery = $db->query("SELECT * FROM settings");
$settings = [];
while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) { $settings[$row['setting_key']] = $row['setting_value']; }

$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// --- KULLANICI VERİLERİ ---
$userFavorites = [];
$userCart = [];
$cartCount = 0;
$unreadMessages = 0;

if ($currentUser) {
    $favQuery = $db->prepare("SELECT product_id FROM favorites WHERE user_id = ?");
    $favQuery->execute([$currentUser['user_id']]);
    $userFavorites = $favQuery->fetchAll(PDO::FETCH_COLUMN); 
    
    $cartQuery = $db->prepare("SELECT product_id FROM cart WHERE user_id = ?");
    $cartQuery->execute([$currentUser['user_id']]);
    $userCart = $cartQuery->fetchAll(PDO::FETCH_COLUMN);
    $cartCount = count($userCart);

    $unreadMessages = getUnreadChatCount($db, $currentUser['user_id']);
}

// --- FİLTRELEME ---
$activeCat = $_GET['cat'] ?? 'all';
$mainCat = $_GET['main_cat'] ?? null;
$sellerId = $_GET['seller_id'] ?? null;
$products = [];
$cartTotal = 0;
$pageTitle = "Pazar";

// 🔥 YENİ: POPÜLER ÜRÜNLER (Sadece Tüm Ürünler sayfasında çalışır)
$topFavoritesList = [];
$topCartList = [];

if ($activeCat == 'all' && !$mainCat && !$sellerId) {
    // 1. En Çok Favorilenenler (GÜNCELLENDİ: Sadece Aktif Kullanıcıların Ürünleri)
    $favSql = "SELECT p.*, COUNT(f.id) as fav_count 
               FROM products p 
               LEFT JOIN favorites f ON p.id = f.product_id 
               JOIN users u ON p.owner_id = u.id 
               WHERE u.status = 'active' 
               GROUP BY p.id 
               ORDER BY fav_count DESC, p.id DESC 
               LIMIT 8";
    $topFavoritesList = $db->query($favSql)->fetchAll(PDO::FETCH_ASSOC);

    // 2. En Çok Sepete Eklenenler (GÜNCELLENDİ: Sadece Aktif Kullanıcıların Ürünleri)
    $cartSql = "SELECT p.*, COUNT(c.id) as cart_count 
                FROM products p 
                LEFT JOIN cart c ON p.id = c.product_id 
                JOIN users u ON p.owner_id = u.id 
                WHERE u.status = 'active'
                GROUP BY p.id 
                ORDER BY cart_count DESC, p.id DESC 
                LIMIT 8";
    $topCartList = $db->query($cartSql)->fetchAll(PDO::FETCH_ASSOC);
}


// ANA ÜRÜN SORGUSU (GÜNCELLENDİ: 'WHERE u.status = active' EKLENDİ)
$sql = "SELECT p.*, u.full_name as seller_name, u.username as seller_username 
        FROM products p 
        JOIN users u ON p.owner_id = u.id 
        WHERE u.status = 'active'"; // <-- BURASI EKLENDİ
$params = [];

// 1. Sepet Sayfası
if ($activeCat == 'cart' && $currentUser) {
    // Sepetteki ürünlerin sahibi pasifse sepetten de gizlenir/alınamaz olur.
    $sql = "SELECT p.*, c.quantity as cart_qty, c.id as cart_id, u.full_name as seller_name 
            FROM products p 
            JOIN users u ON p.owner_id = u.id 
            JOIN cart c ON p.id = c.product_id 
            WHERE c.user_id = :uid AND u.status = 'active' ORDER BY c.created_at DESC";
    $params = ['uid' => $currentUser['user_id']];
    $pageTitle = "Sepetim";
} 
// 2. Diğer Filtreler
else {
    if ($sellerId) {
        // Satıcı ID filtresi varsa bile status kontrolü yukarıda eklendiği için pasifse boş döner.
        $sql .= " AND p.owner_id = :sid";
        $params['sid'] = $sellerId;
        
        $sellerNameQuery = $db->prepare("SELECT full_name FROM users WHERE id = ?");
        $sellerNameQuery->execute([$sellerId]);
        $sellerName = $sellerNameQuery->fetchColumn();
        
        if ($sellerName) {
            $pageTitle = $sellerName . " satıcısının ürünleri";
        } else {
            $pageTitle = "Satıcı Ürünleri";
        }

    } elseif ($activeCat == 'campaigns') {
        $sql .= " AND p.old_price > p.price";
        $pageTitle = "🔥 Fırsat Ürünleri";
    } elseif ($mainCat) {
        $subCategories = $CATEGORY_TREE[$mainCat]['subcats'] ?? [];
        $allCats = array_merge([$mainCat], $subCategories);
        $placeholders = implode(',', array_fill(0, count($allCats), '?'));
        $sql .= " AND p.category IN ($placeholders)";
        $params = $allCats;
        $pageTitle = $mainCat;
    } elseif ($activeCat != 'all' && $activeCat != 'favorites') {
        $sql .= " AND p.category = :cat";
        $params['cat'] = $activeCat;
        $pageTitle = $activeCat;
    } elseif ($activeCat == 'favorites' && $currentUser) {
        $sql .= " AND p.id IN (SELECT product_id FROM favorites WHERE user_id = :uid)";
        $params['uid'] = $currentUser['user_id'];
        $pageTitle = "Favorilerim";
    }
    
    // Sıralama desteği: ?sort=discount_desc|price_desc|price_asc
    $sort = $_GET['sort'] ?? null;
    // İnsan okunur etiket
    $sortLabel = '';
    if ($sort === 'discount_desc') $sortLabel = 'En Çok İndirim';
    elseif ($sort === 'price_desc') $sortLabel = 'En Yüksek Fiyat';
    elseif ($sort === 'price_asc') $sortLabel = 'En Düşük Fiyat';
    else $sortLabel = 'Yeni Gelenler';
    $orderClause = "p.id DESC";
    if ($sort === 'discount_desc') {
        // Yüzdelik indirim azami olanlar (eski fiyat > 0 olanlarda yüzdelik hesaplanır)
        $orderClause = "CASE WHEN p.old_price > 0 THEN (p.old_price - p.price) / p.old_price ELSE 0 END DESC, p.id DESC";
    } elseif ($sort === 'price_desc') {
        $orderClause = "p.price DESC";
    } elseif ($sort === 'price_asc') {
        $orderClause = "p.price ASC";
    }

    $sql .= " ORDER BY " . $orderClause;
}

$stmt = $db->prepare($sql);
if(array_keys($params) !== range(0, count($params) - 1)) {
    $stmt->execute($params);
} else {
    $stmt->execute(array_values($params));
}

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($activeCat == 'cart') {
    foreach ($products as $p) { 
        $qty = $p['cart_qty'] ?? 1;
        $cartTotal += $p['price'] * $qty; 
    }
}

// Ürün Kartı Render Fonksiyonu
function renderProductCard($product, $userFavorites, $userCart, $tema, $activeCat) {
    $isFav = in_array($product['id'], $userFavorites);
    $inCart = in_array($product['id'], $userCart);
    $isOutOfStock = $product['stock'] <= 0;
    $img = htmlspecialchars($product['image']);
    $ext = pathinfo($img, PATHINFO_EXTENSION);
    $isMedia = !empty($img) && in_array(strtolower($ext), ['jpg','jpeg','png','gif','webp','mp4','webm']);
    $hasDiscount = ($product['old_price'] > $product['price']);
    $discountRate = $hasDiscount ? round((($product['old_price'] - $product['price']) / $product['old_price']) * 100) : 0;
    
    // Sliderlar için class ayarı
    $wrapperClass = "product-item group relative " . $tema['card_bg'] . " rounded-xl md:rounded-3xl overflow-hidden shadow-xl border " . $tema['border'] . " hover:-translate-y-1 transition duration-300 flex flex-col min-w-[160px] md:min-w-[220px] max-w-[220px] " . ($isOutOfStock ? 'opacity-75' : '');
    
    $buttons = '';
    $buttons .= '<button onclick="toggleFavorite('.$product['id'].', this)" class="p-1.5 md:p-2 rounded-full bg-black/40 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/fav shadow-sm"><i data-lucide="heart" class="w-3.5 h-3.5 md:w-4 md:h-4 transition-colors duration-300 '.($isFav ? 'text-red-500 fill-red-500' : 'text-white group-hover/fav:text-red-400').'"></i></button>';

    if(!$isOutOfStock && $activeCat != 'cart') {
        $buttons .= '<button onclick="toggleCart('.$product['id'].', this)" data-action="'.($inCart ? 'remove' : 'add').'" class="p-1.5 md:p-2 rounded-full bg-black/40 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/cart shadow-sm mt-1.5"><i data-lucide="shopping-cart" class="w-3.5 h-3.5 md:w-4 md:h-4 transition-colors duration-300 '.($inCart ? 'text-green-500 fill-green-500' : 'text-white group-hover/cart:text-green-400').'"></i></button>';
    }

    $imageHtml = '';
    if($isMedia) {
        if(in_array($ext, ['mp4','webm'])) {
            $imageHtml = '<video src="'.$img.'" class="w-full h-full object-cover" muted loop onmouseover="this.play()" onmouseout="this.pause()"></video>';
        } else {
            $imageHtml = '<img src="'.$img.'" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" onerror="this.onerror=null; this.src=\'https://placehold.co/400x400?text=Resim+Yok\';">';
        }
    } else {
        $imageHtml = (!empty($img)) ? '<span class="text-4xl md:text-6xl">'.$img.'</span>' : '<i data-lucide="image-off" class="w-12 h-12 opacity-20"></i>';
    }

    $priceHtml = '
    <div class="mt-auto flex items-center justify-between pt-2 border-t '.$tema['border'].' border-dashed">
        <div class="flex flex-col">
            '.($hasDiscount ? '<span class="text-[8px] md:text-[10px] opacity-50 line-through">'.number_format($product['old_price'], 0, ',', '.').'</span>' : '<span class="text-[8px] md:text-[10px] opacity-50 uppercase font-bold">Fiyat</span>').'
            <span class="text-base md:text-lg font-black '.($hasDiscount ? 'text-green-400' : $tema['accent_text']).'">'.number_format($product['price'], 0, ',', '.').' ₺</span>
        </div>
        <a href="urun_detay.php?id='.$product['id'].'" class="p-1.5 md:p-2 rounded-xl bg-white/5 hover:bg-white/10 transition border border-white/5"><i data-lucide="arrow-right" class="w-3.5 h-3.5 md:w-4 md:h-4"></i></a>
    </div>';

    $badgeHtml = '';
    if($isOutOfStock) {
        $badgeHtml = '<span class="bg-red-600 text-white text-[8px] md:text-[10px] font-bold px-2 py-0.5 rounded-full shadow-lg animate-pulse">TÜKENDİ</span>';
    } elseif($hasDiscount) {
        $badgeHtml = '<span class="bg-red-600 text-white text-[8px] md:text-[10px] font-bold px-2 py-0.5 rounded-full shadow-lg flex items-center gap-1 animate-pulse"><i data-lucide="percent" class="w-2 h-2"></i> %'.$discountRate.' İndirim</span>';
    }

    return '
    <div class="'.$wrapperClass.'">
        <div class="absolute top-2 left-2 z-10 flex flex-col gap-1 items-start">
            <span class="bg-black/50 backdrop-blur text-[8px] md:text-[10px] font-bold px-2 py-0.5 rounded-full text-white border border-white/10">'.htmlspecialchars($product['category'] ?? 'Genel').'</span>
            '.$badgeHtml.'
        </div>
        <div class="absolute top-2 right-2 z-20 flex flex-col">
            '.$buttons.'
        </div>
        <div class="w-full aspect-square bg-black/20 overflow-hidden relative flex items-center justify-center">
            '.$imageHtml.'
            <a href="urun_detay.php?id='.$product['id'].'" class="absolute inset-0 z-0"></a>
        </div>
        <div class="p-3 flex flex-col flex-grow">
            <h3 class="font-bold text-xs md:text-sm leading-snug mb-1 line-clamp-1 '.($isOutOfStock ? 'line-through opacity-50' : '').'">'.htmlspecialchars($product['name']).'</h3>
            '.$priceHtml.'
        </div>
    </div>';
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .submenu { max-height: 0; overflow: hidden; transition: max-height 0.3s ease-out; }
        .submenu.open { max-height: 800px; transition: max-height 0.5s ease-in; }
        .rotate-icon { transition: transform 0.3s; }
        .rotate-icon.open { transform: rotate(180deg); }
        @keyframes heart-pop { 0% { transform: scale(1); } 50% { transform: scale(1.3); } 100% { transform: scale(1); } }
        .animate-heart { animation: heart-pop 0.3s ease-in-out; }
        
        /* 🔥 YENİ: Custom Scrollbar Stili */
        .custom-scrollbar::-webkit-scrollbar { width: 8px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.05); border-radius: 10px; margin-block: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.4); }
        /* Visible carousel scrollbar under horizontal carousels */
        .carousel-scrollbar-wrap { padding: 0.5rem 0.5rem 0 0.5rem; }
        .carousel-scrollbar { height: 8px; background: rgba(255,255,255,0.04); border-radius: 9999px; position: relative; overflow: hidden; }
        .carousel-scrollbar .thumb { height: 8px; border-radius: 9999px; position: absolute; left: 0; top: 0; transition: left 0.05s linear, width 0.05s linear; }
        .carousel-scrollbar.track-clickable { cursor: pointer; }

        /* Make the sort select and its options readable regardless of theme */
        #sort, #sort option {
            color: #0f172a !important; /* dark text for readability */
        }
    </style>
    <script>
        function toggleMenu(id) {
            document.getElementById('sub-' + id).classList.toggle('open');
            document.getElementById('icon-' + id).classList.toggle('open');
        }
    </script>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen transition-colors duration-500 flex flex-col">

    <!-- BANNER -->
    <div class="bg-gradient-to-r <?= $tema['gradient'] ?> text-white text-center py-2 text-[10px] md:text-xs font-bold px-4 shadow-lg">
        <span class="flex justify-center items-center gap-2 tracking-widest truncate">
            <i data-lucide="zap" class="w-3 h-3 md:w-4 md:h-4 text-yellow-300 flex-shrink-0"></i> 
            <?= htmlspecialchars($settings['banner_text'] ?? 'HOŞGELDİNİZ') ?>
        </span>
    </div>

    <!-- NAVBAR (Responsive) -->
    <nav class="sticky top-0 z-50 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md">
        <div class="container mx-auto px-2 md:px-4 h-16 md:h-20 flex items-center justify-between gap-2 md:gap-4">
            
            <!-- SOL: LOGO -->
            <a href="index.php" class="flex items-center gap-2 group min-w-max">
                <div class="<?= $tema['primary'] ?> p-1.5 md:p-2 rounded-xl text-white shadow-lg group-hover:rotate-12 transition">
                    <i data-lucide="shopping-bag" class="w-5 h-5 md:w-6 md:h-6"></i>
                </div>
                <span class="text-lg md:text-2xl font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">
                    Neon<span class="<?= $tema['text'] ?>">Pazar</span>
                </span>
            </a>

            <!-- ORTA: ARAMA (Sadece Masaüstü) -->
            <div class="hidden md:flex flex-1 max-w-xl mx-4">
                <div class="relative w-full group">
                    <input type="text" id="desktopSearch" placeholder="Ürün, kategori veya marka ara..." 
                        class="w-full pl-12 pr-4 py-3 rounded-2xl bg-black/10 border <?= $tema['border'] ?> focus:outline-none focus:ring-2 focus:ring-current transition placeholder-opacity-50">
                    <i data-lucide="search" class="w-5 h-5 absolute left-4 top-3.5 opacity-50 group-focus-within:opacity-100 transition"></i>
                </div>
            </div>

            <!-- SAĞ: KULLANICI İŞLEMLERİ -->
            <div class="flex items-center gap-1 md:gap-2">
                <?php if($currentUser): ?>
                    
                    <!-- Favoriler -->
                    <a href="index.php?cat=favorites" class="p-2 md:p-3 rounded-full hover:bg-white/10 transition relative group" title="Favorilerim">
                        <i data-lucide="heart" class="w-5 h-5 md:w-6 md:h-6 <?= $activeCat == 'favorites' ? 'fill-current text-red-500' : '' ?>"></i>
                        <span id="nav-fav-badge" class="absolute top-0.5 right-0.5 md:top-1 md:right-1 w-3.5 h-3.5 md:w-4 md:h-4 bg-red-500 text-white text-[9px] md:text-[10px] font-bold flex items-center justify-center rounded-full <?= count($userFavorites) > 0 ? '' : 'hidden' ?>"><?= count($userFavorites) ?></span>
                    </a>

                    <!-- Sepet -->
                    <a href="index.php?cat=cart" class="p-2 md:p-3 rounded-full hover:bg-white/10 transition relative group" title="Sepetim">
                        <i id="nav-cart-icon" data-lucide="shopping-cart" class="w-5 h-5 md:w-6 md:h-6 <?= ($activeCat == 'cart' || count($userCart) > 0) ? 'text-green-500 fill-current' : '' ?>"></i>
                        <span id="nav-cart-badge" class="absolute top-0.5 right-0.5 md:top-1 md:right-1 w-3.5 h-3.5 md:w-4 md:h-4 bg-green-500 text-white text-[9px] md:text-[10px] font-bold flex items-center justify-center rounded-full <?= count($userCart) > 0 ? '' : 'hidden' ?>"><?= count($userCart) ?></span>
                    </a>

                    <!-- Mesajlar -->
                    <a href="chat.php" class="p-2 md:p-3 rounded-full transition relative group <?= $unreadMessages > 0 ? 'bg-red-500/20 text-red-500 animate-pulse' : 'hover:bg-white/10' ?>" title="Mesajlar">
                        <i data-lucide="message-circle" class="w-5 h-5 md:w-6 md:h-6 <?= $unreadMessages > 0 ? 'fill-current' : '' ?>"></i>
                        <?php if($unreadMessages > 0): ?>
                            <span class="absolute top-0.5 right-0.5 md:top-1 md:right-1 w-3.5 h-3.5 md:w-4 md:h-4 bg-red-600 text-white text-[9px] md:text-[10px] font-bold flex items-center justify-center rounded-full shadow-lg border border-black/50">
                                <?= $unreadMessages ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- Profil -->
                    <a href="profil.php" class="flex items-center gap-2 px-1 py-1 pr-2 md:pr-4 rounded-full hover:bg-white/10 transition border border-transparent hover:border-white/10 group ml-1" title="Profilim">
                        <div class="w-8 h-8 md:w-10 md:h-10 rounded-full <?= $tema['primary'] ?> flex items-center justify-center font-bold text-white shadow-md group-hover:scale-105 transition text-xs md:text-sm">
                            <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
                        </div>
                        <div class="hidden lg:flex flex-col leading-tight"><span class="text-xs opacity-60 uppercase font-bold">Hesabım</span><span class="text-sm font-bold truncate max-w-[80px]"><?= $currentUser['username'] ?></span></div>
                    </a>

                    <!-- Yönetim -->
                    <?php if($currentUser['role'] != 'customer'): ?>
                        <a href="admin_panel.php" class="p-2 md:p-3 rounded-full hover:bg-white/10 transition" title="Yönetim"><i data-lucide="settings" class="w-5 h-5 md:w-6 md:h-6"></i></a>
                    <?php endif; ?>
                    
                    <!-- Çıkış -->
                    <a href="cikis.php" class="p-2 md:p-3 rounded-full hover:bg-red-500/20 hover:text-red-500 transition ml-1" title="Çıkış"><i data-lucide="log-out" class="w-5 h-5 md:w-6 md:h-6"></i></a>

                <?php else: ?>
                    <a href="giris.php" class="flex items-center gap-2 <?= $tema['primary'] ?> px-4 py-2 md:px-6 md:py-3 rounded-xl font-bold text-xs md:text-sm text-white shadow-lg hover:scale-105 transition">
                        <i data-lucide="lock" class="w-3 h-3 md:w-4 md:h-4"></i> <span class="hidden md:inline">Giriş Yap</span><span class="md:hidden">Giriş</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- ANA YAPI -->
    <div class="container mx-auto px-4 py-4 md:py-8 flex-grow">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8 items-start">
            
            <!-- 1. SOL SIDEBAR (KATEGORİLER) -->
            <div class="lg:col-span-1 space-y-6 lg:sticky lg:top-24">
                
                <!-- Mobil Arama -->
                <div class="md:hidden relative group">
                    <input type="text" id="mobileSearch" placeholder="Ürün ara..." class="w-full pl-12 pr-4 py-3 rounded-2xl bg-black/10 border <?= $tema['border'] ?> focus:outline-none focus:ring-2 focus:ring-current transition">
                    <i data-lucide="search" class="w-5 h-5 absolute left-4 top-3.5 opacity-50 group-focus-within:opacity-100"></i>
                </div>

                <div class="<?= $tema['card_bg'] ?> rounded-3xl border <?= $tema['border'] ?> overflow-hidden shadow-lg">
                    <div class="p-4 md:p-5 border-b <?= $tema['border'] ?> bg-black/20">
                        <h3 class="font-black text-lg flex items-center gap-2"><i data-lucide="menu" class="w-5 h-5 <?= $tema['accent_text'] ?>"></i> Kategoriler</h3>
                    </div>
                    <div class="p-2 space-y-1">
                        <a href="index.php?cat=all" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition group <?= $activeCat == 'all' ? 'bg-white/10 font-bold' : '' ?>">
                            <div class="w-6 h-6 flex items-center justify-center opacity-70"><i data-lucide="layers" class="w-4 h-4"></i></div><span class="text-sm">Tüm Ürünler</span>
                        </a>
                        
                        <a href="index.php?cat=campaigns" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition group <?= $activeCat == 'campaigns' ? 'bg-red-500/10 text-red-400 font-bold' : '' ?>">
                            <div class="w-6 h-6 flex items-center justify-center text-red-500"><i data-lucide="percent" class="w-4 h-4"></i></div><span class="text-sm">Kampanyalar</span>
                        </a>

                        <a href="saticilar.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition group">
                            <div class="w-6 h-6 flex items-center justify-center opacity-70"><i data-lucide="store" class="w-4 h-4"></i></div><span class="text-sm">Tüm Satıcılar</span>
                        </a>

                        <div class="my-2 border-t border-white/5"></div>

                        <?php $i = 0; foreach($CATEGORY_TREE as $mainName => $data): $i++; 
                            $isActiveMain = ($mainCat == $mainName);
                            $isSubActive = in_array($activeCat, $data['subcats']);
                            $isOpen = $isActiveMain || $isSubActive;
                        ?>
                            <div>
                                <div class="flex items-center justify-between p-3 rounded-xl hover:bg-white/5 cursor-pointer transition group <?= $isOpen ? 'bg-white/5' : '' ?>" onclick="toggleMenu(<?= $i ?>)">
                                    <a href="index.php?main_cat=<?= urlencode($mainName) ?>" class="flex items-center gap-3 flex-grow" onclick="event.stopPropagation();">
                                        <div class="w-6 h-6 flex items-center justify-center opacity-70 group-hover:text-<?= $tema['accent_text'] ?>"><i data-lucide="<?= $data['icon'] ?>" class="w-4 h-4"></i></div>
                                        <span class="text-sm font-bold"><?= $mainName ?></span>
                                    </a>
                                    <i id="icon-<?= $i ?>" data-lucide="chevron-down" class="w-4 h-4 opacity-50 rotate-icon <?= $isOpen ? 'open' : '' ?>"></i>
                                </div>
                                <div id="sub-<?= $i ?>" class="submenu pl-11 <?= $isOpen ? 'open' : '' ?>">
                                    <div class="pt-1 pb-2 space-y-1 border-l border-white/10 ml-3 pl-2">
                                        <?php foreach($data['subcats'] as $sub): ?>
                                            <a href="index.php?cat=<?= urlencode($sub) ?>" class="block text-xs py-1.5 px-2 rounded-lg hover:bg-white/10 transition <?= $activeCat == $sub ? 'text-' . str_replace('text-', '', $tema['accent_text']) . ' font-bold bg-white/5' : 'opacity-70 hover:opacity-100' ?>"><?= $sub ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 2. SAĞ ALAN (VİTRİN) -->
            <div class="lg:col-span-3">
                
                <!-- 🔥 ÖZEL BÖLÜMLER (Sadece 'Tüm Ürünler' sayfasında) 🔥 -->
                <?php if($activeCat == 'all' && !$mainCat && !$sellerId): ?>
                    
                    <!-- En Çok Favorilenenler -->
                    <?php if(count($topFavoritesList) > 0): ?>
                    <div class="mb-8 animate-in fade-in slide-in-from-top-4">
                        <div class="flex items-center gap-2 mb-4">
                            <i data-lucide="flame" class="w-6 h-6 text-red-500 fill-current"></i>
                            <h2 class="text-xl md:text-2xl font-black tracking-tighter">En Çok Favorilenenler</h2>
                        </div>
                        <div class="relative">
                            <button aria-label="Önceki" onclick="scrollCarousel('favorites-carousel', -1)" class="flex items-center justify-center absolute left-2 top-1/2 -translate-y-1/2 z-30 w-8 h-8 md:w-10 md:h-10 rounded-full bg-black/30 md:bg-black/40 hover:bg-black/60 text-white shadow-lg">
                                <i data-lucide="chevron-left" class="w-5 h-5"></i>
                            </button>
                            <div id="favorites-carousel" class="flex overflow-x-auto gap-4 pb-4 no-scrollbar snap-x scroll-smooth">
                                <?php foreach($topFavoritesList as $p): ?>
                                    <div class="snap-start">
                                        <?= renderProductCard($p, $userFavorites, $userCart, $tema, $activeCat) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button aria-label="Sonraki" onclick="scrollCarousel('favorites-carousel', 1)" class="flex items-center justify-center absolute right-2 top-1/2 -translate-y-1/2 z-30 w-8 h-8 md:w-10 md:h-10 rounded-full bg-black/30 md:bg-black/40 hover:bg-black/60 text-white shadow-lg">
                                <i data-lucide="chevron-right" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Sepetin Gözdeleri -->
                    <?php if(count($topCartList) > 0): ?>
                    <div class="mb-10 animate-in fade-in slide-in-from-top-4 delay-100">
                        <div class="flex items-center gap-2 mb-4">
                            <i data-lucide="shopping-basket" class="w-6 h-6 text-green-500 fill-current"></i>
                            <h2 class="text-xl md:text-2xl font-black tracking-tighter">Sepetlerin Gözdesi</h2>
                        </div>
                        <div class="relative">
                            <button aria-label="Önceki" onclick="scrollCarousel('carts-carousel', -1)" class="flex items-center justify-center absolute left-2 top-1/2 -translate-y-1/2 z-30 w-8 h-8 md:w-10 md:h-10 rounded-full bg-black/30 md:bg-black/40 hover:bg-black/60 text-white shadow-lg">
                                <i data-lucide="chevron-left" class="w-5 h-5"></i>
                            </button>
                            <div id="carts-carousel" class="flex overflow-x-auto gap-4 pb-4 no-scrollbar snap-x scroll-smooth">
                                <?php foreach($topCartList as $p): ?>
                                    <div class="snap-start">
                                        <?= renderProductCard($p, $userFavorites, $userCart, $tema, $activeCat) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button aria-label="Sonraki" onclick="scrollCarousel('carts-carousel', 1)" class="flex items-center justify-center absolute right-2 top-1/2 -translate-y-1/2 z-30 w-8 h-8 md:w-10 md:h-10 rounded-full bg-black/30 md:bg-black/40 hover:bg-black/60 text-white shadow-lg">
                                <i data-lucide="chevron-right" class="w-5 h-5"></i>
                            </button>
                        </div>
                        <div class="border-b <?= $tema['border'] ?> border-dashed opacity-50 mb-8"></div>
                    </div>
                    <?php endif; ?>

                <?php endif; ?>
                <!-- 🔥 ÖZEL BÖLÜMLER SONU 🔥 -->

                <!-- SEPET ÖZEL ALANI -->
                <?php if($activeCat == 'cart' && $cartTotal > 0): ?>
                    <?php $stmt = $db->prepare("SELECT balance FROM users WHERE id = ?"); $stmt->execute([$currentUser['user_id']]); $currentBalance = $stmt->fetchColumn(); ?>
                    <div class="mb-8 p-4 md:p-6 rounded-3xl bg-green-600 text-white shadow-xl flex flex-col md:flex-row items-center justify-between animate-in fade-in slide-in-from-top-4">
                        <div class="flex items-center gap-4 mb-4 md:mb-0">
                            <div class="p-3 bg-white/20 rounded-2xl"><i data-lucide="wallet" class="w-8 h-8"></i></div>
                            <div><h3 class="text-xl md:text-2xl font-black">Toplam Tutar</h3><p class="text-xs md:text-sm opacity-80">Bakiyeniz: <?= number_format($currentBalance, 2, ',', '.') ?> ₺</p></div>
                        </div>
                        <div class="flex flex-col md:flex-row items-center gap-4 w-full md:w-auto">
                            <div class="text-3xl md:text-4xl font-black font-mono"><?= number_format($cartTotal, 0, ',', '.') ?> ₺</div>
                            <a href="profil.php" class="bg-white/20 hover:bg-white/30 text-white px-4 py-3 rounded-xl font-bold shadow-lg transition flex items-center gap-2 w-full md:w-auto justify-center"><i data-lucide="plus-circle" class="w-5 h-5"></i> Bakiye Ekle</a>
                            <form action="admin_islem.php" method="POST" onsubmit="return confirm('Alışverişi onayla?');" class="w-full md:w-auto">
                                <input type="hidden" name="islem" value="sepeti_onayla">
                                <button type="submit" class="bg-white text-green-600 px-8 py-3 rounded-xl font-bold shadow-lg hover:scale-105 transition flex items-center gap-2 w-full md:w-auto justify-center">SATIN AL <i data-lucide="check-circle" class="w-5 h-5"></i></button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="flex items-center justify-between mb-4 md:mb-6">
                   <h2 class="text-xl md:text-3xl font-black tracking-tighter <?= $tema['accent_text'] ?>"> <?= htmlspecialchars($pageTitle) ?> </h2>
                   <div class="flex items-center gap-3">
                       <div class="text-[10px] md:text-sm opacity-60 font-mono"><span id="visible-count">0</span> / <?= count($products) ?> Ürün</div>

                       <form method="GET" class="flex items-center gap-2" id="sortForm">
                           <?php if($activeCat) echo '<input type="hidden" name="cat" value="'.htmlspecialchars($activeCat).'">'; ?>
                           <?php if($mainCat) echo '<input type="hidden" name="main_cat" value="'.htmlspecialchars($mainCat).'">'; ?>
                           <?php if($sellerId) echo '<input type="hidden" name="seller_id" value="'.htmlspecialchars($sellerId).'">'; ?>
                           <div class="flex flex-col">
                               <label for="sort" class="text-[10px] md:text-sm opacity-90 <?= $tema['text'] ?>">Sırala:</label>
                               <span id="sortTopLabel" class="text-sm font-semibold mb-1 <?= $tema['text'] ?>"><?= htmlspecialchars($sortLabel ?? 'Yeni Gelenler') ?></span>
                               <select name="sort" id="sort" onchange="onSortChange(this)" class="bg-white/5 border <?= $tema['border'] ?> rounded-lg px-3 py-2 text-sm text-black focus:outline-none">
                                   <option value="" <?= empty($_GET['sort']) ? 'selected' : '' ?>>Yeni Gelenler</option>
                                   <option value="discount_desc" <?= (isset($_GET['sort']) && $_GET['sort'] === 'discount_desc') ? 'selected' : '' ?>>En Çok İndirim</option>
                                   <option value="price_desc" <?= (isset($_GET['sort']) && $_GET['sort'] === 'price_desc') ? 'selected' : '' ?>>En Yüksek Fiyat</option>
                                   <option value="price_asc" <?= (isset($_GET['sort']) && $_GET['sort'] === 'price_asc') ? 'selected' : '' ?>>En Düşük Fiyat</option>
                               </select>
                           </div>
                       </form>
                   </div>
                </div>

                <!-- Bildirimler -->
                <?php if(isset($_GET['success']) && $_GET['success'] == 'satin_alindi'): ?><div class="mb-6 bg-green-500/20 border border-green-500/50 text-green-600 p-4 rounded-xl flex items-center gap-3 font-bold animate-bounce"><i data-lucide="check-circle"></i> Siparişiniz başarıyla alındı!</div><?php endif; ?>
                <?php if(isset($_GET['error'])): ?><div class="mb-6 bg-red-500/20 border border-red-500/50 text-red-600 p-4 rounded-xl flex items-center gap-3 font-bold"><i data-lucide="alert-triangle"></i> <?php if($_GET['error'] == 'bakiye_yetersiz') echo "Yetersiz bakiye!"; elseif($_GET['error'] == 'stok_yetersiz') echo "Stok tükenmiş."; else echo "Hata oluştu."; ?></div><?php endif; ?>

                <!-- 🔥 YENİ: KAYDIRILABİLİR ÜRÜN LİSTESİ ALANI (SCROLLABLE CONTAINER) 🔥 -->
                <?php if(count($products) > 0): ?>
                    <!-- Kapsayıcı Kutu -->
                    <div class="bg-black/20 rounded-3xl p-4 border border-white/5 shadow-inner">
                        
                        <!-- Scroll Alanı (Yükseklik sınırlı ve dikey kaydırma açık) -->
                        <div class="overflow-y-auto max-h-[800px] pr-2 custom-scrollbar relative">
                            
                            <!-- Grid -->
                            <div id="product-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-6 pb-4">
                                <?php foreach($products as $index => $product): 
                                    $isFav = in_array($product['id'], $userFavorites);
                                    $inCart = in_array($product['id'], $userCart);
                                    $isOutOfStock = $product['stock'] <= 0;
                                    $img = htmlspecialchars($product['image']);
                                    $ext = pathinfo($img, PATHINFO_EXTENSION);
                                    $isMedia = !empty($img) && in_array(strtolower($ext), ['jpg','jpeg','png','gif','webp','mp4','webm']);
                                    $hasDiscount = ($product['old_price'] > $product['price']);
                                    $discountRate = $hasDiscount ? round((($product['old_price'] - $product['price']) / $product['old_price']) * 100) : 0;

                                    $qtyControl = ''; $deleteBtn = '';
                                    if ($activeCat == 'cart') {
                                        $qty = $product['cart_qty'] ?? 1;
                                        $stock = $product['stock'];
                                        $isMax = ($qty >= $stock);
                                        $qtyControl = '
                                        <div class="flex items-center justify-between bg-black/40 rounded-lg p-1 mb-2">
                                            <button onclick="updateQuantity('.$product['id'].', -1)" class="w-6 h-6 md:w-7 md:h-7 flex items-center justify-center rounded hover:bg-white/10 font-bold">-</button>
                                            <span class="text-xs md:text-sm font-bold">'.$qty.'</span>
                                            <button onclick="updateQuantity('.$product['id'].', 1)" '.($isMax?'disabled':'').' class="w-6 h-6 md:w-7 md:h-7 flex items-center justify-center rounded transition '.($isMax?'opacity-30 cursor-not-allowed bg-white/5':'bg-white/10 hover:bg-green-500 hover:text-white font-bold').'">+</button>
                                        </div>';
                                        $deleteBtn = '<button onclick="deleteFromCart('.$product['id'].')" class="absolute top-2 left-2 z-30 p-1.5 bg-red-500 text-white rounded-lg hover:bg-red-600 transition shadow-lg" title="Sepetten Sil"><i data-lucide="trash-2" class="w-3 h-3 md:w-4 md:h-4"></i></button>';
                                    }
                                ?>
                                    <div class="product-item group relative <?= $tema['card_bg'] ?> rounded-xl md:rounded-3xl overflow-hidden shadow-xl border <?= $tema['border'] ?> hover:-translate-y-1 transition duration-300 flex flex-col <?= $isOutOfStock ? 'opacity-75' : '' ?>">
                                        
                                        <?= $deleteBtn ?>

                                        <div class="absolute top-2 left-2 z-10 flex flex-col gap-1 items-start">
                                            <?php if($activeCat != 'cart'): ?>
                                                <span class="bg-black/50 backdrop-blur text-[8px] md:text-[10px] font-bold px-2 py-0.5 rounded-full text-white border border-white/10"><?= htmlspecialchars($product['category'] ?? 'Genel') ?></span>
                                            <?php endif; ?>
                                            <?php if($isOutOfStock): ?>
                                                <span class="bg-red-600 text-white text-[8px] md:text-[10px] font-bold px-2 py-0.5 rounded-full shadow-lg animate-pulse">TÜKENDİ</span>
                                            <?php elseif($hasDiscount): ?>
                                                <span class="bg-red-600 text-white text-[8px] md:text-[10px] font-bold px-2 py-0.5 rounded-full shadow-lg flex items-center gap-1 animate-pulse"><i data-lucide="percent" class="w-2 h-2"></i> %<?= $discountRate ?> İndirim</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="absolute top-2 right-2 z-20 flex flex-col gap-1.5">
                                            
                                            <!-- Favori Butonu -->
                                            <button onclick="toggleFavorite(<?= $product['id'] ?>, this)" class="p-1.5 md:p-2 rounded-full bg-black/40 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/fav shadow-sm"><i data-lucide="heart" class="w-3.5 h-3.5 md:w-4 md:h-4 transition-colors duration-300 <?= $isFav ? 'text-red-500 fill-red-500' : 'text-white group-hover/fav:text-red-400' ?>"></i></button>
                                            
                                            <!-- DÜZELTİLEN SEPET BUTONU -->
                                            <?php if(!$isOutOfStock && $activeCat != 'cart'): ?>
                                                <button onclick="toggleCart(<?= $product['id'] ?>, this)" 
                                                        data-action="<?= $inCart ? 'remove' : 'add' ?>"
                                                        class="p-1.5 md:p-2 rounded-full bg-black/40 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/cart shadow-sm"
                                                        title="<?= $inCart ? 'Sepetten Çıkar' : 'Sepete Ekle' ?>">
                                                    <i data-lucide="shopping-cart" class="w-3.5 h-3.5 md:w-4 md:h-4 transition-colors duration-300 <?= $inCart ? 'text-green-500 fill-green-500' : 'text-white group-hover/cart:text-green-400' ?>"></i>
                                                </button>
                                            <?php endif; ?>

                                        </div>
                                        
                                        <div class="w-full aspect-square bg-black/20 overflow-hidden relative flex items-center justify-center">
                                            <?php if($isMedia): ?>
                                                <?php if(in_array($ext, ['mp4','webm'])): ?>
                                                    <video src="<?= $img ?>" class="w-full h-full object-cover" muted loop onmouseover="this.play()" onmouseout="this.pause()"></video>
                                                <?php else: ?>
                                                    <img src="<?= $img ?>" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" onerror="this.onerror=null; this.src='https://placehold.co/400x400?text=Resim+Yok';">
                                                <?php endif; ?>
                                            <?php elseif(!empty($img)): ?>
                                                <span class="text-4xl md:text-6xl"><?= $img ?></span>
                                            <?php else: ?>
                                                <i data-lucide="image-off" class="w-12 h-12 opacity-20"></i>
                                            <?php endif; ?>
                                            <a href="urun_detay.php?id=<?= $product['id'] ?>" class="absolute inset-0 z-0"></a>
                                        </div>
                                        
                                        <div class="p-3 flex flex-col flex-grow">
                                            <h3 class="font-bold text-xs md:text-sm leading-snug mb-1 line-clamp-1 <?= $isOutOfStock ? 'line-through opacity-50' : '' ?>"><?= htmlspecialchars($product['name']) ?></h3>
                                            
                                            <?= $qtyControl ?>

                                            <div class="mt-auto flex items-center justify-between pt-2 border-t <?= $tema['border'] ?> border-dashed">
                                                <div class="flex flex-col">
                                                    <?php if($hasDiscount): ?><span class="text-[8px] md:text-[10px] opacity-50 line-through"><?= number_format($product['old_price'], 0, ',', '.') ?></span><?php else: ?><span class="text-[8px] md:text-[10px] opacity-50 uppercase font-bold">Fiyat</span><?php endif; ?>
                                                    <span class="text-base md:text-lg font-black <?= $hasDiscount ? 'text-green-400' : $tema['accent_text'] ?>"><?= number_format($product['price'], 0, ',', '.') ?> ₺</span>
                                                </div>
                                                <a href="urun_detay.php?id=<?= $product['id'] ?>" class="p-1.5 md:p-2 rounded-xl bg-white/5 hover:bg-white/10 transition border border-white/5"><i data-lucide="arrow-right" class="w-3.5 h-3.5 md:w-4 md:h-4"></i></a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Daha Fazla Göster Butonu (Scroll İçinde Sabit) -->
                            <div class="mt-4 text-center sticky bottom-0 z-30 pb-2">
                                <button id="loadMoreBtn" onclick="loadMoreProducts()" class="px-8 py-3 rounded-full font-black text-sm text-white shadow-xl hover:scale-105 transition <?= $tema['primary'] ?>/90 backdrop-blur-md border border-white/20">
                                    DAHA FAZLA GÖSTER <i data-lucide="chevron-down" class="inline w-4 h-4 ml-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-32 opacity-50 border-2 border-dashed <?= $tema['border'] ?> rounded-3xl"><i data-lucide="package-open" class="w-16 h-16 mx-auto mb-4 opacity-50"></i><h3 class="text-xl font-bold">Bu kategoride ürün bulunamadı.</h3></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <button id="backToTop" onclick="scrollToTop()" class="fixed bottom-6 right-6 p-3 rounded-full shadow-xl z-40 transition-all duration-300 transform hover:scale-110 hidden <?= $tema['primary'] ?> text-white"><i data-lucide="arrow-up"></i></button>

    <?php include 'footer.php'; ?>

    <script>
        lucide.createIcons();
        const currentUserId = <?= json_encode($currentUser['user_id'] ?? 0) ?>;
        
        function toggleFavorite(productId, btn) {
            if (currentUserId == 0) { window.location.href = 'giris.php'; return; }
            const icon = btn.querySelector('svg');
            const formData = new FormData(); formData.append('product_id', productId);
            if(icon) { icon.classList.add('animate-heart'); setTimeout(() => icon.classList.remove('animate-heart'), 300); }
            fetch('api_favorites.php', { method: 'POST', body: formData }).then(res => res.json()).then(data => {
                if(icon) {
                    if(data.status === 'added') { icon.classList.add('fill-red-500', 'text-red-500'); icon.classList.remove('text-white'); updateFavBadge(1); } 
                    else { icon.classList.remove('fill-red-500', 'text-red-500'); icon.classList.add('text-white'); updateFavBadge(-1); if(window.location.search.includes('cat=favorites')) { btn.closest('.product-item').style.display = 'none'; } }
                }
            });
        }

        // --- GÜNCELLENMİŞ TOGGLE CART FONKSİYONU ---
        function toggleCart(productId, btn) {
            if (currentUserId == 0) { window.location.href = 'giris.php'; return; }
            
            // 1. Durumu 'data-action'dan oku (HTML'de tanımladık)
            const action = btn.getAttribute('data-action');
            const islem = (action === 'remove') ? 'sepet_sil' : 'sepet_ekle_cikar';
            const icon = btn.querySelector('svg');

            const formData = new FormData(); 
            formData.append('islem', islem); 
            formData.append('product_id', productId);
            
            // Butona çift tıklamayı önlemek için pasif yap
            btn.disabled = true;
            btn.style.opacity = '0.5';

            fetch('admin_islem.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                // İşlem bitince butonu tekrar aktif et
                btn.disabled = false;
                btn.style.opacity = '1';

                if(icon) {
                    // EKLENDİYSE
                    if (data.status === 'added') { 
                        icon.classList.add('fill-green-500', 'text-green-500'); 
                        icon.classList.remove('text-white'); 
                        btn.setAttribute('data-action', 'remove'); // Durumu güncelle
                        btn.title = 'Sepetten Çıkar';
                        updateCartBadge(1); 
                    } 
                    // SİLİNDİYSE
                    else if (data.status === 'deleted' || data.status === 'removed') { 
                        icon.classList.remove('fill-green-500', 'text-green-500'); 
                        icon.classList.add('text-white'); 
                        btn.setAttribute('data-action', 'add'); // Durumu güncelle
                        btn.title = 'Sepete Ekle';
                        updateCartBadge(-1); 
                        if(window.location.search.includes('cat=cart')) location.reload(); 
                    }
                }
            })
            .catch(err => {
                console.error('Hata:', err);
                btn.disabled = false;
                btn.style.opacity = '1';
            });
        }
        // ---------------------------------------------

        function updateQuantity(productId, change) { const formData = new FormData(); formData.append('islem', 'sepet_guncelle'); formData.append('product_id', productId); formData.append('change', change); fetch('admin_islem.php', { method: 'POST', body: formData }).then(res => res.json()).then(data => { if (data.status === 'success' || data.status === 'deleted') { location.reload(); } else if (data.status === 'error') { alert(data.message); } }); }
        function deleteFromCart(productId) { if(!confirm('Silmek istiyor musunuz?')) return; const formData = new FormData(); formData.append('islem', 'sepet_sil'); formData.append('product_id', productId); fetch('admin_islem.php', { method: 'POST', body: formData }).then(res => res.json()).then(data => { location.reload(); }); }
        function updateCartBadge(change) { const badge = document.getElementById('nav-cart-badge'); const icon = document.getElementById('nav-cart-icon'); if(badge) { let count = parseInt(badge.innerText) || 0; count += change; if (count < 0) count = 0; badge.innerText = count; if(count > 0) { badge.classList.remove('hidden'); if(icon) { icon.classList.add('fill-green-500', 'text-green-500'); icon.classList.remove('text-white'); } } else { badge.classList.add('hidden'); if(icon) { icon.classList.remove('fill-green-500', 'text-green-500'); icon.classList.add('text-white'); } } } }
        function updateFavBadge(change) { const badge = document.getElementById('nav-fav-badge'); if(badge) { let count = parseInt(badge.innerText) || 0; count += change; if (count < 0) count = 0; badge.innerText = count; if(count > 0) { badge.classList.remove('hidden'); } else { badge.classList.add('hidden'); } } }
        const backToTopBtn = document.getElementById('backToTop'); window.addEventListener('scroll', () => { if (window.scrollY > 300) { backToTopBtn.classList.remove('hidden'); backToTopBtn.classList.add('flex'); } else { backToTopBtn.classList.add('hidden'); backToTopBtn.classList.remove('flex'); } }); function scrollToTop() { window.scrollTo({ top: 0, behavior: 'smooth' }); }
        
        let visibleCount = 8; 
        const items = document.querySelectorAll('#product-grid .product-item'); // Sadece ana ızgaradaki ürünleri seç
        const loadBtn = document.getElementById('loadMoreBtn'); 
        const countDisplay = document.getElementById('visible-count'); 
        
        function updateVisibility() { 
            items.forEach((item, index) => { 
                if(index < visibleCount) item.style.display = 'flex'; 
                else item.style.display = 'none'; 
            }); 
            if(countDisplay) countDisplay.innerText = Math.min(visibleCount, items.length); 
            if(visibleCount >= items.length && loadBtn) loadBtn.classList.add('hidden'); 
            else if(loadBtn) loadBtn.classList.remove('hidden'); 
        } 
        
        function loadMoreProducts() { 
            visibleCount += 8; 
            updateVisibility(); 
        } 

        if(items.length > 0) updateVisibility();
        
        // Arama Fonksiyonları
        function filterItems(term) {
            items.forEach(item => { 
                const text = item.innerText.toLowerCase(); 
                if (text.includes(term)) item.style.display = 'flex'; 
                else item.style.display = 'none'; 
            });
        }

        const desktopSearch = document.getElementById('desktopSearch');
        if(desktopSearch) {
            desktopSearch.addEventListener('input', function(e) { 
                const term = e.target.value.toLowerCase(); 
                filterItems(term);
            });
        }

        const mobileSearch = document.getElementById('mobileSearch');
        if(mobileSearch) {
            mobileSearch.addEventListener('input', function(e) { 
                const term = e.target.value.toLowerCase(); 
                filterItems(term);
            });
        }

        /* Utility: manual carousel scroll function (used by ok butonları) */
        function scrollCarousel(id, dir){
            try{
                const el = document.getElementById(id);
                if(!el) return;
                const distance = Math.max(Math.round(el.clientWidth * 0.8), 200);
                el.scrollBy({ left: dir * distance, behavior: 'smooth' });
            }catch(e){ console.error('scrollCarousel error', e); }
        }

        /* Update visible sort label and submit the form */
        function onSortChange(sel){
            try{
                const label = document.getElementById('sortTopLabel');
                if(label) label.innerText = sel.options[sel.selectedIndex].text;
            }catch(e){}
            // submit the form (keeps other hidden inputs)
            sel.form.submit();
        }

        // Ensure the select shows the currently selected value inside the box on load
        document.addEventListener('DOMContentLoaded', function(){
            try{
                var sel = document.getElementById('sort');
                if(!sel) return;
                // set value from server-side (falls back to empty)
                sel.value = '<?= isset($sort) ? htmlspecialchars($sort, ENT_QUOTES) : '' ?>';
                // Update the visible label too
                var lbl = document.getElementById('sortTopLabel');
                if(lbl) lbl.innerText = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : '';
                // Force the select text color so selected value is readable
                sel.style.color = '#0f172a';
            }catch(e){ console.error(e); }
        });

        /* Carousel scrollbar sync (for top favorites / top cart horizontal lists) */
        (function(){
            function initCarouselScrollbar(id){
                const container = document.getElementById(id);
                const thumb = document.querySelector('.thumb[data-target="'+id+'"]');
                if(!container || !thumb) return;
                const track = thumb.parentElement;

                function refresh(){
                    const cw = container.clientWidth;
                    const sw = container.scrollWidth;
                    const trackW = track.clientWidth;
                    const ratio = sw > 0 ? cw / sw : 1;
                    const thumbW = Math.max(Math.round(trackW * ratio), 24);
                    thumb.style.width = thumbW + 'px';
                    const maxScroll = Math.max(0, sw - cw);
                    const pct = maxScroll > 0 ? (container.scrollLeft / maxScroll) : 0;
                    const left = Math.round((trackW - thumbW) * pct);
                    thumb.style.left = left + 'px';
                }

                // update on scroll/resize
                container.addEventListener('scroll', refresh);
                window.addEventListener('resize', refresh);

                // clickable track
                track.addEventListener('click', function(e){
                    if(e.target === thumb) return;
                    const rect = track.getBoundingClientRect();
                    const clickX = e.clientX - rect.left;
                    const trackW = track.clientWidth;
                    const thumbW = thumb.clientWidth;
                    const pct = Math.max(0, Math.min(1, (clickX - thumbW/2) / (trackW - thumbW)));
                    container.scrollLeft = pct * (container.scrollWidth - container.clientWidth);
                });

                // drag support (mouse)
                let dragging = false, startX = 0, startLeft = 0;
                thumb.addEventListener('mousedown', function(e){ dragging = true; startX = e.clientX; startLeft = parseFloat(thumb.style.left) || 0; document.body.style.userSelect = 'none'; });
                window.addEventListener('mousemove', function(e){ if(!dragging) return; const dx = e.clientX - startX; const trackW = track.clientWidth; const thumbW = thumb.clientWidth; let newLeft = startLeft + dx; newLeft = Math.max(0, Math.min(trackW - thumbW, newLeft)); thumb.style.left = newLeft + 'px'; const pct = (trackW - thumbW) > 0 ? newLeft / (trackW - thumbW) : 0; container.scrollLeft = pct * (container.scrollWidth - container.clientWidth); });
                window.addEventListener('mouseup', function(){ if(dragging){ dragging = false; document.body.style.userSelect = ''; } });

                // touch support for thumb
                thumb.addEventListener('touchstart', function(e){ startX = e.touches[0].clientX; startLeft = parseFloat(thumb.style.left) || 0; dragging = true; }, {passive:true});
                window.addEventListener('touchmove', function(e){ if(!dragging) return; const dx = e.touches[0].clientX - startX; const trackW = track.clientWidth; const thumbW = thumb.clientWidth; let newLeft = startLeft + dx; newLeft = Math.max(0, Math.min(trackW - thumbW, newLeft)); thumb.style.left = newLeft + 'px'; const pct = (trackW - thumbW) > 0 ? newLeft / (trackW - thumbW) : 0; container.scrollLeft = pct * (container.scrollWidth - container.clientWidth); }, {passive:true});
                window.addEventListener('touchend', function(){ if(dragging) { dragging = false; } });

                // initial refresh
                setTimeout(refresh, 50);
            }

            ['carousel-fav','carousel-cart'].forEach(initCarouselScrollbar);
        })();
    </script>
</body>
</html>