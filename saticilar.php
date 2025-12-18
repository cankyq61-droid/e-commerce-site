<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// EN AZ 1 ÜRÜNÜ OLAN KULLANICILARI ÇEK
// Hem ürün sayısını (product_count) hem de 
// ürünlere yapılan yorumların ortalamasını (avg_score) çekiyoruz.
$query = "
    SELECT DISTINCT u.id, u.username, u.full_name, u.role, u.email, u.phone,
    (SELECT COUNT(*) FROM products WHERE owner_id = u.id) as product_count,
    (
        SELECT AVG(r.rating) 
        FROM product_reviews r 
        JOIN products pr ON r.product_id = pr.id 
        WHERE pr.owner_id = u.id
    ) as avg_score
    FROM users u
    JOIN products p ON u.id = p.owner_id
    WHERE u.status = 'active'
    ORDER BY product_count DESC
";
$sellers = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Satıcılar - NeonPazar</title>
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
            <h1 class="text-4xl md:text-5xl font-black mb-4 <?= $tema['accent_text'] ?>">Mağazalar</h1>
            <p class="opacity-60 max-w-2xl mx-auto">Güvenilir satıcılarımızın mağazalarını keşfedin ve favori ürünlerinize ulaşın.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach($sellers as $seller): ?>
                <a href="index.php?seller_id=<?= $seller['id'] ?>" class="block group">
                    <div class="<?= $tema['card_bg'] ?> p-8 rounded-3xl border <?= $tema['border'] ?> shadow-xl relative overflow-hidden transform group-hover:-translate-y-2 transition duration-300">
                        
                        <!-- Dekoratif Arka Plan -->
                        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br <?= $tema['gradient'] ?> opacity-10 rounded-bl-full group-hover:scale-110 transition"></div>

                        <div class="flex items-center gap-6 mb-6">
                            <!-- Avatar -->
                            <div class="w-20 h-20 rounded-2xl <?= $tema['primary'] ?> flex items-center justify-center text-3xl font-black text-white shadow-lg">
                                <?= strtoupper(substr($seller['username'], 0, 1)) ?>
                            </div>
                            <div>
                                <h3 class="text-xl font-black leading-tight"><?= htmlspecialchars($seller['full_name'] ?: $seller['username']) ?></h3>
                                <span class="text-xs font-bold uppercase opacity-50 tracking-widest"><?= $seller['role'] == 'admin' ? 'Resmi Mağaza' : 'Onaylı Satıcı' ?></span>
                            </div>
                        </div>

                        <div class="space-y-3 border-t border-dashed <?= $tema['border'] ?> pt-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="opacity-60 flex items-center gap-2"><i data-lucide="package" class="w-4 h-4"></i> Ürün Sayısı</span>
                                <span class="font-bold"><?= $seller['product_count'] ?> Adet</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="opacity-60 flex items-center gap-2"><i data-lucide="star" class="w-4 h-4"></i> Puan</span>
                                
                                <?php 
                                    // Puan Hesaplama: Veritabanı 5 üzerinden, biz 10 üzerinden gösteriyoruz (x2)
                                    $hamPuan = $seller['avg_score'];
                                    if ($hamPuan) {
                                        $gosterilecekPuan = number_format($hamPuan * 2, 1) . '/10';
                                        $puanClass = 'text-yellow-500';
                                    } else {
                                        $gosterilecekPuan = 'Puan Yok';
                                        $puanClass = 'opacity-50 text-xs';
                                    }
                                ?>
                                
                                <span class="font-bold <?= $puanClass ?>"><?= $gosterilecekPuan ?></span>
                            </div>
                        </div>

                        <div class="mt-6 text-center">
                            <span class="inline-flex items-center gap-2 text-sm font-bold <?= $tema['accent_text'] ?> group-hover:underline">
                                MAĞAZAYI İNCELE <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </span>
                        </div>

                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    </div>

   <?php include 'footer.php'; ?>

    <script>lucide.createIcons();</script>
</body>
</html>