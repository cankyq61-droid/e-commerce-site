<footer class="border-t <?= $tema['border'] ?> <?= $tema['card_bg'] ?> mt-auto">
    <div class="container mx-auto px-4 py-8 md:py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-8 text-center md:text-left">
            
            <!-- Logo ve Slogan -->
            <div class="space-y-4">
                <div class="flex items-center justify-center md:justify-start gap-2">
                    <div class="<?= $tema['primary'] ?> p-1.5 rounded-lg text-white">
                        <i data-lucide="shopping-bag" class="w-5 h-5"></i>
                    </div>
                    <span class="text-xl font-black uppercase <?= $tema['accent_text'] ?>">
                        Neon<span class="<?= $tema['text'] ?>">Pazar</span>
                    </span>
                </div>
                <p class="text-xs opacity-60 leading-relaxed">Geleceğin alışveriş deneyimi.</p>
            </div>
            
            <!-- Sosyal Medya (Dinamik) -->
            <div>
                <h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">Sosyal Medya</h4>
                <div class="flex justify-center md:justify-start gap-4 flex-wrap">
                    <?php 
                    $socials = function_exists('getSocialMediaLinks') ? getSocialMediaLinks($db) : [];
                    if(empty($socials)): ?>
                        <span class="text-xs opacity-40">Henüz eklenmemiş</span>
                    <?php else: ?>
                        <?php foreach($socials as $s): ?>
                            <a href="<?= htmlspecialchars($s['url'] ?? '#') ?>" class="opacity-60 hover:opacity-100 hover:text-white transition transform hover:scale-110" target="_blank" title="<?= htmlspecialchars($s['title'] ?? '') ?>">
                                <i data-lucide="<?= htmlspecialchars($s['icon'] ?? 'link') ?>" class="w-5 h-5"></i>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Hızlı Linkler (Dinamik) -->
            <div>
                <h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">Hızlı Linkler</h4>
                <ul class="space-y-2 text-xs opacity-60">
                    <?php if(empty($footerLinks)): ?>
                        <li><a href="hakkimizda.php" class="hover:opacity-100 hover:underline">Hakkımızda</a></li>
                        <li><a href="gizlilik.php" class="hover:opacity-100 hover:underline">Gizlilik Politikası</a></li>
                        <li><a href="satis-sozlesmesi.php" class="hover:opacity-100 hover:underline">Satış Sözleşmesi</a></li>
                    <?php else: ?>
                        <?php foreach($footerLinks as $link): ?>
                            <li>
                                <a href="<?= htmlspecialchars($link['url'] ?? '#') ?>" class="hover:opacity-100 hover:underline flex items-center gap-2 justify-center md:justify-start">
                                    <?php if(!empty($link['icon'])): ?>
                                        <i data-lucide="<?= htmlspecialchars($link['icon']) ?>" class="w-3 h-3 opacity-70"></i>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($link['title'] ?? 'Link') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- İletişim (Dinamik) -->
            <div>
                <h4 class="font-bold mb-4 <?= $tema['accent_text'] ?>">İletişim</h4>
                <ul class="space-y-2 text-xs opacity-60 mb-4">
                    <li class="flex items-center justify-center md:justify-start gap-2">
                        <i data-lucide="mail" class="w-4 h-4"></i> 
                        <?= htmlspecialchars($settings['contact_email'] ?? 'info@neonpazar.com') ?>
                    </li>
                    <li class="flex items-center justify-center md:justify-start gap-2">
                        <i data-lucide="phone" class="w-4 h-4"></i> 
                        <?= htmlspecialchars($settings['contact_phone'] ?? '+90 555 000 00 00') ?>
                    </li>
                </ul>
                
                <!-- İletişim Butonu (İkonlu) -->
                <a href="iletisim.php" class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/10 transition text-xs font-bold shadow-lg group">
                    <i data-lucide="message-square" class="w-4 h-4 group-hover:scale-110 transition"></i>
                    Bize Ulaşın
                </a>
            </div>
        </div>
        
        <div class="text-center text-[10px] opacity-40 border-t border-white/5 pt-6">
            &copy; <?= date('Y') ?> NeonPazar. Tüm hakları saklıdır.
        </div>
    </div>
</footer>