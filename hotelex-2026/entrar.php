<?php
require __DIR__ . '/includes/app.php';

if (usuario()) redirecionar(url());

$erro = null;
// Proteção simples contra tentativa de adivinhar senha: 5 erros = espera de 60s
$bloqueadoAte = $_SESSION['login_bloqueado_ate'] ?? 0;

if (eh_post()) {
    exigir_csrf();
    if (time() < $bloqueadoAte) {
        $erro = t('auth.bloqueado', ['s' => $bloqueadoAte - time()]);
    } else {
        $u = linha('SELECT id, nome, senha_hash FROM usuarios WHERE email = ?', [post('email')]);
        if ($u && password_verify($_POST['senha'] ?? '', $u['senha_hash'])) {
            unset($_SESSION['login_falhas'], $_SESSION['login_bloqueado_ate']);
            entrar_como((int) $u['id']);
            flash('sucesso', t('auth.bem_vindo', ['nome' => primeiro_nome($u['nome'])]));
            $destino = $_SESSION['voltar_para'] ?? url();
            unset($_SESSION['voltar_para']);
            redirecionar($destino);
        }
        $_SESSION['login_falhas'] = ($_SESSION['login_falhas'] ?? 0) + 1;
        if ($_SESSION['login_falhas'] >= 5) {
            $_SESSION['login_bloqueado_ate'] = time() + 60;
            $_SESSION['login_falhas'] = 0;
        }
        $erro = t('auth.erro_login');
    }
}

$titulo = t('auth.entrar_titulo');
$pagina = 'auth';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="auth">
    <div class="auth__form">
        <div class="auth__caixa">
            <span class="rotulo"><?= e(t('auth.entrar_rotulo')) ?></span>
            <h1 class="titulo"><?= t('auth.entrar_h1') ?></h1>
            <p class="auth__sub"><?= e(t('auth.entrar_sub')) ?></p>

            <?php if ($erro): ?>
                <div class="aviso aviso--erro" role="alert"><?= icone('circle-alert') ?><span><?= e($erro) ?></span></div><br>
            <?php endif; ?>

            <form method="post" class="form" data-validar>
                <?= campo_csrf() ?>
                <?= campo('email', t('form.email'), ['tipo' => 'email', 'icone' => 'mail', 'attrs' => 'required autocomplete="email" autofocus']) ?>
                <?= campo('senha', t('form.senha'), ['tipo' => 'password', 'icone' => 'lock', 'attrs' => 'required autocomplete="current-password"']) ?>
                <div class="lembrar">
                    <span></span>
                    <a href="<?= url('esqueci-senha.php') ?>" class="link"><?= e(t('auth.esqueci')) ?></a>
                </div>
                <button type="submit" class="botao botao--escuro botao--bloco"><?= e(t('nav.entrar')) ?> <?= icone('arrow-right') ?></button>
            </form>

            <p class="auth__rodape"><?= e(t('auth.sem_conta')) ?> <a href="<?= url('cadastro.php') ?>"><?= e(t('nav.criar_conta')) ?></a></p>

            <?php if (MODO_DEMO): ?>
                <div class="demo-dica">
                    <strong><?= e(t('demo.contas')) ?></strong><br>
                    <?= e(t('demo.hospede')) ?>: <code>hospede@hotelex.com</code><br>
                    <?= e(t('demo.anfitriao')) ?>: <code>anfitriao@hotelex.com</code><br>
                    <?= e(t('form.senha')) ?>: <code>hotelex123</code>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?= auth_arte('assets/img/hotel_collection.jpg', 'auth.citacao1') ?>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
