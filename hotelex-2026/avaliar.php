<?php
/** Grava a avaliação de uma estadia (só o hóspede da reserva, depois do check-out, uma vez). */
require __DIR__ . '/includes/app.php';

$u = exigir_login();
if (!eh_post()) redirecionar(url());
exigir_csrf();

$reserva = linha("SELECT r.id, q.hotel_id FROM reservas r JOIN quartos q ON q.id = r.quarto_id
                   LEFT JOIN avaliacoes a ON a.reserva_id = r.id
                  WHERE r.id = ? AND r.usuario_id = ? AND r.status = 'confirmada'
                    AND r.checkout <= CURDATE() AND a.id IS NULL", [(int) post('reserva'), $u['id']]);
$nota = (int) post('nota');

if (!$reserva || $nota < 1 || $nota > 5) {
    flash('erro', t('avaliar.erro'));
    voltar();
}

sql('INSERT INTO avaliacoes (reserva_id, hotel_id, usuario_id, nota, comentario) VALUES (?, ?, ?, ?, ?)',
    [$reserva['id'], $reserva['hotel_id'], $u['id'], $nota, mb_substr(post('comentario'), 0, 1000)]);

flash('sucesso', t('avaliar.obrigado'));
redirecionar(url('hotel.php', ['id' => $reserva['hotel_id']]) . '#avaliacoes');
