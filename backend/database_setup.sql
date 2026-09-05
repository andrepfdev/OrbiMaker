-- Script de configuração do banco de dados
-- Execute no MySQL com um usuário root

-- Criar banco de dados
CREATE DATABASE IF NOT EXISTS orbimaker
DEFAULT CHARACTER SET utf8mb4
DEFAULT COLLATE utf8mb4_unicode_ci;

-- Criar usuário (troque a senha de exemplo abaixo antes de usar em produção)
CREATE USER IF NOT EXISTS 'orbimaker_admin'@'localhost' IDENTIFIED BY 'CHANGE_ME';

-- Conceder privilégios
GRANT ALL PRIVILEGES ON orbimaker.* TO 'orbimaker_admin'@'localhost';

-- Aplicar mudanças
FLUSH PRIVILEGES;

-- Usar o banco
USE orbimaker;

-- Mensagem de confirmação
SELECT 'Banco de dados orbimaker configurado com sucesso!' AS status;
