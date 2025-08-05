<?php
require_once '../../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->user_id) || !is_numeric($data->user_id) || !isset($data->product_id) || !is_numeric($data->product_id)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Datos de carrito incompletos."]);
    exit();
}

$user_id = (int)$data->user_id;
$product_id = (int)$data->product_id;

try {
    $query = "INSERT INTO cart_items (user_id, product_id, quantity)
              VALUES (:user_id, :product_id, 1)
              ON DUPLICATE KEY UPDATE quantity = quantity + 1";
    
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);

    if ($stmt->execute()) {
        http_response_code(200);
        echo json_encode(["status" => "success", "message" => "Producto añadido al carrito."]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "No se pudo añadir al carrito."]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Error en el servidor."]);
}
?>