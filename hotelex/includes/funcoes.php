<?php
/**
 * Funções compartilhadas por todas as páginas.
 * Cada página começa com:  require __DIR__ . '/includes/funcoes.php';
 */

require_once __DIR__ . '/config.php';

session_start();

// ---------------------------------------------------------------------
// Banco de dados
// ---------------------------------------------------------------------

/** Retorna a conexão (criada uma única vez por requisição). */
function db(): mysqli
{
    static $conexao = null;
    if ($conexao === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // erros viram exceções
        $conexao = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conexao->set_charset('utf8mb4');
    }
    return $conexao;
}

/**
 * Executa uma consulta com prepared statement (protege contra SQL injection).
 * Ex.: consulta('SELECT * FROM hotel WHERE cnpj = ?', [$cnpj])
 */
function consulta(string $sql, array $parametros = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($parametros) {
        $stmt->bind_param(str_repeat('s', count($parametros)), ...$parametros);
    }
    $stmt->execute();
    return $stmt;
}

/** Retorna todas as linhas de um SELECT. */
function buscar_todos(string $sql, array $parametros = []): array
{
    return consulta($sql, $parametros)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Retorna a primeira linha de um SELECT (ou null). */
function buscar_um(string $sql, array $parametros = []): ?array
{
    return consulta($sql, $parametros)->get_result()->fetch_assoc();
}

// ---------------------------------------------------------------------
// Saída HTML / navegação
// ---------------------------------------------------------------------

/** Escapa texto antes de exibir no HTML (protege contra XSS). */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

function redirecionar(string $url): never
{
    header("Location: $url");
    exit;
}

function dinheiro(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

/** Mensagem que aparece uma única vez na próxima página. */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function pegar_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------------------------------------------------------------------
// Login
// ---------------------------------------------------------------------

function usuario_logado(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/** Bloqueia a página para quem não fez login e volta para ela depois do login. */
function exigir_login(): array
{
    $usuario = usuario_logado();
    if (!$usuario) {
        $_SESSION['voltar_para'] = $_SERVER['REQUEST_URI'];
        flash('erro', 'Faça login para continuar.');
        redirecionar('login.php');
    }
    return $usuario;
}

// ---------------------------------------------------------------------
// Proteção CSRF: garante que o formulário foi enviado pelo próprio site
// ---------------------------------------------------------------------

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verificar_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}

// ---------------------------------------------------------------------
// Regras de negócio
// ---------------------------------------------------------------------

/** Valida CPF pelos dígitos verificadores. */
function cpf_valido(string $cpf): bool
{
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += $cpf[$i] * (($t + 1) - $i);
        }
        if ($cpf[$t] != ((10 * $soma) % 11) % 10) {
            return false;
        }
    }
    return true;
}

/**
 * Preço da diária conforme as escolhas do hóspede.
 * A mesma regra existe em assets/js/main.js para mostrar o valor na tela;
 * o valor gravado no banco é sempre o calculado aqui, no servidor.
 */
function preco_diaria(float $base, int $camas, string $acomodacao, string $tipoCama, int $quartos): float
{
    $preco = $base + $camas * PRECO_POR_CAMA;
    if ($acomodacao === 'Suíte')   $preco += PRECO_SUITE;
    if ($tipoCama === 'Casal')     $preco += PRECO_CAMA_CASAL;
    if ($tipoCama === 'Beliche')   $preco += PRECO_CAMA_BELICHE;
    $preco += max(0, $quartos - 1) * PRECO_QUARTO_EXTRA;
    return $preco;
}

// Nomes amigáveis das comodidades (coluna do banco => texto na tela)
const COMODIDADES_HOTEL = [
    'Wi_Fi_Gratuito'         => ['Wi-Fi gratuito', 'fa-wifi'],
    'Estacionamento_Privado' => ['Estacionamento privado', 'fa-square-parking'],
    'Piscina'                => ['Piscina', 'fa-person-swimming'],
    'Aceita_Pets'            => ['Aceita pets', 'fa-paw'],
    'Cafe_da_manha'          => ['Café da manhã', 'fa-mug-hot'],
    'Almoco'                 => ['Almoço', 'fa-utensils'],
    'Jantar'                 => ['Jantar', 'fa-bowl-food'],
    'Academia'               => ['Academia', 'fa-dumbbell'],
];

const COMODIDADES_QUARTO = [
    'Ar_Condicionado'    => ['Ar-condicionado', 'fa-snowflake'],
    'Banheiro_privativo' => ['Banheiro privativo', 'fa-toilet'],
    'Servico_de_quarto'  => ['Serviço de quarto', 'fa-bell-concierge'],
    'Frigobar'           => ['Frigobar', 'fa-wine-bottle'],
    'Hidromassagem'      => ['Hidromassagem', 'fa-hot-tub-person'],
    'Banheira'           => ['Banheira', 'fa-bath'],
];
