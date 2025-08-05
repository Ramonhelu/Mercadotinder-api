<?php
// Incluimos la conexión a la base de datos
require_once '../../config/database.php';

// --- Lógica Principal del Script ---

// 1. Obtenemos los datos enviados desde el frontend
$data = json_decode(file_get_contents("php://input"));

// 2. Validación de datos
if (
    !isset($data->user_id) || !is_numeric($data->user_id) ||
    !isset($data->product_id) || !is_numeric($data->product_id) ||
    !isset($data->rating) || !is_numeric($data->rating) || $data->rating < 1 || $data->rating > 5
) {
    http_response_code(400); // Bad Request
    echo json_encode(["status" => "error", "message" => "Datos incompletos o inválidos."]);
    exit();
}

// 3. Sanitizamos los datos
$user_id = (int)$data->user_id;
$product_id = (int)$data->product_id;
$rating = (int)$data->rating;
// El comentario es opcional, pero lo limpiamos si viene
$comment = isset($data->comment) ? htmlspecialchars(strip_tags($data->comment)) : null;

// 4. Intentamos insertar o actualizar la opinión
try {
    // Usamos ON DUPLICATE KEY UPDATE para permitir que un usuario cambie su opinión si ya ha dejado una.
    $query = "INSERT INTO reviews (user_id, product_id, rating, comment) 
              VALUES (:user_id, :product_id, :rating, :comment)
              ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)";
    
    $stmt = $pdo->prepare($query);

    // Asignamos los valores a los parámetros
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->bindParam(':rating', $rating);
    $stmt->bindParam(':comment', $comment);

    // Ejecutamos la consulta
    if ($stmt->execute()) {
        // En un escenario real, aquí también recalcularías el rating promedio del producto
        // y lo actualizarías en la tabla `products`.

        http_response_code(201); // Created
        echo json_encode(["status" => "success", "message" => "Opinión guardada. ¡Gracias por tu feedback!"]);
    } else {
        http_response_code(500); // Internal Server Error
        echo json_encode(["status" => "error", "message" => "No se pudo guardar la opinión."]);
    }

} catch (PDOException $e) {
    // Si ocurre una excepción
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Ocurrió un error en el servidor."
    ]);
}
?>