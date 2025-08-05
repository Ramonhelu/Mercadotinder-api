<?php
require_once '../../config/database.php';

if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "ID de producto inválido."]);
    exit();
}

$product_id = (int)$_GET['product_id'];

try {
    $query = "SELECT r.rating, r.comment, u.name as user_name 
              FROM reviews r 
              JOIN users u ON r.user_id = u.id 
              WHERE r.product_id = :product_id 
              ORDER BY r.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode(["status" => "success", "data" => $reviews]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Error al obtener las opiniones."]);
}
?>