CREATE DATABASE IF NOT EXISTS water_falls CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE water_falls;

CREATE TABLE IF NOT EXISTS perguntas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pergunta TEXT NOT NULL,
  tipo VARCHAR(20) NOT NULL
);
CREATE TABLE IF NOT EXISTS respostas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pergunta_id INT NOT NULL,
  texto TEXT NOT NULL,
  correta TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (pergunta_id) REFERENCES perguntas(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  email VARCHAR(200) NOT NULL
);

-- Dados de exemplo (opcional)
INSERT INTO perguntas (pergunta,tipo) VALUES
('Quanto é 2 + 2?','multipla'),
('Qual linguagem estamos usando?','multipla'),
('O que é programação?','discursiva');
INSERT INTO respostas (pergunta_id,texto,correta) VALUES
(1,'3',0),(1,'4',1),(1,'5',0),
(2,'Java',0),(2,'PHP',1),(2,'Python',0),
(3,'É o processo de criar instruções para um computador.',1);