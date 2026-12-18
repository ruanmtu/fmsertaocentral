<?php
/**
 * Busca do site inteiro: notícias, locutores, apoiadores, programação, jogos,
 * mais tocadas e as seções da página inicial.
 */
declare(strict_types=1);
require __DIR__ . '/admin/noticias.php';

header('X-Content-Type-Options: nosniff');
$site = nt_site();
$nomeRadio = $site['geral']['nome'] ?? 'FM Sertão Central';
$busca = trim((string) ($_GET['q'] ?? ''));

/** Texto sem maiúsculas nem acentos, para comparar. */
function bsc_norm(string $s): string
{
    $s = strip_tags($s);
    $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    return $t !== false ? $t : $s;
}

/** Cada palavra da busca precisa aparecer no resultado (em qualquer ordem). */
function bsc_casa(string $alvo, array $palavras): bool
{
    foreach ($palavras as $p) if (!str_contains($alvo, $p)) return false;
    return true;
}

$palavras = array_values(array_filter(array_map('bsc_norm', preg_split('/\s+/', $busca) ?: [])));
$grupos = [];
function bsc_add(array &$grupos, string $grupo, string $titulo, string $sub, string $url): void
{
    $grupos[$grupo][] = ['titulo' => $titulo, 'sub' => $sub, 'url' => $url];
}

if ($palavras) {
    // notícias publicadas
    foreach (nt_publicadas() as $n) {
        $alvo = bsc_norm(($n['titulo'] ?? '') . ' ' . ($n['subtitulo'] ?? '') . ' ' . ($n['texto'] ?? ''));
        if (bsc_casa($alvo, $palavras)) bsc_add($grupos, 'Notícias', $n['titulo'], (string) ($n['subtitulo'] ?? ''), './' . rawurlencode($n['slug']));
    }
    // locutores
    foreach ($site['locutores'] ?? [] as $l) {
        $alvo = bsc_norm(($l['nome'] ?? '') . ' ' . ($l['programa'] ?? ''));
        if (bsc_casa($alvo, $palavras)) bsc_add($grupos, 'Locutores', (string) $l['nome'], (string) ($l['programa'] ?? ''), './#locutores');
    }
    // apoiadores
    foreach ($site['apoiadores'] ?? [] as $a) {
        $alvo = bsc_norm(($a['nome'] ?? '') . ' ' . ($a['categoria'] ?? '') . ' ' . ($a['descricao'] ?? ''));
        if (bsc_casa($alvo, $palavras)) bsc_add($grupos, 'Apoiadores', (string) $a['nome'], (string) ($a['categoria'] ?? ''), './#apoiadores');
    }
    // programação
    foreach (['semana' => 'Segunda a sexta', 'sabado' => 'Sábado', 'domingo' => 'Domingo'] as $dia => $rotulo) {
        foreach ($site['programacao'][$dia] ?? [] as $p) {
            $alvo = bsc_norm(($p['titulo'] ?? '') . ' ' . ($p['apresentador'] ?? ''));
            if (bsc_casa($alvo, $palavras)) bsc_add($grupos, 'Programação', (string) $p['titulo'], $rotulo . ' · ' . ($p['inicio'] ?? '') . ' às ' . ($p['fim'] ?? '') . (($p['apresentador'] ?? '') !== '' ? ' · ' . $p['apresentador'] : ''), './#programacao');
        }
    }
    // jogos de futebol
    foreach ($site['jogos'] ?? [] as $j) {
        $casa = $j['casa']['nome'] ?? ''; $fora = $j['fora']['nome'] ?? '';
        $alvo = bsc_norm($casa . ' ' . $fora . ' ' . ($j['campeonato'] ?? '') . ' ' . ($j['onde'] ?? ''));
        if (bsc_casa($alvo, $palavras)) bsc_add($grupos, 'Futebol', $casa . ' x ' . $fora, (string) ($j['campeonato'] ?? ''), './#futebol');
    }
    // mais tocadas
    foreach ($site['maisTocadas'] ?? [] as $m) {
        $alvo = bsc_norm(($m['musica'] ?? '') . ' ' . ($m['artista'] ?? ''));
        if (bsc_casa($alvo, $palavras) && ($m['musica'] ?? '') !== '') bsc_add($grupos, 'Mais tocadas', (string) $m['musica'], (string) ($m['artista'] ?? ''), './#mais-tocadas');
    }
    // seções e páginas do site
    $secoes = [
        ['Início', 'Página inicial, ouvir ao vivo e destaques', './#inicio', 'início ouvir ao vivo player radio'],
        ['Programação', 'Grade de horários dos programas', './#programacao', 'programacao programa grade horario horarios'],
        ['Locutores', 'Quem apresenta a rádio', './#locutores', 'locutores locutor apresentador apresentadores'],
        ['Apoiadores', 'Empresas parceiras da rádio', './#apoiadores', 'apoiadores apoiador patrocinador empresas'],
        ['Futebol', 'Jogos e resultados', './#futebol', 'futebol jogo jogos placar campeonato'],
        ['Mais tocadas', 'O ranking de músicas da rádio', './#mais-tocadas', 'mais tocadas musicas musica ranking'],
        ['Peça sua música', 'Mande seu pedido para a rádio', './#pedidos', 'peca pedido musica pedidos'],
        ['Contato', 'Telefone, WhatsApp, e-mail e endereço', './#contato', 'contato telefone whatsapp email endereco fale'],
        ['Anuncie na rádio', 'Divulgue sua marca na 104,9', './#apoiadores', 'anuncie anuncio anunciar publicidade propaganda'],
        ['Notícias', 'Todas as notícias do Sertão Central', 'noticias.php', 'noticias noticia jornalismo'],
    ];
    foreach ($secoes as [$t, $s, $u, $chaves]) {
        $alvo = bsc_norm($t . ' ' . $s . ' ' . $chaves);
        if (bsc_casa($alvo, $palavras)) bsc_add($grupos, 'Páginas do site', $t, $s, $u);
    }
}

$total = array_sum(array_map('count', $grupos));
$ordem = ['Notícias', 'Locutores', 'Programação', 'Apoiadores', 'Futebol', 'Mais tocadas', 'Páginas do site'];
uksort($grupos, fn($a, $b) => (array_search($a, $ordem) ?: 99) <=> (array_search($b, $ordem) ?: 99));

nt_cabecalho([
    'site' => $site,
    'titulo' => ($busca !== '' ? 'Busca: ' . $busca . ' | ' : '') . $nomeRadio . ' 104,9',
    'descricao' => 'Busque notícias, locutores, programação, apoiadores e jogos no site da ' . $nomeRadio . ' 104,9.',
    'canonica' => nt_url_base() . 'busca.php',
]);
?>
  <main class="nt-page">
    <div class="container">
      <a href="./" class="nt-voltar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5 4 12l7 7 1.4-1.4L7.8 13H20v-2H7.8l4.6-4.6z"/></svg>Voltar para o site</a>
      <header class="nt-lista__head">
        <span class="eyebrow">Busca no site</span>
        <h1><?= $busca !== '' ? 'Resultados para “' . h($busca) . '”' : 'Buscar no site' ?></h1>
        <p>Procure notícias, locutores, programação, apoiadores, jogos e músicas.</p>
      </header>

      <?php if ($busca === ''): ?>
      <div class="nt-vazio"><h2>Digite o que você procura</h2><p>Por exemplo: o nome de um locutor, um programa, um apoiador ou uma notícia.</p></div>
      <?php elseif (!$grupos): ?>
      <div class="nt-vazio"><h2>Nenhum resultado para “<?= h($busca) ?>”</h2><p>Tente outras palavras ou veja <a href="noticias.php">todas as notícias</a>.</p></div>
      <?php else: ?>
      <p class="nt-busca-info"><?= $total ?> <?= $total === 1 ? 'resultado' : 'resultados' ?> para “<?= h($busca) ?>”</p>
      <?php foreach ($grupos as $grupo => $itens): ?>
      <section class="bsc-grupo" aria-label="<?= h($grupo) ?>">
        <h2><?= h($grupo) ?> <span><?= count($itens) ?></span></h2>
        <ul class="bsc-lista">
          <?php foreach ($itens as $it): ?>
          <li><a href="<?= h($it['url']) ?>"><strong><?= h($it['titulo']) ?></strong><?php if ($it['sub'] !== ''): ?><small><?= h($it['sub']) ?></small><?php endif; ?></a></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </main>
<?php
nt_rodape($site);
