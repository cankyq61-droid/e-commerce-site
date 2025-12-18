<?php
include 'baglanti.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Giriş yapmalısınız']);
    exit;
}

$userId = $_SESSION['user_id'];
$productId = $_POST['product_id'] ?? null;

if (!$productId) {
    echo json_encode(['status' => 'error', 'message' => 'Ürün ID eksik']);
    exit;
}

try {
    // Önce var mı diye bak
    $check = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
    $check->execute([$userId, $productId]);
    
    if ($check->rowCount() > 0) {
        // Varsa sil (Favoriden çıkar)
        $del = $db->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
        $del->execute([$userId, $productId]);
        echo json_encode(['status' => 'removed']);
    } else {
        // Yoksa ekle (Favorile)
        $add = $db->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
        $add->execute([$userId, $productId]);
        echo json_encode(['status' => 'added']);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>