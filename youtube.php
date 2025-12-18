<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// --- VERİ ÇEKME ---

// 1. Ana Video (Rastgele bir ürün seçelim veya ID ile alalım)
$mainId = isset($_GET['v']) ? $_GET['v'] : null;

if ($mainId) {
    $sql = "SELECT p.*, u.username, u.full_name, u.role, u.id as seller_id 
            FROM products p JOIN users u ON p.owner_id = u.id 
            WHERE p.id = :id AND u.status = 'active'";
    $stmt = $db->prepare($sql);
    $stmt->execute(['id' => $mainId]);
    $mainVideo = $stmt->fetch(PDO::FETCH_ASSOC);
} 

// Eğer ID yoksa veya ürün bulunamazsa rastgele bir tane getir
if (!$mainId || !$mainVideo) {
    $sql = "SELECT p.*, u.username, u.full_name, u.role, u.id as seller_id 
            FROM products p JOIN users u ON p.owner_id = u.id 
            WHERE u.status = 'active' 
            ORDER BY RAND() LIMIT 1";
    $mainVideo = $db->query($sql)->fetch(PDO::FETCH_ASSOC);
}

// 2. Yan Liste (Sıradaki Videolar)
$nextVideosSql = "SELECT p.*, u.username FROM products p 
                  JOIN users u ON p.owner_id = u.id 
                  WHERE u.status = 'active' AND p.id != :id 
                  ORDER BY RAND() LIMIT 10";
$stmt = $db->prepare($nextVideosSql);
$stmt->execute(['id' => $mainVideo['id']]);
$nextVideos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Yorumlar
$commentsSql = "SELECT r.*, u.username FROM product_reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.product_id = :id ORDER BY r.created_at DESC";
$stmt = $db->prepare($commentsSql);
$stmt->execute(['id' => $mainVideo['id']]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Görüntülenme Sayısı Simülasyonu
$views = number_format(rand(1000, 500000), 0, ',', '.');
$likes = number_format(rand(100, 5000), 0, ',', '.');
$subs = number_format(rand(100, 10000), 0, ',', '.');

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($mainVideo['name']) ?> - NeonTube</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        .yt-scroll::-webkit-scrollbar { width: 8px; }
        .yt-scroll::-webkit-scrollbar-track { background: transparent; }
        .yt-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 20px; }
        .yt-scroll:hover::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.3); }
        
        .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col overflow-hidden">

    <!-- NAVBAR -->
    <nav class="sticky top-0 z-50 <?= $tema['card_bg'] ?> border-b <?= $tema['border'] ?> shadow-md h-14 flex items-center justify-between px-4 shrink-0">
        
        <div class="flex items-center gap-4">
            <button class="p-2 hover:bg-white/10 rounded-full transition"><i data-lucide="menu" class="w-6 h-6"></i></button>
            <a href="index.php" class="flex items-center gap-1 group" title="Ana Sayfaya Dön">
                <div class="bg-red-600 text-white p-1 rounded-lg shadow-lg group-hover:rotate-12 transition">
                    <i data-lucide="play" class="w-4 h-4 fill-white"></i>
                </div>
                <span class="text-lg font-black tracking-tighter hidden md:block">NeonTube</span>
            </a>
        </div>

        <div class="hidden md:flex items-center w-1/2 max-w-[600px]">
            <div class="flex w-full">
                <input type="text" placeholder="Ara" class="w-full bg-black/20 border border-white/10 rounded-l-full py-2 px-4 focus:border-blue-500 outline-none transition placeholder-gray-500">
                <button class="bg-white/5 border border-l-0 border-white/10 rounded-r-full px-5 hover:bg-white/10 transition"><i data-lucide="search" class="w-5 h-5 opacity-60"></i></button>
            </div>
            <button class="ml-4 p-2 bg-black/20 rounded-full hover:bg-white/10 transition"><i data-lucide="mic" class="w-5 h-5"></i></button>
        </div>

        <div class="flex items-center gap-2">
            <button class="p-2 hover:bg-white/10 rounded-full transition hidden md:block"><i data-lucide="video" class="w-6 h-6"></i></button>
            <button class="p-2 hover:bg-white/10 rounded-full transition hidden md:block"><i data-lucide="bell" class="w-6 h-6"></i></button>
            
            <?php if($currentUser): ?>
                <a href="profil.php" class="ml-2 w-8 h-8 rounded-full overflow-hidden border border-white/10">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($currentUser['username']) ?>&background=random" class="w-full h-full object-cover">
                </a>
            <?php else: ?>
                <a href="giris.php" class="flex items-center gap-2 border border-white/20 text-blue-400 px-3 py-1.5 rounded-full hover:bg-blue-400/10 transition text-sm font-bold ml-2">
                    <i data-lucide="user-circle" class="w-5 h-5"></i> Oturum aç
                </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- ANA İÇERİK -->
    <div class="flex flex-1 overflow-y-auto yt-scroll">
        <div class="container mx-auto p-4 md:p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- SOL TARA (VİDEO VE DETAYLAR) -->
            <div class="lg:col-span-2">
                
                <!-- Video Player -->
                <div class="w-full aspect-video bg-black rounded-xl overflow-hidden shadow-2xl relative group mb-4">
                    <?php 
                        $ext = pathinfo($mainVideo['image'], PATHINFO_EXTENSION);
                        if(in_array($ext, ['mp4','webm'])): 
                    ?>
                        <video src="<?= $mainVideo['image'] ?>" class="w-full h-full object-contain" controls autoplay></video>
                    <?php else: ?>
                        <!-- Resim varsa fake player yapıyoruz -->
                        <img src="<?= $mainVideo['image'] ?>" class="w-full h-full object-cover opacity-80" onerror="this.src='https://placehold.co/1280x720?text=Video+Yok'">
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <div class="w-20 h-20 bg-black/60 rounded-full flex items-center justify-center backdrop-blur-sm border border-white/20 shadow-xl group-hover:scale-110 transition">
                                <i data-lucide="play" class="w-10 h-10 fill-white ml-1"></i>
                            </div>
                        </div>
                        <!-- Progress Bar -->
                        <div class="absolute bottom-0 left-0 w-full h-1 bg-white/20">
                            <div class="h-full bg-red-600 w-1/3 relative">
                                <div class="absolute right-0 -top-1 w-3 h-3 bg-red-600 rounded-full shadow opacity-0 group-hover:opacity-100 transition"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Video Başlık -->
                <h1 class="text-xl font-bold mb-2 line-clamp-2"><?= htmlspecialchars($mainVideo['name']) ?> - İnceleme ve Kutu Açılışı</h1>
                
                <!-- Video Altı Kontroller -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-white/10">
                    
                    <!-- Kanal Bilgisi -->
                    <div class="flex items-center gap-3">
                        <a href="index.php?seller_id=<?= $mainVideo['seller_id'] ?>">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($mainVideo['username']) ?>&background=random" class="w-10 h-10 rounded-full">
                        </a>
                        <div>
                            <a href="index.php?seller_id=<?= $mainVideo['seller_id'] ?>" class="font-bold text-sm hover:text-gray-300 block">
                                <?= htmlspecialchars($mainVideo['full_name'] ?: $mainVideo['username']) ?>
                                <i data-lucide="check-circle" class="w-3 h-3 inline text-gray-400"></i>
                            </a>
                            <span class="text-xs opacity-60"><?= $subs ?> abone</span>
                        </div>
                        <button class="ml-4 bg-white text-black px-4 py-2 rounded-full text-sm font-bold hover:bg-gray-200 transition">Abone Ol</button>
                    </div>

                    <!-- Butonlar -->
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                        <div class="flex items-center bg-white/10 rounded-full overflow-hidden">
                            <button class="flex items-center gap-2 px-4 py-2 hover:bg-white/10 transition border-r border-white/10">
                                <i data-lucide="thumbs-up" class="w-5 h-5"></i> <span class="text-sm font-bold"><?= $likes ?></span>
                            </button>
                            <button class="px-4 py-2 hover:bg-white/10 transition"><i data-lucide="thumbs-down" class="w-5 h-5"></i></button>
                        </div>
                        <button class="flex items-center gap-2 px-4 py-2 bg-white/10 rounded-full hover:bg-white/20 transition text-sm font-bold">
                            <i data-lucide="share-2" class="w-5 h-5"></i> Paylaş
                        </button>
                        <a href="urun_detay.php?id=<?= $mainVideo['id'] ?>" class="flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-500 text-white rounded-full transition text-sm font-bold shadow-lg shadow-green-500/20">
                            <i data-lucide="shopping-bag" class="w-5 h-5"></i> Satın Al (<?= number_format($mainVideo['price'], 0) ?>₺)
                        </a>
                    </div>
                </div>

                <!-- Açıklama -->
                <div class="mt-4 bg-white/5 rounded-xl p-3 text-sm cursor-pointer hover:bg-white/10 transition group">
                    <div class="font-bold mb-1 opacity-90"><?= $views ?> görüntüleme · <?= date('d M Y', strtotime($mainVideo['created_at'])) ?></div>
                    <p class="opacity-80 leading-relaxed">
                        <?= nl2br(htmlspecialchars($mainVideo['description'])) ?>
                        <br><br>
                        Bu ürünü NeonPazar güvencesiyle hemen satın almak için yukarıdaki butona tıklayabilirsiniz.
                    </p>
                    <span class="block mt-2 font-bold opacity-60 group-hover:opacity-100 transition">Daha fazla göster</span>
                </div>

                <!-- Yorumlar -->
                <div class="mt-6">
                    <div class="flex items-center gap-8 mb-6">
                        <h3 class="text-xl font-bold"><?= count($comments) ?> Yorum</h3>
                        <div class="flex items-center gap-2 text-sm font-bold cursor-pointer opacity-80 hover:opacity-100"><i data-lucide="align-left" class="w-5 h-5"></i> Sıralama ölçütü</div>
                    </div>

                    <!-- Yorum Yap -->
                    <div class="flex gap-4 mb-8">
                        <div class="w-10 h-10 rounded-full bg-<?= $currentUser ? 'blue' : 'gray' ?>-500 flex items-center justify-center font-bold text-white shrink-0">
                            <?= $currentUser ? strtoupper(substr($currentUser['username'],0,1)) : '?' ?>
                        </div>
                        <div class="flex-grow">
                            <input type="text" placeholder="Yorum ekle..." class="w-full bg-transparent border-b border-white/10 focus:border-white outline-none pb-1 transition text-sm mb-2">
                            <div class="flex justify-end gap-2">
                                <button class="px-4 py-2 rounded-full hover:bg-white/10 text-sm font-bold transition">İptal</button>
                                <button class="px-4 py-2 rounded-full bg-white/10 text-gray-500 text-sm font-bold cursor-not-allowed">Yorum Yap</button>
                            </div>
                        </div>
                    </div>

                    <!-- Yorum Listesi -->
                    <div class="space-y-6">
                        <?php foreach($comments as $comment): ?>
                        <div class="flex gap-4">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($comment['username']) ?>&background=random" class="w-10 h-10 rounded-full">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-bold text-white">@<?= htmlspecialchars($comment['username']) ?></span>
                                    <span class="text-xs opacity-60"><?= date('d.m.Y', strtotime($comment['created_at'])) ?></span>
                                </div>
                                <p class="text-sm opacity-90 mb-2"><?= htmlspecialchars($comment['comment']) ?></p>
                                <div class="flex items-center gap-4 text-xs opacity-70">
                                    <button class="flex items-center gap-1 hover:text-white"><i data-lucide="thumbs-up" class="w-4 h-4"></i> <?= rand(0, 50) ?></button>
                                    <button class="hover:text-white"><i data-lucide="thumbs-down" class="w-4 h-4"></i></button>
                                    <button class="font-bold hover:text-white">Yanıtla</button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <!-- SAĞ TARAF (SIRADAKİ VİDEOLAR) -->
            <div>
                <div class="flex gap-2 mb-4 overflow-x-auto no-scrollbar pb-2">
                    <button class="px-3 py-1.5 bg-white text-black rounded-lg text-sm font-bold whitespace-nowrap">Tümü</button>
                    <button class="px-3 py-1.5 bg-white/10 hover:bg-white/20 rounded-lg text-sm font-bold whitespace-nowrap transition">Sizin için</button>
                    <button class="px-3 py-1.5 bg-white/10 hover:bg-white/20 rounded-lg text-sm font-bold whitespace-nowrap transition">İzlenenler</button>
                </div>

                <div class="space-y-3">
                    <?php foreach($nextVideos as $video): 
                        $img = htmlspecialchars($video['image']);
                        $isMedia = in_array(pathinfo($img, PATHINFO_EXTENSION), ['mp4','webm']);
                    ?>
                    <a href="youtube.php?v=<?= $video['id'] ?>" class="flex gap-2 group cursor-pointer">
                        <div class="relative w-40 h-24 shrink-0 rounded-xl overflow-hidden bg-black/50">
                            <?php if($isMedia): ?>
                                <video src="<?= $img ?>" class="w-full h-full object-cover"></video>
                            <?php else: ?>
                                <img src="<?= $img ?>" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" onerror="this.src='https://placehold.co/320x180?text=Video'">
                            <?php endif; ?>
                            <span class="absolute bottom-1 right-1 bg-black/80 text-white text-[10px] font-bold px-1 rounded">
                                <?= rand(2, 15) ?>:<?= str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT) ?>
                            </span>
                        </div>
                        <div class="flex flex-col gap-1 pr-2">
                            <h4 class="text-sm font-bold line-clamp-2 leading-tight group-hover:text-blue-400 transition"><?= htmlspecialchars($video['name']) ?></h4>
                            <div class="text-xs opacity-60 hover:text-white transition"><?= htmlspecialchars($video['username']) ?></div>
                            <div class="text-xs opacity-60"><?= rand(1, 999) ?>B görüntüleme · <?= rand(1, 11) ?> ay önce</div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>