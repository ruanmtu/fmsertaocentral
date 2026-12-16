<?php
/**
 * Funções comuns do painel administrativo.
 */
declare(strict_types=1);

const DATA_DIR    = __DIR__ . '/../data';
const SITE_FILE   = DATA_DIR . '/site.json';         // gravado pelo painel no servidor
const DEFAULT_FILE = DATA_DIR . '/site.default.json'; // conteúdo inicial que vem do GitHub
const AUTH_FILE   = DATA_DIR . '/auth.php';
const TRIES_FILE  = DATA_DIR . '/tentativas.json';
const BACKUP_DIR  = DATA_DIR . '/backups';
const UPLOAD_DIR  = __DIR__ . '/../uploads';
const UPLOAD_URL  = 'uploads/';
const MAX_UPLOAD  = 3 * 1024 * 1024; // 3 MB
const MAX_TRIES   = 5;               // tentativas de login
const LOCK_TIME   = 15 * 60;         // bloqueio de 15 minutos

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('fmsc_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    // expira após 8 horas de inatividade
    if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 8 * 3600) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last'] = time();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        json_out(['erro' => 'Sessão expirada. Recarregue a página.'], 403);
    }
}

function is_logged(): bool
{
    return !empty($_SESSION['user']);
}

function has_account(): bool
{
    return is_file(AUTH_FILE);
}

function read_auth(): array
{
    if (!has_account()) return [];
    $a = include AUTH_FILE;
    return is_array($a) ? $a : [];
}

function write_auth(string $user, string $password = '', ?string $nome = null): void
{
    $old  = read_auth();
    // senha vazia = mantém a senha atual (só troca nome/usuário)
    $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : (string) ($old['hash'] ?? '');
    $data = ['user' => $user, 'hash' => $hash, 'nome' => $nome ?? (string) ($old['nome'] ?? '')];
    $php  = "<?php\n// Gerado pelo painel. Não edite.\nreturn " . var_export($data, true) . ";\n";
    write_file_atomic(AUTH_FILE, $php);
    if (function_exists('opcache_invalidate')) @opcache_invalidate(AUTH_FILE, true);
}

function write_file_atomic(string $file, string $content): void
{
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $content, LOCK_EX) === false || !rename($tmp, $file)) {
        @unlink($tmp);
        json_out(['erro' => 'Não foi possível gravar os dados. Verifique as permissões da pasta "data".'], 500);
    }
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------- Limite de tentativas de login (por IP) ---------- */

function client_key(): string
{
    return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|fmsc');
}

function read_tries(): array
{
    $t = is_file(TRIES_FILE) ? json_decode((string) file_get_contents(TRIES_FILE), true) : [];
    $t = is_array($t) ? $t : [];
    $now = time();
    return array_filter($t, fn($v) => is_array($v) && ($now - ($v['t'] ?? 0)) < LOCK_TIME);
}

function is_locked(): bool
{
    $t = read_tries()[client_key()] ?? null;
    return $t && $t['n'] >= MAX_TRIES;
}

function register_fail(): void
{
    $t = read_tries();
    $k = client_key();
    $t[$k] = ['n' => ($t[$k]['n'] ?? 0) + 1, 't' => time()];
    @file_put_contents(TRIES_FILE, json_encode($t), LOCK_EX);
}

function clear_fails(): void
{
    $t = read_tries();
    unset($t[client_key()]);
    @file_put_contents(TRIES_FILE, json_encode($t), LOCK_EX);
}

/* ---------- Conteúdo do site ---------- */

function read_site(): array
{
    foreach ([SITE_FILE, DEFAULT_FILE] as $f) {
        $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (is_array($d)) return $d;
    }
    return [];
}

/*
 * Grade oficial da rádio: quando o site gravado é de uma versão anterior da grade,
 * troca programação e locutores pelos do modelo (site.default.json) uma única vez.
 * Fotos já enviadas são mantidas para locutores de mesmo nome.
 */
const GRADE_ATUAL = 8; // 8 = textos curtos dos destaques, 2 = programação e locutores, 3 = contato e redes, 4 = logos 16:9 e destaque, 5 = slogan, 6 = Refis, 7 = chamada do Refis

function precisa_grade(array $site): bool
{
    return (int) ($site['grade'] ?? 0) < GRADE_ATUAL;
}

function aplicar_grade(array $site): array
{
    $def = json_decode((string) @file_get_contents(DEFAULT_FILE), true);
    if (!is_array($def) || empty($def['programacao'])) return $site;
    $chave = fn($n) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $n)));
    $fotos = [];
    foreach ($site['locutores'] ?? [] as $l) {
        if (!empty($l['foto'])) $fotos[$chave($l['nome'] ?? '')] = $l;
    }
    $versao = (int) ($site['grade'] ?? 0);
    if ($versao < 3) {
        $site['geral']['whatsapp'] = $def['geral']['whatsapp'] ?? '';
        foreach (['telefone', 'email', 'endereco'] as $k) $site['contato'][$k] = $def['contato'][$k] ?? '';
        $site['redes'] = $def['redes'] ?? [];
    }
    if ($versao < 5 && ($site['geral']['heroTitulo'] ?? '') === 'A rádio que é a' && ($site['geral']['heroDestaque'] ?? '') === 'cara do Sertão') {
        $site['geral']['heroTitulo'] = 'O Sertão';
        $site['geral']['heroDestaque'] = 'ligado em você';
    }
    if ($versao < 6) {
        // primeiro destaque oficial: arte do Refis (Governo do Ceará); o card de exemplo sai do ar
        $site['anuncios'] = $site['anuncios'] ?? [];
        $refis = 'uploads/5aef3f5390b1ae3834b788b0.webp';
        $tem = false;
        foreach ($site['anuncios'] ?? [] as $i => $a) {
            // já existe um Refis cadastrado no painel (ou qualquer destaque com arte): não duplica
            if (($a['imagem'] ?? '') === $refis || stripos((string) ($a['titulo'] ?? ''), 'refis') !== false) $tem = true;
            if (($a['imagem'] ?? '') === '' && ($a['titulo'] ?? '') === 'Sua marca em destaque para todo o Sertão Central') $site['anuncios'][$i]['ativo'] = false;
        }
        if (!$tem) {
            array_unshift($site['anuncios'], ['titulo' => 'Refis Ceará: até 100% de desconto em multas e juros', 'texto' => '', 'link' => '', 'imagem' => $refis, 'ativo' => true]);
        }
    }
    if ($versao < 4) {
        // a área da logo passou a ser 16:9 (arte inteira, sem cortes): o zoom antigo não vale mais
        foreach ($site['apoiadores'] ?? [] as $i => $a) {
            $site['apoiadores'][$i]['z'] = 1; $site['apoiadores'][$i]['x'] = 0; $site['apoiadores'][$i]['y'] = 0;
        }
        foreach ($site['anuncios'] ?? [] as $i => $a) {
            $site['anuncios'][$i]['etiqueta'] = ''; $site['anuncios'][$i]['botao'] = '';
            if (($a['link'] ?? '') === '#contato') $site['anuncios'][$i]['link'] = '';
        }
    }
    if ($versao < 7) {
        foreach ($site['anuncios'] ?? [] as $i => $a) {
            $ehRefis = ($a['imagem'] ?? '') === 'uploads/5aef3f5390b1ae3834b788b0.webp' || stripos((string) ($a['titulo'] ?? ''), 'refis') !== false;
            if ($ehRefis && ($a['etiqueta'] ?? '') === '') $site['anuncios'][$i]['etiqueta'] = 'Oportunidade';
        }
    }
    if ($versao < 8) {
        // textos dos destaques mais curtos (só troca se ainda estiver o texto padrão antigo)
        $curtos = [
            'Programação sem parar, do amanhecer à madrugada.' => 'Programação sem parar, de dia e de noite.',
            'As notícias que importam para a nossa gente, em primeira mão.' => 'As notícias da nossa região em primeira mão.',
            'Mande seu recado e peça aquela música que marca o seu dia.' => 'Mande seu recado e peça a sua música.',
            'No rádio, no celular ou no computador — sempre com você.' => 'No rádio, no celular ou no computador.',
        ];
        foreach ($site['destaques'] ?? [] as $i => $d) {
            $t = (string) ($d['texto'] ?? '');
            if (isset($curtos[$t])) $site['destaques'][$i]['texto'] = $curtos[$t];
        }
    }
    if ($versao >= 2) { $site['grade'] = GRADE_ATUAL; return $site; }
    $site['programacao'] = $def['programacao'];
    $site['locutores'] = array_map(function ($l) use ($fotos, $chave) {
        $antigo = $fotos[$chave($l['nome'])] ?? null;
        if ($antigo) {
            foreach (['foto', 'z', 'x', 'y'] as $k) if (isset($antigo[$k])) $l[$k] = $antigo[$k];
        }
        return $l;
    }, $def['locutores'] ?? []);
    $site['grade'] = GRADE_ATUAL;
    return $site;
}

function str_field($v, int $max = 500): string
{
    if (!is_string($v) && !is_numeric($v)) return '';
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $v) ?? '');
    return mb_substr($v, 0, $max);
}

function url_field($v): string
{
    $v = str_field($v, 500);
    if ($v === '') return '';
    if (!preg_match('~^https?://~i', $v)) $v = 'https://' . $v;
    return filter_var($v, FILTER_VALIDATE_URL) ? $v : '';
}

function upload_field($v): string
{
    $v = str_field($v, 200);
    return preg_match('~^uploads/[a-f0-9]{16,40}\.(jpg|png|webp|gif|avif)$~', $v) ? $v : '';
}

/** Áudio das "mais tocadas": arquivo enviado pelo painel ou link https direto. */
function audio_field($v): string
{
    $v = str_field($v, 500);
    if (preg_match('~^uploads/[a-f0-9]{16,40}\.(mp3|m4a|aac|ogg|oga|wav)$~', $v)) return $v;
    return preg_match('~^https://[^\s"\'<>]+$~i', $v) && filter_var($v, FILTER_VALIDATE_URL) ? $v : '';
}

function date_field($v): string
{
    $v = str_field($v, 10);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) return '';
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : '';
}

function time_team($t): array
{
    $t = is_array($t) ? $t : [];
    $g = $t['gols'] ?? '';
    return [
        'nome'   => str_field($t['nome'] ?? '', 40),
        'sigla'  => mb_strtoupper(str_field($t['sigla'] ?? '', 4)),
        'escudo' => upload_field($t['escudo'] ?? ''),
        'gols'   => ($g === '' || $g === null || !is_numeric($g)) ? '' : (string) max(0, min(99, (int) $g)),
    ];
}

function time_field($v): string
{
    $v = str_field($v, 5);
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : '00:00';
}

function list_field($v, callable $map, int $max = 200): array
{
    if (!is_array($v)) return [];
    $out = [];
    foreach (array_slice(array_values($v), 0, $max) as $item) {
        if (is_array($item)) $out[] = $map($item);
    }
    return $out;
}

/** Valida e limpa tudo que vem do painel antes de gravar. */
function sanitize_site(array $in): array
{
    $g = $in['geral'] ?? [];
    $site = [
        'geral' => [
            'nome'         => str_field($g['nome'] ?? '', 80) ?: 'FM Sertão Central',
            'frequencia'   => str_field($g['frequencia'] ?? '', 10),
            'streamUrl'    => url_field($g['streamUrl'] ?? ''),
            'whatsapp'     => preg_replace('/\D/', '', (string) ($g['whatsapp'] ?? '')) ?: '',
            'heroTag'      => str_field($g['heroTag'] ?? '', 40),
            'heroTitulo'   => str_field($g['heroTitulo'] ?? '', 80),
            'heroDestaque' => str_field($g['heroDestaque'] ?? '', 80),
            'heroTexto'    => str_field($g['heroTexto'] ?? '', 400),
        ],
        'destaques' => list_field($in['destaques'] ?? [], fn($d) => [
            'titulo' => str_field($d['titulo'] ?? '', 60),
            'texto'  => str_field($d['texto'] ?? '', 200),
        ], 4),
        'grade'       => max(0, min(99, (int) ($in['grade'] ?? 0))),
        'programacao' => [],
        'locutores' => list_field($in['locutores'] ?? [], fn($l) => [
            'nome'     => str_field($l['nome'] ?? '', 80),
            'programa' => str_field($l['programa'] ?? '', 80),
            'foto'     => upload_field($l['foto'] ?? ''),
            'z'        => round(max(0.3, min(3, (float) ($l['z'] ?? 1))), 3),
            'x'        => round(max(-100, min(100, (float) ($l['x'] ?? 0))), 2),
            'y'        => round(max(-100, min(100, (float) ($l['y'] ?? 4))), 2),
        ], 40),
        'apoiadores' => list_field($in['apoiadores'] ?? [], fn($a) => [
            'nome'      => str_field($a['nome'] ?? '', 80),
            'categoria' => str_field($a['categoria'] ?? '', 40),
            'descricao' => str_field($a['descricao'] ?? '', 200),
            'link'      => url_field($a['link'] ?? ''),
            'logo'      => upload_field($a['logo'] ?? ''),
            'z'         => round(max(0.3, min(3, (float) ($a['z'] ?? 1))), 3),
            'x'         => round(max(-100, min(100, (float) ($a['x'] ?? 0))), 2),
            'y'         => round(max(-100, min(100, (float) ($a['y'] ?? 0))), 2),
            'master'    => !empty($a['master']),
            'ativo'     => !empty($a['ativo']),
        ], 300),
        'anuncios' => list_field($in['anuncios'] ?? [], fn($a) => [
            'etiqueta' => str_field($a['etiqueta'] ?? '', 30),
            'titulo'   => str_field($a['titulo'] ?? '', 90),
            'texto'    => str_field($a['texto'] ?? '', 260),
            'botao'    => str_field($a['botao'] ?? '', 30),
            'link'     => preg_match('/^#[a-z0-9-]{1,40}$/i', trim((string) ($a['link'] ?? ''))) ? trim($a['link']) : url_field($a['link'] ?? ''),
            'imagem'   => upload_field($a['imagem'] ?? ''),
            'ativo'    => !empty($a['ativo']),
        ], 20),
        'apoiadoresTexto' => [
            'titulo'    => str_field($in['apoiadoresTexto']['titulo'] ?? '', 100),
            'texto'     => str_field($in['apoiadoresTexto']['texto'] ?? '', 400),
            'ctaTitulo' => str_field($in['apoiadoresTexto']['ctaTitulo'] ?? '', 100),
            'ctaTexto'  => str_field($in['apoiadoresTexto']['ctaTexto'] ?? '', 400),
        ],
        'maisTocadas' => list_field($in['maisTocadas'] ?? [], fn($m) => [
            'musica'  => str_field($m['musica'] ?? '', 80),
            'artista' => str_field($m['artista'] ?? '', 80),
            'foto'    => upload_field($m['foto'] ?? ''),
            'audio'   => audio_field($m['audio'] ?? ''),
        ], 10),
        'contato' => [
            'telefone'     => str_field($in['contato']['telefone'] ?? '', 40),
            'email'        => filter_var(str_field($in['contato']['email'] ?? '', 120), FILTER_VALIDATE_EMAIL) ?: '',
            'endereco'     => str_field($in['contato']['endereco'] ?? '', 200),
            'textoAnuncio' => str_field($in['contato']['textoAnuncio'] ?? '', 400),
        ],
        'redes' => [
            'instagram' => url_field($in['redes']['instagram'] ?? ''),
            'facebook'  => url_field($in['redes']['facebook'] ?? ''),
            'tiktok'    => url_field($in['redes']['tiktok'] ?? ''),
            'x'         => url_field($in['redes']['x'] ?? ''),
            'youtube'   => url_field($in['redes']['youtube'] ?? ''),
        ],
    ];
    foreach (['semana', 'sabado', 'domingo'] as $dia) {
        $site['programacao'][$dia] = list_field($in['programacao'][$dia] ?? [], fn($p) => [
            'inicio'       => time_field($p['inicio'] ?? ''),
            'fim'          => time_field($p['fim'] ?? ''),
            'titulo'       => str_field($p['titulo'] ?? '', 80),
            'apresentador' => str_field($p['apresentador'] ?? '', 80),
        ], 48);
    }
    $site['locutores']  = array_values(array_filter($site['locutores'], fn($l) => $l['nome'] !== ''));
    $site['apoiadores'] = array_values(array_filter($site['apoiadores'], fn($a) => $a['nome'] !== ''));
    $site['jogos'] = array_values(array_filter(list_field($in['jogos'] ?? [], fn($j) => [
        'data'       => date_field($j['data'] ?? ''),
        'hora'       => time_field($j['hora'] ?? ''),
        'campeonato' => str_field($j['campeonato'] ?? '', 60),
        'casa'       => time_team($j['casa'] ?? []),
        'fora'       => time_team($j['fora'] ?? []),
        'onde'       => str_field($j['onde'] ?? '', 200),
        'radio'      => !empty($j['radio']),
    ], 300), fn($j) => $j['data'] !== '' && ($j['casa']['nome'] !== '' || $j['fora']['nome'] !== '')));
    $site['anuncios']   = array_values(array_filter($site['anuncios'], fn($a) => $a['titulo'] !== '' || $a['imagem'] !== ''));
    $site['maisTocadas'] = array_values(array_filter($site['maisTocadas'], fn($m) => $m['musica'] !== '' || $m['artista'] !== ''));
    return $site;
}

/* Versão do arquivo gravado: impede que uma aba antiga do painel salve por cima de outra. */
function site_rev(): string
{
    clearstatcache(true, SITE_FILE);
    return is_file(SITE_FILE) ? md5((string) file_get_contents(SITE_FILE)) : 'novo';
}

function save_site(array $site): void
{
    // guarda as últimas 20 versões, para desfazer erros
    if (!is_dir(BACKUP_DIR)) @mkdir(BACKUP_DIR, 0755, true);
    if (is_file(SITE_FILE) && is_dir(BACKUP_DIR)) {
        @copy(SITE_FILE, BACKUP_DIR . '/site-' . date('Ymd-His') . '.json');
        $old = glob(BACKUP_DIR . '/site-*.json') ?: [];
        sort($old);
        foreach (array_slice($old, 0, max(0, count($old) - 20)) as $f) @unlink($f);
    }
    write_file_atomic(SITE_FILE, json_encode($site, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/* ---------- Upload de imagens ---------- */

function handle_upload(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $msg = in_array($file['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'Imagem muito grande (máximo 3 MB).' : 'Falha no envio da imagem.';
        json_out(['erro' => $msg], 400);
    }
    if ($file['size'] > MAX_UPLOAD) json_out(['erro' => 'Imagem muito grande (máximo 3 MB).'], 400);

    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif'];
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if ($mime !== 'image/avif' && $mime !== 'image/heif') { // getimagesize nem sempre lê AVIF em PHP antigo
        if (!isset($types[$mime]) || @getimagesize($file['tmp_name']) === false) $mime = '';
    } else {
        $ini = (string) file_get_contents($file['tmp_name'], false, null, 4, 8);
        $mime = str_starts_with($ini, 'ftypavi') ? 'image/avif' : '';
    }
    if ($mime === '' || !isset($types[$mime])) {
        json_out(['erro' => 'Formato não aceito. Envie JPG, PNG, WEBP, AVIF ou GIF.'], 400);
    }
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        json_out(['erro' => 'Não foi possível salvar a imagem. Verifique as permissões da pasta "uploads".'], 500);
    }
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return UPLOAD_URL . $name;
}

/* ---------- Upload de áudio (mais tocadas) ---------- */

const MAX_AUDIO = 15 * 1024 * 1024; // 15 MB

function ini_bytes(string $k): int
{
    $v = trim((string) ini_get($k));
    if ($v === '') return 0;
    $n = (int) $v;
    return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
}

function limite_audio(): int
{
    $l = MAX_AUDIO;
    foreach (['upload_max_filesize', 'post_max_size'] as $k) { $b = ini_bytes($k); if ($b > 0) $l = min($l, $b); }
    return $l;
}

function handle_audio_upload(?array $file): string
{
    $mb = round(limite_audio() / 1048576, 1);
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $grande = !$file || in_array($file['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        json_out(['erro' => $grande ? "Arquivo de áudio muito grande (máximo {$mb} MB). Use um trecho menor da música." : 'Falha no envio do áudio.'], 400);
    }
    if ($file['size'] > limite_audio()) json_out(['erro' => "Arquivo de áudio muito grande (máximo {$mb} MB). Use um trecho menor da música."], 400);
    $types = [
        'audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/x-mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a',
        'audio/aac' => 'aac', 'audio/x-hx-aac-adts' => 'aac', 'audio/ogg' => 'ogg', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav',
        'video/mp4' => 'm4a', 'application/octet-stream' => '',
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = $types[$mime] ?? null;
    if ($ext === '') {
        // alguns MP3 sem cabeçalho ID3 são lidos como "octet-stream": confere a assinatura do arquivo
        $ini = (string) file_get_contents($file['tmp_name'], false, null, 0, 4);
        $ext = (str_starts_with($ini, 'ID3') || (strlen($ini) > 1 && ord($ini[0]) === 0xFF && (ord($ini[1]) & 0xE0) === 0xE0)) ? 'mp3' : null;
    }
    if (!$ext) json_out(['erro' => 'Formato de áudio não aceito. Envie MP3, M4A, OGG ou WAV.'], 400);
    if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        json_out(['erro' => 'Não foi possível salvar o áudio. Verifique as permissões da pasta "uploads".'], 500);
    }
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return UPLOAD_URL . $name;
}
