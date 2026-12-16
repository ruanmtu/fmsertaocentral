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
  <link rel="stylesheet" href="admin.css<?= $v ?>">
</head>
<body data-modo="<?= $modo ?>">

<?php if ($modo !== 'painel'): ?>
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

<?php else: ?>
  <!-- ===== Painel ===== -->
  <div class="layout">
    <aside class="rail" id="side" aria-label="Menu do painel">
      <a href="#inicio" class="rail__brand" title="Início do painel">
        <img src="../assets/img/favicon.png" alt="FM Sertão Central" width="44" height="44">
      </a>
      <nav class="rail__nav side__nav" id="sideNav">
        <a href="#inicio" data-tab="inicio" title="Início"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M3 11 12 3l9 8v10h-6v-6H9v6H3z"/></svg></span><span class="rail__txt">Início</span></a>
        <a href="#geral" data-tab="geral" title="Rádio e topo"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0-9 9v7a2 2 0 0 0 2 2h2v-8H5v-1a7 7 0 0 1 14 0v1h-2v8h2a2 2 0 0 0 2-2v-7a9 9 0 0 0-9-9z"/></svg></span><span class="rail__txt">Rádio</span></a>
        <a href="#destaques" data-tab="destaques" title="Destaques"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 2 15 9l7 .6-5.3 4.6L18.3 21 12 17.3 5.7 21l1.6-6.8L2 9.6 9 9z"/></svg></span><span class="rail__txt">Destaques</span></a>
        <a href="#publicidade" data-tab="publicidade" title="Em destaque"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M3 10v4a1 1 0 0 0 1 1h2l4 5h2V4h-2L6 9H4a1 1 0 0 0-1 1zm13.5 2A4.5 4.5 0 0 0 14 8v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg><span class="count" id="countAnuncios"></span></span><span class="rail__txt">Em destaque</span></a>
        <a href="#programacao" data-tab="programacao" title="Programação"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zm-2 8h14v10H5z"/></svg></span><span class="rail__txt">Programação</span></a>
        <a href="#locutores" data-tab="locutores" title="Locutores"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4 0-9 2-9 5v3h18v-3c0-3-5-5-9-5z"/></svg></span><span class="rail__txt">Locutores</span></a>
        <a href="#futebol" data-tab="futebol" title="Futebol: jogos"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 3.3 2.6 1.9-1 3h-3.2l-1-3zM5.6 8.5l2 .4 1 3.1-1.5 2.3-2.4-.3A8 8 0 0 1 5.6 8.5zm12.8 0a8 8 0 0 1 .9 5.5l-2.4.3-1.5-2.3 1-3.1zM9.8 15.6h4.4l1.3 2.2a8 8 0 0 1-7 0z"/></svg><span class="count" id="countJogos"></span></span><span class="rail__txt">Futebol</span></a>
        <a href="#apoiadores" data-tab="apoiadores" title="Apoiadores"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 21 3.5 12.5A5 5 0 0 1 12 5.6a5 5 0 0 1 8.5 6.9z"/></svg><span class="count" id="countApoiadores"></span></span><span class="rail__txt">Apoiadores</span></a>
        <a href="#contato" data-tab="contato" title="Contato e redes"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/></svg></span><span class="rail__txt">Contato</span></a>
        <a href="#conta" data-tab="conta" title="Minha conta"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M18 8h-1V6A5 5 0 0 0 7 6v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zM9 6a3 3 0 0 1 6 0v2H9z"/></svg></span><span class="rail__txt">Conta</span></a>
      </nav>
      <div class="rail__foot">
        <a href="../" target="_blank" rel="noopener" title="Ver o site"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14zM5 5h6v2H5v12h12v-6h2v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/></svg></span><span class="rail__txt">Ver site</span></a>
        <button type="button" id="btnSair" title="Sair do painel"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5v-2H5V5h5zm6.6 4.4-1.4 1.4 2.2 2.2H9v2h8.4l-2.2 2.2 1.4 1.4L21.2 12z"/></svg></span><span class="rail__txt">Sair</span></button>
      </div>
    </aside>

    <div class="main">
      <header class="topbar">
        <a href="../" target="_blank" rel="noopener" class="topbar__logo" title="Abrir o site"><img src="../assets/img/logo-contorno.webp?v=2" alt="FM Sertão Central 104,9" width="137" height="48"></a>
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
        </section>

        <!-- Conta -->
        <section class="tab" data-tab="conta" hidden>
          <form class="card card--narrow" id="formSenha">
            <h2>Trocar usuário e senha</h2>
            <label>Usuário <input name="usuario" autocomplete="username" required></label>
            <label>Senha atual <input type="password" name="atual" autocomplete="current-password" required></label>
            <label>Nova senha <input type="password" name="nova" autocomplete="new-password" minlength="8" required></label>
            <label>Repita a nova senha <input type="password" name="nova2" autocomplete="new-password" minlength="8" required></label>
            <p class="msg" id="senhaMsg" role="alert"></p>
            <button class="btn btn--primary" type="submit">Atualizar acesso</button>
          </form>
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
              <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" id="logoFile" hidden>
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
