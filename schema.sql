-- Desafio Linktree - Programação Web I
-- Importe este arquivo no MySQL (phpMyAdmin > Importar, ou: mysql -u root < schema.sql)

CREATE DATABASE IF NOT EXISTS linktree
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE linktree;

-- Tabela exigida no enunciado
CREATE TABLE IF NOT EXISTS links (
  url     VARCHAR(255) NOT NULL PRIMARY KEY,
  nome    VARCHAR(50)  NOT NULL,
  apelido VARCHAR(50)  NOT NULL,
  INDEX idx_apelido (apelido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Parte 3: administradores (a senha é guardada como hash, nunca em texto puro)
CREATE TABLE IF NOT EXISTS admins (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  login      VARCHAR(50)  NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dados de exemplo (opcional)
INSERT IGNORE INTO links (url, nome, apelido) VALUES
  ('https://github.com',        'GitHub',    'fulano'),
  ('https://www.instagram.com', 'Instagram', 'fulano'),
  ('https://www.linkedin.com',  'LinkedIn',  'fulano');
