<?php
/**
 * API do painel administrativo.
 * Todas as ações (menos login/criação de conta) exigem sessão + token CSRF.
 */
declare(strict_types=1);
require __DIR__ . '/lib.php';
require __DIR__ . '/visitas.php';
require __DIR__ . '/noticias.php';

start_session();
header('X-Content-Type-Options: nosniff');

$acao   = $_GET['acao'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function body(): array
{
    $d = json_decode((string) file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

function valid_password(string $p): ?string
{
    if (mb_strlen($p) < 8) return 'A senha precisa ter pelo menos 8 caracteres.';
    if (mb_strlen($p) > 200) return 'Senha muito longa.';
    return null;
}

if ($metodo !== 'POST' && !in_array($acao, ['dados', 'visitas', 'visitas-csv', 'noticias'], true)) json_out(['erro' => 'Método não permitido.'], 405);

switch ($acao) {

    /* Primeiro acesso: cria o usuário administrador. */
    case 'criar-conta':
        check_csrf();
        if (has_account()) json_out(['erro' => 'O painel já tem um administrador.'], 403);
        $b = body();
        $user = str_field($b['usuario'] ?? '', 60);
        $pass = (string) ($b['senha'] ?? '');
        if ($user === '') json_out(['erro' => 'Informe um nome de usuário.'], 400);
        if ($e = valid_password($pass)) json_out(['erro' => $e], 400);
        write_auth($user, $pass);
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        json_out(['ok' => true]);

    case 'login':
        check_csrf();
        if (!has_account()) json_out(['erro' => 'Crie o acesso de administrador primeiro.'], 400);
        if (is_locked()) json_out(['erro' => 'Muitas tentativas. Aguarde 15 minutos e tente de novo.'], 429);
        $b    = body();
        $auth = read_auth();
        $ok   = hash_equals((string) ($auth['user'] ?? ''), (string) ($b['usuario'] ?? ''))
             && password_verify((string) ($b['senha'] ?? ''), (string) ($auth['hash'] ?? ''));
        if (!$ok) {
            register_fail();
            usleep(400000);
            json_out(['erro' => 'Usuário ou senha incorretos.'], 401);
        }
        clear_fails();
        if (password_needs_rehash($auth['hash'], PASSWORD_DEFAULT)) write_auth($auth['user'], (string) $b['senha'], $auth['nome'] ?? null);
        session_regenerate_id(true);
        $_SESSION['user'] = $auth['user'];
        json_out(['ok' => true]);

    case 'sair':
        check_csrf();
        $_SESSION = [];
        session_destroy();
        json_out(['ok' => true]);
}

/* ---------- Daqui para baixo, só logado ---------- */
if (!is_logged()) json_out(['erro' => 'Faça login novamente.'], 401);

switch ($acao) {

    case 'dados':
        $site = read_site();
        if (is_file(SITE_FILE) && precisa_grade($site)) {
            $site = sanitize_site(aplicar_grade($site));
            save_site($site); // guarda cópia da versão anterior em data/backups
        }
        $auth = read_auth();
        json_out(['site' => $site, 'rev' => site_rev(), 'usuario' => $_SESSION['user'], 'nome' => (string) ($auth['nome'] ?? '')]);

    case 'salvar':
        check_csrf();
        $b = body();
        if (!isset($b['site']) || !is_array($b['site'])) json_out(['erro' => 'Dados inválidos.'], 400);
        if (isset($b['rev']) && is_string($b['rev']) && !hash_equals(site_rev(), $b['rev'])) {
            json_out(['erro' => 'Este painel está desatualizado: o site já foi salvo em outra aba ou aparelho. Recarregue a página (F5) e refaça a alteração.', 'conflito' => true], 409);
        }
        $site = sanitize_site($b['site']);
        save_site($site);
        json_out(['ok' => true, 'site' => $site, 'rev' => site_rev()]);

    case 'upload':
        check_csrf();
        if (empty($_FILES['imagem'])) json_out(['erro' => 'Nenhuma imagem enviada.'], 400);
        json_out(['ok' => true, 'caminho' => handle_upload($_FILES['imagem'])]);

    /* Minha conta: nome, usuário e (opcional) nova senha. Sempre pede a senha atual. */
    case 'conta':
    case 'senha':
        check_csrf();
        $b    = body();
        $auth = read_auth();
        if (!password_verify((string) ($b['atual'] ?? ''), (string) ($auth['hash'] ?? ''))) {
            json_out(['erro' => 'A senha atual está incorreta.'], 400);
        }
        $user = str_field($b['usuario'] ?? '', 60);
        if ($user === '') json_out(['erro' => 'Informe o nome de usuário.'], 400);
        $nome = str_field($b['nome'] ?? '', 60);
        $nova = (string) ($b['nova'] ?? '');
        if ($nova !== '' && ($e = valid_password($nova))) json_out(['erro' => $e], 400);
        write_auth($user, $nova, $nome);
        $_SESSION['user'] = $user;
        session_regenerate_id(true);
        json_out(['ok' => true, 'usuario' => $user, 'nome' => $nome]);

    case 'upload-audio':
        check_csrf();
        json_out(['ok' => true, 'caminho' => handle_audio_upload($_FILES['audio'] ?? null), 'limite' => limite_audio()]);

    /* Notícias: publicadas na hora (não dependem do "Salvar alterações"). */
    case 'noticias':
        json_out(['lista' => nt_ler(), 'limiteAudio' => limite_audio()]);

    case 'noticia-salvar':
        check_csrf();
        $auth  = read_auth();
        $autor = trim((string) ($auth['nome'] ?? '')) ?: (string) $_SESSION['user'];
        try {
            json_out(['ok' => true, 'noticia' => nt_salvar(body(), $autor), 'lista' => nt_ler()]);
        } catch (InvalidArgumentException $e) {
            json_out(['erro' => $e->getMessage()], 400);
        } catch (RuntimeException $e) {
            json_out(['erro' => $e->getMessage()], 500);
        }

    case 'noticia-excluir':
        check_csrf();
        $id = preg_replace('~[^a-f0-9]~', '', (string) (body()['id'] ?? ''));
        try {
            if (!nt_excluir($id)) json_out(['erro' => 'Notícia não encontrada.'], 404);
        } catch (RuntimeException $e) {
            json_out(['erro' => $e->getMessage()], 500);
        }
        json_out(['ok' => true, 'lista' => nt_ler()]);

    /* Visitas ao site: resumo do período, planilha e limpeza. */
    case 'visitas':
        json_out(vis_resumo((string) ($_GET['periodo'] ?? 'hoje')));

    case 'visitas-csv':
        vis_csv((string) ($_GET['periodo'] ?? '30'));

    case 'visitas-apagar':
        check_csrf();
        if ((string) (body()['confirmar'] ?? '') !== 'APAGAR') json_out(['erro' => 'Confirmação inválida.'], 400);
        json_out(['ok' => true, 'apagados' => vis_apagar_tudo()]);
}

json_out(['erro' => 'Ação desconhecida.'], 404);
