<?php
// Incluimos nuestro archivo de conexión a la base de datos
require_once '../../config/database.php';

try {
    // Preparamos la consulta SQL
    $query = "SELECT * FROM products WHERE is_active = 1";
    
    // Si se pasa un parámetro 'category' en la URL, filtramos por categoría
    if(isset($_GET['category'])) {
        $query .= " AND category_id = :category_id";
    }

    $stmt = $pdo->prepare($query);

    // Si hay un filtro de categoría, asignamos el valor
    if(isset($_GET['category'])) {
        $category_id = htmlspecialchars(strip_tags($_GET['category']));
        $stmt->bindParam(':category_id', $category_id);
    }
    
    // Ejecutamos la consulta
    $stmt->execute();
    
    // Obtenemos los productos
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Si encontramos productos, los devolvemos como JSON
    if($products) {
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "data" => $products
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "No se encontraron productos."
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