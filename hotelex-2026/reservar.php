<?php
/**
 * Checkout da reserva.
 * GET  -> mostra o resumo e as formas de pagamento
 * POST -> confere tudo de novo no servidor, grava a reserva e envia o e-mail
 */
require __DIR__ . '/includes/app.php';
$u = exigir_login();

$dados = eh_post() ? $_POST : $_GET;
$quartoId = (int) ($dados['quarto'] ?? 0);
$checkin  = (string) ($dados['checkin'] ?? '');
$checkout = (string) ($dados['checkout'] ?? '');
$hospedes = max(1, min(12, (int) ($dados['hospedes'] ?? 1)));
$qtd      = max(1, min(5, (int) ($dados['qtd'] ?? 1)));

$quarto = linha('SELECT q.*, h.id AS hotel_id, h.nome AS hotel_nome, h.cidade, h.estado, h.politicas, h.checkin_hora, h.checkout_hora,
                        (SELECT caminho FROM fotos f WHERE f.hotel_id = h.id ORDER BY ordem, id LIMIT 1) AS capa
                   FROM quartos q JOIN hoteis h ON h.id = q.hotel_id WHERE q.id = ? AND h.ativo = 1', [$quartoId]);
if (!$quarto) {
    flash('erro', t('reserva.erro_quarto'));
    redirecionar(url('buscar.php'));
}
$voltarHotel = url('hotel.php', ['id' => $quarto['hotel_id'], 'checkin' => $checkin, 'checkout' => $checkout, 'hospedes' => $hospedes]);

// ---- Validações (valem para GET e POST) ---------------------------------
if ($erro = erro_datas($checkin, $checkout)) {
    flash('erro', t($erro));
    redirecionar($voltarHotel);
}
if ($qtd * $quarto['capacidade'] < $hospedes) {
    flash('erro', t('reserva.erro_capacidade', ['n' => $quarto['capacidade']]));
    redirecionar($voltarHotel);
}
if (quartos_livres($quartoId, $checkin, $checkout) < $qtd) {
    flash('erro', t('reserva.erro_indisponivel'));
    redirecionar($voltarHotel);
}

$noites = noites($checkin, $checkout);
$total  = $quarto['preco_noite'] * $noites * $qtd;   // calculado no servidor, nunca vem do navegador

// ---- Confirmação -------------------------------------------------------------
$erros = [];
if (eh_post()) {
    exigir_csrf();
    $pagamento = post('pagamento');
    if (!in_array($pagamento, ['cartao', 'pix', 'boleto'], true)) $erros['pagamento'] = t('checkout.erro_pagamento');
    if ($pagamento === 'cartao') {
        // Pagamento simulado: só confere o formato. Os dados do cartão NÃO são gravados.
        $numero = preg_replace('/\D/', '', post('cartao_numero'));
        if (strlen($numero) !== 16)                                   $erros['cartao_numero'] = t('checkout.erro_cartao');
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', post('cartao_validade'))) $erros['cartao_validade'] = t('checkout.erro_validade');
        if (!preg_match('/^\d{3,4}$/', post('cartao_cvv')))           $erros['cartao_cvv'] = t('checkout.erro_cvv');
        if (mb_strlen(post('cartao_nome')) < 3)                       $erros['cartao_nome'] = t('form.obrigatorio');
    }

    if (!$erros) {
        db()->begin_transaction();
        try {
            // trava o tipo de quarto para duas pessoas não reservarem a última unidade ao mesmo tempo
            sql('SELECT id FROM quartos WHERE id = ? FOR UPDATE', [$quartoId]);
            if (quartos_livres($quartoId, $checkin, $checkout) < $qtd) {
                throw new RuntimeException('indisponivel');
            }
            $codigo = codigo_reserva();
            sql('INSERT INTO reservas (codigo, usuario_id, quarto_id, checkin, checkout, hospedes, qtd_quartos, total, pagamento)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$codigo, $u['id'], $quartoId, $checkin, $checkout, $hospedes, $qtd, $total, $pagamento]);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollback();
            flash('erro', t('reserva.erro_indisponivel'));
            redirecionar($voltarHotel);
        }

        enviar_email($u['email'], t('email.reserva_assunto', ['codigo' => $codigo]), email_modelo(
            t('email.reserva_titulo'),
            '<p>' . e(t('email.reserva_texto', ['nome' => primeiro_nome($u['nome']), 'hotel' => $quarto['hotel_nome']])) . '</p>'
            . '<table style="font-size:14px;margin:16px 0" cellpadding="6">'
            . '<tr><td style="color:#8a7a6a">' . e(t('checkout.codigo')) . '</td><td><strong>' . $codigo . '</strong></td></tr>'
            . '<tr><td style="color:#8a7a6a">' . e(t('busca.checkin')) . '</td><td>' . data($checkin, 'longa') . '</td></tr>'
            . '<tr><td style="color:#8a7a6a">' . e(t('busca.checkout')) . '</td><td>' . data($checkout, 'longa') . '</td></tr>'
            . '<tr><td style="color:#8a7a6a">' . e(t('reserva.quarto')) . '</td><td>' . $qtd . '× ' . e($quarto['nome']) . '</td></tr>'
            . '<tr><td style="color:#8a7a6a">' . e(t('reserva.total')) . '</td><td><strong>' . dinheiro($total) . '</strong></td></tr></table>',
            t('email.reserva_botao'), url_absoluta('conta/reservas.php')
        ));

        redirecionar(url('confirmacao.php', ['codigo' => $codigo]));
    }
}

$pagamento = post('pagamento', 'cartao');
$titulo = t('checkout.titulo');
$pagina = 'checkout';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="pagina container">
    <nav class="migalhas"><a href="<?= e($voltarHotel) ?>"><?= icone('arrow-left') ?> <?= e($quarto['hotel_nome']) ?></a></nav>
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('checkout.rotulo')) ?></span>
        <h1 class="titulo"><?= t('checkout.h1') ?></h1>
    </header>

    <form method="post" class="checkout" data-validar data-pagamento="<?= e($pagamento) ?>">
        <?= campo_csrf() ?>
        <?php foreach (['quarto' => $quartoId, 'checkin' => $checkin, 'checkout' => $checkout, 'hospedes' => $hospedes, 'qtd' => $qtd] as $k => $v): ?>
            <input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>">
        <?php endforeach; ?>

        <div>
            <div class="painel-caixa">
                <h2><?= e(t('checkout.hospede')) ?></h2>
                <div class="perfil-topo" style="margin:0">
                    <span class="avatar"><?= e(iniciais($u['nome'])) ?></span>
                    <div><strong style="font-family:var(--fonte-texto);font-size:1rem;font-weight:500"><?= e($u['nome']) ?></strong><small><?= e($u['email']) ?> · CPF <?= e($u['cpf']) ?></small></div>
                </div>
            </div>

            <div class="painel-caixa">
                <h2><?= e(t('checkout.pagamento')) ?></h2>
                <div class="opcoes" data-metodos role="radiogroup" aria-label="<?= e(t('checkout.pagamento')) ?>">
                    <?php foreach (['cartao' => 'credit-card', 'pix' => 'qr-code', 'boleto' => 'barcode'] as $m => $ic): ?>
                        <label class="opcao">
                            <input type="radio" name="pagamento" value="<?= $m ?>" <?= $pagamento === $m ? 'checked' : '' ?>>
                            <span class="opcao__corpo"><?= icone($ic) ?><span><strong><?= e(t("pagamento.$m")) ?></strong><small><?= e(t("pagamento.{$m}_info")) ?></small></span></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (isset($erros['pagamento'])): ?><small class="campo__erro"><?= e($erros['pagamento']) ?></small><?php endif; ?>

                <div class="cartao-campos">
                    <?= campo('cartao_numero', t('checkout.cartao_numero'), ['erro' => $erros['cartao_numero'] ?? null, 'icone' => 'credit-card', 'attrs' => 'inputmode="numeric" autocomplete="cc-number" data-mascara="cartao" placeholder="0000 0000 0000 0000" pattern="(\d{4} ){3}\d{4}"']) ?>
                    <?= campo('cartao_nome', t('checkout.cartao_nome'), ['erro' => $erros['cartao_nome'] ?? null, 'attrs' => 'autocomplete="cc-name" minlength="3"']) ?>
                    <div class="form__linha">
                        <?= campo('cartao_validade', t('checkout.cartao_validade'), ['erro' => $erros['cartao_validade'] ?? null, 'attrs' => 'inputmode="numeric" autocomplete="cc-exp" data-mascara="validade" placeholder="MM/AA" pattern="(0[1-9]|1[0-2])/\d{2}"']) ?>
                        <?= campo('cartao_cvv', 'CVV', ['erro' => $erros['cartao_cvv'] ?? null, 'attrs' => 'inputmode="numeric" autocomplete="cc-csc" maxlength="4" pattern="\d{3,4}"']) ?>
                    </div>
                </div>
                <div class="pix-box"><?= icone('qr-code') ?><?= e(t('checkout.pix_info')) ?></div>
                <p class="resumo__nota"><?= icone('shield-check') ?> <?= e(t('checkout.simulado')) ?></p>
            </div>
        </div>

        <aside class="reserva-card">
            <div class="resumo-hotel">
                <img src="<?= e(url($quarto['capa'] ?: 'assets/img/slide_1.jpg')) ?>" alt="">
                <div><h3><?= e($quarto['hotel_nome']) ?></h3><small><?= e($quarto['cidade']) ?> - <?= e($quarto['estado']) ?></small></div>
            </div>
            <div class="resumo">
                <div><span><?= icone('calendar') ?> <?= e(t('busca.checkin')) ?></span><span><?= data($checkin, 'longa') ?></span></div>
                <div><span><?= icone('calendar') ?> <?= e(t('busca.checkout')) ?></span><span><?= data($checkout, 'longa') ?></span></div>
                <div><span><?= icone('bed-double') ?> <?= e(t('reserva.quarto')) ?></span><span><?= $qtd ?>× <?= e($quarto['nome']) ?></span></div>
                <div><span><?= icone('users') ?> <?= e(t('busca.hospedes')) ?></span><span><?= $hospedes ?></span></div>
                <div><span><?= dinheiro($quarto['preco_noite']) ?> × <?= $noites ?> <?= e(t($noites > 1 ? 'reserva.noites' : 'card.noite')) ?><?= $qtd > 1 ? " × $qtd" : '' ?></span><span><?= dinheiro($total) ?></span></div>
                <div class="resumo__total"><span><?= e(t('reserva.total')) ?></span><span><?= dinheiro($total) ?></span></div>
            </div>
            <button type="submit" class="botao botao--acento botao--bloco" style="margin-top:18px"><?= icone('lock') ?> <?= e(t('checkout.confirmar')) ?></button>
            <?php if ($quarto['politicas']): ?><p class="resumo__nota"><?= e($quarto['politicas']) ?></p><?php endif; ?>
        </aside>
    </form>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
