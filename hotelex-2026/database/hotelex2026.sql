-- =====================================================================
--  Hotelex 2026 - banco de dados
--  Importar no phpMyAdmin (aba "Importar") ou:  mysql -u root < database/hotelex2026.sql
--  ATENÇÃO: apaga e recria o banco `hotelex2026` (o banco `hotelex` do site antigo não é tocado).
--
--  Contas de demonstração (senha de todas: hotelex123)
--    hospede@hotelex.com   - hóspede com reservas, favoritos e uma estadia para avaliar
--    anfitriao@hotelex.com - dono dos hotéis de exemplo (acessa o painel do anunciante)
-- =====================================================================

DROP DATABASE IF EXISTS hotelex2026;
CREATE DATABASE hotelex2026 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotelex2026;

-- ---------------------------------------------------------------------
-- Pessoas
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(120) NOT NULL,
    email       VARCHAR(190) NOT NULL UNIQUE,
    cpf         CHAR(14)     NOT NULL UNIQUE,           -- 000.000.000-00
    telefone    VARCHAR(20)  NULL,
    senha_hash  VARCHAR(255) NOT NULL,                  -- password_hash()
    idioma      ENUM('pt','en','es') NOT NULL DEFAULT 'pt',
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Pedidos de "esqueci minha senha": guardamos só o hash do token
CREATE TABLE redefinicoes_senha (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    token_hash  CHAR(64) NOT NULL UNIQUE,               -- sha256 do token enviado por e-mail
    expira_em   DATETIME NOT NULL,
    usado_em    DATETIME NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Caixa de saída: e-mails "enviados" pelo sistema (ambiente de demonstração, sem SMTP)
CREATE TABLE emails (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    para        VARCHAR(190) NOT NULL,
    assunto     VARCHAR(200) NOT NULL,
    corpo_html  TEXT NOT NULL,
    lido        TINYINT(1) NOT NULL DEFAULT 0,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Hotéis
-- ---------------------------------------------------------------------
CREATE TABLE hoteis (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    dono_id      INT NOT NULL,
    nome         VARCHAR(120) NOT NULL,
    cnpj         CHAR(14) NOT NULL UNIQUE,              -- só números
    cidade       VARCHAR(80)  NOT NULL,
    estado       CHAR(2)      NOT NULL,
    endereco     VARCHAR(200) NOT NULL,
    telefone     VARCHAR(20)  NOT NULL,
    email        VARCHAR(190) NOT NULL,
    site         VARCHAR(255) NULL,
    descricao_pt TEXT NOT NULL,
    descricao_en TEXT NULL,                             -- traduções opcionais;
    descricao_es TEXT NULL,                             -- sem tradução, usa o português
    politicas    TEXT NULL,
    checkin_hora  TIME NOT NULL DEFAULT '14:00',
    checkout_hora TIME NOT NULL DEFAULT '12:00',
    ativo        TINYINT(1) NOT NULL DEFAULT 1,
    criado_em    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dono_id) REFERENCES usuarios (id),
    INDEX (cidade), INDEX (estado)
) ENGINE=InnoDB;

CREATE TABLE fotos (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    hotel_id  INT NOT NULL,
    caminho   VARCHAR(255) NOT NULL,                    -- relativo à pasta hotelex-2026/
    ordem     TINYINT NOT NULL DEFAULT 0,
    FOREIGN KEY (hotel_id) REFERENCES hoteis (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Comodidades: a chave vira texto traduzido (includes/idiomas/*.php)
CREATE TABLE comodidades (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    chave  VARCHAR(40) NOT NULL UNIQUE,
    icone  VARCHAR(40) NOT NULL,
    tipo   ENUM('hotel','quarto') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE hotel_comodidades (
    hotel_id       INT NOT NULL,
    comodidade_id  INT NOT NULL,
    PRIMARY KEY (hotel_id, comodidade_id),
    FOREIGN KEY (hotel_id) REFERENCES hoteis (id) ON DELETE CASCADE,
    FOREIGN KEY (comodidade_id) REFERENCES comodidades (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tipos de quarto de cada hotel (preço por noite e quantas unidades existem)
CREATE TABLE quartos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    hotel_id    INT NOT NULL,
    nome        VARCHAR(80) NOT NULL,
    camas       VARCHAR(80) NOT NULL,                   -- ex.: "1 cama de casal"
    capacidade  TINYINT NOT NULL,                       -- hóspedes por quarto
    preco_noite DECIMAL(10,2) NOT NULL,
    quantidade  SMALLINT NOT NULL DEFAULT 1,            -- unidades disponíveis
    FOREIGN KEY (hotel_id) REFERENCES hoteis (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Reservas, avaliações e favoritos
-- ---------------------------------------------------------------------
CREATE TABLE reservas (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    codigo       CHAR(8) NOT NULL UNIQUE,               -- código exibido ao hóspede
    usuario_id   INT NOT NULL,
    quarto_id    INT NOT NULL,
    checkin      DATE NOT NULL,
    checkout     DATE NOT NULL,
    hospedes     TINYINT NOT NULL,
    qtd_quartos  TINYINT NOT NULL DEFAULT 1,
    total        DECIMAL(10,2) NOT NULL,
    pagamento    ENUM('cartao','pix','boleto') NOT NULL,
    status       ENUM('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
    criado_em    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
    FOREIGN KEY (quarto_id)  REFERENCES quartos (id),
    CHECK (checkout > checkin)
) ENGINE=InnoDB;

-- Só quem se hospedou avalia, e uma vez por reserva
CREATE TABLE avaliacoes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    reserva_id  INT NOT NULL UNIQUE,
    hotel_id    INT NOT NULL,
    usuario_id  INT NOT NULL,
    nota        TINYINT NOT NULL CHECK (nota BETWEEN 1 AND 5),
    comentario  TEXT NULL,
    criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reserva_id) REFERENCES reservas (id) ON DELETE CASCADE,
    FOREIGN KEY (hotel_id)   REFERENCES hoteis (id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

CREATE TABLE favoritos (
    usuario_id INT NOT NULL,
    hotel_id   INT NOT NULL,
    criado_em  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id, hotel_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    FOREIGN KEY (hotel_id)   REFERENCES hoteis (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Visão com a nota média de cada hotel (usada na busca e nos cards)
CREATE VIEW hoteis_notas AS
SELECT h.id AS hotel_id,
       ROUND(AVG(a.nota), 1) AS nota_media,
       COUNT(a.id)           AS total_avaliacoes
  FROM hoteis h LEFT JOIN avaliacoes a ON a.hotel_id = h.id
 GROUP BY h.id;

-- =====================================================================
--  Dados de demonstração (fictícios)
-- =====================================================================

SET @senha = '$2y$10$.Iu8oUoksh5EfsUNKivut.RKTH2V9woT8EEs/0pogrOKVtOcDGkZS'; -- hotelex123

INSERT INTO usuarios (id, nome, email, cpf, telefone, senha_hash, idioma) VALUES
(1, 'Helena Anfitriã',  'anfitriao@hotelex.com',     '123.456.789-09', '(11) 99999-0001', @senha, 'pt'),
(2, 'Lucas Hóspede',    'hospede@hotelex.com',       '529.982.247-25', '(11) 99999-0002', @senha, 'pt'),
(3, 'Maria Oliveira',   'maria.oliveira@email.com',  '987.654.321-00', NULL, @senha, 'pt'),
(4, 'John Carter',      'john.carter@email.com',     '111.444.777-35', NULL, @senha, 'en'),
(5, 'Sofía Martínez',   'sofia.martinez@email.com',  '390.533.447-05', NULL, @senha, 'es');

INSERT INTO comodidades (id, chave, icone, tipo) VALUES
(1,  'wifi',         'wifi',           'hotel'),
(2,  'estacionamento','car',           'hotel'),
(3,  'piscina',      'waves',          'hotel'),
(4,  'pets',         'paw-print',      'hotel'),
(5,  'cafe',         'coffee',         'hotel'),
(6,  'restaurante',  'utensils',       'hotel'),
(7,  'academia',     'dumbbell',       'hotel'),
(8,  'spa',          'sparkles',       'hotel'),
(9,  'ar',           'snowflake',      'quarto'),
(10, 'banheira',     'bath',           'quarto'),
(11, 'servico_quarto','concierge-bell','quarto'),
(12, 'frigobar',     'wine',           'quarto'),
(13, 'tv',           'tv',             'quarto');

INSERT INTO hoteis (id, dono_id, nome, cnpj, cidade, estado, endereco, telefone, email, descricao_pt, descricao_en, descricao_es, politicas, checkin_hora, checkout_hora) VALUES
(1, 1, 'Hotel Collection', '90123456789012', 'Rio de Janeiro', 'RJ', 'Av. Atlântica, 1702 - Copacabana', '(21) 3333-0001', 'contato@collection.com',
 'Elegância à beira-mar em frente à praia de Copacabana. Quartos amplos com varanda, rooftop com piscina e vista para o Pão de Açúcar.',
 'Seaside elegance facing Copacabana beach. Spacious rooms with balconies, a rooftop pool and views of Sugarloaf Mountain.',
 'Elegancia frente al mar en la playa de Copacabana. Habitaciones amplias con balcón, piscina en la azotea y vistas al Pan de Azúcar.',
 'Cancelamento gratuito até 48h antes do check-in.', '14:00', '12:00'),
(2, 1, 'Hotel Centro', '56789012345678', 'Curitiba', 'PR', 'Rua XV de Novembro, 200 - Centro', '(41) 3333-0002', 'reservas@hotelcentro.com',
 'Hospedagem boutique no centro histórico, a passos da Rua das Flores. Design contemporâneo, café colonial e atendimento personalizado.',
 'Boutique stay in the historic center, steps from Rua das Flores. Contemporary design, colonial-style breakfast and personal service.',
 'Hospedaje boutique en el centro histórico, a pasos de la Rua das Flores. Diseño contemporáneo, desayuno colonial y atención personalizada.',
 'Cancelamento com reembolso de 50% até 24h antes.', '15:00', '12:00'),
(3, 1, 'Hotel Brasil', '78901234567890', 'Fortaleza', 'CE', 'Av. Beira Mar, 3000 - Meireles', '(85) 3333-0003', 'contato@hotelbrasil.com',
 'Pé na areia na Beira Mar de Fortaleza, com piscina de borda infinita e café da manhã regional com tapioca e frutas tropicais.',
 'Right on the sand of Fortaleza''s Beira Mar, with an infinity pool and a regional breakfast with tapioca and tropical fruit.',
 'A pie de playa en la Beira Mar de Fortaleza, con piscina infinita y desayuno regional con tapioca y frutas tropicales.',
 'Cancelamento gratuito até 72h antes do check-in.', '14:00', '11:00'),
(4, 1, 'Hotel Campinas', '12345678901234', 'Campinas', 'SP', 'Av. Norte-Sul, 1500 - Cambuí', '(19) 3333-0004', 'contato@hotelcampinas.com',
 'Moderno e prático no Cambuí, perto dos melhores restaurantes da cidade. Ideal para viagens de trabalho e fins de semana.',
 'Modern and practical in Cambuí, close to the city''s best restaurants. Ideal for business trips and weekends.',
 'Moderno y práctico en Cambuí, cerca de los mejores restaurantes de la ciudad. Ideal para viajes de trabajo y fines de semana.',
 'Cancelamento gratuito até 24h antes.', '14:00', '12:00'),
(5, 1, 'Lumière Paulista', '22333444000155', 'São Paulo', 'SP', 'Av. Paulista, 900 - Bela Vista', '(11) 3333-0005', 'ola@lumiere.com',
 'Design minimalista na Avenida Paulista, com spa, banheiras de imersão e a vida cultural de São Paulo na porta.',
 'Minimalist design on Avenida Paulista, with a spa, soaking tubs and São Paulo''s cultural life at the door.',
 'Diseño minimalista en la Avenida Paulista, con spa, bañeras de inmersión y la vida cultural de São Paulo en la puerta.',
 'Tarifa não reembolsável após a confirmação.', '15:00', '12:00'),
(6, 1, 'Villa Tropical', '33444555000166', 'Belém', 'PA', 'Av. Visconde de Souza Franco, 500 - Umarizal', '(91) 3333-0006', 'reservas@villatropical.com',
 'Um oásis amazônico perto da Estação das Docas, com jardim tropical, piscina e culinária paraense no restaurante.',
 'An Amazonian oasis near Estação das Docas, with a tropical garden, pool and Pará cuisine at the restaurant.',
 'Un oasis amazónico cerca de la Estação das Docas, con jardín tropical, piscina y cocina paraense en el restaurante.',
 'Cancelamento gratuito até 48h antes do check-in.', '14:00', '12:00'),
(7, 1, 'Pousada Serra Azul', '44555666000177', 'Ubatuba', 'SP', 'Estrada da Praia Vermelha, 77', '(12) 3333-0007', 'contato@serraazul.com',
 'Refúgio entre a mata atlântica e o mar, com suítes com hidromassagem e vista para a enseada.',
 'A hideaway between the Atlantic forest and the sea, with jacuzzi suites overlooking the bay.',
 'Un refugio entre la mata atlántica y el mar, con suites con hidromasaje y vista a la ensenada.',
 'Cancelamento gratuito até 7 dias antes.', '14:00', '11:00'),
(8, 1, 'Chalé Mirante', '55666777000188', 'Gramado', 'RS', 'Rua das Hortênsias, 1200', '(54) 3333-0008', 'contato@chalemirante.com',
 'Chalés aconchegantes na Serra Gaúcha com lareira, varanda panorâmica e fondue no jantar.',
 'Cozy chalets in the Serra Gaúcha with fireplaces, panoramic terraces and fondue for dinner.',
 'Chalés acogedores en la Serra Gaúcha con chimenea, terraza panorámica y fondue en la cena.',
 'Cancelamento gratuito até 5 dias antes.', '15:00', '11:00');

INSERT INTO fotos (hotel_id, caminho, ordem) VALUES
(1, 'assets/img/hotel_collection.jpg', 0), (1, 'assets/img/slide_2.jpg', 1), (1, 'assets/img/destino_rio.jpg', 2),
(2, 'assets/img/hotel_centro.jpg', 0),     (2, 'assets/img/slide_3.jpg', 1),
(3, 'assets/img/hotel_brasil.jpg', 0),     (3, 'assets/img/slide_1.jpg', 1), (3, 'assets/img/destino_ceara.jpg', 2),
(4, 'assets/img/hotel_campinas.jpg', 0),   (4, 'assets/img/slide_4.jpg', 1),
(5, 'assets/img/oferta_3.jpg', 0),         (5, 'assets/img/slide_3.jpg', 1), (5, 'assets/img/destino_sao_paulo.jpg', 2),
(6, 'assets/img/oferta_2.jpg', 0),         (6, 'assets/img/destino_belem.jpg', 1),
(7, 'assets/img/oferta_1.jpg', 0),         (7, 'assets/img/slide_1.jpg', 1),
(8, 'assets/img/oferta_4.jpg', 0),         (8, 'assets/img/slide_4.jpg', 1);

INSERT INTO hotel_comodidades (hotel_id, comodidade_id) VALUES
(1,1),(1,2),(1,3),(1,5),(1,6),(1,7),(1,9),(1,11),(1,12),(1,13),
(2,1),(2,5),(2,6),(2,9),(2,12),(2,13),
(3,1),(3,2),(3,3),(3,4),(3,5),(3,6),(3,9),(3,12),(3,13),
(4,1),(4,2),(4,4),(4,5),(4,7),(4,9),(4,13),
(5,1),(5,5),(5,6),(5,7),(5,8),(5,9),(5,10),(5,11),(5,12),(5,13),
(6,1),(6,2),(6,3),(6,5),(6,6),(6,9),(6,13),
(7,1),(7,2),(7,4),(7,5),(7,9),(7,10),(7,12),
(8,1),(8,2),(8,5),(8,6),(8,8),(8,10),(8,13);

INSERT INTO quartos (id, hotel_id, nome, camas, capacidade, preco_noite, quantidade) VALUES
(1,  1, 'Standard',            '1 cama queen',              2, 440.00, 10),
(2,  1, 'Superior Vista Mar',  '1 cama king',               2, 620.00, 6),
(3,  1, 'Suíte Família',       '1 king + 2 solteiro',       4, 890.00, 3),
(4,  2, 'Standard',            '1 cama de casal',           2, 380.00, 8),
(5,  2, 'Suíte Executiva',     '1 cama king',               2, 560.00, 4),
(6,  3, 'Standard',            '1 casal + 1 solteiro',      3, 591.00, 12),
(7,  3, 'Suíte Frente Mar',    '1 cama king',               2, 790.00, 4),
(8,  4, 'Standard',            '1 cama de casal',           2, 389.00, 15),
(9,  4, 'Triplo',              '3 camas de solteiro',       3, 469.00, 5),
(10, 5, 'Studio',              '1 cama queen',              2, 520.00, 8),
(11, 5, 'Suíte Spa',           '1 cama king + banheira',    2, 840.00, 3),
(12, 6, 'Standard Jardim',     '1 cama de casal',           2, 330.00, 10),
(13, 6, 'Bangalô',             '1 king + 1 solteiro',       3, 510.00, 4),
(14, 7, 'Suíte Hidro',         '1 cama king + hidro',       2, 680.00, 5),
(15, 8, 'Chalé Casal',         '1 cama king + lareira',     2, 750.00, 6),
(16, 8, 'Chalé Família',       '1 king + beliche',          4, 980.00, 3);

-- Reservas: as datas são relativas a hoje para a demonstração funcionar em qualquer dia
INSERT INTO reservas (id, codigo, usuario_id, quarto_id, checkin, checkout, hospedes, qtd_quartos, total, pagamento, status) VALUES
-- estadias passadas de outros hóspedes (geram as avaliações abaixo)
(1,  'HX7Q2M4A', 3, 1,  CURDATE() - INTERVAL 60 DAY, CURDATE() - INTERVAL 57 DAY, 2, 1, 1320.00, 'pix',    'confirmada'),
(2,  'HX3K9P1B', 4, 2,  CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 36 DAY, 2, 1, 2480.00, 'cartao', 'confirmada'),
(3,  'HX8L5T6C', 5, 7,  CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 27 DAY, 2, 1, 2370.00, 'cartao', 'confirmada'),
(4,  'HX2W8R3D', 3, 11, CURDATE() - INTERVAL 20 DAY, CURDATE() - INTERVAL 18 DAY, 2, 1, 1680.00, 'pix',    'confirmada'),
(5,  'HX6N4Y7E', 4, 15, CURDATE() - INTERVAL 50 DAY, CURDATE() - INTERVAL 47 DAY, 2, 1, 2250.00, 'cartao', 'confirmada'),
(6,  'HX9V1J5F', 5, 14, CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 12 DAY, 2, 1, 2040.00, 'boleto', 'confirmada'),
(7,  'HX4D6H2G', 3, 4,  CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 23 DAY, 2, 1, 760.00,  'pix',    'confirmada'),
(8,  'HX5S3B8H', 4, 8,  CURDATE() - INTERVAL 35 DAY, CURDATE() - INTERVAL 33 DAY, 1, 1, 778.00,  'cartao', 'confirmada'),
(9,  'HX1C7Z9J', 5, 12, CURDATE() - INTERVAL 45 DAY, CURDATE() - INTERVAL 42 DAY, 2, 1, 990.00,  'pix',    'confirmada'),
(10, 'HX7F2G6K', 3, 6,  CURDATE() - INTERVAL 70 DAY, CURDATE() - INTERVAL 66 DAY, 3, 1, 2364.00, 'cartao', 'confirmada'),
-- hóspede de demonstração: uma estadia passada (ainda sem avaliação) e uma futura (pode cancelar)
(11, 'HXDEMO01', 2, 6,  CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 7 DAY,  2, 1, 1773.00, 'pix',    'confirmada'),
(12, 'HXDEMO02', 2, 2,  CURDATE() + INTERVAL 20 DAY, CURDATE() + INTERVAL 24 DAY, 2, 1, 2480.00, 'cartao', 'confirmada');

INSERT INTO avaliacoes (reserva_id, hotel_id, usuario_id, nota, comentario, criado_em) VALUES
(1,  1, 3, 5, 'Vista incrível de Copacabana e café da manhã impecável. Voltaria com certeza!', NOW() - INTERVAL 56 DAY),
(2,  1, 4, 4, 'Great location right on the beach. Rooms are spacious, breakfast could have more options.', NOW() - INTERVAL 35 DAY),
(3,  3, 5, 5, 'La piscina infinita al atardecer es espectacular. Personal muy amable.', NOW() - INTERVAL 26 DAY),
(4,  5, 3, 5, 'A suíte spa é um sonho. Silêncio total no meio da Paulista.', NOW() - INTERVAL 17 DAY),
(5,  8, 4, 5, 'Fireplace, fondue and an amazing view. Perfect winter getaway.', NOW() - INTERVAL 46 DAY),
(6,  7, 5, 4, 'Muy tranquilo y rodeado de naturaleza. El camino es un poco difícil.', NOW() - INTERVAL 11 DAY),
(7,  2, 3, 4, 'Ótima localização para conhecer o centro a pé. Café colonial delicioso.', NOW() - INTERVAL 22 DAY),
(8,  4, 4, 4, 'Practical and clean, good for a business trip.', NOW() - INTERVAL 32 DAY),
(9,  6, 5, 5, 'El jardín tropical es precioso y la comida paraense, deliciosa.', NOW() - INTERVAL 41 DAY),
(10, 3, 3, 4, 'Pé na areia de verdade! Só o Wi-Fi que oscilava um pouco.', NOW() - INTERVAL 65 DAY);

INSERT INTO favoritos (usuario_id, hotel_id) VALUES (2, 5), (2, 8);

INSERT INTO emails (para, assunto, corpo_html, lido) VALUES
('hospede@hotelex.com', 'Bem-vindo(a) ao Hotelex', '<p>Olá, Lucas! Sua conta foi criada. Boas viagens!</p>', 1);
