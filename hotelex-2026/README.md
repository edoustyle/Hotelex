# Hotelex · versão 2026

Plataforma de reservas de hotéis pelo Brasil, redesenhada para o mestrado a partir do projeto original de 2023
(do qual mantém o nome e a logo).

## Funcionalidades

**Hóspede**
- Busca por destino, datas e número de hóspedes, com **disponibilidade real** dos quartos no período
- Filtros (preço máximo, nota, comodidades) e ordenação
- Página do hotel com galeria, comodidades, tipos de quarto e **preço em tempo real**
- Checkout com cartão, Pix ou boleto (pagamento simulado) e confirmação em formato de "ingresso"
- Minhas reservas: próximas, concluídas e canceladas, com **cancelamento**
- **Favoritos** (sem recarregar a página)
- **Avaliações**: só quem se hospedou avalia, uma vez por reserva, depois do check-out
- Perfil: editar dados, idioma preferido e **trocar senha** (exige a senha atual)
- **Esqueci minha senha**: link por e-mail com token de uso único que expira em 1 hora

**Anfitrião**
- Painel com receita dos últimos 30 dias, reservas futuras, ocupação e nota média
- Cadastro e edição de hotéis: dados, descrição em **3 idiomas**, comodidades, fotos e tipos de quarto
- Lista de reservas recebidas com filtros

**Para todos**
- **3 idiomas** (português, inglês e espanhol): interface, datas, moeda e e-mails
- **Modo claro e escuro**, salvo no navegador (respeita a preferência do sistema)
- Layout responsivo (de 320px a telas grandes) e acessível (navegação por teclado, `aria-*`, contraste)
- **Caixa de saída**: como o XAMPP não envia e-mails, as mensagens do sistema ficam em
  `caixa-de-saida.php` (link no rodapé), o que permite demonstrar a recuperação de senha sem internet

## Design

Design system próprio, inspirado em dois temas do curso *Fundamentos de Vibe Design*:

- **Sirocco** (*luxury desert retreat*): paleta areia / terracota / dourado, títulos em *Cormorant Garamond*
  com texto em *Inter*, textura de grão de filme e a transição **dia → noite**, que vira o modo escuro do site
- **Savory Plate**: navegação flutuante em pílula, grade *bento* nos destinos e faixa de texto rolando

Todos os tokens (cores, fontes, raios, sombras) estão no início de
[`assets/css/hotelex.css`](assets/css/hotelex.css). O tema escuro só troca os tokens semânticos.

Fontes e ícones ([Lucide](https://lucide.dev)) ficam na própria pasta, então o site funciona offline.

## Tecnologias

PHP 8 (sem frameworks) · MySQL/MariaDB · HTML5 · CSS3 · JavaScript puro · XAMPP

## Estrutura

```text
hotelex-2026/
├── index.php              página inicial
├── buscar.php             busca com filtros e disponibilidade
├── hotel.php              página do hotel + avaliações
├── reservar.php           checkout       → confirmacao.php
├── entrar.php · cadastro.php · sair.php
├── esqueci-senha.php      → redefinir-senha.php?token=…
├── favoritar.php · avaliar.php · idioma.php
├── anunciar.php · caixa-de-saida.php
├── conta/                 reservas · favoritos · perfil
├── painel/                visão geral · reservas recebidas · editor de hotel
├── includes/
│   ├── config.php         banco, idiomas, uploads
│   ├── app.php            núcleo: banco, tradução, segurança, regras de reserva
│   ├── componentes.php    card de hotel, campos de formulário...
│   ├── cabecalho.php · rodape.php
│   └── idiomas/           pt.php · en.php · es.php
├── assets/                css · js · fontes · imagens · ícones
├── database/hotelex2026.sql
└── uploads/               fotos enviadas (não versionadas)
```

## Banco de dados

`usuarios` · `hoteis` · `fotos` · `comodidades` + `hotel_comodidades` (N:N) · `quartos` · `reservas` ·
`avaliacoes` · `favoritos` · `redefinicoes_senha` · `emails` · visão `hoteis_notas` (nota média)

Disponibilidade de um tipo de quarto num período:

```text
livres = quantidade − Σ qtd_quartos das reservas confirmadas que cruzam o período
         (checkin < saída  e  checkout > entrada)
```

As datas dos dados de demonstração são relativas ao dia da importação (`CURDATE()`), então sempre
existem estadias passadas para avaliar e reservas futuras para cancelar.

## Segurança

| Risco | Proteção |
| --- | --- |
| SQL injection | *prepared statements* em todas as consultas (`sql()` em `includes/app.php`) |
| XSS | toda saída passa por `e()` (`htmlspecialchars`) |
| CSRF | token em todos os formulários `POST` |
| Senhas | `password_hash` / `password_verify`; regra mínima com indicador de força |
| Força bruta no login | 5 tentativas erradas = espera de 60 segundos |
| Roubo de sessão | `session_regenerate_id` no login e na troca de senha; cookie `HttpOnly` + `SameSite` |
| Recuperação de senha | token aleatório de 256 bits, só o hash SHA-256 no banco, expira em 1h, uso único; resposta igual exista ou não a conta |
| Preço adulterado | total sempre recalculado no servidor |
| *Overbooking* | disponibilidade conferida de novo dentro de uma transação com `SELECT … FOR UPDATE` |
| Upload | só imagens reais (conteúdo verificado com `getimagesize`), até 5 MB, nome gerado pelo sistema |
| Acesso indevido | cada usuário só vê as próprias reservas; só o dono edita o hotel |
| Redirecionamento aberto | a troca de idioma só volta para páginas do próprio site |
