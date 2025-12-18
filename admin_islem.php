<?php
include 'baglanti.php';

// İşlem tipi
$islem = $_POST['islem'] ?? '';

// AJAX kontrolü
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Eğer istek AJAX ise JSON header ayarla ve PHP hatalarını Exception'a çevir
if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    set_error_handler(function($severity, $message, $file, $line) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });
    register_shutdown_function(function() {
        $err = error_get_last();
        if ($err && ($err['type'] === E_ERROR || $err['type'] === E_PARSE || $err['type'] === E_CORE_ERROR)) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Kritik Sunucu Hatası', 'details' => $err['message']]);
        }
    });
}

// ==========================================
// GÜVENLİK VE YETKİ KONTROLÜ
// ==========================================

$public_actions = ['urun_sikayet_et', 'yorum_sikayet_et'];

if (!in_array($islem, $public_actions) && !isset($_SESSION['user_id'])) {
    if ($isAjax) {
        echo json_encode(['status' => 'error', 'message' => 'Oturum açmanız gerekiyor.']);
        exit;
    } else {
        die("Yetkisiz erişim. Lütfen giriş yapın.");
    }
}

$userId = $_SESSION['user_id'] ?? 0;
$userRole = $_SESSION['role'] ?? 'guest';

try {
    
    // ==========================================
    // 1. ŞİKAYET VE BİLDİRİM İŞLEMLERİ
    // ==========================================

    if ($islem == 'urun_sikayet_et') {
        $productId = $_POST['product_id'];
        $stmt = $db->prepare("INSERT INTO product_reports (product_id) VALUES (?)");
        $stmt->execute([$productId]);
        header("Location: urun_detay.php?id=$productId&success=sikayet_edildi");
        exit;
    }

    elseif ($islem == 'yorum_sikayet_et') {
        $reviewId = $_POST['review_id'];
        $productId = $_POST['product_id']; 
        $stmt = $db->prepare("INSERT INTO review_reports (review_id) VALUES (?)");
        $stmt->execute([$reviewId]);
        header("Location: urun_detay.php?id=$productId&success=yorum_bildirildi#reviews");
        exit;
    }

    elseif ($islem == 'sikayet_sil' && $userRole == 'admin') {
        $id = $_POST['id']; 
        $db->prepare("DELETE FROM product_reports WHERE id = ?")->execute([$id]);
        header("Location: admin_panel.php?mesaj=sikayet_temizlendi");
        exit;
    }

    elseif ($islem == 'yorum_sil_admin' && $userRole == 'admin') {
        $reviewId = $_POST['review_id'];
        $db->prepare("DELETE FROM product_reviews WHERE id = ?")->execute([$reviewId]);
        header("Location: admin_panel.php?mesaj=yorum_silindi");
        exit;
    }

    // ==========================================
    // 2. ÜRÜN YÖNETİMİ
    // ==========================================

    elseif ($islem == 'urun_ekle') {
        $name = $_POST['name'];
        $desc = $_POST['description'];

        if (metinGuvenlikKontrolu($name) || metinGuvenlikKontrolu($desc)) {
            header("Location: admin_panel.php?error=yasakli_icerik");
            exit;
        }

        // 🔥 DÜZELTME 2: DOSYA BOYUTU KONTROLÜ (5 MB)
        if (isset($_FILES['file']) && $_FILES['file']['size'] > 5 * 1024 * 1024) {
            header("Location: admin_panel.php?error=dosya_cok_buyuk");
            exit;
        }

        $price = $_POST['price'];
        $old_price = !empty($_POST['old_price']) ? $_POST['old_price'] : NULL;
        $stock = $_POST['stock'];
        $category = $_POST['category']; 
        
        $imagePath = 'uploads/default.png';
        
        if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm'];
            $filename = $_FILES['file']['name'];
            $filetmp = $_FILES['file']['tmp_name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $newFilename = uniqid() . '.' . $ext;
                $uploadDir = 'uploads/';
                if (!is_dir($uploadDir)) { mkdir($uploadDir, 0777, true); }
                if (move_uploaded_file($filetmp, $uploadDir . $newFilename)) {
                    $imagePath = $uploadDir . $newFilename;
                }
            }
        }

        $stmt = $db->prepare("INSERT INTO products (owner_id, name, price, old_price, stock, category, description, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $name, $price, $old_price, $stock, $category, $desc, $imagePath]);
        header("Location: admin_panel.php?mesaj=urun_eklendi");
    }

    elseif ($islem == 'urun_sil') {
        $id = $_POST['id'];
        
        if ($userRole == 'admin') {
            $stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $db->prepare("SELECT image FROM products WHERE id = ? AND owner_id = ?");
            $stmt->execute([$id, $userId]);
        }
        $oldImage = $stmt->fetchColumn();

        if ($userRole == 'admin') {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ? AND owner_id = ?");
            $stmt->execute([$id, $userId]);
        }

        if ($stmt->rowCount() > 0 && $oldImage && file_exists($oldImage) && strpos($oldImage, 'uploads/') === 0) {
            unlink($oldImage);
        }
        header("Location: admin_panel.php?mesaj=urun_silindi");
    }

    elseif ($islem == 'urun_guncelle') {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $desc = $_POST['description'];

        if (metinGuvenlikKontrolu($name) || metinGuvenlikKontrolu($desc)) {
            header("Location: admin_panel.php?error=yasakli_icerik");
            exit;
        }
        
        // 🔥 DÜZELTME 2: DOSYA BOYUTU KONTROLÜ (GÜNCELLEME İÇİN DE GEÇERLİ - 5MB)
        if (isset($_FILES['file']) && $_FILES['file']['error'] == 0 && $_FILES['file']['size'] > 5 * 1024 * 1024) {
            header("Location: admin_panel.php?error=dosya_cok_buyuk");
            exit;
        }

        $price = $_POST['price'];
        $old_price = !empty($_POST['old_price']) ? $_POST['old_price'] : NULL;
        $stock = $_POST['stock']; 
        $category = $_POST['category'];
        $imagePath = $_POST['image'];

        if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm'];
            $filename = $_FILES['file']['name'];
            $filetmp = $_FILES['file']['tmp_name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $newFilename = uniqid() . '.' . $ext;
                $uploadDir = 'uploads/';
                if (!is_dir($uploadDir)) { mkdir($uploadDir, 0777, true); }
                if (move_uploaded_file($filetmp, $uploadDir . $newFilename)) {
                    if ($imagePath && file_exists($imagePath) && strpos($imagePath, 'uploads/') === 0) {
                        unlink($imagePath);
                    }
                    $imagePath = $uploadDir . $newFilename;
                }
            }
        }
        
        if ($userRole == 'admin') {
            $stmt = $db->prepare("UPDATE products SET name = ?, price = ?, old_price = ?, stock = ?, category = ?, description = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $price, $old_price, $stock, $category, $desc, $imagePath, $id]);
        } else {
            $stmt = $db->prepare("UPDATE products SET name = ?, price = ?, old_price = ?, stock = ?, category = ?, description = ?, image = ? WHERE id = ? AND owner_id = ?");
            $stmt->execute([$name, $price, $old_price, $stock, $category, $desc, $imagePath, $id, $userId]);
        }
        header("Location: admin_panel.php?mesaj=urun_guncellendi");
    }

    // ==========================================
    // 3. KULLANICI YÖNETİMİ (ADMIN)
    // ==========================================

    elseif ($islem == 'kullanici_ekle' && $userRole == 'admin') {
        $username = $_POST['username'];
        $password = $_POST['password']; 
        $fullName = $_POST['full_name'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $sec_q = $_POST['security_question'] ?? 1;
        $sec_a = $_POST['security_answer'] ?? 'okul';

        $check = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ? OR phone = ?");
        $check->execute([$username, $email, $phone]);
        if($check->rowCount() > 0) { header("Location: admin_panel.php?error=kullanici_mevcut"); exit; }

        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, phone, email, role, security_question, security_answer) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $password, $fullName, $phone, $email, $role, $sec_q, $sec_a]);
        header("Location: admin_panel.php?mesaj=kullanici_eklendi");
    }

    elseif ($islem == 'kullanici_guncelle' && $userRole == 'admin') {
        $id = $_POST['id'];
        
        if ($id == 1) { header("Location: admin_panel.php?error=super_admin_duzenlenemez"); exit; }

        $username = $_POST['username']; 
        $email = $_POST['email']; 
        $phone = $_POST['phone'];
        $pass = $_POST['password']; 
        $fullName = $_POST['full_name']; 
        $role = $_POST['role'];
        
        $check = $db->prepare("SELECT username, email, phone FROM users WHERE (username = ? OR email = ? OR phone = ?) AND id != ?");
        $check->execute([$username, $email, $phone, $id]);
        $conflict = $check->fetch(PDO::FETCH_ASSOC);
        if ($conflict) {
            if ($conflict['username'] == $username) { header("Location: admin_panel.php?error=username_exist"); exit; }
            if ($conflict['email'] == $email) { header("Location: admin_panel.php?error=email_exist"); exit; }
            if ($conflict['phone'] == $phone) { header("Location: admin_panel.php?error=phone_exist"); exit; }
        }

        if (!empty($pass)) {
            $oldData = $db->query("SELECT password, password_history_1, password_history_2 FROM users WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
            
            $sql = "UPDATE users SET username=?, full_name=?, phone=?, email=?, role=?, 
                    password=?, password_history_1=?, password_history_2=?, password_history_3=?, 
                    reset_request=0 WHERE id=?";
            
            $params = [
                $username, $fullName, $phone, $email, $role,
                $pass, 
                $oldData['password'], 
                $oldData['password_history_1'], 
                $oldData['password_history_2'], 
                $id
            ];
        } else {
            $sql = "UPDATE users SET username = ?, full_name = ?, phone = ?, email = ?, role = ?, reset_request = 0 WHERE id = ?";
            $params = [$username, $fullName, $phone, $email, $role, $id];
        }
        
        $db->prepare($sql)->execute($params);
        header("Location: admin_panel.php?mesaj=kullanici_guncellendi");
    }

    elseif ($islem == 'kullanici_durum' && $userRole == 'admin') {
        $id = $_POST['id'];
        if ($id == 1) { header("Location: admin_panel.php?error=super_admin_dokunulmaz"); exit; }
        
        $status = $_POST['status'];
        $db->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$status, $id]);
        header("Location: admin_panel.php?mesaj=durum_guncellendi");
    }

    // ==========================================
    // 4. ARAYÜZ, TEMA, FOOTER VE SOSYAL MEDYA
    // ==========================================

    elseif ($islem == 'arayuz_guncelle' && $userRole == 'admin') {
        $data = ['contact_address' => $_POST['contact_address'], 'contact_phone' => $_POST['contact_phone'], 'contact_email' => $_POST['contact_email'], 'contact_work_weekday' => $_POST['contact_work_weekday'], 'contact_work_weekend' => $_POST['contact_work_weekend'], 'banner_text' => $_POST['banner_text'], 'theme_id' => $_POST['theme_id'], 'policy_privacy' => $_POST['policy_privacy'] ?? '', 'policy_sales' => $_POST['policy_sales'] ?? ''];
        foreach ($data as $key => $value) {
            $check = $db->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?"); $check->execute([$key]);
            if ($check->fetchColumn() > 0) { $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?"); $stmt->execute([$value, $key]); } 
            else { $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)"); $stmt->execute([$key, $value]); }
        }
        header("Location: admin_panel.php?mesaj=arayuz_guncellendi");
    }

    elseif (in_array($islem, ['footer_link_ekle', 'footer_link_guncelle', 'footer_link_sil', 'social_link_ekle', 'social_link_guncelle', 'social_link_sil']) && $userRole == 'admin') {
        if ($islem == 'footer_link_ekle') $db->prepare("INSERT INTO footer_links (title, url, icon) VALUES (?, ?, ?)")->execute([$_POST['title'], $_POST['url'], $_POST['icon'] ?: 'chevron-right']);
        elseif ($islem == 'footer_link_guncelle') $db->prepare("UPDATE footer_links SET title = ?, url = ?, icon = ? WHERE id = ?")->execute([$_POST['title'], $_POST['url'], $_POST['icon'] ?: 'chevron-right', $_POST['id']]);
        elseif ($islem == 'footer_link_sil') $db->prepare("DELETE FROM footer_links WHERE id = ?")->execute([$_POST['id']]);
        elseif ($islem == 'social_link_ekle') $db->prepare("INSERT INTO social_media_links (title, url, icon) VALUES (?, ?, ?)")->execute([$_POST['title'], $_POST['url'], $_POST['icon']]);
        elseif ($islem == 'social_link_guncelle') $db->prepare("UPDATE social_media_links SET title = ?, url = ?, icon = ? WHERE id = ?")->execute([$_POST['title'], $_POST['url'], $_POST['icon'], $_POST['id']]);
        elseif ($islem == 'social_link_sil') $db->prepare("DELETE FROM social_media_links WHERE id = ?")->execute([$_POST['id']]);
        header("Location: admin_panel.php?mesaj=islem_basarili");
    }

    elseif ($islem == 'iletisim_okundu' && $userRole == 'admin') { $db->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")->execute([$_POST['id']]); header("Location: admin_panel.php?mesaj=iletisim_okundu"); }
    elseif ($islem == 'iletisim_sil' && $userRole == 'admin') { $db->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$_POST['id']]); header("Location: admin_panel.php?mesaj=iletisim_silindi"); }

    // ==========================================
    // 6. KİŞİSEL İŞLEMLER (PROFİL GÜNCELLEME)
    // ==========================================

    elseif ($islem == 'kendi_profilini_guncelle') {
        $id = $_SESSION['user_id'];
        $username = $_POST['username']; $email = $_POST['email']; $phone = $_POST['phone'];
        $address = $_POST['address']; $sec_q = $_POST['security_question']; $sec_a = $_POST['security_answer'];
        $fullName = $_POST['full_name'];

        $check = $db->prepare("SELECT username, email, phone FROM users WHERE (username = ? OR email = ? OR phone = ?) AND id != ?");
        $check->execute([$username, $email, $phone, $id]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            if ($existing['username'] == $username) { header("Location: profil.php?error=username_exist"); exit; }
            if ($existing['email'] == $email) { header("Location: profil.php?error=email_exist"); exit; }
            if ($existing['phone'] == $phone) { header("Location: profil.php?error=phone_exist"); exit; }
        }
        
        if (!empty($_POST['new_password'])) {
            $newPass = $_POST['new_password'];
            $currentPassInput = $_POST['current_password'];
            $userData = $db->query("SELECT password, password_history_1, password_history_2, password_history_3 FROM users WHERE id = $id")->fetch(PDO::FETCH_ASSOC);

            if ($userData['password'] !== $currentPassInput) {
                header("Location: profil.php?error=eski_sifre_yanlis"); exit;
            }

            if ($newPass == $userData['password'] || 
                $newPass == $userData['password_history_1'] || 
                $newPass == $userData['password_history_2'] || 
                $newPass == $userData['password_history_3']) {
                header("Location: profil.php?error=sifre_gecmiste_kullanildi"); 
                exit;
            }

            $db->prepare("UPDATE users SET username=?, full_name=?, phone=?, email=?, address=?, 
                          password=?, password_history_1=?, password_history_2=?, password_history_3=?, 
                          security_question=?, security_answer=? WHERE id=?")
               ->execute([
                   $username, $fullName, $phone, $email, $address,
                   $newPass, 
                   $userData['password'], 
                   $userData['password_history_1'], 
                   $userData['password_history_2'], 
                   $sec_q, $sec_a, $id
               ]);
        } else {
            $db->prepare("UPDATE users SET username=?, full_name=?, phone=?, email=?, address=?, security_question=?, security_answer=? WHERE id=?")
               ->execute([$username, $fullName, $phone, $email, $address, $sec_q, $sec_a, $id]);
        }
        header("Location: profil.php?mesaj=guncellendi");
    }

    // ==========================================
    // 7. BAKİYE VE SATIN ALMA
    // ==========================================

    elseif ($islem == 'bakiye_yukle') {
        $id = $_SESSION['user_id'];
        $inputPhone = str_replace(' ', '', $_POST['phone']); 
        $amount = floatval($_POST['amount']);

        $stmt = $db->prepare("SELECT phone, address, full_name FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (empty($userData['address']) || empty($userData['full_name'])) {
            header("Location: profil.php?error=eksik_bilgi"); 
            exit; 
        }

        $realPhone = str_replace(' ', '', $userData['phone']);
        if ($inputPhone !== $realPhone) { header("Location: profil.php?error=yanlis_telefon"); exit; }
        if ($amount <= 0) { header("Location: profil.php?error=gecersiz_tutar"); exit; }

        $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$amount, $id]);
        $db->prepare("INSERT INTO balance_transactions (user_id, amount) VALUES (?, ?)")->execute([$id, $amount]);

        header("Location: profil.php?mesaj=bakiye_yuklendi");
    }

    // ==========================================
    // 8. YORUM İŞLEMLERİ
    // ==========================================

    elseif ($islem == 'yorum_yap') {
        $productId = $_POST['product_id']; $rating = intval($_POST['rating']); $comment = trim($_POST['comment']);
        if (metinGuvenlikKontrolu($comment)) { header("Location: urun_detay.php?id=$productId&error=yasakli_icerik"); exit; }
        $productNameQuery = $db->prepare("SELECT name FROM products WHERE id = ?"); $productNameQuery->execute([$productId]); $productName = $productNameQuery->fetchColumn();
        $orderCheck = $db->prepare("SELECT id FROM orders WHERE user_id = ? AND product_name = ?"); $orderCheck->execute([$userId, $productName]);
        if ($orderCheck->rowCount() == 0) { header("Location: urun_detay.php?id=$productId&error=satin_alinmamis"); exit; }
        $reviewCheck = $db->prepare("SELECT id FROM product_reviews WHERE user_id = ? AND product_id = ?"); $reviewCheck->execute([$userId, $productId]);
        if ($reviewCheck->rowCount() > 0) { header("Location: urun_detay.php?id=$productId&error=zaten_yorum_yapildi"); exit; }
        $stmt = $db->prepare("INSERT INTO product_reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$productId, $userId, $rating, $comment]);
        header("Location: urun_detay.php?id=$productId&success=yorum_eklendi#reviews");
        exit;
    }

    elseif ($islem == 'yorum_duzenle') {
        $reviewId = $_POST['review_id'] ?? 0;
        $newComment = trim($_POST['comment'] ?? '');
        
        if (empty($reviewId)) { 
            if($isAjax) { echo json_encode(['status' => 'error', 'message' => 'Geçersiz ID']); exit; }
            header("Location: index.php?error=gecersiz_islem"); exit; 
        }

        if (metinGuvenlikKontrolu($newComment)) {
            if($isAjax) { echo json_encode(['status' => 'error', 'message' => 'Yorumunuz uygunsuz içerik barındırıyor.']); exit; }
            header("Location: index.php?error=yasakli_icerik"); exit;
        }

        $stmt = $db->prepare("SELECT user_id, product_id FROM product_reviews WHERE id = ?");
        $stmt->execute([$reviewId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$row) { 
            if($isAjax) { echo json_encode(['status' => 'error', 'message' => 'Yorum bulunamadı.']); exit; }
            header("Location: index.php?error=yorum_bulunamadi"); exit; 
        }

        if ($row['user_id'] != $userId && $userRole != 'admin') {
            if($isAjax) { echo json_encode(['status' => 'error', 'message' => 'Bu işlemi yapmaya yetkiniz yok.']); exit; }
            die('Yetkisiz işlem.');
        }

        $upd = $db->prepare("UPDATE product_reviews SET comment = ? WHERE id = ?");
        $upd->execute([$newComment, $reviewId]);

        if($isAjax) {
            echo json_encode(['status' => 'ok', 'message' => 'Yorum güncellendi.', 'review_id' => $reviewId]); 
            exit;
        }
        header("Location: urun_detay.php?id={$row['product_id']}#reviews"); exit;
    }

    elseif ($islem == 'yorum_sil') {
        $reviewId = $_POST['review_id'] ?? 0;
        
        if (empty($reviewId)) { 
            if($isAjax) { echo json_encode(['status' => 'error', 'message' => 'Geçersiz ID']); exit; }
            header("Location: index.php?error=gecersiz_islem"); exit; 
        }

        $stmt = $db->prepare("SELECT user_id, product_id FROM product_reviews WHERE id = ?");
        $stmt->execute([$reviewId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$row) { 
            if($isAjax) { echo json_encode(['status' => 'error', 'message' => 'Yorum bulunamadı.']); exit; }
            header("Location: index.php?error=yorum_bulunamadi"); exit; 
        }

        if ($row['user_id'] != $userId && $userRole != 'admin') {
            if($isAjax) { echo json_encode(['status' => 'error', 'message' => 'Bu işlemi yapmaya yetkiniz yok.']); exit; }
            die('Yetkisiz işlem.');
        }

        $del = $db->prepare("DELETE FROM product_reviews WHERE id = ?");
        $del->execute([$reviewId]);

        if($isAjax) {
            echo json_encode(['status' => 'ok', 'message' => 'Yorum silindi.', 'review_id' => $reviewId]); 
            exit;
        }
        header("Location: urun_detay.php?id={$row['product_id']}&success=yorum_silindi#reviews"); exit;
    }

    // ==========================================
    // 9. SEPET İŞLEMLERİ
    // ==========================================

    elseif ($islem == 'sepet_ekle_cikar') {
        $pid = $_POST['product_id'];
        $stock = $db->query("SELECT stock FROM products WHERE id=$pid")->fetchColumn();
        if ($stock <= 0) { echo json_encode(['status' => 'error', 'message' => 'Stok tükendi!']); exit; }
        $check = $db->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=?"); $check->execute([$userId, $pid]); $item = $check->fetch(PDO::FETCH_ASSOC);
        if ($item) {
            if ($item['quantity'] < $stock) { $db->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id=?")->execute([$item['id']]); echo json_encode(['status' => 'added', 'message' => 'Adet artırıldı']); } 
            else { echo json_encode(['status' => 'error', 'message' => 'Maksimum stok!']); }
        } else {
            $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)")->execute([$userId, $pid]);
            echo json_encode(['status' => 'added', 'message' => 'Ürün sepete eklendi']);
        }
        exit;
    }
    elseif ($islem == 'sepet_guncelle') {
        $pid = $_POST['product_id']; $change = (int)$_POST['change'];
        $stmt = $db->prepare("SELECT c.id, c.quantity, p.stock FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ? AND c.product_id = ?"); $stmt->execute([$userId, $pid]); $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            $newQty = $data['quantity'] + $change;
            if ($newQty <= 0) { $db->prepare("DELETE FROM cart WHERE id = ?")->execute([$data['id']]); echo json_encode(['status' => 'deleted', 'message' => 'Ürün sepetten çıkarıldı.']); } 
            elseif ($newQty > $data['stock']) { echo json_encode(['status' => 'error', 'message' => 'Stok yetersiz!']); } 
            else { $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$newQty, $data['id']]); echo json_encode(['status' => 'success', 'new_qty' => $newQty]); }
        }
        exit;
    }
    elseif ($islem == 'sepet_sil') {
        $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?")->execute([$userId, $_POST['product_id']]);
        echo json_encode(['status' => 'deleted']);
        exit;
    }
    elseif ($islem == 'sepeti_onayla') {
        $sql = "SELECT p.id as product_id, p.price, p.stock, p.name, p.image, p.owner_id, c.quantity FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?";
        $stmt = $db->prepare($sql); $stmt->execute([$userId]); $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($cartItems) == 0) { header("Location: index.php?cat=cart&error=sepet_bos"); exit; }
        $totalAmount = 0;
        foreach ($cartItems as $item) {
            if ($item['stock'] < $item['quantity']) { header("Location: index.php?cat=cart&error=stok_yetersiz"); exit; }
            $totalAmount += ($item['price'] * $item['quantity']);
        }
        $bal = $db->query("SELECT balance FROM users WHERE id = $userId")->fetchColumn();
        if ($bal < $totalAmount) { header("Location: index.php?cat=cart&error=bakiye_yetersiz"); exit; }
        $db->beginTransaction();
        try {
            $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")->execute([$totalAmount, $userId]);
            foreach ($cartItems as $item) {
                $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$item['quantity'], $item['product_id']]);
                $earnings = $item['price'] * $item['quantity'];
                $db->prepare("UPDATE users SET balance = balance + ? WHERE id = ?")->execute([$earnings, $item['owner_id']]);
                for($i=0; $i<$item['quantity']; $i++){
                    $db->prepare("INSERT INTO orders (user_id, product_name, product_price, product_image) VALUES (?, ?, ?, ?)")->execute([$userId, $item['name'], $item['price'], $item['image']]);
                }
            }
            $db->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
            $db->commit();
            header("Location: index.php?cat=all&success=satin_alindi");
        } catch (Exception $e) { $db->rollBack(); header("Location: index.php?cat=cart&error=islem_hatasi"); }
    }

    else { header("Location: admin_panel.php?error=gecersiz_islem"); }

} catch (PDOException $e) {
    if ($isAjax) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Veritabanı Hatası: ' . $e->getMessage()]);
    } else {
        die("Veritabanı Hatası: " . $e->getMessage());
    }
} catch (Exception $e) {
    if ($isAjax) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Sunucu Hatası: ' . $e->getMessage()]);
    } else {
        die("Sunucu Hatası: " . $e->getMessage());
    }
}
?>