CREATE DATABASE IF NOT EXISTS albergue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE albergue;

CREATE TABLE quarto (
 id_quarto INT AUTO_INCREMENT PRIMARY KEY,
 nome VARCHAR(10) NOT NULL UNIQUE,
 quantidade_camas INT NOT NULL,
 tem_banheiro TINYINT(1) NOT NULL DEFAULT 0
);

CREATE TABLE cama (
 id_cama INT AUTO_INCREMENT PRIMARY KEY,
 id_quarto INT NOT NULL,
 status VARCHAR(20) NOT NULL DEFAULT 'disponivel',
 FOREIGN KEY (id_quarto) REFERENCES quarto(id_quarto) ON DELETE CASCADE
);

CREATE TABLE caracteristicas (
 id_caracteristica INT AUTO_INCREMENT PRIMARY KEY,
 id_cama INT NOT NULL,
 descricao VARCHAR(150) NOT NULL,
 FOREIGN KEY (id_cama) REFERENCES cama(id_cama) ON DELETE CASCADE
);

CREATE TABLE cliente (
 id_cliente INT AUTO_INCREMENT PRIMARY KEY,
 nome VARCHAR(100) NOT NULL,
 email VARCHAR(120) NOT NULL
);

CREATE TABLE agendamento (
 id_agendamento INT AUTO_INCREMENT PRIMARY KEY,
 id_cliente INT NOT NULL,
 id_cama INT NOT NULL,
 data_inicio DATE NOT NULL,
 data_fim DATE NOT NULL,
 FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
 FOREIGN KEY (id_cama) REFERENCES cama(id_cama)
);

CREATE TABLE pagamento (
 id_pagamento INT AUTO_INCREMENT PRIMARY KEY,
 id_agendamento INT NOT NULL,
 valor DECIMAL(10,2) NOT NULL DEFAULT 0,
 status VARCHAR(30) NOT NULL DEFAULT 'pendente',
 FOREIGN KEY (id_agendamento) REFERENCES agendamento(id_agendamento) ON DELETE CASCADE
);

-- Dados iniciais opcionais:
INSERT INTO quarto (nome, quantidade_camas, tem_banheiro) VALUES ('A1',4,1);
INSERT INTO cama (id_quarto,status) VALUES (1,'disponivel'),(1,'disponivel'),(1,'disponivel'),(1,'disponivel');
INSERT INTO caracteristicas (id_cama,descricao) VALUES (1,'Beliche superior, perto da janela'),(2,'Beliche inferior'),(3,'Beliche superior'),(4,'Beliche inferior, perto da porta');