<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// --- VERİ ÇEKME ---

// 1. Akış (Posts) - Ürünleri çekiyoruz
$feedSql = "SELECT p.*, u.username, u.full_name, u.role, u.id as seller_id,
            (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id) as comment_count
            FROM products p 
            JOIN users u ON p.owner_id = u.id 
            WHERE u.status = 'active' 
            ORDER BY p.created_at DESC LIMIT 10";
$posts = $db->query($feedSql)->fetchAll(PDO::FETCH_ASSOC);

// 2. Hikayeler (Stories) - Rastgele kullanıcılar
$storiesSql = "SELECT username FROM users WHERE status = 'active' ORDER BY RAND() LIMIT 8";
$stories = $db->query($storiesSql)->fetchAll(PDO::FETCH_ASSOC);

// 3. Önerilenler (Suggestions)
$suggestionsSql = "SELECT username, full_name, id FROM users WHERE status = 'active' AND id != :uid ORDER BY RAND() LIMIT 5";
$stmt = $db->prepare($suggestionsSql);
$stmt->execute(['uid' => $currentUser['user_id'] ?? 0]);
$suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NeonGram</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        .like-animation { animation: like-bounce 0.5s ease-in-out; }
        @keyframes like-bounce { 0% { transform: scale(1); } 50% { transform: scale(1.3); } 100% { transform: scale(1); } }

        .story-ring { background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%); padding: 2px; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col md:flex-row overflow-hidden">

    <!-- SOL SIDEBAR (Masaüstü) / ALT BAR (Mobil) -->
    <div class="md:w-64 md:h-screen md:border-r <?= $tema['border'] ?> <?= $tema['glass'] ?> flex flex-col md:px-4 md:py-8 fixed bottom-0 w-full md:relative z-50 order-2 md:order-1 h-14 border-t md:border-t-0 justify-between">
        
        <!-- Logo (Sadece Masaüstü) -->
        <div class="hidden md:block px-2 mb-8">
            <a href="index.php" class="text-2xl font-black tracking-tighter italic font-serif">NeonGram</a>
        </div>

        <!-- Menü -->
        <div class="flex md:flex-col justify-around md:justify-start md:space-y-2 h-full items-center md:items-stretch">
            <a href="#" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition group">
                <i data-lucide="home" class="w-6 h-6 group-hover:scale-110 transition"></i> 
                <span class="hidden md:block font-bold">Ana Sayfa</span>
            </a>
            <a href="index.php" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition group">
                <i data-lucide="search" class="w-6 h-6 group-hover:scale-110 transition"></i> 
                <span class="hidden md:block">Keşfet</span>
            </a>
            <a href="twitch.php" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition group">
                <i data-lucide="clapperboard" class="w-6 h-6 group-hover:scale-110 transition"></i> 
                <span class="hidden md:block">Reels</span>
            </a>
            <a href="chat.php" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition group relative">
                <i data-lucide="message-circle" class="w-6 h-6 group-hover:scale-110 transition"></i> 
                <span class="hidden md:block">Mesajlar</span>
                <span class="absolute top-2 left-6 md:left-auto md:right-2 w-2 h-2 bg-red-500 rounded-full"></span>
            </a>
            <a href="#" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition group hidden md:flex">
                <i data-lucide="heart" class="w-6 h-6 group-hover:scale-110 transition"></i> 
                <span class="hidden md:block">Bildirimler</span>
            </a>
            <a href="#" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition group hidden md:flex">
                <i data-lucide="plus-square" class="w-6 h-6 group-hover:scale-110 transition"></i> 
                <span class="hidden md:block">Oluştur</span>
            </a>
            
            <!-- Profil Linki -->
            <a href="profil.php" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition group">
                <?php if($currentUser): ?>
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($currentUser['username']) ?>&background=random" class="w-6 h-6 rounded-full border border-white/20">
                    <span class="hidden md:block font-bold text-sm"><?= htmlspecialchars($currentUser['username']) ?></span>
                <?php else: ?>
                    <i data-lucide="user-circle" class="w-6 h-6"></i>
                    <span class="hidden md:block">Giriş Yap</span>
                <?php endif; ?>
            </a>
        </div>

        <!-- Diğer (Masaüstü) -->
        <div class="hidden md:block mt-auto">
            <a href="#" class="flex items-center gap-4 p-3 rounded-lg hover:bg-white/10 transition">
                <i data-lucide="menu" class="w-6 h-6"></i> 
                <span class="font-bold">Daha Fazla</span>
            </a>
        </div>
    </div>

    <!-- ORTA ALAN (AKIŞ) -->
    <div class="flex-1 flex justify-center overflow-y-auto order-1 md:order-2 hide-scrollbar">
        <div class="w-full max-w-[630px] pt-4 pb-20 md:pb-0">
            
            <!-- HİKAYELER -->
            <div class="flex gap-4 overflow-x-auto hide-scrollbar pb-4 mb-4 px-4 md:px-0">
                <!-- Kendi Hikayen -->
                <div class="flex flex-col items-center gap-1 cursor-pointer shrink-0">
                    <div class="w-16 h-16 rounded-full p-[2px] border-2 border-white/20 relative">
                        <img src="https://ui-avatars.com/api/?name=<?= $currentUser ? urlencode($currentUser['username']) : 'Sen' ?>&background=333&color=fff" class="w-full h-full rounded-full object-cover">
                        <div class="absolute bottom-0 right-0 bg-blue-500 rounded-full border-2 border-black w-5 h-5 flex items-center justify-center text-white"><i data-lucide="plus" class="w-3 h-3"></i></div>
                    </div>
                    <span class="text-xs truncate w-16 text-center opacity-80">Hikayen</span>
                </div>

                <?php foreach($stories as $story): ?>
                <div class="flex flex-col items-center gap-1 cursor-pointer shrink-0">
                    <div class="story-ring rounded-full w-[66px] h-[66px] flex items-center justify-center">
                        <div class="w-[60px] h-[60px] bg-black rounded-full p-[2px]">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($story['username']) ?>&background=random" class="w-full h-full rounded-full object-cover border border-white/10">
                        </div>
                    </div>
                    <span class="text-xs truncate w-16 text-center"><?= htmlspecialchars($story['username']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- GÖNDERİLER -->
            <div class="flex flex-col gap-4 px-0 md:px-12">
                <?php foreach($posts as $post): 
                    $img = htmlspecialchars($post['image']);
                    $likeCount = rand(10, 1000);
                    $isLiked = rand(0, 1);
                ?>
                <div class="border-b <?= $tema['border'] ?> pb-6 mb-2">
                    <!-- Header -->
                    <div class="flex items-center justify-between py-3 px-2 md:px-0">
                        <div class="flex items-center gap-3">
                            <div class="story-ring rounded-full w-[42px] h-[42px] flex items-center justify-center cursor-pointer">
                                <div class="w-[38px] h-[38px] bg-black rounded-full p-[2px]">
                                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($post['username']) ?>&background=random" class="w-full h-full rounded-full object-cover">
                                </div>
                            </div>
                            <div class="leading-tight">
                                <span class="font-bold text-sm cursor-pointer hover:opacity-70"><?= htmlspecialchars($post['username']) ?></span>
                                <span class="text-xs opacity-50 ml-1">• <?= rand(1, 23) ?>s</span>
                                <?php if($post['role'] == 'seller'): ?>
                                    <div class="text-[10px] opacity-60">NeonPazar Satıcısı</div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <i data-lucide="more-horizontal" class="w-5 h-5 cursor-pointer hover:opacity-50"></i>
                    </div>

                    <!-- Image -->
                    <div class="rounded-lg overflow-hidden border border-white/10 bg-black relative group" ondblclick="doubleClickLike(this)">
                        <img src="<?= $img ?>" class="w-full object-cover max-h-[600px]" onerror="this.src='https://placehold.co/600x600?text=Resim+Yok'">
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-0 transition-opacity duration-200" id="heart-anim">
                            <i data-lucide="heart" class="w-24 h-24 text-white fill-white drop-shadow-lg scale-0 transition-transform duration-200"></i>
                        </div>
                        
                        <!-- Ürün Etiketi -->
                        <a href="urun_detay.php?id=<?= $post['id'] ?>" class="absolute bottom-4 left-4 bg-black/70 backdrop-blur-md px-3 py-1.5 rounded-lg flex items-center gap-2 text-xs font-bold hover:scale-105 transition opacity-0 group-hover:opacity-100">
                            <i data-lucide="shopping-bag" class="w-3 h-3"></i>
                            <?= number_format($post['price'], 0) ?> ₺ - Satın Al
                        </a>
                    </div>

                    <!-- Actions -->
                    <div class="py-3 px-2 md:px-0">
                        <div class="flex justify-between mb-2">
                            <div class="flex gap-4">
                                <i data-lucide="heart" class="w-6 h-6 cursor-pointer hover:opacity-50 transition hover:scale-110 <?= $isLiked ? 'fill-red-500 text-red-500' : '' ?>" onclick="toggleLike(this)"></i>
                                <i data-lucide="message-circle" class="w-6 h-6 cursor-pointer hover:opacity-50 transition hover:scale-110 -rotate-90"></i>
                                <i data-lucide="send" class="w-6 h-6 cursor-pointer hover:opacity-50 transition hover:scale-110"></i>
                            </div>
                            <i data-lucide="bookmark" class="w-6 h-6 cursor-pointer hover:opacity-50 transition"></i>
                        </div>
                        
                        <div class="font-bold text-sm mb-1"><?= number_format($likeCount, 0, ',', '.') ?> beğenme</div>
                        
                        <div class="text-sm">
                            <span class="font-bold mr-1 cursor-pointer hover:opacity-70"><?= htmlspecialchars($post['username']) ?></span>
                            <span class="opacity-90"><?= htmlspecialchars($post['name']) ?> - <?= mb_substr(htmlspecialchars($post['description']), 0, 100) ?>...</span>
                        </div>

                        <?php if($post['comment_count'] > 0): ?>
                            <div class="text-xs opacity-50 mt-1 cursor-pointer hover:opacity-80"><?= $post['comment_count'] ?> yorumun tümünü gör</div>
                        <?php endif; ?>
                        
                        <div class="flex items-center gap-2 mt-2">
                            <input type="text" placeholder="Yorum ekle..." class="bg-transparent text-sm w-full outline-none placeholder-gray-500">
                            <button class="text-blue-500 text-xs font-bold opacity-0 hover:text-white transition group-focus-within:opacity-100">Paylaş</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="flex flex-col items-center py-8 gap-2">
                    <i data-lucide="check-circle" class="w-12 h-12 text-green-500 animate-pulse"></i>
                    <div class="font-bold text-lg">Hepsini Gördün</div>
                    <div class="text-sm opacity-50">Son 3 gündeki tüm yeni ürünleri inceledin.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- SAĞ SIDEBAR (Öneriler) -->
    <div class="hidden lg:block w-80 p-8 pt-12 order-3">
        <?php if($currentUser): ?>
        <div class="flex items-center justify-between mb-6">
            <a href="profil.php" class="flex items-center gap-3">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($currentUser['username']) ?>&background=random" class="w-12 h-12 rounded-full border border-white/10">
                <div class="leading-tight">
                    <div class="font-bold text-sm"><?= htmlspecialchars($currentUser['username']) ?></div>
                    <div class="text-xs opacity-50"><?= htmlspecialchars($currentUser['full_name'] ?: 'Neon Üyesi') ?></div>
                </div>
            </a>
            <a href="cikis.php" class="text-xs font-bold text-blue-500 hover:text-white transition">Çıkış</a>
        </div>
        <?php endif; ?>

        <div class="flex justify-between items-center mb-4">
            <span class="text-sm font-bold opacity-60">Senin İçin Önerilenler</span>
            <a href="saticilar.php" class="text-xs font-bold hover:opacity-50 transition">Tümünü Gör</a>
        </div>

        <div class="space-y-4">
            <?php foreach($suggestions as $sug): ?>
            <div class="flex items-center justify-between">
                <a href="index.php?seller_id=<?= $sug['id'] ?>" class="flex items-center gap-3 group">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($sug['username']) ?>&background=random" class="w-8 h-8 rounded-full">
                    <div class="leading-tight">
                        <div class="font-bold text-xs group-hover:opacity-70 transition"><?= htmlspecialchars($sug['username']) ?></div>
                        <div class="text-[10px] opacity-50">NeonPazar'da yeni</div>
                    </div>
                </a>
                <button class="text-xs font-bold text-blue-500 hover:text-white transition">Takip Et</button>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-8 text-[11px] opacity-30 leading-relaxed uppercase">
            Hakkında • Yardım • Basın • API • İş Fırsatları • Gizlilik • Koşullar • Konumlar • Dil
            <br><br>
            © 2025 NEONGRAM FROM NEONPAZAR
        </div>
    </div>

    <script>
        lucide.createIcons();

        function toggleLike(icon) {
            icon.classList.toggle('fill-red-500');
            icon.classList.toggle('text-red-500');
            icon.classList.add('like-animation');
            setTimeout(() => icon.classList.remove('like-animation'), 500);
        }

        function doubleClickLike(container) {
            const heart = container.querySelector('#heart-anim i');
            const heartContainer = container.querySelector('#heart-anim');
            
            heartContainer.style.opacity = '1';
            heart.style.transform = 'scale(1.2)';
            
            setTimeout(() => {
                heart.style.transform = 'scale(0)';
                heartContainer.style.opacity = '0';
            }, 800);

            // Altındaki kalp ikonunu da tetikle
            const btn = container.parentElement.querySelector('.lucide-heart');
            if(btn && !btn.classList.contains('fill-red-500')) {
                toggleLike(btn);
            }
        }
    </script>
</body>
</html>