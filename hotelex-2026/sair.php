<?php
require __DIR__ . '/includes/app.php';

if (eh_post()) {
    exigir_csrf();
    $_SESSION = [];
    session_destroy();
    session_start();
    flash('sucesso', t('auth.saiu'));
}
redirecionar(url());
