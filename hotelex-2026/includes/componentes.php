<?php
/** Pedaços de HTML reutilizados em várias páginas. */

/** Botão de favoritar (coração). Funciona sem JavaScript (form) e com JavaScript (sem recarregar). */
function botao_favorito(int $hotelId, bool $ativo, string $classe = ''): string
{
    return '<form action="' . url('favoritar.php') . '" method="post" class="favorito ' . e($classe) . '" data-favorito>'
         . campo_csrf()
         . '<input type="hidden" name="hotel" value="' . $hotelId . '">'
         . '<button type="submit" class="favorito__botao' . ($ativo ? ' ativo' : '') . '" aria-pressed="' . ($ativo ? 'true' : 'false') . '"'
         . ' aria-label="' . e(t($ativo ? 'favorito.remover' : 'favorito.adicionar')) . '"'
         . ' data-rotulo-on="' . e(t('favorito.remover')) . '" data-rotulo-off="' . e(t('favorito.adicionar')) . '">'
         . icone('heart') . '</button></form>';
}

/** Card de hotel usado na inicial, na busca e nos favoritos. */
function card_hotel(array $h, array $paramsBusca = []): string
{
    $link  = url('hotel.php', ['id' => $h['id']] + $paramsBusca);
    $nota  = $h['total_avaliacoes'] > 0
        ? '<span class="card__nota">' . icone('star', 'cheia') . ' ' . numero($h['nota_media']) . ' <small>(' . (int) $h['total_avaliacoes'] . ')</small></span>'
        : '<span class="card__nota card__nota--nova">' . e(t('hotel.novo')) . '</span>';
    $preco = isset($h['total_estadia'])
        ? '<strong>' . dinheiro($h['total_estadia']) . '</strong> <small>' . e(t('card.total_noites', ['n' => $h['noites']])) . '</small>'
        : '<small>' . e(t('card.a_partir')) . '</small> <strong>' . dinheiro($h['preco_min']) . '</strong> <small>/ ' . e(t('card.noite')) . '</small>';
    $descricao = mb_strimwidth(traduzido($h, 'descricao'), 0, 110, '…');

    return '<article class="card revelar-filho">'
         . '<a href="' . e($link) . '" class="card__foto">'
         . '<img src="' . e(url($h['capa'] ?: 'assets/img/slide_1.jpg')) . '" alt="" loading="lazy">'
         . '<span class="selo selo--vidro">' . icone('map-pin') . ' ' . e($h['cidade']) . ', ' . e($h['estado']) . '</span>'
         . '</a>'
         . botao_favorito((int) $h['id'], (bool) $h['favorito'], 'card__favorito')
         . '<div class="card__corpo">'
         . '<div class="card__topo"><h3 class="card__nome"><a href="' . e($link) . '">' . e($h['nome']) . '</a></h3>' . $nota . '</div>'
         . '<p class="card__texto">' . e($descricao) . '</p>'
         . '<p class="card__preco">' . $preco . '</p>'
         . '</div></article>';
}

/** Lado com foto das telas de login/cadastro. */
function auth_arte(string $foto, string $chaveCitacao): string
{
    return '<aside class="auth__arte"><img src="' . url($foto) . '" alt="">'
         . '<blockquote class="auth__citacao"><p>' . e(t($chaveCitacao)) . '</p><cite>Hotelex</cite></blockquote></aside>';
}

/** Lista de comodidades traduzidas com ícone. */
function lista_comodidades(array $comodidades): string
{
    $html = '<ul class="comodidades">';
    foreach ($comodidades as $c) {
        $html .= '<li>' . icone($c['icone']) . ' ' . e(t('comodidade.' . $c['chave'])) . '</li>';
    }
    return $html . '</ul>';
}

/** Campo de formulário com rótulo, ícone opcional e mensagem de erro. */
function campo(string $nome, string $rotulo, array $op = []): string
{
    $tipo   = $op['tipo'] ?? 'text';
    $valor  = $op['valor'] ?? ($tipo === 'password' ? '' : ($_POST[$nome] ?? ''));
    $erro   = $op['erro'] ?? null;
    $id     = $op['id'] ?? 'campo-' . $nome;
    $attrs  = $op['attrs'] ?? '';
    $ajuda  = isset($op['ajuda']) ? '<small class="campo__ajuda" id="' . $id . '-ajuda">' . e($op['ajuda']) . '</small>' : '';
    $icone  = isset($op['icone']) ? icone($op['icone'], 'campo__icone') : '';
    $olho   = $tipo === 'password'
        ? '<button type="button" class="campo__olho" data-ver-senha="' . $id . '" aria-label="' . e(t('form.mostrar_senha')) . '">' . icone('eye') . '</button>'
        : '';
    $controle = $tipo === 'textarea'
        ? '<textarea id="' . $id . '" name="' . e($nome) . '" ' . $attrs . '>' . e($valor) . '</textarea>'
        : '<input id="' . $id . '" type="' . e($tipo) . '" name="' . e($nome) . '" value="' . e($valor) . '" ' . $attrs
          . ($erro ? ' aria-invalid="true"' : '') . ($ajuda ? ' aria-describedby="' . $id . '-ajuda"' : '') . '>';

    return '<div class="campo' . ($icone ? ' campo--icone' : '') . ($erro ? ' campo--erro' : '') . '">'
         . '<label for="' . $id . '">' . e($rotulo) . '</label>'
         . '<div class="campo__controle">' . $icone . $controle . $olho . '</div>'
         . ($erro ? '<small class="campo__erro">' . e($erro) . '</small>' : '')
         . $ajuda . '</div>';
}
