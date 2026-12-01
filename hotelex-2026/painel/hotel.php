<?php
/**
 * Criar (painel/hotel.php) ou editar (painel/hotel.php?id=N) um hotel.
 * Só o dono do hotel pode editar.
 */
require __DIR__ . '/../includes/app.php';
$u = exigir_login();

const UFS = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
const TIPOS_FOTO = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

$id    = (int) ($_GET['id'] ?? 0);
$hotel = $id ? linha('SELECT * FROM hoteis WHERE id = ? AND dono_id = ?', [$id, $u['id']]) : null;
if ($id && !$hotel) {
    flash('erro', t('painel.sem_permissao'));
    redirecionar(url('painel/'));
}
$novo = !$hotel;

$fotos   = $hotel ? linhas('SELECT id, caminho FROM fotos WHERE hotel_id = ? ORDER BY ordem, id', [$id]) : [];
$quartos = $hotel ? linhas('SELECT * FROM quartos WHERE hotel_id = ? ORDER BY preco_noite', [$id]) : [];
$comAtuais = $hotel ? array_map('intval', array_column(linhas('SELECT comodidade_id FROM hotel_comodidades WHERE hotel_id = ?', [$id]), 'comodidade_id')) : [];
$todasCom  = linhas('SELECT * FROM comodidades ORDER BY tipo, id');

$erros = [];
$d = $hotel ?? ['nome' => '', 'cnpj' => '', 'cidade' => '', 'estado' => '', 'endereco' => '', 'telefone' => '', 'email' => '', 'site' => '',
                'descricao_pt' => '', 'descricao_en' => '', 'descricao_es' => '', 'politicas' => '', 'checkin_hora' => '14:00', 'checkout_hora' => '12:00', 'ativo' => 1];

if (eh_post()) {
    exigir_csrf();
    foreach (array_keys($d) as $c) {
        if (isset($_POST[$c])) $d[$c] = trim((string) $_POST[$c]);
    }
    $d['ativo'] = isset($_POST['ativo']) ? 1 : 0;
    $cnpj = preg_replace('/\D/', '', $d['cnpj']);
    $comSel = array_map('intval', (array) ($_POST['comodidades'] ?? []));

    // ---- validação dos dados principais ------------------------------------
    if (mb_strlen($d['nome']) < 2)                          $erros['nome'] = t('form.obrigatorio');
    if ($novo && strlen($cnpj) !== 14)                      $erros['cnpj'] = t('erro.cnpj');
    elseif ($novo && valor('SELECT 1 FROM hoteis WHERE cnpj = ?', [$cnpj])) $erros['cnpj'] = t('erro.cnpj_existe');
    if ($d['cidade'] === '')                                $erros['cidade'] = t('form.obrigatorio');
    if (!in_array($d['estado'], UFS, true))                 $erros['estado'] = t('form.obrigatorio');
    if ($d['endereco'] === '')                              $erros['endereco'] = t('form.obrigatorio');
    if (!preg_match('/^\(\d{2}\) \d{4,5}-\d{4}$/', $d['telefone'])) $erros['telefone'] = t('erro.telefone');
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL))    $erros['email'] = t('erro.email');
    if ($d['site'] !== '' && !filter_var($d['site'], FILTER_VALIDATE_URL)) $erros['site'] = t('erro.site');
    if (mb_strlen($d['descricao_pt']) < 20)                 $erros['descricao_pt'] = t('erro.descricao');
    if (!preg_match('/^\d{2}:\d{2}/', $d['checkin_hora']) || !preg_match('/^\d{2}:\d{2}/', $d['checkout_hora'])) $erros['horas'] = t('form.invalido');

    // ---- quartos: existentes (editar/remover) + um novo ----------------------
    $quartosPost = (array) ($_POST['quartos'] ?? []);
    $quartosValidos = [];
    foreach ($quartosPost as $chave => $q) {
        $q = array_map(fn($v) => trim((string) $v), (array) $q);
        $ehNovo = $chave === 'novo';
        if ($ehNovo && ($q['nome'] ?? '') === '') continue;           // linha nova vazia: ignora
        if (!$ehNovo && !in_array((int) $chave, array_column($quartos, 'id'))) continue; // só quartos deste hotel
        if (!empty($q['remover'])) { $quartosValidos[$chave] = ['remover' => true]; continue; }
        if (($q['nome'] ?? '') === '' || ($q['camas'] ?? '') === '' || (int) ($q['capacidade'] ?? 0) < 1
            || (float) str_replace(',', '.', $q['preco'] ?? '0') <= 0 || (int) ($q['quantidade'] ?? 0) < 1) {
            $erros['quartos'] = t('erro.quarto');
            continue;
        }
        $quartosValidos[$chave] = [
            'nome' => mb_substr($q['nome'], 0, 80), 'camas' => mb_substr($q['camas'], 0, 80),
            'capacidade' => min(12, (int) $q['capacidade']), 'preco' => (float) str_replace(',', '.', $q['preco']),
            'quantidade' => min(500, (int) $q['quantidade']),
        ];
    }
    $restantes = count(array_filter($quartosValidos, fn($q) => empty($q['remover'])));
    if ($restantes === 0 && !isset($erros['quartos']))       $erros['quartos'] = t('erro.sem_quartos');

    // ---- fotos novas ---------------------------------------------------------
    $novasFotos = [];
    $up = $_FILES['fotos'] ?? null;
    if ($up && is_array($up['name'])) {
        foreach ($up['name'] as $i => $nome) {
            if ($up['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            $info = $up['error'][$i] === UPLOAD_ERR_OK ? @getimagesize($up['tmp_name'][$i]) : false;
            if (!$info || !isset(TIPOS_FOTO[$info[2]]))      $erros['fotos'] = t('erro.foto_tipo', ['arquivo' => $nome]);
            elseif ($up['size'][$i] > FOTO_TAMANHO_MAX)      $erros['fotos'] = t('erro.foto_tamanho', ['arquivo' => $nome]);
            else $novasFotos[] = ['tmp' => $up['tmp_name'][$i], 'ext' => TIPOS_FOTO[$info[2]]];
        }
    }
    $removerFotos = array_map('intval', (array) ($_POST['remover_foto'] ?? []));
    if (count($fotos) - count(array_intersect($removerFotos, array_column($fotos, 'id'))) + count($novasFotos) < 1) {
        $erros['fotos'] ??= t('erro.sem_fotos');
    }

    // ---- gravação (tudo ou nada) --------------------------------------------
    if (!$erros) {
        db()->begin_transaction();
        try {
            $campos = [$d['nome'], $d['cidade'], $d['estado'], $d['endereco'], $d['telefone'], $d['email'], $d['site'] ?: null,
                       $d['descricao_pt'], $d['descricao_en'] ?: null, $d['descricao_es'] ?: null, $d['politicas'] ?: null,
                       $d['checkin_hora'], $d['checkout_hora'], $d['ativo']];
            if ($novo) {
                sql('INSERT INTO hoteis (nome, cidade, estado, endereco, telefone, email, site, descricao_pt, descricao_en, descricao_es,
                                         politicas, checkin_hora, checkout_hora, ativo, dono_id, cnpj)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$campos, $u['id'], $cnpj]);
                $id = db()->insert_id;
            } else {
                sql('UPDATE hoteis SET nome = ?, cidade = ?, estado = ?, endereco = ?, telefone = ?, email = ?, site = ?, descricao_pt = ?,
                                       descricao_en = ?, descricao_es = ?, politicas = ?, checkin_hora = ?, checkout_hora = ?, ativo = ?
                      WHERE id = ? AND dono_id = ?', [...$campos, $id, $u['id']]);
            }

            sql('DELETE FROM hotel_comodidades WHERE hotel_id = ?', [$id]);
            foreach (array_intersect($comSel, array_map('intval', array_column($todasCom, 'id'))) as $cid) {
                sql('INSERT INTO hotel_comodidades (hotel_id, comodidade_id) VALUES (?, ?)', [$id, $cid]);
            }

            foreach ($quartosValidos as $chave => $q) {
                if (!empty($q['remover'])) {
                    if (valor('SELECT 1 FROM reservas WHERE quarto_id = ? LIMIT 1', [(int) $chave])) {
                        throw new DomainException(t('erro.quarto_com_reservas'));
                    }
                    sql('DELETE FROM quartos WHERE id = ? AND hotel_id = ?', [(int) $chave, $id]);
                } elseif ($chave === 'novo') {
                    sql('INSERT INTO quartos (hotel_id, nome, camas, capacidade, preco_noite, quantidade) VALUES (?, ?, ?, ?, ?, ?)',
                        [$id, $q['nome'], $q['camas'], $q['capacidade'], $q['preco'], $q['quantidade']]);
                } else {
                    sql('UPDATE quartos SET nome = ?, camas = ?, capacidade = ?, preco_noite = ?, quantidade = ? WHERE id = ? AND hotel_id = ?',
                        [$q['nome'], $q['camas'], $q['capacidade'], $q['preco'], $q['quantidade'], (int) $chave, $id]);
                }
            }

            foreach ($fotos as $f) {
                if (in_array((int) $f['id'], $removerFotos, true)) {
                    sql('DELETE FROM fotos WHERE id = ? AND hotel_id = ?', [$f['id'], $id]);
                    if (str_starts_with($f['caminho'], PASTA_UPLOADS . '/')) @unlink(RAIZ . '/' . $f['caminho']);
                }
            }
            $pasta = RAIZ . '/' . PASTA_UPLOADS;
            if (!is_dir($pasta)) mkdir($pasta, 0755, true);
            $ordem = (int) valor('SELECT COALESCE(MAX(ordem), -1) FROM fotos WHERE hotel_id = ?', [$id]);
            foreach ($novasFotos as $f) {
                $arquivo = 'hotel' . $id . '_' . bin2hex(random_bytes(6)) . '.' . $f['ext']; // nome gerado pelo sistema
                move_uploaded_file($f['tmp'], "$pasta/$arquivo");
                sql('INSERT INTO fotos (hotel_id, caminho, ordem) VALUES (?, ?, ?)', [$id, PASTA_UPLOADS . "/$arquivo", ++$ordem]);
            }

            db()->commit();
            flash('sucesso', t($novo ? 'painel.criado' : 'painel.salvo'));
            redirecionar(url('painel/hotel.php', ['id' => $id]));
        } catch (DomainException $ex) {
            db()->rollback();
            $erros['quartos'] = $ex->getMessage();
        } catch (Throwable $ex) {
            db()->rollback();
            $erros['geral'] = t('erro.salvar');
        }
    }
    $comAtuais = $comSel;
}

$titulo = $novo ? t('painel.novo_hotel') : $d['nome'];
$pagina = 'painel';
$abaAtual = $novo ? 'novo' : '';
require __DIR__ . '/../includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('painel.titulo')) ?></span>
        <h1 class="titulo"><?= $novo ? t('painel.novo_h1') : e($d['nome']) ?></h1>
        <?php if (!$novo): ?><p><a class="link" href="<?= url('hotel.php', ['id' => $id]) ?>"><?= icone('external-link') ?> <?= e(t('painel.ver_pagina')) ?></a></p><?php endif; ?>
    </header>
    <?php require __DIR__ . '/../includes/abas-painel.php'; ?>

    <?php if ($erros): ?>
        <div class="aviso aviso--erro" role="alert" style="margin-bottom:20px"><?= icone('circle-alert') ?><span><?= e($erros['geral'] ?? t('erro.corrija')) ?></span></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" data-validar>
        <?= campo_csrf() ?>

        <div class="secao-form">
            <h2><?= e(t('painel.sec_dados')) ?></h2>
            <p><?= e(t('painel.sec_dados_txt')) ?></p>
            <div class="form">
                <div class="form__linha">
                    <?= campo('nome', t('painel.nome_hotel'), ['valor' => $d['nome'], 'erro' => $erros['nome'] ?? null, 'attrs' => 'required minlength="2" maxlength="120"']) ?>
                    <?= campo('cnpj', 'CNPJ', ['valor' => $novo ? $d['cnpj'] : preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $d['cnpj']), 'erro' => $erros['cnpj'] ?? null,
                        'attrs' => $novo ? 'required data-mascara="cnpj" inputmode="numeric" pattern="\d{2}\.\d{3}\.\d{3}/\d{4}-\d{2}" placeholder="00.000.000/0000-00"' : 'disabled']) ?>
                </div>
                <?= campo('endereco', t('painel.endereco'), ['valor' => $d['endereco'], 'erro' => $erros['endereco'] ?? null, 'icone' => 'map-pin', 'attrs' => 'required maxlength="200"']) ?>
                <div class="form__linha">
                    <?= campo('cidade', t('painel.cidade'), ['valor' => $d['cidade'], 'erro' => $erros['cidade'] ?? null, 'attrs' => 'required maxlength="80"']) ?>
                    <div class="campo<?= isset($erros['estado']) ? ' campo--erro' : '' ?>">
                        <label for="campo-estado"><?= e(t('painel.estado')) ?></label>
                        <select id="campo-estado" name="estado" required>
                            <option value=""><?= e(t('form.selecione')) ?></option>
                            <?php foreach (UFS as $uf): ?><option <?= $d['estado'] === $uf ? 'selected' : '' ?>><?= $uf ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form__linha">
                    <?= campo('telefone', t('painel.telefone'), ['tipo' => 'tel', 'valor' => $d['telefone'], 'erro' => $erros['telefone'] ?? null, 'attrs' => 'required data-mascara="telefone" inputmode="tel"']) ?>
                    <?= campo('email', t('form.email'), ['tipo' => 'email', 'valor' => $d['email'], 'erro' => $erros['email'] ?? null, 'attrs' => 'required']) ?>
                </div>
                <div class="form__linha">
                    <?= campo('site', t('painel.site'), ['tipo' => 'url', 'valor' => $d['site'] ?? '', 'erro' => $erros['site'] ?? null, 'attrs' => 'placeholder="https://"']) ?>
                    <div class="form__linha">
                        <?= campo('checkin_hora', t('busca.checkin'), ['tipo' => 'time', 'valor' => substr((string) $d['checkin_hora'], 0, 5), 'attrs' => 'required']) ?>
                        <?= campo('checkout_hora', t('busca.checkout'), ['tipo' => 'time', 'valor' => substr((string) $d['checkout_hora'], 0, 5), 'attrs' => 'required']) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="secao-form">
            <h2><?= e(t('painel.sec_descricao')) ?></h2>
            <p><?= e(t('painel.sec_descricao_txt')) ?></p>
            <div data-abas-idioma>
                <div class="idioma-abas" role="tablist">
                    <?php foreach (IDIOMAS as $c => $nome): ?>
                        <button type="button" role="tab" aria-selected="<?= $c === 'pt' ? 'true' : 'false' ?>" aria-controls="desc-<?= $c ?>"><?= strtoupper($c) ?><?= $c === 'pt' ? ' *' : '' ?></button>
                    <?php endforeach; ?>
                </div>
                <?php foreach (IDIOMAS as $c => $nome): ?>
                    <div id="desc-<?= $c ?>" role="tabpanel" <?= $c !== 'pt' ? 'hidden' : '' ?>>
                        <?= campo("descricao_$c", t('painel.descricao_em', ['idioma' => $nome]), ['tipo' => 'textarea', 'valor' => $d["descricao_$c"] ?? '', 'erro' => $erros["descricao_$c"] ?? null,
                            'attrs' => ($c === 'pt' ? 'required minlength="20" ' : '') . 'maxlength="2000"']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top:16px"><?= campo('politicas', t('hotel.politicas'), ['tipo' => 'textarea', 'valor' => $d['politicas'] ?? '', 'attrs' => 'maxlength="1000" style="min-height:80px"']) ?></div>
        </div>

        <div class="secao-form">
            <h2><?= e(t('hotel.comodidades')) ?></h2>
            <p><?= e(t('painel.sec_comodidades_txt')) ?></p>
            <div class="chips">
                <?php foreach ($todasCom as $c): ?>
                    <label class="chip"><input type="checkbox" name="comodidades[]" value="<?= $c['id'] ?>" <?= in_array((int) $c['id'], $comAtuais, true) ? 'checked' : '' ?>><span><?= icone($c['icone']) ?> <?= e(t('comodidade.' . $c['chave'])) ?></span></label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="secao-form">
            <h2><?= e(t('painel.sec_fotos')) ?></h2>
            <p><?= e(t('painel.sec_fotos_txt')) ?></p>
            <?php if ($fotos): ?>
                <div class="fotos-editar" style="margin-bottom:16px">
                    <?php foreach ($fotos as $f): ?>
                        <figure>
                            <img src="<?= e(url($f['caminho'])) ?>" alt="">
                            <label><input type="checkbox" name="remover_foto[]" value="<?= $f['id'] ?>"> <?= icone('trash-2') ?> <?= e(t('acao.remover')) ?></label>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <label class="botao botao--contorno botao--p">
                <?= icone('upload') ?> <?= e(t('painel.adicionar_fotos')) ?>
                <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple class="so-leitor" data-previa="previa-fotos">
            </label>
            <div id="previa-fotos" class="fotos-editar" style="margin-top:12px"></div>
            <?php if (isset($erros['fotos'])): ?><small class="campo__erro"><?= e($erros['fotos']) ?></small><?php endif; ?>
        </div>

        <div class="secao-form">
            <h2><?= e(t('hotel.quartos')) ?></h2>
            <p><?= e(t('painel.sec_quartos_txt')) ?></p>
            <?php if (isset($erros['quartos'])): ?><div class="aviso aviso--erro" style="margin-bottom:12px"><?= icone('circle-alert') ?><span><?= e($erros['quartos']) ?></span></div><?php endif; ?>
            <?php foreach ([...$quartos, ['id' => 'novo', 'nome' => '', 'camas' => '', 'capacidade' => 2, 'preco_noite' => '', 'quantidade' => 1]] as $quarto):
                $k = $quarto['id']; $ehNovo = $k === 'novo'; ?>
                <div class="linha-quarto">
                    <div class="campo"><label for="q<?= $k ?>n"><?= e($ehNovo ? t('painel.novo_quarto') : t('painel.quarto_nome')) ?></label><input id="q<?= $k ?>n" name="quartos[<?= $k ?>][nome]" value="<?= e($_POST['quartos'][$k]['nome'] ?? $quarto['nome']) ?>" <?= $ehNovo ? 'placeholder="' . e(t('painel.ex_quarto')) . '"' : 'required' ?> maxlength="80"></div>
                    <div class="campo"><label for="q<?= $k ?>c"><?= e(t('painel.camas')) ?></label><input id="q<?= $k ?>c" name="quartos[<?= $k ?>][camas]" value="<?= e($_POST['quartos'][$k]['camas'] ?? $quarto['camas']) ?>" <?= $ehNovo ? 'placeholder="' . e(t('painel.ex_camas')) . '"' : 'required' ?> maxlength="80"></div>
                    <div class="campo"><label for="q<?= $k ?>p"><?= e(t('painel.capacidade')) ?></label><input id="q<?= $k ?>p" type="number" min="1" max="12" name="quartos[<?= $k ?>][capacidade]" value="<?= e($_POST['quartos'][$k]['capacidade'] ?? $quarto['capacidade']) ?>"></div>
                    <div class="campo"><label for="q<?= $k ?>v"><?= e(t('painel.preco_noite')) ?></label><input id="q<?= $k ?>v" type="number" min="1" step="0.01" name="quartos[<?= $k ?>][preco]" value="<?= e($_POST['quartos'][$k]['preco'] ?? $quarto['preco_noite']) ?>"></div>
                    <div class="campo"><label for="q<?= $k ?>q"><?= e(t('painel.unidades')) ?></label><input id="q<?= $k ?>q" type="number" min="1" max="500" name="quartos[<?= $k ?>][quantidade]" value="<?= e($_POST['quartos'][$k]['quantidade'] ?? $quarto['quantidade']) ?>"></div>
                    <?php if (!$ehNovo): ?>
                        <label class="check" style="padding-bottom:12px"><input type="checkbox" name="quartos[<?= $k ?>][remover]" value="1"> <?= icone('trash-2') ?></label>
                    <?php else: ?><span></span><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="secao-form">
            <label class="check"><input type="checkbox" name="ativo" value="1" <?= $d['ativo'] ? 'checked' : '' ?>> <?= e(t('painel.ativo_txt')) ?></label>
            <div class="form__acoes" style="margin-top:20px">
                <button type="submit" class="botao botao--acento"><?= icone('check') ?> <?= e(t($novo ? 'painel.publicar' : 'acao.salvar')) ?></button>
                <a href="<?= url('painel/') ?>" class="botao botao--contorno"><?= e(t('acao.cancelar')) ?></a>
            </div>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>
