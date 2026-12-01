<?php
require __DIR__ . '/includes/funcoes.php';

$cnpj  = preg_replace('/\D/', '', $_GET['cnpj'] ?? '');
$hotel = buscar_um('
    SELECT h.*, COALESCE(a.quantidade_avaliacao, 0) AS avaliacoes, COALESCE(a.numero_estrela, 0) AS estrelas
      FROM hotel h LEFT JOIN avaliacao a ON a.cnpj_hotel = h.cnpj
     WHERE h.cnpj = ?', [$cnpj]);

if (!$hotel) {
    http_response_code(404);
    flash('erro', 'Hotel não encontrado.');
    redirecionar('index.php');
}

$fotos   = buscar_todos('SELECT caminho, nome_imagem FROM imagens_hotel WHERE cnpj_hotel = ? ORDER BY id_imagem', [$cnpj]);
$comHot  = buscar_um('SELECT * FROM comodidades_hotel  WHERE cnpj_hotel = ?', [$cnpj]) ?? [];
$comQto  = buscar_um('SELECT * FROM comodidades_quarto WHERE cnpj_hotel = ?', [$cnpj]) ?? [];
$maxCamas = max(1, (int) $hotel['max_quartos']);
$hoje     = date('Y-m-d');

// ---- Envio da reserva ----------------------------------------------------
$erros = [];
$r = ['checkin' => '', 'checkout' => '', 'camas' => '', 'tipo_cama' => '', 'acomodacao' => '', 'quartos' => '1', 'pagamento' => 'Crédito'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = exigir_login();
    verificar_csrf();
    foreach ($r as $campo => $padrao) {
        $r[$campo] = trim($_POST[$campo] ?? '');
    }

    $entrada = DateTime::createFromFormat('!Y-m-d', $r['checkin']);
    $saida   = DateTime::createFromFormat('!Y-m-d', $r['checkout']);

    if (!$entrada || $r['checkin'] < $hoje)                         $erros[] = 'Escolha uma data de check-in a partir de hoje.';
    if (!$saida || !$entrada || $saida <= $entrada)                 $erros[] = 'O check-out precisa ser depois do check-in.';
    if ((int) $r['camas'] < 1 || (int) $r['camas'] > $maxCamas)     $erros[] = 'Selecione o número de camas.';
    if (!in_array($r['tipo_cama'], ['Solteiro', 'Casal', 'Beliche'], true)) $erros[] = 'Selecione o tipo de cama.';
    if (!in_array($r['acomodacao'], ['Quarto', 'Suíte'], true))     $erros[] = 'Selecione o tipo de acomodação.';
    if ((int) $r['quartos'] < 1 || (int) $r['quartos'] > 7)         $erros[] = 'Selecione a quantidade de quartos.';
    if (!in_array($r['pagamento'], ['Crédito', 'Pix', 'Boleto'], true)) $erros[] = 'Selecione a forma de pagamento.';

    if (!$erros) {
        $noites = $entrada->diff($saida)->days;
        $total  = preco_diaria($hotel['preco_base'], (int) $r['camas'], $r['acomodacao'], $r['tipo_cama'], (int) $r['quartos']) * $noites;

        consulta(
            'INSERT INTO reserva (cpf_usuario, cnpj_hotel, checkin_reserva, checkout_reserva, quantidade_reserva,
                                  Numero_cama, tipo_cama, tipo_acomodacao, metodos_pagamento, preco_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$usuario['cpf'], $cnpj, $r['checkin'], $r['checkout'], $r['quartos'],
             $r['camas'], $r['tipo_cama'], $r['acomodacao'], $r['pagamento'], $total]
        );
        redirecionar('reserva.php?id=' . db()->insert_id);
    }
}

$logado = usuario_logado();
if (!$logado) {
    $_SESSION['voltar_para'] = $_SERVER['REQUEST_URI']; // depois do login volta para cá
}

$titulo = $hotel['nome_empresa'];
$layout = 'painel';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao--largo ficha">
    <div class="ficha__info">
        <h1 class="titulo-display titulo-display--esquerda"><?= e($hotel['nome_empresa']) ?></h1>
        <p class="ficha__endereco"><i class="fa-solid fa-location-dot"></i> <?= e($hotel['endereco']) ?></p>

        <div class="galeria" data-galeria>
            <img src="<?= e($fotos[0]['caminho'] ?? 'assets/images/slide_1.jpg') ?>" alt="<?= e($hotel['nome_empresa']) ?>" class="galeria__principal" data-galeria-principal>
            <?php if (count($fotos) > 1): ?>
                <div class="galeria__miniaturas">
                    <?php foreach ($fotos as $foto): ?>
                        <button type="button" data-galeria-foto="<?= e($foto['caminho']) ?>">
                            <img src="<?= e($foto['caminho']) ?>" alt="<?= e($foto['nome_imagem']) ?>">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($hotel['descricao']): ?>
            <p class="ficha__descricao"><?= nl2br(e($hotel['descricao'])) ?></p>
        <?php endif; ?>

        <hr>
        <h2 class="ficha__subtitulo">Comodidades oferecidas</h2>
        <ul class="lista-comodidades">
            <?php foreach (COMODIDADES_HOTEL as $coluna => [$rotulo, $icone]): if (!empty($comHot[$coluna])): ?>
                <li><i class="fa-solid <?= $icone ?>"></i> <?= e($rotulo) ?></li>
            <?php endif; endforeach; ?>
        </ul>

        <hr>
        <h2 class="ficha__subtitulo">Comodidades do quarto</h2>
        <ul class="lista-comodidades">
            <?php foreach (COMODIDADES_QUARTO as $coluna => [$rotulo, $icone]): if (!empty($comQto[$coluna])): ?>
                <li><i class="fa-solid <?= $icone ?>"></i> <?= e($rotulo) ?></li>
            <?php endif; endforeach; ?>
        </ul>

        <hr>
        <h2 class="ficha__subtitulo">Avaliação média dos hóspedes</h2>
        <div class="estrelas estrelas--grandes" aria-label="<?= (int) $hotel['estrelas'] ?> de 5 estrelas">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="fa-<?= $i <= $hotel['estrelas'] ? 'solid' : 'regular' ?> fa-star"></i>
            <?php endfor; ?>
            <small>(<?= (int) $hotel['avaliacoes'] ?> avaliações)</small>
        </div>

        <?php if ($hotel['politicas']): ?>
            <hr>
            <h2 class="ficha__subtitulo">Políticas de reserva e cancelamento</h2>
            <p><?= nl2br(e($hotel['politicas'])) ?></p>
        <?php endif; ?>
    </div>

    <form method="post" class="ficha__reserva painel-escuro" novalidate data-reserva
          data-base="<?= (float) $hotel['preco_base'] ?>"
          data-regras='<?= json_encode([PRECO_POR_CAMA, PRECO_SUITE, PRECO_CAMA_CASAL, PRECO_CAMA_BELICHE, PRECO_QUARTO_EXTRA]) ?>'>
        <?= campo_csrf() ?>
        <h2 class="painel-escuro__titulo">Dados para a reserva</h2>
        <p class="painel-escuro__texto"><?= dinheiro($hotel['preco_base']) ?> por diária</p>

        <?php if ($erros): ?>
            <div class="aviso aviso--erro" role="alert">
                <?php foreach ($erros as $erro): ?><div><?= e($erro) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="grade-campos">
            <label class="campo-escuro">
                <span><i class="fa-regular fa-calendar"></i> Check-in - Entrada</span>
                <input type="date" name="checkin" min="<?= $hoje ?>" value="<?= e($r['checkin']) ?>" required>
            </label>
            <label class="campo-escuro">
                <span><i class="fa-regular fa-calendar"></i> Check-out - Saída</span>
                <input type="date" name="checkout" min="<?= $hoje ?>" value="<?= e($r['checkout']) ?>" required>
            </label>
            <label class="campo-escuro">
                <span>Número de camas</span>
                <select name="camas" required>
                    <option value="" disabled <?= $r['camas'] === '' ? 'selected' : '' ?>>Selecione</option>
                    <?php for ($n = 1; $n <= $maxCamas; $n++): ?>
                        <option <?= $r['camas'] == $n ? 'selected' : '' ?>><?= $n ?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <label class="campo-escuro">
                <span>Tipo de cama</span>
                <select name="tipo_cama" required>
                    <option value="" disabled <?= $r['tipo_cama'] === '' ? 'selected' : '' ?>>Selecione</option>
                    <?php foreach (['Solteiro', 'Casal', 'Beliche'] as $t): ?>
                        <option <?= $r['tipo_cama'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo-escuro">
                <span>Tipo de acomodação</span>
                <select name="acomodacao" required>
                    <option value="" disabled <?= $r['acomodacao'] === '' ? 'selected' : '' ?>>Selecione</option>
                    <?php foreach (['Quarto', 'Suíte'] as $t): ?>
                        <option <?= $r['acomodacao'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="campo-escuro">
                <span>Quantidade de quartos</span>
                <select name="quartos" required>
                    <?php for ($n = 1; $n <= 7; $n++): ?>
                        <option <?= $r['quartos'] == $n ? 'selected' : '' ?>><?= $n ?></option>
                    <?php endfor; ?>
                </select>
            </label>
        </div>

        <h3 class="painel-escuro__titulo painel-escuro__titulo--menor">Métodos de pagamento</h3>
        <p class="painel-escuro__texto">Suas informações de pagamento estão seguras conosco.</p>
        <div class="opcoes-pagamento">
            <?php foreach (['Crédito' => 'fa-regular fa-credit-card', 'Pix' => 'fa-brands fa-pix icone-pix', 'Boleto' => 'fa-solid fa-barcode'] as $metodo => $icone): ?>
                <label class="opcao">
                    <input type="radio" name="pagamento" value="<?= $metodo ?>" <?= $r['pagamento'] === $metodo ? 'checked' : '' ?>>
                    <span><i class="<?= $icone ?>"></i> <?= $metodo ?><?= $metodo === 'Crédito' ? ' (em até 5x sem juros)' : '' ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <output class="preco-total" data-preco-total>Preencha os dados para ver o preço</output>

        <?php if ($logado): ?>
            <button type="submit" class="botao botao--claro">Reservar agora</button>
        <?php else: ?>
            <a href="login.php" class="botao botao--claro">Faça login para reservar</a>
        <?php endif; ?>
    </form>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
