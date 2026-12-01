<?php
require __DIR__ . '/includes/app.php';
$u = exigir_login();

$r = linha('SELECT r.*, q.nome AS quarto, h.id AS hotel_id, h.nome AS hotel, h.cidade, h.estado, h.endereco,
                   (SELECT caminho FROM fotos f WHERE f.hotel_id = h.id ORDER BY ordem, id LIMIT 1) AS capa
              FROM reservas r JOIN quartos q ON q.id = r.quarto_id JOIN hoteis h ON h.id = q.hotel_id
             WHERE r.codigo = ? AND r.usuario_id = ?', [get('codigo'), $u['id']]);
if (!$r) redirecionar(url('conta/reservas.php'));

$titulo = t('confirmacao.titulo');
$pagina = 'confirmacao';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="pagina container">
    <div class="sucesso">
        <span class="sucesso__icone"><?= icone('check') ?></span>
        <span class="rotulo"><?= e(t('confirmacao.rotulo')) ?></span>
        <h1 class="titulo"><?= t('confirmacao.h1', ['nome' => e(primeiro_nome($u['nome']))]) ?></h1>
        <p class="texto-2"><?= e(t('confirmacao.texto', ['email' => $u['email']])) ?></p>

        <div class="ticket">
            <div class="ticket__principal">
                <img src="<?= e(url($r['capa'] ?: 'assets/img/slide_1.jpg')) ?>" alt="">
                <div>
                    <h2 class="subtitulo" style="margin:0"><?= e($r['hotel']) ?></h2>
                    <small class="texto-2"><?= icone('map-pin') ?> <?= e($r['endereco']) ?>, <?= e($r['cidade']) ?> - <?= e($r['estado']) ?></small>
                </div>
                <div class="ticket__dados">
                    <div><small><?= e(t('busca.checkin')) ?></small><strong><?= data($r['checkin'], 'longa') ?></strong></div>
                    <div><small><?= e(t('busca.checkout')) ?></small><strong><?= data($r['checkout'], 'longa') ?></strong></div>
                    <div><small><?= e(t('reserva.quarto')) ?></small><strong><?= (int) $r['qtd_quartos'] ?>× <?= e($r['quarto']) ?></strong></div>
                    <div><small><?= e(t('busca.hospedes')) ?></small><strong><?= (int) $r['hospedes'] ?></strong></div>
                    <div><small><?= e(t('checkout.pagamento')) ?></small><strong><?= e(t('pagamento.' . $r['pagamento'])) ?></strong></div>
                    <div><small><?= e(t('reserva.total')) ?></small><strong><?= dinheiro($r['total']) ?></strong></div>
                </div>
            </div>
            <div class="ticket__lateral">
                <div><small><?= e(t('checkout.codigo')) ?></small><span class="ticket__codigo"><?= e($r['codigo']) ?></span></div>
                <span class="barras" aria-hidden="true"></span>
            </div>
        </div>

        <div class="form__acoes" style="justify-content:center;margin-top:36px">
            <a href="<?= url('conta/reservas.php') ?>" class="botao botao--escuro"><?= e(t('conta.reservas')) ?></a>
            <a href="<?= url('hotel.php', ['id' => $r['hotel_id']]) ?>" class="botao botao--contorno"><?= e(t('confirmacao.ver_hotel')) ?></a>
            <?php if (MODO_DEMO): ?><a href="<?= url('caixa-de-saida.php') ?>" class="botao botao--contorno"><?= icone('inbox') ?> <?= e(t('demo.caixa')) ?></a><?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
