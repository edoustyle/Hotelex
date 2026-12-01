<?php
/** Adiciona/remove um hotel dos favoritos. Responde JSON para o JavaScript ou redireciona. */
require __DIR__ . '/includes/app.php';

$querJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

if (!eh_post()) redirecionar(url());

$u = usuario();
if (!$u) {
    $_SESSION['voltar_para'] = parse_url($_SERVER['HTTP_REFERER'] ?? url(), PHP_URL_PATH) . (($q = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY)) ? "?$q" : '');
    flash('info', t('favorito.precisa_login'));
    if ($querJson) {
        http_response_code(401);
        header('Content-Type: application/json');
        exit(json_encode(['login' => url('entrar.php')]));
    }
    redirecionar(url('entrar.php'));
}
exigir_csrf();

$hotel = (int) post('hotel');
if (!valor('SELECT 1 FROM hoteis WHERE id = ?', [$hotel])) {
    http_response_code(404);
    exit;
}

if (valor('SELECT 1 FROM favoritos WHERE usuario_id = ? AND hotel_id = ?', [$u['id'], $hotel])) {
    sql('DELETE FROM favoritos WHERE usuario_id = ? AND hotel_id = ?', [$u['id'], $hotel]);
    $favorito = false;
} else {
    sql('INSERT INTO favoritos (usuario_id, hotel_id) VALUES (?, ?)', [$u['id'], $hotel]);
    $favorito = true;
}

if ($querJson) {
    header('Content-Type: application/json');
    exit(json_encode(['favorito' => $favorito]));
}
flash('sucesso', t($favorito ? 'favorito.adicionado' : 'favorito.removido'));
voltar();
