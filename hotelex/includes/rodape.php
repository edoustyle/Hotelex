<?php /* Fim de todas as páginas. Usa o mesmo $layout definido antes de topo.php. */ ?>

<?php if ($layout === 'site'): ?>
    <footer class="rodape">
        <div class="rodape__grade conteiner">
            <div class="rodape__marca">
                <img src="assets/images/logo_preto.png" alt="" class="rodape__logo">
                <span class="rodape__nome">Hotelex</span>
            </div>

            <ul class="rodape__lista">
                <li><a href="#">Atendimento</a></li>
                <li><a href="#">Quem somos</a></li>
                <li><a href="#">App Hotelex</a></li>
                <li><a href="#">Afiliados</a></li>
                <li><a href="#">Central de ajuda</a></li>
            </ul>
            <ul class="rodape__lista">
                <li><a href="#">Condições de uso</a></li>
                <li><a href="#">Informações legais</a></li>
                <li><a href="#">Preferências de cookies</a></li>
                <li><a href="#">Avisos de privacidade</a></li>
            </ul>

            <div class="rodape__extra">
                <label class="idioma">
                    <img src="https://img.icons8.com/color/48/brazil.png" alt="" class="idioma__bandeira" data-bandeira>
                    <select aria-label="Idioma" data-idioma>
                        <option value="brazil">Português-BR</option>
                        <option value="usa">English</option>
                        <option value="spain">Español</option>
                    </select>
                </label>
                <div class="redes">
                    <a href="#" aria-label="X (Twitter)"><i class="fa-brands fa-square-x-twitter"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fa-brands fa-square-instagram"></i></a>
                </div>
            </div>
        </div>
        <p class="rodape__copy">© <?= date('Y') ?> Hotelex · Projeto acadêmico de Programação Web</p>
    </footer>

<?php elseif ($layout === 'painel'): ?>
    </main>

<?php else: /* auth */ ?>
        </div>
        <aside class="auth__lado">
            <a href="index.php" class="auth__marca">Hotelex</a>
            <p class="auth__slogan">Reserve seu refúgio perfeito, onde cada estadia se torna uma experiência inesquecível!</p>

            <div class="slider" data-slider>
                <?php for ($i = 1; $i <= 4; $i++): ?>
                    <img src="assets/images/slide_<?= $i ?>.jpg" alt="Quarto de hotel <?= $i ?>" class="slider__foto<?= $i === 1 ? ' ativo' : '' ?>">
                <?php endfor; ?>
                <div class="slider__pontos">
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <button type="button" class="slider__ponto<?= $i === 0 ? ' ativo' : '' ?>" aria-label="Foto <?= $i + 1 ?>"></button>
                    <?php endfor; ?>
                </div>
            </div>

            <ul class="auth__links">
                <li><a href="#">Condições de uso</a></li>
                <li><a href="#">Preferências de cookies</a></li>
                <li><a href="#">Aviso de privacidade</a></li>
            </ul>
        </aside>
    </main>
<?php endif; ?>

    <script src="assets/js/main.js"></script>
</body>
</html>
