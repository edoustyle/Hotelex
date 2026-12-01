<?php
require __DIR__ . '/includes/app.php';

// ---- Parâmetros da busca --------------------------------------------------
$destino  = get('destino');
$estado   = strtoupper(get('estado'));
$checkin  = get('checkin');
$checkout = get('checkout');
$hospedes = max(1, min(12, (int) get('hospedes', '2')));
$precoMax = (int) get('preco_max');
$notaMin  = (int) get('nota_min');
$comSel   = array_map('intval', (array) ($_GET['comodidades'] ?? []));
$ordem    = in_array(get('ordem'), ['preco', 'preco_desc', 'nota'], true) ? get('ordem') : 'relevancia';

$temDatas = $checkin !== '' && $checkout !== '';
$erroData = $temDatas ? erro_datas($checkin, $checkout) : null;
if ($erroData) {
    flash('erro', t($erroData));
    $temDatas = false;
}
$noites = $temDatas ? noites($checkin, $checkout) : 0;

// ---- Consulta ---------------------------------------------------------------
$sql = sql_cards();
$params = [];
if ($destino !== '') {
    $sql .= ' AND (h.cidade LIKE ? OR h.nome LIKE ? OR h.estado = ?)';
    array_push($params, "%$destino%", "%$destino%", strtoupper($destino));
}
if (preg_match('/^[A-Z]{2}$/', $estado)) {
    $sql .= ' AND h.estado = ?';
    $params[] = $estado;
}
if ($notaMin > 0) {
    $sql .= ' AND n.nota_media >= ?';
    $params[] = $notaMin;
}
if ($precoMax > 0) {
    $sql .= ' AND (SELECT MIN(q.preco_noite) FROM quartos q WHERE q.hotel_id = h.id) <= ?';
    $params[] = $precoMax;
}
if ($comSel) {
    // o hotel precisa ter TODAS as comodidades marcadas
    $sql .= ' AND (SELECT COUNT(*) FROM hotel_comodidades hc WHERE hc.hotel_id = h.id AND hc.comodidade_id IN ('
          . implode(',', array_fill(0, count($comSel), '?')) . ')) = ?';
    array_push($params, ...$comSel);
    $params[] = count($comSel);
}
$sql .= match ($ordem) {
    'preco'      => ' ORDER BY preco_min ASC',
    'preco_desc' => ' ORDER BY preco_min DESC',
    'nota'       => ' ORDER BY n.nota_media DESC, n.total_avaliacoes DESC',
    default      => ' ORDER BY n.total_avaliacoes DESC, n.nota_media DESC',
};
$hoteis = linhas($sql, $params);

// Com datas: mantém só hotéis com quartos livres para todos os hóspedes e calcula o total da estadia
if ($temDatas) {
    $hoteis = array_values(array_filter(array_map(function ($h) use ($checkin, $checkout, $hospedes, $noites) {
        $melhor = null;
        foreach (linhas('SELECT id, capacidade, preco_noite FROM quartos WHERE hotel_id = ?', [$h['id']]) as $q) {
            $precisa = (int) ceil($hospedes / $q['capacidade']);
            if (quartos_livres((int) $q['id'], $checkin, $checkout) >= $precisa) {
                $total = $q['preco_noite'] * $noites * $precisa;
                $melhor = $melhor === null ? $total : min($melhor, $total);
            }
        }
        if ($melhor === null) return null;
        return $h + ['total_estadia' => $melhor, 'noites' => $noites];
    }, $hoteis)));
    if ($ordem === 'preco')      usort($hoteis, fn($a, $b) => $a['total_estadia'] <=> $b['total_estadia']);
    if ($ordem === 'preco_desc') usort($hoteis, fn($a, $b) => $b['total_estadia'] <=> $a['total_estadia']);
}

$comodidades = linhas("SELECT id, chave, icone FROM comodidades ORDER BY tipo, id");
$tetoPreco   = (int) ceil(((float) valor('SELECT MAX(preco_noite) FROM quartos')) / 100) * 100;
$paramsCard  = $temDatas ? ['checkin' => $checkin, 'checkout' => $checkout, 'hospedes' => $hospedes] : ['hospedes' => $hospedes];

// Link para remover um filtro específico
$semFiltro = function (string ...$chaves): string {
    $q = $_GET;
    foreach ($chaves as $c) unset($q[$c]);
    return url('buscar.php', $q);
};

$titulo = t('busca.titulo');
$pagina = 'buscar';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('busca.rotulo')) ?></span>
        <h1 class="titulo"><?= $destino !== '' ? t('busca.h1_destino', ['destino' => e($destino)]) : t('busca.h1') ?></h1>
    </header>

    <form action="<?= url('buscar.php') ?>" method="get" class="busca busca--compacta" role="search">
        <label class="busca__campo busca__campo--destino">
            <span><?= e(t('busca.destino')) ?></span>
            <span class="busca__controle"><?= icone('map-pin') ?><input type="search" name="destino" value="<?= e($destino) ?>" placeholder="<?= e(t('busca.destino_ph')) ?>"></span>
        </label>
        <label class="busca__campo">
            <span><?= e(t('busca.checkin')) ?></span>
            <span class="busca__controle"><?= icone('calendar') ?><input type="date" name="checkin" value="<?= e($temDatas ? $checkin : '') ?>" min="<?= date('Y-m-d') ?>" data-checkin></span>
        </label>
        <label class="busca__campo">
            <span><?= e(t('busca.checkout')) ?></span>
            <span class="busca__controle"><?= icone('calendar') ?><input type="date" name="checkout" value="<?= e($temDatas ? $checkout : '') ?>" data-checkout></span>
        </label>
        <label class="busca__campo busca__campo--hospedes">
            <span><?= e(t('busca.hospedes')) ?></span>
            <span class="busca__controle"><?= icone('users') ?><input type="number" name="hospedes" value="<?= $hospedes ?>" min="1" max="12"></span>
        </label>
        <?php if ($estado): ?><input type="hidden" name="estado" value="<?= e($estado) ?>"><?php endif; ?>
        <button type="submit" class="botao botao--acento busca__botao"><?= icone('search') ?><span><?= e(t('busca.buscar')) ?></span></button>
    </form>

    <div class="resultados">
        <details class="filtros" open data-filtros>
            <summary><?= icone('sliders-horizontal') ?> <?= e(t('filtro.titulo')) ?></summary>
            <form action="<?= url('buscar.php') ?>" method="get" class="filtros__conteudo">
                <?php foreach (['destino' => $destino, 'estado' => $estado, 'checkin' => $temDatas ? $checkin : '', 'checkout' => $temDatas ? $checkout : '', 'hospedes' => $hospedes, 'ordem' => $ordem] as $k => $v): ?>
                    <?php if ($v !== '' && $v !== 'relevancia'): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endif; ?>
                <?php endforeach; ?>

                <fieldset>
                    <legend><?= e(t('filtro.preco')) ?></legend>
                    <div class="faixa-preco">
                        <input type="range" name="preco_max" min="300" max="<?= $tetoPreco ?>" step="50" value="<?= $precoMax ?: $tetoPreco ?>" data-faixa aria-label="<?= e(t('filtro.preco')) ?>">
                        <output></output>
                    </div>
                </fieldset>
                <fieldset>
                    <legend><?= e(t('filtro.nota')) ?></legend>
                    <?php foreach ([0 => t('filtro.qualquer'), 4 => '4+', 5 => '5'] as $v => $r): ?>
                        <label class="check"><input type="radio" name="nota_min" value="<?= $v ?>" <?= $notaMin === $v ? 'checked' : '' ?>> <?= $v ? icone('star', 'cheia') : '' ?> <?= e($r) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <fieldset>
                    <legend><?= e(t('filtro.comodidades')) ?></legend>
                    <?php foreach ($comodidades as $c): ?>
                        <label class="check"><input type="checkbox" name="comodidades[]" value="<?= $c['id'] ?>" <?= in_array((int) $c['id'], $comSel, true) ? 'checked' : '' ?>> <?= icone($c['icone']) ?> <?= e(t('comodidade.' . $c['chave'])) ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <button type="submit" class="botao botao--escuro botao--bloco"><?= e(t('filtro.aplicar')) ?></button>
            </form>
        </details>

        <div>
            <div class="resultados__barra">
                <p>
                    <?= e(t(count($hoteis) === 1 ? 'busca.resultado_1' : 'busca.resultados', ['n' => count($hoteis)])) ?>
                    <?php if ($temDatas): ?> · <?= data($checkin) ?> – <?= data($checkout) ?> · <?= e(t('busca.n_hospedes', ['n' => $hospedes])) ?><?php endif; ?>
                </p>
                <form action="<?= url('buscar.php') ?>" method="get">
                    <?php foreach ($_GET as $k => $v): if ($k === 'ordem') continue; ?>
                        <?php foreach ((array) $v as $vv): ?><input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e($vv) ?>"><?php endforeach; ?>
                    <?php endforeach; ?>
                    <label class="so-leitor" for="ordem"><?= e(t('busca.ordenar')) ?></label>
                    <select id="ordem" name="ordem" class="controle" data-enviar-ao-mudar>
                        <?php foreach (['relevancia', 'preco', 'preco_desc', 'nota'] as $o): ?>
                            <option value="<?= $o ?>" <?= $ordem === $o ? 'selected' : '' ?>><?= e(t("ordem.$o")) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="botao botao--p botao--contorno"><?= e(t('filtro.aplicar')) ?></button></noscript>
                </form>
            </div>

            <?php if ($estado || $destino || $precoMax || $notaMin || $comSel): ?>
                <div class="filtros-ativos">
                    <?php if ($destino): ?><a href="<?= e($semFiltro('destino')) ?>"><?= e($destino) ?> <?= icone('x') ?></a><?php endif; ?>
                    <?php if ($estado): ?><a href="<?= e($semFiltro('estado')) ?>"><?= e($estado) ?> <?= icone('x') ?></a><?php endif; ?>
                    <?php if ($precoMax): ?><a href="<?= e($semFiltro('preco_max')) ?>"><?= e(t('busca.ate', ['valor' => dinheiro($precoMax)])) ?> <?= icone('x') ?></a><?php endif; ?>
                    <?php if ($notaMin): ?><a href="<?= e($semFiltro('nota_min')) ?>"><?= $notaMin ?>+ <?= icone('star') ?> <?= icone('x') ?></a><?php endif; ?>
                    <?php if ($comSel): ?><a href="<?= e($semFiltro('comodidades')) ?>"><?= e(t('filtro.comodidades')) ?> (<?= count($comSel) ?>) <?= icone('x') ?></a><?php endif; ?>
                    <a href="<?= url('buscar.php') ?>"><?= e(t('filtro.limpar')) ?></a>
                </div>
            <?php endif; ?>

            <?php if (!$hoteis): ?>
                <div class="vazio">
                    <?= icone('search') ?>
                    <h2 class="subtitulo"><?= e(t('busca.vazio_titulo')) ?></h2>
                    <p><?= e(t('busca.vazio_texto')) ?></p>
                    <a href="<?= url('buscar.php') ?>" class="botao botao--contorno"><?= e(t('filtro.limpar')) ?></a>
                </div>
            <?php else: ?>
                <div class="grade-cards grade-cards--2 revelar-grupo">
                    <?php foreach ($hoteis as $h) echo card_hotel($h, $paramsCard); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
