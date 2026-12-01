# Hotelex

Sistema web de reservas de hotéis, desenvolvido para a disciplina de Programação Web.
O repositório tem **duas versões** do mesmo projeto, para comparação:

| Versão | Pasta | O que é |
| --- | --- | --- |
| **2023 · original** | [`hotelex/`](hotelex/) | O primeiro site, feito em grupo na graduação. Mantém o visual da época, agora responsivo, mais seguro e sem os bugs. |
| **2026 · nova** | [`hotelex-2026/`](hotelex-2026/) | Redesenhada do zero para o mestrado, mantendo o nome e a logo. |

![Versão 2023](docs/versao-2023.jpg)
![Versão 2026](docs/versao-2026.jpg)

## Como rodar

1. Instale o [XAMPP](https://www.apachefriends.org) e inicie **Apache** e **MySQL**.
2. Coloque esta pasta em `C:\xampp\htdocs\Hotelex`.
3. No <http://localhost/phpmyadmin>, aba **Importar**, envie os dois scripts:
   - [`hotelex/database/hotelex.sql`](hotelex/database/hotelex.sql) → cria o banco `hotelex` (versão 2023)
   - [`hotelex-2026/database/hotelex2026.sql`](hotelex-2026/database/hotelex2026.sql) → cria o banco `hotelex2026` (versão 2026)
4. Acesse <http://localhost/Hotelex/> e escolha a versão.

Senha de todas as contas de demonstração: `hotelex123`

| Versão | Contas |
| --- | --- |
| 2023 | `demo@hotelex.com` |
| 2026 | `hospede@hotelex.com` (hóspede) · `anfitriao@hotelex.com` (dono dos hotéis) |

Detalhes técnicos de cada versão: [README 2023](hotelex/README.md) · [README 2026](hotelex-2026/README.md)
