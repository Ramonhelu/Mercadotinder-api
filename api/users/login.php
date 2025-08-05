<?php
// Incluimos la conexión a la base de datos, que ya tiene las cabeceras CORS.
require_once '../../config/database.php';

// --- Lógica Principal del Script ---

// 1. Obtenemos los datos enviados desde el frontend
$data = json_decode(file_get_contents("php://input"));

// 2. Validación básica de datos
if (
    !isset($data->email) || !filter_var($data->email, FILTER_VALIDATE_EMAIL) ||
    !isset($data->password) || empty($data->password)
) {
    http_response_code(400); // Bad Request
    echo json_encode(["status" => "error", "message" => "Email o contraseña inválidos."]);
    exit();
}

// 3. Sanitizamos los datos de entrada
$email = htmlspecialchars(strip_tags($data->email));
$password = $data->password; // La contraseña no se sanitiza porque se usará con password_verify

try {
    // 4. Buscamos al usuario por su email en la base de datos
    // NOTA: He quitado 'is_admin' ya que no lo tenemos en nuestro diseño de tabla final.
    // Si lo necesitas, solo tienes que volver a añadir la columna 'is_admin' a la tabla 'users'.
    $query = "SELECT id, name, email, password_hash, avatar_url FROM users WHERE email = :email LIMIT 1";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    // 5. Verificamos si se encontró al usuario
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // 6. Verificamos que la contraseña coincida con el hash guardado
        if (password_verify($password, $user['password_hash'])) {
            
            // ¡Éxito! Preparamos los datos del usuario para devolverlos.
            // Es una buena práctica de seguridad quitar el hash de la contraseña de la respuesta.
            unset($user['password_hash']);
            
            // En una aplicación real, aquí generarías un token (JWT) para las sesiones.
            // Por ahora, devolver los datos del usuario está perfecto.

            http_response_code(200); // OK
            echo json_encode([
                "status" => "success",
                "message" => "Login exitoso.",
                "user" => $user
            ]);

        } else {
            // La contraseña no coincide
            http_response_code(401); // Unauthorized
            echo json_encode(["status" => "error", "message" => "La contraseña es incorrecta."]);
        }
    } else {
        // No se encontró ningún usuario con ese email
        http_response_code(404); // Not Found
        echo json_encode(["status" => "error", "message" => "El usuario no existe."]);
    }

} catch (PDOException $e) {
    // Manejo de errores de la base de datos
    http_response_code(500);
    // En producción, no mostrar el mensaje de error detallado al usuario.
    echo json_encode(["status" => "error", "message" => "Ocurrió un error en el servidor."]);
}
?>