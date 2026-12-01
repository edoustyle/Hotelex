<?php
/** Tabela de reservas recebidas (usada no painel e na lista completa). Espera $recentes. */
if (count(get_included_files()) === 1) exit; // não abrir direto
$hoje = date('Y-m-d');
?>
<?php if (!$recentes): ?>
    <div class="vazio"><?= icone('calendar') ?><p><?= e(t('painel.sem_reservas')) ?></p></div>
<?php else: ?>
    <div class="tabela-envolve">
        <table class="tabela">
            <thead>
                <tr>
                    <th><?= e(t('checkout.codigo')) ?></th>
                    <th><?= e(t('checkout.hospede')) ?></th>
                    <th><?= e(t('painel.hotel_quarto')) ?></th>
                    <th><?= e(t('painel.periodo')) ?></th>
                    <th><?= e(t('reserva.total')) ?></th>
                    <th><?= e(t('painel.status')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentes as $r):
                    $st = $r['status'] === 'cancelada' ? 'canceladas' : ($r['checkout'] > $hoje ? 'proximas' : 'passadas'); ?>
                    <tr>
                        <td><strong><?= e($r['codigo']) ?></strong></td>
                        <td><?= e($r['hospede']) ?></td>
                        <td><?= e($r['hotel']) ?><small><?= e($r['quarto']) ?></small></td>
                        <td><?= data($r['checkin']) ?> → <?= data($r['checkout']) ?></td>
                        <td><?= dinheiro($r['total']) ?></td>
                        <td><span class="selo <?= $st === 'proximas' ? 'selo--verde' : ($st === 'canceladas' ? 'selo--vermelho' : 'selo--neutro') ?>"><?= e(t("reservas.status_$st")) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
