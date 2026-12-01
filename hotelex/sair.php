<?php
require __DIR__ . '/includes/funcoes.php';

$_SESSION = [];
session_destroy();

session_start();
flash('sucesso', 'Você saiu da sua conta.');
redirecionar('index.php');
