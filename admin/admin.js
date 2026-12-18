(function () {
  "use strict";

  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var CSRF = $('meta[name="csrf"]').content;
  var modo = document.body.dataset.modo;

  function api(acao, dados, opts) {
    opts = opts || {};
    var init = { method: opts.method || "POST", headers: { "X-CSRF-Token": CSRF }, credentials: "same-origin" };
    if (dados instanceof FormData) init.body = dados;
    else if (dados) { init.body = JSON.stringify(dados); init.headers["Content-Type"] = "application/json"; }
    return fetch("api.php?acao=" + acao, init).then(function (r) {
      return r.json().catch(function () { return { erro: "Resposta inválida do servidor." }; }).then(function (j) {
        if (r.status === 401 && modo === "painel") { location.reload(); }
        if (!r.ok || j.erro) throw new Error(j.erro || "Erro " + r.status);
        return j;
      });
    });
  }

  function esc(t) {
    return String(t == null ? "" : t).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  /* =========================================================
     Login / criar conta
     ========================================================= */
  if (modo !== "painel") {
    var form = $("#authForm");
    var msg = $("#authMsg");
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var d = Object.fromEntries(new FormData(form));
      if (form.dataset.acao === "criar-conta" && d.senha !== d.senha2) {
        msg.textContent = "As senhas não conferem.";
        return;
      }
      var btn = $("button[type=submit]", form);
      btn.disabled = true;
      form.classList.add("is-busy");
      form.classList.remove("is-erro");
      msg.textContent = "";
      api(form.dataset.acao, { usuario: d.usuario, senha: d.senha })
        .then(function () { form.classList.add("is-ok"); setTimeout(function () { location.reload(); }, 350); })
        .catch(function (err) {
          msg.textContent = err.message; btn.disabled = false;
          form.classList.remove("is-busy");
          void form.offsetWidth; form.classList.add("is-erro");
        });
    });
    // mostrar / esconder a senha
    $$("[data-olho]", form).forEach(function (b) {
      b.addEventListener("click", function () {
        var inp = b.parentNode.querySelector("input");
        var ver = inp.type === "password";
        inp.type = ver ? "text" : "password";
        b.setAttribute("aria-pressed", String(ver));
        b.setAttribute("aria-label", ver ? "Esconder senha" : "Mostrar senha");
        inp.focus();
      });
    });
    return;
  }

  /* =========================================================
     Painel
     ========================================================= */
  var site = null;
  var sujo = false;
  var btnSalvar = $("#btnSalvar");
  var status = $("#saveStatus");

  function toast(t, erro) {
    var el = $("#toast");
    el.textContent = t;
    el.className = "toast is-on" + (erro ? " is-error" : "");
    clearTimeout(toast.t);
    toast.t = setTimeout(function () { el.className = "toast"; }, 3200);
  }

  function marcar() {
    sujo = true;
    btnSalvar.disabled = false;
    status.textContent = "Alterações não salvas";
    status.className = "status is-dirty";
    atualizarResumo();
  }

  window.addEventListener("beforeunload", function (e) {
    if (sujo) { e.preventDefault(); e.returnValue = ""; }
  });

  /* ---------- Abas ---------- */
  var titulos = {
    inicio: "Início", visitas: "Visitas ao site", noticias: "Notícias", tocadas: "Mais tocadas", geral: "Rádio e topo", destaques: "Destaques", publicidade: "Em destaque", programacao: "Programação",
    locutores: "Locutores", futebol: "Futebol", apoiadores: "Apoiadores", contato: "Contato e redes", conta: "Minha conta"
  };
  function abrirAba() {
    var id = (location.hash || "#inicio").slice(1);
    if (!titulos[id]) id = "inicio";
    $$(".tab").forEach(function (t) { t.hidden = t.dataset.tab !== id; });
    $$(".rail a[data-tab]").forEach(function (a) { a.classList.toggle("is-on", a.dataset.tab === id); });
    $("#pageTitle").textContent = titulos[id];
    document.body.classList.remove("side-open");
    $("#content").scrollTop = 0;
    window.scrollTo(0, 0);
  }
  window.addEventListener("hashchange", abrirAba);
  // no celular o trilho vira barra embaixo: mantém o item ativo à vista
  function trilhoAtivo() { var a = $("#sideNav a.is-on"); if (a && a.scrollIntoView) a.scrollIntoView({ block: "nearest", inline: "center" }); }
  window.addEventListener("hashchange", trilhoAtivo);

  /* ---------- Busca no menu em trilho ---------- */
  var busca = $("#railBusca");
  function semAcento(t) { return String(t || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, ""); }
  function filtrarMenu() {
    var q = semAcento(busca.value.trim());
    var achou = 0;
    $$(".rail [data-busca]").forEach(function (a) {
      var ok = !q || semAcento(a.textContent + " " + a.dataset.busca).indexOf(q) >= 0;
      a.hidden = !ok;
      a.classList.toggle("is-achado", !!q && ok && achou === 0);
      if (ok) achou++;
    });
    $$(".rail__sec").forEach(function (sec) { sec.hidden = !$(".rail [data-busca]:not([hidden])", sec) && !$$("[data-busca]", sec).some(function (a) { return !a.hidden; }); });
    $("#railVazio").hidden = !q || achou > 0;
  }
  if (busca) {
    busca.addEventListener("input", filtrarMenu);
    busca.addEventListener("keydown", function (e) {
      if (e.key === "Enter") {
        e.preventDefault();
        var a = $(".rail [data-busca].is-achado") || $(".rail [data-busca]:not([hidden])");
        if (a) { location.hash = a.getAttribute("href"); busca.value = ""; filtrarMenu(); busca.blur(); }
      } else if (e.key === "Escape") { busca.value = ""; filtrarMenu(); busca.blur(); }
    });
    // ao escolher uma opção, limpa a busca e fecha o trilho
    $$(".rail [data-busca]").forEach(function (a) {
      a.addEventListener("click", function () { busca.value = ""; filtrarMenu(); a.blur(); });
    });
    // atalho: Ctrl+K (ou /) abre a busca
    document.addEventListener("keydown", function (e) {
      var alvo = e.target.tagName;
      if ((e.key === "k" && (e.ctrlKey || e.metaKey)) || (e.key === "/" && !/INPUT|TEXTAREA|SELECT/.test(alvo))) {
        e.preventDefault(); busca.focus();
      }
    });
  }

  /* ---------- Rodapé: contato e redes da rádio ---------- */
  function preencherRodape() {
    var g = site.geral || {}, c = site.contato || {}, r = site.redes || {};
    var link = function (u) { return /^https?:\/\//i.test(u || "") ? u : ""; };
    var fw = $("#ftWhats");
    if (fw) {
      var num = String(g.whatsapp || "").replace(/\D/g, "");
      fw.hidden = !num;
      if (num) fw.href = "https://wa.me/" + num;
      $("[data-c=telefone]", fw).textContent = c.telefone || "WhatsApp";
    }
    var fe = $("#ftEmail");
    if (fe) { fe.hidden = !c.email; fe.href = "mailto:" + (c.email || ""); }
    var fl = $("#ftEndereco");
    if (fl) { fl.hidden = !c.endereco; fl.href = c.endereco ? "https://www.google.com/maps/search/?api=1&query=" + encodeURIComponent(c.endereco) : "#"; }
    var alguma = false;
    $$(".footer [data-rede]").forEach(function (a) {
      var u = link(r[a.dataset.rede]);
      a.hidden = !u;
      if (u) { a.href = u; alguma = true; }
    });
    var so = $(".footer .social"); if (so) so.hidden = !alguma;
    $$(".footer [data-c=nome]").forEach(function (el) { el.textContent = g.nome || "FM Sertão Central"; });
    var y = $("#year"); if (y) y.textContent = new Date().getFullYear();
  }
  $$("[data-janela]").forEach(function (a) {
    a.addEventListener("click", function (e) {
      e.preventDefault();
      var w = window.open(a.href, "fmsc-player", "width=420,height=640");
      if (!w) location.href = a.href;
    });
  });

  /* ---------- Campos simples (data-bind="grupo.campo") ---------- */
  function get(path) {
    return path.split(".").reduce(function (o, k) { return o ? o[k] : undefined; }, site);
  }
  function set(path, v) {
    var p = path.split("."), o = site;
    for (var i = 0; i < p.length - 1; i++) { o[p[i]] = o[p[i]] || {}; o = o[p[i]]; }
    o[p[p.length - 1]] = v;
  }
  function preencherCampos() {
    $$("[data-bind]").forEach(function (el) {
      el.value = get(el.dataset.bind) || "";
      if (!el.dataset.ligado) {
        el.dataset.ligado = "1";
        el.addEventListener("input", function () { set(el.dataset.bind, el.value); marcar(); });
      }
    });
  }

  /* ---------- Resumo (Início) ---------- */
  function atualizarResumo() {
    var ap = site.apoiadores || [];
    var ativos = ap.filter(function (a) { return a.ativo; }).length;
    var progs = ["semana", "sabado", "domingo"].reduce(function (n, d) { return n + ((site.programacao || {})[d] || []).length; }, 0);
    $("#countApoiadores").textContent = ap.length || "";
    $("#countAnuncios").textContent = (site.anuncios || []).length || "";
    $("#stats").innerHTML =
      stat(ativos, "apoiadores visíveis", ap.length - ativos ? (ap.length - ativos) + " oculto(s)" : "") +
      stat(ap.filter(function (a) { return a.master && a.ativo; }).length, "apoiadores master", "") +
      stat(progs, "programas na grade", "") +
      stat((site.locutores || []).length, "locutores", "");
    var faltando = [];
    if (!site.geral.streamUrl) faltando.push("o <a href=\"#geral\">link do streaming</a> (o player não toca sem ele)");
    if (!site.geral.whatsapp) faltando.push("o <a href=\"#geral\">WhatsApp do estúdio</a>");
    var al = $("#alertConfig");
    al.hidden = !faltando.length;
    al.innerHTML = faltando.length ? "<strong>Falta configurar:</strong> " + faltando.join(" e ") + "." : "";
  }
  function stat(n, label, sub) {
    return '<div class="stat"><strong>' + n + "</strong><span>" + label + "</span>" + (sub ? "<small>" + sub + "</small>" : "") + "</div>";
  }

  /* ---------- Destaques ---------- */
  function renderDestaques() {
    var box = $("#listaDestaques");
    while ((site.destaques || []).length < 4) site.destaques.push({ titulo: "", texto: "" });
    box.innerHTML = site.destaques.map(function (d, i) {
      return '<div class="mini-card"><span class="mini-card__n">' + (i + 1) + "</span>" +
        '<label>Título <input data-i="' + i + '" data-k="titulo" maxlength="60" value="' + esc(d.titulo) + '"></label>' +
        '<label>Texto <textarea data-i="' + i + '" data-k="texto" rows="2" maxlength="200">' + esc(d.texto) + "</textarea></label></div>";
    }).join("");
    $$("input, textarea", box).forEach(function (el) {
      el.addEventListener("input", function () { site.destaques[el.dataset.i][el.dataset.k] = el.value; marcar(); });
    });
  }

  /* ---------- Programação ---------- */
  var dia = "semana";
  function renderProgramacao() {
    var lista = site.programacao[dia] = site.programacao[dia] || [];
    var box = $("#listaProgramacao");
    box.innerHTML = lista.length ? lista.map(function (p, i) {
      return '<div class="row" data-i="' + i + '">' +
        '<label class="row__time">Início <input type="time" data-k="inicio" value="' + esc(p.inicio) + '"></label>' +
        '<label class="row__time">Fim <input type="time" data-k="fim" value="' + esc(p.fim) + '"></label>' +
        '<label class="row__grow">Programa <input data-k="titulo" maxlength="80" value="' + esc(p.titulo) + '"></label>' +
        '<label class="row__grow">Apresentador <input data-k="apresentador" maxlength="80" value="' + esc(p.apresentador) + '"></label>' +
        '<button class="icon-btn" data-del title="Remover programa" aria-label="Remover programa">' + icoLixo + "</button></div>";
    }).join("") : '<p class="empty">Nenhum programa neste dia ainda.</p>';
    $$(".row", box).forEach(function (row) {
      var i = +row.dataset.i;
      $$("input", row).forEach(function (el) {
        el.addEventListener("input", function () { lista[i][el.dataset.k] = el.value; marcar(); });
      });
      $("[data-del]", row).addEventListener("click", function () {
        if (!confirm('Remover o programa "' + (lista[i].titulo || "sem nome") + '"?')) return;
        lista.splice(i, 1); marcar(); renderProgramacao();
      });
    });
  }
  $$("#segDias button").forEach(function (b) {
    b.addEventListener("click", function () {
      dia = b.dataset.dia;
      $$("#segDias button").forEach(function (x) { x.classList.toggle("is-on", x === b); });
      renderProgramacao();
    });
  });
  $("#addPrograma").addEventListener("click", function () {
    var l = site.programacao[dia];
    var ultimo = l[l.length - 1];
    l.push({ inicio: ultimo ? ultimo.fim : "06:00", fim: "", titulo: "", apresentador: "" });
    marcar(); renderProgramacao();
    var inputs = $$("#listaProgramacao .row:last-child input[data-k=titulo]");
    if (inputs[0]) inputs[0].focus();
  });

  /* ---------- Upload ---------- */
  var LIMITE = 3 * 1024 * 1024;
  var LADO_MAX = 1600;

  // Fotos grandes (ex.: PNG recortado de 5 MB) são reduzidas no navegador antes de enviar.
  // O fundo transparente é mantido (WEBP ou PNG); fotos comuns viram WEBP/JPG leves.
  function reduzirImagem(file) {
    var avif = file.type === "image/avif" || /\.avif$/i.test(file.name || "");
    if (!avif && !/^image\/(png|jpeg|webp)$/.test(file.type)) return Promise.resolve(file);
    return new Promise(function (ok) {
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(url);
        var w = img.naturalWidth, h = img.naturalHeight;
        if (!avif && file.size <= 1.2 * 1024 * 1024 && Math.max(w, h) <= LADO_MAX) return ok(file);
        var k = Math.min(1, LADO_MAX / Math.max(w, h));
        var cv = document.createElement("canvas");
        cv.width = Math.round(w * k); cv.height = Math.round(h * k);
        var cx = cv.getContext("2d");
        cx.imageSmoothingQuality = "high";
        cx.drawImage(img, 0, 0, cv.width, cv.height);
        var alfa = file.type !== "image/jpeg";
        var gerar = function (tipo, q) {
          return new Promise(function (r) { cv.toBlob(function (b) { r(b); }, tipo, q); });
        };
        gerar("image/webp", 0.88).then(function (b) {
          if (b && b.type === "image/webp") return b;
          return gerar(alfa ? "image/png" : "image/jpeg", 0.88);
        }).then(function (b) {
          if (!b || (!avif && b.size >= file.size)) return ok(file);
          var ext = b.type.split("/")[1].replace("jpeg", "jpg");
          ok(new File([b], "foto." + ext, { type: b.type }));
        });
      };
      img.onerror = function () { URL.revokeObjectURL(url); ok(file); };
      img.src = url;
    });
  }

  function enviarImagem(file) {
    if (!file) return Promise.reject(new Error("Nenhuma imagem."));
    return reduzirImagem(file).then(function (f) {
      if (f.size > LIMITE) throw new Error("Imagem muito grande (máximo 3 MB), mesmo depois de reduzida.");
      var fd = new FormData();
      fd.append("imagem", f);
      return api("upload", fd).then(function (j) { return j.caminho; });
    });
  }

  /* ---------- Locutores ---------- */
  function iniciais(nome) {
    var p = String(nome || "").split(/\s+/).filter(function (w) { return w.length > 2; });
    return (p.slice(0, 2).map(function (w) { return w[0]; }).join("") || String(nome || "?").slice(0, 2)).toUpperCase();
  }

  /* Card do locutor: mesmo HTML e CSS (css/locutor.css) do site */
  function num(v, d) { v = parseFloat(v); return isFinite(v) ? v : d; }
  function htmlLocutor(l, i, opt) {
    var c = palette[i % palette.length];
    var foto = opt.foto
      ? '<img class="host__img" src="' + esc(opt.foto) + '" alt="' + esc(l.nome) + '" draggable="false" loading="lazy" style="--z:' + num(l.z, 1) + ";--x:" + num(l.x, 0) + ";--y:" + num(l.y, 13) + '">'
      : '<span class="host__ini">' + esc(iniciais(l.nome)) + "</span>";
    return '<article class="host" style="--c1:' + c[0] + ";--c2:" + c[1] + '">' +
      '<div class="host__photo"><span class="host__fx" aria-hidden="true"><i class="host__glow"></i><i class="host__arc"></i><i class="host__arc host__arc--2"></i>' +
      '<b class="host__freq">' + esc(opt.freq || "104,9") + "</b></span>" + foto + "</div>" +
      '<img class="host__logo" src="' + opt.base + 'assets/img/icon-192.png" alt="" aria-hidden="true">' +
      '<div class="host__info"><h3>' + esc(l.nome || "Nome do locutor") + "</h3>" + (l.programa ? "<p>" + esc(l.programa) + "</p>" : "") + "</div></article>";
  }
  var palette = [["#0b5d2e", "#1f9d55"], ["#8a5a00", "#f0a31a"], ["#064e3b", "#0f9f6e"], ["#14532d", "#4d7c0f"]];
  var arrow = '<svg viewBox="0 0 24 24"><path d="M7 17 17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  /* Card do apoiador: mesmo HTML e CSS (css/apoiador.css) do site */
  function htmlApoiador(s, i, opt) {
    var c = palette[i % palette.length];
    var link = opt.link || "";
    var tag = link ? "a" : "div";
    var attrs = link ? ' href="' + esc(link) + '" target="_blank" rel="noopener"' : "";
    var logo = opt.logo
      ? '<img src="' + esc(opt.logo) + '" alt="' + esc(s.nome) + '" loading="lazy" draggable="false" style="--z:' + num(s.z, 1) + ";--x:" + num(s.x, 0) + ";--y:" + num(s.y, 0) + '">'
      : '<span class="sponsor__initials" style="--c1:' + c[0] + ";--c2:" + c[1] + '">' + esc(iniciais(s.nome)) + "</span>";
    return "<" + tag + ' class="sponsor' + (s.master ? " sponsor--master" : "") + '"' + attrs + ">" +
      '<div class="sponsor__logo">' + logo + "</div>" +
      '<div class="sponsor__body">' +
      (s.master ? '<span class="sponsor__badge">★ Apoiador master</span>' : "") +
      "<h3>" + esc(s.nome || "Nome da empresa") + "</h3>" +
      (s.categoria ? '<span class="sponsor__cat">' + esc(s.categoria) + "</span>" : "") +
      (s.descricao && s.master ? "<p>" + esc(s.descricao) + "</p>" : "") + "</div>" +
      (link ? '<span class="sponsor__arrow">' + arrow + "</span>" : "") +
      "</" + tag + ">";
  }

  var icoFoto = '<svg viewBox="0 0 24 24"><path d="M9 3 7.2 5H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3.2L15 3zm3 5a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>';
  var icoCentro = '<svg viewBox="0 0 24 24"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM3 11h3v2H3zm15 0h3v2h-3zM11 3h2v3h-2zm0 15h2v3h-2z"/></svg>';

  function cardAdmin(l, i) {
    return htmlLocutor(l, i, { foto: l.foto ? "../" + l.foto : "", grade: site.programacao, freq: (site.geral || {}).frequencia, base: "../" });
  }
  function limitar(v, a, b) { return Math.min(b, Math.max(a, v)); }

  // arrastar para mover, rolar (ou o controle) para aumentar/diminuir
  function ligarEnquadre(el, l) {
    var card = $(".person__card", el), img = $(".host__img", card), faixa = $("[data-zoom]", el);
    if (!img) return;
    function aplicar() {
      img.style.setProperty("--z", l.z); img.style.setProperty("--x", l.x); img.style.setProperty("--y", l.y);
      if (faixa) { faixa.value = Math.round(l.z * 100); $("[data-zoom-v]", el).textContent = Math.round(l.z * 100) + "%"; }
    }
    l.z = num(l.z, 1); l.x = num(l.x, 0); l.y = num(l.y, 4);
    var ini = null;
    card.addEventListener("pointerdown", function (e) {
      if (e.button) return;
      ini = { px: e.clientX, py: e.clientY, x: l.x, y: l.y, w: card.offsetWidth, h: card.offsetHeight };
      card.setPointerCapture(e.pointerId); card.classList.add("is-arrastando"); e.preventDefault();
    });
    card.addEventListener("pointermove", function (e) {
      if (!ini) return;
      l.x = +limitar(ini.x + (e.clientX - ini.px) / ini.w * 100, -100, 100).toFixed(2);
      l.y = +limitar(ini.y + (e.clientY - ini.py) / ini.h * 100, -100, 100).toFixed(2);
      aplicar();
    });
    function soltar() { if (!ini) return; ini = null; card.classList.remove("is-arrastando"); marcar(); }
    card.addEventListener("pointerup", soltar); card.addEventListener("pointercancel", soltar);
    card.addEventListener("wheel", function (e) {
      e.preventDefault();
      l.z = +limitar(l.z * (e.deltaY < 0 ? 1.05 : 1 / 1.05), 0.3, 3).toFixed(3); aplicar(); marcar();
    }, { passive: false });
    if (faixa) faixa.addEventListener("input", function () { l.z = faixa.value / 100; aplicar(); marcar(); });
    var c = $("[data-centro]", el);
    if (c) c.addEventListener("click", function () { l.z = 1; l.x = 0; l.y = 4; aplicar(); marcar(); });
    aplicar();
  }

  function trocarParte(velho, novo, k) {
    var a = $("." + k, velho), b = $("." + k, novo);
    if (a && b) a.parentNode.replaceChild(b, a);
    else if (a) a.parentNode.removeChild(a);
    else if (b) velho.appendChild(b);
  }

  function renderLocutores() {
    var lista = site.locutores = site.locutores || [];
    var box = $("#listaLocutores");
    box.innerHTML = lista.length ? lista.map(function (l, i) {
      return '<div class="person" data-i="' + i + '">' +
        '<div class="person__card' + (l.foto ? " tem-foto" : "") + '">' + cardAdmin(l, i) + "</div>" +
        '<div class="person__tools">' +
        '<label class="btn btn--soft btn--sm">' + icoFoto + (l.foto ? "Trocar foto" : "Enviar foto") +
        '<input type="file" accept="image/png,image/jpeg,image/webp,image/avif,.avif" hidden></label>' +
        (l.foto ? '<button class="icon-btn" data-centro title="Voltar ao enquadramento padrão" aria-label="Voltar ao enquadramento padrão">' + icoCentro + "</button>" : "") +
        "</div>" +
        (l.foto ? '<div class="person__zoom"><span>Tamanho</span><input type="range" min="30" max="300" step="1" data-zoom aria-label="Tamanho da foto"><b data-zoom-v></b></div>' +
          '<p class="person__dica">Arraste a foto para enquadrar. A rodinha do mouse também aumenta e diminui.</p>' : "") +
        '<label>Nome <input data-k="nome" maxlength="80" value="' + esc(l.nome) + '"></label>' +
        '<label>Programa <input data-k="programa" maxlength="80" value="' + esc(l.programa) + '"></label>' +
        '<div class="person__actions">' +
        (l.foto ? '<button class="btn btn--link" data-sem-foto>Tirar foto</button>' : "") +
        '<button class="icon-btn" data-del title="Remover locutor" aria-label="Remover locutor">' + icoLixo + "</button></div></div>";
    }).join("") : '<p class="empty">Nenhum locutor cadastrado.</p>';
    $$(".person", box).forEach(function (el) {
      var i = +el.dataset.i, l = lista[i];
      ligarEnquadre(el, l);
      $$("input[data-k]", el).forEach(function (inp) {
        inp.addEventListener("input", function () {
          l[inp.dataset.k] = inp.value; marcar();
          // atualiza só o texto do card, sem perder o foco do campo
          var tmp = document.createElement("div");
          tmp.innerHTML = cardAdmin(l, i);
          var novo = $(".host", tmp), velho = $(".person__card .host", el);
          trocarParte(velho, novo, "host__info");
          trocarParte(velho, novo, "host__tag");
          var ini = $(".host__ini", velho);
          if (ini) ini.textContent = iniciais(l.nome);
        });
      });
      $("input[type=file]", el).addEventListener("change", function (e) {
        toast("Enviando foto…");
        enviarImagem(e.target.files[0]).then(function (c) {
          l.foto = c; l.z = 1; l.x = 0; l.y = 4;
          marcar(); renderLocutores(); toast("Foto enviada. Ajuste o enquadramento e salve.");
        }).catch(function (err) { toast(err.message, true); });
      });
      var sf = $("[data-sem-foto]", el);
      if (sf) sf.addEventListener("click", function () { l.foto = ""; marcar(); renderLocutores(); });
      $("[data-del]", el).addEventListener("click", function () {
        if (!confirm('Remover o locutor "' + (l.nome || "sem nome") + '"?')) return;
        lista.splice(i, 1); marcar(); renderLocutores();
      });
    });
  }
  // o selo de horário do card depende da programação: atualiza ao abrir a aba
  window.addEventListener("hashchange", function () { if (location.hash === "#locutores" && site) renderLocutores(); });
  $("#addLocutor").addEventListener("click", function () {
    site.locutores.push({ nome: "", programa: "", foto: "" });
    marcar(); renderLocutores();
    var ins = $$('#listaLocutores .person:last-child input[data-k="nome"]');
    if (ins[0]) ins[0].focus();
  });

  /* ---------- Apoiadores ---------- */
  var cores = [["#0b5d2e", "#16a34a"], ["#d97706", "#facc15"], ["#065f46", "#f59e0b"], ["#14532d", "#22c55e"]];
  function renderApoiadores() {
    var lista = site.apoiadores = site.apoiadores || [];
    var busca = $("#buscaApoiador").value.trim().toLowerCase();
    var filtro = $("#filtroApoiador").value;
    var box = $("#listaApoiadores");
    var itens = lista.map(function (a, i) { return { a: a, i: i }; }).filter(function (x) {
      var a = x.a;
      if (busca && (a.nome + " " + a.categoria).toLowerCase().indexOf(busca) === -1) return false;
      if (filtro === "master" && !a.master) return false;
      if (filtro === "ativos" && !a.ativo) return false;
      if (filtro === "ocultos" && a.ativo) return false;
      return true;
    });
    box.innerHTML = itens.length ? itens.map(function (x) {
      var a = x.a, c = cores[x.i % cores.length];
      var logo = a.logo ? '<img src="../' + esc(a.logo) + '" alt="">'
        : '<span class="ini" style="--c1:' + c[0] + ";--c2:" + c[1] + '">' + esc(iniciais(a.nome)) + "</span>";
      return '<article class="sp' + (a.ativo ? "" : " is-off") + '" data-i="' + x.i + '">' +
        '<div class="sp__logo">' + logo + "</div>" +
        '<div class="sp__info"><strong>' + esc(a.nome) + "</strong>" +
        "<span>" + esc(a.categoria || "Sem categoria") + "</span>" +
        '<div class="sp__tags">' + (a.master ? '<em class="tag tag--gold">Master</em>' : "") +
        (a.ativo ? '<em class="tag">Visível</em>' : '<em class="tag tag--off">Oculto</em>') + "</div></div>" +
        '<div class="sp__actions">' +
        '<button class="icon-btn" data-up title="Mover para cima" aria-label="Mover para cima"' + (x.i === 0 ? " disabled" : "") + ">↑</button>" +
        '<button class="icon-btn" data-down title="Mover para baixo" aria-label="Mover para baixo"' + (x.i === lista.length - 1 ? " disabled" : "") + ">↓</button>" +
        '<button class="btn btn--soft btn--sm" data-edit>Editar</button></div></article>';
    }).join("") : '<p class="empty">' + (lista.length ? "Nenhum apoiador encontrado." : "Nenhum apoiador cadastrado. Clique em “+ Novo apoiador”.") + "</p>";
    $$(".sp", box).forEach(function (el) {
      var i = +el.dataset.i;
      $("[data-edit]", el).addEventListener("click", function () { abrirApoiador(i); });
      $(".sp__logo", el).addEventListener("click", function () { abrirApoiador(i); });
      $("[data-up]", el).addEventListener("click", function () { mover(i, -1); });
      $("[data-down]", el).addEventListener("click", function () { mover(i, 1); });
    });
    $("#categorias").innerHTML = lista.map(function (a) { return a.categoria; })
      .filter(function (c, i, arr) { return c && arr.indexOf(c) === i; })
      .map(function (c) { return '<option value="' + esc(c) + '">'; }).join("");
  }
  function mover(i, d) {
    var l = site.apoiadores, j = i + d;
    if (j < 0 || j >= l.length) return;
    var t = l[i]; l[i] = l[j]; l[j] = t;
    marcar(); renderApoiadores();
  }
  $("#buscaApoiador").addEventListener("input", renderApoiadores);
  $("#filtroApoiador").addEventListener("change", renderApoiadores);

  var modal = $("#modalApoiador");
  var fAp = $("#formApoiador");
  var editando = -1;
  var logoAtual = "";
  var enq = { z: 1, x: 0, y: 0 };

  // prévia do card como no site, com a logo enquadrável
  function dadosForm() {
    return {
      nome: fAp.nome.value.trim(), categoria: fAp.categoria.value.trim(), link: fAp.link.value.trim(),
      descricao: fAp.descricao.value.trim(), logo: logoAtual, master: fAp.master.checked, ativo: fAp.ativo.checked,
      z: enq.z, x: enq.x, y: enq.y
    };
  }
  function previewLogo() {
    var d = dadosForm();
    var box = $("#logoPreview");
    box.className = "ap-edit__card" + (d.master ? " is-master" : "") + (logoAtual ? " tem-logo" : "");
    box.innerHTML = htmlApoiador(d, Math.max(0, editando), { logo: logoAtual ? "../" + logoAtual : "", link: "" });
    $("#logoRemover").hidden = !logoAtual;
    $("#logoCentro").hidden = !logoAtual;
    $("#logoZoomBox").hidden = !logoAtual;
    $("#logoBtnTxt").textContent = logoAtual ? "Trocar logo" : "Enviar logo";
    $("#logoZoom").value = Math.round(enq.z * 100);
    $("#logoZoomV").textContent = Math.round(enq.z * 100) + "%";
  }
  function aplicarEnqApoiador() {
    var img = $("#logoPreview .sponsor__logo img");
    if (img) { img.style.setProperty("--z", enq.z); img.style.setProperty("--x", enq.x); img.style.setProperty("--y", enq.y); }
    $("#logoZoom").value = Math.round(enq.z * 100);
    $("#logoZoomV").textContent = Math.round(enq.z * 100) + "%";
  }
  (function () {
    var box = $("#logoPreview"), ini = null;
    box.addEventListener("pointerdown", function (e) {
      var area = e.target.closest(".sponsor__logo");
      if (!area || !logoAtual || e.button) return;
      ini = { px: e.clientX, py: e.clientY, x: enq.x, y: enq.y, w: area.offsetWidth, h: area.offsetHeight };
      box.setPointerCapture(e.pointerId); box.classList.add("is-arrastando"); e.preventDefault();
    });
    box.addEventListener("pointermove", function (e) {
      if (!ini) return;
      enq.x = +limitar(ini.x + (e.clientX - ini.px) / ini.w * 100, -100, 100).toFixed(2);
      enq.y = +limitar(ini.y + (e.clientY - ini.py) / ini.h * 100, -100, 100).toFixed(2);
      aplicarEnqApoiador();
    });
    function soltar() { ini = null; box.classList.remove("is-arrastando"); }
    box.addEventListener("pointerup", soltar); box.addEventListener("pointercancel", soltar);
    box.addEventListener("wheel", function (e) {
      if (!logoAtual || !e.target.closest(".sponsor__logo")) return;
      e.preventDefault();
      enq.z = +limitar(enq.z * (e.deltaY < 0 ? 1.05 : 1 / 1.05), 0.3, 3).toFixed(3); aplicarEnqApoiador();
    }, { passive: false });
    $("#logoZoom").addEventListener("input", function () { enq.z = this.value / 100; aplicarEnqApoiador(); });
    $("#logoCentro").addEventListener("click", function () { enq = { z: 1, x: 0, y: 0 }; aplicarEnqApoiador(); });
    ["nome", "categoria", "descricao"].forEach(function (k) { fAp[k].addEventListener("input", previewLogo); });
    fAp.master.addEventListener("change", previewLogo);
  })();

  function abrirApoiador(i) {
    editando = i;
    var a = i >= 0 ? site.apoiadores[i] : { nome: "", categoria: "", descricao: "", link: "", logo: "", master: false, ativo: true };
    $("#modalTitulo").textContent = i >= 0 ? "Editar apoiador" : "Novo apoiador";
    fAp.nome.value = a.nome; fAp.categoria.value = a.categoria; fAp.link.value = a.link;
    fAp.descricao.value = a.descricao; fAp.ativo.checked = !!a.ativo; fAp.master.checked = !!a.master;
    logoAtual = a.logo || "";
    enq = { z: num(a.z, 1), x: num(a.x, 0), y: num(a.y, 0) };
    previewLogo();
    $("#btnExcluirApoiador").hidden = i < 0;
    $("#btnOkApoiador").textContent = i >= 0 ? "Confirmar" : "Adicionar";
    modal.showModal();
    setTimeout(function () { fAp.nome.focus(); }, 50);
  }
  $("#addApoiador").addEventListener("click", function () { abrirApoiador(-1); });

  $("#logoFile").addEventListener("change", function (e) {
    var up = $("#uploadLogo");
    up.classList.add("is-loading");
    enviarImagem(e.target.files[0]).then(function (c) { logoAtual = c; enq = { z: 1, x: 0, y: 0 }; previewLogo(); })
      .catch(function (err) { toast(err.message, true); })
      .then(function () { up.classList.remove("is-loading"); e.target.value = ""; });
  });
  $("#logoRemover").addEventListener("click", function () { logoAtual = ""; enq = { z: 1, x: 0, y: 0 }; previewLogo(); });

  fAp.addEventListener("submit", function (e) {
    if (e.submitter && e.submitter.value === "cancel") return;
    if (!fAp.nome.value.trim()) { e.preventDefault(); fAp.nome.focus(); return; }
    var a = dadosForm();
    if (editando >= 0) site.apoiadores[editando] = a; else site.apoiadores.unshift(a);
    marcar(); renderApoiadores();
    toast(editando >= 0 ? "Apoiador atualizado. Lembre de salvar." : "Apoiador adicionado. Lembre de salvar.");
  });
  $("#btnExcluirApoiador").addEventListener("click", function () {
    if (editando < 0) return;
    if (!confirm('Excluir o apoiador "' + site.apoiadores[editando].nome + '"?')) return;
    site.apoiadores.splice(editando, 1);
    modal.close(); marcar(); renderApoiadores();
    toast("Apoiador excluído. Lembre de salvar.");
  });

  /* ---------- Publicidade ---------- */
  function renderAnuncios() {
    var lista = site.anuncios = site.anuncios || [];
    var box = $("#listaAnuncios");
    box.innerHTML = lista.length ? lista.map(function (a, i) {
      var img = a.imagem ? '<img src="../' + esc(a.imagem) + '" alt="">' : "<span>Sem imagem<br><small>clique para enviar</small></span>";
      function campo(rotulo, k, max, ph, area) {
        return "<label>" + rotulo + (area
          ? ' <textarea data-k="' + k + '" rows="2" maxlength="' + max + '" placeholder="' + ph + '">' + esc(a[k]) + "</textarea>"
          : ' <input data-k="' + k + '" maxlength="' + max + '" placeholder="' + ph + '" value="' + esc(a[k]) + '">') + "</label>";
      }
      return '<article class="adm-ad' + (a.ativo ? "" : " is-off") + '" data-i="' + i + '">' +
        '<label class="adm-ad__img" title="Trocar imagem">' + img +
        '<input type="file" accept="image/png,image/jpeg,image/webp,image/gif,image/avif,.avif" hidden><em>Trocar imagem</em></label>' +
        '<div class="adm-ad__fields">' +
        '<div class="grid-2">' + campo("Chamada (uma palavra acima da arte)", "etiqueta", 24, "Ex.: Oportunidade") +
        campo("Título", "titulo", 90, "Descrição da arte") + "</div>" +
        campo("Subtítulo", "texto", 260, "Uma frase curta de apoio ao título", true) +
        campo("Link ao clicar (opcional)", "link", 500, "https://") +
        '<div class="adm-ad__foot">' +
        '<label class="switch"><input type="checkbox" data-ativo' + (a.ativo ? " checked" : "") + "><span></span> Visível no site</label>" +
        '<span class="spacer"></span>' +
        (a.imagem ? '<button class="btn btn--link" data-sem-img>Tirar imagem</button>' : "") +
        '<button class="icon-btn" data-up title="Mover para cima" aria-label="Mover para cima"' + (i === 0 ? " disabled" : "") + ">↑</button>" +
        '<button class="icon-btn" data-down title="Mover para baixo" aria-label="Mover para baixo"' + (i === lista.length - 1 ? " disabled" : "") + ">↓</button>" +
        '<button class="icon-btn" data-del title="Excluir destaque" aria-label="Excluir destaque">' + icoLixo + "</button>" +
        "</div></div></article>";
    }).join("") : '<p class="empty">Nenhum destaque cadastrado. Clique em “+ Novo destaque”.</p>';
    $$(".adm-ad", box).forEach(function (el) {
      var i = +el.dataset.i;
      $$("[data-k]", el).forEach(function (inp) {
        inp.addEventListener("input", function () { lista[i][inp.dataset.k] = inp.value; marcar(); });
      });
      $("[data-ativo]", el).addEventListener("change", function (e) {
        lista[i].ativo = e.target.checked; el.classList.toggle("is-off", !e.target.checked); marcar();
      });
      $("input[type=file]", el).addEventListener("change", function (e) {
        toast("Enviando imagem…");
        enviarImagem(e.target.files[0]).then(function (c) {
          lista[i].imagem = c; marcar(); renderAnuncios(); toast("Imagem enviada. Lembre de salvar.");
        }).catch(function (err) { toast(err.message, true); });
      });
      var si = $("[data-sem-img]", el);
      if (si) si.addEventListener("click", function () { lista[i].imagem = ""; marcar(); renderAnuncios(); });
      $("[data-up]", el).addEventListener("click", function () { moverAnuncio(i, -1); });
      $("[data-down]", el).addEventListener("click", function () { moverAnuncio(i, 1); });
      $("[data-del]", el).addEventListener("click", function () {
        if (!confirm('Excluir o destaque "' + (lista[i].titulo || "sem título") + '"?')) return;
        lista.splice(i, 1); marcar(); renderAnuncios();
      });
    });
  }
  function moverAnuncio(i, d) {
    var l = site.anuncios, j = i + d;
    if (j < 0 || j >= l.length) return;
    var t = l[i]; l[i] = l[j]; l[j] = t;
    marcar(); renderAnuncios();
  }
  $("#addAnuncio").addEventListener("click", function () {
    site.anuncios.unshift({ titulo: "", texto: "", link: "", imagem: "", ativo: true });
    marcar(); renderAnuncios();
    var t = $('#listaAnuncios .adm-ad input[data-k="titulo"]');
    if (t) t.focus();
  });

  /* ---------- Futebol ---------- */
  var filtroJogos = "proximos";
  function hojeISO(d) {
    d = d || new Date();
    return d.getFullYear() + "-" + ("0" + (d.getMonth() + 1)).slice(-2) + "-" + ("0" + d.getDate()).slice(-2);
  }
  function jogoQuando(j) { return (j.data || "") + " " + (j.hora || ""); }
  function jogoPassou(j) {
    var d = String(j.data || "").split("-"), h = String(j.hora || "0:0").split(":");
    return new Date(+d[0], +d[1] - 1, +d[2], +h[0] || 0, +h[1] || 0).getTime() + 2 * 3600e3 < Date.now();
  }
  function novoTime() { return { nome: "", sigla: "", escudo: "", gols: "" }; }
  // procura o escudo e a sigla do time em outros jogos
  function acharTime(nome, menos) {
    var n = String(nome || "").trim().toLowerCase(), achado = null;
    if (!n) return null;
    (site.jogos || []).forEach(function (j) {
      [j.casa, j.fora].forEach(function (t) {
        if (t && t !== menos && !achado && String(t.nome || "").trim().toLowerCase() === n && (t.escudo || t.sigla)) achado = t;
      });
    });
    return achado;
  }
  function htmlTime(t, lado, rotulo) {
    var crest = t.escudo ? '<img src="../' + esc(t.escudo) + '" alt="">' : '<span>Escudo</span>';
    return '<div class="fx-adm-time" data-lado="' + lado + '">' +
      '<label class="fx-adm-crest" title="Enviar escudo">' + crest + '<input type="file" accept="image/png,image/jpeg,image/webp,image/avif,.avif" hidden></label>' +
      '<label class="fx-adm-nome">' + rotulo + ' <input data-t="nome" maxlength="40" list="fxTimes" placeholder="Nome do time" value="' + esc(t.nome) + '"></label>' +
      '<label class="fx-adm-sigla">Sigla <input data-t="sigla" maxlength="4" placeholder="ABC" value="' + esc(t.sigla) + '"></label>' +
      '<label class="fx-adm-gols">Gols <input data-t="gols" type="number" min="0" max="99" inputmode="numeric" value="' + esc(t.gols) + '"></label>' +
      (t.escudo ? '<button type="button" class="btn btn--link" data-sem-escudo>tirar escudo</button>' : "") +
      "</div>";
  }
  function renderJogos() {
    var lista = site.jogos = site.jogos || [];
    lista.forEach(function (j) { j.casa = j.casa || novoTime(); j.fora = j.fora || novoTime(); });
    var cont = lista.filter(function (j) { return !jogoPassou(j); }).length;
    $("#countJogos").textContent = cont || "";
    // sugestões de campeonato e de times
    var camps = {}, times = {};
    lista.forEach(function (j) {
      if (j.campeonato) camps[j.campeonato] = 1;
      [j.casa, j.fora].forEach(function (t) { if (t.nome) times[t.nome] = 1; });
    });
    $("#fxCamps").innerHTML = Object.keys(camps).map(function (c) { return '<option value="' + esc(c) + '">'; }).join("");
    $("#fxTimes").innerHTML = Object.keys(times).map(function (c) { return '<option value="' + esc(c) + '">'; }).join("");
    $$("#filtroJogos button").forEach(function (b) { b.classList.toggle("is-on", b.dataset.f === filtroJogos); });

    var itens = lista.map(function (j, i) { return { j: j, i: i }; }).filter(function (x) {
      return filtroJogos === "todos" || (filtroJogos === "passados") === jogoPassou(x.j);
    }).sort(function (a, b) {
      var r = jogoQuando(a.j).localeCompare(jogoQuando(b.j));
      return filtroJogos === "passados" ? -r : r;
    });
    var box = $("#listaJogos");
    box.innerHTML = itens.length ? itens.map(function (x) {
      var j = x.j;
      return '<article class="fx-adm' + (jogoPassou(j) ? " is-passado" : "") + (j.radio ? " is-radio" : "") + '" data-i="' + x.i + '">' +
        '<div class="fx-adm__quando">' +
        '<label>Data <input type="date" data-k="data" value="' + esc(j.data) + '"></label>' +
        '<label>Hora <input type="time" data-k="hora" value="' + esc(j.hora) + '"></label>' +
        '<label class="fx-adm__camp">Campeonato <input data-k="campeonato" maxlength="60" list="fxCamps" placeholder="Ex.: Campeonato Cearense" value="' + esc(j.campeonato) + '"></label>' +
        "</div>" +
        '<div class="fx-adm__times">' + htmlTime(j.casa, "casa", "Time da casa") + '<span class="fx-adm__x">×</span>' + htmlTime(j.fora, "fora", "Visitante") + "</div>" +
        '<div class="fx-adm__foot">' +
        '<label class="fx-adm__onde">Onde assistir <input data-k="onde" maxlength="200" placeholder="Ex.: Globo, Premiere, CazéTV" value="' + esc(j.onde) + '"></label>' +
        '<label class="switch"><input type="checkbox" data-radio' + (j.radio ? " checked" : "") + '><span></span> Narração na rádio</label>' +
        '<span class="spacer"></span>' +
        '<button type="button" class="btn btn--soft btn--sm" data-dup title="Criar outro jogo igual">Duplicar</button>' +
        '<button type="button" class="icon-btn" data-del title="Excluir jogo" aria-label="Excluir jogo">' + icoLixo + "</button>" +
        "</div></article>";
    }).join("") : '<p class="empty">' + (filtroJogos === "proximos" ? "Nenhum jogo agendado. Clique em “+ Novo jogo”." : "Nenhum jogo aqui.") + "</p>";

    $$(".fx-adm", box).forEach(function (el) {
      var j = lista[+el.dataset.i];
      $$("[data-k]", el).forEach(function (inp) {
        inp.addEventListener("input", function () { j[inp.dataset.k] = inp.value; marcar(); });
      });
      $("[data-radio]", el).addEventListener("change", function (e) { j.radio = e.target.checked; el.classList.toggle("is-radio", j.radio); marcar(); });
      $$(".fx-adm-time", el).forEach(function (tb) {
        var t = j[tb.dataset.lado];
        $$("[data-t]", tb).forEach(function (inp) {
          inp.addEventListener("input", function () {
            t[inp.dataset.t] = inp.dataset.t === "sigla" ? inp.value.toUpperCase() : inp.value; marcar();
          });
        });
        // ao escolher um time já usado, puxa escudo e sigla
        $('[data-t="nome"]', tb).addEventListener("change", function () {
          var o = acharTime(t.nome, t);
          if (o && !t.escudo) { t.escudo = o.escudo || ""; if (!t.sigla) t.sigla = o.sigla || ""; marcar(); renderJogos(); }
        });
        $("input[type=file]", tb).addEventListener("change", function (e) {
          toast("Enviando escudo…");
          enviarImagem(e.target.files[0]).then(function (c) {
            t.escudo = c;
            // aplica o mesmo escudo aos outros jogos desse time que estão sem escudo
            lista.forEach(function (o) { [o.casa, o.fora].forEach(function (x) {
              if (x !== t && !x.escudo && x.nome && x.nome.trim().toLowerCase() === String(t.nome).trim().toLowerCase()) x.escudo = c;
            }); });
            marcar(); renderJogos(); toast("Escudo enviado. Lembre de salvar.");
          }).catch(function (err) { toast(err.message, true); });
        });
        var se = $("[data-sem-escudo]", tb);
        if (se) se.addEventListener("click", function () { t.escudo = ""; marcar(); renderJogos(); });
      });
      $("[data-dup]", el).addEventListener("click", function () {
        var c = JSON.parse(JSON.stringify(j));
        c.casa.gols = ""; c.fora.gols = "";
        lista.push(c); filtroJogos = "todos"; marcar(); renderJogos();
        toast("Jogo duplicado: ajuste a data e os times.");
      });
      $("[data-del]", el).addEventListener("click", function () {
        if (!confirm("Excluir o jogo " + (j.casa.nome || "?") + " × " + (j.fora.nome || "?") + "?")) return;
        lista.splice(lista.indexOf(j), 1); marcar(); renderJogos();
      });
    });
  }
  $("#filtroJogos").addEventListener("click", function (e) {
    var b = e.target.closest("[data-f]");
    if (b) { filtroJogos = b.dataset.f; renderJogos(); }
  });
  $("#addJogo").addEventListener("click", function () {
    var lista = site.jogos = site.jogos || [];
    var ultimo = lista[lista.length - 1];
    lista.push({ data: hojeISO(), hora: "16:00", campeonato: ultimo ? ultimo.campeonato : "", casa: novoTime(), fora: novoTime(), onde: "", radio: false });
    filtroJogos = "proximos"; marcar(); renderJogos();
    var els = $$("#listaJogos .fx-adm"), ult = els.filter(function (e) { return +e.dataset.i === lista.length - 1; })[0];
    if (ult) { ult.scrollIntoView({ block: "center", behavior: "smooth" }); var n = $('[data-t="nome"]', ult); if (n) n.focus(); }
  });
  $("#limparJogos").addEventListener("click", function () {
    var limite = hojeISO(new Date(Date.now() - 30 * 864e5));
    var antes = (site.jogos || []).length;
    var resto = (site.jogos || []).filter(function (j) { return (j.data || "") >= limite; });
    if (resto.length === antes) { toast("Nenhum jogo com mais de 30 dias."); return; }
    if (!confirm("Apagar " + (antes - resto.length) + " jogo(s) com mais de 30 dias?")) return;
    site.jogos = resto; marcar(); renderJogos();
  });

  /* ---------- Salvar ---------- */
  function ordenarProgramacao() {
    ["semana", "sabado", "domingo"].forEach(function (d) {
      (site.programacao[d] || []).sort(function (a, b) { return (a.inicio || "").localeCompare(b.inicio || ""); });
    });
  }
  var rev = null; // versão do site carregada neste painel
  function salvar() {
    btnSalvar.disabled = true;
    status.textContent = "Salvando…";
    status.className = "status";
    ordenarProgramacao();
    (site.jogos || []).sort(function (a, b) { return jogoQuando(a).localeCompare(jogoQuando(b)); });
    return api("salvar", { site: site, rev: rev }).then(function (j) {
      site = j.site;
      rev = j.rev;
      sujo = false;
      status.textContent = "Salvo às " + new Date().toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
      status.className = "status is-ok";
      renderTudo();
      toast("Alterações publicadas no site!");
    }).catch(function (err) {
      btnSalvar.disabled = false;
      status.textContent = "Erro ao salvar";
      status.className = "status is-dirty";
      toast(err.message, true);
    });
  }
  btnSalvar.addEventListener("click", salvar);
  document.addEventListener("keydown", function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s") {
      e.preventDefault();
      if (sujo) salvar();
    }
  });

  /* ---------- Minha conta ---------- */
  var fS = $("#formSenha");
  function mostrarConta(usuario, nome) {
    var exibido = nome || usuario;
    $("#userName").textContent = exibido;
    $("#contaNome").textContent = exibido;
    $("#contaUsuario").textContent = usuario;
    var p = String(exibido || "?").trim().split(/\s+/);
    var ini = ((p[0] || "?")[0] + (p.length > 1 ? p[p.length - 1][0] : "")).toUpperCase();
    $("#contaAvatar").textContent = ini;
    $("#railAvatar").textContent = ini;
    $("#railNome").textContent = exibido;
  }
  fS.addEventListener("submit", function (e) {
    e.preventDefault();
    var m = $("#senhaMsg");
    var d = Object.fromEntries(new FormData(fS));
    if ((d.nova || d.nova2) && d.nova !== d.nova2) { m.textContent = "As novas senhas não conferem."; m.className = "msg"; return; }
    if (d.nova && d.nova.length < 8) { m.textContent = "A nova senha precisa ter pelo menos 8 caracteres."; m.className = "msg"; return; }
    api("conta", { nome: d.nome, usuario: d.usuario, atual: d.atual, nova: d.nova || "" }).then(function (j) {
      m.textContent = d.nova ? "Conta e senha atualizadas!" : "Conta atualizada!"; m.className = "msg is-ok";
      fS.atual.value = fS.nova.value = fS.nova2.value = "";
      mostrarConta(j.usuario, j.nome);
      toast("Minha conta atualizada");
    }).catch(function (err) { m.textContent = err.message; m.className = "msg"; });
  });

  $("#btnSair").addEventListener("click", function () {
    if (sujo && !confirm("Há alterações não salvas. Sair mesmo assim?")) return;
    sujo = false;
    api("sair").then(function () { location.reload(); });
  });

  var icoLixo = '<svg viewBox="0 0 24 24"><path d="M9 3h6l1 2h4v2H4V5h4zm-3 6h12l-1 12H7z"/></svg>';
  var icoPlay = '<svg viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>';
  var icoPausa = '<svg viewBox="0 0 24 24"><path d="M7 5h4v14H7zm6 0h4v14h-4z"/></svg>';

  function renderTudo() {
    preencherCampos();
    renderTocadas();
    renderDestaques();
    renderProgramacao();
    renderLocutores();
    renderApoiadores();
    renderAnuncios();
    renderJogos();
    atualizarResumo();
  }

  // capa das notícias: usa a proporção real da imagem (ela cobre o quadro sem ser cortada antes)
  document.addEventListener("load", function (e) {
    var im = e.target;
    if (im && im.classList && im.classList.contains("nt-enq") && im.naturalWidth && im.naturalHeight) {
      im.style.setProperty("--r", (im.naturalWidth / im.naturalHeight).toFixed(4));
    }
  }, true);
  /* ---------- Notícias ---------- */
  var nt = { lista: [], carregada: false, filtro: "todas", ed: null, sujo: false };
  var CATS_PADRAO = ["Cidade", "Região", "Política", "Esporte", "Saúde", "Educação", "Polícia", "Economia", "Cultura", "Eventos", "Agronegócio", "Utilidade pública"];
  function dataHora(iso) {
    var d = new Date(iso);
    if (isNaN(d)) return "";
    var fuso = { timeZone: "America/Fortaleza" };
    return d.toLocaleDateString("pt-BR", fuso) + " às " + d.toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit", timeZone: "America/Fortaleza" }).replace(":", "h");
  }
  function meuNome() { return ($("#railNome") && $("#railNome").textContent.trim()) || "você"; }
  function carregarNoticias(forcar) {
    if (nt.carregada && !forcar) { renderNtLista(); return Promise.resolve(); }
    return api("noticias", null, { method: "GET" }).then(function (j) {
      nt.lista = j.lista || []; nt.carregada = true; renderNtLista();
    }).catch(function (e) { toast(e.message, true); });
  }
  function renderNtLista() {
    var pub = nt.lista.filter(function (n) { return n.publicada; }).length;
    $("#countNoticias").textContent = nt.lista.length ? pub : "";
    var q = semAcento($("#ntBusca").value.trim());
    var itens = nt.lista.filter(function (n) {
      if (nt.filtro === "pub" && !n.publicada) return false;
      if (nt.filtro === "rasc" && n.publicada) return false;
      return !q || semAcento(n.titulo + " " + n.subtitulo + " " + n.categoria).indexOf(q) !== -1;
    });
    var box = $("#ntAdminLista");
    if (!nt.lista.length) {
      box.innerHTML = '<div class="empty"><strong>Nenhuma notícia ainda.</strong><br>Clique em “+ Nova notícia” para escrever a primeira.</div>';
      return;
    }
    if (!itens.length) { box.innerHTML = '<p class="empty">Nada encontrado com esse filtro.</p>'; return; }
    box.innerHTML = itens.map(function (n) {
      var img = n.imagem ? '<img class="nt-enq" src="../' + esc(n.imagem) + '" alt="" loading="lazy" style="--z:' + num(n.z, 1) + ";--x:" + num(n.x, 0) + ";--y:" + num(n.y, 0) + '">' : '<span class="ntl__semimg">' + icoFoto + "</span>";
      var quando = n.publicada
        ? "Publicada em " + dataHora(n.criado) + (n.autor ? " por <strong>" + esc(n.autor) + "</strong>" : "") + (n.atualizado ? " · atualizada em " + dataHora(n.atualizado) : "")
        : "Rascunho criado em " + dataHora(n.criado) + (n.autor ? " por " + esc(n.autor) : "");
      return '<article class="ntl__item" data-id="' + esc(n.id) + '">' +
        '<button type="button" class="ntl__thumb" data-editar aria-label="Editar">' + img + "</button>" +
        '<div class="ntl__body">' +
        '<div class="ntl__tags"><span class="ntl__status ' + (n.publicada ? "is-pub" : "is-rasc") + '">' + (n.publicada ? "● No ar" : "Rascunho") + "</span>" +
        (n.categoria ? '<span class="ntl__cat">' + esc(n.categoria) + "</span>" : "") + "</div>" +
        '<h3><button type="button" data-editar>' + esc(n.titulo) + "</button></h3>" +
        '<p class="ntl__meta">' + quando + "</p></div>" +
        '<div class="ntl__acoes">' +
        '<a class="icon-btn" href="../' + encodeURIComponent(n.slug) + '" target="_blank" rel="noopener" title="' + (n.publicada ? "Ver no site" : "Pré-visualizar") + '" aria-label="Ver no site">↗</a>' +
        '<button type="button" class="btn btn--soft btn--sm" data-editar>Editar</button>' +
        '<button type="button" class="icon-btn" data-excluir title="Excluir" aria-label="Excluir">' + icoLixo + "</button>" +
        "</div></article>";
    }).join("");
    $$(".ntl__item", box).forEach(function (el) {
      var n = nt.lista.filter(function (x) { return x.id === el.dataset.id; })[0];
      $$("[data-editar]", el).forEach(function (b) { b.addEventListener("click", function () { abrirEditor(n); }); });
      $("[data-excluir]", el).addEventListener("click", function () { excluirNoticia(n); });
    });
  }
  $$("#ntFiltro button").forEach(function (b) {
    b.addEventListener("click", function () {
      nt.filtro = b.dataset.f;
      $$("#ntFiltro button").forEach(function (x) { x.classList.toggle("is-on", x === b); });
      renderNtLista();
    });
  });
  $("#ntBusca").addEventListener("input", renderNtLista);

  function excluirNoticia(n) {
    if (!n || !confirm("Excluir a notícia “" + n.titulo + "”?\nEla sai do site na hora e não dá para desfazer.")) return;
    api("noticia-excluir", { id: n.id }).then(function (j) {
      nt.lista = j.lista; nt.sujo = false; renderNtLista(); fecharEditor(); toast("Notícia excluída.");
    }).catch(function (e) { toast(e.message, true); });
  }

  // editor
  var F = { titulo: $("#ntTitulo"), sub: $("#ntSub"), texto: $("#ntTexto"), legenda: $("#ntLegenda"), cat: $("#ntCat") };
  function abrirEditor(n) {
    if (nt.sujo && !confirm("Há alterações não salvas na notícia aberta. Descartar?")) return;
    nt.ed = n ? JSON.parse(JSON.stringify(n)) : { id: "", titulo: "", subtitulo: "", categoria: "", imagem: "", z: 1, x: 0, y: 0, legenda: "", texto: "", publicada: false };
    F.titulo.value = nt.ed.titulo; F.sub.value = nt.ed.subtitulo; F.texto.value = nt.ed.texto;
    F.legenda.value = nt.ed.legenda; F.cat.value = nt.ed.categoria;
    nt.sujo = false;
    $("#ntListaView").hidden = true; $("#ntEditor").hidden = false;
    atualizarEditor();
    window.scrollTo(0, 0);
    if (!n) setTimeout(function () { F.titulo.focus(); }, 50);
  }
  function fecharEditor() {
    nt.ed = null; nt.sujo = false;
    $("#ntListaView").hidden = false; $("#ntEditor").hidden = true;
  }
  function atualizarEditor() {
    var e = nt.ed;
    $("#ntTituloConta").textContent = F.titulo.value.length + "/160";
    var img = $("#ntCapa img");
    img.hidden = !e.imagem;
    if (e.imagem && img.getAttribute("src") !== "../" + e.imagem) img.src = "../" + e.imagem;
    $(".nted__capa-vazia").hidden = !!e.imagem;
    $("#ntCapa").classList.toggle("tem-img", !!e.imagem);
    $("#ntEnq").hidden = !e.imagem;
    aplicarEnq();
    var info = [];
    info.push("<li><span>Situação</span><strong class=\"" + (e.publicada ? "is-pub" : "") + "\">" + (e.publicada ? "● No ar no site" : e.id ? "Rascunho (não aparece no site)" : "Nova notícia (ainda não salva)") + "</strong></li>");
    info.push("<li><span>Autor</span><strong>" + esc(e.autor || meuNome()) + "</strong></li>");
    info.push("<li><span>Publicada em</span><strong>" + (e.publicada || e.publicadaEm ? esc(dataHora(e.criado)) : "na hora em que você publicar") + "</strong></li>");
    if (e.atualizado) info.push("<li><span>Atualizada em</span><strong>" + esc(dataHora(e.atualizado)) + "</strong></li>");
    $("#ntInfo").innerHTML = info.join("");
    $("#ntPublicar").textContent = e.publicada ? "Salvar alterações da notícia" : "Publicar agora";
    $("#ntRascunho").textContent = e.publicada ? "Tirar do ar (voltar a rascunho)" : "Salvar como rascunho";
    var ver = $("#ntVer");
    ver.hidden = !e.slug;
    if (e.slug) { ver.href = "../" + encodeURIComponent(e.slug); ver.textContent = e.publicada ? "Ver no site ↗" : "Pré-visualizar ↗"; }
    $("#ntExcluir").hidden = !e.id;
    $("#ntEstado").textContent = nt.sujo ? "Alterações não salvas" : e.id ? "Tudo salvo" : "";
    $("#ntEstado").className = "nted__estado" + (nt.sujo ? " is-dirty" : "");
    var usadas = {};
    nt.lista.forEach(function (n) { if (n.categoria) usadas[n.categoria] = 1; });
    var todas = Object.keys(usadas).concat(CATS_PADRAO.filter(function (c) { return !usadas[c]; }));
    $("#ntCats").innerHTML = todas.map(function (c) { return '<option value="' + esc(c) + '">'; }).join("");
    $("#ntCatsSug").innerHTML = todas.slice(0, 12).map(function (c) {
      return '<button type="button" class="' + (c === F.cat.value ? "is-on" : "") + '">' + esc(c) + "</button>";
    }).join("");
    $$("#ntCatsSug button").forEach(function (b) {
      b.addEventListener("click", function () { F.cat.value = b.textContent; sujar(); });
    });
  }
  function sujar() { if (!nt.ed) return; nt.sujo = true; atualizarEditor(); }
  Object.keys(F).forEach(function (k) { F[k].addEventListener("input", sujar); });
  $("#ntNova").addEventListener("click", function () { abrirEditor(null); });
  $("#ntVoltar").addEventListener("click", function () {
    if (nt.sujo && !confirm("Sair sem salvar as alterações desta notícia?")) return;
    fecharEditor(); renderNtLista();
  });
  $("#ntExcluir").addEventListener("click", function () { excluirNoticia(nt.ed); });
  $$("#ntEditor [data-capa]").forEach(function (inp) {
    inp.addEventListener("change", function (e) {
      var f = e.target.files[0]; e.target.value = "";
      if (!f) return;
      toast("Enviando imagem…");
      enviarImagem(f).then(function (c) { nt.ed.imagem = c; nt.ed.z = 1; nt.ed.x = 0; nt.ed.y = 0; sujar(); toast("Imagem enviada. Arraste para enquadrar."); })
        .catch(function (err) { toast(err.message, true); });
    });
  });
  $("#ntSemCapa").addEventListener("click", function () { nt.ed.imagem = ""; sujar(); });

  // enquadramento da capa: arrastar move, rodinha/controle muda o tamanho (igual aos apoiadores)
  function aplicarEnq() {
    var e = nt.ed, img = $("#ntCapa img");
    if (!e) return;
    e.z = num(e.z, 1); e.x = num(e.x, 0); e.y = num(e.y, 0);
    img.style.setProperty("--z", e.z); img.style.setProperty("--x", e.x); img.style.setProperty("--y", e.y);
    $("#ntZoom").value = Math.round(e.z * 100);
    $("#ntZoomV").textContent = Math.round(e.z * 100) + "%";
  }
  (function () {
    var quadro = $("#ntCapa"), ini = null;
    quadro.addEventListener("pointerdown", function (ev) {
      if (ev.button || !nt.ed || !nt.ed.imagem) return;
      ini = { px: ev.clientX, py: ev.clientY, x: nt.ed.x, y: nt.ed.y, w: quadro.offsetWidth, h: quadro.offsetHeight };
      quadro.setPointerCapture(ev.pointerId); quadro.classList.add("is-arrastando"); ev.preventDefault();
    });
    quadro.addEventListener("pointermove", function (ev) {
      if (!ini) return;
      nt.ed.x = +limitar(ini.x + (ev.clientX - ini.px) / ini.w * 100, -100, 100).toFixed(2);
      nt.ed.y = +limitar(ini.y + (ev.clientY - ini.py) / ini.h * 100, -100, 100).toFixed(2);
      aplicarEnq();
    });
    function soltar() { if (!ini) return; ini = null; quadro.classList.remove("is-arrastando"); sujar(); }
    quadro.addEventListener("pointerup", soltar); quadro.addEventListener("pointercancel", soltar);
    quadro.addEventListener("wheel", function (ev) {
      if (!nt.ed || !nt.ed.imagem) return;
      ev.preventDefault();
      nt.ed.z = +limitar(nt.ed.z * (ev.deltaY < 0 ? 1.05 : 1 / 1.05), 0.3, 4).toFixed(3); aplicarEnq(); sujar();
    }, { passive: false });
    $("#ntZoom").addEventListener("input", function () { nt.ed.z = this.value / 100; aplicarEnq(); sujar(); });
    $("#ntCentro").addEventListener("click", function () { nt.ed.z = 1; nt.ed.x = 0; nt.ed.y = 0; aplicarEnq(); sujar(); });
  })();

  // barra de formatação: envolve a seleção
  $$(".nted__barra [data-fmt]").forEach(function (b) {
    b.addEventListener("click", function () {
      var t = F.texto, a = t.selectionStart, z = t.selectionEnd, sel = t.value.slice(a, z), novo, cur;
      if (b.dataset.fmt === "negrito") { novo = "**" + (sel || "texto em negrito") + "**"; }
      else {
        var pre = b.dataset.fmt === "intertitulo" ? "## " : "> ";
        var antes = t.value.slice(0, a), quebra = !antes || /\n\n$/.test(antes) ? "" : /\n$/.test(antes) ? "\n" : "\n\n";
        novo = quebra + pre + (sel || (pre === "## " ? "Intertítulo" : "Fala ou trecho em destaque")) + "\n\n";
      }
      t.setRangeText(novo, a, z, "end");
      cur = t.selectionEnd; t.focus(); t.setSelectionRange(cur, cur);
      sujar();
    });
  });

  function salvarNoticia(publicar) {
    var e = nt.ed;
    var dados = { id: e.id, titulo: F.titulo.value, subtitulo: F.sub.value, texto: F.texto.value, legenda: F.legenda.value, categoria: F.cat.value, imagem: e.imagem, z: e.z, x: e.x, y: e.y, publicada: publicar };
    if (!dados.titulo.trim()) { toast("Escreva o título da notícia.", true); F.titulo.focus(); return; }
    if (publicar && !dados.texto.trim()) { toast("Escreva o texto da notícia antes de publicar.", true); F.texto.focus(); return; }
    if (!publicar && e.publicada && !confirm("A notícia vai sair do site e virar rascunho. Continuar?")) return;
    var btn = publicar ? $("#ntPublicar") : $("#ntRascunho");
    btn.disabled = true;
    api("noticia-salvar", dados).then(function (j) {
      var era = e.publicada;
      nt.lista = j.lista; nt.ed = j.noticia; nt.sujo = false;
      atualizarEditor(); renderNtLista();
      toast(publicar ? (era ? "Notícia atualizada no site." : "Notícia publicada! Já está no site.") : (era ? "Notícia tirada do ar." : "Rascunho salvo."));
    }).catch(function (err) { toast(err.message, true); })
      .then(function () { btn.disabled = false; });
  }
  $("#ntPublicar").addEventListener("click", function () { salvarNoticia(true); });
  $("#ntRascunho").addEventListener("click", function () { salvarNoticia(false); });
  window.addEventListener("beforeunload", function (e) { if (nt.sujo) { e.preventDefault(); e.returnValue = ""; } });
  window.addEventListener("hashchange", function () { if ((location.hash || "").slice(1) === "noticias") carregarNoticias(); });

  /* ---------- Mais tocadas ---------- */
  var MAX_TOCADAS = 5, limiteAudio = 15 * 1024 * 1024;
  function nomeArquivo(u) { return /^uploads\//.test(u || "") ? "Áudio enviado" : (u || "").replace(/^https:\/\//, "").slice(0, 46); }
  function renderTocadas() {
    var lista = site.maisTocadas = site.maisTocadas || [];
    var box = $("#listaTocadas");
    $("#addTocada").disabled = lista.length >= MAX_TOCADAS;
    $("#tclDica").textContent = "Formatos: MP3, M4A ou OGG, até " + Math.floor(limiteAudio / 1048576) + " MB. Dica: use só um trecho de 30 a 60 segundos da música, que carrega rápido no celular.";
    var completas = lista.filter(function (m) { return m.musica && m.artista && m.foto && m.audio; }).length;
    var resumo = $("#tclResumo");
    if (resumo) resumo.innerHTML = '<div class="tcl__barra"><i style="width:' + Math.round(completas / MAX_TOCADAS * 100) + '%"></i></div>' +
      '<p><strong>' + lista.length + ' de ' + MAX_TOCADAS + '</strong> músicas no ranking · <strong>' + completas + '</strong> completas (nome, cantor, foto e áudio)</p>';
    box.innerHTML = lista.length ? lista.map(function (m, i) {
      var foto = m.foto ? '<img src="../' + esc(m.foto) + '" alt="">' : '<span>' + icoFoto + "<small>Foto</small></span>";
      var audio = m.audio
        ? '<div class="tcl__audio tcl__audio--pronto">' +
          '<audio preload="metadata" src="' + esc(/^uploads\//.test(m.audio) ? "../" + m.audio : m.audio) + '"></audio>' +
          '<button type="button" class="tcl__play" data-play aria-label="Ouvir trecho" title="Ouvir trecho">' + icoPlay + '</button>' +
          '<div class="tcl__faixa"><div class="tcl__progresso" data-progresso><i></i></div>' +
          '<div class="tcl__tempo"><span class="tcl__arq">' + esc(nomeArquivo(m.audio)) + '</span><span data-tempo>0:00</span></div></div>' +
          '<button type="button" class="icon-btn tcl__lixeira" data-sem-audio title="Remover áudio" aria-label="Remover áudio">' + icoLixo + '</button></div>'
        : '<div class="tcl__audio tcl__audio--vazio"><label class="btn btn--soft btn--sm">♪ Enviar áudio (MP3)<input type="file" accept="audio/mpeg,audio/mp3,audio/mp4,audio/x-m4a,audio/aac,audio/ogg,.mp3,.m4a,.ogg" hidden data-audio></label>' +
          '<span class="tcl__ou">ou</span><input data-link placeholder="cole o link https de um arquivo MP3" aria-label="Link do áudio"></div>';
      var checo = function (ok, txt) { return '<span class="tcl__chk' + (ok ? " is-ok" : "") + '">' + (ok ? "✓" : "•") + " " + txt + "</span>"; };
      var checks = '<div class="tcl__checks">' + checo(!!m.musica && !!m.artista, "Nome") + checo(!!m.foto, "Foto") + checo(!!m.audio, "Áudio") + "</div>";
      return '<article class="tcl__item' + (m.musica && m.artista && m.foto && m.audio ? " is-completa" : "") + '" data-i="' + i + '">' +
        '<span class="tcl__pos">' + (i + 1) + "º</span>" +
        '<label class="tcl__foto" title="Foto do cantor">' + foto + '<input type="file" accept="image/png,image/jpeg,image/webp,image/avif,.avif" hidden data-foto><em>Trocar</em></label>' +
        '<div class="tcl__campos">' + checks + '<div class="grid-2">' +
        '<label>Música <input data-k="musica" maxlength="80" placeholder="Nome da música" value="' + esc(m.musica) + '"></label>' +
        '<label>Cantor / banda <input data-k="artista" maxlength="80" placeholder="Quem canta" value="' + esc(m.artista) + '"></label></div>' + audio + "</div>" +
        '<div class="tcl__ord">' +
        '<button class="icon-btn" data-up title="Subir no ranking" aria-label="Subir"' + (i === 0 ? " disabled" : "") + ">↑</button>" +
        '<button class="icon-btn" data-down title="Descer no ranking" aria-label="Descer"' + (i === lista.length - 1 ? " disabled" : "") + ">↓</button>" +
        '<button class="icon-btn" data-del title="Remover" aria-label="Remover">' + icoLixo + "</button></div></article>";
    }).join("") : '<p class="empty">Nenhuma música no ranking. Clique em “+ Adicionar música”.</p>';
    $$(".tcl__item", box).forEach(function (el) {
      var i = +el.dataset.i, m = lista[i];
      $$("[data-k]", el).forEach(function (inp) { inp.addEventListener("input", function () { m[inp.dataset.k] = inp.value; marcar(); }); });
      $("[data-foto]", el).addEventListener("change", function (e) {
        toast("Enviando foto…");
        enviarImagem(e.target.files[0]).then(function (c) { m.foto = c; marcar(); renderTocadas(); toast("Foto enviada. Lembre de salvar."); })
          .catch(function (err) { toast(err.message, true); });
      });
      var fa = $("[data-audio]", el);
      if (fa) fa.addEventListener("change", function (e) {
        var f = e.target.files[0];
        if (!f) return;
        if (f.size > limiteAudio) { toast("Áudio muito grande (máximo " + Math.floor(limiteAudio / 1048576) + " MB). Use um trecho menor.", true); return; }
        var fd = new FormData(); fd.append("audio", f);
        var rot = fa.parentNode; rot.classList.add("is-enviando"); rot.firstChild.textContent = "Enviando áudio… ";
        api("upload-audio", fd).then(function (j) { m.audio = j.caminho; marcar(); renderTocadas(); toast("Áudio enviado. Lembre de salvar."); })
          .catch(function (err) { toast(err.message, true); renderTocadas(); });
      });
      var lk = $("[data-link]", el);
      if (lk) lk.addEventListener("change", function () {
        var v = lk.value.trim();
        if (!/^https:\/\/\S+$/i.test(v)) { toast("O link precisa começar com https://", true); return; }
        m.audio = v; marcar(); renderTocadas();
      });
      var au = $("audio", el), pl = $("[data-play]", el), pg = $("[data-progresso]", el);
      if (au && pl) {
        var fmt = function (t) { t = Math.max(0, Math.floor(t || 0)); return Math.floor(t / 60) + ":" + String(t % 60).padStart(2, "0"); };
        var tempo = $("[data-tempo]", el), barra = $("i", pg);
        var falhou = function () { toast("Não consegui tocar este trecho. Confira o arquivo ou envie de novo.", true); };
        pl.addEventListener("click", function () {
          if (!au.paused) { au.pause(); return; }
          $$("#listaTocadas audio").forEach(function (o) { if (o !== au) o.pause(); });
          // o navegador pode recusar o play (arquivo ainda carregando ou fora do ar): avisa em vez de ficar parado
          var tocou = au.play();
          if (tocou && tocou.catch) tocou.catch(falhou);
        });
        au.addEventListener("error", falhou);
        au.addEventListener("play", function () { pl.innerHTML = icoPausa; pl.classList.add("is-tocando"); });
        au.addEventListener("pause", function () { pl.innerHTML = icoPlay; pl.classList.remove("is-tocando"); });
        au.addEventListener("ended", function () { pl.innerHTML = icoPlay; pl.classList.remove("is-tocando"); });
        au.addEventListener("timeupdate", function () {
          var f = au.duration ? au.currentTime / au.duration : 0;
          barra.style.width = (f * 100) + "%"; tempo.textContent = fmt(au.currentTime);
        });
        au.addEventListener("loadedmetadata", function () { tempo.textContent = fmt(au.duration); });
        pg.addEventListener("click", function (e) {
          if (!au.duration) return;
          var r = pg.getBoundingClientRect(); au.currentTime = au.duration * Math.min(1, Math.max(0, (e.clientX - r.left) / r.width));
        });
      }
      var sa = $("[data-sem-audio]", el);
      if (sa) sa.addEventListener("click", function () { m.audio = ""; marcar(); renderTocadas(); });
      $("[data-up]", el).addEventListener("click", function () { moverTocada(i, -1); });
      $("[data-down]", el).addEventListener("click", function () { moverTocada(i, 1); });
      $("[data-del]", el).addEventListener("click", function () {
        if (!confirm("Remover “" + (m.musica || "esta música") + "” do ranking?")) return;
        lista.splice(i, 1); marcar(); renderTocadas();
      });
    });
  }
  function moverTocada(i, d) {
    var l = site.maisTocadas, j = i + d;
    if (j < 0 || j >= l.length) return;
    var t = l[i]; l[i] = l[j]; l[j] = t; marcar(); renderTocadas();
  }
  $("#addTocada").addEventListener("click", function () {
    site.maisTocadas = site.maisTocadas || [];
    if (site.maisTocadas.length >= MAX_TOCADAS) return;
    site.maisTocadas.push({ musica: "", artista: "", foto: "", audio: "" });
    marcar(); renderTocadas();
    var ult = $$("#listaTocadas .tcl__item").pop();
    if (ult) $("[data-k=musica]", ult).focus();
  });

  /* ---------- Visitas ao site ---------- */
  var vis = { periodo: "hoje", dados: null, timer: 0, carregando: false };
  var DIAS = ["Dom", "Seg", "Ter", "Qua", "Qui", "Sex", "Sáb"];
  var DIAS_LONGOS = ["domingo", "segunda", "terça", "quarta", "quinta", "sexta", "sábado"];
  function fmtN(n) { return Number(n || 0).toLocaleString("pt-BR"); }
  function fmtTempo(s) {
    s = Math.round(s || 0);
    if (s < 60) return s + "s";
    if (s < 3600) return Math.floor(s / 60) + "min " + (s % 60 ? (s % 60) + "s" : "");
    var h = Math.floor(s / 3600), m = Math.round((s % 3600) / 60);
    return h + "h" + (m ? " " + m + "min" : "");
  }
  function fmtHora(h) { return String(h).padStart(2, "0") + "h"; }
  function variacao(atual, ant) {
    if (!ant) return atual ? { t: "novo no período", c: "" } : { t: "", c: "" };
    var p = Math.round(((atual - ant) / ant) * 100);
    if (p === 0) return { t: "= igual ao período anterior", c: "" };
    return { t: (p > 0 ? "▲ " : "▼ ") + Math.abs(p) + "% vs. período anterior", c: p > 0 ? "is-up" : "is-down" };
  }
  function visStat(valor, rotulo, extra, cls) {
    return '<div class="stat ' + (cls || "") + '"><strong>' + valor + "</strong><span>" + rotulo + "</span>" +
      (extra && extra.t ? '<small class="' + extra.c + '">' + esc(extra.t) + "</small>" : "") + "</div>";
  }

  /* dica (tooltip) única, usada por todos os gráficos */
  var dica = document.createElement("div");
  dica.className = "vis-dica";
  dica.hidden = true;
  document.body.appendChild(dica);
  function esconderDica() { dica.hidden = true; dica.dono = null; }
  window.addEventListener("scroll", esconderDica, true);
  window.addEventListener("hashchange", esconderDica);
  function ligarDicas(box) {
    esconderDica();
    $$("[data-dica]", box).forEach(function (el) {
      el.addEventListener("mousemove", function (e) {
        if (e.sourceCapabilities && e.sourceCapabilities.firesTouchEvents) return;
        if (dica.hidden || dica.dono !== el) { dica.innerHTML = el.dataset.dica; dica.dono = el; dica.hidden = false; }
        var x = e.clientX + 14, y = e.clientY - 12, w = dica.offsetWidth;
        if (x + w > innerWidth - 8) x = e.clientX - w - 14;
        dica.style.transform = "translate(" + x + "px," + (y - dica.offsetHeight) + "px)";
      });
      el.addEventListener("mouseleave", esconderDica);
    });
  }

  function lista(box, itens, total) {
    if (!itens || !itens.length) { box.innerHTML = '<p class="vis-vazio">Sem dados no período.</p>'; return; }
    var max = Math.max.apply(null, itens.map(function (i) { return i.n; }));
    box.innerHTML = itens.map(function (i) {
      var pct = total ? Math.round((i.n / total) * 100) : 0;
      return '<div class="vis-item' + (i.outros ? " is-outros" : "") + '" data-dica="<b>' + esc(i.nome) + "</b><br>" + fmtN(i.n) + " visita(s) · " + pct + '%">' +
        '<span class="vis-item__nome">' + esc(i.nome) + '</span><span class="vis-item__num">' + fmtN(i.n) + " <em>" + pct + "%</em></span>" +
        '<span class="vis-item__barra"><i style="width:' + Math.max(2, (i.n / max) * 100) + '%"></i></span></div>';
    }).join("");
    ligarDicas(box);
  }

  function graficoSerie(d) {
    var box = $("#visSerie"), s = d.serie || [];
    $("#visSerieTit").textContent = d.porHora ? "Visitas por hora" : "Visitas por dia";
    var max = Math.max(1, Math.max.apply(null, s.map(function (x) { return x.v; })));
    var passo = max <= 4 ? 1 : Math.ceil(max / 4 / Math.pow(10, Math.floor(Math.log10(max / 4)))) * Math.pow(10, Math.floor(Math.log10(max / 4)));
    var topo = Math.max(passo, Math.ceil(max / passo) * passo), linhas = [];
    for (var v = topo; v >= 0; v -= passo) linhas.push('<div class="vis-eixo__l" style="bottom:' + (v / topo) * 100 + '%"><span>' + fmtN(v) + "</span></div>");
    var cadaRot = s.length > 45 ? 10 : s.length > 20 ? 5 : s.length > 12 ? 2 : 1;
    if (d.porHora) cadaRot = 3;
    var melhor = s.reduce(function (a, x, i) { return x.v > (s[a] || {}).v ? i : a; }, 0);
    box.innerHTML = '<div class="vis-eixo">' + linhas.join("") + '</div><div class="vis-barras" style="--n:' + s.length + '">' +
      s.map(function (x, i) {
        var quando = d.porHora ? "Das " + x.rot.replace("h", ":00") + " às " + String((i + 1) % 24).padStart(2, "0") + ":00" : DIAS_LONGOS[x.dia] + ", " + x.rot;
        return '<div class="vis-col' + (x.v && i === melhor ? " is-topo" : "") + '" data-dica="<b>' + quando + "</b><br>" + fmtN(x.v) + " visita(s) · " + fmtN(x.u) + ' visitante(s)">' +
          '<i style="height:' + (x.v ? Math.max(1.5, (x.v / topo) * 100) : 0) + '%"></i>' +
          '<span class="vis-col__rot">' + (i % cadaRot === 0 ? x.rot : "") + "</span></div>";
      }).join("") + "</div>";
    var tot = s.reduce(function (a, x) { return a + x.v; }, 0);
    $("#visSerieSub").textContent = tot ? (d.porHora ? "melhor hora: " : "melhor dia: ") + s[melhor].rot + " (" + fmtN(s[melhor].v) + ")" : "";
    ligarDicas(box);
  }

  function graficoHoras(d) {
    var h = d.horas || [], max = Math.max.apply(null, h), tot = h.reduce(function (a, b) { return a + b; }, 0);
    var box = $("#visHoras");
    if (!tot) { box.innerHTML = '<p class="vis-vazio">Sem dados no período.</p>'; $("#visPico").textContent = ""; return; }
    // melhor faixa de 2 horas seguidas
    var bi = 0, bv = -1;
    for (var i = 0; i < 24; i++) { var v2 = h[i] + h[(i + 1) % 24]; if (v2 > bv) { bv = v2; bi = i; } }
    var pico = h.indexOf(max);
    $("#visPico").innerHTML = "Mais movimento entre <strong>" + fmtHora(bi) + " e " + fmtHora((bi + 2) % 24) + "</strong> · pico às <strong>" + fmtHora(pico) + "</strong> (" + fmtN(max) + " visitas, " + Math.round((max / tot) * 100) + "% do total)";
    box.innerHTML = '<div class="vis-barras vis-barras--horas" style="--n:24">' + h.map(function (v, i) {
      return '<div class="vis-col' + (i === pico ? " is-topo" : "") + '" data-dica="<b>' + fmtHora(i) + " às " + fmtHora((i + 1) % 24) + "</b><br>" + fmtN(v) + ' visita(s)">' +
        '<i style="height:' + (v ? Math.max(2, (v / max) * 100) : 0) + '%"></i><span class="vis-col__rot">' + (i % 3 === 0 ? fmtHora(i) : "") + "</span></div>";
    }).join("") + "</div>";
    ligarDicas(box);
  }

  function graficoCalor(d) {
    var c = d.calor || [], max = 0;
    c.forEach(function (l) { l.forEach(function (v) { if (v > max) max = v; }); });
    var box = $("#visCalor");
    if (!max) { box.innerHTML = '<p class="vis-vazio">Sem dados no período.</p>'; return; }
    var ordem = [1, 2, 3, 4, 5, 6, 0], html = '<div class="vis-calor__grade">';
    ordem.forEach(function (dia) {
      html += '<span class="vis-calor__dia">' + DIAS[dia] + "</span>";
      for (var h = 0; h < 24; h++) {
        var v = c[dia][h], a = v ? 0.14 + 0.86 * (v / max) : 0;
        html += '<i style="--a:' + a.toFixed(2) + '" class="' + (v ? "" : "is-zero") + '" data-dica="<b>' + DIAS_LONGOS[dia] + ", " + fmtHora(h) + "</b><br>" + fmtN(v) + ' visita(s)"></i>';
      }
    });
    html += "<span></span>";
    for (var h2 = 0; h2 < 24; h2++) html += '<span class="vis-calor__hora">' + (h2 % 3 === 0 ? h2 : "") + "</span>";
    html += '</div><div class="vis-calor__leg"><span>menos</span><i style="--a:.14"></i><i style="--a:.43"></i><i style="--a:.71"></i><i style="--a:1"></i><span>mais</span></div>';
    box.innerHTML = html;
    ligarDicas(box);
  }

  function tabelaUltimas(d) {
    var t = $("#visUltimas"), u = d.ultimas || [];
    if (!u.length) { t.innerHTML = '<tbody><tr><td class="vis-vazio">Nenhuma visita no período.</td></tr></tbody>'; return; }
    var hoje = new Date().toDateString();
    t.innerHTML = "<thead><tr><th>Quando</th><th>Página</th><th>Origem</th><th>Cidade</th><th>Aparelho</th><th>Ficou</th><th></th></tr></thead><tbody>" +
      u.map(function (x) {
        var dt = new Date(x.t * 1000);
        var quando = (dt.toDateString() === hoje ? "" : dt.toLocaleDateString("pt-BR", { day: "2-digit", month: "2-digit" }) + " ") + dt.toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
        return "<tr><td>" + quando + "</td><td>" + esc(x.pagina) + "</td><td>" + esc(x.fonte) + (x.site && x.fonte === "Outros sites" ? ' <span class="muted">(' + esc(x.site) + ")</span>" : "") +
          "</td><td>" + (esc(x.cidade) || '<span class="muted">—</span>') + "</td><td>" + esc(x.disp) + ' <span class="muted">· ' + esc(x.so) + " · " + esc(x.nav) + "</span></td><td>" +
          (x.tempo ? fmtTempo(x.tempo) : '<span class="muted">—</span>') + '</td><td class="vis-tags">' +
          (x.novo ? '<span class="vis-tag">novo</span>' : "") + (x.ouviu ? '<span class="vis-tag vis-tag--ouviu">ouviu a rádio</span>' : "") + "</td></tr>";
      }).join("") + "</tbody>";
  }

  function renderVisitas(d) {
    var t = d.totais, a = d.anterior;
    $("#visAgora").textContent = fmtN(d.agora);
    $("#countAgora").textContent = d.agora ? d.agora : "";
    $("#visDesde").textContent = d.desde ? "Contando desde " + d.desde.split("-").reverse().join("/") + ". Mostrando: " + d.rotulo + "." : "O contador começou agora: as visitas aparecem aqui assim que alguém abrir o site.";
    var pctNovos = t.visitantes ? Math.round((t.novos / t.visitantes) * 100) : 0;
    $("#visTotais").innerHTML =
      visStat(fmtN(t.visitas), "visitas (páginas abertas)", variacao(t.visitas, a.visitas)) +
      visStat(fmtN(t.visitantes), "visitantes únicos", variacao(t.visitantes, a.visitantes)) +
      visStat(fmtN(t.ouvintes), "deram play na rádio", { t: t.visitantes ? Math.round((t.ouvintes / t.visitantes) * 100) + "% dos visitantes" : "", c: "" }) +
      visStat(fmtTempo(t.ouvindo), "tempo total ouvindo", { t: t.ouvintes ? "média de " + fmtTempo(t.ouvindo / t.ouvintes) + " por ouvinte" : "", c: "" }) +
      visStat(fmtTempo(t.tempoMedio), "tempo médio no site", { t: "", c: "" }) +
      visStat(pctNovos + "%", "visitantes novos", { t: fmtN(t.novos) + " novos · " + fmtN(t.visitantes - t.novos) + " voltaram", c: "" });
    graficoSerie(d);
    graficoHoras(d);
    graficoCalor(d);
    lista($("#visFontes"), d.fontes, t.visitas);
    lista($("#visCidades"), d.cidades, t.visitas);
    lista($("#visDisp"), d.dispositivos, t.visitas);
    lista($("#visPaginas"), d.paginas, t.visitas);
    lista($("#visSistemas"), d.sistemas, t.visitas);
    lista($("#visNav"), d.navegadores, t.visitas);
    lista($("#visEstados"), d.estados, t.visitas);
    lista($("#visSites"), d.sites, d.sites.reduce(function (s, i) { return s + i.n; }, 0));
    lista($("#visPaises"), d.paises, t.visitas);
    tabelaUltimas(d);
    $("#visAtual").textContent = "atualizado às " + new Date().toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
  }

  function carregarVisitas(silencioso) {
    if (vis.carregando) return;
    vis.carregando = true;
    if (!silencioso) $("section[data-tab=visitas]").classList.add("is-carregando");
    api("visitas&periodo=" + encodeURIComponent(vis.periodo), null, { method: "GET" })
      .then(function (d) { vis.dados = d; renderVisitas(d); })
      .catch(function (e) { if (!silencioso) toast(e.message, true); })
      .then(function () { vis.carregando = false; $("section[data-tab=visitas]").classList.remove("is-carregando"); });
  }
  function visitasVisivel() { return (location.hash || "").slice(1) === "visitas"; }
  $$("#visPeriodo button").forEach(function (b) {
    b.addEventListener("click", function () {
      vis.periodo = b.dataset.p;
      $$("#visPeriodo button").forEach(function (x) { x.classList.toggle("is-on", x === b); });
      $("#visCsv").href = "api.php?acao=visitas-csv&periodo=" + encodeURIComponent(vis.periodo);
      carregarVisitas();
    });
  });
  $("#visAtualizar").addEventListener("click", function () { carregarVisitas(); });
  window.addEventListener("hashchange", function () { if (visitasVisivel()) carregarVisitas(); });
  // atualiza sozinho a cada minuto enquanto a página de visitas estiver aberta
  setInterval(function () { if (visitasVisivel() && !document.hidden) carregarVisitas(true); }, 60000);

  var naoConta = $("#visNaoConta");
  try { naoConta.checked = localStorage.getItem("fmsc_naoconta") !== "0"; if (naoConta.checked) localStorage.setItem("fmsc_naoconta", "1"); } catch (e) {}
  naoConta.addEventListener("change", function () {
    try { localStorage.setItem("fmsc_naoconta", naoConta.checked ? "1" : "0"); } catch (e) {}
    toast(naoConta.checked ? "Pronto: suas visitas neste aparelho não serão contadas." : "Suas visitas neste aparelho voltarão a ser contadas.");
  });
  $("#visApagar").addEventListener("click", function () {
    var r = prompt("Isso apaga TODO o histórico de visitas e não dá para desfazer.\nPara confirmar, digite APAGAR:");
    if (r === null) return;
    if (r.trim().toUpperCase() !== "APAGAR") { toast("Nada foi apagado (a confirmação não confere).", true); return; }
    api("visitas-apagar", { confirmar: "APAGAR" }).then(function (j) {
      toast("Histórico apagado (" + j.apagados + " dia(s) removido(s)).");
      carregarVisitas();
    }).catch(function (e) { toast(e.message, true); });
  });

  /* ---------- Carregar ---------- */
  api("dados", null, { method: "GET" }).then(function (j) {
    site = j.site;
    rev = j.rev;
    site.geral = site.geral || {};
    site.programacao = site.programacao || {};
    site.destaques = site.destaques || [];
    site.anuncios = site.anuncios || [];
    site.jogos = site.jogos || [];
    site.maisTocadas = site.maisTocadas || [];
    fS.usuario.value = j.usuario;
    fS.nome.value = j.nome || "";
    mostrarConta(j.usuario, j.nome);
    preencherRodape();
    renderTudo();
    abrirAba();
    carregarVisitas(true);
    api("noticias", null, { method: "GET" }).then(function (j) {
      nt.lista = j.lista || []; nt.carregada = true; renderNtLista();
      if (j.limiteAudio) { limiteAudio = j.limiteAudio; renderTocadas(); }
    }).catch(function () {});
  }).catch(function (err) { toast(err.message, true); });
})();
