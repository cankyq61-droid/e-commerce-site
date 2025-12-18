<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// --- VERİ ÇEKME ---

// 1. Akış (Tweets) - Ürünleri tweet gibi çekiyoruz
$feedSql = "SELECT p.*, u.username, u.full_name, u.role, u.id as seller_id,
            (SELECT COUNT(*) FROM product_reviews WHERE product_id = p.id) as reply_count
            FROM products p 
            JOIN users u ON p.owner_id = u.id 
            WHERE u.status = 'active' 
            ORDER BY p.created_at DESC LIMIT 20";
$tweets = $db->query($feedSql)->fetchAll(PDO::FETCH_ASSOC);

// 2. Kimi Takip Etmeli (Who to follow)
$followSql = "SELECT username, full_name, id FROM users WHERE status = 'active' AND id != :uid ORDER BY RAND() LIMIT 3";
$stmt = $db->prepare($followSql);
$stmt->execute(['uid' => $currentUser['user_id'] ?? 0]);
$whoToFollow = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Gündem (Trends) - Mock Data
$trends = [
    ['topic' => 'Türkiye tarihinde gündem', 'title' => '#NeonPazar', 'posts' => '54.2B posts'],
    ['topic' => 'Teknoloji · Gündemdekiler', 'title' => 'iPhone 15 Pro', 'posts' => '12.5B posts'],
    ['topic' => 'Moda · Gündemdekiler', 'title' => 'Yaz İndirimi', 'posts' => '8.4B posts'],
    ['topic' => 'Sadece senin için', 'title' => 'Kargo Bedava', 'posts' => '2.1B posts'],
    ['topic' => 'İş Dünyası', 'title' => '#E-Ticaret', 'posts' => '15.6B posts'],
];

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NeonX / Ana Sayfa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex justify-center">

    <div class="flex w-full max-w-[1265px] min-h-screen">
        
        <!-- 1. SOL SIDEBAR (NAVİGASYON) -->
        <header class="hidden md:flex flex-col justify-between w-[88px] xl:w-[275px] h-screen sticky top-0 px-2 select-none border-r <?= $tema['border'] ?>">
            <div class="flex flex-col h-full overflow-y-auto no-scrollbar">
                
                <!-- Logo -->
                <div class="py-1 xl:py-1">
                    <a href="index.php" class="flex items-center justify-center xl:justify-start w-[50px] h-[50px] rounded-full hover:bg-white/10 transition xl:pl-2">
                        <span class="text-3xl font-black italic tracking-tighter">X</span>
                    </a>
                </div>

                <!-- Menü Linkleri -->
                <nav class="mt-2 flex flex-col gap-1 w-full">
                    <?php
                    $menuItems = [
                        ['icon' => 'home', 'label' => 'Ana Sayfa', 'active' => true],
                        ['icon' => 'search', 'label' => 'Keşfet', 'link' => 'index.php'],
                        ['icon' => 'bell', 'label' => 'Bildirimler'],
                        ['icon' => 'mail', 'label' => 'Mesajlar', 'link' => 'chat.php'],
                        ['icon' => 'list', 'label' => 'Listeler'],
                        ['icon' => 'bookmark', 'label' => 'Yer İşaretleri'],
                        ['icon' => 'users', 'label' => 'Topluluklar'],
                        ['icon' => 'user', 'label' => 'Profil', 'link' => 'profil.php'],
                        ['icon' => 'more-horizontal', 'label' => 'Daha Fazla'],
                    ];
                    
                    foreach($menuItems as $item): ?>
                    <a href="<?= $item['link'] ?? '#' ?>" class="flex items-center justify-center xl:justify-start gap-4 p-3 rounded-full hover:bg-white/10 transition group w-fit xl:w-full">
                        <div class="relative">
                            <i data-lucide="<?= $item['icon'] ?>" class="w-7 h-7 <?= isset($item['active']) ? 'stroke-[3px]' : '' ?>"></i>
                            <?php if($item['label'] == 'Bildirimler'): ?>
                                <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-blue-500 rounded-full border-2 border-black"></span>
                            <?php endif; ?>
                        </div>
                        <span class="hidden xl:block text-xl <?= isset($item['active']) ? 'font-bold' : 'font-normal' ?>"><?= $item['label'] ?></span>
                    </a>
                    <?php endforeach; ?>
                </nav>

                <!-- Gönder Butonu -->
                <button class="bg-blue-500 hover:bg-blue-600 text-white rounded-full p-4 xl:py-3 xl:px-8 mt-4 font-bold text-lg shadow-lg transition w-[52px] h-[52px] xl:w-[90%] flex items-center justify-center">
                    <i data-lucide="feather" class="w-6 h-6 xl:hidden"></i>
                    <span class="hidden xl:block">Gönder</span>
                </button>
            </div>

            <!-- Kullanıcı Profili (Alt) -->
            <?php if($currentUser): ?>
            <div class="mb-4 flex items-center justify-center xl:justify-between p-3 rounded-full hover:bg-white/10 transition cursor-pointer">
                <div class="flex items-center gap-3">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($currentUser['username']) ?>&background=random" class="w-10 h-10 rounded-full">
                    <div class="hidden xl:block leading-tight">
                        <div class="font-bold text-sm"><?= htmlspecialchars($currentUser['full_name'] ?: $currentUser['username']) ?></div>
                        <div class="text-sm opacity-50">@<?= htmlspecialchars($currentUser['username']) ?></div>
                    </div>
                </div>
                <i data-lucide="more-horizontal" class="w-4 h-4 hidden xl:block opacity-50"></i>
            </div>
            <?php else: ?>
            <div class="mb-4 p-2">
                <a href="giris.php" class="flex items-center justify-center border border-white/20 rounded-full py-2 font-bold hover:bg-white/10 transition">Giriş Yap</a>
            </div>
            <?php endif; ?>
        </header>

        <!-- 2. ORTA AKIŞ (FEED) -->
        <main class="flex-1 max-w-[600px] border-r <?= $tema['border'] ?> min-h-screen relative">
            
            <!-- Üst Header (Mobil/Masaüstü) -->
            <div class="sticky top-0 z-40 bg-black/60 backdrop-blur-md border-b <?= $tema['border'] ?>">
                <div class="flex px-4 h-[53px]">
                    <div class="flex-1 flex items-center justify-center font-bold text-sm relative cursor-pointer hover:bg-white/5 transition">
                        Sana Özel
                        <div class="absolute bottom-0 w-14 h-1 bg-blue-500 rounded-full"></div>
                    </div>
                    <div class="flex-1 flex items-center justify-center font-bold text-sm opacity-50 cursor-pointer hover:bg-white/5 transition">
                        Takip Edilenler
                    </div>
                </div>
            </div>

            <!-- Tweet Atma Alanı -->
            <div class="hidden md:flex p-4 border-b <?= $tema['border'] ?>">
                <img src="https://ui-avatars.com/api/?name=<?= $currentUser ? urlencode($currentUser['username']) : 'G' ?>&background=random" class="w-10 h-10 rounded-full mr-4">
                <div class="flex-1">
                    <input type="text" placeholder="Neler oluyor?" class="w-full bg-transparent text-xl outline-none placeholder-gray-500 mb-4">
                    <div class="flex items-center justify-between">
                        <div class="flex gap-1 text-blue-400">
                            <button class="p-2 hover:bg-blue-500/10 rounded-full transition"><i data-lucide="image" class="w-5 h-5"></i></button>
                            <button class="p-2 hover:bg-blue-500/10 rounded-full transition"><i data-lucide="file-bar-chart-2" class="w-5 h-5"></i></button>
                            <button class="p-2 hover:bg-blue-500/10 rounded-full transition"><i data-lucide="smile" class="w-5 h-5"></i></button>
                            <button class="p-2 hover:bg-blue-500/10 rounded-full transition"><i data-lucide="map-pin" class="w-5 h-5"></i></button>
                        </div>
                        <button class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-1.5 px-4 rounded-full disabled:opacity-50 transition text-sm">Gönder</button>
                    </div>
                </div>
            </div>

            <!-- Yeni Tweetler Göster -->
            <div class="border-b <?= $tema['border'] ?> py-3 text-center text-blue-400 text-sm cursor-pointer hover:bg-white/5 transition">
                35 yeni gönderiyi göster
            </div>

            <!-- TWEETLER -->
            <div>
                <?php foreach($tweets as $t): 
                    $likeCount = rand(10, 5000);
                    $rtCount = rand(1, 500);
                    $viewCount = rand(1000, 50000);
                    $timeAgo = rand(1, 59) . 'd'; // Dakika simülasyonu
                ?>
                <article class="flex gap-4 p-4 border-b <?= $tema['border'] ?> hover:bg-white/[0.02] transition cursor-pointer">
                    <div class="shrink-0">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($t['username']) ?>&background=random" class="w-10 h-10 rounded-full hover:opacity-80 transition">
                    </div>
                    <div class="flex-1 min-w-0">
                        <!-- Header -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1 text-sm truncate">
                                <span class="font-bold hover:underline"><?= htmlspecialchars($t['full_name'] ?: $t['username']) ?></span>
                                <?php if($t['role'] == 'admin' || $t['role'] == 'seller'): ?>
                                    <i data-lucide="badge-check" class="w-4 h-4 text-blue-500 fill-current"></i>
                                <?php endif; ?>
                                <span class="opacity-50">@<?= htmlspecialchars($t['username']) ?></span>
                                <span class="opacity-50">·</span>
                                <span class="opacity-50 hover:underline"><?= $timeAgo ?></span>
                            </div>
                            <button class="group p-2 -mr-2 rounded-full hover:bg-blue-500/10 transition">
                                <i data-lucide="more-horizontal" class="w-4 h-4 opacity-50 group-hover:text-blue-500"></i>
                            </button>
                        </div>

                        <!-- Content -->
                        <div class="text-sm md:text-[15px] mb-3 leading-normal">
                            <?= htmlspecialchars($t['name']) ?> 
                            <br>
                            <?= mb_substr(htmlspecialchars($t['description']), 0, 140) ?>... 
                            <a href="urun_detay.php?id=<?= $t['id'] ?>" class="text-blue-400 hover:underline">#NeonPazar</a> 
                            <a href="#" class="text-blue-400 hover:underline">#İndirim</a>
                        </div>

                        <!-- Image -->
                        <?php if(!empty($t['image'])): ?>
                        <div class="rounded-2xl overflow-hidden border border-white/10 mb-3 mt-2">
                            <img src="<?= htmlspecialchars($t['image']) ?>" class="w-full h-full object-cover max-h-[500px]" onerror="this.src='https://placehold.co/600x400?text=Resim+Yok'">
                            <div class="bg-black/80 px-3 py-1 text-xs font-bold text-white absolute bottom-2 left-2 rounded">
                                <?= number_format($t['price'], 0) ?> ₺
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Actions -->
                        <div class="flex justify-between items-center text-sm opacity-50 max-w-md">
                            <div class="flex items-center gap-1 group cursor-pointer hover:text-blue-400">
                                <div class="p-2 rounded-full group-hover:bg-blue-500/10 transition"><i data-lucide="message-circle" class="w-4 h-4"></i></div>
                                <span><?= $t['reply_count'] ?></span>
                            </div>
                            <div class="flex items-center gap-1 group cursor-pointer hover:text-green-400">
                                <div class="p-2 rounded-full group-hover:bg-green-500/10 transition"><i data-lucide="repeat" class="w-4 h-4"></i></div>
                                <span><?= $rtCount ?></span>
                            </div>
                            <div class="flex items-center gap-1 group cursor-pointer hover:text-pink-500" onclick="toggleLike(this)">
                                <div class="p-2 rounded-full group-hover:bg-pink-500/10 transition"><i data-lucide="heart" class="w-4 h-4 transition-transform duration-200"></i></div>
                                <span class="count"><?= $likeCount ?></span>
                            </div>
                            <div class="flex items-center gap-1 group cursor-pointer hover:text-blue-400 hidden sm:flex">
                                <div class="p-2 rounded-full group-hover:bg-blue-500/10 transition"><i data-lucide="bar-chart-2" class="w-4 h-4"></i></div>
                                <span><?= number_format($viewCount/1000, 1) ?>B</span>
                            </div>
                            <div class="flex items-center gap-1 group cursor-pointer hover:text-blue-400">
                                <div class="p-2 rounded-full group-hover:bg-blue-500/10 transition"><i data-lucide="share" class="w-4 h-4"></i></div>
                            </div>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <!-- Mobil Alt Bar -->
            <div class="fixed bottom-0 w-full h-[53px] bg-black border-t border-white/20 flex justify-around items-center md:hidden z-50">
                <a href="#" class="p-2"><i data-lucide="home" class="w-6 h-6"></i></a>
                <a href="index.php" class="p-2 opacity-50"><i data-lucide="search" class="w-6 h-6"></i></a>
                <a href="#" class="p-2 opacity-50"><i data-lucide="bell" class="w-6 h-6"></i></a>
                <a href="chat.php" class="p-2 opacity-50"><i data-lucide="mail" class="w-6 h-6"></i></a>
            </div>
        </main>

        <!-- 3. SAĞ SIDEBAR (WIDGETS) -->
        <aside class="hidden lg:block w-[350px] pl-8 py-4 h-screen sticky top-0">
            
            <!-- Arama -->
            <div class="relative mb-4 group">
                <i data-lucide="search" class="w-4 h-4 absolute left-4 top-3.5 opacity-50 group-focus-within:text-blue-500 group-focus-within:opacity-100 transition"></i>
                <input type="text" placeholder="Ara" class="w-full bg-[#202327] border border-transparent focus:border-blue-500/50 focus:bg-black rounded-full py-3 pl-12 pr-4 text-sm outline-none transition">
            </div>

            <!-- Gündem -->
            <div class="bg-[#16181c] rounded-2xl overflow-hidden mb-4 border border-white/5">
                <h2 class="text-xl font-extrabold px-4 py-3">İlginizi çekebilecek gündemler</h2>
                
                <?php foreach($trends as $trend): ?>
                <div class="px-4 py-3 hover:bg-white/[0.03] transition cursor-pointer relative">
                    <div class="text-[13px] opacity-50 flex justify-between">
                        <span><?= $trend['topic'] ?></span>
                        <i data-lucide="more-horizontal" class="w-4 h-4 hover:text-blue-400"></i>
                    </div>
                    <div class="font-bold text-[15px] my-0.5"><?= $trend['title'] ?></div>
                    <div class="text-[13px] opacity-50"><?= $trend['posts'] ?></div>
                </div>
                <?php endforeach; ?>
                
                <div class="px-4 py-4 text-blue-400 text-sm hover:bg-white/[0.03] cursor-pointer transition">
                    Daha fazla göster
                </div>
            </div>

            <!-- Kimi Takip Etmeli -->
            <div class="bg-[#16181c] rounded-2xl overflow-hidden border border-white/5">
                <h2 class="text-xl font-extrabold px-4 py-3">Kimi takip etmeli</h2>
                
                <?php foreach($whoToFollow as $user): ?>
                <div class="px-4 py-3 hover:bg-white/[0.03] transition cursor-pointer flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 overflow-hidden">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($user['username']) ?>&background=random" class="w-10 h-10 rounded-full shrink-0">
                        <div class="leading-tight truncate">
                            <div class="font-bold text-sm truncate hover:underline"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></div>
                            <div class="text-[13px] opacity-50">@<?= htmlspecialchars($user['username']) ?></div>
                        </div>
                    </div>
                    <button class="bg-white text-black px-4 py-1.5 rounded-full text-sm font-bold hover:bg-gray-200 transition shrink-0">Takip et</button>
                </div>
                <?php endforeach; ?>

                <div class="px-4 py-4 text-blue-400 text-sm hover:bg-white/[0.03] cursor-pointer transition">
                    Daha fazla göster
                </div>
            </div>

            <div class="mt-4 text-[13px] opacity-40 px-4 leading-normal">
                Hizmet Şartları Gizlilik Politikası Çerez Politikası İletişim Bilgileri Reklam Bilgisi
                <br>© 2025 NeonX Corp.
            </div>

        </aside>

    </div>

    <script>
        lucide.createIcons();

        function toggleLike(btn) {
            const icon = btn.querySelector('svg');
            const countSpan = btn.querySelector('.count');
            let count = parseInt(countSpan.innerText.replace('.',''));

            if (btn.classList.contains('text-pink-500')) {
                // Unlike
                btn.classList.remove('text-pink-500');
                icon.classList.remove('fill-current');
                countSpan.innerText = count - 1;
            } else {
                // Like
                btn.classList.add('text-pink-500');
                icon.classList.add('fill-current');
                icon.style.transform = 'scale(1.2)';
                setTimeout(() => icon.style.transform = 'scale(1)', 200);
                countSpan.innerText = count + 1;
            }
        }
    </script>
</body>
</html>