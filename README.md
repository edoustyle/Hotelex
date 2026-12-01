# Hotelex

Sistema web de reservas de hotéis desenvolvido para a disciplina de Programação Web.
Hóspedes buscam hotéis, veem os detalhes e fazem reservas; donos de hotéis anunciam suas propriedades.

> **Reserve seu refúgio perfeito, onde cada estadia se torna uma experiência inesquecível!**

## Tecnologias

- **PHP 8** (sem frameworks) + **MySQL/MariaDB**
- **HTML5, CSS3** (Flexbox, Grid, variáveis CSS, layout responsivo *mobile-first*)
- **JavaScript** puro (sem jQuery)
- [Font Awesome Free](https://fontawesome.com) para os ícones
- Servidor local: **XAMPP**

## Como rodar

1. Instale o [XAMPP](https://www.apachefriends.org) e inicie **Apache** e **MySQL** no painel de controle.
2. Coloque esta pasta em `C:\xampp\htdocs\Hotelex`.
3. Crie o banco: abra <http://localhost/phpmyadmin>, vá em **Importar** e envie o arquivo
   [`hotelex/database/hotelex.sql`](hotelex/database/hotelex.sql).
   *(o script apaga e recria o banco `hotelex` com dados de demonstração)*
4. Acesse <http://localhost/Hotelex/>.

**Usuário de demonstração:** `demo@hotelex.com` / senha `hotelex123`

Para mudar usuário/senha do banco, edite [`hotelex/includes/config.php`](hotelex/includes/config.php).

## Funcionalidades

| Página | O que faz |
| --- | --- |
| `index.php` | Página inicial: busca por localidade, promoções, destinos e hotéis vindos do banco |
| `cadastro.php` / `login.php` | Cadastro (com validação de CPF) e login de hóspedes |
| `hotel.php?cnpj=…` | Ficha do hotel: fotos, comodidades, avaliação e formulário de reserva com preço em tempo real |
| `reserva.php` | Confirmação da reserva e lista "Minhas reservas" |
| `anuncie.php` → `cadastrar-hotel.php` → `pagamento.php` | Fluxo para anunciar um hotel: plano, dados cadastrais com upload de fotos e pagamento (simulado) |

### Cálculo do preço da reserva

```text
diária = preço base do hotel
       + R$ 10 por cama
       + R$ 50 se for suíte
       + R$ 20 se a cama for de casal / R$ 30 se for beliche
       + R$ 15 por quarto além do primeiro
total  = diária × número de noites
```

O valor aparece na tela via JavaScript, mas o total gravado no banco é **sempre recalculado no servidor**
(`preco_diaria()` em [`includes/funcoes.php`](hotelex/includes/funcoes.php)), para que ninguém altere o preço pelo navegador.

## Estrutura

```text
hotelex/
├── index.php, login.php, cadastro.php, sair.php
├── hotel.php, reserva.php
├── anuncie.php, cadastrar-hotel.php, pagamento.php
├── includes/
│   ├── config.php     # dados de acesso ao banco e regras de preço
│   ├── funcoes.php    # conexão, consultas seguras, sessão, validações
│   ├── topo.php       # <head> + cabeçalho (compartilhado por todas as páginas)
│   └── rodape.php     # rodapé + scripts
├── assets/
│   ├── css/style.css  # folha de estilo única e responsiva
│   ├── js/main.js     # slider, máscaras, validação, preço em tempo real
│   ├── images/
│   └── vendor/fontawesome/
├── database/
│   ├── hotelex.sql        # criação do banco + dados de demonstração
│   └── hotelex_banco.mwb  # modelo no MySQL Workbench
└── uploads/           # fotos enviadas pelos hotéis (não versionadas)
```

## Segurança

- **Senhas com hash** (`password_hash` / `password_verify`), nunca em texto puro.
- **Prepared statements** em todas as consultas → proteção contra *SQL injection*.
- **Escape de toda saída HTML** (`htmlspecialchars`) → proteção contra *XSS*.
- **Token CSRF** em todos os formulários.
- **Validação no servidor** de todos os campos (a validação em JavaScript é só para ajudar o usuário).
- Upload aceita só imagens reais (JPG/PNG/WEBP, até 5 MB), salvas com nome gerado pelo sistema.
- Páginas restritas exigem login; cada usuário vê apenas as próprias reservas.

## Histórico

- **2023** — versão original, feita na graduação.
- **2026** — renovação para o mestrado: layout responsivo (celular, tablet e desktop), código reorganizado
  com partes compartilhadas, correções de bugs, melhorias de segurança, banco de dados revisado
  e imagens otimizadas (de ~31 MB para ~1,5 MB).
