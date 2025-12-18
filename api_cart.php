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
    // Sepette var mı?
    $check = $db->prepare("SELECT id FROM cart WHERE user_id = ? AND product_id = ?");
    $check->execute([$userId, $productId]);
    
    if ($check->rowCount() > 0) {
        // Varsa çıkar
        $del = $db->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $del->execute([$userId, $productId]);
        echo json_encode(['status' => 'removed']);
    } else {
        // Yoksa ekle
        $add = $db->prepare("INSERT INTO cart (user_id, product_id) VALUES (?, ?)");
        $add->execute([$userId, $productId]);
        echo json_encode(['status' => 'added']);
    }

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>