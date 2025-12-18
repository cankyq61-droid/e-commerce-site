<?php
include 'baglanti.php';

// ID Kontrolü
if (!isset($_GET['id']) || empty($_GET['id'])) { header("Location: index.php"); exit; }
$productId = $_GET['id'];

// Oturum Bilgisi
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;
$currentUserId = $currentUser['user_id'] ?? 0;

// Tema ve Linkler
$tema = getActiveTheme($db, $THEMES);
$footerLinks = getFooterLinks($db); 
$socialLinks = getSocialMediaLinks($db);
$settingsQuery = $db->query("SELECT * FROM settings"); 
$settings = []; 
while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) { $settings[$row['setting_key']] = $row['setting_value']; }

// Ürün Bilgilerini Çek
$sql = "SELECT p.*, u.full_name as seller_name, u.username as seller_username, u.phone as seller_phone, u.email as seller_email 
        FROM products p 
        JOIN users u ON p.owner_id = u.id 
        WHERE p.id = ?";
$stmt = $db->prepare($sql); 
$stmt->execute([$productId]); 
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) { die("Ürün bulunamadı."); }

// --- KULLANICI SEPET VE FAVORİ BİLGİLERİ ---
$userFavorites = [];
$userCart = [];
if ($currentUser) {
    $favQuery = $db->prepare("SELECT product_id FROM favorites WHERE user_id = ?");
    $favQuery->execute([$currentUserId]);
    $userFavorites = $favQuery->fetchAll(PDO::FETCH_COLUMN); 
    
    $cartQuery = $db->prepare("SELECT product_id FROM cart WHERE user_id = ?");
    $cartQuery->execute([$currentUserId]);
    $userCart = $cartQuery->fetchAll(PDO::FETCH_COLUMN);
}

// --- BENZER ÜRÜNLERİ ÇEK ---
$similarSql = "SELECT * FROM products WHERE category = ? AND id != ? ORDER BY RAND() LIMIT 10";
$stmtSim = $db->prepare($similarSql);
$stmtSim->execute([$product['category'], $productId]);
$similarProducts = $stmtSim->fetchAll(PDO::FETCH_ASSOC);

// --- ÜRÜN KARTI FONKSİYONU ---
function renderProductCard($p, $userFavorites, $userCart, $tema) {
    $isFav = in_array($p['id'], $userFavorites);
    $inCart = in_array($p['id'], $userCart);
    $isOutOfStock = $p['stock'] <= 0;
    $img = htmlspecialchars($p['image']);
    $ext = pathinfo($img, PATHINFO_EXTENSION);
    $isMedia = !empty($img) && in_array(strtolower($ext), ['jpg','jpeg','png','gif','webp','mp4','webm']);
    $hasDiscount = ($p['old_price'] > $p['price']);
    $discountRate = $hasDiscount ? round((($p['old_price'] - $p['price']) / $p['old_price']) * 100) : 0;
    
    $wrapperClass = "product-item group relative " . $tema['card_bg'] . " rounded-xl md:rounded-3xl overflow-hidden shadow-xl border " . $tema['border'] . " hover:-translate-y-1 transition duration-300 flex flex-col min-w-[160px] md:min-w-[220px] max-w-[220px] " . ($isOutOfStock ? 'opacity-75' : '');
    
    $buttons = '';
    $buttons .= '<button onclick="toggleFavorite('.$p['id'].', this)" class="p-1.5 md:p-2 rounded-full bg-black/40 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/fav shadow-sm"><i data-lucide="heart" class="w-3.5 h-3.5 md:w-4 md:h-4 transition-colors duration-300 '.($isFav ? 'text-red-500 fill-red-500' : 'text-white group-hover/fav:text-red-400').'"></i></button>';

    if(!$isOutOfStock) {
        $buttons .= '<button onclick="toggleCart('.$p['id'].', this)" data-action="'.($inCart ? 'remove' : 'add').'" class="p-1.5 md:p-2 rounded-full bg-black/40 backdrop-blur-sm border border-white/10 hover:bg-white/20 transition group/cart shadow-sm mt-1.5"><i data-lucide="shopping-cart" class="w-3.5 h-3.5 md:w-4 md:h-4 transition-colors duration-300 '.($inCart ? 'text-green-500 fill-green-500' : 'text-white group-hover/cart:text-green-400').'"></i></button>';
    }

    $imageHtml = '';
    if($isMedia) {
        if(in_array($ext, ['mp4','webm'])) {
            $imageHtml = '<video src="'.$img.'" class="w-full h-full object-cover" muted loop onmouseover="this.play()" onmouseout="this.pause()"></video>';
        } else {
            // BURADA DA UFAK DÜZELTME YAPILABİLİR AMA KARTLAR ZATEN ASPECT RATIO KULLANIYOR
            $imageHtml = '<img src="'.$img.'" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" onerror="this.onerror=null; this.src=\'https://placehold.co/400x400?text=Resim+Yok\';">';
        }
    } else {
        $imageHtml = (!empty($img)) ? '<span class="text-4xl md:text-6xl">'.$img.'</span>' : '<i data-lucide="image-off" class="w-12 h-12 opacity-20"></i>';
    }

    $priceHtml = '
    <div class="mt-auto flex items-center justify-between pt-2 border-t '.$tema['border'].' border-dashed">
        <div class="flex flex-col">
            '.($hasDiscount ? '<span class="text-[8px] md:text-[10px] opacity-50 line-through">'.number_format($p['old_price'], 0, ',', '.').'</span>' : '<span class="text-[8px] md:text-[10px] opacity-50 uppercase font-bold">Fiyat</span>').'
            <span class="text-base md:text-lg font-black '.($hasDiscount ? 'text-green-400' : $tema['accent_text']).'">'.number_format($p['price'], 0, ',', '.').' ₺</span>
        </div>
        <a href="urun_detay.php?id='.$p['id'].'" class="p-1.5 md:p-2 rounded-xl bg-white/5 hover:bg-white/10 transition border border-white/5"><i data-lucide="arrow-right" class="w-3.5 h-3.5 md:w-4 md:h-4"></i></a>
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
            <span class="bg-black/50 backdrop-blur text-[8px] md:text-[10px] font-bold px-2 py-0.5 rounded-full text-white border border-white/10">'.htmlspecialchars($p['category'] ?? 'Genel').'</span>
            '.$badgeHtml.'
        </div>
        <div class="absolute top-2 right-2 z-20 flex flex-col">
            '.$buttons.'
        </div>
        <div class="w-full aspect-square bg-black/20 overflow-hidden relative flex items-center justify-center">
            '.$imageHtml.'
            <a href="urun_detay.php?id='.$p['id'].'" class="absolute inset-0 z-0"></a>
        </div>
        <div class="p-3 flex flex-col flex-grow">
            <h3 class="font-bold text-xs md:text-sm leading-snug mb-1 line-clamp-1 '.($isOutOfStock ? 'line-through opacity-50' : '').'">'.htmlspecialchars($p['name']).'</h3>
            '.$priceHtml.'
        </div>
    </div>';
}

// --- YORUM VE PUAN İŞLEMLERİ ---
$avgQuery = $db->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM product_reviews WHERE product_id = ?");
$avgQuery->execute([$productId]);
$reviewStats = $avgQuery->fetch(PDO::FETCH_ASSOC);
$averageRating = $reviewStats['avg_rating'] ? number_format($reviewStats['avg_rating'], 1) : 0;
$totalReviews = $reviewStats['total_reviews'];

$canReview = false;
$cannotReviewReason = "";

if ($currentUser) {
    $orderCheck = $db->prepare("SELECT id FROM orders WHERE user_id = ? AND product_name = ?");
    $orderCheck->execute([$currentUserId, $product['name']]);
    $hasPurchased = $orderCheck->rowCount() > 0;

    $reviewCheck = $db->prepare("SELECT id FROM product_reviews WHERE user_id = ? AND product_id = ?");
    $reviewCheck->execute([$currentUserId, $productId]);
    $hasReviewed = $reviewCheck->rowCount() > 0;

    if ($hasPurchased && !$hasReviewed) {
        $canReview = true;
    } elseif (!$hasPurchased) {
        $cannotReviewReason = "Değerlendirme yapmak için bu ürünü satın almalısınız.";
    } elseif ($hasReviewed) {
        $cannotReviewReason = "Bu ürün için zaten değerlendirme yaptınız.";
    }
} else {
    $cannotReviewReason = "Değerlendirme yapmak için giriş yapmalısınız.";
}

$reviewsQuery = $db->prepare("SELECT r.*, u.username, u.full_name FROM product_reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC");
$reviewsQuery->execute([$productId]);
$reviews = $reviewsQuery->fetchAll(PDO::FETCH_ASSOC);

// --- İNDİRİM VE FİYAT ---
$hasDiscount = ($product['old_price'] > $product['price']);
$discountRate = 0;
$discountAmount = 0;
if($hasDiscount) {
    $discountAmount = $product['old_price'] - $product['price'];
    $discountRate = round(($discountAmount / $product['old_price']) * 100);
}

// --- FAVORİ VE SEPET DURUMU ---
$isFav = false; 
$inCart = false;
if ($currentUser) {
    $isFav = in_array($productId, $userFavorites);
    $inCart = in_array($productId, $userCart);
}

// --- MEDYA VE STOK ---
$isOutOfStock = $product['stock'] <= 0;
$img = htmlspecialchars($product['image']);
$ext = pathinfo($img, PATHINFO_EXTENSION);
$isMedia = !empty($img) && in_array(strtolower($ext), ['jpg','jpeg','png','gif','webp','mp4','webm']);

// --- İLETİŞİM ---
$rawPhone = $product['seller_phone'] ?? '';
$cleanPhone = preg_replace('/\D/', '', $rawPhone);
if (substr($cleanPhone, 0, 1) === '0') $cleanPhone = '90' . substr($cleanPhone, 1);
$whatsappLink = "#";
if (strlen($cleanPhone) > 9) { 
    $waMsg = urlencode("Merhaba, \"{$product['name']}\" ürünü hakkında bilgi almak istiyorum."); 
    $whatsappLink = "https://wa.me/$cleanPhone?text=$waMsg"; 
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        @keyframes heart-pop { 0% { transform: scale(1); } 50% { transform: scale(1.3); } 100% { transform: scale(1); } }
        .animate-heart { animation: heart-pop 0.3s ease-in-out; }
        .rating-star:hover, .rating-star.active { fill: #fbbf24; color: #fbbf24; }
        .cursor-zoom-in { cursor: zoom-in; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <nav class="sticky top-0 z-40 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md">
        <div class="container mx-auto px-4 h-16 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2 group opacity-80 hover:opacity-100 transition">
                <div class="p-1.5 rounded-lg bg-white/10 group-hover:bg-white/20"><i data-lucide="arrow-left" class="w-5 h-5"></i></div>
                <span class="font-bold hidden md:inline">Geri Dön</span>
            </a>
            <span class="text-lg font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">Neon<span class="<?= $tema['text'] ?>">Pazar</span></span>
            <div class="w-20"></div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8 flex-grow">
        
        <?php if(isset($_GET['success'])): ?>
            <div class="bg-green-500/20 border border-green-500 text-green-400 p-4 rounded-xl mb-6 flex items-center gap-3">
                <i data-lucide="check-circle"></i>
                <?php 
                    if($_GET['success'] == 'yorum_eklendi') echo "Değerlendirmeniz başarıyla eklendi!";
                    elseif($_GET['success'] == 'sikayet_edildi') echo "Ürün incelenmek üzere bildirildi. Teşekkürler.";
                    elseif($_GET['success'] == 'yorum_bildirildi') echo "Yorum incelenmek üzere bildirildi. Teşekkürler.";
                ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['error'])): ?>
            <div class="bg-red-500/20 border border-red-500 text-red-400 p-4 rounded-xl mb-6 flex items-center gap-3">
                <i data-lucide="alert-triangle"></i> 
                <?php 
                    if($_GET['error']=='satin_alinmamis') echo "Bu ürünü değerlendirmek için satın almış olmanız gerekmektedir.";
                    elseif($_GET['error']=='zaten_yorum_yapildi') echo "Bu ürüne zaten yorum yaptınız.";
                    elseif($_GET['error']=='yasakli_icerik') echo "İçeriğiniz uygunsuz ifadeler barındırıyor.";
                    else echo "Bir hata oluştu.";
                ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-start mb-16">
            
            <!-- 
                ====================================================================
                🔥 DÜZELTME 1: STANDART GÖRSEL KUTUSU
                ====================================================================
                Resimler artık w-fit değil, w-full ve h-[500px] (sabit yükseklik)
                olacak. 'object-contain' ile resim kesilmeden kutuya sığacak.
            -->
            <div class="relative rounded-3xl overflow-hidden border <?= $tema['border'] ?> bg-black/20 shadow-2xl group w-full h-[400px] md:h-[500px] mx-auto flex items-center justify-center p-4">
                <?php if ($isMedia): ?>
                    <?php if (in_array($ext, ['mp4', 'webm'])): ?>
                        <video src="<?= $img ?>" class="w-full h-full object-contain" controls autoplay loop muted></video>
                    <?php else: ?>
                        <!-- GÖRSEL -->
                        <div class="relative group cursor-zoom-in w-full h-full flex items-center justify-center" onclick="openModal('<?= $img ?>')">
                            <!-- 'object-contain' buradaki sihirli koddur -->
                            <img src="<?= $img ?>" class="w-full h-full object-contain transition duration-700 group-hover:scale-105" onerror="this.onerror=null; this.src='https://placehold.co/500x500?text=Resim+Yok';">
                            <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition flex items-center justify-center opacity-0 group-hover:opacity-100">
                                <i data-lucide="maximize-2" class="text-white w-10 h-10 drop-shadow-lg"></i>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-9xl animate-bounce drop-shadow-2xl"><?= $img ?></div>
                <?php endif; ?>
                
                <?php if($isOutOfStock): ?>
                    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-10 pointer-events-none">
                        <span class="bg-red-600 text-white px-8 py-3 rounded-full font-black text-2xl transform -rotate-12 shadow-2xl border-4 border-white tracking-widest">TÜKENDİ</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- BİLGİLER -->
            <div class="flex flex-col gap-6 sticky top-24">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="bg-blue-500/20 text-blue-300 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border border-blue-500/30"><?= htmlspecialchars($product['category']) ?></span>
                        <?php if($hasDiscount): ?>
                            <span class="bg-red-500/20 text-red-400 px-3 py-1 rounded-full text-xs font-bold uppercase border border-red-500/30 flex items-center gap-1 animate-pulse">
                                <i data-lucide="percent" class="w-3 h-3"></i> %<?= $discountRate ?> Fırsat
                            </span>
                        <?php endif; ?>
                        
                        <a href="#reviews" class="bg-yellow-500/20 text-yellow-400 px-3 py-1 rounded-full text-xs font-bold uppercase border border-yellow-500/30 flex items-center gap-1 hover:bg-yellow-500/30 transition">
                            <i data-lucide="star" class="w-3 h-3 fill-yellow-500"></i> <?= $averageRating ?> (<?= $totalReviews ?>)
                        </a>
                        
                        <?php if(!$isOutOfStock): ?><span class="bg-green-500/20 text-green-400 px-3 py-1 rounded-full text-xs font-bold uppercase border border-green-500/30 flex items-center gap-1"><i data-lucide="box" class="w-3 h-3"></i> Stok: <?= $product['stock'] ?></span><?php endif; ?>
                    </div>
                    
                    <h1 class="text-3xl md:text-5xl font-black leading-tight mb-4"><?= htmlspecialchars($product['name']) ?></h1>
                    
                    <div class="flex flex-col">
                        <?php if($hasDiscount): ?>
                            <div class="flex items-center gap-3">
                                <span class="text-xl text-gray-500 line-through decoration-red-500 decoration-2"><?= number_format($product['old_price'], 0, ',', '.') ?> ₺</span>
                                <span class="text-sm font-bold text-green-500 bg-green-500/10 px-2 py-1 rounded">Kazancınız: <?= number_format($discountAmount, 0, ',', '.') ?> ₺</span>
                            </div>
                        <?php endif; ?>
                        <div class="text-4xl md:text-5xl font-mono font-black <?= $tema['accent_text'] ?>"><?= number_format($product['price'], 0, ',', '.') ?> ₺</div>
                    </div>
                </div>

                <div class="prose prose-invert max-w-none text-sm md:text-base opacity-80 leading-relaxed bg-black/10 p-6 rounded-2xl border <?= $tema['border'] ?>"><?= nl2br(htmlspecialchars($product['description'])) ?></div>

                <div class="grid grid-cols-2 gap-4 mt-auto">
                    <?php if(!$isOutOfStock): ?>
                        <button onclick="toggleCart(<?= $product['id'] ?>, this)" class="col-span-2 md:col-span-1 bg-white text-black hover:bg-gray-200 py-4 rounded-xl font-black flex items-center justify-center gap-2 transition shadow-lg group transform hover:scale-[1.02]">
                            <i data-lucide="shopping-cart" class="w-5 h-5 group-hover:scale-110 transition"></i> 
                            <span class="cart-text"><?= $inCart ? 'SEPETTEN ÇIKAR' : 'SEPETE EKLE' ?></span>
                        </button>
                    <?php else: ?>
                        <button disabled class="col-span-2 md:col-span-1 bg-gray-700 text-gray-400 py-4 rounded-xl font-black cursor-not-allowed flex items-center justify-center gap-2"><i data-lucide="slash" class="w-5 h-5"></i> STOKTA YOK</button>
                    <?php endif; ?>
                    
                    <button onclick="toggleFavorite(<?= $product['id'] ?>, this)" class="col-span-2 md:col-span-1 border border-white/20 hover:bg-white/10 py-4 rounded-xl font-bold flex items-center justify-center gap-2 transition group">
                        <i data-lucide="heart" class="<?= $isFav ? 'fill-red-500 text-red-500' : 'text-white' ?> w-5 h-5 group-hover:scale-110 transition"></i> 
                        <span class="fav-text"><?= $isFav ? 'FAVORİLERDE' : 'FAVORİYE EKLE' ?></span>
                    </button>
                </div>

                <div class="pt-6 border-t <?= $tema['border'] ?>">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full <?= $tema['primary'] ?> flex items-center justify-center font-bold text-xl text-white shadow-lg"><?= strtoupper(substr($product['seller_username'], 0, 1)) ?></div>
                            <div><div class="font-bold text-lg"><?= htmlspecialchars($product['seller_name'] ?: $product['seller_username']) ?></div><div class="text-xs opacity-50">Onaylı Satıcı</div></div>
                        </div>
                        <a href="index.php?seller_id=<?= $product['owner_id'] ?>" class="text-xs font-bold hover:underline flex items-center gap-1">Mağazayı Gör <i data-lucide="arrow-right" class="w-3 h-3"></i></a>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <?php 
                            $isOwnProduct = ($currentUser && $product['owner_id'] == $currentUserId);
                            $chatHref = ($currentUser) ? "chat.php?user_id={$product['owner_id']}&product_id={$product['id']}" : "giris.php";
                            $chatText = ($currentUser) ? "Sohbet Başlat" : "Giriş Yap & Mesaj At";
                        ?>
                        <?php if(!$isOwnProduct): ?>
                        <a href="<?= $chatHref ?>" class="bg-blue-600 hover:bg-blue-500 text-white py-3 rounded-xl font-bold text-center flex items-center justify-center gap-2 text-sm transition shadow-lg transform hover:scale-[1.02]"><i data-lucide="message-circle" class="w-4 h-4"></i> <?= $chatText ?></a>
                        <?php else: ?>
                        <div class="bg-gray-700 text-gray-400 py-3 rounded-xl font-bold text-center flex items-center justify-center gap-2 text-sm cursor-default"><i data-lucide="user" class="w-4 h-4"></i> Sizin Ürününüz</div>
                        <?php endif; ?>
                        
                        <?php if($whatsappLink !== "#"): ?>
                        <a href="<?= $whatsappLink ?>" target="_blank" class="bg-green-600 hover:bg-green-500 text-white py-3 rounded-xl font-bold text-center flex items-center justify-center gap-2 text-sm transition shadow-lg transform hover:scale-[1.02]"><i data-lucide="phone" class="w-4 h-4"></i> WhatsApp</a>
                        <?php else: ?>
                        <div class="bg-gray-700 text-gray-400 py-3 rounded-xl font-bold text-center flex items-center justify-center gap-2 text-sm cursor-default opacity-50"><i data-lucide="phone-off" class="w-4 h-4"></i> No Yok</div>
                        <?php endif; ?>
                    </div>

                    <form action="admin_islem.php" method="POST" onsubmit="return confirm('Bu ürünü şikayet etmek istediğinize emin misiniz?\n(Gereksiz şikayetler hesabınızın kısıtlanmasına neden olabilir.)');">
                        <input type="hidden" name="islem" value="urun_sikayet_et">
                        <input type="hidden" name="product_id" value="<?= $productId ?>">
                        <button type="submit" class="w-full text-xs font-bold text-red-400 hover:text-red-300 hover:bg-red-500/10 py-2 rounded-lg transition flex items-center justify-center gap-2">
                            <i data-lucide="flag" class="w-3 h-3"></i> Uygunsuz Ürün / İçerik Bildir
                        </button>
                    </form>

                </div>
            </div>
        </div>

        <?php if(count($similarProducts) > 0): ?>
        <div class="mb-20 mt-12 max-w-7xl mx-auto">
            <div class="flex items-center gap-3 mb-6 border-b border-white/10 pb-4">
                <div class="p-2 rounded-lg bg-indigo-500/20 text-indigo-400">
                    <i data-lucide="layers" class="w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-2xl font-black tracking-tighter">Benzer Ürünler</h2>
                    <p class="text-sm opacity-60">"<?= htmlspecialchars($product['category']) ?>" kategorisindeki diğer fırsatlar</p>
                </div>
            </div>
            
            <div class="relative group/carousel">
                <button onclick="scrollCarousel('similar-carousel', -1)" class="flex items-center justify-center absolute left-0 top-1/2 -translate-y-1/2 z-30 w-10 h-10 rounded-full bg-black/60 hover:bg-black/90 text-white shadow-xl opacity-0 group-hover/carousel:opacity-100 transition duration-300 -ml-5">
                    <i data-lucide="chevron-left" class="w-6 h-6"></i>
                </button>
                
                <div id="similar-carousel" class="flex overflow-x-auto gap-4 pb-8 pt-2 no-scrollbar snap-x scroll-smooth px-2">
                    <?php foreach($similarProducts as $simProduct): ?>
                        <div class="snap-start">
                            <?= renderProductCard($simProduct, $userFavorites, $userCart, $tema) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <button onclick="scrollCarousel('similar-carousel', 1)" class="flex items-center justify-center absolute right-0 top-1/2 -translate-y-1/2 z-30 w-10 h-10 rounded-full bg-black/60 hover:bg-black/90 text-white shadow-xl opacity-0 group-hover/carousel:opacity-100 transition duration-300 -mr-5">
                    <i data-lucide="chevron-right" class="w-6 h-6"></i>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <div id="reviews" class="max-w-4xl mx-auto mt-20">
            <h2 class="text-2xl font-black mb-8 flex items-center gap-3 border-b border-white/10 pb-4">
                <i data-lucide="star" class="text-yellow-400"></i>
                Ürün Değerlendirmeleri
                <span class="text-base font-normal opacity-50 ml-auto">Ortalama: <span class="text-white font-bold"><?= $averageRating ?></span> / 5</span>
            </h2>

            <div class="<?= $tema['card_bg'] ?> border <?= $tema['border'] ?> p-6 rounded-3xl mb-12 shadow-xl relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-yellow-500/10 rounded-bl-full blur-2xl"></div>
                
                <?php if($canReview): ?>
                    <h3 class="font-bold text-lg mb-4 flex items-center gap-2">Bu Ürünü Değerlendir</h3>
                    <form action="admin_islem.php" method="POST" class="space-y-4 relative z-10">
                        <input type="hidden" name="islem" value="yorum_yap">
                        <input type="hidden" name="product_id" value="<?= $productId ?>">
                        
                        <div class="flex items-center gap-2 mb-4" id="star-container">
                            <input type="hidden" name="rating" id="rating-input" value="5">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <button type="button" onclick="setRating(<?= $i ?>)" class="focus:outline-none transform transition hover:scale-110">
                                    <i data-lucide="star" class="w-8 h-8 rating-star text-gray-600 transition duration-200 <?= $i<=5 ? 'active' : '' ?>" id="star-<?= $i ?>"></i>
                                </button>
                            <?php endfor; ?>
                            <span class="ml-3 text-sm font-bold opacity-60" id="rating-text">Mükemmel</span>
                        </div>

                        <textarea name="comment" rows="3" required placeholder="Ürün deneyiminizi buraya yazın..." 
                            class="w-full bg-black/30 border border-white/10 rounded-xl p-4 text-white focus:ring-2 focus:ring-yellow-500 outline-none transition resize-none"></textarea>
                        
                        <div class="text-right">
                            <button type="submit" class="bg-white text-black font-bold px-6 py-3 rounded-xl hover:bg-gray-200 transition shadow-lg flex items-center gap-2 ml-auto">
                                <i data-lucide="send" class="w-4 h-4"></i> GÖNDER
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center py-6 opacity-60">
                        <i data-lucide="lock" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                        <p class="font-bold"><?= $cannotReviewReason ?></p>
                        <?php if(!$currentUser): ?>
                            <a href="giris.php" class="text-blue-400 hover:underline text-sm mt-2 inline-block">Giriş Yap</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="space-y-6">
                    <?php if(count($reviews) > 0): ?>
                    <?php foreach($reviews as $rev): ?>
                        <div id="review-<?= $rev['id'] ?>" class="flex gap-4 p-6 rounded-2xl bg-black/20 border border-white/5 hover:border-white/10 transition relative group">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 rounded-full <?= $tema['primary'] ?> flex items-center justify-center font-bold text-white shadow-lg">
                                    <?= strtoupper(substr($rev['username'], 0, 1)) ?>
                                </div>
                            </div>
                            
                            <div class="flex-grow">
                                <div class="flex flex-col md:flex-row md:items-center justify-between mb-2">
                                    <div class="font-bold text-lg"><?= htmlspecialchars($rev['full_name'] ?: $rev['username']) ?></div>
                                    <div class="flex items-center gap-3">
                                        <div class="text-xs opacity-40"><?= date('d.m.Y H:i', strtotime($rev['created_at'])) ?></div>

                                        <form action="admin_islem.php" method="POST" onsubmit="return confirm('Bu yorumu bildirmek istediğinize emin misiniz?');">
                                            <input type="hidden" name="islem" value="yorum_sikayet_et">
                                            <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                                            <input type="hidden" name="product_id" value="<?= $productId ?>">
                                            <button type="submit" class="text-gray-500 hover:text-red-500 transition opacity-50 hover:opacity-100" title="Yorumu Bildir">
                                                <i data-lucide="flag" class="w-3 h-3"></i>
                                            </button>
                                        </form>

                                        <?php if($currentUser && $currentUserId == $rev['user_id']): ?>
                                            <button onclick="startEdit(<?= $rev['id'] ?>)" class="text-gray-400 hover:text-white transition opacity-60 hover:opacity-100" title="Düzenle">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i>
                                            </button>
                                            <button onclick="deleteReview(<?= $rev['id'] ?>, <?= $productId ?>, this)" class="text-gray-400 hover:text-red-500 transition opacity-60 hover:opacity-100" title="Sil">
                                                <i data-lucide="trash" class="w-3 h-3"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="flex items-center gap-1 mb-3">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <i data-lucide="star" class="w-4 h-4 <?= $i <= $rev['rating'] ? 'text-yellow-400 fill-yellow-400' : 'text-gray-700' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                
                                <p id="comment-<?= $rev['id'] ?>" class="opacity-80 leading-relaxed text-sm bg-black/10 p-3 rounded-lg inline-block w-full">
                                    <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                                </p>
                                <div id="edit-wrapper-<?= $rev['id'] ?>" style="display:none;" class="mt-3">
                                    <textarea id="edit-text-<?= $rev['id'] ?>" rows="4" class="w-full bg-black/30 border border-white/10 rounded-xl p-3 text-white"></textarea>
                                    <div class="mt-2 flex gap-2">
                                        <button onclick="saveEdit(<?= $rev['id'] ?>)" class="bg-white text-black px-3 py-2 rounded">Kaydet</button>
                                        <button onclick="cancelEdit(<?= $rev['id'] ?>)" class="bg-gray-700 text-white px-3 py-2 rounded">İptal</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-12 border-2 border-dashed border-white/10 rounded-3xl opacity-50">
                        <i data-lucide="message-square" class="w-12 h-12 mx-auto mb-3 opacity-50"></i>
                        <p class="font-bold">Henüz değerlendirme yapılmamış.</p>
                        <p class="text-sm">İlk yorumu yapan sen ol!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <div id="imageModal" class="fixed inset-0 z-50 hidden bg-black/95 backdrop-blur-md flex items-center justify-center p-4 transition-all duration-300 opacity-0" onclick="closeModal()">
        <div class="absolute top-4 right-4 z-10">
            <button onclick="closeModal()" class="text-white/70 hover:text-white bg-black/50 hover:bg-red-600/80 rounded-full p-2 transition">
                <i data-lucide="x" class="w-8 h-8"></i>
            </button>
        </div>
        <img id="modalImage" src="" class="max-w-full max-h-[90vh] rounded-lg shadow-2xl transform scale-95 transition-all duration-300 object-contain" onclick="event.stopPropagation()">
    </div>

    <?php include 'footer.php'; ?>

    <script>
        lucide.createIcons();
        const currentUserId = <?= json_encode($currentUser['user_id'] ?? 0) ?>;

        function openModal(src) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            
            modalImg.src = src;
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalImg.classList.remove('scale-95');
                modalImg.classList.add('scale-100');
            }, 10);
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');

            modal.classList.add('opacity-0');
            modalImg.classList.remove('scale-100');
            modalImg.classList.add('scale-95');
            
            setTimeout(() => {
                modal.classList.add('hidden');
                modalImg.src = '';
            }, 300);
            document.body.style.overflow = 'auto';
        }
        
        document.addEventListener('keydown', function(e) {
            if(e.key === "Escape") closeModal();
        });

        function setRating(rating) {
            document.getElementById('rating-input').value = rating;
            const labels = ["Çok Kötü", "Kötü", "Orta", "İyi", "Mükemmel"];
            document.getElementById('rating-text').innerText = labels[rating-1];

            for (let i = 1; i <= 5; i++) {
                const star = document.getElementById('star-' + i);
                if (i <= rating) {
                    star.classList.add('active');
                    star.classList.add('fill-yellow-500');
                    star.classList.remove('text-gray-600');
                } else {
                    star.classList.remove('active');
                    star.classList.remove('fill-yellow-500');
                    star.classList.add('text-gray-600');
                }
            }
        }

        function scrollCarousel(id, dir){
            const el = document.getElementById(id);
            if(el) {
                const distance = Math.max(Math.round(el.clientWidth * 0.8), 200);
                el.scrollBy({ left: dir * distance, behavior: 'smooth' });
            }
        }

        function toggleFavorite(productId, btn) {
            if (currentUserId == 0) { window.location.href = 'giris.php'; return; }
            
            const icon = btn.querySelector('svg'); 
            const textSpan = btn.querySelector('.fav-text'); 
            
            const formData = new FormData();
            formData.append('product_id', productId);

            if(icon) {
                icon.classList.add('animate-heart');
                setTimeout(() => icon.classList.remove('animate-heart'), 300);
            }

            fetch('api_favorites.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(icon) {
                    if(data.status === 'added') {
                        icon.classList.remove('text-white');
                        icon.classList.add('fill-red-500', 'text-red-500');
                        if(textSpan) textSpan.innerText = 'FAVORİLERDE';
                    } else {
                        icon.classList.remove('fill-red-500', 'text-red-500');
                        icon.classList.add('text-white');
                        if(textSpan) textSpan.innerText = 'FAVORİYE EKLE';
                    }
                }
            })
            .catch(err => console.error('Hata:', err));
        }

        function toggleCart(productId, btn) {
            if (currentUserId == 0) { window.location.href = 'giris.php'; return; }

            const textSpan = btn.querySelector('.cart-text');
            
            let action = 'add';
            if (textSpan) {
                action = (textSpan.innerText.trim() === 'SEPETTEN ÇIKAR') ? 'remove' : 'add';
            } else {
                action = btn.getAttribute('data-action');
            }

            const islem = (action === 'remove') ? 'sepet_sil' : 'sepet_ekle_cikar';
            const icon = btn.querySelector('svg');

            const formData = new FormData();
            formData.append('islem', islem);
            formData.append('product_id', productId);

            fetch('admin_islem.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(textSpan) {
                    if(data.status === 'added') {
                        textSpan.innerText = 'SEPETTEN ÇIKAR';
                        btn.classList.remove('bg-white', 'text-black');
                        btn.classList.add('bg-gray-200', 'text-gray-900');
                    } else if (data.status === 'deleted' || data.status === 'removed') {
                        textSpan.innerText = 'SEPETE EKLE';
                        btn.classList.remove('bg-gray-200', 'text-gray-900');
                        btn.classList.add('bg-white', 'text-black');
                    }
                }
                
                if(icon && !textSpan) {
                    if (data.status === 'added') { 
                        icon.classList.add('fill-green-500', 'text-green-500'); 
                        icon.classList.remove('text-white'); 
                        btn.setAttribute('data-action', 'remove');
                    } else if (data.status === 'deleted' || data.status === 'removed') { 
                        icon.classList.remove('fill-green-500', 'text-green-500'); 
                        icon.classList.add('text-white'); 
                        btn.setAttribute('data-action', 'add');
                    }
                }
            })
            .catch(err => console.error('Hata:', err));
        }

        function startEdit(reviewId) {
            const commentEl = document.getElementById('comment-' + reviewId);
            const editWrapper = document.getElementById('edit-wrapper-' + reviewId);
            const editText = document.getElementById('edit-text-' + reviewId);
            if (!commentEl || !editWrapper || !editText) return;
            
            editText.value = commentEl.textContent.trim();
            commentEl.style.display = 'none';
            editWrapper.style.display = 'block';
        }

        function cancelEdit(reviewId) {
            const commentEl = document.getElementById('comment-' + reviewId);
            const editWrapper = document.getElementById('edit-wrapper-' + reviewId);
            if (!commentEl || !editWrapper) return;
            editWrapper.style.display = 'none';
            commentEl.style.display = 'block';
        }

        function saveEdit(reviewId) {
            const editText = document.getElementById('edit-text-' + reviewId);
            if (!editText) return;
            const newComment = editText.value.trim();
            if (newComment.length === 0) { alert('Yorum boş olamaz.'); return; }

            const formData = new FormData();
            formData.append('islem', 'yorum_duzenle');
            formData.append('review_id', reviewId);
            formData.append('comment', newComment);

            fetch('admin_islem.php', { method: 'POST', body: formData, headers: {'X-Requested-With':'XMLHttpRequest'} })
            .then(res => {
                return res.text().then(text => {
                    try { return JSON.parse(text); } 
                    catch (e) { throw new Error("Sunucu yanıtı geçersiz: " + text); }
                });
            })
            .then(data => {
                if (data.status === 'ok') {
                    const commentEl = document.getElementById('comment-' + reviewId);
                    const editWrapper = document.getElementById('edit-wrapper-' + reviewId);
                    if (commentEl) { commentEl.textContent = newComment; commentEl.style.display = 'block'; }
                    if (editWrapper) editWrapper.style.display = 'none';
                } else {
                    alert('Hata: ' + (data.message || 'Bilinmeyen bir hata oluştu.'));
                }
            })
            .catch(err => { 
                console.error(err); 
                alert('İşlem başarısız: ' + err.message); 
            });
        }

        function deleteReview(reviewId, productId, btn) {
            if (!confirm('Bu yorumu silmek istediğinize emin misiniz?')) return;
            const formData = new FormData();
            formData.append('islem', 'yorum_sil');
            formData.append('review_id', reviewId);

            fetch('admin_islem.php', { method: 'POST', body: formData, headers: {'X-Requested-With':'XMLHttpRequest'} })
            .then(res => {
                return res.text().then(text => {
                    try { return JSON.parse(text); } 
                    catch (e) { throw new Error("Sunucu yanıtı geçersiz: " + text); }
                });
            })
            .then(data => {
                if (data.status === 'ok') {
                    const node = document.getElementById('review-' + reviewId);
                    if (node) {
                        node.style.transition = 'all 0.5s';
                        node.style.opacity = '0';
                        setTimeout(() => node.remove(), 500);
                    }
                } else {
                    alert('Hata: ' + (data.message || 'Silme işlemi başarısız.'));
                }
            })
            .catch(err => { 
                console.error(err); 
                alert('İşlem başarısız: ' + err.message); 
            });
        }
    </script>
</body>
</html>