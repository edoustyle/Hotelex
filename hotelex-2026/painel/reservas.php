<?php
require __DIR__ . '/../includes/app.php';
$u = exigir_login();

$meus = linhas('SELECT id, nome FROM hoteis WHERE dono_id = ? ORDER BY nome', [$u['id']]);
if (!$meus) redirecionar(url('anunciar.php'));

$filtroHotel = (int) get('hotel');
$filtroStatus = in_array(get('status'), ['proximas', 'passadas', 'canceladas'], true) ? get('status') : '';

$sql = "SELECT r.codigo, r.checkin, r.checkout, r.total, r.status, u.nome AS hospede, h.nome AS hotel, q.nome AS quarto
          FROM reservas r JOIN quartos q ON q.id = r.quarto_id JOIN hoteis h ON h.id = q.hotel_id JOIN usuarios u ON u.id = r.usuario_id
         WHERE h.dono_id = ?";
$params = [$u['id']];
if ($filtroHotel) { $sql .= ' AND h.id = ?'; $params[] = $filtroHotel; }
$sql .= match ($filtroStatus) {
    'proximas'   => " AND r.status = 'confirmada' AND r.checkout > CURDATE()",
    'passadas'   => " AND r.status = 'confirmada' AND r.checkout <= CURDATE()",
    'canceladas' => " AND r.status = 'cancelada'",
    default      => '',
};
$recentes = linhas($sql . ' ORDER BY r.checkin DESC', $params);

$titulo = t('painel.reservas');
$pagina = 'painel';
$abaAtual = 'reservas';
require __DIR__ . '/../includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('painel.titulo')) ?></span>
        <h1 class="titulo"><?= t('painel.reservas_h1') ?></h1>
    </header>
    <?php require __DIR__ . '/../includes/abas-painel.php'; ?>

    <form method="get" class="form__acoes" style="margin-bottom:20px">
        <label class="so-leitor" for="f-hotel"><?= e(t('painel.filtrar_hotel')) ?></label>
        <select id="f-hotel" name="hotel" class="controle" style="width:auto" data-enviar-ao-mudar>
            <option value=""><?= e(t('painel.todos_hoteis')) ?></option>
            <?php foreach ($meus as $h): ?><option value="<?= $h['id'] ?>" <?= $filtroHotel === (int) $h['id'] ? 'selected' : '' ?>><?= e($h['nome']) ?></option><?php endforeach; ?>
        </select>
        <label class="so-leitor" for="f-status"><?= e(t('painel.status')) ?></label>
        <select id="f-status" name="status" class="controle" style="width:auto" data-enviar-ao-mudar>
            <option value=""><?= e(t('painel.todos_status')) ?></option>
            <?php foreach (['proximas', 'passadas', 'canceladas'] as $s): ?><option value="<?= $s ?>" <?= $filtroStatus === $s ? 'selected' : '' ?>><?= e(t("reservas.$s")) ?></option><?php endforeach; ?>
        </select>
        <noscript><button class="botao botao--contorno botao--p"><?= e(t('filtro.aplicar')) ?></button></noscript>
    </form>

    <?php require __DIR__ . '/tabela-reservas.php'; ?>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>
