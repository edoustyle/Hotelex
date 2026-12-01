<?php
require __DIR__ . '/includes/funcoes.php';

$beneficios = [
    ['Alcance Global', 'Atraia viajantes de todo o mundo, ampliando a visibilidade do seu hotel de forma significativa.'],
    ['Credibilidade Reconhecida', 'Ganhe automaticamente credibilidade ao fazer parte de uma plataforma confiável e bem reconhecida pelos usuários.'],
    ['Conexão com Viajantes Qualificados', 'Estabeleça conexões com viajantes ativamente procurando acomodações, expondo seu hotel a um público altamente qualificado.'],
    ['Análise Detalhada', 'Tenha acesso a análises detalhadas sobre o desempenho da sua listagem, compreendendo melhor a interação dos usuários com suas informações.'],
    ['Feedback Direto dos Hóspedes', 'Permita que os hóspedes compartilhem avaliações e experiências, contribuindo para a construção de uma reputação positiva e fornecendo feedback valioso.'],
];

$titulo = 'Anuncie sua propriedade';
$layout = 'auth';
require __DIR__ . '/includes/topo.php';
?>

<section class="cartao cartao--auth">
    <h1 class="titulo-display">Anuncie sua propriedade</h1>
    <h2 class="subtitulo-display">Plano de Parceria:</h2>

    <div class="plano">
        <h3 class="plano__nome">Plano</h3>
        <p class="plano__preco">R$ 2800 Anual em até 5x</p>
        <p class="plano__chamada">Com reservas consistentes, você ganha mais</p>
        <ul class="plano__lista">
            <?php foreach ($beneficios as [$titulo_b, $texto]): ?>
                <li><i class="fa-solid fa-check"></i><span><strong><?= e($titulo_b) ?>:</strong> <?= e($texto) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <a href="cadastrar-hotel.php" class="botao">Comece agora</a>
</section>

<?php require __DIR__ . '/includes/rodape.php'; ?>
