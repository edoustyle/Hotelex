<?php
require __DIR__ . '/../includes/app.php';
$u = exigir_login();

$favoritos = linhas(sql_cards() . ' AND h.id IN (SELECT hotel_id FROM favoritos WHERE usuario_id = ?) ORDER BY h.nome', [$u['id']]);

$titulo = t('conta.favoritos');
$pagina = 'conta';
$abaAtual = 'favoritos';
require __DIR__ . '/../includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('nav.minha_conta')) ?></span>
        <h1 class="titulo"><?= t('favoritos.h1') ?></h1>
    </header>
    <?php require __DIR__ . '/../includes/abas-conta.php'; ?>

    <?php if (!$favoritos): ?>
        <div class="vazio">
            <?= icone('heart') ?>
            <h2 class="subtitulo"><?= e(t('favoritos.vazio_titulo')) ?></h2>
            <p><?= e(t('favoritos.vazio_texto')) ?></p>
            <a href="<?= url('buscar.php') ?>" class="botao botao--escuro"><?= e(t('reservas.explorar')) ?></a>
        </div>
    <?php else: ?>
        <div class="grade-cards" data-remover-ao-desfavoritar>
            <?php foreach ($favoritos as $h) echo card_hotel($h); ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>
