CREATE DATABASE IF NOT EXISTS disciplinas_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE disciplinas_db;

CREATE TABLE IF NOT EXISTS disciplinas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sigla VARCHAR(20) NOT NULL UNIQUE,
    nome VARCHAR(120) NOT NULL,
    carga_horaria INT NOT NULL
);

INSERT INTO disciplinas (sigla, nome, carga_horaria) VALUES
('FPR', 'Fundamentos de Programação', 60),
('RC', 'Redes de Computadores', 80);
