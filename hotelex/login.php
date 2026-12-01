<?php
require __DIR__ . '/includes/funcoes.php';

if (usuario_logado()) {
    redirecionar('index.php');
}

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $usuario = buscar_um('SELECT cpf, nome_completo, email, senha FROM usuario WHERE email = ?', [$email]);

    if ($usuario && password_verify($senha, $usuario['senha'])) {
        session_regenerate_id(true); // evita sequestro de sessão
        $_SESSION['usuario'] = [
            'cpf'   => $usuario['cpf'],
            'nome'  => $usuario['nome_completo'],
            'email' => $usuario['email'],
        ];
        $destino = $_SESSION['voltar_para'] ?? 'index.php';
        unset($_SESSION['voltar_para']);
        flash('sucesso', 'Bem-vindo(a), ' . strtok($usuario['nome_completo'], ' ') . '!');
        redirecionar($destino);
    }

    $erro = 'Usuário ou senha incorretos';
}

$titulo = 'Login';
$layout = 'auth';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao--auth">
    <h1 class="titulo-display">Faça seu login</h1>

    <?php if ($erro): ?>
        <div class="aviso aviso--erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" class="formulario" novalidate data-validar>
        <?= campo_csrf() ?>

        <div class="campo">
            <input type="email" id="email" name="email" placeholder=" " value="<?= e($email) ?>" required autocomplete="email">
            <label for="email">Email</label>
        </div>

        <div class="campo campo--senha">
            <input type="password" id="senha" name="senha" placeholder=" " required autocomplete="current-password">
            <label for="senha">Senha</label>
            <button type="button" class="ver-senha" data-ver-senha="senha" aria-label="Mostrar senha"><i class="fa-solid fa-eye"></i></button>
        </div>

        <button type="submit" class="botao">Login</button>
    </form>

    <p class="texto-ajuda">Esqueceu a senha? <a href="#">Recuperar</a></p>
    <p class="texto-ajuda">Não tem uma conta? <a href="cadastro.php">Cadastre-se</a></p>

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
