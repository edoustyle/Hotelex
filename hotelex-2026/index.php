<?php
require __DIR__ . '/includes/app.php';

// Destinos: cada estado com a quantidade de hotéis
$destinos = [
    ['SP', 'São Paulo',      'assets/img/destino_sao_paulo.jpg'],
    ['RJ', 'Rio de Janeiro', 'assets/img/destino_rio.jpg'],
    ['CE', 'Ceará',          'assets/img/destino_ceara.jpg'],
    ['PA', 'Pará',           'assets/img/destino_belem.jpg'],
];
$porEstado = array_column(linhas('SELECT estado, COUNT(*) AS n FROM hoteis WHERE ativo = 1 GROUP BY estado'), 'n', 'estado');

$destaques = linhas(sql_cards() . ' ORDER BY n.nota_media DESC, n.total_avaliacoes DESC LIMIT 6');

$numeros = linha("SELECT
    (SELECT COUNT(*) FROM hoteis WHERE ativo = 1)                AS hoteis,
    (SELECT COUNT(DISTINCT cidade) FROM hoteis WHERE ativo = 1)  AS cidades,
    (SELECT COUNT(*) FROM avaliacoes)                            AS avaliacoes,
    (SELECT ROUND(AVG(nota), 1) FROM avaliacoes)                 AS media");

$depoimentos = linhas('SELECT a.nota, a.comentario, u.nome, h.nome AS hotel, h.cidade
                         FROM avaliacoes a JOIN usuarios u ON u.id = a.usuario_id JOIN hoteis h ON h.id = a.hotel_id
                        WHERE a.comentario <> \'\' ORDER BY a.nota DESC, a.criado_em DESC LIMIT 3');

$amanha  = date('Y-m-d', strtotime('+1 day'));
$pagina  = 'home';
require __DIR__ . '/includes/cabecalho.php';
?>

<!-- ============================== HERO ============================== -->
<section class="hero">
    <img src="<?= url('assets/img/hero.jpg') ?>" alt="" class="hero__fundo" data-parallax fetchpriority="high">
    <div class="hero__veu"></div>

    <div class="hero__conteudo container">
        <p class="rotulo rotulo--claro"><?= icone('map-pin') ?> <?= e(t('home.hero_local', ['n' => $numeros['cidades']])) ?></p>
        <h1 class="hero__titulo">Hotelex</h1>
        <p class="hero__subtitulo"><?= e(t('marca.slogan')) ?></p>
        <span class="linha-ouro"></span>

        <form action="<?= url('buscar.php') ?>" method="get" class="busca" role="search" data-busca>
            <label class="busca__campo busca__campo--destino">
                <span><?= e(t('busca.destino')) ?></span>
                <span class="busca__controle"><?= icone('map-pin') ?><input type="search" name="destino" placeholder="<?= e(t('busca.destino_ph')) ?>" list="cidades"></span>
            </label>
            <label class="busca__campo">
                <span><?= e(t('busca.checkin')) ?></span>
                <span class="busca__controle"><?= icone('calendar') ?><input type="date" name="checkin" min="<?= date('Y-m-d') ?>" data-checkin></span>
            </label>
            <label class="busca__campo">
                <span><?= e(t('busca.checkout')) ?></span>
                <span class="busca__controle"><?= icone('calendar') ?><input type="date" name="checkout" min="<?= $amanha ?>" data-checkout></span>
            </label>
            <label class="busca__campo busca__campo--hospedes">
                <span><?= e(t('busca.hospedes')) ?></span>
                <span class="busca__controle"><?= icone('users') ?><input type="number" name="hospedes" value="2" min="1" max="12"></span>
            </label>
            <button type="submit" class="botao botao--acento busca__botao"><?= icone('search') ?><span><?= e(t('busca.buscar')) ?></span></button>
            <datalist id="cidades">
                <?php foreach (linhas('SELECT DISTINCT cidade FROM hoteis WHERE ativo = 1 ORDER BY cidade') as $c): ?>
                    <option value="<?= e($c['cidade']) ?>">
                <?php endforeach; ?>
            </datalist>
        </form>
    </div>

    <a href="#destinos" class="rolar" aria-label="<?= e(t('home.rolar')) ?>"><span><?= e(t('home.rolar')) ?></span><i></i></a>
</section>

<!-- ============================== FAIXA ============================== -->
<div class="faixa" aria-hidden="true">
    <div class="faixa__trilho">
        <?php for ($i = 0; $i < 2; $i++): foreach (['faixa.1', 'faixa.2', 'faixa.3', 'faixa.4', 'faixa.5'] as $k): ?>
            <span><?= e(t($k)) ?></span><?= icone('sparkles') ?>
        <?php endforeach; endfor; ?>
    </div>
</div>

<!-- ============================== DESTINOS ============================== -->
<section class="secao" id="destinos">
    <div class="container">
        <div class="secao__cabeca revelar">
            <div>
                <span class="rotulo"><?= e(t('home.destinos_rotulo')) ?></span>
                <h2 class="titulo"><?= t('home.destinos_titulo') ?></h2>
            </div>
            <a href="<?= url('buscar.php') ?>" class="link-seta"><?= e(t('home.ver_todos')) ?> <?= icone('arrow-right') ?></a>
        </div>

        <div class="bento revelar-grupo">
            <?php foreach ($destinos as $i => [$uf, $nome, $foto]): $n = (int) ($porEstado[$uf] ?? 0); ?>
                <a href="<?= url('buscar.php', ['estado' => $uf]) ?>" class="bento__item <?= $i === 0 ? 'bento__item--grande' : '' ?> revelar-filho">
                    <img src="<?= url($foto) ?>" alt="" loading="lazy">
                    <span class="bento__info">
                        <span class="selo selo--vidro"><?= e(t($n === 1 ? 'home.n_hoteis_1' : 'home.n_hoteis', ['n' => $n])) ?></span>
                        <strong><?= e($nome) ?></strong>
                    </span>
                    <span class="bento__seta"><?= icone('arrow-up-right') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================== DESTAQUES ============================== -->
<section class="secao secao--sem-topo">
    <div class="container">
        <div class="secao__cabeca revelar">
            <div>
                <span class="rotulo"><?= e(t('home.destaques_rotulo')) ?></span>
                <h2 class="titulo"><?= t('home.destaques_titulo') ?></h2>
            </div>
            <a href="<?= url('buscar.php', ['ordem' => 'nota']) ?>" class="link-seta"><?= e(t('home.ver_todos')) ?> <?= icone('arrow-right') ?></a>
        </div>
        <div class="grade-cards revelar-grupo">
            <?php foreach ($destaques as $h) echo card_hotel($h); ?>
        </div>

        <div class="numeros revelar-grupo">
            <div class="revelar-filho"><strong data-contar="<?= (int) $numeros['hoteis'] ?>"><?= (int) $numeros['hoteis'] ?></strong><span><?= e(t('home.num_hoteis')) ?></span></div>
            <div class="revelar-filho"><strong data-contar="<?= (int) $numeros['cidades'] ?>"><?= (int) $numeros['cidades'] ?></strong><span><?= e(t('home.num_cidades')) ?></span></div>
            <div class="revelar-filho"><strong data-contar="<?= (int) $numeros['avaliacoes'] ?>"><?= (int) $numeros['avaliacoes'] ?></strong><span><?= e(t('home.num_avaliacoes')) ?></span></div>
            <div class="revelar-filho"><strong><?= numero($numeros['media'] ?? 0) ?></strong><span><?= e(t('home.num_media')) ?></span></div>
        </div>
    </div>
</section>

<!-- ============================== DIA → NOITE ============================== -->
<section class="anoitecer" aria-hidden="true">
    <div class="anoitecer__estrelas" data-estrelas></div>
    <div class="anoitecer__conteudo revelar">
        <span class="linha-ouro"></span>
        <p class="anoitecer__frase"><?= t('home.frase') ?></p>
        <span class="linha-ouro"></span>
    </div>
</section>

<!-- ============================== ANFITRIÕES ============================== -->
<section class="secao noite" id="anuncie">
    <div class="brilho"></div>
    <div class="container">
        <div class="destaque-noite revelar">
            <img src="<?= url('assets/img/oferta_1.jpg') ?>" alt="" loading="lazy">
            <div class="destaque-noite__texto">
                <span class="rotulo"><?= e(t('home.anfitriao_rotulo')) ?></span>
                <h2 class="titulo"><?= e(t('home.anfitriao_titulo')) ?></h2>
                <p><?= e(t('home.anfitriao_texto')) ?></p>
                <a href="<?= url('anunciar.php') ?>" class="botao botao--ouro"><?= e(t('home.anfitriao_botao')) ?> <?= icone('arrow-right') ?></a>
            </div>
        </div>

        <div class="grade-3 revelar-grupo">
            <?php foreach ([['globe', 'beneficio.alcance'], ['trending-up', 'beneficio.painel'], ['message-square', 'beneficio.avaliacoes']] as [$ic, $k]): ?>
                <div class="cartao-noite revelar-filho">
                    <span class="cartao-noite__icone"><?= icone($ic) ?></span>
                    <h3><?= e(t("$k.titulo")) ?></h3>
                    <p><?= e(t("$k.texto")) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============================== DEPOIMENTOS ============================== -->
<section class="secao noite secao--sem-topo">
    <div class="container">
        <span class="rotulo revelar"><?= e(t('home.depoimentos_rotulo')) ?></span>
        <h2 class="titulo revelar"><?= e(t('home.depoimentos_titulo')) ?></h2>
        <div class="grade-3 revelar-grupo">
            <?php foreach ($depoimentos as $d): ?>
                <figure class="depoimento revelar-filho">
                    <?= estrelas($d['nota']) ?>
                    <blockquote>“<?= e($d['comentario']) ?>”</blockquote>
                    <figcaption>
                        <span class="avatar avatar--p"><?= e(iniciais($d['nome'])) ?></span>
                        <span><strong><?= e($d['nome']) ?></strong><small><?= e($d['hotel']) ?> · <?= e($d['cidade']) ?></small></span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
