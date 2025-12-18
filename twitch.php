<?php
include 'baglanti.php';

$tema = getActiveTheme($db, $THEMES);
$currentUser = isset($_SESSION['user_id']) ? $_SESSION : null;

// --- MOCK DATA (Gerçekçi görünmesi için rastgele veriler) ---
$streamTitles = [
    "🔥 Büyük İndirim Gecesi! | Sürpriz Ürünler",
    "Yeni Sezon Ürünlerini İnceliyoruz 📦",
    "Teknoloji Sohbetleri ve Soru-Cevap 🤖",
    "Gece Pazarı: Stokları Eritiyoruz! 💸",
    "Efsane Cuma Başladı! Kaçırmayın 🚀"
];

$games = ["Just Chatting", "Teknoloji", "Moda", "Retro Gaming", "E-Ticaret"];

// --- SATICILARI ÇEK (YAN MENÜ İÇİN) ---
// Sadece aktif satıcıları çekiyoruz
$query = "SELECT username, full_name, id FROM users WHERE role = 'seller' AND status = 'active' LIMIT 10";
$sellers = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NeonLive - Canlı Yayınlar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        /* Özel Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(0,0,0,0.1); }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.4); }

        .chat-message { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .live-badge { animation: pulse-red 2s infinite; }
        @keyframes pulse-red { 0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); } 70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); } 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); } }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> h-screen flex flex-col overflow-hidden">

    <!-- NAVBAR -->
    <nav class="sticky top-0 z-50 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> backdrop-blur-md shrink-0">
        <div class="px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-6">
                <a href="index.php" class="flex items-center gap-2 group">
                    <div class="<?= $tema['primary'] ?> p-1.5 rounded-lg text-white shadow-lg group-hover:rotate-12 transition">
                        <i data-lucide="twitch" class="w-5 h-5"></i>
                    </div>
                    <span class="text-xl font-black tracking-widest uppercase <?= $tema['accent_text'] ?>">
                        Neon<span class="text-white">Live</span>
                    </span>
                </a>
                <div class="hidden md:flex gap-4 text-sm font-bold opacity-60">
                    <a href="#" class="hover:text-purple-400 transition hover:opacity-100">Göz At</a>
                    <a href="#" class="hover:text-purple-400 transition hover:opacity-100">Esports</a>
                    <a href="#" class="hover:text-purple-400 transition hover:opacity-100">Müzik</a>
                </div>
            </div>

            <!-- Arama -->
            <div class="hidden md:block w-1/3">
                <div class="relative group">
                    <input type="text" placeholder="Kanal veya oyun ara..." class="w-full bg-black/20 border border-white/10 rounded-lg py-2 pl-10 pr-4 focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none transition text-sm text-white placeholder-gray-500">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-2.5 text-gray-500 group-focus-within:text-purple-400"></i>
                </div>
            </div>

            <!-- Kullanıcı -->
            <div class="flex items-center gap-3">
                <?php if($currentUser): ?>
                    <div class="flex items-center gap-2 bg-white/5 px-3 py-1.5 rounded-full border border-white/5">
                        <div class="w-6 h-6 rounded-full bg-gradient-to-tr from-purple-500 to-pink-500 flex items-center justify-center text-[10px] font-bold text-white">
                            <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
                        </div>
                        <span class="text-xs font-bold"><?= $currentUser['username'] ?></span>
                    </div>
                    <a href="cikis.php" class="p-2 hover:bg-white/10 rounded-lg transition" title="Çıkış"><i data-lucide="log-out" class="w-5 h-5"></i></a>
                <?php else: ?>
                    <a href="giris.php" class="bg-purple-600 hover:bg-purple-500 text-white px-4 py-1.5 rounded text-sm font-bold transition">Giriş Yap</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- ANA İÇERİK (GRID LAYOUT) -->
    <div class="flex flex-1 overflow-hidden">
        
        <!-- 1. SOL SIDEBAR (ÖNERİLEN KANALLAR) -->
        <div class="w-16 md:w-60 <?= $tema['card_bg'] ?> border-r <?= $tema['border'] ?> flex flex-col shrink-0 transition-all duration-300">
            <div class="p-3 md:p-4 border-b border-white/5 hidden md:flex justify-between items-center">
                <span class="text-xs font-bold uppercase opacity-60">Önerilen Kanallar</span>
                <i data-lucide="video" class="w-4 h-4 opacity-40"></i>
            </div>
            
            <div class="overflow-y-auto flex-1 p-2 space-y-1">
                <?php foreach($sellers as $index => $seller): 
                    $viewers = rand(100, 15000);
                    $category = $games[array_rand($games)];
                    $isLive = true; 
                ?>
                <a href="#" class="flex items-center gap-3 p-2 rounded-lg hover:bg-white/10 transition group">
                    <div class="relative shrink-0">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($seller['username']) ?>&background=random&color=fff" class="w-8 h-8 md:w-8 md:h-8 rounded-full shadow-sm group-hover:ring-2 ring-purple-500 transition">
                        <?php if($isLive): ?>
                            <span class="absolute -bottom-1 -right-1 w-2.5 h-2.5 bg-red-500 border-2 border-gray-900 rounded-full"></span>
                        <?php endif; ?>
                    </div>
                    <div class="hidden md:block overflow-hidden">
                        <div class="flex items-center justify-between">
                            <div class="text-sm font-bold truncate w-24 leading-tight"><?= htmlspecialchars($seller['username']) ?></div>
                            <div class="flex items-center gap-1 text-xs opacity-60">
                                <span class="w-1.5 h-1.5 bg-red-500 rounded-full inline-block"></span>
                                <?= number_format($viewers/1000, 1) ?>B
                            </div>
                        </div>
                        <div class="text-[10px] opacity-50 truncate"><?= $category ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 2. ORTA ALAN (VİDEO PLAYER) -->
        <div class="flex-1 flex flex-col overflow-y-auto bg-black relative custom-scrollbar">
            
            <!-- Video Container -->
            <div class="w-full aspect-video bg-black relative shadow-2xl group">
                <!-- Fake Video (YouTube Embed - Muted) -->
                <iframe class="w-full h-full pointer-events-none" 
                    src="https://www.youtube.com/embed/jfKfPfyJRdk?autoplay=1&mute=1&controls=0&loop=1&playlist=jfKfPfyJRdk" 
                    title="Live Stream" frameborder="0" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen>
                </iframe>
                
                <!-- Overlay UI -->
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition duration-300 flex flex-col justify-end p-6 pointer-events-none">
                    <div class="flex items-center gap-4 pointer-events-auto">
                        <button class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white backdrop-blur"><i data-lucide="play" class="w-5 h-5 fill-current"></i></button>
                        <button class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white backdrop-blur"><i data-lucide="volume-x" class="w-5 h-5"></i></button>
                        <div class="bg-red-600 px-3 py-1 rounded text-xs font-bold text-white uppercase live-badge">CANLI</div>
                        <div class="flex-grow"></div>
                        <button class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white backdrop-blur"><i data-lucide="settings" class="w-5 h-5"></i></button>
                        <button class="p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white backdrop-blur"><i data-lucide="maximize" class="w-5 h-5"></i></button>
                    </div>
                </div>
            </div>

            <!-- Yayın Bilgileri -->
            <div class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-4">
                        <div class="w-16 h-16 rounded-full p-0.5 bg-gradient-to-tr from-purple-500 to-pink-500 shrink-0">
                            <img src="https://ui-avatars.com/api/?name=Admin&background=000&color=fff" class="w-full h-full rounded-full border-2 border-black">
                        </div>
                        <div>
                            <h1 class="text-xl md:text-2xl font-bold leading-tight mb-1 hover:text-purple-400 cursor-pointer transition">
                                <?= $streamTitles[0] ?>
                            </h1>
                            <div class="flex items-center gap-2 mb-2">
                                <a href="#" class="text-purple-400 hover:underline font-bold text-sm">NeonPazar Resmi</a>
                                <i data-lucide="check-circle" class="w-4 h-4 text-blue-400 fill-current"></i>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <span class="px-2 py-0.5 rounded-full bg-purple-500/20 text-purple-300 text-xs font-bold hover:bg-purple-500/30 cursor-pointer transition">E-Ticaret</span>
                                <span class="px-2 py-0.5 rounded-full bg-white/10 text-gray-300 text-xs font-bold hover:bg-white/20 cursor-pointer transition">Türkçe</span>
                                <span class="px-2 py-0.5 rounded-full bg-white/10 text-gray-300 text-xs font-bold hover:bg-white/20 cursor-pointer transition">İndirim</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-2 items-end">
                        <div class="flex items-center gap-2">
                            <button class="flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-500 text-white rounded-lg font-bold shadow-lg shadow-purple-900/20 transition">
                                <i data-lucide="heart" class="w-4 h-4"></i> <span class="hidden md:inline">Takip Et</span>
                            </button>
                            <button class="flex items-center gap-2 px-4 py-2 bg-white/10 hover:bg-white/20 text-white rounded-lg font-bold transition">
                                <i data-lucide="star" class="w-4 h-4"></i> <span class="hidden md:inline">Abone Ol</span>
                            </button>
                        </div>
                        <div class="flex items-center gap-2 text-red-500 font-bold text-sm">
                            <i data-lucide="users" class="w-4 h-4"></i> 12.458 İzleyici
                        </div>
                    </div>
                </div>

                <!-- Panel Alanı -->
                <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white/5 rounded-xl p-4 border border-white/5 hover:border-purple-500/30 transition">
                        <h3 class="font-bold text-lg mb-2 flex items-center gap-2"><i data-lucide="gift" class="text-purple-400"></i> Hediye Yağmuru</h3>
                        <p class="text-sm opacity-60">Yayın boyunca her 10 dakikada bir rastgele izleyiciye %50 indirim kuponu!</p>
                    </div>
                    <div class="bg-white/5 rounded-xl p-4 border border-white/5 hover:border-purple-500/30 transition">
                        <h3 class="font-bold text-lg mb-2 flex items-center gap-2"><i data-lucide="shopping-bag" class="text-green-400"></i> Vitrin Ürünleri</h3>
                        <p class="text-sm opacity-60">Şu an incelenen ürünleri hemen sepetine ekle, yayına özel fiyatı kaçırma.</p>
                    </div>
                    <div class="bg-white/5 rounded-xl p-4 border border-white/5 hover:border-purple-500/30 transition">
                        <h3 class="font-bold text-lg mb-2 flex items-center gap-2"><i data-lucide="message-square" class="text-blue-400"></i> Discord</h3>
                        <p class="text-sm opacity-60">Yayın sonrası sohbet ve çekilişler için Discord sunucumuza katılmayı unutma.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. SAĞ SIDEBAR (CANLI SOHBET) -->
        <div class="w-72 md:w-80 <?= $tema['card_bg'] ?> border-l <?= $tema['border'] ?> flex flex-col shrink-0 transition-all duration-300 absolute right-0 top-16 bottom-0 md:relative md:top-0 translate-x-full md:translate-x-0 z-40" id="chatPanel">
            
            <div class="p-3 border-b border-white/5 flex items-center justify-between bg-white/5">
                <span class="text-xs font-bold uppercase opacity-80 flex items-center gap-2"><i data-lucide="message-circle" class="w-4 h-4"></i> Yayım Sohbeti</span>
                <button class="opacity-50 hover:opacity-100 md:hidden" onclick="toggleChat()"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>

            <!-- Mesajlar Alanı -->
            <div id="chat-messages" class="flex-1 overflow-y-auto p-4 space-y-3 font-mono text-xs md:text-sm">
                <!-- Javascript ile doldurulacak -->
                <div class="text-center text-xs opacity-40 py-4">NeonLive Sohbetine Hoşgeldiniz!</div>
            </div>

            <!-- Input Alanı -->
            <div class="p-4 border-t border-white/5 bg-black/20">
                <?php if($currentUser): ?>
                    <form id="chat-form" class="relative">
                        <input type="text" id="chat-input" placeholder="Bir mesaj gönder..." class="w-full bg-white/5 border border-white/10 rounded-lg py-3 pl-3 pr-10 text-white focus:outline-none focus:ring-1 focus:ring-purple-500 focus:border-purple-500 transition text-sm">
                        <button type="button" class="absolute right-2 top-2 p-1 text-purple-400 hover:text-white transition"><i data-lucide="smile" class="w-5 h-5"></i></button>
                        
                        <div class="flex justify-between items-center mt-2">
                            <div class="flex gap-2">
                                <span class="bg-purple-600 px-2 py-0.5 rounded text-[10px] font-bold">100 Puan</span>
                            </div>
                            <button type="submit" class="bg-purple-600 hover:bg-purple-500 text-white px-3 py-1.5 rounded text-xs font-bold transition">Sohbet</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center p-2 bg-white/5 rounded-lg border border-white/5">
                        <p class="text-xs opacity-60 mb-2">Sohbete katılmak için giriş yapmalısın.</p>
                        <a href="giris.php" class="block w-full bg-purple-600 hover:bg-purple-500 text-white py-1.5 rounded text-xs font-bold transition">Giriş Yap</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- MOBİL CHAT TOGGLE BUTTON -->
        <button onclick="toggleChat()" class="md:hidden absolute right-4 bottom-4 z-50 bg-purple-600 p-3 rounded-full shadow-lg text-white">
            <i data-lucide="message-square" class="w-6 h-6"></i>
        </button>

    </div>

    <script>
        lucide.createIcons();

        // --- SOHBET SİMÜLASYONU ---
        const chatMessages = document.getElementById('chat-messages');
        const chatForm = document.getElementById('chat-form');
        const chatInput = document.getElementById('chat-input');
        const currentUser = "<?= $currentUser ? $currentUser['username'] : 'Misafir' ?>";
        const userColor = "<?= $currentUser ? '#a855f7' : '#9ca3af' ?>"; // Purple for user, gray for guest

        // Rastgele bot mesajları
        const botMessages = [
            {user: 'mert_kral', color: '#ef4444', text: 'İndirim kodu ne zaman gelecek?'},
            {user: 'ayse_1990', color: '#3b82f6', text: 'Ürün stokları yenilendi mi?'},
            {user: 'tech_guru', color: '#22c55e', text: 'Görüntü kalitesi harika 👌'},
            {user: 'neon_fan', color: '#eab308', text: 'Bu fiyata kaçmaz!'},
            {user: 'mod_ahmet', color: '#10b981', badge: 'shield', text: 'Lütfen sohbette saygılı olalım arkadaşlar.'},
            {user: 'zeynep_s', color: '#f97316', text: 'Selamlar herkese!'},
            {user: 'gamer_tr', color: '#ec4899', text: 'Oyun performansı nasıl?'},
            {user: 'ali_veli', color: '#6366f1', text: 'Kargo bedava mı?'}
        ];

        function addMessage(username, color, text, badge = null) {
            const div = document.createElement('div');
            div.className = 'chat-message break-words leading-snug';
            
            let badgeHtml = '';
            if(badge === 'shield') badgeHtml = '<i data-lucide="shield" class="inline w-3 h-3 text-green-400 mr-1 align-middle"></i>';
            if(badge === 'vip') badgeHtml = '<i data-lucide="gem" class="inline w-3 h-3 text-pink-400 mr-1 align-middle"></i>';

            div.innerHTML = `
                <span class="font-bold text-xs hover:underline cursor-pointer" style="color:${color}">
                    ${badgeHtml}${username}
                </span>
                <span class="opacity-80 mx-1">:</span>
                <span class="text-white opacity-90">${text}</span>
            `;
            
            chatMessages.appendChild(div);
            chatMessages.scrollTop = chatMessages.scrollHeight; // Auto scroll
            lucide.createIcons();
        }

        // Başlangıçta birkaç mesaj ekle
        botMessages.slice(0, 3).forEach(m => addMessage(m.user, m.color, m.text, m.badge));

        // Rastgele aralıklarla bot mesajı at
        setInterval(() => {
            const randomMsg = botMessages[Math.floor(Math.random() * botMessages.length)];
            addMessage(randomMsg.user, randomMsg.color, randomMsg.text, randomMsg.badge);
        }, 3500);

        // Kullanıcı Mesaj Gönderme
        if(chatForm) {
            chatForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const text = chatInput.value.trim();
                if(text) {
                    addMessage(currentUser, '#a855f7', text, 'vip'); // Kullanıcıya VIP ikonu verelim havalı olsun
                    chatInput.value = '';
                }
            });
        }

        // Mobil Chat Aç/Kapa
        function toggleChat() {
            const panel = document.getElementById('chatPanel');
            panel.classList.toggle('translate-x-full');
        }
    </script>
</body>
</html>