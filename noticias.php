<?php
/**
 * Todas as notícias (com filtro por categoria e páginas).
 * Com ?formato=json devolve as últimas, em resumo, para a página inicial.
 */
declare(strict_types=1);
require __DIR__ . '/admin/noticias.php';

header('X-Content-Type-Options: nosniff');
$todas = nt_publicadas();

if (($_GET['formato'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
    $lim = max(1, min(12, (int) ($_GET['limite'] ?? 4)));
    echo json_encode(['lista' => array_map('nt_resumo', array_slice($todas, 0, $lim)), 'total' => count($todas)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$site = nt_site();
$cats = [];
foreach ($todas as $n) if ($n['categoria'] !== '') $cats[$n['categoria']] = ($cats[$n['categoria']] ?? 0) + 1;
arsort($cats);
$cat = trim((string) ($_GET['cat'] ?? ''));
$lista = $cat !== '' ? array_values(array_filter($todas, fn($n) => $n['categoria'] === $cat)) : $todas;
$busca = trim((string) ($_GET['q'] ?? ''));
if ($busca !== '') {
    $buscaLow = function_exists('mb_strtolower') ? mb_strtolower($busca) : strtolower($busca);
    $lista = array_values(array_filter($lista, function ($n) use ($buscaLow) {
        $alvo = ($n['titulo'] ?? '') . ' ' . ($n['subtitulo'] ?? '') . ' ' . strip_tags((string) ($n['texto'] ?? ''));
        $alvo = function_exists('mb_strtolower') ? mb_strtolower($alvo) : strtolower($alvo);
        return str_contains($alvo, $buscaLow);
    }));
}

$porPag = 12;
$pags = max(1, (int) ceil(count($lista) / $porPag));
$pag  = max(1, min($pags, (int) ($_GET['p'] ?? 1)));
$itens = array_slice($lista, ($pag - 1) * $porPag, $porPag);
$link = fn(int $p) => 'noticias.php?' . http_build_query(array_filter(['cat' => $cat, 'q' => $busca, 'p' => $p > 1 ? $p : null]));

$nomeRadio = $site['geral']['nome'] ?? 'FM Sertão Central';
nt_cabecalho([
    'site' => $site, 'titulo' => ($cat !== '' ? $cat . ' — ' : '') . 'Notícias | ' . $nomeRadio . ' 104,9',
    'descricao' => 'Últimas notícias do Sertão Central e da região, pela equipe da ' . $nomeRadio . ' 104,9.',
    'canonica' => nt_url_base() . $link($pag), 'imagem' => nt_url_base() . 'assets/img/icon-512.png',
]);
?>
  <main class="nt-page">
    <div class="container">
      <a href="./" class="nt-voltar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5 4 12l7 7 1.4-1.4L7.8 13H20v-2H7.8l4.6-4.6z"/></svg>Voltar para o site</a>
      <header class="nt-lista__head">
        <span class="eyebrow">Jornalismo <?= h($nomeRadio) ?></span>
        <h1><?= $busca !== '' ? 'Resultados para “' . h($busca) . '”' : ($cat !== '' ? h($cat) : 'Notícias') ?></h1>
        <p>As notícias da nossa região, com a credibilidade de quem está no ar todos os dias.</p>
      </header>
<?php if ($cats): ?>
      <nav class="nt-chips" aria-label="Categorias">
        <a href="noticias.php"<?= $cat === '' ? ' aria-current="page"' : '' ?>>Todas <span><?= count($todas) ?></span></a>
<?php foreach ($cats as $c => $q): ?>
        <a href="noticias.php?cat=<?= rawurlencode($c) ?>"<?= $cat === $c ? ' aria-current="page"' : '' ?>><?= h($c) ?> <span><?= $q ?></span></a>
<?php endforeach; ?>
      </nav>
<?php endif; ?>

<?php if (!$itens && $busca !== ''): ?>
      <div class="nt-vazio">
        <h2>Nenhum resultado para “<?= h($busca) ?>”</h2>
        <p>Tente outras palavras ou veja <a href="noticias.php">todas as notícias</a>.</p>
      </div>
<?php elseif (!$itens): ?>
      <div class="nt-vazio">
        <h2>Nenhuma notícia por aqui ainda</h2>
        <p>Volte em breve: a equipe da rádio publica as novidades da região aqui.</p>
      </div>
<?php else: ?>
<?php if ($busca !== ''): ?>
      <p class="nt-busca-info"><?= count($lista) ?> <?= count($lista) === 1 ? 'resultado' : 'resultados' ?> para “<?= h($busca) ?>” · <a href="noticias.php">limpar busca</a></p>
      <div class="nt-grade nt-grade--busca">
<?php foreach ($itens as $n) echo '        ' . nt_card($n, '') . "\n"; ?>
      </div>
<?php else: ?>
      <div class="nt-grade">
<?php foreach ($itens as $i => $n) echo '        ' . nt_card($n, $i === 0 && $pag === 1 ? 'nt-card--destaque' : '') . "\n"; ?>
      </div>
<?php endif; ?>
<?php if ($pags > 1): ?>
      <nav class="nt-paginas" aria-label="Páginas">
<?php if ($pag > 1): ?>        <a href="<?= h($link($pag - 1)) ?>">← Mais recentes</a>
<?php endif; ?>
        <span>Página <?= $pag ?> de <?= $pags ?></span>
<?php if ($pag < $pags): ?>        <a href="<?= h($link($pag + 1)) ?>">Mais antigas →</a>
<?php endif; ?>
      </nav>
<?php endif; ?>
<?php endif; ?>
    </div>
  </main>
<?php
nt_rodape($site);
