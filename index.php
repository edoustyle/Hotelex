<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotelex · escolha a versão</title>
    <link rel="icon" href="hotelex-2026/assets/img/logo_preto.png">
    <style>
        @font-face { font-family: 'Cormorant Garamond'; src: url(hotelex-2026/assets/fonts/cormorant.woff2) format('woff2'); font-weight: 300 700; }
        @font-face { font-family: 'Inter'; src: url(hotelex-2026/assets/fonts/inter.woff2) format('woff2'); font-weight: 100 900; }
        * { box-sizing: border-box; margin: 0; }
        body { min-height: 100vh; display: grid; place-items: center; padding: 48px 20px; background: #F5EDE0; color: #2C1810; font: 300 1rem/1.6 Inter, system-ui, sans-serif; }
        main { width: min(1100px, 100%); text-align: center; }
        .logo { width: 56px; margin: 0 auto 12px; }
        h1 { font: 300 clamp(2.4rem, 6vw, 4rem)/1.1 'Cormorant Garamond', Georgia, serif; letter-spacing: .16em; text-transform: uppercase; margin-right: -.16em; }
        p.sub { color: #5C4033; margin: 8px 0 40px; }
        .versoes { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; text-align: left; }
        a.versao { display: block; color: inherit; text-decoration: none; border-radius: 24px; overflow: hidden; background: rgba(255,255,255,.55); border: 1px solid rgba(212,168,83,.25); transition: transform .4s cubic-bezier(.33,1,.68,1), box-shadow .4s; }
        a.versao:hover, a.versao:focus-visible { transform: translateY(-4px); box-shadow: 0 24px 64px rgba(44,24,16,.14); outline: none; }
        a.versao img { display: block; width: 100%; aspect-ratio: 16 / 10; object-fit: cover; object-position: top; border-bottom: 1px solid rgba(212,168,83,.25); }
        .info { padding: 22px 26px 26px; }
        .ano { font-size: .72rem; font-weight: 500; letter-spacing: .14em; text-transform: uppercase; color: #C4572A; }
        h2 { font: 400 1.7rem/1.2 'Cormorant Garamond', Georgia, serif; margin: 6px 0 8px; }
        .info p { color: #5C4033; font-size: .92rem; }
        footer { margin-top: 40px; font-size: .8rem; color: #8A7563; }
    </style>
</head>
<body>
<main>
    <img src="hotelex-2026/assets/img/logo_preto.png" alt="" class="logo">
    <h1>Hotelex</h1>
    <p class="sub">Projeto de Programação Web · escolha a versão</p>

    <div class="versoes">
        <a href="hotelex/" class="versao">
            <img src="docs/versao-2023.jpg" alt="Página inicial da versão original do Hotelex">
            <div class="info">
                <span class="ano">2023 · Graduação</span>
                <h2>Versão original</h2>
                <p>O primeiro site, feito em grupo. Mantém o visual da época, agora responsivo, mais seguro e com os bugs corrigidos.</p>
            </div>
        </a>
        <a href="hotelex-2026/" class="versao">
            <img src="docs/versao-2026.jpg" alt="Página inicial da nova versão do Hotelex">
            <div class="info">
                <span class="ano">2026 · Mestrado</span>
                <h2>Nova versão</h2>
                <p>Redesenhada do zero: design system próprio, 3 idiomas, modo escuro, recuperação de senha, área do hóspede, favoritos, avaliações e painel do anunciante.</p>
            </div>
        </a>
    </div>

    <footer>Os dois sites rodam no mesmo XAMPP, cada um com o seu banco de dados (hotelex e hotelex2026).</footer>
</main>
</body>
</html>
