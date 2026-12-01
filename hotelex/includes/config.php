<?php
// Configuração do banco de dados (padrão do XAMPP)
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'hotelex';

// Regras de preço da reserva (valores somados à diária base do hotel)
const PRECO_POR_CAMA      = 10;  // cada cama acrescenta R$ 10
const PRECO_SUITE         = 50;  // suíte custa mais R$ 50
const PRECO_CAMA_CASAL    = 20;  // cama de casal custa mais R$ 20
const PRECO_CAMA_BELICHE  = 30;  // beliche custa mais R$ 30
const PRECO_QUARTO_EXTRA  = 15;  // cada quarto além do primeiro custa mais R$ 15

// Pasta onde ficam as fotos enviadas pelos hotéis (relativa à pasta hotelex/)
const PASTA_UPLOADS = 'uploads';
const TAMANHO_MAX_FOTO = 5 * 1024 * 1024; // 5 MB
