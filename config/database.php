<?php
// --- CABECERAS DE PERMISO CORS ---
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// --- ¡AQUÍ ESTÁ LA SOLUCIÓN! ---
// Manejo de la petición de pre-vuelo (preflight) OPTIONS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    // Respondemos con un OK y terminamos el script.
    // El navegador ya tiene los permisos de las cabeceras de arriba.
    http_response_code(200);
    exit();
}

// Configuración de la base de datos local
$db_host = 'localhost';
$db_name = 'mercadotinder_db';
$db_user = 'root';
$db_pass = '';

$pdo = null;

try {
    $pdo = new PDO("mysql:host={$db_host};dbname={$db_name}", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("set names utf8");
} catch(PDOException $exception) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Error de conexión a la base de datos: " . $exception->getMessage()
    ]);
    exit();
}
?>