<?php $abaAtual = $abaAtual ?? ''; ?>
<nav class="abas" aria-label="<?= e(t('nav.minha_conta')) ?>">
    <a href="<?= url('conta/reservas.php') ?>" <?= $abaAtual === 'reservas' ? 'aria-current="page"' : '' ?>><?= icone('calendar-check') ?> <?= e(t('conta.reservas')) ?></a>
    <a href="<?= url('conta/favoritos.php') ?>" <?= $abaAtual === 'favoritos' ? 'aria-current="page"' : '' ?>><?= icone('heart') ?> <?= e(t('conta.favoritos')) ?></a>
    <a href="<?= url('conta/perfil.php') ?>" <?= $abaAtual === 'perfil' ? 'aria-current="page"' : '' ?>><?= icone('settings') ?> <?= e(t('conta.perfil')) ?></a>
</nav>
