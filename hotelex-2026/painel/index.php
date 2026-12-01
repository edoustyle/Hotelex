<?php
require __DIR__ . '/../includes/app.php';
$u = exigir_login();

$hoteis = linhas("SELECT h.id, h.nome, h.cidade, h.estado, h.ativo, n.nota_media, n.total_avaliacoes,
                         (SELECT caminho FROM fotos f WHERE f.hotel_id = h.id ORDER BY ordem, id LIMIT 1) AS capa,
                         (SELECT COUNT(*) FROM reservas r JOIN quartos q ON q.id = r.quarto_id
                           WHERE q.hotel_id = h.id AND r.status = 'confirmada' AND r.checkout > CURDATE()) AS proximas
                    FROM hoteis h JOIN hoteis_notas n ON n.hotel_id = h.id
                   WHERE h.dono_id = ? ORDER BY h.nome", [$u['id']]);

if (!$hoteis) {
    flash('info', t('painel.sem_hoteis'));
    redirecionar(url('anunciar.php'));
}

// Indicadores dos últimos 30 dias + próximas reservas
$kpi = linha("SELECT
    COALESCE(SUM(CASE WHEN r.status = 'confirmada' AND r.criado_em >= NOW() - INTERVAL 30 DAY THEN r.total END), 0) AS receita30,
    COUNT(CASE WHEN r.status = 'confirmada' AND r.checkout > CURDATE() THEN 1 END)                                     AS futuras,
    COUNT(CASE WHEN r.status = 'cancelada' THEN 1 END)                                                                  AS canceladas,
    COALESCE(SUM(CASE WHEN r.status = 'confirmada' THEN r.total END), 0)                                                AS receita_total
  FROM reservas r JOIN quartos q ON q.id = r.quarto_id JOIN hoteis h ON h.id = q.hotel_id WHERE h.dono_id = ?", [$u['id']]);
$notaGeral = valor('SELECT ROUND(AVG(a.nota), 1) FROM avaliacoes a JOIN hoteis h ON h.id = a.hotel_id WHERE h.dono_id = ?', [$u['id']]);

// Ocupação dos próximos 30 dias = noites reservadas / noites disponíveis
$capacidade = (int) valor('SELECT COALESCE(SUM(q.quantidade), 0) FROM quartos q JOIN hoteis h ON h.id = q.hotel_id WHERE h.dono_id = ?', [$u['id']]) * 30;
$ocupadas = (int) valor("SELECT COALESCE(SUM(r.qtd_quartos * DATEDIFF(LEAST(r.checkout, CURDATE() + INTERVAL 30 DAY), GREATEST(r.checkin, CURDATE()))), 0)
                           FROM reservas r JOIN quartos q ON q.id = r.quarto_id JOIN hoteis h ON h.id = q.hotel_id
                          WHERE h.dono_id = ? AND r.status = 'confirmada' AND r.checkout > CURDATE() AND r.checkin < CURDATE() + INTERVAL 30 DAY", [$u['id']]);
$ocupacao = $capacidade ? round($ocupadas / $capacidade * 100, 1) : 0;

$recentes = linhas("SELECT r.codigo, r.checkin, r.checkout, r.total, r.status, u.nome AS hospede, h.nome AS hotel, q.nome AS quarto
                      FROM reservas r JOIN quartos q ON q.id = r.quarto_id JOIN hoteis h ON h.id = q.hotel_id JOIN usuarios u ON u.id = r.usuario_id
                     WHERE h.dono_id = ? ORDER BY r.criado_em DESC, r.id DESC LIMIT 5", [$u['id']]);

$titulo = t('painel.titulo');
$pagina = 'painel';
$abaAtual = 'visao';
require __DIR__ . '/../includes/cabecalho.php';
?>
<section class="pagina container">
    <header class="pagina__cabeca">
        <span class="rotulo"><?= e(t('painel.titulo')) ?></span>
        <h1 class="titulo"><?= t('painel.h1', ['nome' => e(primeiro_nome($u['nome']))]) ?></h1>
    </header>
    <?php require __DIR__ . '/../includes/abas-painel.php'; ?>

    <div class="kpis">
        <div class="kpi"><?= icone('banknote') ?><strong><?= dinheiro($kpi['receita30']) ?></strong><span><?= e(t('painel.receita30')) ?></span></div>
        <div class="kpi"><?= icone('calendar-check') ?><strong><?= (int) $kpi['futuras'] ?></strong><span><?= e(t('painel.futuras')) ?></span></div>
        <div class="kpi"><?= icone('trending-up') ?><strong><?= numero($ocupacao) ?>%</strong><span><?= e(t('painel.ocupacao')) ?></span></div>
        <div class="kpi"><?= icone('star') ?><strong><?= $notaGeral ? numero($notaGeral) : '—' ?></strong><span><?= e(t('painel.nota')) ?></span></div>
    </div>

    <div class="secao__cabeca" style="margin-bottom:16px">
        <h2 class="subtitulo" style="margin:0"><?= e(t('painel.meus_hoteis')) ?></h2>
        <a href="<?= url('painel/hotel.php') ?>" class="botao botao--escuro botao--p"><?= icone('plus') ?> <?= e(t('painel.novo_hotel')) ?></a>
    </div>
    <div class="lista-hoteis-painel">
        <?php foreach ($hoteis as $h): ?>
            <article class="hotel-painel">
                <img src="<?= e(url($h['capa'] ?: 'assets/img/slide_1.jpg')) ?>" alt="">
                <div>
                    <h3><?= e($h['nome']) ?></h3>
                    <p><?= icone('map-pin') ?> <?= e($h['cidade']) ?> - <?= e($h['estado']) ?>
                       · <?= icone('star') ?> <?= $h['total_avaliacoes'] ? numero($h['nota_media']) . ' (' . (int) $h['total_avaliacoes'] . ')' : e(t('hotel.novo')) ?>
                       · <?= e(t($h['proximas'] == 1 ? 'painel.n_proximas_1' : 'painel.n_proximas', ['n' => $h['proximas']])) ?></p>
                    <?php if (!$h['ativo']): ?><span class="selo selo--neutro" style="margin-top:6px"><?= e(t('painel.inativo')) ?></span><?php endif; ?>
                </div>
                <div class="form__acoes">
                    <a href="<?= url('hotel.php', ['id' => $h['id']]) ?>" class="botao botao--contorno botao--p"><?= icone('eye') ?> <?= e(t('painel.ver')) ?></a>
                    <a href="<?= url('painel/hotel.php', ['id' => $h['id']]) ?>" class="botao botao--escuro botao--p"><?= icone('pencil') ?> <?= e(t('painel.editar')) ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="secao__cabeca" style="margin:48px 0 16px">
        <h2 class="subtitulo" style="margin:0"><?= e(t('painel.ultimas')) ?></h2>
        <a href="<?= url('painel/reservas.php') ?>" class="link-seta"><?= e(t('home.ver_todos')) ?> <?= icone('arrow-right') ?></a>
    </div>
    <?php require __DIR__ . '/tabela-reservas.php'; ?>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>
