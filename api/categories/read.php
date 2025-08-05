<?php
// Incluimos nuestro archivo de conexión a la base de datos
require_once '../../config/database.php';

try {
    $query = "SELECT id, name, slug, image_url FROM categories ORDER BY id ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if($categories) {
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "data" => $categories
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "No se encontraron categorías."
        ]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Error al procesar la solicitud: " . $e->getMessage()
    ]);
}
?>