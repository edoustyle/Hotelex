<?php $abaAtual = $abaAtual ?? ''; ?>
<nav class="abas" aria-label="<?= e(t('painel.titulo')) ?>">
    <a href="<?= url('painel/') ?>" <?= $abaAtual === 'visao' ? 'aria-current="page"' : '' ?>><?= icone('layout-dashboard') ?> <?= e(t('painel.visao')) ?></a>
    <a href="<?= url('painel/reservas.php') ?>" <?= $abaAtual === 'reservas' ? 'aria-current="page"' : '' ?>><?= icone('calendar-check') ?> <?= e(t('painel.reservas')) ?></a>
    <a href="<?= url('painel/hotel.php') ?>" <?= $abaAtual === 'novo' ? 'aria-current="page"' : '' ?>><?= icone('plus') ?> <?= e(t('painel.novo_hotel')) ?></a>
</nav>
