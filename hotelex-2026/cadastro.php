<?php
require __DIR__ . '/includes/app.php';

if (usuario()) redirecionar(url());

$erros = [];
if (eh_post()) {
    exigir_csrf();
    $nome  = post('nome');
    $email = mb_strtolower(post('email'));
    $cpf   = post('cpf');
    $tel   = post('telefone');
    $senha = $_POST['senha'] ?? '';

    if (!preg_match('/^\S+(\s+\S+)+$/u', $nome))         $erros['nome']  = t('erro.nome');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      $erros['email'] = t('erro.email');
    if (!cpf_valido($cpf))                               $erros['cpf']   = t('erro.cpf');
    if ($tel !== '' && !preg_match('/^\(\d{2}\) \d{4,5}-\d{4}$/', $tel)) $erros['telefone'] = t('erro.telefone');
    if (senha_fraca($senha))                             $erros['senha'] = t('senha.regra');
    if ($senha !== ($_POST['confirmar'] ?? ''))          $erros['confirmar'] = t('senha.diferentes');
    if (empty($_POST['termos']))                         $erros['termos'] = t('erro.termos');

    if (!$erros && valor('SELECT 1 FROM usuarios WHERE email = ?', [$email])) $erros['email'] = t('erro.email_existe');
    if (!$erros && valor('SELECT 1 FROM usuarios WHERE cpf = ?', [formatar_cpf($cpf)])) $erros['cpf'] = t('erro.cpf_existe');

    if (!$erros) {
        sql('INSERT INTO usuarios (nome, email, cpf, telefone, senha_hash, idioma) VALUES (?, ?, ?, ?, ?, ?)',
            [$nome, $email, formatar_cpf($cpf), $tel ?: null, password_hash($senha, PASSWORD_DEFAULT), idioma()]);
        $id = db()->insert_id;

        enviar_email($email, t('email.boas_vindas_assunto'), email_modelo(
            t('email.boas_vindas_titulo', ['nome' => primeiro_nome($nome)]),
            '<p>' . e(t('email.boas_vindas_texto')) . '</p>',
            t('email.boas_vindas_botao'), url_absoluta('buscar.php')
        ));

        entrar_como($id);
        flash('sucesso', t('auth.conta_criada', ['nome' => primeiro_nome($nome)]));
        $destino = $_SESSION['voltar_para'] ?? url();
        unset($_SESSION['voltar_para']);
        redirecionar($destino);
    }
}

$titulo = t('auth.cadastro_titulo');
$pagina = 'auth';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="auth">
    <div class="auth__form">
        <div class="auth__caixa">
            <span class="rotulo"><?= e(t('auth.cadastro_rotulo')) ?></span>
            <h1 class="titulo"><?= t('auth.cadastro_h1') ?></h1>
            <p class="auth__sub"><?= e(t('auth.cadastro_sub')) ?></p>

            <form method="post" class="form" data-validar>
                <?= campo_csrf() ?>
                <?= campo('nome', t('form.nome'), ['icone' => 'user', 'erro' => $erros['nome'] ?? null, 'attrs' => 'required autocomplete="name" pattern="\S+(\s+\S+)+" title="' . e(t('erro.nome')) . '"']) ?>
                <?= campo('email', t('form.email'), ['tipo' => 'email', 'icone' => 'mail', 'erro' => $erros['email'] ?? null, 'attrs' => 'required autocomplete="email"']) ?>
                <div class="form__linha">
                    <?= campo('cpf', 'CPF', ['erro' => $erros['cpf'] ?? null, 'attrs' => 'required inputmode="numeric" data-mascara="cpf" pattern="\d{3}\.\d{3}\.\d{3}-\d{2}" title="000.000.000-00" placeholder="000.000.000-00"']) ?>
                    <?= campo('telefone', t('form.telefone_opcional'), ['tipo' => 'tel', 'erro' => $erros['telefone'] ?? null, 'attrs' => 'inputmode="tel" data-mascara="telefone" autocomplete="tel" placeholder="(11) 99999-9999"']) ?>
                </div>
                <div class="campo<?= isset($erros['senha']) ? ' campo--erro' : '' ?>">
                    <label for="campo-senha"><?= e(t('form.senha')) ?></label>
                    <div class="campo__controle">
                        <?= icone('lock', 'campo__icone') ?>
                        <input id="campo-senha" type="password" name="senha" required minlength="8" autocomplete="new-password" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" title="<?= e(t('senha.regra')) ?>" style="padding-left:46px">
                        <button type="button" class="campo__olho" data-ver-senha="campo-senha" aria-label="<?= e(t('form.mostrar_senha')) ?>"><?= icone('eye') ?></button>
                    </div>
                    <div class="forca" data-forca="campo-senha" data-nivel="0"><i></i><i></i><i></i><i></i></div>
                    <small class="campo__ajuda"><?= e(t('senha.regra')) ?></small>
                    <?php if (isset($erros['senha'])): ?><small class="campo__erro"><?= e($erros['senha']) ?></small><?php endif; ?>
                </div>
                <?= campo('confirmar', t('form.confirmar_senha'), ['tipo' => 'password', 'icone' => 'lock', 'erro' => $erros['confirmar'] ?? null, 'attrs' => 'required autocomplete="new-password" data-igual-a="campo-senha"']) ?>
                <label class="check">
                    <input type="checkbox" name="termos" value="1" required <?= !empty($_POST['termos']) ? 'checked' : '' ?>>
                    <span><?= e(t('auth.termos')) ?></span>
                </label>
                <?php if (isset($erros['termos'])): ?><small class="campo__erro"><?= e($erros['termos']) ?></small><?php endif; ?>
                <button type="submit" class="botao botao--escuro botao--bloco"><?= e(t('nav.criar_conta')) ?> <?= icone('arrow-right') ?></button>
            </form>

            <p class="auth__rodape"><?= e(t('auth.ja_tem_conta')) ?> <a href="<?= url('entrar.php') ?>"><?= e(t('nav.entrar')) ?></a></p>
        </div>
    </div>
    <?= auth_arte('assets/img/oferta_4.jpg', 'auth.citacao2') ?>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>
