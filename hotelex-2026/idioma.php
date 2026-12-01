<?php
/** Troca o idioma do site: idioma.php?lang=en&volta=/pagina-atual */
require __DIR__ . '/includes/app.php';

$lang = get('lang');
if (isset(IDIOMAS[$lang])) {
    setcookie('idioma', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    if ($u = usuario()) {
        sql('UPDATE usuarios SET idioma = ? WHERE id = ?', [$lang, $u['id']]);
    }
}

// Só volta para páginas deste site (evita redirecionamento para sites externos)
$volta = get('volta');
redirecionar(str_starts_with($volta, BASE . '/') && !str_starts_with($volta, '//') ? $volta : url());
