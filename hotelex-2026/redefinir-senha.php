<?php
/** Recuperação de senha — passo 2: abrir o link do e-mail e escolher uma nova senha. */
require __DIR__ . '/includes/app.php';

$token  = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$pedido = preg_match('/^[a-f0-9]{64}$/', $token)
    ? linha('SELECT r.id, r.usuario_id, u.email, u.nome FROM redefinicoes_senha r JOIN usuarios u ON u.id = r.usuario_id
              WHERE r.token_hash = ? AND r.usado_em IS NULL AND r.expira_em > NOW()', [hash('sha256', $token)])
    : null;

$erros = [];
if ($pedido && eh_post()) {
    exigir_csrf();
    $senha = $_POST['senha'] ?? '';
    if (senha_fraca($senha))                    $erros['senha'] = t('senha.regra');
    if ($senha !== ($_POST['confirmar'] ?? '')) $erros['confirmar'] = t('senha.diferentes');

    if (!$erros) {
        sql('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $pedido['usuario_id']]);
        sql('UPDATE redefinicoes_senha SET usado_em = NOW() WHERE usuario_id = ? AND usado_em IS NULL', [$pedido['usuario_id']]);
        enviar_email($pedido['email'], t('email.senha_alterada_assunto'), email_modelo(
            t('email.senha_alterada_titulo'),
            '<p>' . e(t('email.senha_alterada_texto', ['nome' => primeiro_nome($pedido['nome'])])) . '</p>'
        ));
        flash('sucesso', t('senha.redefinida'));
        redirecionar(url('entrar.php'));
    }
}

$titulo = t('senha.nova_titulo');
$pagina = 'auth';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="auth">
    <div class="auth__form">
        <div class="auth__caixa">
            <?php if (!$pedido): ?>
                <span class="rotulo"><?= icone('circle-alert') ?> <?= e(t('senha.link_invalido_rotulo')) ?></span>
                <h1 class="titulo"><?= e(t('senha.link_invalido')) ?></h1>
                <p class="auth__sub"><?= e(t('senha.link_invalido_texto')) ?></p>
                <a href="<?= url('esqueci-senha.php') ?>" class="botao botao--escuro"><?= e(t('senha.pedir_novo')) ?></a>
            <?php else: ?>
                <span class="rotulo"><?= icone('shield-check') ?> <?= e(t('senha.nova_rotulo')) ?></span>
                <h1 class="titulo"><?= t('senha.nova_h1') ?></h1>
                <p class="auth__sub"><?= e(t('senha.nova_sub', ['email' => $pedido['email']])) ?></p>
                <form method="post" class="form" data-validar>
                    <?= campo_csrf() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <div class="campo<?= isset($erros['senha']) ? ' campo--erro' : '' ?>">
                        <label for="campo-senha"><?= e(t('form.nova_senha')) ?></label>
                        <div class="campo__controle">
                            <?= icone('lock', 'campo__icone') ?>
                            <input id="campo-senha" type="password" name="senha" required minlength="8" autocomplete="new-password" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" title="<?= e(t('senha.regra')) ?>" style="padding-left:46px" autofocus>
                            <button type="button" class="campo__olho" data-ver-senha="campo-senha" aria-label="<?= e(t('form.mostrar_senha')) ?>"><?= icone('eye') ?></button>
                        </div>
                        <div class="forca" data-forca="campo-senha" data-nivel="0"><i></i><i></i><i></i><i></i></div>
                        <small class="campo__ajuda"><?= e(t('senha.regra')) ?></small>
                        <?php if (isset($erros['senha'])): ?><small class="campo__erro"><?= e($erros['senha']) ?></small><?php endif; ?>
                    </div>
                    <?= campo('confirmar', t('form.confirmar_senha'), ['tipo' => 'password', 'icone' => 'lock', 'erro' => $erros['confirmar'] ?? null, 'attrs' => 'required autocomplete="new-password" data-igual-a="campo-senha"']) ?>
                    <button type="submit" class="botao botao--escuro botao--bloco"><?= e(t('senha.salvar')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?= auth_arte('assets/img/slide_2.jpg', 'auth.citacao3') ?>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
