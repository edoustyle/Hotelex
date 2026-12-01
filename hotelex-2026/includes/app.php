<?php
/**
 * Núcleo do Hotelex 2026. Toda página começa com:
 *     require __DIR__ . '/includes/app.php';          (ou '/../includes/app.php' nas subpastas)
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/componentes.php';

define('RAIZ', dirname(__DIR__));
// Caminho da raiz do site na URL (ex.: /Hotelex/hotelex-2026), funciona em qualquer pasta
define('BASE', rtrim(str_replace('\\', '/', substr(RAIZ, strlen(rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')))), '/'));

date_default_timezone_set('America/Sao_Paulo');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// =====================================================================
// Banco de dados
// =====================================================================

function db(): mysqli
{
    static $db = null;
    if ($db === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $db->set_charset('utf8mb4');
        $db->query("SET time_zone = '" . date('P') . "'"); // mesmo fuso do PHP
    }
    return $db;
}

/** Prepared statement: protege contra SQL injection. */
function sql(string $consulta, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($consulta);
    if ($params) {
        $tipos = '';
        foreach ($params as $p) {
            $tipos .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $stmt->bind_param($tipos, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function linhas(string $consulta, array $params = []): array
{
    return sql($consulta, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function linha(string $consulta, array $params = []): ?array
{
    return sql($consulta, $params)->get_result()->fetch_assoc();
}

function valor(string $consulta, array $params = []): mixed
{
    $l = sql($consulta, $params)->get_result()->fetch_row();
    return $l[0] ?? null;
}

// =====================================================================
// Idiomas (PT / EN / ES)
// =====================================================================

/** Idioma atual: cookie escolhido > preferência do navegador > padrão. */
function idioma(): string
{
    static $idioma = null;
    if ($idioma !== null) return $idioma;

    $escolhido = $_COOKIE['idioma'] ?? '';
    if (isset(IDIOMAS[$escolhido])) return $idioma = $escolhido;

    foreach (explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') as $parte) {
        $codigo = strtolower(substr(trim($parte), 0, 2));
        if (isset(IDIOMAS[$codigo])) return $idioma = $codigo;
    }
    return $idioma = IDIOMA_PADRAO;
}

/**
 * Tradução: t('busca.titulo') ou t('ola', ['nome' => 'Ana']) para "Olá, {nome}".
 * Se a chave não existir no idioma atual, usa o português.
 */
function t(string $chave, array $vars = []): string
{
    static $dic = [];
    $lang = idioma();
    $dic[$lang] ??= require __DIR__ . "/idiomas/$lang.php";
    $dic['pt']  ??= require __DIR__ . '/idiomas/pt.php';

    $texto = $dic[$lang][$chave] ?? $dic['pt'][$chave] ?? $chave;
    foreach ($vars as $k => $v) {
        $texto = str_replace('{' . $k . '}', (string) $v, $texto);
    }
    return $texto;
}

/** Texto de um campo traduzível do banco (ex.: descricao_pt / descricao_en). */
function traduzido(array $registro, string $campo): string
{
    return $registro[$campo . '_' . idioma()] ?: $registro[$campo . '_pt'];
}

function dinheiro(float|string|null $valor): string
{
    $valor = (float) $valor;
    return idioma() === 'en'
        ? 'R$' . number_format($valor, 2, '.', ',')
        : 'R$ ' . number_format($valor, 2, ',', '.');
}

function numero(float|string $valor, int $casas = 1): string
{
    return idioma() === 'en'
        ? number_format((float) $valor, $casas, '.', ',')
        : number_format((float) $valor, $casas, ',', '.');
}

/** Data formatada no idioma atual. $estilo: 'curta' (12 dez) ou 'longa' (12 de dezembro de 2026). */
function data(string $data, string $estilo = 'curta'): string
{
    $ts  = strtotime($data);
    $dia = date('j', $ts);
    $mes = t('mes.' . date('n', $ts));
    $ano = date('Y', $ts);
    if ($estilo === 'curta') {
        $mes3 = mb_substr($mes, 0, 3);
        return idioma() === 'en' ? "$mes3 $dia" : "$dia $mes3";
    }
    return match (idioma()) {
        'en'    => "$mes $dia, $ano",
        'es'    => "$dia de $mes de $ano",
        default => "$dia de $mes de $ano",
    };
}

// =====================================================================
// HTML e navegação
// =====================================================================

/** Escapa texto para o HTML (protege contra XSS). */
function e(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** URL a partir da raiz do site: url('hotel.php', ['id' => 3]). */
function url(string $caminho = '', array $params = []): string
{
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    return BASE . '/' . ltrim($caminho, '/') . ($params ? '?' . http_build_query($params) : '');
}

function asset(string $caminho): string
{
    $arquivo = RAIZ . '/' . $caminho;
    $versao  = is_file($arquivo) ? filemtime($arquivo) : 0; // evita cache antigo do CSS/JS
    return url($caminho) . ($versao ? "?v=$versao" : '');
}

/** Ícone Lucide do sprite local. */
function icone(string $nome, string $classe = ''): string
{
    return '<svg class="icone ' . e($classe) . '" aria-hidden="true"><use href="' . url('assets/img/icones.svg') . '#' . e($nome) . '"/></svg>';
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

/** Volta para a página anterior do próprio site (ou para a inicial). */
function voltar(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $mesmoSite = $ref && parse_url($ref, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '');
    redirecionar($mesmoSite ? $ref : url());
}

function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function post(string $campo, string $padrao = ''): string
{
    return trim((string) ($_POST[$campo] ?? $padrao));
}

function get(string $campo, string $padrao = ''): string
{
    return trim((string) ($_GET[$campo] ?? $padrao));
}

// =====================================================================
// Segurança: CSRF
// =====================================================================

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

function exigir_csrf(): void
{
    if (!hash_equals(csrf(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        flash('erro', t('erro.sessao_expirada'));
        voltar();
    }
}

function eh_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

// =====================================================================
// Usuários
// =====================================================================

function usuario(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid'])
            ? linha('SELECT id, nome, email, cpf, telefone, idioma FROM usuarios WHERE id = ?', [$_SESSION['uid']])
            : null;
    }
    return $u;
}

function exigir_login(): array
{
    $u = usuario();
    if (!$u) {
        $_SESSION['voltar_para'] = $_SERVER['REQUEST_URI'];
        flash('info', t('auth.precisa_login'));
        redirecionar(url('entrar.php'));
    }
    return $u;
}

function entrar_como(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    // aplica o idioma preferido do usuário
    $lang = valor('SELECT idioma FROM usuarios WHERE id = ?', [$id]);
    setcookie('idioma', (string) $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
}

/** Primeiro nome, para "Olá, Ana". */
function primeiro_nome(string $nome): string
{
    return explode(' ', trim($nome))[0];
}

function iniciais(string $nome): string
{
    $partes = preg_split('/\s+/', trim($nome));
    return mb_strtoupper(mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : ''));
}

function cpf_valido(string $cpf): bool
{
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) $soma += (int) $cpf[$i] * (($t + 1) - $i);
        if ((int) $cpf[$t] !== ((10 * $soma) % 11) % 10) return false;
    }
    return true;
}

function formatar_cpf(string $cpf): string
{
    return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', preg_replace('/\D/', '', $cpf));
}

/** Regras de senha: mínimo 8 caracteres, com letra e número. */
function senha_fraca(string $senha): bool
{
    return strlen($senha) < 8 || !preg_match('/[A-Za-z]/', $senha) || !preg_match('/\d/', $senha);
}

// =====================================================================
// E-mail (caixa de saída de demonstração)
// =====================================================================

/** "Envia" um e-mail gravando-o na caixa de saída (tabela emails). */
function enviar_email(string $para, string $assunto, string $corpoHtml): void
{
    sql('INSERT INTO emails (para, assunto, corpo_html) VALUES (?, ?, ?)', [$para, $assunto, $corpoHtml]);
}

/** Corpo padrão dos e-mails do Hotelex. */
function email_modelo(string $titulo, string $conteudoHtml, ?string $botaoTexto = null, ?string $botaoUrl = null): string
{
    $botao = $botaoTexto
        ? '<p style="margin:28px 0"><a href="' . e($botaoUrl) . '" style="background:#C4572A;color:#fff;padding:12px 28px;border-radius:999px;text-decoration:none;font-weight:500">' . e($botaoTexto) . '</a></p>'
        : '';
    return '<div style="font-family:Inter,Arial,sans-serif;color:#2C1810;max-width:520px">'
         . '<p style="font-family:Georgia,serif;font-size:22px;letter-spacing:.2em;margin:0 0 24px">HOTELEX</p>'
         . '<h1 style="font-family:Georgia,serif;font-weight:400;font-size:26px">' . e($titulo) . '</h1>'
         . $conteudoHtml . $botao
         . '<p style="color:#8a7a6a;font-size:12px;margin-top:32px">' . e(t('email.rodape')) . '</p></div>';
}

/** URL absoluta (para links dentro de e-mails). */
function url_absoluta(string $caminho, array $params = []): string
{
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $proto . '://' . $_SERVER['HTTP_HOST'] . url($caminho, $params);
}

// =====================================================================
// Hotéis, quartos e reservas
// =====================================================================

/** Consulta base dos cards de hotel (foto de capa, nota, menor preço). */
function sql_cards(): string
{
    $uid = (int) ($_SESSION['uid'] ?? 0);
    return "SELECT h.id, h.nome, h.cidade, h.estado, h.descricao_pt, h.descricao_en, h.descricao_es,
                   n.nota_media, n.total_avaliacoes,
                   (SELECT MIN(q.preco_noite) FROM quartos q WHERE q.hotel_id = h.id) AS preco_min,
                   (SELECT f.caminho FROM fotos f WHERE f.hotel_id = h.id ORDER BY f.ordem, f.id LIMIT 1) AS capa,
                   EXISTS(SELECT 1 FROM favoritos fv WHERE fv.hotel_id = h.id AND fv.usuario_id = $uid) AS favorito
              FROM hoteis h
              JOIN hoteis_notas n ON n.hotel_id = h.id
             WHERE h.ativo = 1";
}

function noites(string $checkin, string $checkout): int
{
    return (int) (new DateTime($checkin))->diff(new DateTime($checkout))->format('%r%a');
}

/** Quantas unidades de um tipo de quarto estão livres no período. */
function quartos_livres(int $quartoId, string $checkin, string $checkout, ?int $ignorarReserva = null): int
{
    $total = (int) valor('SELECT quantidade FROM quartos WHERE id = ?', [$quartoId]);
    $ocupados = (int) valor(
        "SELECT COALESCE(SUM(qtd_quartos), 0) FROM reservas
          WHERE quarto_id = ? AND status = 'confirmada'
            AND checkin < ? AND checkout > ? AND id <> ?",
        [$quartoId, $checkout, $checkin, $ignorarReserva ?? 0]
    );
    return max(0, $total - $ocupados);
}

/** Valida datas de reserva. Retorna a chave do erro ou null. */
function erro_datas(string $checkin, string $checkout): ?string
{
    $in  = DateTime::createFromFormat('!Y-m-d', $checkin);
    $out = DateTime::createFromFormat('!Y-m-d', $checkout);
    if (!$in || !$out)                    return 'reserva.erro_datas';
    if ($checkin < date('Y-m-d'))         return 'reserva.erro_passado';
    if ($out <= $in)                      return 'reserva.erro_ordem';
    if (noites($checkin, $checkout) > 30) return 'reserva.erro_longa';
    return null;
}

function codigo_reserva(): string
{
    $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sem 0/O e 1/I para não confundir
    do {
        $codigo = 'HX';
        for ($i = 0; $i < 6; $i++) $codigo .= $letras[random_int(0, strlen($letras) - 1)];
    } while (valor('SELECT 1 FROM reservas WHERE codigo = ?', [$codigo]));
    return $codigo;
}

/** Estrelas (0-5) em ícones. */
function estrelas(float|string|null $nota): string
{
    $nota = (float) $nota;
    $html = '<span class="estrelas" aria-label="' . e(t('nota.aria', ['nota' => numero($nota)])) . '">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= icone('star', $i <= round($nota) ? 'cheia' : 'vazia');
    }
    return $html . '</span>';
}

function eh_dono(int $hotelId, int $usuarioId): bool
{
    return (bool) valor('SELECT 1 FROM hoteis WHERE id = ? AND dono_id = ?', [$hotelId, $usuarioId]);
}
