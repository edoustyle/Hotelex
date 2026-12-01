<?php
require __DIR__ . '/includes/funcoes.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$erros = [];
$dados = ['nome' => '', 'email' => '', 'cpf' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $dados = [
        'nome'  => trim($_POST['nome'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'cpf'   => trim($_POST['cpf'] ?? ''),
    ];
    $senha    = $_POST['senha'] ?? '';
    $confirma = $_POST['confirma_senha'] ?? '';

    // A validação em JavaScript ajuda o usuário, mas quem garante é o servidor
    if (!preg_match('/^\S+(\s+\S+)+$/u', $dados['nome'])) $erros[] = 'Informe nome e sobrenome.';
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
    if (!cpf_valido($dados['cpf']))                           $erros[] = 'CPF inválido.';
    if (strlen($senha) < 8)                                   $erros[] = 'A senha precisa ter no mínimo 8 caracteres.';
    if ($senha !== $confirma)                                 $erros[] = 'As senhas não conferem.';

    if (!$erros) {
        $cpf = preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', preg_replace('/\D/', '', $dados['cpf']));

        if (buscar_um('SELECT 1 FROM usuario WHERE email = ? OR cpf = ?', [$dados['email'], $cpf])) {
            $erros[] = 'Já existe uma conta com este email ou CPF.';
        } else {
            consulta(
                'INSERT INTO usuario (nome_completo, cpf, email, senha) VALUES (?, ?, ?, ?)',
                [$dados['nome'], $cpf, $dados['email'], password_hash($senha, PASSWORD_DEFAULT)]
            );
            flash('sucesso', 'Cadastro realizado! Agora é só fazer login.');
            redirecionar('login.php');
        }
    }
}

$titulo = 'Cadastre-se';
$layout = 'auth';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao--auth">
    <h1 class="titulo-display">Cadastre-se</h1>

    <?php if ($erros): ?>
        <div class="aviso aviso--erro" role="alert">
            <?php foreach ($erros as $erro): ?><div><?= e($erro) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="formulario" novalidate data-validar>
        <?= campo_csrf() ?>

        <div class="campo">
            <input type="email" id="email" name="email" placeholder=" " value="<?= e($dados['email']) ?>" required autocomplete="email">
            <label for="email">Email</label>
            <small class="campo__msg" data-msg="Email inválido"></small>
        </div>

        <div class="campo">
            <input type="text" id="cpf" name="cpf" placeholder=" " value="<?= e($dados['cpf']) ?>" required
                   inputmode="numeric" maxlength="14" data-mascara="cpf" pattern="\d{3}\.\d{3}\.\d{3}-\d{2}">
            <label for="cpf">CPF</label>
            <small class="campo__msg" data-msg="Digite os 11 números do CPF"></small>
        </div>

        <div class="campo">
            <input type="text" id="nome" name="nome" placeholder=" " value="<?= e($dados['nome']) ?>" required
                   autocomplete="name" pattern="\S+(\s+\S+)+">
            <label for="nome">Nome completo</label>
            <small class="campo__msg" data-msg="Informe nome e sobrenome"></small>
        </div>

        <div class="campo campo--senha">
            <input type="password" id="senha" name="senha" placeholder=" " required minlength="8" autocomplete="new-password">
            <label for="senha">Senha</label>
            <button type="button" class="ver-senha" data-ver-senha="senha confirma_senha" aria-label="Mostrar senha"><i class="fa-solid fa-eye"></i></button>
            <small class="campo__msg" data-msg="Insira no mínimo 8 caracteres"></small>
        </div>

        <div class="campo">
            <input type="password" id="confirma_senha" name="confirma_senha" placeholder=" " required data-igual-a="senha" autocomplete="new-password">
            <label for="confirma_senha">Confirme sua senha</label>
            <small class="campo__msg" data-msg="As senhas não conferem"></small>
        </div>

        <button type="submit" class="botao">Cadastrar</button>
    </form>

    <p class="texto-ajuda">Já tem conta? <a href="login.php">Log-In</a></p>

    <div class="social">
        <p>Ou use uma das seguintes opções</p>
        <ul>
            <li><a href="#" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a></li>
            <li><a href="#" title="Google"><i class="fa-brands fa-google"></i></a></li>
            <li><a href="#" title="Apple"><i class="fa-brands fa-apple"></i></a></li>
        </ul>
    </div>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
