<?php
/**
 * Caixa de saída (somente no modo de demonstração).
 * Mostra os e-mails que o sistema "enviou": boas-vindas, recuperação de senha,
 * confirmação e cancelamento de reserva. Assim a apresentação funciona sem servidor de e-mail.
 */
require __DIR__ . '/includes/app.php';
if (!MODO_DEMO) {
    http_response_code(404);
    exit;
}

if (eh_post()) {
    exigir_csrf();
    sql('DELETE FROM emails');
    flash('sucesso', t('demo.caixa_limpa'));
    redirecionar(url('caixa-de-saida.php'));
}

$emails = linhas('SELECT id, para, assunto, lido, criado_em FROM emails ORDER BY id DESC LIMIT 100');
$abertoId = (int) get('id', (string) ($emails[0]['id'] ?? 0));
$aberto = $abertoId ? linha('SELECT * FROM emails WHERE id = ?', [$abertoId]) : null;
if ($aberto && !$aberto['lido']) {
    sql('UPDATE emails SET lido = 1 WHERE id = ?', [$abertoId]);
}

$titulo = t('demo.caixa');
$pagina = 'caixa';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= icone('inbox') ?> <?= e(t('demo.ambiente')) ?></span>
        <h1 class="titulo"><?= e(t('demo.caixa')) ?></h1>
        <p><?= e(t('demo.caixa_texto')) ?></p>
    </header>

    <?php if (!$emails): ?>
        <div class="vazio"><?= icone('inbox') ?><p><?= e(t('demo.caixa_vazia')) ?></p></div>
    <?php else: ?>
        <div class="caixa">
            <div class="caixa__lista">
                <?php foreach ($emails as $m): ?>
                    <a href="<?= url('caixa-de-saida.php', ['id' => $m['id']]) ?>" class="caixa__item <?= !$m['lido'] && $m['id'] != $abertoId ? 'nao-lido' : '' ?>" <?= $m['id'] == $abertoId ? 'aria-current="true"' : '' ?>>
                        <strong><?= e($m['assunto']) ?></strong>
                        <small><?= e($m['para']) ?> · <?= data($m['criado_em']) ?> <?= substr($m['criado_em'], 11, 5) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="caixa__leitura">
                <?php if ($aberto): ?>
                    <div class="caixa__cabeca">
                        <h2><?= e($aberto['assunto']) ?></h2>
                        <?= e(t('demo.para')) ?>: <?= e($aberto['para']) ?> · <?= data($aberto['criado_em'], 'longa') ?> <?= substr($aberto['criado_em'], 11, 5) ?>
                    </div>
                    <!-- O corpo é gerado pelo próprio sistema (email_modelo), com os dados do usuário já escapados -->
                    <div class="caixa__corpo"><?= $aberto['corpo_html'] ?></div>
                <?php endif; ?>
            </div>
        </div>
        <form method="post" style="margin-top:16px" data-confirmar="<?= e(t('demo.limpar_pergunta')) ?>" data-confirmar-sim="<?= e(t('demo.limpar')) ?>">
            <?= campo_csrf() ?>
            <button type="submit" class="botao botao--contorno botao--p"><?= icone('trash-2') ?> <?= e(t('demo.limpar')) ?></button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
