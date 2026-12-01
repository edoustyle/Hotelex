<?php
require __DIR__ . '/includes/funcoes.php';

// ---- Busca de hotéis -------------------------------------------------
$busca   = trim($_GET['busca'] ?? '');
$destino = $_GET['destino'] ?? '';
$filtros = [];
$params  = [];

if ($busca !== '') {
    $filtros[] = '(h.nome_empresa LIKE ? OR h.endereco LIKE ?)';
    $params[]  = "%$busca%";
    $params[]  = "%$busca%";
}
if (preg_match('/^[A-Z]{2}$/', $destino)) {          // sigla do estado, ex.: SP
    $filtros[] = 'h.endereco LIKE ?';
    $params[]  = "%, $destino";
}

$where = $filtros ? 'WHERE ' . implode(' AND ', $filtros) : '';

$hoteis = buscar_todos("
    SELECT h.cnpj, h.nome_empresa, h.endereco, h.preco_base,
           COALESCE(a.quantidade_avaliacao, 0) AS avaliacoes,
           COALESCE(a.numero_estrela, 0)       AS estrelas,
           (SELECT i.caminho FROM imagens_hotel i
             WHERE i.cnpj_hotel = h.cnpj ORDER BY i.id_imagem LIMIT 1) AS foto
      FROM hotel h
      LEFT JOIN avaliacao a ON a.cnpj_hotel = h.cnpj
      $where
  ORDER BY avaliacoes DESC", $params);

$ofertas = [
    ['oferta_1.jpg', 222],
    ['oferta_2.jpg', 300],
    ['oferta_3.jpg', 180],
    ['oferta_4.jpg', 400],
];

$destinos = [
    ['SP', 'São Paulo',      'destino_sao_paulo.jpg'],
    ['CE', 'Ceará',          'destino_ceara.jpg'],
    ['PA', 'Belém',          'destino_belem.jpg'],
    ['RJ', 'Rio de Janeiro', 'destino_rio.jpg'],
];

$titulo = 'Página inicial';
$layout = 'site';
require __DIR__ . '/includes/topo.php';
?>

<section class="hero">
    <div class="conteiner">
        <h1 class="hero__titulo">Explore, reserve e viva experiências únicas</h1>
        <p class="hero__subtitulo">Encontre as melhores ofertas em hotéis...</p>
    </div>
</section>

<div class="faixa-bege">
    <form class="busca conteiner" action="index.php#hoteis" method="get" role="search">
        <label class="busca__campo">
            <i class="fa-solid fa-location-dot"></i>
            <span class="so-leitor">Localidade</span>
            <input type="search" name="busca" placeholder="Localidade ou hotel" value="<?= e($busca) ?>">
        </label>
        <label class="busca__campo">
            <i class="fa-regular fa-calendar"></i>
            <span class="so-leitor">Data de check-in</span>
            <input type="date" name="checkin" value="<?= e($_GET['checkin'] ?? '') ?>">
        </label>
        <label class="busca__campo">
            <i class="fa-solid fa-bed"></i>
            <span class="so-leitor">Quartos</span>
            <select name="quartos">
                <?php for ($q = 1; $q <= 7; $q++): ?>
                    <option value="<?= $q ?>" <?= ($_GET['quartos'] ?? '1') == $q ? 'selected' : '' ?>><?= $q ?> quarto<?= $q > 1 ? 's' : '' ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <button type="submit" class="botao-busca">Buscar</button>
        <?php if ($busca !== '' || $destino !== ''): ?>
            <a href="index.php#hoteis" class="busca__limpar">Todas as opções</a>
        <?php endif; ?>
    </form>
</div>

<main class="conteiner secoes">

    <section>
        <h2 class="secao__titulo">Promoções</h2>
        <p class="secao__subtitulo">As melhores opções de ofertas e promoções</p>
        <div class="grade">
            <?php foreach ($ofertas as [$foto, $preco]): ?>
                <article class="cartao-oferta">
                    <img src="assets/images/<?= $foto ?>" alt="" loading="lazy">
                    <div class="cartao-oferta__info">
                        <span class="selo selo--verde">Ofertas especiais</span>
                        <span class="cartao-oferta__preco"><small>A partir de</small><?= dinheiro($preco) ?></span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="centro"><a href="#hoteis" class="selo selo--verde selo--grande">Ver ofertas</a></div>
    </section>

    <section>
        <h2 class="secao__titulo">Escolha seu destino</h2>
        <p class="secao__subtitulo">Escolha entre os melhores e especiais destinos</p>
        <div class="grade">
            <?php foreach ($destinos as [$uf, $nome, $foto]): ?>
                <a href="index.php?destino=<?= $uf ?>#hoteis" class="cartao-destino<?= $destino === $uf ? ' ativo' : '' ?>">
                    <img src="assets/images/<?= $foto ?>" alt="" loading="lazy">
                    <span><?= e($nome) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section id="hoteis">
        <h2 class="secao__titulo">Hospedagens mais procuradas</h2>
        <p class="secao__subtitulo">
            <?php if ($busca !== '' || $destino !== ''): ?>
                <?= count($hoteis) ?> resultado(s) para sua busca · <a href="index.php#hoteis">ver todos</a>
            <?php else: ?>
                Opções mais procuradas por viajantes no Brasil
            <?php endif; ?>
        </p>

        <?php if (!$hoteis): ?>
            <p class="vazio">Nenhum hotel encontrado. <a href="index.php#hoteis">Ver todas as opções</a></p>
        <?php endif; ?>

        <div class="grade">
            <?php foreach ($hoteis as $h): ?>
                <article class="cartao-hotel">
                    <img src="<?= e($h['foto'] ?: 'assets/images/slide_1.jpg') ?>" alt="<?= e($h['nome_empresa']) ?>" loading="lazy">
                    <div class="cartao-hotel__corpo">
                        <div class="estrelas" aria-label="<?= (int) $h['estrelas'] ?> de 5 estrelas">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa-<?= $i <= $h['estrelas'] ? 'solid' : 'regular' ?> fa-star"></i>
                            <?php endfor; ?>
                            <small>(<?= (int) $h['avaliacoes'] ?> avaliações)</small>
                        </div>
                        <h3 class="cartao-hotel__nome"><?= e($h['nome_empresa']) ?></h3>
                        <p class="cartao-hotel__local"><i class="fa-solid fa-location-dot"></i> <?= e($h['endereco']) ?></p>
                        <p class="cartao-hotel__preco"><?= dinheiro($h['preco_base']) ?></p>
                        <p class="cartao-hotel__obs">por diária (inclui impostos e taxas)</p>
                        <a href="hotel.php?cnpj=<?= e($h['cnpj']) ?>" class="selo selo--azul">Saiba mais</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<?php require __DIR__ . '/includes/rodape.php'; ?>
