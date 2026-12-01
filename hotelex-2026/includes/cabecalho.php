<?php
/**
 * Topo de todas as páginas. Antes de incluir, defina:
 *   $titulo  - título da aba
 *   $pagina  - identificador (ex.: 'home') usado para estilos e para marcar o link ativo
 */
$u       = usuario();
$pagina  = $pagina ?? '';
$ehDono  = $u && valor('SELECT 1 FROM hoteis WHERE dono_id = ? LIMIT 1', [$u['id']]);
$naoLidos = MODO_DEMO ? (int) valor('SELECT COUNT(*) FROM emails WHERE lido = 0') : 0;
$aqui    = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="<?= idioma() === 'pt' ? 'pt-BR' : idioma() ?>" data-tema="claro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(isset($titulo) ? "$titulo · Hotelex" : 'Hotelex — ' . t('marca.slogan')) ?></title>
    <meta name="description" content="<?= e(t('marca.descricao')) ?>">
    <meta name="theme-color" content="#F5EDE0">
    <link rel="icon" href="<?= url('assets/img/logo_preto.png') ?>">
    <link rel="preload" href="<?= url('assets/fonts/inter.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= url('assets/fonts/cormorant.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('assets/css/hotelex.css') ?>">
    <script>
        // Aplica o tema salvo antes de desenhar a página (evita "piscar" claro→escuro)
        (function () {
            var salvo = localStorage.getItem('tema');
            var escuro = salvo ? salvo === 'escuro' : matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.tema = escuro ? 'escuro' : 'claro';
            document.documentElement.classList.add('js'); // ativa as animações de entrada
        })();
    </script>
</head>
<body class="pagina-<?= e($pagina) ?>">
<a href="#conteudo" class="pular"><?= e(t('a11y.pular')) ?></a>

<header class="nav" data-nav>
    <div class="nav__pilula">
        <a href="<?= url() ?>" class="nav__marca" aria-label="Hotelex — <?= e(t('nav.inicio')) ?>">
            <img src="<?= url('assets/img/logo_preto.png') ?>" alt="" class="logo">
            <span>Hotelex</span>
        </a>

        <nav class="nav__links" aria-label="<?= e(t('nav.principal')) ?>">
            <a href="<?= url('buscar.php') ?>" <?= $pagina === 'buscar' ? 'aria-current="page"' : '' ?>><?= e(t('nav.hoteis')) ?></a>
            <a href="<?= url('', []) ?>#destinos"><?= e(t('nav.destinos')) ?></a>
            <a href="<?= url('anunciar.php') ?>" <?= $pagina === 'anunciar' ? 'aria-current="page"' : '' ?>><?= e(t('nav.anuncie')) ?></a>
        </nav>

        <div class="nav__acoes">
            <details class="menu" data-menu>
                <summary class="botao-icone" aria-label="<?= e(t('nav.idioma')) ?>">
                    <?= icone('globe') ?><span class="menu__sigla"><?= strtoupper(idioma()) ?></span>
                </summary>
                <div class="menu__lista">
                    <?php foreach (IDIOMAS as $codigo => $nome): ?>
                        <a href="<?= url('idioma.php', ['lang' => $codigo, 'volta' => $aqui]) ?>"
                           lang="<?= $codigo ?>" <?= idioma() === $codigo ? 'aria-current="true"' : '' ?>>
                            <?= e($nome) ?> <?= idioma() === $codigo ? icone('check') : '' ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </details>

            <button type="button" class="botao-icone" data-alternar-tema aria-label="<?= e(t('nav.tema')) ?>">
                <?= icone('moon', 'so-claro') ?><?= icone('sun', 'so-escuro') ?>
            </button>

            <?php if ($u): ?>
                <details class="menu menu--direita" data-menu>
                    <summary class="avatar" aria-label="<?= e(t('nav.minha_conta')) ?>"><?= e(iniciais($u['nome'])) ?></summary>
                    <div class="menu__lista">
                        <p class="menu__titulo"><?= e(t('nav.ola', ['nome' => primeiro_nome($u['nome'])])) ?></p>
                        <a href="<?= url('conta/reservas.php') ?>"><?= icone('calendar-check') ?> <?= e(t('conta.reservas')) ?></a>
                        <a href="<?= url('conta/favoritos.php') ?>"><?= icone('heart') ?> <?= e(t('conta.favoritos')) ?></a>
                        <a href="<?= url('conta/perfil.php') ?>"><?= icone('user') ?> <?= e(t('conta.perfil')) ?></a>
                        <?php if ($ehDono): ?>
                            <a href="<?= url('painel/') ?>"><?= icone('layout-dashboard') ?> <?= e(t('painel.titulo')) ?></a>
                        <?php endif; ?>
                        <hr>
                        <form action="<?= url('sair.php') ?>" method="post">
                            <?= campo_csrf() ?>
                            <button type="submit"><?= icone('log-out') ?> <?= e(t('nav.sair')) ?></button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a href="<?= url('entrar.php') ?>" class="botao botao--escuro botao--p nav__entrar"><?= e(t('nav.entrar')) ?></a>
            <?php endif; ?>

            <button type="button" class="botao-icone nav__hamburguer" data-abrir-menu aria-expanded="false" aria-controls="menu-movel" aria-label="<?= e(t('nav.menu')) ?>">
                <?= icone('menu', 'so-fechado') ?><?= icone('x', 'so-aberto') ?>
            </button>
        </div>
    </div>

    <div class="menu-movel" id="menu-movel" hidden>
        <a href="<?= url('buscar.php') ?>"><?= e(t('nav.hoteis')) ?></a>
        <a href="<?= url() ?>#destinos"><?= e(t('nav.destinos')) ?></a>
        <a href="<?= url('anunciar.php') ?>"><?= e(t('nav.anuncie')) ?></a>
        <?php if (!$u): ?>
            <a href="<?= url('entrar.php') ?>"><?= e(t('nav.entrar')) ?></a>
            <a href="<?= url('cadastro.php') ?>"><?= e(t('nav.criar_conta')) ?></a>
        <?php endif; ?>
    </div>
</header>

<?php foreach (flashes() as $f): ?>
    <div class="toast toast--<?= e($f['tipo']) ?>" role="status" data-toast>
        <?= icone($f['tipo'] === 'erro' ? 'circle-alert' : ($f['tipo'] === 'sucesso' ? 'circle-check' : 'info')) ?>
        <span><?= e($f['mensagem']) ?></span>
        <button type="button" class="toast__fechar" aria-label="<?= e(t('acao.fechar')) ?>" data-fechar-toast><?= icone('x') ?></button>
    </div>
<?php endforeach; ?>

<main id="conteudo">
