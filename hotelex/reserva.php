<?php
/**
 * reserva.php?id=N  -> confirmação de uma reserva
 * reserva.php       -> lista de reservas do usuário logado
 */
require __DIR__ . '/includes/funcoes.php';
$usuario = exigir_login();

$sql = 'SELECT r.*, h.nome_empresa, h.endereco
          FROM reserva r JOIN hotel h ON h.cnpj = r.cnpj_hotel
         WHERE r.cpf_usuario = ?';                 // só as reservas do próprio usuário

$id = (int) ($_GET['id'] ?? 0);
if ($id) {
    $reservas = buscar_todos("$sql AND r.id_reserva = ?", [$usuario['cpf'], $id]);
    if (!$reservas) {
        redirecionar('reserva.php');
    }
} else {
    $reservas = buscar_todos("$sql ORDER BY r.criado_em DESC", [$usuario['cpf']]);
}

function data_br(string $data): string
{
    return date('d/m/Y', strtotime($data));
}

$titulo = $id ? 'Reserva confirmada' : 'Minhas reservas';
$layout = 'painel';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao--medio">
    <?php if ($id): ?>
        <div class="confirmacao">
            <i class="fa-solid fa-circle-check"></i>
            <h1 class="titulo-display">Reserva confirmada!</h1>
            <p>Enviamos os detalhes para <strong><?= e($usuario['email']) ?></strong>.</p>
        </div>
    <?php else: ?>
        <h1 class="titulo-display">Minhas reservas</h1>
        <?php if (!$reservas): ?>
            <p class="texto-centro">Você ainda não fez nenhuma reserva. <a href="index.php#hoteis">Encontre um hotel</a></p>
        <?php endif; ?>
    <?php endif; ?>

    <?php foreach ($reservas as $res):
        $noites = (new DateTime($res['checkin_reserva']))->diff(new DateTime($res['checkout_reserva']))->days; ?>
        <article class="painel-escuro resumo-reserva">
            <h2 class="painel-escuro__titulo"><?= e($res['nome_empresa']) ?></h2>
            <p class="painel-escuro__texto"><i class="fa-solid fa-location-dot"></i> <?= e($res['endereco']) ?></p>
            <dl>
                <dt>Check-in</dt>  <dd><?= data_br($res['checkin_reserva']) ?></dd>
                <dt>Check-out</dt> <dd><?= data_br($res['checkout_reserva']) ?> (<?= $noites ?> noite<?= $noites > 1 ? 's' : '' ?>)</dd>
                <dt>Acomodação</dt><dd><?= (int) $res['quantidade_reserva'] ?>× <?= e($res['tipo_acomodacao']) ?>, <?= (int) $res['Numero_cama'] ?> cama(s) de <?= e(mb_strtolower($res['tipo_cama'])) ?></dd>
                <dt>Pagamento</dt> <dd><?= e($res['metodos_pagamento']) ?></dd>
                <dt>Total</dt>     <dd class="resumo-reserva__total"><?= dinheiro($res['preco_total']) ?></dd>
            </dl>
        </article>
    <?php endforeach; ?>

    <div class="centro acoes">
        <a href="index.php" class="botao">Voltar ao início</a>
        <?php if ($id): ?><a href="reserva.php" class="botao botao--contorno">Minhas reservas</a><?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
