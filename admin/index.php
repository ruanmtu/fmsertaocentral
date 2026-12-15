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
  <link rel="stylesheet" href="admin.css<?= $v ?>">
</head>
<body data-modo="<?= $modo ?>">

<?php if ($modo !== 'painel'): ?>
  <!-- ===== Login / primeiro acesso ===== -->
  <main class="auth">
    <form class="auth__card" id="authForm" data-acao="<?= $modo === 'criar' ? 'criar-conta' : 'login' ?>">
      <img src="../assets/img/logo-contorno.webp" alt="FM Sertão Central 104,9" class="auth__logo" width="240" height="84">
      <?php if ($modo === 'criar'): ?>
        <h1>Bem-vindo ao painel</h1>
        <p class="muted">Primeiro acesso: crie o usuário e a senha de administrador. Guarde bem esses dados.</p>
      <?php else: ?>
        <h1>Acesso ao painel</h1>
        <p class="muted">Entre para atualizar o site da rádio.</p>
      <?php endif; ?>
      <label>Usuário
        <input type="text" name="usuario" autocomplete="username" required autofocus>
      </label>
      <label>Senha
        <input type="password" name="senha" autocomplete="<?= $modo === 'criar' ? 'new-password' : 'current-password' ?>" required minlength="<?= $modo === 'criar' ? 8 : 1 ?>">
      </label>
      <?php if ($modo === 'criar'): ?>
        <label>Repita a senha
          <input type="password" name="senha2" autocomplete="new-password" required minlength="8">
        </label>
      <?php endif; ?>
      <p class="msg" id="authMsg" role="alert"></p>
      <button class="btn btn--primary btn--block" type="submit"><?= $modo === 'criar' ? 'Criar acesso e entrar' : 'Entrar' ?></button>
      <a href="../" class="auth__back">← Voltar para o site</a>
    </form>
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
        <a href="#publicidade" data-tab="publicidade" title="Publicidade"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M3 10v4a1 1 0 0 0 1 1h2l4 5h2V4h-2L6 9H4a1 1 0 0 0-1 1zm13.5 2A4.5 4.5 0 0 0 14 8v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg><span class="count" id="countAnuncios"></span></span><span class="rail__txt">Anúncios</span></a>
        <a href="#programacao" data-tab="programacao" title="Programação"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zm-2 8h14v10H5z"/></svg></span><span class="rail__txt">Programação</span></a>
        <a href="#locutores" data-tab="locutores" title="Locutores"><span class="rail__ico"><svg viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4 0-9 2-9 5v3h18v-3c0-3-5-5-9-5z"/></svg></span><span class="rail__txt">Locutores</span></a>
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
        <a href="../" target="_blank" rel="noopener" class="topbar__logo" title="Abrir o site"><img src="../assets/img/logo-contorno.webp" alt="FM Sertão Central 104,9" width="137" height="48"></a>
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
            <a href="#publicidade" class="shortcut"><strong>+ Nova propaganda</strong><span>Card de destaque com imagem, texto e botão</span></a>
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

        <!-- Publicidade -->
        <section class="tab" data-tab="publicidade" hidden>
          <div class="card">
            <div class="card__head">
              <h2>Cards de propaganda</h2>
              <button class="btn btn--primary" id="addAnuncio">+ Nova propaganda</button>
            </div>
            <p class="muted">Aparecem em destaque logo abaixo do topo do site. Com mais de uma propaganda visível, elas passam sozinhas a cada 7 segundos.
              <br><strong>Imagem:</strong> de preferência 1200 × 750 px (horizontal). <strong>Só imagem, sem título:</strong> vira um banner inteiro clicável.
              <br><strong>Link:</strong> endereço de site, Instagram ou WhatsApp (https://wa.me/55…). Para levar ao contato da rádio, use <code>#contato</code>.</p>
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
        <div class="upload" id="uploadLogo">
          <div class="upload__preview" id="logoPreview"><span>Sem logo</span></div>
          <div>
            <label class="btn btn--soft">Enviar logo
              <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" id="logoFile" hidden>
            </label>
            <button type="button" class="btn btn--link" id="logoRemover">Remover</button>
            <small>PNG, JPG ou WEBP até 3 MB. De preferência com fundo transparente ou branco.</small>
          </div>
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
