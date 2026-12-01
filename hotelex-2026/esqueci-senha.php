<?php
/**
 * Recuperação de senha — passo 1: o usuário informa o e-mail e recebe um link.
 * Segurança:
 *  - o token é aleatório (32 bytes) e no banco fica só o hash sha256 dele;
 *  - expira em TOKEN_SENHA_VALIDADE_MIN minutos e só pode ser usado uma vez;
 *  - a resposta é a mesma exista ou não o e-mail (não revela quem tem conta).
 */
require __DIR__ . '/includes/app.php';

$enviado = false;
if (eh_post()) {
    exigir_csrf();
    $email = mb_strtolower(post('email'));
    $u = linha('SELECT id, nome, email FROM usuarios WHERE email = ?', [$email]);

    if ($u) {
        // invalida pedidos anteriores ainda abertos
        sql('UPDATE redefinicoes_senha SET usado_em = NOW() WHERE usuario_id = ? AND usado_em IS NULL', [$u['id']]);

        $token = bin2hex(random_bytes(32));
        sql('INSERT INTO redefinicoes_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)',
            [$u['id'], hash('sha256', $token), TOKEN_SENHA_VALIDADE_MIN]);

        enviar_email($u['email'], t('email.senha_assunto'), email_modelo(
            t('email.senha_titulo'),
            '<p>' . e(t('email.senha_texto', ['nome' => primeiro_nome($u['nome']), 'min' => TOKEN_SENHA_VALIDADE_MIN])) . '</p>'
            . '<p style="color:#8a7a6a;font-size:13px">' . e(t('email.senha_ignorar')) . '</p>',
            t('email.senha_botao'), url_absoluta('redefinir-senha.php', ['token' => $token])
        ));
    }
    $enviado = true;
}

$titulo = t('senha.esqueci_titulo');
$pagina = 'auth';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="auth">
    <div class="auth__form">
        <div class="auth__caixa">
            <span class="rotulo"><?= icone('key-round') ?> <?= e(t('senha.esqueci_rotulo')) ?></span>
            <h1 class="titulo"><?= t('senha.esqueci_h1') ?></h1>

            <?php if ($enviado): ?>
                <p class="auth__sub"><?= e(t('senha.enviado', ['email' => post('email')])) ?></p>
                <?php if (MODO_DEMO): ?>
                    <div class="aviso"><?= icone('inbox') ?><span><?= e(t('demo.ver_email')) ?> <a class="link" href="<?= url('caixa-de-saida.php') ?>"><?= e(t('demo.caixa')) ?></a></span></div>
                <?php endif; ?>
                <p class="auth__rodape"><a href="<?= url('entrar.php') ?>"><?= icone('arrow-left') ?> <?= e(t('senha.voltar_login')) ?></a></p>
            <?php else: ?>
                <p class="auth__sub"><?= e(t('senha.esqueci_sub')) ?></p>
                <form method="post" class="form" data-validar>
                    <?= campo_csrf() ?>
                    <?= campo('email', t('form.email'), ['tipo' => 'email', 'icone' => 'mail', 'attrs' => 'required autocomplete="email" autofocus']) ?>
                    <button type="submit" class="botao botao--escuro botao--bloco"><?= e(t('senha.enviar_link')) ?> <?= icone('arrow-right') ?></button>
                </form>
                <p class="auth__rodape"><a href="<?= url('entrar.php') ?>"><?= icone('arrow-left') ?> <?= e(t('senha.voltar_login')) ?></a></p>
            <?php endif; ?>
        </div>
    </div>
    <?= auth_arte('assets/img/slide_2.jpg', 'auth.citacao3') ?>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
