-- Script de configuração do banco de dados
-- Execute no MySQL com um usuário root

-- Criar banco de dados
CREATE DATABASE IF NOT EXISTS ava_semed 
DEFAULT CHARACTER SET utf8mb4 
DEFAULT COLLATE utf8mb4_unicode_ci;

-- Criar usuário
CREATE USER IF NOT EXISTS 'semed_admin'@'localhost' IDENTIFIED BY 'semed_root';

-- Conceder privilégios
GRANT ALL PRIVILEGES ON ava_semed.* TO 'semed_admin'@'localhost';

-- Aplicar mudanças
FLUSH PRIVILEGES;

-- Usar o banco
USE ava_semed;

-- Mensagem de confirmação
SELECT 'Banco de dados ava_semed configurado com sucesso!' AS status;
