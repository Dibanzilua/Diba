<?php
session_start();

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bsd');

// Configurações de upload
define('UPLOAD_DIR_IMAGENS', 'assets/uploads/imagens/');
define('UPLOAD_DIR_VIDEOS', 'assets/uploads/videos/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);
define('ALLOWED_VIDEO_TYPES', ['mp4', 'webm']);

// Conexão com o banco de dados
try {
    $pdo = new PDO("mysql:host=". DB_HOST. ";dbname=". DB_NAME. ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // segurança extra
} catch (PDOException $e) {
    die("Erro de conexão: ". $e->getMessage());
}

// Função para gerar token anônimo
function generateToken() {
    return bin2hex(random_bytes(16));
}
?>
