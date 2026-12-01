</main>

<footer class="rodape noite">
    <div class="container">
        <div class="rodape__grade">
            <div class="rodape__col rodape__col--marca">
                <a href="<?= url() ?>" class="rodape__logo">
                    <img src="<?= url('assets/img/logo_branco.png') ?>" alt="">
                    <span>Hotelex</span>
                </a>
                <p><?= e(t('marca.slogan')) ?></p>
            </div>
            <div class="rodape__col">
                <h2><?= e(t('rodape.explorar')) ?></h2>
                <a href="<?= url('buscar.php') ?>"><?= e(t('nav.hoteis')) ?></a>
                <a href="<?= url() ?>#destinos"><?= e(t('nav.destinos')) ?></a>
                <a href="<?= url('buscar.php', ['ordem' => 'nota']) ?>"><?= e(t('rodape.mais_avaliados')) ?></a>
            </div>
            <div class="rodape__col">
                <h2><?= e(t('rodape.conta')) ?></h2>
                <a href="<?= url('conta/reservas.php') ?>"><?= e(t('conta.reservas')) ?></a>
                <a href="<?= url('conta/favoritos.php') ?>"><?= e(t('conta.favoritos')) ?></a>
                <a href="<?= url('anunciar.php') ?>"><?= e(t('nav.anuncie')) ?></a>
            </div>
            <div class="rodape__col">
                <h2><?= e(t('nav.idioma')) ?></h2>
                <?php foreach (IDIOMAS as $codigo => $nome): ?>
                    <a href="<?= url('idioma.php', ['lang' => $codigo, 'volta' => $_SERVER['REQUEST_URI']]) ?>" lang="<?= $codigo ?>"><?= e($nome) ?></a>
                <?php endforeach; ?>
                <?php if (MODO_DEMO): ?>
                    <a href="<?= url('caixa-de-saida.php') ?>" class="rodape__demo">
                        <?= icone('inbox') ?> <?= e(t('demo.caixa')) ?>
                        <?php if (!empty($naoLidos)): ?><span class="contador"><?= $naoLidos ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <p class="rodape__gigante" aria-hidden="true">Hotelex</p>

        <div class="rodape__base">
            <p>© <?= date('Y') ?> Hotelex · <?= e(t('rodape.academico')) ?></p>
            <div class="rodape__redes">
                <a href="#" aria-label="Instagram"><?= icone('instagram') ?></a>
                <a href="#" aria-label="Facebook"><?= icone('facebook') ?></a>
                <a href="#" aria-label="X"><?= icone('twitter') ?></a>
            </div>
        </div>
    </div>
</footer>

<script type="application/json" id="textos-js"><?= json_encode([
    'mostrarSenha' => t('form.mostrar_senha'), 'esconderSenha' => t('form.esconder_senha'),
    'forca' => [t('senha.forca0'), t('senha.forca1'), t('senha.forca2'), t('senha.forca3'), t('senha.forca4')],
    'forcaDica' => t('senha.regra'), 'senhasDiferentes' => t('senha.diferentes'),
    'obrigatorio' => t('form.obrigatorio'), 'invalido' => t('form.invalido'),
    'escolhaDatas' => t('reserva.escolha_datas'), 'noite' => t('card.noite'), 'noites' => t('reserva.noites'),
    'quartos' => t('reserva.quartos_min'), 'taxas' => t('reserva.taxas'), 'incluso' => t('reserva.incluso'),
    'total' => t('reserva.total'), 'confirmar' => t('acao.confirmar'), 'voltar' => t('acao.voltar'),
    'anterior' => t('acao.anterior'), 'proxima' => t('acao.proxima'), 'fechar' => t('acao.fechar'),
    'ate' => t('busca.ate'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<script src="<?= asset('assets/js/hotelex.js') ?>" defer></script>
</body>
</html>
