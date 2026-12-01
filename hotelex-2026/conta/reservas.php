<?php
require __DIR__ . '/../includes/app.php';
$u = exigir_login();

// ---- Cancelar reserva (só reservas futuras do próprio usuário) -------------
if (eh_post()) {
    exigir_csrf();
    $r = linha("SELECT r.id, r.codigo, h.nome AS hotel FROM reservas r JOIN quartos q ON q.id = r.quarto_id JOIN hoteis h ON h.id = q.hotel_id
                 WHERE r.id = ? AND r.usuario_id = ? AND r.status = 'confirmada' AND r.checkin > CURDATE()",
               [(int) post('reserva'), $u['id']]);
    if ($r) {
        sql("UPDATE reservas SET status = 'cancelada' WHERE id = ?", [$r['id']]);
        enviar_email($u['email'], t('email.cancelada_assunto', ['codigo' => $r['codigo']]), email_modelo(
            t('email.cancelada_titulo'),
            '<p>' . e(t('email.cancelada_texto', ['nome' => primeiro_nome($u['nome']), 'codigo' => $r['codigo'], 'hotel' => $r['hotel']])) . '</p>'
        ));
        flash('sucesso', t('reservas.cancelada_ok', ['codigo' => $r['codigo']]));
    } else {
        flash('erro', t('reservas.cancelar_erro'));
    }
    redirecionar(url('conta/reservas.php'));
}

$todas = linhas("SELECT r.*, q.nome AS quarto, h.id AS hotel_id, h.nome AS hotel, h.cidade, h.estado,
                        (SELECT caminho FROM fotos f WHERE f.hotel_id = h.id ORDER BY ordem, id LIMIT 1) AS capa,
                        (SELECT nota FROM avaliacoes a WHERE a.reserva_id = r.id) AS minha_nota
                   FROM reservas r JOIN quartos q ON q.id = r.quarto_id JOIN hoteis h ON h.id = q.hotel_id
                  WHERE r.usuario_id = ? ORDER BY r.checkin DESC", [$u['id']]);

$hoje = date('Y-m-d');
$grupos = ['proximas' => [], 'passadas' => [], 'canceladas' => []];
foreach ($todas as $r) {
    $grupos[$r['status'] === 'cancelada' ? 'canceladas' : ($r['checkout'] > $hoje ? 'proximas' : 'passadas')][] = $r;
}
$grupos['proximas'] = array_reverse($grupos['proximas']); // a mais próxima primeiro

$titulo = t('conta.reservas');
$pagina = 'conta';
$abaAtual = 'reservas';
require __DIR__ . '/../includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('nav.minha_conta')) ?></span>
        <h1 class="titulo"><?= t('reservas.h1') ?></h1>
    </header>
    <?php require __DIR__ . '/../includes/abas-conta.php'; ?>

    <?php if (!$todas): ?>
        <div class="vazio">
            <?= icone('calendar') ?>
            <h2 class="subtitulo"><?= e(t('reservas.vazio_titulo')) ?></h2>
            <p><?= e(t('reservas.vazio_texto')) ?></p>
            <a href="<?= url('buscar.php') ?>" class="botao botao--escuro"><?= e(t('reservas.explorar')) ?></a>
        </div>
    <?php endif; ?>

    <?php foreach ($grupos as $grupo => $lista): if (!$lista) continue; ?>
        <h2 class="titulo-grupo"><?= e(t("reservas.$grupo")) ?> <span class="contador"><?= count($lista) ?></span></h2>
        <div class="lista-reservas">
            <?php foreach ($lista as $r): $n = noites($r['checkin'], $r['checkout']); ?>
                <article class="reserva-item <?= $grupo === 'canceladas' ? 'cancelada' : '' ?>">
                    <a href="<?= url('hotel.php', ['id' => $r['hotel_id']]) ?>"><img src="<?= e(url($r['capa'] ?: 'assets/img/slide_1.jpg')) ?>" alt=""></a>
                    <div>
                        <span class="selo <?= $grupo === 'proximas' ? 'selo--verde' : ($grupo === 'canceladas' ? 'selo--vermelho' : 'selo--neutro') ?>"><?= e(t("reservas.status_$grupo")) ?> · <?= e($r['codigo']) ?></span>
                        <h3 style="margin-top:10px"><a href="<?= url('hotel.php', ['id' => $r['hotel_id']]) ?>"><?= e($r['hotel']) ?></a></h3>
                        <div class="reserva-item__meta">
                            <span><?= icone('map-pin') ?> <?= e($r['cidade']) ?> - <?= e($r['estado']) ?></span>
                            <span><?= icone('calendar') ?> <?= data($r['checkin']) ?> → <?= data($r['checkout']) ?> · <?= $n ?> <?= e(t($n > 1 ? 'reserva.noites' : 'card.noite')) ?></span>
                            <span><?= icone('bed-double') ?> <?= (int) $r['qtd_quartos'] ?>× <?= e($r['quarto']) ?></span>
                            <span><?= icone('users') ?> <?= (int) $r['hospedes'] ?></span>
                        </div>
                    </div>
                    <div class="reserva-item__acoes">
                        <strong><?= dinheiro($r['total']) ?></strong>
                        <?php if ($grupo === 'proximas' && $r['checkin'] > $hoje): ?>
                            <form method="post" data-confirmar="<?= e(t('reservas.cancelar_pergunta')) ?>" data-confirmar-texto="<?= e(t('reservas.cancelar_texto', ['hotel' => $r['hotel']])) ?>" data-confirmar-sim="<?= e(t('reservas.cancelar')) ?>">
                                <?= campo_csrf() ?>
                                <input type="hidden" name="reserva" value="<?= $r['id'] ?>">
                                <button type="submit" class="botao botao--perigo botao--p"><?= icone('calendar-x') ?> <?= e(t('reservas.cancelar')) ?></button>
                            </form>
                        <?php elseif ($grupo === 'passadas' && !$r['minha_nota']): ?>
                            <a href="<?= url('hotel.php', ['id' => $r['hotel_id']]) ?>#avaliacoes" class="botao botao--escuro botao--p"><?= icone('star') ?> <?= e(t('reservas.avaliar')) ?></a>
                        <?php elseif ($r['minha_nota']): ?>
                            <?= estrelas($r['minha_nota']) ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>
