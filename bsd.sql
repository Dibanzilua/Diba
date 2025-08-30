-- Usando este para a plataforma (Mysql)
CREATE DATABASE bsd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE bsd;

-- Tabela de Departamentos
CREATE TABLE departamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL UNIQUE,
    descricao TEXT,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Denúncias
CREATE TABLE denuncias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conteudo TEXT NOT NULL,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    departamento_id INT NOT NULL,
    visibilidade ENUM('publico', 'executivo') NOT NULL,
    anonimo BOOLEAN DEFAULT TRUE,
    status ENUM('pendente', 'em_andamento', 'resolvido') DEFAULT 'pendente',
    FOREIGN KEY (departamento_id) REFERENCES departamentos(id)
);

-- Tabela de Mídias 
CREATE TABLE midias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    denuncia_id INT NOT NULL,
    tipo ENUM('imagem', 'video') NOT NULL,
    caminho VARCHAR(255) NOT NULL,
    FOREIGN KEY (denuncia_id) REFERENCES denuncias(id) ON DELETE CASCADE
);

-- Tabela de Apoios
CREATE TABLE apoios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    denuncia_id INT NOT NULL,
    ip_usuario VARCHAR(45) NOT NULL,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (denuncia_id) REFERENCES denuncias(id) ON DELETE CASCADE,
    UNIQUE KEY (denuncia_id, ip_usuario)
);

CREATE TABLE super_admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    criado_por INT DEFAULT NULL,
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (criado_por) REFERENCES super_admins(id) ON DELETE SET NULL
);

-- Tabela de Executivos
    CREATE TABLE executivos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    criado_por INT NOT NULL,
    is_admin TINYINT(1) DEFAULT 0,
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (criado_por) REFERENCES executivos(id)
);

-- Tabela de Comentários
CREATE TABLE comentarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    denuncia_id INT NOT NULL,
    executivo_id INT NOT NULL,
    conteudo TEXT NOT NULL,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (denuncia_id) REFERENCES denuncias(id) ON DELETE CASCADE,
    FOREIGN KEY (executivo_id) REFERENCES executivos(id) ON DELETE CASCADE
);


-- Inserir alguns departamentos iniciais
INSERT INTO departamentos (nome, descricao) VALUES
    ('Administração', 'Departamento administrativo'),
    ('Financeiro', 'Setor financeiro e contábil'),
    ('RH', 'Recursos Humanos'),
    ('TI', 'Tecnologia da Informação'),
    ('Operações', 'Operações e logística');