<?php
require __DIR__ . '/../includes/app.php';
$u = exigir_login();

$erros = [];
$form  = post('form');

if (eh_post()) {
    exigir_csrf();

    // ---- Dados pessoais ------------------------------------------------------
    if ($form === 'dados') {
        $nome  = post('nome');
        $email = mb_strtolower(post('email'));
        $tel   = post('telefone');
        $lang  = post('idioma');
        if (!preg_match('/^\S+(\s+\S+)+$/u', $nome))    $erros['nome'] = t('erro.nome');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros['email'] = t('erro.email');
        elseif (valor('SELECT 1 FROM usuarios WHERE email = ? AND id <> ?', [$email, $u['id']])) $erros['email'] = t('erro.email_existe');
        if ($tel !== '' && !preg_match('/^\(\d{2}\) \d{4,5}-\d{4}$/', $tel)) $erros['telefone'] = t('erro.telefone');
        if (!isset(IDIOMAS[$lang])) $lang = idioma();

        if (!$erros) {
            sql('UPDATE usuarios SET nome = ?, email = ?, telefone = ?, idioma = ? WHERE id = ?', [$nome, $email, $tel ?: null, $lang, $u['id']]);
            setcookie('idioma', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
            $_COOKIE['idioma'] = $lang;
            flash('sucesso', t('perfil.salvo'));
            redirecionar(url('conta/perfil.php'));
        }
    }

    // ---- Trocar senha (exige a senha atual) ----------------------------------
    if ($form === 'senha') {
        $hash = valor('SELECT senha_hash FROM usuarios WHERE id = ?', [$u['id']]);
        $nova = $_POST['nova'] ?? '';
        if (!password_verify($_POST['atual'] ?? '', (string) $hash)) $erros['atual'] = t('perfil.senha_atual_errada');
        if (senha_fraca($nova))                                       $erros['nova'] = t('senha.regra');
        elseif (password_verify($nova, (string) $hash))              $erros['nova'] = t('perfil.senha_igual');
        if ($nova !== ($_POST['confirmar'] ?? ''))                    $erros['confirmar'] = t('senha.diferentes');

        if (!$erros) {
            sql('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            enviar_email($u['email'], t('email.senha_alterada_assunto'), email_modelo(
                t('email.senha_alterada_titulo'),
                '<p>' . e(t('email.senha_alterada_texto', ['nome' => primeiro_nome($u['nome'])])) . '</p>'
            ));
            flash('sucesso', t('perfil.senha_ok'));
            redirecionar(url('conta/perfil.php'));
        }
    }
}

$desde = valor('SELECT criado_em FROM usuarios WHERE id = ?', [$u['id']]);
$v = fn($campo) => $form === 'dados' ? post($campo) : ($u[$campo] ?? '');

$titulo = t('conta.perfil');
$pagina = 'conta';
$abaAtual = 'perfil';
require __DIR__ . '/../includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('nav.minha_conta')) ?></span>
        <h1 class="titulo"><?= t('perfil.h1') ?></h1>
    </header>
    <?php require __DIR__ . '/../includes/abas-conta.php'; ?>

    <div class="duas-colunas">
        <form method="post" class="secao-form form" data-validar>
            <?= campo_csrf() ?>
            <input type="hidden" name="form" value="dados">
            <div class="perfil-topo">
                <span class="avatar avatar--g"><?= e(iniciais($u['nome'])) ?></span>
                <div><strong><?= e($u['nome']) ?></strong><small><?= e(t('perfil.desde', ['data' => data((string) $desde, 'longa')])) ?></small></div>
            </div>
            <h2 class="subtitulo" style="margin:0"><?= e(t('perfil.dados')) ?></h2>
            <?= campo('nome', t('form.nome'), ['valor' => $v('nome'), 'erro' => $erros['nome'] ?? null, 'attrs' => 'required autocomplete="name"']) ?>
            <?= campo('email', t('form.email'), ['tipo' => 'email', 'valor' => $v('email'), 'erro' => $erros['email'] ?? null, 'attrs' => 'required autocomplete="email"']) ?>
            <div class="form__linha">
                <?= campo('cpf', 'CPF', ['valor' => $u['cpf'], 'attrs' => 'disabled', 'ajuda' => t('perfil.cpf_fixo')]) ?>
                <?= campo('telefone', t('form.telefone_opcional'), ['tipo' => 'tel', 'valor' => $v('telefone'), 'erro' => $erros['telefone'] ?? null, 'attrs' => 'data-mascara="telefone" inputmode="tel"']) ?>
            </div>
            <div class="campo">
                <label for="campo-idioma"><?= e(t('perfil.idioma')) ?></label>
                <select id="campo-idioma" name="idioma">
                    <?php foreach (IDIOMAS as $c => $nome): ?>
                        <option value="<?= $c ?>" <?= ($form === 'dados' ? post('idioma') : $u['idioma']) === $c ? 'selected' : '' ?>><?= e($nome) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form__acoes"><button type="submit" class="botao botao--escuro"><?= e(t('acao.salvar')) ?></button></div>
        </form>

        <form method="post" class="secao-form form" data-validar>
            <?= campo_csrf() ?>
            <input type="hidden" name="form" value="senha">
            <h2 class="subtitulo" style="margin:0"><?= icone('lock') ?> <?= e(t('perfil.trocar_senha')) ?></h2>
            <p class="texto-2" style="font-size:.88rem"><?= e(t('perfil.trocar_senha_texto')) ?></p>
            <?= campo('atual', t('perfil.senha_atual'), ['tipo' => 'password', 'erro' => $erros['atual'] ?? null, 'attrs' => 'required autocomplete="current-password"']) ?>
            <div class="campo<?= isset($erros['nova']) ? ' campo--erro' : '' ?>">
                <label for="campo-nova"><?= e(t('form.nova_senha')) ?></label>
                <div class="campo__controle">
                    <input id="campo-nova" type="password" name="nova" required minlength="8" autocomplete="new-password" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" title="<?= e(t('senha.regra')) ?>">
                    <button type="button" class="campo__olho" data-ver-senha="campo-nova" aria-label="<?= e(t('form.mostrar_senha')) ?>"><?= icone('eye') ?></button>
                </div>
                <div class="forca" data-forca="campo-nova" data-nivel="0"><i></i><i></i><i></i><i></i></div>
                <small class="campo__ajuda"><?= e(t('senha.regra')) ?></small>
                <?php if (isset($erros['nova'])): ?><small class="campo__erro"><?= e($erros['nova']) ?></small><?php endif; ?>
            </div>
            <?= campo('confirmar', t('form.confirmar_senha'), ['tipo' => 'password', 'erro' => $erros['confirmar'] ?? null, 'attrs' => 'required autocomplete="new-password" data-igual-a="campo-nova"']) ?>
            <div class="form__acoes">
                <button type="submit" class="botao botao--escuro"><?= e(t('perfil.atualizar_senha')) ?></button>
                <a href="<?= url('esqueci-senha.php') ?>" class="link" style="font-size:.85rem"><?= e(t('auth.esqueci')) ?></a>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>
