<?php
// Incluimos la conexión a la base de datos, que ya tiene las cabeceras CORS.
require_once '../../config/database.php';

// --- Lógica Principal del Script ---

// 1. Obtenemos los datos enviados desde el frontend
$data = json_decode(file_get_contents("php://input"));

// 2. Validación de datos
if (
    !isset($data->user_id) || !is_numeric($data->user_id) ||
    !isset($data->product_id) || !is_numeric($data->product_id) ||
    !isset($data->question_text) || empty(trim($data->question_text))
) {
    http_response_code(400); // Bad Request
    echo json_encode(["status" => "error", "message" => "Datos incompletos o inválidos."]);
    exit();
}

// 3. Sanitizamos los datos
$user_id = (int)$data->user_id;
$product_id = (int)$data->product_id;
$question_text = htmlspecialchars(strip_tags($data->question_text));

// 4. Intentamos insertar la nueva pregunta en la base de datos
try {
    $query = "INSERT INTO questions (user_id, product_id, question_text) VALUES (:user_id, :product_id, :question_text)";
    
    $stmt = $pdo->prepare($query);

    // Asignamos los valores a los parámetros
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->bindParam(':question_text', $question_text);

    // Ejecutamos la consulta
    if ($stmt->execute()) {
        // Si la consulta fue exitosa, enviamos una respuesta de éxito
        http_response_code(201); // Created
        echo json_encode(["status" => "success", "message" => "Pregunta enviada correctamente."]);
    } else {
        // Si hubo un error en la ejecución
        http_response_code(500); // Internal Server Error
        echo json_encode(["status" => "error", "message" => "No se pudo enviar la pregunta."]);
    }

} catch (PDOException $e) {
    // Si ocurre una excepción (ej. error de base de datos)
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Ocurrió un error en el servidor."
    ]);
}
?>