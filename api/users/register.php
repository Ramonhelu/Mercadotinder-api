<?php
// Incluimos la conexión a la base de datos, que ya tiene las cabeceras CORS.
require_once '../../config/database.php';

// Importamos las clases de PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Incluimos el autoloader de Composer, que carga PHPMailer
require '../../vendor/autoload.php';

// --- Funciones Auxiliares ---

/**
 * Genera un código de referido alfanumérico.
 * @param int $length La longitud del código.
 * @return string El código generado.
 */
function generateReferralCode($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * Envía un correo electrónico usando PHPMailer y Gmail SMTP.
 * @param string $to El destinatario.
 * @param string $subject El asunto.
 * @param string $body El cuerpo del correo (puede ser HTML).
 * @return bool True si se envió, False si hubo un error.
 */
function sendEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        // Configuración del servidor SMTP (ejemplo con Gmail)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'heluenimayorista@gmail.com'; // TU CORREO DE GMAIL
        $mail->Password   = 'tuejy edmw nhkz demy'; // ¡IMPORTANTE! Es una contraseña de aplicación de Google
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        // Remitente y Destinatario
        $mail->setFrom('heluenimayorista@gmail.com', 'Equipo de MercadoTinder');
        $mail->addAddress($to);

        // Contenido del correo
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // En un entorno real, registrarías este error en un archivo de logs.
        // error_log("PHPMailer Error: {$mail->ErrorInfo}");
        return false;
    }
}


// --- Lógica Principal del Script ---

// 1. Obtenemos los datos enviados desde el frontend
$data = json_decode(file_get_contents("php://input"));

// 2. Validación básica de datos
if (
    !isset($data->name) || empty(trim($data->name)) ||
    !isset($data->email) || !filter_var($data->email, FILTER_VALIDATE_EMAIL) ||
    !isset($data->password) || strlen($data->password) < 6
) {
    http_response_code(400); // Bad Request
    echo json_encode(["status" => "error", "message" => "Datos inválidos. Por favor, revisa los campos."]);
    exit();
}

// 3. Sanitizamos y preparamos los datos
$name = htmlspecialchars(strip_tags($data->name));
$email = htmlspecialchars(strip_tags($data->email));
$password_hash = password_hash($data->password, PASSWORD_BCRYPT);
$referral_code = generateReferralCode();
$referrer_id = null;

// 4. Verificamos si vino referido por alguien
if (isset($data->referrer_code) && !empty($data->referrer_code)) {
    try {
        $stmt_ref = $pdo->prepare("SELECT id FROM users WHERE referral_code = :referrer_code LIMIT 1");
        $stmt_ref->bindParam(':referrer_code', $data->referrer_code);
        $stmt_ref->execute();
        if ($stmt_ref->rowCount() > 0) {
            $referrer = $stmt_ref->fetch(PDO::FETCH_ASSOC);
            $referrer_id = $referrer['id'];
        }
    } catch (PDOException $e) {
        // No detenemos el registro si falla la búsqueda del referente, pero sí lo registramos.
        // error_log("Error al buscar referente: " . $e->getMessage());
    }
}

// 5. Intentamos insertar el nuevo usuario en la base de datos
try {
    $query = "INSERT INTO users (name, email, password_hash, referral_code, referrer_id) VALUES (:name, :email, :password_hash, :referral_code, :referrer_id)";
    $stmt = $pdo->prepare($query);

    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password_hash', $password_hash);
    $stmt->bindParam(':referral_code', $referral_code);
    $stmt->bindParam(':referrer_id', $referrer_id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        // Envío de correos (esto puede ralentizar la respuesta, se podría mover a una cola de trabajos)
        $admin_email = 'heluenimayorista@gmail.com';
        
        // Email para el admin
        sendEmail($admin_email, "Nuevo Registro en MercadoTinder", "Se ha registrado: $name ($email)");

        // Email de bienvenida para el usuario
        $user_subject = "¡Bienvenido a MercadoTinder!";
        $user_body = "<h1>¡Hola $name!</h1><p>Gracias por unirte a MercadoTinder. Tu código de referido para compartir y ganar es: <strong>$referral_code</strong></p><p>¡Empieza a descubrir productos increíbles ahora!</p>";
        sendEmail($email, $user_subject, $user_body);

        // Respuesta exitosa al frontend
        http_response_code(201); // Created
        echo json_encode(["status" => "success", "message" => "Usuario creado exitosamente."]);
    } else {
        http_response_code(500); // Internal Server Error
        echo json_encode(["status" => "error", "message" => "No se pudo crear el usuario."]);
    }
} catch (PDOException $e) {
    // Manejo de errores específicos de la base de datos
    if ($e->getCode() == 23000) { // Código de error para clave duplicada (email)
        http_response_code(409); // Conflict
        echo json_encode(["status" => "error", "message" => "El correo electrónico ya está en uso."]);
    } else {
        http_response_code(500);
        // En producción, no mostrar el mensaje de error detallado al usuario.
        echo json_encode(["status" => "error", "message" => "Ocurrió un error en el servidor."]);
    }
}
?>