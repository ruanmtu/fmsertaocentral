<?php
/**
 * Contador de visitas do site (sem serviços de terceiros para guardar dados).
 *
 * Cada visita vira uma linha JSON em data/visitas/AAAA-MM-DD.ndjson.
 * Nada de IP é guardado: só cidade/estado aproximados, a origem, o aparelho
 * e um código aleatório do navegador (para contar visitantes únicos).
 */
declare(strict_types=1);

if (!defined('VISITAS_DIR')) define('VISITAS_DIR', __DIR__ . '/../data/visitas');
const VISITAS_FUSO     = 'America/Fortaleza';
const VISITAS_RETENCAO = 400;               // dias guardados
const VISITAS_MAX_DIA  = 40 * 1024 * 1024;  // limite de um arquivo diário

date_default_timezone_set(VISITAS_FUSO);

function vis_dir(): string
{
    if (!is_dir(VISITAS_DIR)) @mkdir(VISITAS_DIR, 0755, true);
    return VISITAS_DIR;
}

/* ---------- Leitura do aparelho e da origem ---------- */

function vis_robo(string $ua): bool
{
    return $ua === '' || (bool) preg_match('~bot|crawl|spider|slurp|preview|headless|lighthouse|pagespeed|curl|wget|python|java/|okhttp|go-http|facebookexternalhit|whatsapp/|monitor|uptime~i', $ua);
}

function vis_dispositivo(string $ua): string
{
    if (preg_match('~smart-?tv|tizen|web0s|webos|aftb|aftm|aftt|bravia|hbbtv|roku~i', $ua)) return 'TV';
    if (preg_match('~ipad|tablet|kindle|silk/|playbook~i', $ua) || (stripos($ua, 'android') !== false && stripos($ua, 'mobile') === false)) return 'Tablet';
    if (preg_match('~mobi|iphone|ipod|android|windows phone~i', $ua)) return 'Celular';
    return 'Computador';
}

function vis_sistema(string $ua): string
{
    foreach ([
        'Android' => '~android~i', 'iOS' => '~iphone|ipad|ipod~i', 'Windows' => '~windows~i',
        'ChromeOS' => '~cros~i', 'macOS' => '~mac os x|macintosh~i', 'Linux' => '~linux~i',
    ] as $nome => $re) if (preg_match($re, $ua)) return $nome;
    return 'Outro';
}

function vis_navegador(string $ua): string
{
    foreach ([
        'Instagram' => '~instagram~i', 'Facebook' => '~fban|fbav|fb_iab~i', 'Samsung Internet' => '~samsungbrowser~i',
        'Opera' => '~opr/|opera~i', 'Edge' => '~edg/|edga/|edgios/~i', 'Firefox' => '~firefox|fxios~i',
        'Chrome' => '~chrome|crios~i', 'Safari' => '~safari~i',
    ] as $nome => $re) if (preg_match($re, $ua)) return $nome;
    return 'Outro';
}

/** De onde a pessoa veio: link de campanha, rede social, buscador ou direto. */
function vis_fonte(string $ref, string $utm, string $ua, string $host): array
{
    $utm = trim(mb_substr($utm, 0, 40));
    $rh  = strtolower((string) parse_url($ref, PHP_URL_HOST));
    $rh  = preg_replace('~^www\.~', '', $rh);
    $proprio = $rh !== '' && ($rh === strtolower(preg_replace('~^www\.~', '', $host)));
    if ($proprio) $rh = '';
    $mapa = [
        'Google' => '~(^|\.)google\.|googleusercontent~', 'Instagram' => '~instagram\.com$~',
        'Facebook' => '~(facebook\.com|fb\.com|fb\.me)$~', 'WhatsApp' => '~whatsapp\.(com|net)$|wa\.me$~',
        'YouTube' => '~youtube\.com$|youtu\.be$~', 'TikTok' => '~tiktok\.com$~', 'X (Twitter)' => '~^t\.co$|twitter\.com$|^x\.com$~',
        'Threads' => '~threads\.net$~', 'Telegram' => '~telegram\.|^t\.me$~', 'Bing' => '~bing\.com$~',
        'Yahoo' => '~yahoo\.~', 'DuckDuckGo' => '~duckduckgo\.com$~', 'Kwai' => '~kwai~',
    ];
    if ($utm !== '') {
        foreach ($mapa as $nome => $re) if (preg_match($re, strtolower($utm) . '.com')) return [$nome, $rh];
        return [mb_convert_case($utm, MB_CASE_TITLE), $rh];
    }
    foreach ($mapa as $nome => $re) if ($rh !== '' && preg_match($re, $rh)) return [$nome, $rh];
    if ($rh !== '') return ['Outros sites', $rh];
    if (preg_match('~instagram~i', $ua)) return ['Instagram', ''];
    if (preg_match('~fban|fbav|fb_iab~i', $ua)) return ['Facebook', ''];
    if ($proprio) return ['Navegando no site', ''];
    return ['Direto (digitou ou favorito)', ''];
}

function vis_pagina(string $p): string
{
    $q = (string) parse_url($p, PHP_URL_QUERY);
    $p = '/' . ltrim(strtolower((string) parse_url($p, PHP_URL_PATH)), '/');
    $p = preg_replace('~/index\.html?$~', '/', $p);
    // notícia: guarda qual foi lida (só o código da notícia)
    if (str_ends_with($p, '/noticia.php') && preg_match('~(?:^|&)n=([a-z0-9-]{1,90})~', $q, $m)) $p .= '?n=' . $m[1];
    return mb_substr($p, 0, 120);
}

function vis_nome_pagina(string $p): string
{
    static $titulos = null;
    if (preg_match('~/noticia\.php\?n=([a-z0-9-]+)$~', $p, $m)) {
        if ($titulos === null) {
            $titulos = [];
            $j = @json_decode((string) @file_get_contents(__DIR__ . '/../data/noticias.json'), true);
            foreach ((array) ($j['lista'] ?? []) as $n) $titulos[$n['slug'] ?? ''] = $n['titulo'] ?? '';
        }
        return 'Notícia: ' . (($titulos[$m[1]] ?? '') !== '' ? $titulos[$m[1]] : $m[1]);
    }
    return [
        '/' => 'Página inicial', '/jogos.html' => 'Futebol (jogos)', '/player.html' => 'Player em janela',
        '/noticias.php' => 'Notícias (todas)', '/noticia.php' => 'Notícia',
    ][$p] ?? $p;
}

/* ---------- Localização aproximada pelo IP (o IP não é guardado) ---------- */

function vis_ip(): string
{
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
        foreach (explode(',', (string) ($_SERVER[$k] ?? '')) as $ip) {
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $ip;
        }
    }
    return '';
}

function vis_get_json(string $url): ?array
{
    $ctx = stream_context_create(['http' => ['timeout' => 2.5, 'ignore_errors' => true, 'header' => "User-Agent: fmsc-contador\r\n"]]);
    $r = @file_get_contents($url, false, $ctx);
    $j = is_string($r) ? json_decode($r, true) : null;
    return is_array($j) ? $j : null;
}

function vis_geo(string $ip): array
{
    $vazio = ['c' => '', 'uf' => '', 'pa' => ''];
    if ($ip === '') return $vazio;
    $chave = substr(hash('sha256', 'fmsc-geo|' . $ip), 0, 16);
    $arq   = vis_dir() . '/geo-cache.json';
    $cache = is_file($arq) ? (json_decode((string) @file_get_contents($arq), true) ?: []) : [];
    if (isset($cache[$chave]) && time() - (int) $cache[$chave]['t'] < 30 * 86400) return array_intersect_key($cache[$chave], $vazio) + $vazio;

    $g = null;
    $j = vis_get_json('http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,regionName,region,city&lang=pt-BR');
    if ($j && ($j['status'] ?? '') === 'success') $g = ['c' => (string) ($j['city'] ?? ''), 'uf' => (string) ($j['region'] ?? ''), 'pa' => (string) ($j['country'] ?? '')];
    if (!$g) {
        $j = vis_get_json('https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country,region,region_code,city');
        if ($j && !empty($j['success'])) $g = ['c' => (string) ($j['city'] ?? ''), 'uf' => (string) ($j['region_code'] ?? $j['region'] ?? ''), 'pa' => (string) ($j['country'] ?? '')];
    }
    if (!$g) return $vazio;
    if ($g['pa'] === 'Brazil') $g['pa'] = 'Brasil';
    $g = array_map(fn($v) => mb_substr($v, 0, 60), $g);

    if (count($cache) > 5000) $cache = array_slice($cache, -3000, null, true);
    $cache[$chave] = $g + ['t' => time()];
    @file_put_contents($arq, json_encode($cache, JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $g;
}

/* ---------- Gravação ---------- */

function vis_gravar(array $linha, int $ts): void
{
    $arq = vis_dir() . '/' . date('Y-m-d', $ts) . '.ndjson';
    if (is_file($arq) && filesize($arq) > VISITAS_MAX_DIA) return;
    @file_put_contents($arq, json_encode($linha, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
}

/** Apaga dias mais antigos que a retenção (roda no máximo uma vez por dia). */
function vis_limpar_antigos(): void
{
    $marca = vis_dir() . '/.limpeza';
    if (is_file($marca) && date('Y-m-d', (int) filemtime($marca)) === date('Y-m-d')) return;
    @touch($marca);
    $limite = date('Y-m-d', strtotime('-' . VISITAS_RETENCAO . ' days'));
    foreach (glob(vis_dir() . '/*.ndjson') ?: [] as $f) {
        if (basename($f, '.ndjson') < $limite) @unlink($f);
    }
}

/* ---------- Leitura e resumo para o painel ---------- */

/** Lê as linhas de um intervalo de dias [ini, fim] (timestamps). */
function vis_ler(int $ini, int $fim): array
{
    $linhas = [];
    for ($d = strtotime(date('Y-m-d', $ini)); $d <= $fim; $d = strtotime('+1 day', $d)) {
        $arq = vis_dir() . '/' . date('Y-m-d', $d) . '.ndjson';
        if (!is_file($arq)) continue;
        $fh = fopen($arq, 'r');
        if (!$fh) continue;
        while (($l = fgets($fh)) !== false) {
            $j = json_decode($l, true);
            if (is_array($j) && isset($j['t']) && $j['t'] >= $ini && $j['t'] <= $fim) $linhas[] = $j;
        }
        fclose($fh);
    }
    return $linhas;
}

/** Período escolhido no painel → [início, fim, rótulo, agrupar por hora?]. */
function vis_periodo(string $p): array
{
    $hoje = strtotime('today');
    switch ($p) {
        case 'ontem': return [$hoje - 86400, $hoje - 1, 'ontem', true];
        case '7':     return [strtotime('-6 days', $hoje), time(), 'últimos 7 dias', false];
        case '30':    return [strtotime('-29 days', $hoje), time(), 'últimos 30 dias', false];
        case '90':    return [strtotime('-89 days', $hoje), time(), 'últimos 90 dias', false];
        case 'mes':   return [strtotime(date('Y-m-01')), time(), 'este mês', false];
        default:      return [$hoje, time(), 'hoje', true];
    }
}

function vis_top(array $cont, int $max = 10): array
{
    arsort($cont);
    $out = [];
    foreach (array_slice($cont, 0, $max, true) as $k => $n) $out[] = ['nome' => (string) $k, 'n' => $n];
    $resto = array_sum(array_slice($cont, $max));
    if ($resto > 0) $out[] = ['nome' => 'Outros', 'n' => $resto, 'outros' => true];
    return $out;
}

/** Junta visitas (v), plays (p) e fim de página (f) e calcula os totais. */
function vis_contar(array $linhas): array
{
    $pv = []; $fim = []; $play = [];
    foreach ($linhas as $l) {
        $k = $l['k'] ?? '';
        if ($k === 'v') $pv[$l['id']] = $l;
        elseif ($k === 'p') $play[$l['id'] ?? ''] = true;
        elseif ($k === 'f') {
            $id = $l['id'] ?? '';
            $fim[$id] = [max((int) ($l['du'] ?? 0), $fim[$id][0] ?? 0), max((int) ($l['ou'] ?? 0), $fim[$id][1] ?? 0)];
        }
    }
    $vis = []; $novos = []; $ouvintes = []; $durs = []; $ouvindo = 0;
    foreach ($pv as $id => $l) {
        $vis[$l['vi']] = true;
        if (!empty($l['n'])) $novos[$l['vi']] = true;
        if (isset($play[$id])) $ouvintes[$l['vi']] = true;
        if (isset($fim[$id])) {
            if ($fim[$id][0] > 0) $durs[] = min($fim[$id][0], 4 * 3600);
            $ouvindo += min($fim[$id][1], 12 * 3600);
        }
    }
    return [
        'pv' => $pv, 'play' => $play, 'fim' => $fim,
        'visitas' => count($pv), 'visitantes' => count($vis), 'novos' => count($novos),
        'ouvintes' => count($ouvintes), 'plays' => count(array_intersect_key($play, $pv)),
        'tempoMedio' => $durs ? (int) round(array_sum($durs) / count($durs)) : 0,
        'ouvindo' => $ouvindo,
    ];
}

function vis_resumo(string $periodo): array
{
    [$ini, $fim, $rotulo, $porHora] = vis_periodo($periodo);
    $c = vis_contar(vis_ler($ini, $fim));

    // período anterior do mesmo tamanho, para comparar
    $dur = $fim - $ini;
    $antFim = $ini - 1;
    if ($periodo === 'hoje') $antFim = $ini - 86400 + (time() - $ini); // ontem até a mesma hora
    $ant = vis_contar(vis_ler($antFim - $dur, $antFim));

    $serie = [];
    if ($porHora) {
        for ($h = 0; $h < 24; $h++) $serie[$h] = ['rot' => sprintf('%02dh', $h), 'v' => 0, 'u' => []];
    } else {
        for ($d = strtotime(date('Y-m-d', $ini)); $d <= $fim; $d = strtotime('+1 day', $d)) {
            $serie[date('Y-m-d', $d)] = ['rot' => date('d/m', $d), 'dia' => (int) date('w', $d), 'v' => 0, 'u' => []];
        }
    }
    $horas = array_fill(0, 24, 0);
    $calor = array_fill(0, 7, array_fill(0, 24, 0));
    $fontes = $cidades = $estados = $paises = $disp = $so = $nav = $pags = $sites = [];
    foreach ($c['pv'] as $l) {
        $t = (int) $l['t'];
        $h = (int) date('G', $t);
        $chave = $porHora ? $h : date('Y-m-d', $t);
        if (isset($serie[$chave])) { $serie[$chave]['v']++; $serie[$chave]['u'][$l['vi']] = true; }
        $horas[$h]++;
        $calor[(int) date('w', $t)][$h]++;
        $fontes[$l['fo'] ?? '?'] = ($fontes[$l['fo'] ?? '?'] ?? 0) + 1;
        if (!empty($l['rh'])) $sites[$l['rh']] = ($sites[$l['rh']] ?? 0) + 1;
        $cid = trim(($l['c'] ?? '') . (($l['uf'] ?? '') !== '' ? ' – ' . $l['uf'] : ''));
        $cidades[$cid !== '' ? $cid : 'Não identificada'] = ($cidades[$cid !== '' ? $cid : 'Não identificada'] ?? 0) + 1;
        $uf = ($l['uf'] ?? '') !== '' ? $l['uf'] : 'Não identificado';
        $estados[$uf] = ($estados[$uf] ?? 0) + 1;
        $pa = ($l['pa'] ?? '') !== '' ? $l['pa'] : 'Não identificado';
        $paises[$pa] = ($paises[$pa] ?? 0) + 1;
        $disp[$l['d'] ?? 'Outro'] = ($disp[$l['d'] ?? 'Outro'] ?? 0) + 1;
        $so[$l['so'] ?? 'Outro'] = ($so[$l['so'] ?? 'Outro'] ?? 0) + 1;
        $nav[$l['nav'] ?? 'Outro'] = ($nav[$l['nav'] ?? 'Outro'] ?? 0) + 1;
        $pg = vis_nome_pagina($l['p'] ?? '/');
        $pags[$pg] = ($pags[$pg] ?? 0) + 1;
    }
    $serieOut = array_values(array_map(fn($s) => ['rot' => $s['rot'], 'v' => $s['v'], 'u' => count($s['u'])] + (isset($s['dia']) ? ['dia' => $s['dia']] : []), $serie));

    // últimas visitas (mais recentes primeiro)
    $ult = array_slice(array_reverse(array_values($c['pv'])), 0, 60);
    $ultimas = array_map(fn($l) => [
        't' => (int) $l['t'], 'pagina' => vis_nome_pagina($l['p'] ?? '/'), 'fonte' => $l['fo'] ?? '',
        'site' => $l['rh'] ?? '', 'cidade' => trim(($l['c'] ?? '') . (($l['uf'] ?? '') !== '' ? ' – ' . $l['uf'] : '')),
        'disp' => $l['d'] ?? '', 'so' => $l['so'] ?? '', 'nav' => $l['nav'] ?? '', 'novo' => !empty($l['n']),
        'ouviu' => isset($c['play'][$l['id']]), 'tempo' => $c['fim'][$l['id']][0] ?? 0,
    ], $ult);

    // agora no site: visitantes com atividade nos últimos 5 minutos
    $agora = [];
    foreach (vis_ler(time() - 300, time()) as $l) if (($l['k'] ?? '') === 'v') $agora[$l['vi']] = true;

    unset($c['pv'], $c['play'], $c['fim'], $ant['pv'], $ant['play'], $ant['fim']);
    return [
        'periodo' => $periodo, 'rotulo' => $rotulo, 'porHora' => $porHora,
        'totais' => $c, 'anterior' => $ant, 'agora' => count($agora),
        'serie' => $serieOut, 'horas' => $horas, 'calor' => $calor,
        'fontes' => vis_top($fontes), 'sites' => vis_top($sites, 8), 'cidades' => vis_top($cidades), 'estados' => vis_top($estados, 8),
        'paises' => vis_top($paises, 6), 'dispositivos' => vis_top($disp), 'sistemas' => vis_top($so, 6),
        'navegadores' => vis_top($nav, 6), 'paginas' => vis_top($pags, 8), 'ultimas' => $ultimas,
        'desde' => vis_primeiro_dia(),
    ];
}

function vis_primeiro_dia(): string
{
    $f = glob(vis_dir() . '/*.ndjson') ?: [];
    sort($f);
    return $f ? basename($f[0], '.ndjson') : '';
}

/** Planilha (CSV) com cada visita do período. */
function vis_csv(string $periodo): never
{
    [$ini, $fim, $rotulo] = vis_periodo($periodo);
    $c = vis_contar(vis_ler($ini, $fim));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="visitas-' . date('Y-m-d') . '-' . preg_replace('~\W+~', '', $periodo) . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Data', 'Hora', 'Página', 'Origem', 'Site de origem', 'Cidade', 'Estado', 'País', 'Aparelho', 'Sistema', 'Navegador', 'Visitante novo', 'Ouviu a rádio', 'Tempo na página (s)', 'Tempo ouvindo (s)'], ';');
    foreach ($c['pv'] as $id => $l) {
        fputcsv($out, [
            date('d/m/Y', (int) $l['t']), date('H:i', (int) $l['t']), vis_nome_pagina($l['p'] ?? '/'), $l['fo'] ?? '', $l['rh'] ?? '',
            $l['c'] ?? '', $l['uf'] ?? '', $l['pa'] ?? '', $l['d'] ?? '', $l['so'] ?? '', $l['nav'] ?? '',
            !empty($l['n']) ? 'sim' : 'não', isset($c['play'][$id]) ? 'sim' : 'não', $c['fim'][$id][0] ?? '', $c['fim'][$id][1] ?? '',
        ], ';');
    }
    exit;
}

function vis_apagar_tudo(): int
{
    $n = 0;
    foreach (glob(vis_dir() . '/*.ndjson') ?: [] as $f) if (@unlink($f)) $n++;
    return $n;
}
