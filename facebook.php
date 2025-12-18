<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// --- VERİ ÇEKME İŞLEMLERİ ---

// 1. Akış (Feed): Ürünleri sosyal medya postu gibi çekelim
$feedSql = "SELECT p.*, u.username, u.full_name, u.role, 
            (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id) as comment_count
            FROM products p 
            JOIN users u ON p.owner_id = u.id 
            WHERE u.status = 'active' 
            ORDER BY p.created_at DESC LIMIT 15";
$feedPosts = $db->query($feedSql)->fetchAll(PDO::FETCH_ASSOC);

// 2. Sağ Taraf (Kişiler): Rastgele kullanıcılar
$contactsSql = "SELECT username, full_name, role FROM users WHERE status = 'active' AND id != :uid LIMIT 15";
$stmt = $db->prepare($contactsSql);
$stmt->execute(['uid' => $currentUser['user_id'] ?? 0]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Sol Taraf (Kısayollar)
$shortcuts = [
    ['icon' => 'users', 'label' => 'Arkadaşlar', 'color' => 'text-blue-400'],
    ['icon' => 'store', 'label' => 'Marketplace', 'color' => 'text-purple-400', 'link' => 'index.php'],
    ['icon' => 'monitor-play', 'label' => 'Watch', 'color' => 'text-green-400', 'link' => 'twitch.php'],
    ['icon' => 'clock', 'label' => 'Anılar', 'color' => 'text-blue-300'],
    ['icon' => 'bookmark', 'label' => 'Kaydedilenler', 'color' => 'text-purple-300'],
    ['icon' => 'flag', 'label' => 'Sayfalar', 'color' => 'text-orange-400'],
    ['icon' => 'calendar', 'label' => 'Etkinlikler', 'color' => 'text-red-400'],
];

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NeonBook</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        /* Facebook Tarzı Scrollbar */
        .fb-scroll::-webkit-scrollbar { width: 8px; }
        .fb-scroll::-webkit-scrollbar-track { background: transparent; }
        .fb-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 20px; }
        .fb-scroll:hover::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.3); }

        .story-card { transition: transform 0.2s; }
        .story-card:hover { transform: scale(1.02); }
        .story-img { transition: transform 0.3s; }
        .story-card:hover .story-img { transform: scale(1.1); }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen overflow-y-scroll fb-scroll">

    <!-- ÜST NAVBAR -->
    <nav class="sticky top-0 z-50 <?= $tema['card_bg'] ?> border-b <?= $tema['border'] ?> shadow-md h-14 flex items-center justify-between px-4">
        
        <!-- Sol: Logo ve Arama -->
        <div class="flex items-center gap-2 md:gap-4 w-1/4">
            <a href="index.php" class="bg-gradient-to-br from-blue-600 to-purple-600 text-white p-2 rounded-full shadow-lg hover:scale-105 transition">
                <span class="font-black text-xl tracking-tighter">nb</span>
            </a>
            <div class="relative hidden md:block w-full max-w-[240px]">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-2.5 opacity-50"></i>
                <input type="text" placeholder="NeonBook'ta Ara" class="w-full bg-black/20 hover:bg-black/30 border-none rounded-full py-2 pl-10 pr-4 text-sm focus:ring-0 transition placeholder-gray-400">
            </div>
            <button class="md:hidden p-2 rounded-full bg-white/10"><i data-lucide="search" class="w-5 h-5"></i></button>
        </div>

        <!-- Orta: Navigasyon -->
        <div class="hidden md:flex items-center justify-center gap-1 w-2/4 h-full">
            <a href="#" class="h-12 w-20 flex items-center justify-center rounded-lg border-b-4 border-blue-500 text-blue-500"><i data-lucide="home" class="w-7 h-7 fill-current"></i></a>
            <a href="twitch.php" class="h-12 w-20 flex items-center justify-center rounded-lg border-b-4 border-transparent hover:bg-white/5 opacity-60 hover:opacity-100 transition"><i data-lucide="monitor-play" class="w-7 h-7"></i></a>
            <a href="index.php" class="h-12 w-20 flex items-center justify-center rounded-lg border-b-4 border-transparent hover:bg-white/5 opacity-60 hover:opacity-100 transition"><i data-lucide="store" class="w-7 h-7"></i></a>
            <a href="#" class="h-12 w-20 flex items-center justify-center rounded-lg border-b-4 border-transparent hover:bg-white/5 opacity-60 hover:opacity-100 transition"><i data-lucide="users" class="w-7 h-7"></i></a>
        </div>

        <!-- Sağ: Profil ve Araçlar -->
        <div class="flex items-center justify-end gap-2 w-1/4">
            <?php if($currentUser): ?>
                <a href="#" class="hidden xl:flex items-center gap-2 hover:bg-white/5 px-2 py-1 rounded-full transition">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($currentUser['username']) ?>&background=random" class="w-8 h-8 rounded-full">
                    <span class="text-sm font-bold truncate max-w-[100px]"><?= $currentUser['username'] ?></span>
                </a>
            <?php else: ?>
                <a href="giris.php" class="text-sm font-bold bg-blue-600 px-4 py-1.5 rounded-full text-white">Giriş</a>
            <?php endif; ?>
            
            <button class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition"><i data-lucide="grid" class="w-5 h-5"></i></button>
            <button class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition relative">
                <i data-lucide="message-circle" class="w-5 h-5"></i>
                <span class="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">3</span>
            </button>
            <button class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-white/20 transition"><i data-lucide="bell" class="w-5 h-5"></i></button>
            <a href="cikis.php" class="w-10 h-10 bg-white/10 rounded-full flex items-center justify-center hover:bg-red-500/20 hover:text-red-500 transition"><i data-lucide="log-out" class="w-5 h-5"></i></a>
        </div>
    </nav>

    <!-- ANA GÖVDE (Grid Layout) -->
    <div class="max-w-[1920px] mx-auto flex justify-between pt-4 px-0 md:px-4">

        <!-- 1. SOL SIDEBAR (Sabit) -->
        <div class="hidden lg:block w-[300px] xl:w-[360px] h-[calc(100vh-80px)] sticky top-20 overflow-y-auto fb-scroll pb-4">
            <ul class="space-y-1">
                <?php if($currentUser): ?>
                <li>
                    <a href="#" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($currentUser['username']) ?>&background=random" class="w-9 h-9 rounded-full border border-white/10">
                        <span class="font-bold text-sm"><?= $currentUser['full_name'] ?: $currentUser['username'] ?></span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php foreach($shortcuts as $item): ?>
                <li>
                    <a href="<?= $item['link'] ?? '#' ?>" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/5 transition group">
                        <i data-lucide="<?= $item['icon'] ?>" class="w-7 h-7 <?= $item['color'] ?>"></i>
                        <span class="text-sm font-medium opacity-90 group-hover:opacity-100"><?= $item['label'] ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
                
                <li class="border-t border-white/10 my-2 pt-2">
                    <button class="flex items-center gap-3 p-3 w-full text-left rounded-xl hover:bg-white/5 transition">
                        <div class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center"><i data-lucide="chevron-down" class="w-5 h-5"></i></div>
                        <span class="text-sm font-medium">Daha Fazla Gör</span>
                    </button>
                </li>
            </ul>

            <div class="mt-4 border-t border-white/10 pt-4 px-4">
                <h3 class="text-sm font-bold opacity-60 mb-3">Kısayollarım</h3>
                <ul class="space-y-1">
                    <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-white/5 cursor-pointer">
                        <img src="https://picsum.photos/40/40?random=1" class="w-8 h-8 rounded-lg object-cover">
                        <span class="text-xs font-medium">Web Tasarımcılar Grubu</span>
                    </li>
                    <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-white/5 cursor-pointer">
                        <img src="https://picsum.photos/40/40?random=2" class="w-8 h-8 rounded-lg object-cover">
                        <span class="text-xs font-medium">İkinci El Pazarı</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- 2. ORTA AKIŞ (FEED) -->
        <div class="w-full lg:w-[590px] xl:w-[680px] mx-auto pb-10">
            
            <!-- Hikayeler (Stories) -->
            <div class="relative h-[200px] mb-6 flex gap-2 overflow-x-auto no-scrollbar md:px-0 px-2">
                <!-- Kendi Hikayen -->
                <div class="story-card relative w-[110px] md:w-[140px] h-full shrink-0 rounded-xl overflow-hidden cursor-pointer <?= $tema['card_bg'] ?> border <?= $tema['border'] ?>">
                    <div class="h-3/4 overflow-hidden relative">
                        <img src="https://ui-avatars.com/api/?name=<?= $currentUser ? urlencode($currentUser['username']) : 'Guest' ?>&background=333&color=fff" class="w-full h-full object-cover story-img opacity-60 hover:opacity-100">
                    </div>
                    <div class="absolute bottom-0 w-full h-1/4 <?= $tema['card_bg'] ?> flex flex-col items-center justify-center relative">
                        <div class="absolute -top-4 left-1/2 -translate-x-1/2 w-8 h-8 bg-blue-600 rounded-full border-4 border-gray-900 flex items-center justify-center">
                            <i data-lucide="plus" class="w-5 h-5 text-white"></i>
                        </div>
                        <span class="text-xs font-bold mt-3">Hikaye Oluştur</span>
                    </div>
                </div>

                <!-- Diğer Hikayeler -->
                <?php for($i=0; $i<5; $i++): $randUser = $contacts[array_rand($contacts)] ?? ['username'=>'User']; ?>
                <div class="story-card relative w-[110px] md:w-[140px] h-full shrink-0 rounded-xl overflow-hidden cursor-pointer group">
                    <img src="https://picsum.photos/140/200?random=<?= $i+10 ?>" class="absolute inset-0 w-full h-full object-cover transition duration-500 group-hover:scale-110">
                    <div class="absolute inset-0 bg-gradient-to-b from-black/20 via-transparent to-black/80"></div>
                    <div class="absolute top-3 left-3 w-9 h-9 rounded-full border-4 border-blue-600 overflow-hidden">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($randUser['username']) ?>&background=random" class="w-full h-full object-cover">
                    </div>
                    <span class="absolute bottom-3 left-3 text-xs font-bold text-white shadow-black drop-shadow-md"><?= $randUser['username'] ?></span>
                </div>
                <?php endfor; ?>
            </div>

            <!-- Gönderi Oluştur -->
            <div class="<?= $tema['card_bg'] ?> rounded-xl p-4 mb-4 border <?= $tema['border'] ?> shadow-sm">
                <div class="flex gap-3 mb-3 border-b border-white/5 pb-3">
                    <img src="https://ui-avatars.com/api/?name=<?= $currentUser ? urlencode($currentUser['username']) : 'G' ?>&background=random" class="w-10 h-10 rounded-full">
                    <div class="flex-grow bg-white/5 rounded-full px-4 flex items-center hover:bg-white/10 transition cursor-pointer">
                        <span class="text-sm opacity-60 select-none">Ne düşünüyorsun, <?= $currentUser ? $currentUser['username'] : 'Misafir' ?>?</span>
                    </div>
                </div>
                <div class="flex justify-between items-center px-2">
                    <button class="flex items-center gap-2 hover:bg-white/5 px-3 py-2 rounded-lg transition"><i data-lucide="video" class="w-6 h-6 text-red-500"></i> <span class="text-sm font-bold opacity-70">Canlı Video</span></button>
                    <button class="flex items-center gap-2 hover:bg-white/5 px-3 py-2 rounded-lg transition"><i data-lucide="image" class="w-6 h-6 text-green-500"></i> <span class="text-sm font-bold opacity-70">Fotoğraf/Video</span></button>
                    <button class="flex items-center gap-2 hover:bg-white/5 px-3 py-2 rounded-lg transition"><i data-lucide="smile" class="w-6 h-6 text-yellow-500"></i> <span class="text-sm font-bold opacity-70">His/Hareket</span></button>
                </div>
            </div>

            <!-- POSTLAR (ÜRÜNLER) -->
            <?php foreach($feedPosts as $post): 
                $img = htmlspecialchars($post['image']);
                $timeAgo = '2 saat önce'; // Basitlik için
                $likeCount = rand(10, 500);
            ?>
            <div class="<?= $tema['card_bg'] ?> rounded-xl mb-4 border <?= $tema['border'] ?> shadow-md overflow-hidden">
                <!-- Header -->
                <div class="p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <a href="#" class="relative">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($post['username']) ?>&background=random" class="w-10 h-10 rounded-full border border-white/10">
                            <?php if($post['role']=='admin'): ?><div class="absolute -bottom-1 -right-1 bg-blue-600 rounded-full p-0.5 border border-black"><i data-lucide="check" class="w-2 h-2 text-white"></i></div><?php endif; ?>
                        </a>
                        <div>
                            <div class="text-sm font-bold leading-none hover:underline cursor-pointer">
                                <?= htmlspecialchars($post['full_name'] ?: $post['username']) ?>
                                <?php if($post['role']=='seller'): ?><span class="text-blue-400 text-xs font-normal ml-1 flex-inline items-center gap-1"><i data-lucide="store" class="w-3 h-3 inline"></i> Satıcı</span><?php endif; ?>
                            </div>
                            <div class="text-xs opacity-50 mt-1 flex items-center gap-1">
                                <?= date('d F \s\a\a\t H:i', strtotime($post['created_at'])) ?> · <i data-lucide="globe" class="w-3 h-3"></i>
                            </div>
                        </div>
                    </div>
                    <button class="p-2 hover:bg-white/10 rounded-full transition"><i data-lucide="more-horizontal" class="w-5 h-5 opacity-60"></i></button>
                </div>

                <!-- Text Content -->
                <div class="px-4 pb-3">
                    <p class="text-sm mb-2">📢 <span class="font-bold"><?= htmlspecialchars($post['name']) ?></span> satışa çıktı!</p>
                    <p class="text-sm opacity-80"><?= mb_substr(htmlspecialchars($post['description']), 0, 150) ?>...</p>
                    <div class="mt-2 text-lg font-bold text-green-400"><?= number_format($post['price'], 0, ',', '.') ?> ₺</div>
                </div>

                <!-- Image/Media -->
                <?php if(!empty($img)): ?>
                <div class="w-full bg-black/50 relative group cursor-pointer">
                    <img src="<?= $img ?>" class="w-full max-h-[500px] object-contain" onerror="this.src='https://placehold.co/600x400?text=Resim+Yok'">
                    <a href="urun_detay.php?id=<?= $post['id'] ?>" class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition flex items-center justify-center">
                        <span class="bg-blue-600 text-white px-6 py-2 rounded-full font-bold shadow-lg opacity-0 group-hover:opacity-100 transition transform translate-y-4 group-hover:translate-y-0">Ürüne Git</span>
                    </a>
                </div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="px-4 py-2 flex justify-between items-center text-xs opacity-60 border-b border-white/5">
                    <div class="flex items-center gap-1">
                        <div class="flex -space-x-1">
                            <div class="w-4 h-4 bg-blue-500 rounded-full flex items-center justify-center border border-gray-900"><i data-lucide="thumbs-up" class="w-2 h-2 text-white fill-current"></i></div>
                            <div class="w-4 h-4 bg-red-500 rounded-full flex items-center justify-center border border-gray-900"><i data-lucide="heart" class="w-2 h-2 text-white fill-current"></i></div>
                        </div>
                        <span><?= $likeCount ?></span>
                    </div>
                    <div class="flex gap-3">
                        <span><?= $post['comment_count'] ?> yorum</span>
                        <span><?= rand(1, 20) ?> paylaşım</span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="px-2 py-1 flex justify-between">
                    <button class="flex-1 flex items-center justify-center gap-2 py-2 hover:bg-white/5 rounded-lg transition group" onclick="this.classList.toggle('text-blue-500')">
                        <i data-lucide="thumbs-up" class="w-5 h-5 group-hover:scale-110 transition"></i> <span class="text-sm font-bold opacity-80">Beğen</span>
                    </button>
                    <button class="flex-1 flex items-center justify-center gap-2 py-2 hover:bg-white/5 rounded-lg transition">
                        <i data-lucide="message-square" class="w-5 h-5"></i> <span class="text-sm font-bold opacity-80">Yorum Yap</span>
                    </button>
                    <button class="flex-1 flex items-center justify-center gap-2 py-2 hover:bg-white/5 rounded-lg transition">
                        <i data-lucide="share-2" class="w-5 h-5"></i> <span class="text-sm font-bold opacity-80">Paylaş</span>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="text-center py-4 opacity-50 text-sm">Daha fazla gönderi yok.</div>

        </div>

        <!-- 3. SAĞ SIDEBAR (Kişiler / Sponsorlu) -->
        <div class="hidden lg:block w-[280px] xl:w-[360px] h-[calc(100vh-80px)] sticky top-20 overflow-y-auto fb-scroll pl-2">
            
            <!-- Sponsorlu -->
            <div class="mb-6 border-b border-white/10 pb-4">
                <h3 class="text-sm font-bold opacity-60 mb-3">Sponsorlu</h3>
                <a href="#" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/5 transition group">
                    <img src="https://picsum.photos/120/120?random=99" class="w-28 h-28 rounded-lg object-cover">
                    <div>
                        <div class="text-sm font-bold group-hover:underline">Süper İndirimler</div>
                        <div class="text-xs opacity-60">neonpazar.com</div>
                    </div>
                </a>
            </div>

            <!-- Kişiler -->
            <div>
                <div class="flex justify-between items-center mb-2 pr-2">
                    <h3 class="text-sm font-bold opacity-60">Kişiler</h3>
                    <div class="flex gap-2">
                        <i data-lucide="video" class="w-4 h-4 opacity-50 hover:opacity-100 cursor-pointer"></i>
                        <i data-lucide="search" class="w-4 h-4 opacity-50 hover:opacity-100 cursor-pointer"></i>
                        <i data-lucide="more-horizontal" class="w-4 h-4 opacity-50 hover:opacity-100 cursor-pointer"></i>
                    </div>
                </div>
                
                <ul class="space-y-1">
                    <?php foreach($contacts as $contact): ?>
                    <li class="flex items-center gap-3 p-2 rounded-lg hover:bg-white/5 cursor-pointer group">
                        <div class="relative">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($contact['username']) ?>&background=random" class="w-9 h-9 rounded-full border border-transparent group-hover:border-white/10 transition">
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-500 border-2 border-gray-900 rounded-full"></span>
                        </div>
                        <span class="text-sm font-medium opacity-90"><?= htmlspecialchars($contact['username']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        </div>

    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>