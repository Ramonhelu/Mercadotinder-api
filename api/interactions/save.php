<?php
require_once '../../config/database.php';

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->user_id) || !is_numeric($data->user_id) || !isset($data->product_id) || !is_numeric($data->product_id) || !isset($data->interaction_type)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Datos incompletos o inválidos."]);
    exit();
}

$user_id = (int)$data->user_id;
$product_id = (int)$data->product_id;
$interaction_type = htmlspecialchars(strip_tags($data->interaction_type));

$allowed_types = ['like', 'superlike', 'dislike'];
if (!in_array($interaction_type, $allowed_types)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Tipo de interacción no válido."]);
    exit();
}

$pdo->beginTransaction();

try {
    // Primero, verificamos si ya existe una interacción para saber si sumar o restar likes
    $stmt_check = $pdo->prepare("SELECT interaction_type FROM interactions WHERE user_id = :user_id AND product_id = :product_id");
    $stmt_check->bindParam(':user_id', $user_id);
    $stmt_check->bindParam(':product_id', $product_id);
    $stmt_check->execute();
    $previous_interaction = $stmt_check->fetchColumn();

    // Insertamos o actualizamos la interacción
    $query_interaction = "INSERT INTO interactions (user_id, product_id, interaction_type) 
                          VALUES (:user_id, :product_id, :interaction_type)
                          ON DUPLICATE KEY UPDATE interaction_type = VALUES(interaction_type)";
    $stmt_interaction = $pdo->prepare($query_interaction);
    $stmt_interaction->bindParam(':user_id', $user_id);
    $stmt_interaction->bindParam(':product_id', $product_id);
    $stmt_interaction->bindParam(':interaction_type', $interaction_type);
    $stmt_interaction->execute();

    // Actualizamos el contador de likes en la tabla 'products'
    $likes_change = 0;
    if (($interaction_type === 'like' || $interaction_type === 'superlike') && $previous_interaction !== 'like' && $previous_interaction !== 'superlike') {
        $likes_change = 1; // Sumamos un like
    } elseif ($interaction_type === 'dislike' && ($previous_interaction === 'like' || $previous_interaction === 'superlike')) {
        $likes_change = -1; // Restamos un like
    }

    if ($likes_change !== 0) {
        $query_likes = "UPDATE products SET likes_count = GREATEST(0, likes_count + :likes_change) WHERE id = :product_id";
        $stmt_likes = $pdo->prepare($query_likes);
        $stmt_likes->bindParam(':likes_change', $likes_change, PDO::PARAM_INT);
        $stmt_likes->bindParam(':product_id', $product_id, PDO::PARAM_INT);
        $stmt_likes->execute();
    }

    $pdo->commit();
    http_response_code(200);
    echo json_encode(["status" => "success", "message" => "Interacción guardada."]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Error en el servidor."]);
}
?>