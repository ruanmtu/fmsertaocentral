<?php
/** Página de uma notícia: montada no servidor (assim o WhatsApp mostra a foto e o título ao compartilhar). */
declare(strict_types=1);
require __DIR__ . '/admin/noticias.php';

header('X-Content-Type-Options: nosniff');
$site = nt_site();
$slug = preg_replace('~[^a-z0-9-]~', '', strtolower((string) ($_GET['n'] ?? '')));
$n    = $slug !== '' ? nt_por_slug($slug) : null;

// rascunho: só aparece para quem está logado no painel (pré-visualização)
$previa = false;
if ($n && empty($n['publicada'])) {
    $logado = false;
    if (isset($_COOKIE['fmsc_admin'])) {
        session_name('fmsc_admin');
        @session_start(['read_and_close' => true]);
        $logado = !empty($_SESSION['user']);
    }
    if ($logado) { $previa = true; header('X-Robots-Tag: noindex'); }
    else $n = null;
}

$base = nt_url_base();
// link antigo (com ?n= ou com o código no fim): vai para o link limpo
if ($n && $n['slug'] !== $slug) {
    header('Location: ' . $base . rawurlencode($n['slug']), true, 301);
    exit;
}
if (!$n) {
    http_response_code(404);
    nt_cabecalho(['site' => $site, 'titulo' => 'Notícia não encontrada | FM Sertão Central 104,9', 'descricao' => 'Esta notícia não existe ou foi removida.']);
    ?>
  <main class="nt-page">
    <div class="container nt-vazio">
      <h1>Notícia não encontrada</h1>
      <p>Ela pode ter sido removida ou o link está incompleto.</p>
      <a href="noticias.php" class="btn btn--gold">Ver todas as notícias</a>
    </div>
  </main>
<?php
    nt_rodape($site);
    exit;
}

$url    = $base . rawurlencode($n['slug']);
$imgAbs = $n['imagem'] !== '' ? $base . $n['imagem'] : $base . 'assets/img/icon-512.png';
$nomeRadio = $site['geral']['nome'] ?? 'FM Sertão Central';
$ld = [
    '@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $n['titulo'],
    'description' => $n['subtitulo'], 'image' => [$imgAbs], 'datePublished' => $n['criado'],
    'dateModified' => ($n['atualizado'] ?? '') ?: $n['criado'],
    'author' => ['@type' => 'Person', 'name' => $n['autor']],
    'publisher' => ['@type' => 'Organization', 'name' => $nomeRadio . ' 104,9', 'logo' => ['@type' => 'ImageObject', 'url' => $base . 'assets/img/icon-512.png']],
    'mainEntityOfPage' => $url,
];
nt_cabecalho([
    'site' => $site, 'titulo' => $n['titulo'] . ' | ' . $nomeRadio . ' 104,9', 'ogTitulo' => $n['titulo'],
    'descricao' => $n['subtitulo'] !== '' ? $n['subtitulo'] : mb_substr(preg_replace('~\s+~', ' ', $n['texto']), 0, 160),
    'canonica' => $url, 'imagem' => $imgAbs, 'ogTipo' => 'article',
    'extraHead' => '  <meta property="article:published_time" content="' . h($n['criado']) . "\">\n" .
        '  <script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n",
]);

$outras = array_slice(array_values(array_filter(nt_publicadas(), fn($o) => $o['id'] !== $n['id'])), 0, 3);
$txtShare = $n['titulo'] . ' — ' . $url;
?>
  <main class="nt-page">
    <article class="nt-artigo">
      <div class="container nt-artigo__topo">
<?php if ($previa): ?>
        <p class="nt-previa">Pré-visualização: esta notícia é um <strong>rascunho</strong> e ainda não aparece para o público.</p>
<?php endif; ?>
        <a href="noticias.php" class="nt-voltar" onclick="if (history.length > 1) { history.back(); return false; }"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11H7.8l5.6-5.6L12 4l-8 8 8 8 1.4-1.4L7.8 13H20z"/></svg>Voltar</a>
        <nav class="nt-trilha" aria-label="Você está em">
          <a href="./">Início</a><span>/</span><a href="noticias.php">Notícias</a>
<?php if ($n['categoria'] !== ''): ?>
          <span>/</span><a href="noticias.php?cat=<?= rawurlencode($n['categoria']) ?>"><?= h($n['categoria']) ?></a>
<?php endif; ?>
        </nav>
<?php if ($n['categoria'] !== ''): ?>
        <span class="nt-cat nt-cat--inline"><?= h($n['categoria']) ?></span>
<?php endif; ?>
        <h1><?= h($n['titulo']) ?></h1>
<?php if ($n['subtitulo'] !== ''): ?>
        <p class="nt-linhafina"><?= h($n['subtitulo']) ?></p>
<?php endif; ?>
        <div class="nt-assinatura">
          <div>
            <span class="nt-byline">
              Publicado em <time datetime="<?= h($n['criado']) ?>"><?= h(nt_data($n['criado'])) ?></time> por <?= h($n['autor'] ?: $nomeRadio) ?>
<?php if (!empty($n['atualizado'])): ?>
              · Atualizado em <time datetime="<?= h($n['atualizado']) ?>"><?= h(nt_data($n['atualizado'])) ?></time>
<?php endif; ?>
              · <?= nt_leitura($n['texto']) ?> min de leitura
            </span>
          </div>
          <div class="nt-share" aria-label="Compartilhar">
            <a href="https://wa.me/?text=<?= rawurlencode($txtShare) ?>" target="_blank" rel="noopener" class="nt-share__btn nt-share__btn--wa" title="Compartilhar no WhatsApp" aria-label="Compartilhar no WhatsApp"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20zm4.4-6c-.2-.1-1.4-.7-1.7-.8-.2-.1-.4-.1-.5.1l-.8.9c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.5-.4h-.5a.9.9 0 0 0-.7.3 2.8 2.8 0 0 0-.9 2.1 4.9 4.9 0 0 0 1 2.6 11.2 11.2 0 0 0 4.3 3.8c1.6.7 2.2.7 3 .6a2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .2-1.2c-.1-.1-.3-.2-.5-.3z"/></svg></a>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($url) ?>" target="_blank" rel="noopener" class="nt-share__btn" title="Compartilhar no Facebook" aria-label="Compartilhar no Facebook"><svg viewBox="0 0 24 24"><path d="M14 8V6c0-.8.2-1.3 1.4-1.3H17V1.2C16.7 1.1 15.6 1 14.4 1 11.8 1 10 2.6 10 5.5V8H7v3.5h3V23h4V11.5h3.1l.5-3.5H14z"/></svg></a>
            <a href="https://twitter.com/intent/tweet?text=<?= rawurlencode($n['titulo']) ?>&amp;url=<?= rawurlencode($url) ?>" target="_blank" rel="noopener" class="nt-share__btn" title="Compartilhar no X" aria-label="Compartilhar no X"><svg viewBox="0 0 24 24"><path d="M17.8 2.5h3.3l-7.2 8.2L22.4 21.5h-6.6l-5.2-6.8-5.9 6.8H1.4l7.7-8.8L1 2.5h6.8l4.7 6.2zm-1.2 17h1.8L6.6 4.3H4.6z"/></svg></a>
            <button type="button" class="nt-share__btn" data-copiar="<?= h($url) ?>" title="Copiar link" aria-label="Copiar link"><svg viewBox="0 0 24 24"><path d="M10.6 13.4a1 1 0 0 1 0-1.4l3.5-3.5a1 1 0 1 1 1.4 1.4L12 13.4a1 1 0 0 1-1.4 0zM8.5 19a4.5 4.5 0 0 1-3.2-7.7l2.1-2.1 1.4 1.4-2.1 2.1a2.5 2.5 0 0 0 3.5 3.5l2.1-2.1 1.4 1.4-2.1 2.1A4.5 4.5 0 0 1 8.5 19zm8.1-4.8-1.4-1.4 2.1-2.1a2.5 2.5 0 0 0-3.5-3.5l-2.1 2.1-1.4-1.4 2.1-2.1a4.5 4.5 0 0 1 6.4 6.4z"/></svg></button>
          </div>
        </div>
      </div>

<?php if ($n['imagem'] !== ''): ?>
      <figure class="container nt-capa">
        <div class="nt-capa__quadro"><img class="nt-enq" src="<?= h($n['imagem']) ?>" alt="<?= h($n['legenda'] ?: $n['titulo']) ?>" style="<?= nt_enq($n) ?>"></div>
<?php if ($n['legenda'] !== ''): ?>
        <figcaption><?= h($n['legenda']) ?></figcaption>
<?php endif; ?>
      </figure>
<?php endif; ?>

      <div class="container nt-corpo">
        <?= nt_html($n['texto']) ?>
        <div class="nt-fim">
          <a href="noticias.php" class="nt-voltar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5 4 12l7 7 1.4-1.4L7.8 13H20v-2H7.8l4.6-4.6z"/></svg>Todas as notícias</a>
          <button type="button" class="btn btn--gold" data-ouvir><span class="eqmini" aria-hidden="true"><i></i><i></i><i></i></span>Ouvir a <?= h($nomeRadio) ?> ao vivo</button>
        </div>
      </div>
    </article>

<?php if ($outras): ?>
    <section class="nt-mais">
      <div class="container">
        <h2>Leia também</h2>
        <div class="nt-grade nt-grade--3">
<?php foreach ($outras as $o) echo '          ' . nt_card($o) . "\n"; ?>
        </div>
      </div>
    </section>
<?php endif; ?>
  </main>
<?php
nt_rodape($site);
