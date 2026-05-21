CREATE DATABASE crudsimples DEFAULT CHARACTER SET utf8 DEFAULT COLLATE utf8_general_ci;
USE crudsimples;
CREATE TABLE contatos (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(45) NOT NULL,
    email VARCHAR(45) NOT NULL,
    celular VARCHAR(15) DEFAULT NULL
);
-- Inserindo dados
INSERT INTO contatos (nome, email, celular) VALUES 
('Zé Ruela do 2DS', 'souotario@otarios.com', '15997242424'),
('Jamelina Tantã do 2DS', 'ramelenta@otarios.com', '15997554469'),
('Jão Tontão do 2DS', 'jaomane@otarios.com', '15997245577');
-- Alterando a tabela de contatos para colocar o campo 'foto'
ALTER TABLE contatos ADD COLUMN foto varchar(30);