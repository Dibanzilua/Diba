<?php
require_once 'config.php';

// Função para verificar login
function isLoggedIn() {
    return isset($_SESSION['usuario_tipo']);
}

// Verifica se é superadmin
function isSuperAdmin() {
    return isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'superadmin';
}

// Verifica se é executivo
function isExecutivo() {
    return isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'executivo';
}

// Função para fazer upload de arquivos
function uploadFile($file, $type) {
    $targetDir = $type === 'image' ? UPLOAD_DIR_IMAGENS : UPLOAD_DIR_VIDEOS;
    $allowedTypes = $type === 'image' ? ALLOWED_IMAGE_TYPES : ALLOWED_VIDEO_TYPES;
    
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExt, $allowedTypes)) {
        return ['success' => false, 'message' => 'Tipo de arquivo não permitido.'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Arquivo muito grande. Tamanho máximo: 10MB.'];
    }
    
    $fileName = uniqid() . '.' . $fileExt;
    $targetPath = $targetDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'path' => $fileName];
    } else {
        return ['success' => false, 'message' => 'Erro ao fazer upload do arquivo.'];
    }
}

// Função para verificar se usuário já apoiou a denúncia
function jaApoiou($denuncia_id, $ip) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id FROM apoios WHERE denuncia_id = ? AND ip_address = ?");
    $stmt->execute([$denuncia_id, $ip]);
    return $stmt->fetch() !== false;
}


?>