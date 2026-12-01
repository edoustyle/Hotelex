<?php
require __DIR__ . '/includes/app.php';

$id = (int) get('id');
$hotel = linha('SELECT h.*, n.nota_media, n.total_avaliacoes,
                       EXISTS(SELECT 1 FROM favoritos f WHERE f.hotel_id = h.id AND f.usuario_id = ?) AS favorito
                  FROM hoteis h JOIN hoteis_notas n ON n.hotel_id = h.id
                 WHERE h.id = ? AND h.ativo = 1', [(int) ($_SESSION['uid'] ?? 0), $id]);
if (!$hotel) {
    http_response_code(404);
    flash('erro', t('hotel.nao_encontrado'));
    redirecionar(url('buscar.php'));
}

$fotos       = linhas('SELECT caminho FROM fotos WHERE hotel_id = ? ORDER BY ordem, id', [$id]);
$comodidades = linhas('SELECT c.chave, c.icone, c.tipo FROM comodidades c JOIN hotel_comodidades hc ON hc.comodidade_id = c.id WHERE hc.hotel_id = ? ORDER BY c.tipo, c.id', [$id]);
$quartos     = linhas('SELECT * FROM quartos WHERE hotel_id = ? ORDER BY preco_noite', [$id]);
$avaliacoes  = linhas('SELECT a.nota, a.comentario, a.criado_em, u.nome FROM avaliacoes a JOIN usuarios u ON u.id = a.usuario_id
                        WHERE a.hotel_id = ? ORDER BY a.criado_em DESC', [$id]);

// Datas vindas da busca (opcionais)
$checkin  = get('checkin');
$checkout = get('checkout');
$hospedes = max(1, min(12, (int) get('hospedes', '2')));
$temDatas = $checkin !== '' && $checkout !== '' && !erro_datas($checkin, $checkout);

// Quartos livres no período escolhido
foreach ($quartos as &$q) {
    $q['livres'] = $temDatas ? quartos_livres((int) $q['id'], $checkin, $checkout) : null;
}
unset($q);
$quartoInicial = $quartos[0]['id'] ?? 0;
foreach ($quartos as $q) {
    if ($q['capacidade'] >= $hospedes && ($q['livres'] ?? 1) > 0) { $quartoInicial = $q['id']; break; }
}

// O usuário logado pode avaliar? (estadia já terminada e ainda sem avaliação)
$u = usuario();
$paraAvaliar = $u ? linha("SELECT r.id FROM reservas r JOIN quartos q ON q.id = r.quarto_id
                            LEFT JOIN avaliacoes a ON a.reserva_id = r.id
                           WHERE r.usuario_id = ? AND q.hotel_id = ? AND r.status = 'confirmada'
                             AND r.checkout <= CURDATE() AND a.id IS NULL LIMIT 1", [$u['id'], $id]) : null;

$dadosQuartos = [];
foreach ($quartos as $q) {
    $dadosQuartos[$q['id']] = ['preco' => (float) $q['preco_noite'], 'capacidade' => (int) $q['capacidade']];
}

$titulo = $hotel['nome'];
$pagina = 'hotel';
require __DIR__ . '/includes/cabecalho.php';
?>
<article class="pagina container">
    <nav class="migalhas" aria-label="<?= e(t('a11y.migalhas')) ?>">
        <a href="<?= url() ?>"><?= e(t('nav.inicio')) ?></a> / <a href="<?= url('buscar.php', ['estado' => $hotel['estado']]) ?>"><?= e($hotel['estado']) ?></a> / <span><?= e($hotel['nome']) ?></span>
    </nav>

    <header class="hotel__cabeca">
        <div>
            <h1 class="titulo"><?= e($hotel['nome']) ?></h1>
            <div class="hotel__meta">
                <span><?= icone('map-pin') ?> <?= e($hotel['endereco']) ?>, <?= e($hotel['cidade']) ?> - <?= e($hotel['estado']) ?></span>
                <?php if ($hotel['total_avaliacoes'] > 0): ?>
                    <a href="#avaliacoes"><span><?= icone('star', 'cheia') ?> <strong><?= numero($hotel['nota_media']) ?></strong> · <?= e(t('hotel.n_avaliacoes', ['n' => $hotel['total_avaliacoes']])) ?></span></a>
                <?php else: ?>
                    <span class="selo"><?= e(t('hotel.novo')) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?= botao_favorito($id, (bool) $hotel['favorito']) ?>
    </header>

    <div class="galeria galeria--<?= min(count($fotos), 5) ?>" data-galeria>
        <?php foreach (array_slice($fotos, 0, 5) as $i => $f): ?>
            <button type="button" data-foto="<?= e(url($f['caminho'])) ?>" aria-label="<?= e(t('hotel.ver_foto', ['n' => $i + 1])) ?>">
                <img src="<?= e(url($f['caminho'])) ?>" alt="" <?= $i ? 'loading="lazy"' : '' ?>>
                <?php if ($i === 0 && count($fotos) > 1): ?><span class="selo selo--vidro galeria__mais"><?= icone('image') ?> <?= count($fotos) ?></span><?php endif; ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="hotel__grade">
        <div>
            <section class="hotel__secao">
                <span class="rotulo"><?= e(t('hotel.sobre')) ?></span>
                <p><?= nl2br(e(traduzido($hotel, 'descricao'))) ?></p>
                <div class="hotel__info">
                    <span><?= icone('clock') ?> <?= e(t('hotel.checkin_as', ['h' => substr($hotel['checkin_hora'], 0, 5)])) ?></span>
                    <span><?= icone('door-open') ?> <?= e(t('hotel.checkout_ate', ['h' => substr($hotel['checkout_hora'], 0, 5)])) ?></span>
                    <span><?= icone('phone') ?> <?= e($hotel['telefone']) ?></span>
                </div>
            </section>

            <section class="hotel__secao">
                <h2 class="subtitulo"><?= e(t('hotel.comodidades')) ?></h2>
                <?= lista_comodidades($comodidades) ?>
            </section>

            <section class="hotel__secao" id="quartos">
                <h2 class="subtitulo"><?= e(t('hotel.quartos')) ?></h2>
                <div class="quartos">
                    <?php foreach ($quartos as $q): ?>
                        <div class="quarto">
                            <div>
                                <h3><?= e($q['nome']) ?></h3>
                                <div class="quarto__detalhes">
                                    <span><?= icone('bed-double') ?> <?= e($q['camas']) ?></span>
                                    <span><?= icone('users') ?> <?= e(t('hotel.ate_hospedes', ['n' => $q['capacidade']])) ?></span>
                                </div>
                            </div>
                            <div class="quarto__preco">
                                <strong><?= dinheiro($q['preco_noite']) ?></strong>
                                <small>/ <?= e(t('card.noite')) ?></small><br>
                                <button type="button" class="botao botao--contorno botao--p" data-escolher-quarto="<?= $q['id'] ?>" <?= $q['livres'] === 0 ? 'disabled' : '' ?>><?= e(t('hotel.escolher')) ?></button>
                            </div>
                            <?php if ($q['livres'] !== null): ?>
                                <span class="quarto__livres selo <?= $q['livres'] ? ($q['livres'] <= 2 ? 'selo--vermelho' : 'selo--verde') : 'selo--neutro' ?>">
                                    <?= e($q['livres'] ? t($q['livres'] <= 2 ? 'hotel.ultimos' : 'hotel.livres', ['n' => $q['livres']]) : t('hotel.esgotado')) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php if ($hotel['politicas']): ?>
                <section class="hotel__secao">
                    <h2 class="subtitulo"><?= e(t('hotel.politicas')) ?></h2>
                    <p><?= nl2br(e($hotel['politicas'])) ?></p>
                </section>
            <?php endif; ?>

            <section class="hotel__secao" id="avaliacoes">
                <h2 class="subtitulo"><?= e(t('hotel.avaliacoes')) ?></h2>
                <?php if ($avaliacoes): ?>
                    <div class="nota-resumo">
                        <span class="nota-resumo__numero"><?= numero($hotel['nota_media']) ?></span>
                        <div><?= estrelas($hotel['nota_media']) ?><p><?= e(t('hotel.n_avaliacoes', ['n' => $hotel['total_avaliacoes']])) ?></p></div>
                    </div>
                <?php endif; ?>

                <?php if ($paraAvaliar): ?>
                    <form action="<?= url('avaliar.php') ?>" method="post" class="painel-caixa form" style="margin-bottom:24px">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="reserva" value="<?= $paraAvaliar['id'] ?>">
                        <h3 class="subtitulo" style="margin:0"><?= e(t('avaliar.titulo')) ?></h3>
                        <fieldset style="border:0">
                            <legend class="rotulo-campo"><?= e(t('avaliar.nota')) ?></legend>
                            <div class="seletor-nota">
                                <?php for ($n = 5; $n >= 1; $n--): ?>
                                    <input type="radio" name="nota" id="nota-<?= $n ?>" value="<?= $n ?>" required>
                                    <label for="nota-<?= $n ?>" title="<?= $n ?>"><?= icone('star') ?><span class="so-leitor"><?= $n ?></span></label>
                                <?php endfor; ?>
                            </div>
                        </fieldset>
                        <?= campo('comentario', t('avaliar.comentario'), ['tipo' => 'textarea', 'attrs' => 'maxlength="1000" placeholder="' . e(t('avaliar.placeholder')) . '"']) ?>
                        <div><button type="submit" class="botao botao--escuro"><?= e(t('avaliar.enviar')) ?></button></div>
                    </form>
                <?php endif; ?>

                <?php if (!$avaliacoes): ?>
                    <p class="texto-2"><?= e(t('hotel.sem_avaliacoes')) ?></p>
                <?php else: ?>
                    <div class="avaliacoes">
                        <?php foreach ($avaliacoes as $a): ?>
                            <article class="avaliacao">
                                <header>
                                    <span class="avatar avatar--p"><?= e(iniciais($a['nome'])) ?></span>
                                    <div><strong><?= e($a['nome']) ?></strong><small><?= data($a['criado_em'], 'longa') ?></small></div>
                                </header>
                                <?= estrelas($a['nota']) ?>
                                <?php if ($a['comentario']): ?><p><?= nl2br(e($a['comentario'])) ?></p><?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside>
            <form action="<?= url('reservar.php') ?>" method="get" class="reserva-card" data-reserva data-quartos='<?= e(json_encode($dadosQuartos)) ?>'>
                <input type="hidden" name="hotel" value="<?= $id ?>">
                <div class="reserva-card__preco">
                    <strong><?= dinheiro($quartos[0]['preco_noite'] ?? 0) ?></strong><span>/ <?= e(t('card.noite')) ?> · <?= e(t('card.a_partir')) ?></span>
                </div>
                <div class="form">
                    <div class="datas">
                        <div class="campo"><label for="r-in"><?= e(t('busca.checkin')) ?></label><input id="r-in" type="date" name="checkin" value="<?= e($temDatas ? $checkin : '') ?>" min="<?= date('Y-m-d') ?>" required data-checkin></div>
                        <div class="campo"><label for="r-out"><?= e(t('busca.checkout')) ?></label><input id="r-out" type="date" name="checkout" value="<?= e($temDatas ? $checkout : '') ?>" required data-checkout></div>
                    </div>
                    <div class="campo">
                        <label for="r-quarto"><?= e(t('reserva.quarto')) ?></label>
                        <select id="r-quarto" name="quarto" required>
                            <?php foreach ($quartos as $q): ?>
                                <option value="<?= $q['id'] ?>" <?= $q['id'] == $quartoInicial ? 'selected' : '' ?> <?= $q['livres'] === 0 ? 'disabled' : '' ?>><?= e($q['nome']) ?> · <?= dinheiro($q['preco_noite']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form__linha">
                        <div class="campo">
                            <label for="r-hosp"><?= e(t('busca.hospedes')) ?></label>
                            <input id="r-hosp" type="number" name="hospedes" value="<?= $hospedes ?>" min="1" max="12" required>
                        </div>
                        <div class="campo">
                            <label for="r-qtd"><?= e(t('reserva.qtd_quartos')) ?></label>
                            <input id="r-qtd" type="number" name="qtd" value="1" min="1" max="5" required>
                        </div>
                    </div>
                    <div class="resumo" data-resumo aria-live="polite"></div>
                    <button type="submit" class="botao botao--acento botao--bloco"><?= e(t('reserva.reservar')) ?></button>
                    <p class="resumo__nota"><?= e(t('reserva.sem_cobranca')) ?></p>
                </div>
            </form>
        </aside>
    </div>
</article>
<?php require __DIR__ . '/includes/rodape.php'; ?>
