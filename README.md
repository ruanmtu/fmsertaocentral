# FM Sertão Central 104,9 — Site + Painel

Site moderno e responsivo da rádio, com **painel administrativo** em `/admin` para atualizar todo o conteúdo
(sem precisar mexer em código) e **deploy automático** do GitHub para a Hostinger via FTP.

## Estrutura

```
index.html               Site público
css/style.css            Estilos do site
js/main.js               Player ao vivo, programação, apoiadores, pedidos (lê data/site.json)
assets/img/              Logomarca e favicon
admin/                   Painel administrativo (PHP)
data/site.default.json   Conteúdo inicial (usado até o primeiro "Salvar" no painel)
data/site.json           Conteúdo salvo pelo painel — criado no servidor, não vai para o GitHub
uploads/                 Logos e fotos enviadas pelo painel — ficam só no servidor
.github/workflows/       Deploy automático por FTP
```

## Painel administrativo

Acesse `https://SEU-DOMINIO/admin`.

1. **Primeiro acesso:** o painel pede para criar o usuário e a senha de administrador.
   Faça isso logo depois do primeiro deploy (enquanto não houver conta, quem abrir `/admin` primeiro cria o acesso).
2. Depois é só entrar com usuário e senha.

O que dá para alterar:

| Seção            | Conteúdo                                                                 |
|------------------|--------------------------------------------------------------------------|
| Rádio e topo     | Nome, frequência, **link do streaming**, **WhatsApp do estúdio**, textos do topo |
| Destaques        | Os 4 cartões abaixo do topo                                              |
| Publicidade      | Cards de propaganda em destaque (imagem, etiqueta, título, texto, botão e link); vários passam em carrossel |
| Programação      | Programas de segunda a sexta, sábado e domingo                           |
| Locutores        | Nome, programa e foto                                                    |
| Apoiadores       | Cadastro com logo, categoria, link, descrição, master/destaque, visível/oculto e ordem |
| Contato e redes  | Telefone, e-mail, endereço, Instagram, Facebook, YouTube                 |
| Minha conta      | Trocar usuário e senha                                                   |

Segurança: senha com hash, bloqueio de 15 min após 5 tentativas erradas, proteção CSRF, upload só de
imagens (JPG/PNG/WEBP/GIF até 3 MB, com nome aleatório) e as 20 últimas versões do conteúdo guardadas em `data/backups/`.

## Deploy automático (GitHub → Hostinger)

A cada push na branch principal, o GitHub Actions envia os arquivos para a Hostinger por FTP.
Também dá para rodar manualmente em **Actions → Deploy FTP (Hostinger) → Run workflow**.

Cadastre em **Settings → Secrets and variables → Actions**:

| Tipo     | Nome             | Valor (dados da Hostinger → Arquivos → Contas FTP)  |
|----------|------------------|-----------------------------------------------------|
| Secret   | `FTP_SERVER`     | IP do FTP, **sem** `ftp://` (ex.: `82.25.67.104`)    |
| Secret   | `FTP_USERNAME`   | Nome de usuário do FTP                              |
| Secret   | `FTP_PASSWORD`   | Senha do FTP                                        |
| Variable | `FTP_SERVER_DIR` | Opcional. Padrão: `./` (a conta FTP já entra no `public_html`) |
| Variable | `FTP_PROTOCOL`   | Opcional. Padrão: `ftps`. Use `ftp` se a conexão criptografada falhar |

O deploy **não apaga** o que o painel gravou no servidor (`data/site.json`, `data/auth.php`, backups e `uploads/`).

## Requisitos do servidor

PHP 8.1 ou superior (padrão na Hostinger). As pastas `data/` e `uploads/` precisam permitir escrita pelo PHP
(já é assim na Hostinger). Não precisa de banco de dados.

## Testar localmente

```bash
php -S 127.0.0.1:8000
```

Depois abra http://127.0.0.1:8000 (site) e http://127.0.0.1:8000/admin (painel).
