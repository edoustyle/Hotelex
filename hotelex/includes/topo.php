<?php
/**
 * Início de todas as páginas.
 * Antes de incluir, defina:
 *   $titulo  - título da aba do navegador
 *   $layout  - 'site'   (página inicial: cabeçalho escuro + rodapé)
 *              'auth'   (login/cadastro/anuncie: cartão + lateral com slider)
 *              'painel' (formulários e ficha do hotel: marca no topo + cartão largo)
 */
$layout  = $layout ?? 'site';
$usuario = usuario_logado();
$flash   = pegar_flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo ?? 'Hotelex') ?> | Hotelex</title>
    <meta name="description" content="Hotelex - reserve seu refúgio perfeito.">
    <link rel="icon" type="image/png" href="assets/images/logo_preto.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Roboto:wght@300;400;500;700&display=swap">
    <link rel="stylesheet" href="https://fonts.cdnfonts.com/css/adumu-inline">
    <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="layout-<?= e($layout) ?>">

<?php if ($layout === 'site'): ?>
    <header class="topo">
        <div class="topo__barra conteiner">
            <a href="index.php" class="marca">
                <img src="assets/images/logo_branco.png" alt="" class="marca__logo">
                <span class="marca__nome">Hotelex</span>
            </a>

            <nav class="topo__nav" aria-label="Menu principal">
                <a href="anuncie.php" class="topo__link">Anuncie sua propriedade</a>
                <?php if ($usuario): ?>
                    <a href="reserva.php" class="topo__link">Minhas reservas</a>
                    <span class="topo__ola">Olá, <strong><?= e(strtok($usuario['nome'], ' ')) ?></strong></span>
                    <a href="sair.php" class="botao-claro" title="Sair">
                        <i class="fa-solid fa-right-from-bracket"></i><span class="so-leitor">Sair</span>
                    </a>
                <?php else: ?>
                    <a href="cadastro.php" class="botao-claro">Cadastre-se</a>
                    <a href="login.php" class="botao-claro">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

<?php elseif ($layout === 'painel'): ?>
    <a href="index.php" class="voltar" title="Voltar à página inicial"><i class="fa-solid fa-reply"></i><span>Início</span></a>
    <header class="marca-central">
        <a href="index.php" class="marca-central__nome">Hotelex</a>
        <p class="marca-central__slogan">Reserve seu refúgio perfeito, onde cada estadia se torna uma experiência inesquecível!</p>
    </header>
    <main class="painel">

<?php else: /* auth */ ?>
    <a href="index.php" class="voltar" title="Voltar à página inicial"><i class="fa-solid fa-reply"></i><span>Início</span></a>
    <main class="auth">
        <div class="auth__conteudo">
<?php endif; ?>

<?php if ($flash): ?>
    <div class="aviso aviso--<?= e($flash['tipo']) ?>" role="status"><?= e($flash['mensagem']) ?></div>
<?php endif; ?>
