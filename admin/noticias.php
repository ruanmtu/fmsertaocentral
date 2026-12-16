<?php
/**
 * Notícias do site: gravadas em data/noticias.json (fora do site.json,
 * para não pesar a página inicial). O painel publica cada notícia na hora.
 * Data, hora e autor são preenchidos pelo servidor, nunca pelo navegador.
 */
declare(strict_types=1);

if (!defined('NOTICIAS_FILE')) define('NOTICIAS_FILE', __DIR__ . '/../data/noticias.json');
date_default_timezone_set('America/Fortaleza');

function nt_ler(): array
{
    if (!is_file(NOTICIAS_FILE)) return [];
    $j = json_decode((string) file_get_contents(NOTICIAS_FILE), true);
    $lista = is_array($j['lista'] ?? null) ? $j['lista'] : [];
    // migração única: cada notícia ganha o link limpo (só o nome); o link antigo continua valendo
    if (array_filter($lista, fn($n) => empty($n['slugV']))) {
        $usados = [];
        foreach ($lista as $i => $n) {
            $lista[$i]['slugAntigo'] = $n['slugAntigo'] ?? ($n['slug'] ?? '');
            $lista[$i]['slug'] = nt_slug_livre((string) ($n['titulo'] ?? ''), $usados);
            $lista[$i]['slugV'] = 2;
            $usados[] = $lista[$i]['slug'];
        }
        try {
            nt_gravar($lista);
            return nt_ler();
        } catch (RuntimeException $e) {
            return $lista; // sem permissão de escrita: lê assim mesmo e tenta de novo depois
        }
    }
    return $lista;
}

function nt_gravar(array $lista): void
{
    usort($lista, fn($a, $b) => strcmp($b['criado'] ?? '', $a['criado'] ?? ''));
    $dir = dirname(NOTICIAS_FILE);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $tmp = NOTICIAS_FILE . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $ok  = file_put_contents($tmp, json_encode(['lista' => array_values($lista)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false && rename($tmp, NOTICIAS_FILE);
    if (!$ok) {
        @unlink($tmp);
        throw new RuntimeException('Não foi possível gravar as notícias. Verifique as permissões da pasta "data".');
    }
}

function nt_publicadas(): array
{
    return array_values(array_filter(nt_ler(), fn($n) => !empty($n['publicada'])));
}

/** Acha a notícia pelo link limpo ou pelo link antigo (quem usa o antigo é redirecionado). */
function nt_por_slug(string $slug): ?array
{
    $antigo = null;
    foreach (nt_ler() as $n) {
        if (($n['slug'] ?? '') === $slug) return $n;
        if ($antigo === null && ($n['slugAntigo'] ?? '') === $slug) $antigo = $n;
    }
    return $antigo;
}

/** Nomes que não podem virar link de notícia (são páginas ou pastas do site). */
const NT_RESERVADOS = ['noticia', 'noticias', 'registro', 'admin', 'assets', 'css', 'js', 'data', 'uploads', 'api', 'index', 'favicon', 'robots', 'sitemap'];

/** Link limpo da notícia: só o nome, separado por traço (ex.: detran-ce-realiza-leilao). Sem repetir os já usados. */
function nt_slug_livre(string $titulo, array $ocupados): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $titulo) ?: $titulo;
    $s = strtolower(preg_replace('~[^A-Za-z0-9]+~', '-', $s));
    $s = trim(substr(trim($s, '-'), 0, 80), '-');
    if ($s === '') $s = 'noticia';
    if (in_array($s, NT_RESERVADOS, true)) $s .= '-noticia';
    $base = $s;
    $k = 2;
    while (in_array($s, $ocupados, true)) $s = $base . '-' . $k++;
    return $s;
}

function nt_texto_limpo(string $t, int $max): string
{
    $t = str_replace(["\r\n", "\r"], "\n", $t);
    $t = preg_replace('~[^\P{C}\n\t]~u', '', $t);
    return trim(mb_substr($t, 0, $max));
}

/** Cria ou atualiza uma notícia. $autor = nome de quem está logado. */
function nt_salvar(array $b, string $autor): array
{
    $lista = nt_ler();
    $id    = preg_replace('~[^a-f0-9]~', '', (string) ($b['id'] ?? ''));
    $agora = date('c');
    $dados = [
        'titulo'    => nt_texto_limpo((string) ($b['titulo'] ?? ''), 160),
        'subtitulo' => nt_texto_limpo((string) ($b['subtitulo'] ?? ''), 300),
        'categoria' => nt_texto_limpo((string) ($b['categoria'] ?? ''), 30),
        'imagem'    => preg_match('~^uploads/[a-f0-9]+\.(jpg|png|webp|gif|avif)$~', (string) ($b['imagem'] ?? '')) ? $b['imagem'] : '',
        'legenda'   => nt_texto_limpo((string) ($b['legenda'] ?? ''), 200),
        'z'         => round(max(0.3, min(4, (float) ($b['z'] ?? 1))), 3),
        'x'         => round(max(-100, min(100, (float) ($b['x'] ?? 0))), 2),
        'y'         => round(max(-100, min(100, (float) ($b['y'] ?? 0))), 2),
        'texto'     => nt_texto_limpo((string) ($b['texto'] ?? ''), 30000),
        'publicada' => !empty($b['publicada']),
    ];
    $dados['titulo'] = str_replace("\n", ' ', $dados['titulo']);
    $dados['subtitulo'] = str_replace("\n", ' ', $dados['subtitulo']);
    if ($dados['titulo'] === '') throw new InvalidArgumentException('Escreva o título da notícia.');
    if ($dados['publicada'] && $dados['texto'] === '') throw new InvalidArgumentException('Escreva o texto da notícia antes de publicar.');

    foreach ($lista as $i => $n) {
        if ($n['id'] !== $id) continue;
        $atual = array_merge($n, $dados);
        if ($dados['publicada'] && empty($n['publicada']) && empty($n['publicadaEm'])) {
            $atual['criado'] = $agora;          // primeira publicação: vale a data de agora
            $atual['publicadaEm'] = $agora;
            $atual['autor'] = $autor;
        } elseif (!empty($n['publicadaEm'])) {
            $atual['atualizado'] = $agora;      // edição depois de publicada
            $atual['editadoPor'] = $autor;
        }
        $atual['slug'] = !empty($n['publicadaEm']) ? $n['slug'] : nt_slug_livre($dados['titulo'], array_column(array_filter($lista, fn($o) => $o['id'] !== $id), 'slug'));
        $lista[$i] = $atual;
        nt_gravar($lista);
        return $atual;
    }
    if (count($lista) >= 2000) throw new InvalidArgumentException('Limite de notícias atingido. Exclua notícias antigas.');
    $id = bin2hex(random_bytes(6));
    $nova = ['id' => $id, 'slug' => nt_slug_livre($dados['titulo'], array_column($lista, 'slug')), 'slugV' => 2] + $dados + [
        'autor' => $autor, 'criado' => $agora, 'publicadaEm' => $dados['publicada'] ? $agora : '', 'atualizado' => '',
    ];
    $lista[] = $nova;
    nt_gravar($lista);
    return $nova;
}

function nt_excluir(string $id): bool
{
    $lista = nt_ler();
    $nova  = array_values(array_filter($lista, fn($n) => $n['id'] !== $id));
    if (count($nova) === count($lista)) return false;
    nt_gravar($nova);
    return true;
}

/** Resumo leve para a página inicial (sem o texto completo). */
function nt_resumo(array $n): array
{
    return [
        'slug' => $n['slug'], 'titulo' => $n['titulo'], 'subtitulo' => $n['subtitulo'], 'categoria' => $n['categoria'],
        'imagem' => $n['imagem'], 'r' => nt_proporcao($n['imagem'] ?? ''), 'z' => $n['z'] ?? 1, 'x' => $n['x'] ?? 0, 'y' => $n['y'] ?? 0, 'autor' => $n['autor'], 'criado' => $n['criado'], 'atualizado' => $n['atualizado'] ?? '',
        'leitura' => nt_leitura($n['texto'] ?? ''), 'quando' => nt_data_curta($n['criado']),
    ];
}

function nt_leitura(string $t): int
{
    return max(1, (int) round(str_word_count(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t) ?: $t) / 200));
}

/* ---------- Formatação para as páginas públicas ---------- */

function h(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

const NT_MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

function nt_data(string $iso, bool $hora = true): string
{
    $t = strtotime($iso);
    if (!$t) return '';
    $d = date('j', $t) . ' de ' . NT_MESES[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
    return $hora ? $d . ', às ' . date('H\hi', $t) : $d;
}

function nt_data_curta(string $iso): string
{
    $t = strtotime($iso);
    if (!$t) return '';
    $hoje = strtotime('today');
    if ($t >= $hoje) return 'Hoje, ' . date('H\hi', $t);
    if ($t >= $hoje - 86400) return 'Ontem, ' . date('H\hi', $t);
    return date('d/m/Y', $t) . ' · ' . date('H\hi', $t);
}

/** Texto da notícia → HTML: parágrafos, **negrito**, "## intertítulo", "> citação" e links. */
function nt_html(string $texto): string
{
    $blocos = preg_split("~\n\s*\n~", trim($texto)) ?: [];
    $out = '';
    foreach ($blocos as $b) {
        $b = trim($b);
        if ($b === '') continue;
        $linha = function (string $s): string {
            $s = h($s);
            $s = preg_replace('~\*\*(.+?)\*\*~u', '<strong>$1</strong>', $s);
            $s = preg_replace('~(?<!["=])(https?://[^\s<]+[^\s<.,;:!?)])~u', '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>', $s);
            return $s;
        };
        if (str_starts_with($b, '## ')) { $out .= '<h2>' . $linha(substr($b, 3)) . "</h2>\n"; continue; }
        if (str_starts_with($b, '> '))  { $out .= '<blockquote>' . nl2br($linha(preg_replace('~^>\s?~m', '', $b)), false) . "</blockquote>\n"; continue; }
        $out .= '<p>' . implode('<br>', array_map($linha, explode("\n", $b))) . "</p>\n";
    }
    return $out;
}

function nt_site(): array
{
    $base = __DIR__ . '/../data/';
    foreach (['site.json', 'site.default.json'] as $f) {
        if (is_file($base . $f)) {
            $j = json_decode((string) file_get_contents($base . $f), true);
            if (is_array($j)) return $j;
        }
    }
    return [];
}

function nt_url_base(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host  = preg_replace('~[^a-z0-9.:-]~i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $dir   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
}

/** Cabeçalho comum das páginas de notícias. */
function nt_cabecalho(array $o): void
{
    $v = '?v=' . substr(md5((string) @filemtime(__DIR__ . '/../css/noticias.css') . (string) @filemtime(__DIR__ . '/../css/style.css')), 0, 8);
    $nome = h($o['site']['geral']['nome'] ?? 'FM Sertão Central');
    ?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= h($o['titulo']) ?></title>
  <meta name="description" content="<?= h($o['descricao']) ?>">
  <meta name="theme-color" content="#06100a">
<?php if (!empty($o['canonica'])): ?>  <link rel="canonical" href="<?= h($o['canonica']) ?>">
<?php endif; ?>
  <meta property="og:site_name" content="<?= $nome ?> 104,9">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:type" content="<?= h($o['ogTipo'] ?? 'website') ?>">
  <meta property="og:title" content="<?= h($o['ogTitulo'] ?? $o['titulo']) ?>">
  <meta property="og:description" content="<?= h($o['descricao']) ?>">
<?php if (!empty($o['canonica'])): ?>  <meta property="og:url" content="<?= h($o['canonica']) ?>">
<?php endif; ?>
<?php if (!empty($o['imagem'])): ?>  <meta property="og:image" content="<?= h($o['imagem']) ?>">
  <meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<?= $o['extraHead'] ?? '' ?>
  <link rel="icon" href="favicon.ico" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png">
  <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css<?= $v ?>">
  <link rel="stylesheet" href="css/noticias.css<?= $v ?>">
</head>
<body class="nt-body">

  <header class="header is-scrolled">
    <div class="container header__inner">
      <a href="./" class="brand" aria-label="<?= $nome ?> 104,9 — página inicial">
        <img src="assets/img/logo-sem-sombra.webp" alt="<?= $nome ?> 104,9" class="brand__logo" width="175" height="60">
      </a>
      <nav class="nav" id="nav" aria-label="Menu principal">
        <a href="./">Início</a>
        <a href="noticias.php" aria-current="page"><span class="nav__ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 4h11a2 2 0 0 1 2 2v1h1a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3V6a2 2 0 0 1 2-2zm13 5v9a1 1 0 0 0 1-1V9h-1zM6 7v3h5V7H6zm0 5v1.5h10V12H6zm0 3.5V17h10v-1.5H6zM13 7v1.5h3V7h-3z"/></svg></span>Notícias</a>
        <a href="./#programacao"><span class="nav__ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zM5 9h14v11H5zm2 2v2h2v-2zm4 0v2h2v-2zm4 0v2h2v-2z"/></svg></span>Programação</a>
        <a href="./#locutores"><span class="nav__ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2a4 4 0 0 1 4 4v5a4 4 0 0 1-8 0V6a4 4 0 0 1 4-4zm7 9a7 7 0 0 1-6 6.93V21h-2v-3.07A7 7 0 0 1 5 11h2a5 5 0 0 0 10 0z"/></svg></span>Locutores</a>
        <a href="./#apoiadores"><span class="nav__ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 10v4h3l5 4V6L6 10zm13.5-3.7-1.4 1.4a6 6 0 0 1 0 8.6l1.4 1.4a8 8 0 0 0 0-11.4zM14 9a3 3 0 0 1 0 6z"/></svg></span>Apoiadores</a>
        <a href="./#contato">Contato</a>
        <a href="admin/" class="nav__admin" target="fmsc-painel" rel="noopener" title="Entrar" aria-label="Entrar">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 7 9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5zM20 19h-8v2h8a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-8v2h8z"/></svg><span>Entrar</span>
        </a>
      </nav>
      <form class="hsearch" action="noticias.php" method="get" role="search">
        <input type="search" name="q" placeholder="Buscar notícias" aria-label="Buscar notícias" autocomplete="off">
        <button type="submit" aria-label="Buscar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.5 3a7.5 7.5 0 0 1 6 12l4.3 4.3-1.4 1.4-4.3-4.3A7.5 7.5 0 1 1 10.5 3zm0 2a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11z"/></svg></button>
      </form>
      <button class="menu-toggle" id="menuToggle" aria-label="Abrir menu" aria-expanded="false" aria-controls="nav">
        <span></span><span></span>
      </button>
    </div>
  </header>
<?php
}

function nt_rodape(array $site): void
{
    // mesmo rodapé da página inicial (index.html), preenchido com os dados do site
    $g = $site['geral'] ?? [];
    $c = $site['contato'] ?? [];
    $nome = h($g['nome'] ?? 'FM Sertão Central');
    $whats = (string) ($g['whatsapp'] ?? '');
    $email = (string) ($c['email'] ?? '');
    $endereco = (string) ($c['endereco'] ?? '');
    $mapa = $endereco !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($endereco) : './#contato';
    ?>
  <footer class="footer">
    <div class="container footer__inner">
      <div class="footer__brand">
        <a href="./#inicio" class="footer__logo" aria-label="FM Sertão Central 104,9 — início">
          <img src="assets/img/logo-sem-sombra.webp" alt="FM Sertão Central 104,9" width="175" height="60" loading="lazy">
        </a>
        <p>O Sertão ligado em você. Música, informação e companhia 24 horas por dia, no rádio e na internet.</p>
      </div>

      <nav class="fcol" aria-label="Navegação">
        <h4>Navegação</h4>
        <a href="./#inicio" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 3 3 10.5V21h6.5v-6h5v6H21V10.5zm0 2.6 7 5.8V19h-2.5v-6h-9v6H5v-7.6z"/></svg></span>Início</a>
        <a href="noticias.php" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M5 4h11a2 2 0 0 1 2 2v1h1a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3V6a2 2 0 0 1 2-2zm13 5v9a1 1 0 0 0 1-1V9h-1zM6 7v3h5V7H6zm0 5v1.5h10V12H6zm0 3.5V17h10v-1.5H6zM13 7v1.5h3V7h-3z"/></svg></span>Notícias</a>
        <a href="./#programacao" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zM5 9h14v11H5zm2 2v2h2v-2zm4 0v2h2v-2zm4 0v2h2v-2z"/></svg></span>Programação</a>
        <a href="./#locutores" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a4 4 0 0 1 4 4v5a4 4 0 0 1-8 0V6a4 4 0 0 1 4-4zm7 9a7 7 0 0 1-6 6.93V21h-2v-3.07A7 7 0 0 1 5 11h2a5 5 0 0 0 10 0z"/></svg></span>Locutores</a>
      </nav>

      <nav class="fcol" aria-label="Acesso rápido">
        <h4>Acesso rápido</h4>
        <a href="./#player" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg></span>Ouvir ao vivo</a>
        <a href="./#pedidos" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M19 3v12.5a3.5 3.5 0 1 1-2-3.16V7l-8 1.6v8.9a3.5 3.5 0 1 1-2-3.16V5.4z"/></svg></span>Peça sua música</a>
        <a href="./#apoiadores" class="flink" data-seja-apoiador><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M3 10v4h3l5 4V6L6 10zm13.5-3.7-1.4 1.4a6 6 0 0 1 0 8.6l1.4 1.4a8 8 0 0 0 0-11.4zM14 9a3 3 0 0 1 0 6z"/></svg></span>Anuncie na rádio</a>
        <a href="admin/" class="flink" target="fmsc-painel" rel="noopener"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5v-2H5V5h5zm4.6 4.4-1.4 1.4 2.2 2.2H8v2h7.4l-2.2 2.2 1.4 1.4L19.2 12z"/></svg></span>Entrar</a>
      </nav>

      <div class="fcol">
        <h4>Fale com a rádio</h4>
        <a href="https://wa.me/<?= h($whats) ?>" class="flink" id="ftWhats" target="_blank" rel="noopener"<?= $whats === '' ? ' hidden' : '' ?>><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg></span><span>Contato</span></a>
        <a href="mailto:<?= h($email) ?>" class="flink" id="ftEmail"<?= $email === '' ? ' hidden' : '' ?>><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm0 4.2V18h16V8.2l-8 5-8-5zM4.6 6 12 10.6 19.4 6H4.6z"/></svg></span>E-mail</a>
        <a href="<?= h($mapa) ?>" class="flink" id="ftEndereco" target="_blank" rel="noopener"<?= $endereco === '' ? ' hidden' : '' ?>><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a7 7 0 0 1 7 7c0 5.25-7 13-7 13S5 14.25 5 9a7 7 0 0 1 7-7zm0 4.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z"/></svg></span>Localização</a>
        <div class="flink flink--info"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20zm0 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm1 3v4.6l3.4 3.4-1.4 1.4-4-4V7z"/></svg></span><span><strong>07:00h às 22:00h</strong></span></div>
      </div>
    </div>

    <div class="container footer__bottom">
      <p>© <?= date('Y') ?> <?= $nome ?> 104,9 | Todos os direitos reservados.</p>
      <p><span class="dev-code" aria-hidden="true">&lt;/&gt;</span> Desenvolvido por <a href="https://instagram.com/ruanmtu_" target="_blank" rel="noopener" class="dev">Ruan Uchoa</a></p>
    </div>
  </footer>
  <script src="js/noticias.js?v=<?= substr(md5((string) @filemtime(__DIR__ . '/../js/noticias.js')), 0, 8) ?>"></script>
  <script src="js/visitas.js?v=<?= substr(md5((string) @filemtime(__DIR__ . '/../js/visitas.js')), 0, 8) ?>" defer></script>
</body>
</html>
<?php
}

/** Enquadramento da capa (tamanho e posição escolhidos no painel). */
function nt_enq(array $n): string
{
    return '--z:' . (float) ($n['z'] ?? 1) . ';--x:' . (float) ($n['x'] ?? 0) . ';--y:' . (float) ($n['y'] ?? 0) . ';--r:' . nt_proporcao($n['imagem'] ?? '');
}

/** Largura ÷ altura da imagem (para ela cobrir o quadro sem ser cortada antes do enquadramento). */
function nt_proporcao(string $img): float
{
    static $cache = [];
    if ($img === '') return 1.7778;
    if (!isset($cache[$img])) {
        $t = @getimagesize(__DIR__ . '/../' . $img);
        $cache[$img] = ($t && $t[0] > 0 && $t[1] > 0) ? round($t[0] / $t[1], 4) : 1.7778;
    }
    return $cache[$img];
}

function nt_card(array $n, string $classe = ''): string
{
    $img = $n['imagem'] !== ''
        ? '<img class="nt-enq" src="' . h($n['imagem']) . '" alt="" loading="lazy" style="' . nt_enq($n) . '">'
        : '<span class="nt-card__semimg" aria-hidden="true"><img src="assets/img/icon-192.png" alt=""></span>';
    return '<article class="nt-card ' . $classe . '"><a href="./' . rawurlencode($n['slug']) . '" class="nt-card__link">' .
        '<div class="nt-card__img">' . $img . ($n['categoria'] !== '' ? '<span class="nt-cat">' . h($n['categoria']) . '</span>' : '') . '</div>' .
        '<div class="nt-card__body"><h3>' . h($n['titulo']) . '</h3>' .
        // só título e subtítulo; o que não cabe no cartão é cortado com "..." (ver css/noticias.css)
        ($n['subtitulo'] !== '' ? '<p>' . h($n['subtitulo']) . '</p>' : '') .
        '</div></a></article>';
}
