<?php
require __DIR__ . '/includes/funcoes.php';
exigir_login();

const UFS = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
const TIPOS_FOTO = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

$erros = [];
$d = [
    'nome' => '', 'cnpj' => '', 'email' => '', 'endereco' => '', 'cidade' => '', 'uf' => '',
    'telefone' => '', 'site' => '', 'preco' => '', 'descricao' => '', 'politicas' => '', 'max_camas' => '',
    'como_hotel' => [], 'como_quarto' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    foreach ($d as $campo => $padrao) {
        $d[$campo] = is_array($padrao) ? (array) ($_POST[$campo] ?? []) : trim($_POST[$campo] ?? '');
    }
    $cnpj     = preg_replace('/\D/', '', $d['cnpj']);
    $telefone = preg_replace('/\D/', '', $d['telefone']);
    $preco    = (float) str_replace(',', '.', $d['preco']);

    // ---- Validação ---------------------------------------------------
    if (mb_strlen($d['nome']) < 2)                         $erros[] = 'Informe o nome do hotel.';
    if (strlen($cnpj) !== 14)                              $erros[] = 'O CNPJ precisa ter 14 números.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL))   $erros[] = 'Email da empresa inválido.';
    if ($d['endereco'] === '' || $d['cidade'] === '')      $erros[] = 'Informe endereço e cidade.';
    if (!in_array($d['uf'], UFS, true))                    $erros[] = 'Selecione o estado (UF).';
    if (strlen($telefone) < 10 || strlen($telefone) > 11)  $erros[] = 'Telefone inválido (DDD + número).';
    if ($d['site'] !== '' && !filter_var($d['site'], FILTER_VALIDATE_URL)) $erros[] = 'O site precisa começar com http:// ou https://';
    if ($preco <= 0)                                       $erros[] = 'Informe o valor da diária.';
    if (!in_array($d['max_camas'], ['1','2','3','4','5'], true)) $erros[] = 'Selecione o número máximo de camas.';

    // ---- Fotos -------------------------------------------------------
    $fotos = [];
    $arquivos = $_FILES['fotos'] ?? null;
    if ($arquivos && is_array($arquivos['name'])) {
        foreach ($arquivos['name'] as $i => $nomeOriginal) {
            if ($arquivos['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $tmp  = $arquivos['tmp_name'][$i];
            $info = $arquivos['error'][$i] === UPLOAD_ERR_OK ? @getimagesize($tmp) : false;
            if (!$info || !isset(TIPOS_FOTO[$info[2]])) {
                $erros[] = "O arquivo \"$nomeOriginal\" não é uma imagem JPG, PNG ou WEBP.";
            } elseif ($arquivos['size'][$i] > TAMANHO_MAX_FOTO) {
                $erros[] = "A foto \"$nomeOriginal\" passa de 5 MB.";
            } else {
                $fotos[] = ['tmp' => $tmp, 'nome' => $nomeOriginal, 'ext' => TIPOS_FOTO[$info[2]]];
            }
        }
    }
    if (!$fotos) $erros[] = 'Envie pelo menos uma foto para a divulgação.';

    if (!$erros && buscar_um('SELECT 1 FROM hotel WHERE cnpj = ?', [$cnpj])) {
        $erros[] = 'Já existe um hotel cadastrado com este CNPJ.';
    }

    // ---- Gravação (tudo ou nada) ------------------------------------
    if (!$erros) {
        db()->begin_transaction();
        try {
            consulta(
                'INSERT INTO hotel (nome_empresa, cnpj, endereco, telefone, email, sitex, descricao, politicas, max_quartos, preco_base)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$d['nome'], $cnpj, "{$d['endereco']} - {$d['cidade']}, {$d['uf']}", $telefone, $d['email'],
                 $d['site'] ?: null, $d['descricao'], $d['politicas'], $d['max_camas'], $preco]
            );

            // Uma coluna por comodidade: 1 se marcada, 0 se não
            foreach (['comodidades_hotel' => [COMODIDADES_HOTEL, $d['como_hotel']],
                      'comodidades_quarto' => [COMODIDADES_QUARTO, $d['como_quarto']]] as $tabela => [$lista, $marcadas]) {
                $colunas = array_keys($lista);
                $valores = array_map(fn($c) => in_array($c, $marcadas, true) ? 1 : 0, $colunas);
                consulta(
                    "INSERT INTO $tabela (cnpj_hotel, " . implode(', ', $colunas) . ')
                     VALUES (?' . str_repeat(', ?', count($colunas)) . ')',
                    [$cnpj, ...$valores]
                );
            }

            consulta('INSERT INTO avaliacao (cnpj_hotel, quantidade_avaliacao, numero_estrela) VALUES (?, 0, 0)', [$cnpj]);

            $pasta = __DIR__ . '/' . PASTA_UPLOADS;
            if (!is_dir($pasta)) mkdir($pasta, 0755, true);
            foreach ($fotos as $foto) {
                $arquivo = $cnpj . '_' . bin2hex(random_bytes(6)) . '.' . $foto['ext']; // nome gerado pelo sistema
                move_uploaded_file($foto['tmp'], "$pasta/$arquivo");
                consulta('INSERT INTO imagens_hotel (cnpj_hotel, nome_imagem, caminho) VALUES (?, ?, ?)',
                         [$cnpj, mb_substr($foto['nome'], 0, 255), PASTA_UPLOADS . "/$arquivo"]);
            }

            db()->commit();
            redirecionar('pagamento.php?cnpj=' . $cnpj);
        } catch (Throwable $ex) {
            db()->rollback();
            $erros[] = 'Não foi possível salvar o cadastro. Tente novamente.';
        }
    }
}

$titulo = 'Dados da parceria';
$layout = 'painel';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao--largo">
    <h1 class="titulo-display">Dados Cadastrais</h1>

    <?php if ($erros): ?>
        <div class="aviso aviso--erro" role="alert">
            <?php foreach ($erros as $erro): ?><div><?= e($erro) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="formulario formulario--duas-colunas" novalidate data-validar>
        <?= campo_csrf() ?>

        <div class="campo">
            <input type="text" id="nome" name="nome" placeholder=" " value="<?= e($d['nome']) ?>" required minlength="2">
            <label for="nome">Nome do hotel</label>
        </div>
        <div class="campo">
            <input type="text" id="cnpj" name="cnpj" placeholder=" " value="<?= e($d['cnpj']) ?>" required
                   inputmode="numeric" maxlength="18" data-mascara="cnpj" pattern="\d{2}\.\d{3}\.\d{3}/\d{4}-\d{2}">
            <label for="cnpj">CNPJ</label>
            <small class="campo__msg" data-msg="Digite os 14 números do CNPJ"></small>
        </div>
        <div class="campo">
            <input type="email" id="email" name="email" placeholder=" " value="<?= e($d['email']) ?>" required>
            <label for="email">Email da empresa</label>
            <small class="campo__msg" data-msg="Email inválido"></small>
        </div>
        <div class="campo">
            <input type="text" id="telefone" name="telefone" placeholder=" " value="<?= e($d['telefone']) ?>" required
                   inputmode="tel" maxlength="15" data-mascara="telefone" pattern="\(\d{2}\) \d{4,5}-\d{4}">
            <label for="telefone">Telefone</label>
            <small class="campo__msg" data-msg="Informe DDD + número"></small>
        </div>
        <div class="campo campo--inteiro">
            <input type="text" id="endereco" name="endereco" placeholder=" " value="<?= e($d['endereco']) ?>" required>
            <label for="endereco">Endereço (rua e número)</label>
        </div>
        <div class="campo">
            <input type="text" id="cidade" name="cidade" placeholder=" " value="<?= e($d['cidade']) ?>" required>
            <label for="cidade">Cidade</label>
        </div>
        <div class="campo campo--select">
            <select id="uf" name="uf" required>
                <option value="" disabled <?= $d['uf'] === '' ? 'selected' : '' ?>>Selecione</option>
                <?php foreach (UFS as $uf): ?>
                    <option <?= $d['uf'] === $uf ? 'selected' : '' ?>><?= $uf ?></option>
                <?php endforeach; ?>
            </select>
            <label for="uf">Estado (UF)</label>
        </div>
        <div class="campo">
            <input type="url" id="site" name="site" placeholder=" " value="<?= e($d['site']) ?>">
            <label for="site">Site oficial (opcional)</label>
            <small class="campo__msg" data-msg="Comece com https://"></small>
        </div>
        <div class="campo">
            <input type="number" id="preco" name="preco" placeholder=" " value="<?= e($d['preco']) ?>" required min="1" step="0.01">
            <label for="preco">Valor da diária (R$)</label>
        </div>

        <div class="campo campo--inteiro">
            <textarea id="descricao" name="descricao" rows="4" placeholder=" " maxlength="1000"><?= e($d['descricao']) ?></textarea>
            <label for="descricao">Descrição do hotel</label>
            <span class="dica" tabindex="0" data-dica="Descreva seu hotel mencionando a localidade."><i class="fa-solid fa-circle-info"></i></span>
        </div>
        <div class="campo campo--inteiro">
            <textarea id="politicas" name="politicas" rows="4" placeholder=" " maxlength="1000"><?= e($d['politicas']) ?></textarea>
            <label for="politicas">Políticas de reserva e cancelamento</label>
            <span class="dica" tabindex="0" data-dica="Detalhes sobre o procedimento de reserva e cancelamento."><i class="fa-solid fa-circle-info"></i></span>
        </div>

        <div class="campo campo--select">
            <select id="max_camas" name="max_camas" required>
                <option value="" disabled <?= $d['max_camas'] === '' ? 'selected' : '' ?>>Selecione</option>
                <?php for ($n = 1; $n <= 5; $n++): ?>
                    <option <?= $d['max_camas'] == $n ? 'selected' : '' ?>><?= $n ?></option>
                <?php endfor; ?>
            </select>
            <label for="max_camas">Nº máximo de camas por quarto</label>
        </div>

        <div class="upload">
            <span class="rotulo">Fotos para a divulgação</span>
            <label class="botao botao--pequeno">
                <i class="fa-solid fa-upload"></i> Fazer upload
                <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple class="so-leitor" data-upload>
            </label>
            <ul class="upload__lista" data-upload-lista></ul>
        </div>

        <fieldset class="chips campo--inteiro">
            <legend>Comodidades do hotel oferecidas</legend>
            <?php foreach (COMODIDADES_HOTEL as $coluna => [$rotulo, $icone]): ?>
                <label class="chip">
                    <input type="checkbox" name="como_hotel[]" value="<?= $coluna ?>" <?= in_array($coluna, $d['como_hotel'], true) ? 'checked' : '' ?>>
                    <span><i class="fa-solid <?= $icone ?>"></i> <?= e($rotulo) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <fieldset class="chips campo--inteiro">
            <legend>Comodidades de quarto oferecidas</legend>
            <?php foreach (COMODIDADES_QUARTO as $coluna => [$rotulo, $icone]): ?>
                <label class="chip">
                    <input type="checkbox" name="como_quarto[]" value="<?= $coluna ?>" <?= in_array($coluna, $d['como_quarto'], true) ? 'checked' : '' ?>>
                    <span><i class="fa-solid <?= $icone ?>"></i> <?= e($rotulo) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div class="campo--inteiro centro">
            <button type="submit" class="botao">Cadastrar</button>
        </div>
    </form>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
