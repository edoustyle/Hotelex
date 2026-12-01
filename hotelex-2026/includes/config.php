<?php
// Banco de dados (padrão do XAMPP). O site antigo usa o banco `hotelex`; este usa `hotelex2026`.
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'hotelex2026';

const IDIOMAS = ['pt' => 'Português', 'en' => 'English', 'es' => 'Español'];
const IDIOMA_PADRAO = 'pt';

// Uploads de fotos dos hotéis (relativo à pasta hotelex-2026/)
const PASTA_UPLOADS = 'uploads';
const FOTO_TAMANHO_MAX = 5 * 1024 * 1024;

// Recuperação de senha
const TOKEN_SENHA_VALIDADE_MIN = 60;

// Ambiente de demonstração: mostra o link da "Caixa de saída" (e-mails simulados)
const MODO_DEMO = true;
