<?php
require __DIR__ . '/includes/funcoes.php';
exigir_login();

$cnpj  = preg_replace('/\D/', '', $_GET['cnpj'] ?? '');
$hotel = buscar_um('SELECT nome_empresa FROM hotel WHERE cnpj = ?', [$cnpj]);
if (!$hotel) {
    redirecionar('anuncie.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    // Pagamento simulado: em um sistema real aqui entraria a integração com o gateway
    flash('sucesso', "Assinatura confirmada! O {$hotel['nome_empresa']} já está disponível para reservas.");
    redirecionar('hotel.php?cnpj=' . $cnpj);
}

$titulo = 'Pagamento';
$layout = 'painel';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao--medio">
    <h1 class="titulo-display">Anuncie sua propriedade</h1>
    <h2 class="subtitulo-display">Pagamento</h2>
    <p class="texto-centro">Plano de Parceria anual para <strong><?= e($hotel['nome_empresa']) ?></strong> — R$ 2800 em até 5x</p>

    <form method="post" class="painel-escuro">
        <?= campo_csrf() ?>
        <h3 class="painel-escuro__titulo">Métodos de pagamento</h3>
        <p class="painel-escuro__texto">Suas informações de pagamento estão seguras conosco.</p>

        <div class="opcoes-pagamento">
            <label class="opcao">
                <input type="radio" name="pagamento" value="Crédito" checked>
                <span><i class="fa-regular fa-credit-card"></i> Crédito (em até 5x sem juros)
                    <i class="fa-brands fa-cc-visa"></i> <i class="fa-brands fa-cc-mastercard"></i></span>
            </label>
            <label class="opcao">
                <input type="radio" name="pagamento" value="Pix">
                <span><i class="fa-brands fa-pix icone-pix"></i> Pix</span>
            </label>
            <label class="opcao">
                <input type="radio" name="pagamento" value="Boleto">
                <span><i class="fa-solid fa-barcode"></i> Boleto</span>
            </label>
        </div>

        <button type="submit" class="botao botao--claro">Assinar</button>
    </form>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
