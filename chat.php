<?php
include 'baglanti.php';

// Oturum Kontrolü
if (!isset($_SESSION['user_id'])) { header("Location: giris.php"); exit; }

$currentUser = $_SESSION;
$userId = $_SESSION['user_id'];
$tema = getActiveTheme($db, $THEMES);

// Footer ve Ayarlar
$footerLinks = getFooterLinks($db); 
$settingsQuery = $db->query("SELECT * FROM settings");
$settings = [];
while($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// URL Verileri
$startUserId = $_GET['user_id'] ?? null;
$startProductId = $_GET['product_id'] ?? null;

// Aktif Sohbet Edilen Kişi Bilgisi
$activeChatUser = null;
if ($startUserId) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$startUserId]);
    $activeChatUser = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mesajlar - NeonPazar</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .chat-bg { 
            background-color: rgba(0,0,0,0.02);
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 20px 20px;
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .chat-container { height: calc(100vh - 140px); } 
        
        /* Özelleştirilmiş Scrollbar */
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: rgba(0,0,0,0.05); }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(0,0,0,0.3); }
    </style>
</head>
<body class="<?= $tema['bg'] ?> <?= $tema['text'] ?> min-h-screen flex flex-col transition-colors duration-500">

    <!-- NAVBAR -->
    <nav class="h-16 flex-shrink-0 border-b <?= $tema['border'] ?> <?= $tema['glass'] ?> flex items-center justify-between px-4 z-20 sticky top-0">
        <a href="index.php" class="flex items-center gap-2 opacity-70 hover:opacity-100 transition">
            <i data-lucide="arrow-left"></i> <span class="hidden md:inline">NeonPazara Dön</span>
        </a>
        <div class="font-bold text-lg flex items-center gap-2">
            <i data-lucide="message-circle"></i> Mesajlaşma
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right text-xs opacity-50 hidden md:block">
                <?= htmlspecialchars($currentUser['username']) ?>
            </div>
            <div class="w-8 h-8 rounded-full <?= $tema['primary'] ?> flex items-center justify-center text-white font-bold text-xs">
                <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
            </div>
        </div>
    </nav>

    <!-- ANA İÇERİK -->
    <div class="flex-grow container mx-auto px-4 py-4 md:py-6">
        
        <div class="<?= $tema['card_bg'] ?> rounded-3xl border <?= $tema['border'] ?> shadow-2xl overflow-hidden flex flex-col md:flex-row chat-container">
            
            <!-- SOL MENÜ: KİŞİ LİSTESİ -->
            <div id="contacts-list" class="w-full md:w-1/3 lg:w-1/4 border-r <?= $tema['border'] ?> flex flex-col <?= $startUserId ? 'hidden md:flex' : 'flex' ?>">
                <div class="p-4 border-b <?= $tema['border'] ?> bg-black/10 flex justify-between items-center">
                    <h3 class="font-bold opacity-80">Sohbetler</h3>
                    <span id="loading-indicator" class="text-[10px] opacity-0 transition-opacity animate-pulse text-blue-400">Yenileniyor...</span>
                </div>
                
                <div id="contacts-container" class="flex-grow overflow-y-auto p-2 space-y-1 custom-scrollbar relative">
                    <!-- Yükleniyor İkonu (JS ile kaldırılacak) -->
                    <div class="absolute inset-0 flex flex-col items-center justify-center opacity-50 pointer-events-none" id="initial-loader">
                        <i data-lucide="loader-2" class="animate-spin w-8 h-8 mb-2"></i>
                        <span class="text-xs">Kişiler yükleniyor...</span>
                    </div>
                </div>
            </div>

            <!-- SAĞ TARAF: MESAJLAŞMA ALANI -->
            <div id="chat-area" class="w-full md:w-2/3 lg:w-3/4 flex flex-col relative <?= !$startUserId ? 'hidden md:flex' : 'flex' ?>">
                
                <?php if ($activeChatUser): ?>
                    <!-- Sohbet Başlığı -->
                    <div class="h-16 border-b <?= $tema['border'] ?> bg-black/10 flex items-center px-4 justify-between z-10 shadow-sm flex-shrink-0">
                        <div class="flex items-center gap-3">
                            <!-- Mobilde Geri Dön Butonu -->
                            <a href="chat.php" class="md:hidden p-2 rounded-full hover:bg-white/10 transition"><i data-lucide="arrow-left" class="w-5 h-5"></i></a>
                            
                            <div class="w-10 h-10 rounded-full <?= $tema['primary'] ?> flex items-center justify-center font-bold text-white shadow-md relative">
                                <?= strtoupper(substr($activeChatUser['username'], 0, 1)) ?>
                                <div class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 rounded-full border-2 border-gray-800"></div>
                            </div>
                            <div>
                                <div class="font-bold leading-none text-sm md:text-base"><?= htmlspecialchars($activeChatUser['full_name'] ?: $activeChatUser['username']) ?></div>
                                <div class="text-[10px] opacity-50 uppercase tracking-wider"><?= $activeChatUser['role'] == 'admin' ? 'Yönetici' : ($activeChatUser['role'] == 'seller' ? 'Satıcı' : 'Kullanıcı') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Mesajlar Kutusu -->
                    <div id="messages-box" class="flex-grow overflow-y-auto p-4 space-y-4 chat-bg relative scroll-smooth custom-scrollbar">
                        <!-- Mesajlar JS ile buraya gelecek -->
                        <div class="flex justify-center items-center h-full opacity-30">
                            <i data-lucide="loader-2" class="animate-spin w-8 h-8"></i>
                        </div>
                    </div>

                    <!-- Mesaj Yazma Alanı -->
                    <div class="p-4 bg-black/20 border-t <?= $tema['border'] ?> flex-shrink-0">
                        <form id="chat-form" class="flex gap-3 items-end">
                            <input type="hidden" id="receiver_id" value="<?= $activeChatUser['id'] ?>">
                            <input type="hidden" id="product_id" value="<?= $startProductId ?>"> 
                            
                            <div class="flex-grow bg-white/5 border <?= $tema['border'] ?> rounded-2xl flex items-center px-4 py-1 focus-within:ring-2 focus-within:ring-current transition">
                                <input type="text" id="message-input" placeholder="Bir mesaj yazın..." autocomplete="off" class="w-full bg-transparent border-none focus:ring-0 py-3 outline-none max-h-32 text-sm">
                            </div>
                            
                            <button type="submit" class="p-3.5 rounded-xl <?= $tema['primary'] ?> text-white shadow-lg hover:scale-105 transition flex-shrink-0 flex items-center justify-center">
                                <i data-lucide="send" class="w-5 h-5"></i>
                            </button>
                        </form>
                    </div>

                <?php else: ?>
                    <!-- Sohbet Seçilmediyse -->
                    <div class="flex-grow flex flex-col items-center justify-center opacity-30 text-center p-10">
                        <div class="bg-white/10 p-8 rounded-full mb-6 animate-pulse">
                            <i data-lucide="message-square" class="w-20 h-20"></i>
                        </div>
                        <h2 class="text-2xl font-bold mb-2">Bir sohbet seçin</h2>
                        <p class="max-w-xs text-sm leading-relaxed">Sol menüden bir kişi seçerek mesajlaşmaya başlayabilir veya vitrindeki satıcılara ulaşabilirsiniz.</p>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </div>

    <!-- FOOTER -->
    <?php include 'footer.php'; ?>

    <script>
        lucide.createIcons();
        const currentUserId = <?= json_encode($_SESSION['user_id']) ?>;
        const activeChatId = <?= json_encode($startUserId) ?>; // null ise JS'de null olur
        let initialScrollDone = false;
        let contactsLoaded = false;

        // --- 1. KİŞİLERİ YÜKLEME FONKSİYONU ---
        function loadContacts() {
            const indicator = document.getElementById('loading-indicator');
            const initialLoader = document.getElementById('initial-loader');
            
            if(contactsLoaded && indicator) indicator.classList.remove('opacity-0');

            const formData = new FormData();
            formData.append('action', 'get_contacts');

            fetch('api_chat.php', { method: 'POST', body: formData })
            .then(res => res.json()) // JSON olarak parse et
            .then(data => {
                if(indicator) indicator.classList.add('opacity-0');
                if(initialLoader) initialLoader.style.display = 'none';
                contactsLoaded = true;

                const container = document.getElementById('contacts-container');
                if (!container) return;

                if (data.contacts && data.contacts.length > 0) {
                    let html = '';
                    data.contacts.forEach(user => {
                        let isActive = (user.id == activeChatId) ? 'bg-white/10 border-l-4 border-current' : 'hover:bg-white/5 opacity-70 hover:opacity-100 border-l-4 border-transparent';
                        
                        let unreadBadge = '';
                        if (user.unread > 0) {
                            unreadBadge = `<div class="w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_10px_rgba(239,68,68,0.6)] animate-pulse ml-auto"></div>`;
                            if(user.id != activeChatId) isActive += ' bg-red-500/5 border-red-500/50';
                        }

                        html += `
                            <a href="chat.php?user_id=${user.id}" class="flex items-center gap-3 p-3 rounded-r-xl transition mb-1 ${isActive}">
                                <div class="relative">
                                    <div class="w-10 h-10 flex-shrink-0 rounded-full bg-gradient-to-br from-gray-700 to-gray-900 flex items-center justify-center font-bold text-xs shadow-inner text-white">
                                        ${user.username.charAt(0).toUpperCase()}
                                    </div>
                                    ${user.unread > 0 ? '<div class="absolute -top-1 -right-1 w-3 h-3 bg-red-500 rounded-full border-2 border-gray-900"></div>' : ''}
                                </div>
                                <div class="overflow-hidden min-w-0 flex-grow">
                                    <div class="font-bold truncate text-sm flex items-center justify-between">
                                        <span>${user.full_name || user.username}</span>
                                        ${unreadBadge}
                                    </div>
                                    <div class="text-[10px] opacity-50 uppercase truncate flex justify-between">
                                        <span>${user.role == 'admin' ? 'Yönetici' : (user.role == 'seller' ? 'Satıcı' : 'Kullanıcı')}</span>
                                        ${user.unread > 0 ? '<span class="text-red-400 font-bold">'+user.unread+' Yeni</span>' : ''}
                                    </div>
                                </div>
                            </a>
                        `;
                    });
                    
                    // Sadece içerik değiştiyse güncelle (Titremeyi önlemek için)
                    if (container.innerHTML !== html) {
                        container.innerHTML = html;
                    }
                } else {
                    container.innerHTML = '<div class="text-center opacity-40 text-xs mt-20 p-4 flex flex-col items-center"><i data-lucide="inbox" class="w-8 h-8 mb-2"></i><p>Henüz mesajlaşma yok.</p></div>';
                    lucide.createIcons();
                }
            })
            .catch(err => {
                console.error('Kişi yükleme hatası:', err);
                if(initialLoader) initialLoader.innerHTML = '<span class="text-red-500 text-xs">Hata oluştu.</span>';
            });
        }

        // --- 2. MESAJLARI YÜKLEME FONKSİYONU ---
        function loadMessages() {
            if (!activeChatId) return;

            const formData = new FormData();
            formData.append('action', 'fetch');
            formData.append('other_user_id', activeChatId);

            fetch('api_chat.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                const box = document.getElementById('messages-box');
                if (!box) return;

                const isAtBottom = box.scrollHeight - box.scrollTop <= box.clientHeight + 150;
                
                let html = '';
                if(!data.messages || data.messages.length === 0) {
                    html = '<div class="text-center opacity-30 text-xs mt-10">Sohbeti başlatmak için bir şeyler yazın...</div>';
                } else {
                    data.messages.forEach(msg => {
                        const align = msg.is_me ? 'justify-end' : 'justify-start';
                        // Renk ayarları: Gönderen (Primary), Alan (White/Gray)
                        const bubbleColor = msg.is_me ? '<?= $tema['primary'] ?> text-white rounded-br-none shadow-lg shadow-purple-500/20' : 'bg-white text-gray-800 rounded-bl-none border border-gray-200 shadow-sm';
                        
                        // Ürün Kartı
                        let productCard = '';
                        if (msg.product_id && msg.product_name) {
                            productCard = `
                                <div class="mb-2 p-2 rounded-lg bg-black/10 flex items-center gap-3 cursor-pointer hover:bg-black/20 transition border border-black/5" onclick="window.location.href='urun_detay.php?id=${msg.product_id}'">
                                    <div class="w-8 h-8 bg-white/20 rounded flex items-center justify-center text-lg">📦</div>
                                    <div class="min-w-0">
                                        <div class="text-[9px] font-bold uppercase opacity-70">Ürün Hakkında</div>
                                        <div class="font-bold truncate text-xs">${msg.product_name}</div>
                                    </div>
                                </div>
                            `;
                        }

                        html += `
                            <div class="flex ${align} animate-in fade-in slide-in-from-bottom-2 duration-300">
                                <div class="max-w-[85%] md:max-w-[70%] p-3 px-4 rounded-2xl ${bubbleColor} relative text-sm leading-relaxed group">
                                    ${productCard}
                                    <div class="break-words">${msg.message}</div>
                                    <div class="text-[9px] opacity-60 text-right mt-1 font-mono flex items-center justify-end gap-1">
                                        ${msg.time}
                                        ${msg.is_me ? '<i data-lucide="check" class="w-2.5 h-2.5 '+(msg.is_read ? 'text-blue-300' : 'opacity-50')+'"></i>' : ''}
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                }
                
                if (box.innerHTML !== html) { 
                    box.innerHTML = html;
                    lucide.createIcons();
                    // Eğer en alttaysa veya sayfa yeni açıldıysa aşağı kaydır
                    if (!initialScrollDone || isAtBottom) {
                        box.scrollTop = box.scrollHeight;
                        initialScrollDone = true;
                    }
                }
            })
            .catch(err => console.error('Mesaj yükleme hatası:', err));
        }

        // --- 3. MESAJ GÖNDERME ---
        const chatForm = document.getElementById('chat-form');
        if (chatForm) {
            chatForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const input = document.getElementById('message-input');
                const msg = input.value.trim();
                const productIdField = document.getElementById('product_id');
                const productId = productIdField ? productIdField.value : null;

                if (!msg) return;

                input.value = ''; // Inputu temizle
                
                // Optimistik UI: Mesajı hemen ekrana ekleyebiliriz ama server yanıtını beklemek daha güvenli
                
                const formData = new FormData();
                formData.append('action', 'send');
                formData.append('receiver_id', activeChatId);
                formData.append('message', msg);
                if (productId) formData.append('product_id', productId);

                fetch('api_chat.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        if(productIdField) productIdField.value = ''; // Ürün bilgisini temizle (bir kere gönderildikten sonra)
                        loadMessages(); 
                        loadContacts(); // Kişi listesini de güncelle (üste taşımak için)
                    }
                });
            });
        }

        // İlk Yüklemeler ve Periyodik Güncellemeler
        loadContacts(); 
        setInterval(loadContacts, 4000); // 4 saniyede bir kişi listesi

        if (activeChatId) {
            loadMessages(); 
            setInterval(loadMessages, 2000); // 2 saniyede bir mesajlar
        }

    </script>
</body>
</html>