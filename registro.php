<?php
/**
 * Recebe o aviso de visita enviado por js/visitas.js e grava em data/visitas.
 * Responde na hora (204) e só depois busca a cidade aproximada, para não
 * atrasar o site.
 */
declare(strict_types=1);
require __DIR__ . '/admin/visitas.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }

$ua  = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
$raw = (string) file_get_contents('php://input', false, null, 0, 4096);
$b   = json_decode($raw, true);

http_response_code(204);
// devolve a resposta e continua o trabalho em segundo plano
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
ignore_user_abort(true);

if (!is_array($b) || vis_robo($ua)) exit;

$tipo = (string) ($b['k'] ?? '');
$id   = preg_replace('~[^a-z0-9]~i', '', (string) ($b['id'] ?? ''));
if ($id === '' || strlen($id) > 24) exit;
$ts = time();

if ($tipo === 'p') {
    vis_gravar(['t' => $ts, 'k' => 'p', 'id' => $id], $ts);
    exit;
}
if ($tipo === 'f') {
    vis_gravar(['t' => $ts, 'k' => 'f', 'id' => $id,
        'du' => max(0, min(86400, (int) ($b['du'] ?? 0))), 'ou' => max(0, min(86400, (int) ($b['ou'] ?? 0)))], $ts);
    exit;
}
if ($tipo !== 'v') exit;

$vi = preg_replace('~[^a-z0-9]~i', '', (string) ($b['vi'] ?? ''));
if ($vi === '' || strlen($vi) > 32) $vi = substr(hash('sha256', date('Y-m-d') . '|' . vis_ip() . '|' . $ua), 0, 16);
[$fonte, $siteOrigem] = vis_fonte((string) ($b['r'] ?? ''), (string) ($b['u'] ?? ''), $ua, (string) ($_SERVER['HTTP_HOST'] ?? ''));

$linha = [
    't'   => $ts, 'k' => 'v', 'id' => $id, 'vi' => substr($vi, 0, 32), 'n' => empty($b['n']) ? 0 : 1,
    'p'   => vis_pagina((string) ($b['p'] ?? '/')),
    'fo'  => $fonte, 'rh' => mb_substr($siteOrigem, 0, 80),
    'd'   => vis_dispositivo($ua), 'so' => vis_sistema($ua), 'nav' => vis_navegador($ua),
];
$linha += vis_geo(vis_ip());
vis_gravar($linha, $ts);
vis_limpar_antigos();
