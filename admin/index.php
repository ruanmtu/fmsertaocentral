<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
start_session();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$modo = !has_account() ? 'criar' : (is_logged() ? 'painel' : 'login');
$csrf = csrf_token();
$v    = '?v=' . (@filemtime(__DIR__ . '/admin.js') ?: 1);
// o CSS do painel tem versão própria: sem ela o navegador guarda o arquivo antigo por dias
$vCss = '?v=' . (@filemtime(__DIR__ . '/admin.css') ?: 1);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf" content="<?= htmlspecialchars($csrf) ?>">
  <title>Painel — FM Sertão Central</title>
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <meta name="theme-color" content="#06100a">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/locutor.css<?= $v ?>">
  <link rel="stylesheet" href="../css/apoiador.css<?= $v ?>">
  <link rel="stylesheet" href="admin.css<?= $vCss ?>">
</head>
<body data-modo="<?= $modo ?>">

<?php if ($modo !== 'painel'): ?>
  <header class="auth__topo">
    <a href="../" class="auth__topo-logo" aria-label="FM Sertão Central 104,9 — voltar ao site"><img src="../assets/img/logo-sem-sombra.webp" alt="FM Sertão Central 104,9" width="140" height="48"></a>
    <a href="../" class="auth__topo-voltar">Voltar ao site</a>
  </header>

  <!-- ===== Login / primeiro acesso ===== -->
  <main class="auth">
    <span class="auth__glow auth__glow--1" aria-hidden="true"></span>
    <span class="auth__glow auth__glow--2" aria-hidden="true"></span>

    <div class="auth__shell">
      <!-- Vitrine da marca (só no computador) -->
      <section class="auth__hero">
        <img src="../assets/img/logo-contorno.webp?v=2" alt="FM Sertão Central 104,9" class="auth__hero-logo" width="200" height="70">
        <div class="auth__art" aria-hidden="true">
          <span class="auth__ring"></span><span class="auth__ring auth__ring--2"></span><span class="auth__ring auth__ring--3"></span>
          <img src="../assets/img/icon-512.png" alt="" width="150" height="150">
        </div>
        <span class="auth__pill"><i></i>Painel de gestão · 104,9 FM</span>
        <h2>Tudo da rádio,<br><span>num só lugar.</span></h2>
        <ul class="auth__feats">
          <li><svg viewBox="0 0 24 24"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V9h14z"/></svg>Programação e locutores</li>
          <li><svg viewBox="0 0 24 24"><path d="M12 21.4 10.6 20C5.4 15.4 2 12.3 2 8.5 2 5.4 4.4 3 7.5 3c1.7 0 3.4.8 4.5 2.1C13.1 3.8 14.8 3 16.5 3 19.6 3 22 5.4 22 8.5c0 3.8-3.4 6.9-8.6 11.5z"/></svg>Apoiadores e propagandas</li>
          <li><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0-9 9v7a2 2 0 0 0 2 2h2v-8H5v-1a7 7 0 0 1 14 0v1h-2v8h2a2 2 0 0 0 2-2v-7a9 9 0 0 0-9-9z"/></svg>Streaming e WhatsApp do estúdio</li>
        </ul>
        <div class="auth__eq" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
      </section>

      <!-- Formulário -->
      <form class="auth__card" id="authForm" data-acao="<?= $modo === 'criar' ? 'criar-conta' : 'login' ?>">
        <img src="../assets/img/logo-contorno.webp?v=2" alt="FM Sertão Central 104,9" class="auth__logo" width="240" height="84">
        <span class="auth__kicker"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1 3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5z"/></svg>Área restrita</span>
        <?php if ($modo === 'criar'): ?>
          <h1>Bem-vindo ao painel</h1>
          <p class="muted">Primeiro acesso: crie o usuário e a senha de administrador. Guarde bem esses dados.</p>
        <?php else: ?>
          <h1>Que bom te ver de novo</h1>
          <p class="muted">Entre para atualizar o site da rádio.</p>
        <?php endif; ?>
        <label>Usuário
          <span class="field">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z"/></svg>
            <input type="text" name="usuario" autocomplete="username" placeholder="Seu usuário" required autofocus>
          </span>
        </label>
        <label>Senha
          <span class="field">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-1V7a5 5 0 0 0-5-5zm-3 5a3 3 0 0 1 6 0v3H9z"/></svg>
            <input type="password" name="senha" autocomplete="<?= $modo === 'criar' ? 'new-password' : 'current-password' ?>" placeholder="<?= $modo === 'criar' ? 'Mínimo de 8 caracteres' : 'Sua senha' ?>" required minlength="<?= $modo === 'criar' ? 8 : 1 ?>">
            <button type="button" class="field__eye" data-olho aria-label="Mostrar senha" aria-pressed="false">
              <svg class="eye-on" viewBox="0 0 24 24"><path d="M12 5C6.5 5 2.7 9.3 1.5 12c1.2 2.7 5 7 10.5 7s9.3-4.3 10.5-7C21.3 9.3 17.5 5 12 5zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm0-6a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>
              <svg class="eye-off" viewBox="0 0 24 24"><path d="M2.8 2.8 1.4 4.2l3.2 3.2C2.9 8.8 1.9 10.6 1.5 12c1.2 2.7 5 7 10.5 7 1.8 0 3.4-.4 4.8-1.1l3 3 1.4-1.4zM12 16a4 4 0 0 1-3.8-5.2l1.6 1.6a2 2 0 0 0 1.8 1.8l1.6 1.6c-.4.1-.8.2-1.2.2zm0-11c5.5 0 9.3 4.3 10.5 7-.5 1.2-1.5 2.7-2.9 4l-3.7-3.7A4 4 0 0 0 11.7 8L8.9 5.4C9.9 5.2 10.9 5 12 5z"/></svg>
            </button>
          </span>
        </label>
        <?php if ($modo === 'criar'): ?>
          <label>Repita a senha
            <span class="field">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-1V7a5 5 0 0 0-5-5zm-3 5a3 3 0 0 1 6 0v3H9z"/></svg>
              <input type="password" name="senha2" autocomplete="new-password" placeholder="Digite a senha de novo" required minlength="8">
            </span>
          </label>
        <?php endif; ?>
        <p class="msg" id="authMsg" role="alert"></p>
        <button class="btn btn--primary btn--block auth__submit" type="submit">
          <span class="auth__spin" aria-hidden="true"></span>
          <span class="auth__label"><?= $modo === 'criar' ? 'Criar acesso e entrar' : 'Entrar no painel' ?></span>
          <svg class="auth__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M13 5l7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.2l-4.6-4.6z"/></svg>
        </button>
        <div class="auth__foot">
          <a href="../" class="auth__back"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5 4 12l7 7 1.4-1.4L7.8 13H20v-2H7.8l4.6-4.6z"/></svg>Voltar para o site</a>
          <span class="auth__secure"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1 3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5zm-1.4 15.4L6.6 12.4 8 11l2.6 2.6L16 8.2l1.4 1.4z"/></svg>Conexão protegida</span>
        </div>
      </form>
    </div>
  </main>

    <footer class="footer footer--painel auth__rodape">
        <div class="container footer__inner">
          <div class="footer__brand">
            <a href="../" target="_blank" rel="noopener" class="footer__logo" aria-label="FM Sertão Central 104,9 — início">
              <img src="../assets/img/logo-contorno.webp?v=2" alt="FM Sertão Central 104,9" width="268" height="96" loading="lazy">
            </a>
            <p>O Sertão ligado em você. Música, informação e companhia 24 horas por dia, no rádio e na internet.</p>
            <div class="social" aria-label="Redes sociais">
              <a href="#" aria-label="Instagram" data-rede="instagram" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M7.8 2h8.4A5.8 5.8 0 0 1 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8A5.8 5.8 0 0 1 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm-.2 2A3.6 3.6 0 0 0 4 7.6v8.8A3.6 3.6 0 0 0 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6A3.6 3.6 0 0 0 16.4 4H7.6zm9.65 1.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg></a>
              <a href="#" aria-label="Facebook" data-rede="facebook" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M14 8V6c0-.8.2-1.3 1.4-1.3H17V1.2C16.7 1.1 15.6 1 14.4 1 11.8 1 10 2.6 10 5.5V8H7v3.5h3V23h4V11.5h3.1l.5-3.5H14z"/></svg></a>
              <a href="#" aria-label="TikTok" data-rede="tiktok" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M16.6 2h-3.4v13.4a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.4 6.3V8.6a8 8 0 0 0 4.6 1.5V6.7A4.6 4.6 0 0 1 16.6 2z"/></svg></a>
              <a href="#" aria-label="X (Twitter)" data-rede="x" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M17.8 2.5h3.3l-7.2 8.2L22.4 21.5h-6.6l-5.2-6.8-5.9 6.8H1.4l7.7-8.8L1 2.5h6.8l4.7 6.2zm-1.2 17h1.8L6.6 4.3H4.6z"/></svg></a>
              <a href="#" aria-label="YouTube" data-rede="youtube" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12 31 31 0 0 0 1 16.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8zM9.7 15V9l5.8 3-5.8 3z"/></svg></a>
            </div>
          </div>

          <nav class="fcol" aria-label="Navegação">
            <h4>Navegação</h4>
            <a href="../#inicio" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 3 3 10.5V21h6.5v-6h5v6H21V10.5zm0 2.6 7 5.8V19h-2.5v-6h-9v6H5v-7.6z"/></svg></span>Início</a>
            <a href="../#programacao" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zM5 9h14v11H5zm2 2v2h2v-2zm4 0v2h2v-2zm4 0v2h2v-2z"/></svg></span>Programação</a>
            <a href="../jogos.html" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 3.3 2.6 1.9-1 3h-3.2l-1-3zM5.6 8.5l2 .4 1 3.1-1.5 2.3-2.4-.3A8 8 0 0 1 5.6 8.5zm12.8 0a8 8 0 0 1 .9 5.5l-2.4.3-1.5-2.3 1-3.1zM9.8 15.6h4.4l1.3 2.2a8 8 0 0 1-7 0z"/></svg></span>Futebol</a>
            <a href="../#locutores" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a4 4 0 0 1 4 4v5a4 4 0 0 1-8 0V6a4 4 0 0 1 4-4zm7 9a7 7 0 0 1-6 6.93V21h-2v-3.07A7 7 0 0 1 5 11h2a5 5 0 0 0 10 0z"/></svg></span>Locutores</a>
            <a href="../#apoiadores" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 21 3.6 12.6a5.2 5.2 0 0 1 7.4-7.4l1 1 1-1a5.2 5.2 0 0 1 7.4 7.4zm0-2.8 7-7a3.2 3.2 0 0 0-4.6-4.6L12 9 9.6 6.6A3.2 3.2 0 0 0 5 11.2z"/></svg></span>Apoiadores</a>
          </nav>

          <nav class="fcol" aria-label="Acesso rápido">
            <h4>Acesso rápido</h4>
            <a href="../player.html" class="flink" data-janela><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg></span>Ouvir ao vivo</a>
            <a href="../" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/></svg></span>Abrir o site</a>
            <a href="../#pedidos" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M19 3v12.5a3.5 3.5 0 1 1-2-3.16V7l-8 1.6v8.9a3.5 3.5 0 1 1-2-3.16V5.4z"/></svg></span>Peça sua música</a>
            <a href="../#apoiadores" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M3 10v4h3l5 4V6L6 10zm13.5-3.7-1.4 1.4a6 6 0 0 1 0 8.6l1.4 1.4a8 8 0 0 0 0-11.4zM14 9a3 3 0 0 1 0 6z"/></svg></span>Anuncie na rádio</a>
            <a href="#conta" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 12c5 0 9 2.2 9 5v3H3v-3c0-2.8 4-5 9-5z"/></svg></span>Minha conta</a>
          </nav>

          <div class="fcol">
            <h4>Fale com a rádio</h4>
            <a href="#" class="flink" id="ftWhats" target="_blank" rel="noopener"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg></span><span data-c="telefone">WhatsApp</span></a>
            <a href="#" class="flink" id="ftEmail"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm0 4.2V18h16V8.2l-8 5-8-5zM4.6 6 12 10.6 19.4 6H4.6z"/></svg></span>E-mail</a>
            <a href="#contato" class="flink" id="ftEndereco" target="_blank" rel="noopener"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a7 7 0 0 1 7 7c0 5.25-7 13-7 13S5 14.25 5 9a7 7 0 0 1 7-7zm0 4.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z"/></svg></span>Localização</a>
            <div class="flink flink--info"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20zm0 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm1 3v4.6l3.4 3.4-1.4 1.4-4-4V7z"/></svg></span><span><small>No ar</small><strong>24 horas por dia</strong></span></div>
          </div>
        </div>

        <div class="container footer__bottom">
          <p>© <span id="year"></span> <span data-c="nome">FM Sertão Central</span> 104,9 | Todos os direitos reservados.</p>
          <p>Desenvolvido por <a href="https://instagram.com/ruanmtu_" target="_blank" rel="noopener" class="dev">Ruan Uchoa</a></p>
        </div>
      </footer>

<?php else: ?>
  <!-- ===== Painel ===== -->
  <div class="layout">
    <aside class="rail" id="side" aria-label="Menu do painel">
      <a href="#conta" class="rail__perfil" title="Minha conta">
        <span class="rail__avatar" id="railAvatar">FM</span>
        <span class="rail__marca"><b id="railNome">Administrador</b><small>Administrador do painel</small></span>
      </a>
      <label class="rail__busca" title="Buscar no menu">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.5 3a7.5 7.5 0 0 1 5.96 12.06l4.24 4.24-1.4 1.4-4.24-4.24A7.5 7.5 0 1 1 10.5 3zm0 2a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11z"/></svg>
        <input type="search" id="railBusca" placeholder="Procurar no menu…" autocomplete="off" aria-label="Buscar opção do menu">
      </label>
      <nav class="rail__nav side__nav" id="sideNav">
        <div class="rail__sec">
          <p class="rail__grupo"><span>Visão geral</span></p>
          <a href="#inicio" data-tab="inicio" data-busca="início painel resumo" title="Início"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M3 11 12 3l9 8v10h-6v-6H9v6H3z"/></svg></span><span class="rail__txt">Início</span></a>
          <a href="#visitas" data-tab="visitas" data-busca="visitas acessos estatísticas audiência ouvintes relatório origem aparelhos horários pico" title="Visitas ao site"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M4 20V10h3v10zm6.5 0V4h3v16zM17 20v-7h3v7z"/></svg><span class="count count--vivo" id="countAgora"></span></span><span class="rail__txt">Visitas</span></a>
        </div>
        <div class="rail__sec">
          <p class="rail__grupo"><span>Site</span></p>
          <a href="#geral" data-tab="geral" data-busca="rádio topo streaming whatsapp nome frequência slogan" title="Rádio e topo"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0-9 9v7a2 2 0 0 0 2 2h2v-8H5v-1a7 7 0 0 1 14 0v1h-2v8h2a2 2 0 0 0 2-2v-7a9 9 0 0 0-9-9z"/></svg></span><span class="rail__txt">Rádio</span></a>
          <a href="#destaques" data-tab="destaques" data-busca="destaques cartões cards" title="Destaques"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 2 15 9l7 .6-5.3 4.6L18.3 21 12 17.3 5.7 21l1.6-6.8L2 9.6 9 9z"/></svg></span><span class="rail__txt">Destaques</span></a>
          <a href="#publicidade" data-tab="publicidade" data-busca="em destaque anúncio publicidade refis arte banner" title="Em destaque"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M3 10v4a1 1 0 0 0 1 1h2l4 5h2V4h-2L6 9H4a1 1 0 0 0-1 1zm13.5 2A4.5 4.5 0 0 0 14 8v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg><span class="count" id="countAnuncios"></span></span><span class="rail__txt">Em destaque</span></a>
          <a href="#contato" data-tab="contato" data-busca="contato redes instagram telefone email endereço" title="Contato e redes"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/></svg></span><span class="rail__txt">Contato</span></a>
        </div>
        <div class="rail__sec">
          <p class="rail__grupo"><span>Conteúdo</span></p>
          <a href="#noticias" data-tab="noticias" data-busca="notícias noticias jornalismo matérias publicar postar reportagem" title="Notícias"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M5 4h11a2 2 0 0 1 2 2v1h1a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3V6a2 2 0 0 1 2-2zm13 5v9a1 1 0 0 0 1-1V9h-1zM6 7v3h5V7H6zm0 5v1.5h10V12H6zm0 3.5V17h10v-1.5H6zM13 7v1.5h3V7h-3z"/></svg><span class="count" id="countNoticias"></span></span><span class="rail__txt">Notícias</span></a>
          <a href="#tocadas" data-tab="tocadas" data-busca="mais tocadas músicas ranking top parada sucesso cantor play" title="Mais tocadas"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M7 3h10v2h4v3a5 5 0 0 1-4.6 5A5.6 5.6 0 0 1 13 16.6V19h3v2H8v-2h3v-2.4A5.6 5.6 0 0 1 7.6 13 5 5 0 0 1 3 8V5h4zm10 4v3.8A3 3 0 0 0 19 8V7zM5 7v1a3 3 0 0 0 2 2.8V7z"/></svg></span><span class="rail__txt">Mais tocadas</span></a>
          <a href="#programacao" data-tab="programacao" data-busca="programação grade horários programas" title="Programação"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zm-2 8h14v10H5z"/></svg></span><span class="rail__txt">Programação</span></a>
          <a href="#locutores" data-tab="locutores" data-busca="locutores apresentadores fotos" title="Locutores"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4 0-9 2-9 5v3h18v-3c0-3-5-5-9-5z"/></svg></span><span class="rail__txt">Locutores</span></a>
          <a href="#futebol" data-tab="futebol" data-busca="futebol jogos placar campeonato" title="Futebol: jogos"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 3.3 2.6 1.9-1 3h-3.2l-1-3zM5.6 8.5l2 .4 1 3.1-1.5 2.3-2.4-.3A8 8 0 0 1 5.6 8.5zm12.8 0a8 8 0 0 1 .9 5.5l-2.4.3-1.5-2.3 1-3.1zM9.8 15.6h4.4l1.3 2.2a8 8 0 0 1-7 0z"/></svg><span class="count" id="countJogos"></span></span><span class="rail__txt">Futebol</span></a>
          <a href="#apoiadores" data-tab="apoiadores" data-busca="apoiadores patrocinadores logos empresas" title="Apoiadores"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 21 3.5 12.5A5 5 0 0 1 12 5.6a5 5 0 0 1 8.5 6.9z"/></svg><span class="count" id="countApoiadores"></span></span><span class="rail__txt">Apoiadores</span></a>
        </div>
        <p class="rail__vazio" id="railVazio" hidden>Nada encontrado.</p>
      </nav>
      <div class="rail__foot">
        <a href="#conta" data-tab="conta" class="rail__conta" data-busca="minha conta usuário senha nome perfil" title="Minha conta"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 12c5 0 9 2.2 9 5v3H3v-3c0-2.8 4-5 9-5z"/></svg></span><span class="rail__txt">Minha conta</span></a>
        <a href="../" target="_blank" rel="noopener" class="rail__site" data-busca="ver site abrir" title="Ver o site"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/></svg></span><span class="rail__txt">Ver site</span></a>
        <button type="button" id="btnSair" data-busca="sair logout" title="Sair do painel"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5v-2H5V5h5zm6.6 4.4-1.4 1.4 2.2 2.2H9v2h8.4l-2.2 2.2 1.4 1.4L21.2 12z"/></svg></span><span class="rail__txt">Sair</span></button>
      </div>
    </aside>

    <div class="main">
      <header class="topbar">
        <a href="../" target="_blank" rel="noopener" class="topbar__logo" title="Abrir o site"><img src="../assets/img/logo-sem-sombra.webp" alt="FM Sertão Central 104,9" width="140" height="48"></a>
        <div class="topbar__title"><small>Painel de gestão</small><h1 id="pageTitle">Início</h1></div>
        <span class="status" id="saveStatus"></span>
        <button class="btn btn--primary" id="btnSalvar" disabled>Salvar alterações</button>
      </header>

      <div class="content" id="content">

        <!-- Início -->
        <section class="tab" data-tab="inicio">
          <div class="welcome">
            <div>
              <h2>Olá, <span id="userName"></span>!</h2>
              <p>Tudo o que você alterar aqui aparece no site depois de clicar em <strong>Salvar alterações</strong>.</p>
            </div>
            <a href="../" target="_blank" rel="noopener" class="btn btn--primary">Abrir o site ↗</a>
          </div>
          <div class="stats" id="stats"></div>
          <div class="shortcuts">
            <a href="#apoiadores" class="shortcut"><strong>+ Novo apoiador</strong><span>Cadastre uma empresa parceira com logo e link</span></a>
            <a href="#publicidade" class="shortcut"><strong>+ Novo destaque</strong><span>Arte quadrada 1080 × 1080 no topo do site</span></a>
            <a href="#programacao" class="shortcut"><strong>Atualizar programação</strong><span>Horários e programas de cada dia</span></a>
            <a href="#geral" class="shortcut"><strong>Streaming e WhatsApp</strong><span>Link do áudio ao vivo e número do estúdio</span></a>
          </div>
          <div class="alert" id="alertConfig" hidden></div>
        </section>

        <!-- Visitas -->
        <section class="tab" data-tab="visitas" hidden>
          <div class="vis-topo">
            <div>
              <h2>Visitas ao site</h2>
              <p class="muted" id="visDesde">Quem visitou, de onde veio, por qual aparelho e em que horário.</p>
            </div>
            <div class="vis-agora" title="Pessoas com o site aberto nos últimos 5 minutos"><span class="vis-agora__dot"></span><strong id="visAgora">0</strong> no site agora</div>
          </div>
          <div class="vis-filtros">
            <div class="seg" id="visPeriodo" role="tablist" aria-label="Período">
              <button type="button" data-p="hoje" class="is-on">Hoje</button>
              <button type="button" data-p="ontem">Ontem</button>
              <button type="button" data-p="7">7 dias</button>
              <button type="button" data-p="30">30 dias</button>
              <button type="button" data-p="mes">Este mês</button>
              <button type="button" data-p="90">90 dias</button>
            </div>
            <span class="vis-atual muted" id="visAtual"></span>
            <button type="button" class="btn btn--soft btn--sm" id="visAtualizar">Atualizar</button>
          </div>

          <div class="stats stats--vis" id="visTotais"></div>

          <div class="card">
            <div class="card__head"><h2 id="visSerieTit">Visitas por hora</h2><span class="muted" id="visSerieSub"></span></div>
            <div class="vis-serie" id="visSerie"></div>
          </div>

          <div class="vis-grid">
            <div class="card">
              <div class="card__head"><h2>Horários de pico</h2></div>
              <p class="vis-pico" id="visPico"></p>
              <div class="vis-horas" id="visHoras"></div>
            </div>
            <div class="card">
              <div class="card__head"><h2>Dia da semana × horário</h2><span class="muted">quanto mais forte, mais visitas</span></div>
              <div class="vis-calor" id="visCalor"></div>
            </div>
          </div>

          <div class="vis-grid vis-grid--3">
            <div class="card"><h2>De onde vieram</h2><div class="vis-lista" id="visFontes"></div></div>
            <div class="card"><h2>Cidades</h2><div class="vis-lista" id="visCidades"></div></div>
            <div class="card"><h2>Aparelhos</h2><div class="vis-lista" id="visDisp"></div></div>
            <div class="card"><h2>Páginas mais vistas</h2><div class="vis-lista" id="visPaginas"></div></div>
            <div class="card"><h2>Sistemas</h2><div class="vis-lista" id="visSistemas"></div></div>
            <div class="card"><h2>Navegadores</h2><div class="vis-lista" id="visNav"></div></div>
            <div class="card"><h2>Estados</h2><div class="vis-lista" id="visEstados"></div></div>
            <div class="card"><h2>Sites que trouxeram visitas</h2><div class="vis-lista" id="visSites"></div></div>
            <div class="card"><h2>Países</h2><div class="vis-lista" id="visPaises"></div></div>
          </div>

          <div class="card">
            <div class="card__head"><h2>Últimas visitas</h2><span class="muted">as 60 mais recentes do período</span></div>
            <div class="vis-tabela"><table id="visUltimas"></table></div>
          </div>

          <div class="card vis-gerenciar">
            <h2>Gerenciar</h2>
            <div class="vis-acoes">
              <div>
                <strong>Baixar planilha</strong>
                <p class="muted">Todas as visitas do período escolhido acima, para abrir no Excel.</p>
                <a class="btn btn--soft btn--sm" id="visCsv" href="api.php?acao=visitas-csv&amp;periodo=hoje">Baixar planilha (CSV)</a>
              </div>
              <div>
                <strong>Minhas visitas</strong>
                <p class="muted">Evita que você mesmo apareça nos números quando abre o site.</p>
                <label class="switch"><input type="checkbox" id="visNaoConta"><span></span> Não contar as visitas deste aparelho</label>
              </div>
              <div>
                <strong>Apagar histórico</strong>
                <p class="muted">Remove todas as visitas guardadas e começa a contar do zero.</p>
                <button type="button" class="btn btn--danger btn--sm" id="visApagar">Apagar todas as visitas</button>
              </div>
            </div>
            <p class="vis-nota">O contador é do próprio site: não usa Google Analytics. O endereço IP não é guardado; a cidade é aproximada (pela rede de internet) e pode aparecer a cidade do provedor. Robôs de busca e prévias de link não entram na conta. O histórico fica guardado por 400 dias.</p>
          </div>
        </section>

        <!-- Notícias -->
        <section class="tab" data-tab="noticias" hidden>
          <div id="ntListaView">
            <div class="card">
              <div class="card__head">
                <div>
                  <h2>Notícias</h2>
                  <p class="muted">Cada notícia ganha uma página própria no site. A data, a hora e o autor (o seu nome em <a href="#conta">Minha conta</a>) entram sozinhos ao publicar.</p>
                </div>
                <button type="button" class="btn btn--primary" id="ntNova">+ Nova notícia</button>
              </div>
              <div class="ntl-filtros">
                <div class="seg" id="ntFiltro">
                  <button type="button" data-f="todas" class="is-on">Todas</button>
                  <button type="button" data-f="pub">Publicadas</button>
                  <button type="button" data-f="rasc">Rascunhos</button>
                </div>
                <input type="search" id="ntBusca" placeholder="Procurar notícia…" aria-label="Procurar notícia">
              </div>
              <div class="ntl" id="ntAdminLista"></div>
            </div>
          </div>

          <div id="ntEditor" hidden>
            <div class="nted__topo">
              <button type="button" class="btn btn--ghost btn--sm" id="ntVoltar">← Voltar para a lista</button>
              <span class="nted__estado" id="ntEstado"></span>
            </div>
            <div class="nted">
              <div class="card nted__main">
                <label>Título <small id="ntTituloConta">0/160</small>
                  <textarea id="ntTitulo" rows="2" maxlength="160" placeholder="Ex.: Feira da agricultura familiar movimenta o centro neste sábado"></textarea></label>
                <label>Subtítulo <small>(a "linha fina" que aparece abaixo do título)</small>
                  <textarea id="ntSub" rows="2" maxlength="300" placeholder="Resumo em uma ou duas frases"></textarea></label>
                <div class="nted__texto">
                  <div class="nted__barra" role="toolbar" aria-label="Formatação">
                    <span>Texto da notícia</span>
                    <button type="button" data-fmt="negrito" title="Negrito (**texto**)"><b>N</b> Negrito</button>
                    <button type="button" data-fmt="intertitulo" title="Intertítulo (## Título)">T Intertítulo</button>
                    <button type="button" data-fmt="citacao" title="Citação (> fala)">❝ Citação</button>
                  </div>
                  <textarea id="ntTexto" rows="18" maxlength="30000" placeholder="Escreva a notícia aqui. Deixe uma linha em branco entre os parágrafos."></textarea>
                  <p class="nted__dica">Deixe uma <strong>linha em branco</strong> entre os parágrafos. Links (https://…) viram clicáveis.</p>
                </div>
              </div>
              <aside class="nted__side">
                <div class="card">
                  <h3>Publicação</h3>
                  <ul class="nted__info" id="ntInfo"></ul>
                  <div class="nted__acoes">
                    <button type="button" class="btn btn--primary btn--block" id="ntPublicar">Publicar agora</button>
                    <button type="button" class="btn btn--soft btn--block" id="ntRascunho">Salvar como rascunho</button>
                    <a class="btn btn--ghost btn--block" id="ntVer" href="#" target="_blank" rel="noopener" hidden>Ver no site ↗</a>
                    <button type="button" class="btn btn--link" id="ntExcluir" hidden>Excluir notícia</button>
                  </div>
                </div>
                <div class="card">
                  <h3>Imagem de capa</h3>
                  <div class="nted__capa" id="ntCapa" title="Arraste para enquadrar">
                    <label class="nted__capa-vazia"><svg viewBox="0 0 24 24"><path d="M9 3 7.2 5H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3.2L15 3zm3 5a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>Clique para enviar<br><small>JPG, PNG, WEBP ou AVIF · de preferência deitada (16:9)</small>
                      <input type="file" accept="image/png,image/jpeg,image/webp,image/avif,.avif" hidden data-capa></label>
                    <img class="nt-enq" alt="" draggable="false" hidden>
                  </div>
                  <div class="nted__enq" id="ntEnq" hidden>
                    <div class="person__zoom"><span>Tamanho</span><input type="range" min="30" max="400" step="1" id="ntZoom" aria-label="Tamanho da imagem"><b id="ntZoomV">100%</b></div>
                    <p class="person__dica">Arraste a imagem para enquadrar. A rodinha do mouse também aumenta e diminui. É assim que ela aparece no site.</p>
                    <div class="nted__enq-botoes">
                      <label class="btn btn--soft btn--sm">Trocar imagem<input type="file" accept="image/png,image/jpeg,image/webp,image/avif,.avif" hidden data-capa></label>
                      <button type="button" class="icon-btn" id="ntCentro" title="Voltar ao enquadramento padrão" aria-label="Voltar ao enquadramento padrão"><svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 11h3v2H3zm15 0h3v2h-3zM11 3h2v3h-2zm0 15h2v3h-2z"/></svg></button>
                      <button type="button" class="btn btn--link" id="ntSemCapa">Remover imagem</button>
                    </div>
                  </div>
                  <label>Legenda / crédito da foto <input id="ntLegenda" maxlength="200" placeholder="Ex.: Foto: Assessoria / Prefeitura"></label>
                </div>
                <div class="card">
                  <h3>Categoria</h3>
                  <input id="ntCat" maxlength="30" list="ntCats" placeholder="Ex.: Cidade" aria-label="Categoria">
                  <datalist id="ntCats"></datalist>
                  <div class="nted__cats" id="ntCatsSug"></div>
                </div>
              </aside>
            </div>
          </div>
        </section>

        <!-- Mais tocadas -->
        <section class="tab" data-tab="tocadas" hidden>
          <div class="card">
            <div class="card__head">
              <div>
                <h2>Mais tocadas</h2>
                <p class="muted">As 5 músicas do ranking da rádio. Coloque a foto do cantor, o nome da música e um trecho em áudio (MP3) para o ouvinte dar o play no site. Depois clique em <strong>Salvar alterações</strong>.</p>
              </div>
              <button type="button" class="btn btn--primary" id="addTocada">+ Adicionar música</button>
            </div>
            <div class="tcl__resumo" id="tclResumo"></div>
            <div class="tcl" id="listaTocadas"></div>
            <p class="tcl__dica" id="tclDica"></p>
          </div>
        </section>

        <!-- Geral -->
        <section class="tab" data-tab="geral" hidden>
          <div class="card">
            <h2>Dados da rádio</h2>
            <div class="grid-2">
              <label>Nome da rádio <input data-bind="geral.nome" maxlength="80"></label>
              <label>Frequência <input data-bind="geral.frequencia" maxlength="10" placeholder="104,9"></label>
            </div>
            <label>Link do streaming (áudio ao vivo)
              <input data-bind="geral.streamUrl" type="url" placeholder="https://servidor.com:8000/stream">
              <small>Fornecido pela empresa de streaming (Shoutcast, Icecast, Zeno, etc.).</small>
            </label>
            <label>WhatsApp do estúdio
              <input data-bind="geral.whatsapp" inputmode="tel" placeholder="55 88 99999-9999">
              <small>Com DDI (55) e DDD. Recebe os pedidos de música e os contatos de novos apoiadores.</small>
            </label>
          </div>
          <div class="card">
            <h2>Topo do site</h2>
            <label>Etiqueta <input data-bind="geral.heroTag" maxlength="40"></label>
            <div class="grid-2">
              <label>Título <input data-bind="geral.heroTitulo" maxlength="80"></label>
              <label>Parte destacada (em amarelo) <input data-bind="geral.heroDestaque" maxlength="80"></label>
            </div>
            <label>Texto <textarea data-bind="geral.heroTexto" rows="3" maxlength="400"></textarea></label>
          </div>
        </section>

        <!-- Destaques -->
        <section class="tab" data-tab="destaques" hidden>
          <div class="card">
            <h2>Cartões de destaque</h2>
            <p class="muted">Os 4 cartões logo abaixo do topo do site.</p>
            <div class="grid-2" id="listaDestaques"></div>
          </div>
        </section>

        <!-- Em destaque -->
        <section class="tab" data-tab="publicidade" hidden>
          <div class="card">
            <div class="card__head">
              <h2>Cards em destaque</h2>
              <button class="btn btn--primary" id="addAnuncio">+ Novo destaque</button>
            </div>
            <p class="muted">Aparecem no topo do site, já visíveis ao abrir a página. Com mais de um card visível, eles passam sozinhos a cada 7 segundos.
              <br><strong>Imagem:</strong> arte <strong>quadrada, 1080 × 1080 px</strong> (formato de post do Instagram). Ela aparece inteira. O título serve de descrição; sem imagem, o card mostra o título e o subtítulo.
              <br><strong>Link (opcional):</strong> ao clicar no card, abre esse endereço (site, Instagram ou WhatsApp). Deixe vazio para não ter link.</p>
            <div class="ads-admin" id="listaAnuncios"></div>
          </div>
        </section>

        <!-- Programação -->
        <section class="tab" data-tab="programacao" hidden>
          <div class="card">
            <div class="card__head">
              <h2>Programação</h2>
              <div class="seg" id="segDias">
                <button data-dia="semana" class="is-on">Segunda a Sexta</button>
                <button data-dia="sabado">Sábado</button>
                <button data-dia="domingo">Domingo</button>
              </div>
            </div>
            <p class="muted">O programa do horário atual aparece automaticamente como "No ar" no site. A lista é ordenada pelo horário ao salvar.</p>
            <div class="rows" id="listaProgramacao"></div>
            <button class="btn btn--soft" id="addPrograma">+ Adicionar programa</button>
          </div>
        </section>

        <!-- Locutores -->
        <section class="tab" data-tab="locutores" hidden>
          <div class="card">
            <div class="card__head">
              <h2>Locutores</h2>
              <button class="btn btn--soft" id="addLocutor">+ Adicionar locutor</button>
            </div>
            <div class="people" id="listaLocutores"></div>
          </div>
        </section>

        <!-- Futebol -->
        <section class="tab" data-tab="futebol" hidden>
          <div class="card">
            <div class="card__head">
              <div>
                <h2>Jogos de futebol</h2>
                <p class="muted">Aparecem na página inicial (seção Futebol) e na página <a href="../jogos.html" target="_blank" rel="noopener">jogos.html</a>.</p>
              </div>
              <button class="btn btn--primary" id="addJogo">+ Novo jogo</button>
            </div>
            <p class="muted"><strong>Placar:</strong> preencha durante ou depois do jogo; o jogo aparece como <em>ao vivo</em> por 2 horas a partir do horário.
              <strong>Onde assistir:</strong> separe os canais por vírgula (ex.: Globo, Premiere, CazéTV).
              <strong>Escudo:</strong> envie uma vez; nos próximos jogos do mesmo time ele é preenchido sozinho.</p>
            <div class="toolbar">
              <div class="seg" id="filtroJogos">
                <button type="button" data-f="proximos" class="is-on">Próximos</button>
                <button type="button" data-f="passados">Já passaram</button>
                <button type="button" data-f="todos">Todos</button>
              </div>
              <span class="spacer"></span>
              <button type="button" class="btn btn--ghost btn--sm" id="limparJogos">Apagar jogos com mais de 30 dias</button>
            </div>
            <datalist id="fxCamps"></datalist>
            <datalist id="fxTimes"></datalist>
            <div class="fx-adm-lista" id="listaJogos"></div>
          </div>
        </section>

        <!-- Apoiadores -->
        <section class="tab" data-tab="apoiadores" hidden>
          <div class="card">
            <div class="card__head">
              <h2>Apoiadores</h2>
              <button class="btn btn--primary" id="addApoiador">+ Novo apoiador</button>
            </div>
            <div class="toolbar">
              <input type="search" id="buscaApoiador" placeholder="Buscar apoiador…" aria-label="Buscar apoiador">
              <select id="filtroApoiador" aria-label="Filtrar">
                <option value="">Todos</option>
                <option value="master">Só master</option>
                <option value="ativos">Só visíveis</option>
                <option value="ocultos">Só ocultos</option>
              </select>
            </div>
            <div class="sponsors-admin" id="listaApoiadores"></div>
          </div>
          <div class="card">
            <h2>Textos da seção</h2>
            <label>Título <input data-bind="apoiadoresTexto.titulo" maxlength="100"></label>
            <label>Texto <textarea data-bind="apoiadoresTexto.texto" rows="2" maxlength="400"></textarea></label>
            <label>Título da chamada "Seja apoiador" <input data-bind="apoiadoresTexto.ctaTitulo" maxlength="100"></label>
            <label>Texto da chamada <textarea data-bind="apoiadoresTexto.ctaTexto" rows="2" maxlength="400"></textarea></label>
          </div>
        </section>

        <!-- Contato -->
        <section class="tab" data-tab="contato" hidden>
          <div class="card">
            <h2>Contato</h2>
            <div class="grid-2">
              <label>Telefone exibido <input data-bind="contato.telefone" maxlength="40"></label>
              <label>E-mail <input data-bind="contato.email" type="email" maxlength="120"></label>
            </div>
            <label>Endereço <input data-bind="contato.endereco" maxlength="200"></label>
            <label>Texto sobre anúncios <textarea data-bind="contato.textoAnuncio" rows="2" maxlength="400"></textarea></label>
          </div>
          <div class="card">
            <h2>Redes sociais</h2>
            <p class="muted">Deixe em branco para esconder o ícone.</p>
            <label>Instagram <input data-bind="redes.instagram" type="url" placeholder="https://instagram.com/suaradio"></label>
            <label>Facebook <input data-bind="redes.facebook" type="url" placeholder="https://facebook.com/suaradio"></label>
            <label>TikTok <input data-bind="redes.tiktok" type="url" placeholder="https://www.tiktok.com/@suaradio"></label>
            <label>X (Twitter) <input data-bind="redes.x" type="url" placeholder="https://x.com/suaradio"></label>
            <label>YouTube <input data-bind="redes.youtube" type="url" placeholder="https://youtube.com/@suaradio"></label>
          </div>
          <h3 class="prev__tit">Prévia do rodapé do site</h3>
      <!-- ================= Rodapé (igual ao do site) ================= -->
      <footer class="footer footer--painel">
        <div class="container footer__inner">
          <div class="footer__brand">
            <a href="../" target="_blank" rel="noopener" class="footer__logo" aria-label="FM Sertão Central 104,9 — início">
              <img src="../assets/img/logo-contorno.webp?v=2" alt="FM Sertão Central 104,9" width="268" height="96" loading="lazy">
            </a>
            <p>O Sertão ligado em você. Música, informação e companhia 24 horas por dia, no rádio e na internet.</p>
            <div class="social" aria-label="Redes sociais">
              <a href="#" aria-label="Instagram" data-rede="instagram" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M7.8 2h8.4A5.8 5.8 0 0 1 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8A5.8 5.8 0 0 1 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm-.2 2A3.6 3.6 0 0 0 4 7.6v8.8A3.6 3.6 0 0 0 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6A3.6 3.6 0 0 0 16.4 4H7.6zm9.65 1.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg></a>
              <a href="#" aria-label="Facebook" data-rede="facebook" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M14 8V6c0-.8.2-1.3 1.4-1.3H17V1.2C16.7 1.1 15.6 1 14.4 1 11.8 1 10 2.6 10 5.5V8H7v3.5h3V23h4V11.5h3.1l.5-3.5H14z"/></svg></a>
              <a href="#" aria-label="TikTok" data-rede="tiktok" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M16.6 2h-3.4v13.4a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.4 6.3V8.6a8 8 0 0 0 4.6 1.5V6.7A4.6 4.6 0 0 1 16.6 2z"/></svg></a>
              <a href="#" aria-label="X (Twitter)" data-rede="x" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M17.8 2.5h3.3l-7.2 8.2L22.4 21.5h-6.6l-5.2-6.8-5.9 6.8H1.4l7.7-8.8L1 2.5h6.8l4.7 6.2zm-1.2 17h1.8L6.6 4.3H4.6z"/></svg></a>
              <a href="#" aria-label="YouTube" data-rede="youtube" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12 31 31 0 0 0 1 16.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8zM9.7 15V9l5.8 3-5.8 3z"/></svg></a>
            </div>
          </div>

          <nav class="fcol" aria-label="Navegação">
            <h4>Navegação</h4>
            <a href="../#inicio" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 3 3 10.5V21h6.5v-6h5v6H21V10.5zm0 2.6 7 5.8V19h-2.5v-6h-9v6H5v-7.6z"/></svg></span>Início</a>
            <a href="../#programacao" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zM5 9h14v11H5zm2 2v2h2v-2zm4 0v2h2v-2zm4 0v2h2v-2z"/></svg></span>Programação</a>
            <a href="../jogos.html" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 3.3 2.6 1.9-1 3h-3.2l-1-3zM5.6 8.5l2 .4 1 3.1-1.5 2.3-2.4-.3A8 8 0 0 1 5.6 8.5zm12.8 0a8 8 0 0 1 .9 5.5l-2.4.3-1.5-2.3 1-3.1zM9.8 15.6h4.4l1.3 2.2a8 8 0 0 1-7 0z"/></svg></span>Futebol</a>
            <a href="../#locutores" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a4 4 0 0 1 4 4v5a4 4 0 0 1-8 0V6a4 4 0 0 1 4-4zm7 9a7 7 0 0 1-6 6.93V21h-2v-3.07A7 7 0 0 1 5 11h2a5 5 0 0 0 10 0z"/></svg></span>Locutores</a>
            <a href="../#apoiadores" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 21 3.6 12.6a5.2 5.2 0 0 1 7.4-7.4l1 1 1-1a5.2 5.2 0 0 1 7.4 7.4zm0-2.8 7-7a3.2 3.2 0 0 0-4.6-4.6L12 9 9.6 6.6A3.2 3.2 0 0 0 5 11.2z"/></svg></span>Apoiadores</a>
          </nav>

          <nav class="fcol" aria-label="Acesso rápido">
            <h4>Acesso rápido</h4>
            <a href="../player.html" class="flink" data-janela><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg></span>Ouvir ao vivo</a>
            <a href="../" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/></svg></span>Abrir o site</a>
            <a href="../#pedidos" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M19 3v12.5a3.5 3.5 0 1 1-2-3.16V7l-8 1.6v8.9a3.5 3.5 0 1 1-2-3.16V5.4z"/></svg></span>Peça sua música</a>
            <a href="../#apoiadores" target="_blank" rel="noopener" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M3 10v4h3l5 4V6L6 10zm13.5-3.7-1.4 1.4a6 6 0 0 1 0 8.6l1.4 1.4a8 8 0 0 0 0-11.4zM14 9a3 3 0 0 1 0 6z"/></svg></span>Anuncie na rádio</a>
            <a href="#conta" class="flink"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 12c5 0 9 2.2 9 5v3H3v-3c0-2.8 4-5 9-5z"/></svg></span>Minha conta</a>
          </nav>

          <div class="fcol">
            <h4>Fale com a rádio</h4>
            <a href="#" class="flink" id="ftWhats" target="_blank" rel="noopener"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg></span><span data-c="telefone">WhatsApp</span></a>
            <a href="#" class="flink" id="ftEmail"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm0 4.2V18h16V8.2l-8 5-8-5zM4.6 6 12 10.6 19.4 6H4.6z"/></svg></span>E-mail</a>
            <a href="#contato" class="flink" id="ftEndereco" target="_blank" rel="noopener"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a7 7 0 0 1 7 7c0 5.25-7 13-7 13S5 14.25 5 9a7 7 0 0 1 7-7zm0 4.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z"/></svg></span>Localização</a>
            <div class="flink flink--info"><span class="flink__ico"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20zm0 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm1 3v4.6l3.4 3.4-1.4 1.4-4-4V7z"/></svg></span><span><small>No ar</small><strong>24 horas por dia</strong></span></div>
          </div>
        </div>

        <div class="container footer__bottom">
          <p>© <span id="year"></span> <span data-c="nome">FM Sertão Central</span> 104,9 | Todos os direitos reservados.</p>
          <p>Desenvolvido por <a href="https://instagram.com/ruanmtu_" target="_blank" rel="noopener" class="dev">Ruan Uchoa</a></p>
        </div>
      </footer>
        </section>

        <!-- Minha conta -->
        <section class="tab" data-tab="conta" hidden>
          <div class="conta">
            <aside class="card conta__perfil">
              <span class="conta__avatar" id="contaAvatar">?</span>
              <strong id="contaNome">—</strong>
              <small>@<span id="contaUsuario">—</span></small>
              <p class="muted">Administrador do painel. Use um nome de usuário e uma senha que só você saiba.</p>
            </aside>
            <form class="card conta__form" id="formSenha" autocomplete="off">
              <h2>Seus dados</h2>
              <div class="grid-2">
                <label>Nome <input name="nome" maxlength="60" placeholder="Como quer ser chamado" autocomplete="name"></label>
                <label>Usuário (para entrar) <input name="usuario" maxlength="60" autocomplete="username" required></label>
              </div>
              <h2 class="conta__sub">Trocar senha <small>opcional</small></h2>
              <div class="grid-2">
                <label>Nova senha <input type="password" name="nova" autocomplete="new-password" minlength="8" placeholder="Deixe em branco para manter"></label>
                <label>Repita a nova senha <input type="password" name="nova2" autocomplete="new-password" minlength="8"></label>
              </div>
              <div class="conta__confirma">
                <label>Senha atual (para confirmar) <input type="password" name="atual" autocomplete="current-password" required></label>
                <button class="btn btn--primary" type="submit">Salvar minha conta</button>
              </div>
              <p class="msg" id="senhaMsg" role="alert"></p>
            </form>
          </div>
        </section>
      </div>

    </div>
  </div>

  <!-- Modal de apoiador -->
  <dialog class="modal" id="modalApoiador">
    <form method="dialog" class="modal__box" id="formApoiador">
      <header class="modal__head">
        <h2 id="modalTitulo">Novo apoiador</h2>
        <button value="cancel" class="modal__close" aria-label="Fechar" formnovalidate>×</button>
      </header>
      <div class="modal__body">
        <div class="ap-edit" id="uploadLogo">
          <div class="ap-edit__stage"><div class="ap-edit__card" id="logoPreview"></div></div>
          <div class="person__tools">
            <label class="btn btn--soft btn--sm"><svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5zm7-16-5 5h3v6h4V9h3z"/></svg><span id="logoBtnTxt">Enviar logo</span>
              <input type="file" accept="image/png,image/jpeg,image/webp,image/gif,image/avif,.avif" id="logoFile" hidden>
            </label>
            <button type="button" class="icon-btn" id="logoCentro" title="Voltar ao enquadramento padrão" aria-label="Voltar ao enquadramento padrão"><svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 11h3v2H3zm15 0h3v2h-3zM11 3h2v3h-2zm0 15h2v3h-2z"/></svg></button>
            <button type="button" class="btn btn--link" id="logoRemover">Remover</button>
          </div>
          <div class="person__zoom" id="logoZoomBox"><span>Tamanho</span><input type="range" min="30" max="300" step="1" id="logoZoom" aria-label="Tamanho da logo"><b id="logoZoomV"></b></div>
          <p class="person__dica" id="logoDica">Tamanho ideal da arte: <strong>2000 × 1125 px</strong> (formato 16:9) — assim ela aparece inteira, sem cortes. Arraste para posicionar; a rodinha do mouse aumenta e diminui.</p>
        </div>
        <label>Nome da empresa * <input name="nome" required maxlength="80"></label>
        <div class="grid-2">
          <label>Categoria <input name="categoria" list="categorias" maxlength="40" placeholder="Ex.: Comércio"></label>
          <label>Link (site, Instagram ou WhatsApp) <input name="link" maxlength="500" placeholder="https://"></label>
        </div>
        <datalist id="categorias"></datalist>
        <label>Descrição curta <textarea name="descricao" rows="2" maxlength="200" placeholder="Aparece nos apoiadores master"></textarea></label>
        <div class="switches">
          <label class="switch"><input type="checkbox" name="ativo"><span></span> Visível no site</label>
          <label class="switch"><input type="checkbox" name="master"><span></span> Apoiador master (destaque)</label>
        </div>
      </div>
      <footer class="modal__foot">
        <button type="button" class="btn btn--danger" id="btnExcluirApoiador">Excluir</button>
        <span class="spacer"></span>
        <button value="cancel" class="btn btn--ghost" formnovalidate>Cancelar</button>
        <button value="ok" class="btn btn--primary" id="btnOkApoiador">Confirmar</button>
      </footer>
    </form>
  </dialog>

  <div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php endif; ?>

  <script src="admin.js<?= $v ?>"></script>
</body>
</html>
