<?php
require_once '../../config/database.php';

if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "ID de producto inválido."]);
    exit();
}

$product_id = (int)$_GET['product_id'];

try {
    $query = "SELECT q.question_text, q.answer_text, u.name as user_name 
              FROM questions q
              JOIN users u ON q.user_id = u.id 
              WHERE q.product_id = :product_id 
              ORDER BY q.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode(["status" => "success", "data" => $questions]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Error al obtener las preguntas."]);
}
?>