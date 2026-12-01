-- =====================================================================
--  Hotelex - banco de dados
--  Importar no phpMyAdmin (aba "Importar") ou pelo terminal:
--      mysql -u root < database/hotelex.sql
--
--  ATENÇÃO: este script APAGA e recria o banco `hotelex`.
--
--  Usuário de demonstração:  demo@hotelex.com  /  hotelex123
-- =====================================================================

DROP DATABASE IF EXISTS hotelex;
CREATE DATABASE hotelex CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotelex;

-- ---------------------------------------------------------------------
-- Usuários (hóspedes)
-- ---------------------------------------------------------------------
CREATE TABLE usuario (
    id_cadastro    INT AUTO_INCREMENT UNIQUE,
    nome_completo  VARCHAR(200) NOT NULL,
    cpf            VARCHAR(14)  NOT NULL,          -- formato 000.000.000-00
    email          VARCHAR(200) NOT NULL UNIQUE,
    senha          VARCHAR(255) NOT NULL,          -- hash gerado por password_hash()
    PRIMARY KEY (cpf)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Hotéis anunciados
-- ---------------------------------------------------------------------
CREATE TABLE hotel (
    id_hotel      INT AUTO_INCREMENT UNIQUE,
    nome_empresa  VARCHAR(200)  NOT NULL,
    cnpj          VARCHAR(14)   NOT NULL,          -- somente números
    endereco      VARCHAR(200)  NOT NULL,
    telefone      VARCHAR(15)   NOT NULL,
    email         VARCHAR(200)  NOT NULL,
    sitex         VARCHAR(255)  NULL,
    descricao     VARCHAR(1000) NULL,
    politicas     VARCHAR(1000) NULL,
    max_quartos   TINYINT       NOT NULL DEFAULT 1, -- nº máximo de camas por quarto
    preco_base    DECIMAL(10,2) NOT NULL DEFAULT 0, -- valor da diária
    PRIMARY KEY (cnpj)
) ENGINE=InnoDB;

CREATE TABLE comodidades_hotel (
    id_comodidade          INT AUTO_INCREMENT PRIMARY KEY,
    cnpj_hotel             VARCHAR(14) NOT NULL UNIQUE,
    Wi_Fi_Gratuito         TINYINT(1) NOT NULL DEFAULT 0,
    Estacionamento_Privado TINYINT(1) NOT NULL DEFAULT 0,
    Piscina                TINYINT(1) NOT NULL DEFAULT 0,
    Aceita_Pets            TINYINT(1) NOT NULL DEFAULT 0,
    Cafe_da_manha          TINYINT(1) NOT NULL DEFAULT 0,
    Almoco                 TINYINT(1) NOT NULL DEFAULT 0,
    Jantar                 TINYINT(1) NOT NULL DEFAULT 0,
    Academia               TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (cnpj_hotel) REFERENCES hotel (cnpj) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE comodidades_quarto (
    id_quarto          INT AUTO_INCREMENT PRIMARY KEY,
    cnpj_hotel         VARCHAR(14) NOT NULL UNIQUE,
    Ar_Condicionado    TINYINT(1) NOT NULL DEFAULT 0,
    Banheiro_privativo TINYINT(1) NOT NULL DEFAULT 0,
    Servico_de_quarto  TINYINT(1) NOT NULL DEFAULT 0,
    Frigobar           TINYINT(1) NOT NULL DEFAULT 0,
    Hidromassagem      TINYINT(1) NOT NULL DEFAULT 0,
    Banheira           TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (cnpj_hotel) REFERENCES hotel (cnpj) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Fotos do hotel: o arquivo fica em disco, o banco guarda só o caminho
CREATE TABLE imagens_hotel (
    id_imagem   INT AUTO_INCREMENT PRIMARY KEY,
    cnpj_hotel  VARCHAR(14)  NOT NULL,
    nome_imagem VARCHAR(255) NOT NULL,
    caminho     VARCHAR(255) NOT NULL,             -- relativo à pasta hotelex/
    FOREIGN KEY (cnpj_hotel) REFERENCES hotel (cnpj) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE avaliacao (
    cnpj_hotel           VARCHAR(14) NOT NULL PRIMARY KEY,
    quantidade_avaliacao INT NOT NULL DEFAULT 0,
    numero_estrela       TINYINT NOT NULL DEFAULT 0 CHECK (numero_estrela BETWEEN 0 AND 5),
    FOREIGN KEY (cnpj_hotel) REFERENCES hotel (cnpj) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Reservas
-- ---------------------------------------------------------------------
CREATE TABLE reserva (
    id_reserva         INT AUTO_INCREMENT PRIMARY KEY,
    cpf_usuario        VARCHAR(14) NOT NULL,
    cnpj_hotel         VARCHAR(14) NOT NULL,
    checkin_reserva    DATE NOT NULL,
    checkout_reserva   DATE NOT NULL,
    quantidade_reserva TINYINT NOT NULL,          -- quantidade de quartos
    Numero_cama        TINYINT NOT NULL,
    tipo_cama          ENUM('Solteiro','Casal','Beliche') NOT NULL,
    tipo_acomodacao    ENUM('Quarto','Suíte') NOT NULL,
    metodos_pagamento  ENUM('Crédito','Pix','Boleto') NOT NULL,
    preco_total        DECIMAL(10,2) NOT NULL,
    criado_em          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cpf_usuario) REFERENCES usuario (cpf),
    FOREIGN KEY (cnpj_hotel)  REFERENCES hotel (cnpj)
) ENGINE=InnoDB;

-- =====================================================================
--  Dados de demonstração (fictícios)
-- =====================================================================

-- senha de todos: hotelex123
INSERT INTO usuario (nome_completo, cpf, email, senha) VALUES
('Usuário Demonstração', '123.456.789-09', 'demo@hotelex.com',          '$2y$10$.Iu8oUoksh5EfsUNKivut.RKTH2V9woT8EEs/0pogrOKVtOcDGkZS'),
('Maria Oliveira',       '987.654.321-00', 'maria.oliveira@email.com',  '$2y$10$.Iu8oUoksh5EfsUNKivut.RKTH2V9woT8EEs/0pogrOKVtOcDGkZS'),
('João Silva',           '111.444.777-35', 'joao.silva@email.com',      '$2y$10$.Iu8oUoksh5EfsUNKivut.RKTH2V9woT8EEs/0pogrOKVtOcDGkZS');

INSERT INTO hotel (nome_empresa, cnpj, endereco, telefone, email, sitex, descricao, politicas, max_quartos, preco_base) VALUES
('Hotel Campinas',   '12345678901234', 'Av. Norte-Sul, 1500 - Campinas, SP',          '19999990001', 'contato@hotelcampinas.com',   NULL,
 'Hotel moderno no coração de Campinas, a poucos minutos do centro e dos principais shoppings da cidade.',
 'Check-in a partir das 14h e check-out até 12h. Cancelamento gratuito até 48h antes da entrada.', 4, 389.00),
('Hotel Centro',     '56789012345678', 'Rua XV de Novembro, 200 - Curitiba, PR',      '41999990002', 'reservas@hotelcentro.com',    NULL,
 'Hospedagem de luxo no centro histórico, com quartos amplos e vista para a cidade.',
 'Check-in a partir das 15h. Cancelamento com reembolso de 50% até 24h antes.', 4, 1000.00),
('Hotel Brasil',     '78901234567890', 'Av. Beira Mar, 3000 - Fortaleza, CE',         '85999990003', 'contato@hotelbrasil.com',     NULL,
 'Hotel pé na areia com piscina e café da manhã regional incluso.',
 'Check-in a partir das 14h e check-out até 11h. Cancelamento gratuito até 72h antes.', 3, 591.00),
('Hotel Collection', '90123456789012', 'Av. Atlântica, 1702 - Rio de Janeiro, RJ',    '21999990004', 'contato@hotelcollection.com', NULL,
 'Elegância e conforto em frente à praia de Copacabana.',
 'Check-in a partir das 14h. Não reembolsável após a confirmação.', 4, 440.00);

INSERT INTO comodidades_hotel (cnpj_hotel, Wi_Fi_Gratuito, Estacionamento_Privado, Piscina, Aceita_Pets, Cafe_da_manha, Almoco, Jantar, Academia) VALUES
('12345678901234', 1, 1, 0, 1, 1, 0, 0, 1),
('56789012345678', 1, 1, 1, 0, 1, 1, 1, 1),
('78901234567890', 1, 0, 1, 1, 1, 1, 0, 0),
('90123456789012', 1, 1, 1, 0, 1, 0, 1, 1);

INSERT INTO comodidades_quarto (cnpj_hotel, Ar_Condicionado, Banheiro_privativo, Servico_de_quarto, Frigobar, Hidromassagem, Banheira) VALUES
('12345678901234', 1, 1, 0, 1, 0, 0),
('56789012345678', 1, 1, 1, 1, 1, 1),
('78901234567890', 1, 1, 1, 1, 0, 0),
('90123456789012', 1, 1, 1, 1, 1, 0);

INSERT INTO imagens_hotel (cnpj_hotel, nome_imagem, caminho) VALUES
('12345678901234', 'Hotel Campinas',   'assets/images/hotel_campinas.jpg'),
('56789012345678', 'Hotel Centro',     'assets/images/hotel_centro.jpg'),
('78901234567890', 'Hotel Brasil',     'assets/images/hotel_brasil.jpg'),
('90123456789012', 'Hotel Collection', 'assets/images/hotel_collection.jpg');

INSERT INTO avaliacao (cnpj_hotel, quantidade_avaliacao, numero_estrela) VALUES
('12345678901234',  92, 5),
('56789012345678', 150, 4),
('78901234567890',  90, 3),
('90123456789012', 182, 4);
