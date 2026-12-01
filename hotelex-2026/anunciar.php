<?php
require __DIR__ . '/includes/app.php';

$u = usuario();
$temHotel = $u && valor('SELECT 1 FROM hoteis WHERE dono_id = ? LIMIT 1', [$u['id']]);

$titulo = t('nav.anuncie');
$pagina = 'anunciar';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="pagina container">
    <div class="plano">
        <div class="revelar">
            <span class="rotulo"><?= e(t('anunciar.rotulo')) ?></span>
            <h1 class="titulo"><?= t('anunciar.h1') ?></h1>
            <p class="texto-2" style="margin-top:16px"><?= e(t('anunciar.texto')) ?></p>
            <ul class="plano__lista">
                <?php foreach (['alcance', 'painel', 'avaliacoes', 'idiomas', 'reservas'] as $b): ?>
                    <li><?= icone('circle-check') ?><span><strong><?= e(t("beneficio.$b.titulo")) ?>.</strong> <?= e(t("beneficio.$b.texto")) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="preco-plano noite revelar">
            <span class="rotulo"><?= e(t('anunciar.plano')) ?></span>
            <strong>R$ 2.800</strong>
            <p><?= e(t('anunciar.plano_info')) ?></p>
            <span class="linha-ouro"></span>
            <p><?= e(t('anunciar.sem_comissao')) ?></p>
            <?php if ($temHotel): ?>
                <a href="<?= url('painel/') ?>" class="botao botao--ouro"><?= e(t('painel.titulo')) ?> <?= icone('arrow-right') ?></a>
            <?php else: ?>
                <a href="<?= url('painel/hotel.php') ?>" class="botao botao--ouro"><?= e(t('anunciar.comecar')) ?> <?= icone('arrow-right') ?></a>
            <?php endif; ?>
            <p class="resumo__nota" style="color:var(--texto-3)"><?= e(t('anunciar.simulado')) ?></p>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
