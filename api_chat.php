<?php
include 'baglanti.php';

// JSON yanıtı döndüreceğimizi belirtiyoruz
header('Content-Type: application/json');

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) { 
    echo json_encode(['error' => 'Oturum gerekli']); 
    exit; 
}

$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {

    // --- 1. KİŞİ LİSTESİ GETİR ---
    if ($action == 'get_contacts') {
        // Kullanıcının mesajlaştığı kişileri (gönderen veya alıcı olarak) bul
        // En son mesaj tarihine göre sırala
        $sql = "SELECT 
                    CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as contact_id,
                    MAX(created_at) as last_msg_time
                FROM messages 
                WHERE sender_id = ? OR receiver_id = ?
                GROUP BY contact_id
                ORDER BY last_msg_time DESC";
                
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $userId, $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $contacts = [];
        if ($rows) {
            foreach ($rows as $row) {
                $cid = $row['contact_id'];
                
                // Kişi bilgilerini çek
                $userStmt = $db->prepare("SELECT id, username, full_name, role FROM users WHERE id = ?");
                $userStmt->execute([$cid]);
                $u = $userStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($u) {
                    // Bu kişiden gelen okunmamış mesaj sayısını bul
                    $unreadStmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
                    $unreadStmt->execute([$cid, $userId]);
                    $u['unread'] = $unreadStmt->fetchColumn();
                    
                    $contacts[] = $u;
                }
            }
        }
        echo json_encode(['contacts' => $contacts]);
        exit;
    }

    // --- 2. MESAJLARI GETİR ---
    elseif ($action == 'fetch') {
        $otherId = $_POST['other_user_id'];
        
        // Bu kişiden gelen mesajları okundu olarak işaretle
        $db->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")->execute([$otherId, $userId]);
        
        // İki kişi arasındaki mesajları çek (varsa ürün bilgisiyle beraber)
        $sql = "SELECT m.*, p.name as product_name, p.image as product_image, p.price as product_price
                FROM messages m 
                LEFT JOIN products p ON m.product_id = p.id
                WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) 
                ORDER BY created_at ASC";
                
        $stmt = $db->prepare($sql);
        $stmt->execute([$userId, $otherId, $otherId, $userId]);
        $msgs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $data = [];
        foreach($msgs as $m) {
            // Ürün resmi kontrolü (Dosya mı, ikon/metin mi?)
            $pImage = $m['product_image'] ?? '';
            if (!empty($pImage) && strpos($pImage, 'uploads/') !== false) {
                // Dosya ise img etiketi oluştur
                $pImage = '<img src="'.$pImage.'" class="w-10 h-10 rounded object-cover border border-white/20">';
            } elseif(!empty($pImage)) {
                // Emoji veya metin ise direkt bas
                $pImage = '<span class="text-xl">'.$pImage.'</span>';
            }

            $data[] = [
                'is_me' => ($m['sender_id'] == $userId),
                'message' => htmlspecialchars($m['message']), // XSS koruması
                'time' => date('H:i', strtotime($m['created_at'])),
                'is_read' => $m['is_read'],
                'product_id' => $m['product_id'],
                'product_name' => htmlspecialchars($m['product_name'] ?? ''),
                'product_image' => $pImage,
                'product_price' => !empty($m['product_price']) ? number_format($m['product_price'], 0, ',', '.').' ₺' : ''
            ];
        }
        echo json_encode(['messages' => $data]);
        exit;
    }

    // --- 3. MESAJ GÖNDER (KÜFÜR ENGELLEYİCİ EKLİ) ---
    elseif ($action == 'send') {
        $receiverId = $_POST['receiver_id'];
        $message = $_POST['message'];
        $productId = !empty($_POST['product_id']) ? $_POST['product_id'] : NULL;
        
        // --- GÜVENLİK KONTROLÜ ---
        // baglanti.php içindeki fonksiyon ile metni tara
        if (metinGuvenlikKontrolu($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Mesajınız yasaklı ifadeler içeriyor! Lütfen düzeltin.']);
            exit;
        }
        // -------------------------

        $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message, product_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $receiverId, $message, $productId]);
        
        echo json_encode(['status' => 'success']);
        exit;
    }

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>