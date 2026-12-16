(function () {
  "use strict";

  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  // Conteúdo vindo do painel (data/site.json). Preenchido em carregar().
// ícones das redes (usados nos cartões da seção de contato)
var ICONES_REDE = {
  instagram: '<svg viewBox="0 0 24 24"><path d="M7.8 2h8.4A5.8 5.8 0 0 1 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8A5.8 5.8 0 0 1 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm-.2 2A3.6 3.6 0 0 0 4 7.6v8.8A3.6 3.6 0 0 0 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6A3.6 3.6 0 0 0 16.4 4H7.6zm9.65 1.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>',
  facebook: '<svg viewBox="0 0 24 24"><path d="M14 8V6c0-.8.2-1.3 1.4-1.3H17V1.2C16.7 1.1 15.6 1 14.4 1 11.8 1 10 2.6 10 5.5V8H7v3.5h3V23h4V11.5h3.1l.5-3.5H14z"/></svg>',
  tiktok: '<svg viewBox="0 0 24 24"><path d="M16.6 2h-3.4v13.4a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.4 6.3V8.6a8 8 0 0 0 4.6 1.5V6.7A4.6 4.6 0 0 1 16.6 2z"/></svg>',
  x: '<svg viewBox="0 0 24 24"><path d="M17.8 2.5h3.3l-7.2 8.2L22.4 21.5h-6.6l-5.2-6.8-5.9 6.8H1.4l7.7-8.8L1 2.5h6.8l4.7 6.2zm-1.2 17h1.8L6.6 4.3H4.6z"/></svg>',
  youtube: '<svg viewBox="0 0 24 24"><path d="M23 7.2a3 3 0 0 0-2.1-2.1C19 4.6 12 4.6 12 4.6s-7 0-8.9.5A3 3 0 0 0 1 7.2 31 31 0 0 0 .5 12 31 31 0 0 0 1 16.8a3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.8 31 31 0 0 0-.5-4.8zM9.7 15V9l5.8 3-5.8 3z"/></svg>',
};
  var site = { geral: {}, programacao: {}, apoiadores: [], locutores: [], destaques: [], anuncios: [], contato: {}, redes: {}, apoiadoresTexto: {} };

  function esc(t) {
    return String(t == null ? "" : t).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function safeLink(url) { return /^https?:\/\//i.test(url || "") ? url : ""; }
  function safeImg(src) { return /^uploads\/[a-f0-9]+\.(jpg|png|webp|gif|avif)$/.test(src || "") ? src : ""; }
  function iniciais(nome) {
    var p = String(nome || "").split(/\s+/).filter(function (w) { return w.length > 2; });
    return (p.slice(0, 2).map(function (w) { return w[0]; }).join("") || String(nome || "?").slice(0, 2)).toUpperCase();
  }
  function whatsLink(texto) {
    return "https://wa.me/" + (site.geral.whatsapp || "") + (texto ? "?text=" + encodeURIComponent(texto) : "");
  }
  function nomeRadio() { return site.geral.nome || "FM Sertão Central"; }
  var palette = [["#0b5d2e", "#1f9d55"], ["#8a5a00", "#f0a31a"], ["#064e3b", "#0f9f6e"], ["#14532d", "#4d7c0f"]];
  var arrow = '<svg viewBox="0 0 24 24"><path d="M7 17 17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  /* ---------- Menu mobile ---------- */
  var toggle = $("#menuToggle");
  function fecharMenu() {
    document.body.classList.remove("menu-open");
    toggle.setAttribute("aria-expanded", "false");
  }
  toggle.addEventListener("click", function () {
    var open = document.body.classList.toggle("menu-open");
    toggle.setAttribute("aria-expanded", open);
  });
  $$("#nav a").forEach(function (a) { a.addEventListener("click", fecharMenu); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") fecharMenu(); });

  /* ---------- Header ao rolar + mini player ---------- */
  var header = $(".header");
  var mini = $("#miniPlayer");
  var heroPlayer = $("#player");
  function onScroll() {
    header.classList.toggle("is-scrolled", window.scrollY > 10);
    var show = heroPlayer.getBoundingClientRect().bottom < 0;
    mini.classList.toggle("is-visible", show);
    mini.setAttribute("aria-hidden", !show);
    toTop.classList.toggle("is-visible", window.scrollY > 700);
  }
  var toTop = $("#toTop");
  toTop.addEventListener("click", function () { window.scrollTo({ top: 0, behavior: "smooth" }); });
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  /* ---------- Barras de áudio do player ---------- */
  (function () {
    var wave = $("#wave");
    var n = window.innerWidth < 600 ? 34 : 48;
    var html = "";
    for (var i = 0; i < n; i++) {
      var hi = 35 + Math.round(Math.abs(Math.sin(i * 0.55)) * 45 + Math.random() * 20);
      var lo = 10 + Math.round(Math.random() * 18);
      html += '<i style="--hi:' + hi + "%;--lo:" + lo + "%;animation-delay:" + (-Math.random() * 1.2).toFixed(2) + "s;animation-duration:" + (0.9 + Math.random() * 0.7).toFixed(2) + 's"></i>';
    }
    wave.innerHTML = html;
  })();

  /* ---------- Player ---------- */
  var audio = new Audio();
  audio.preload = "none";
  audio.hidden = true;
  document.body.appendChild(audio); // no documento, para o contador de visitas ver o play
  var status = $("#playerStatus");
  var volume = $("#volume");
  var state = "stopped"; // stopped | loading | playing

  function setState(s, msg) {
    state = s;
    document.body.dataset.player = s;
    status.textContent = msg;
    $$(".play-label").forEach(function (el) { el.textContent = s === "stopped" ? "Ouvir ao vivo" : "Pausar"; });
  }
  function play() {
    pararMusica();
    var url = site.geral.streamUrl;
    if (!url) { setState("stopped", "Transmissão on-line em breve"); return; }
    setState("loading", "Conectando…");
    if (canal) canal.postMessage({ t: "tocando", de: "site" });
    // recarrega o stream para tocar sempre "ao vivo", sem atraso
    audio.src = url + (url.indexOf("?") === -1 ? "?" : "&") + "t=" + Date.now();
    audio.volume = parseFloat(volume.value);
    audio.play().catch(function () { setState("stopped", "Não foi possível conectar. Tente novamente."); });
  }
  function stop() {
    audio.pause();
    audio.removeAttribute("src");
    audio.load();
    setState("stopped", "Pausado — clique para ouvir");
  }
  audio.addEventListener("playing", function () { setState("playing", "Você está ouvindo ao vivo"); });
  audio.addEventListener("waiting", function () { if (state === "playing") setState("loading", "Carregando…"); });
  audio.addEventListener("error", function () { if (audio.getAttribute("src")) setState("stopped", "Sinal indisponível no momento"); });
  $$("[data-play]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      fecharMenu();
      if (state === "stopped") play(); else stop();
    });
  });
  volume.addEventListener("input", function () {
    audio.volume = parseFloat(volume.value);
    try { localStorage.setItem("fm-volume", volume.value); } catch (e) {}
  });
  try { var volSalvo = localStorage.getItem("fm-volume"); if (volSalvo !== null) volume.value = volSalvo; } catch (e) {}

  /* ---------- Player em janela separada ----------
     Uma janelinha só com a rádio: continua tocando mesmo se o ouvinte fechar o site.
     O canal avisa um ao outro para nunca tocarem os dois ao mesmo tempo. */
  var canal = "BroadcastChannel" in window ? new BroadcastChannel("fm-sertao-player") : null;
  if (canal) {
    canal.onmessage = function (e) {
      var m = e.data || {};
      if (m.t === "tocando" && m.de === "janela") pararMusica();
      if (m.t === "tocando" && m.de === "janela" && state !== "stopped") {
        stop();
        setState("stopped", "Tocando na janela do player");
      }
    };
  }
  function abrirJanela() {
    fecharMenu();
    if (state !== "stopped") stop();
    var w = window.open("player.html?play=1", "fmSertaoPlayer", "popup,width=400,height=760");
    if (w) { try { w.focus(); } catch (e) {} setState("stopped", "Tocando na janela do player"); }
    else location.href = "player.html?play=1";      // bloqueador de pop-up: abre o player nesta aba
  }
  $$("[data-popout]").forEach(function (b) { b.addEventListener("click", abrirJanela); });

  /* ---------- Textos simples ---------- */
  function texto(chave, valor) {
    if (!valor) return;
    $$('[data-c="' + chave + '"]').forEach(function (el) { el.textContent = valor; });
  }
  function aplicarTextos() {
    var g = site.geral, at = site.apoiadoresTexto || {}, c = site.contato || {};
    texto("nome", g.nome);
    // slogan antigo (padrão de fábrica) vira o slogan oficial
    if (g.heroTitulo === "A rádio que é a" && g.heroDestaque === "cara do Sertão") { g.heroTitulo = "O Sertão"; g.heroDestaque = "ligado em você"; }
    texto("heroTag", g.heroTag); texto("heroTitulo", g.heroTitulo);
    texto("heroDestaque", g.heroDestaque); texto("heroTexto", g.heroTexto);
    texto("apTitulo", at.titulo); texto("apTexto", at.texto);
    texto("apCtaTitulo", at.ctaTitulo); texto("apCtaTexto", at.ctaTexto);
    texto("textoAnuncio", c.textoAnuncio);
    texto("telefone", c.telefone); texto("email", c.email); texto("endereco", c.endereco);
    $("#miniName").textContent = nomeRadio();

    var w = $("#ctWhats");
    w.hidden = !g.whatsapp && !c.telefone;
    if (g.whatsapp) w.href = whatsLink(); else w.removeAttribute("href");
    $("#ctEmail").href = "mailto:" + (c.email || "");
    $("#ctEmail").hidden = !c.email;
    $("#ctEndereco").hidden = !c.endereco;
    var mapa = c.endereco ? "https://www.google.com/maps/search/?api=1&query=" + encodeURIComponent(c.endereco) : "#contato";
    $("#ctEndereco").href = mapa;
    // mapa embutido do Google Maps para o mesmo endereço (sem chave de API)
    $("#ctMapa").src = c.endereco ? "https://www.google.com/maps?q=" + encodeURIComponent(c.endereco) + "&output=embed" : "";
    $("#ctMapaWrap").hidden = !c.endereco;

    // rodapé: "Fale com a rádio"
    var fw = $("#ftWhats");
    fw.hidden = !g.whatsapp;
    if (g.whatsapp) fw.href = whatsLink();
    $("#ftEmail").hidden = !c.email;
    $("#ftEmail").href = "mailto:" + (c.email || "");
    $("#ftEndereco").hidden = !c.endereco;
    $("#ftEndereco").href = mapa;


    // contato: redes com o @ de cada uma
    var nomesRede = { instagram: "Instagram", facebook: "Facebook", tiktok: "TikTok", x: "X", youtube: "YouTube" };
    var chips = Object.keys(nomesRede).map(function (k) {
      var url = safeLink((site.redes || {})[k]);
      if (!url) return "";
      var ico = ICONES_REDE[k] || "";
      var u = url.replace(/[?#].*$/, "").replace(/\/+$/, "").split("/").pop();
      var arroba = k === "facebook" ? "facebook.com/" + u : "@" + u.replace(/^@/, "");
      return '<a class="csocial__item csocial__item--' + k + '" href="' + esc(url) + '" target="_blank" rel="noopener" aria-label="' + nomesRede[k] + '" title="' + nomesRede[k] + '">' +
        ico + "<span><small>" + nomesRede[k] + "</small><b>" + esc(arroba) + "</b></span></a>";
    }).join("");
    $("#ctRedes").innerHTML = chips;
    $("#ctRedes").hidden = !chips;

    $("#sponsorCta").href = whatsLink("Olá! Tenho interesse em ser apoiador da " + nomeRadio() + " " + (g.frequencia || "") + ".");

    (site.destaques || []).forEach(function (d, i) {
      var card = $$(".feature")[i];
      if (!card) return;
      if (d.titulo) $("h3", card).textContent = d.titulo;
      // textos antigos (padrão) aparecem na versão curta
      var curtos = {
        "Programação sem parar, do amanhecer à madrugada.": "Programação sem parar, de dia e de noite.",
        "As notícias que importam para a nossa gente, em primeira mão.": "As notícias da nossa região em primeira mão.",
        "Mande seu recado e peça aquela música que marca o seu dia.": "Mande seu recado e peça a sua música.",
        "No rádio, no celular ou no computador — sempre com você.": "No rádio, no celular ou no computador."
      };
      if (d.texto) $("p", card).textContent = curtos[d.texto] || d.texto;
    });

    if ("mediaSession" in navigator) {
      navigator.mediaSession.metadata = new MediaMetadata({
        title: nomeRadio() + " " + (g.frequencia || ""),
        artist: "Ao vivo",
        artwork: [{ src: "assets/img/icon-512.png", sizes: "512x512", type: "image/png" }]
      });
      navigator.mediaSession.setActionHandler("play", play);
      navigator.mediaSession.setActionHandler("pause", stop);
    }
  }

  /* ---------- Locutores ---------- */
  /* ---------- Card do locutor (mesmo código no painel) ---------- */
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
  function renderLocutores() {
    var l = site.locutores || [];
    if (!l.length) { $("#locutores").hidden = true; return; }
    $("#hosts").innerHTML = l.map(function (h, i) {
      return htmlLocutor(h, i, { foto: safeImg(h.foto), grade: site.programacao, freq: site.geral.frequencia, base: "" });
    }).join("");
  }

  /* ---------- Programação ---------- */
  var box = $("#schedule");
  var tabs = $$(".tabs [role=tab]");
  function toMin(hhmm) {
    var p = String(hhmm || "0:0").split(":");
    return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
  }
  function dayKey(d) {
    var w = d.getDay();
    return w === 0 ? "domingo" : w === 6 ? "sabado" : "semana";
  }
  function nowMin() { var n = new Date(); return n.getHours() * 60 + n.getMinutes() + n.getSeconds() / 60; }
  function isNow(item, key) {
    if (dayKey(new Date()) !== key) return false;
    var m = nowMin(), s = toMin(item.inicio), e = toMin(item.fim);
    return s < e ? m >= s && m < e : m >= s || m < e; // atravessa meia-noite
  }
  function render(key) {
    var list = ((site.programacao || {})[key] || []).filter(function (it) { return it.titulo; });
    box.innerHTML = list.length ? list.map(function (it) {
      var live = isNow(it, key);
      // programas de hoje que já terminaram ficam mais apagados
      var hoje = dayKey(new Date()) === key, s = toMin(it.inicio), e = toMin(it.fim);
      var passou = !live && hoje && e > s && nowMin() >= e;
      return '<article class="slot' + (live ? " is-live" : "") + (passou ? " is-past" : "") + '">' +
        (live ? '<span class="slot__badge"><span class="live-dot"></span>No ar</span>' : "") +
        '<div class="slot__time">' + esc(it.inicio) + " <span>– " + esc(it.fim) + "</span></div>" +
        '<div class="slot__info"><h3>' + esc(it.titulo) + "</h3>" + (it.apresentador ? "<p>" + esc(it.apresentador) + "</p>" : "") + "</div>" +
        "</article>";
    }).join("") : '<p class="empty">Programação em breve.</p>';
    tabs.forEach(function (t) { t.setAttribute("aria-selected", t.dataset.day === key); });
  }
  tabs.forEach(function (t) { t.addEventListener("click", function () { render(t.dataset.day); }); });

  function updateNow() {
    var key = dayKey(new Date());
    var list = ((site.programacao || {})[key] || []).filter(function (it) { return it.titulo; });
    var idx = -1;
    list.forEach(function (it, i) { if (idx < 0 && isNow(it, key)) idx = i; });
    var cur = list[idx];
    $("#nowShow").textContent = cur ? cur.titulo : "Programação ao vivo";
    $("#nowHost").textContent = cur ? (cur.apresentador || nomeRadio()) : nomeRadio();
    $("#miniShow").textContent = (cur ? cur.titulo : (site.geral.frequencia || "104,9") + " FM") + " · Ao vivo";

    if (cur) {
      var s = toMin(cur.inicio), e = toMin(cur.fim), m = nowMin();
      if (e <= s) { e += 1440; if (m < s) m += 1440; }
      $("#nowProgress").style.width = Math.max(0, Math.min(100, (m - s) / (e - s) * 100)) + "%";
      $("#nowStart").textContent = cur.inicio;
      $("#nowEnd").textContent = cur.fim;
    } else {
      $("#nowProgress").style.width = "0";
      $("#nowStart").textContent = "--:--";
      $("#nowEnd").textContent = "--:--";
    }
    var next = idx >= 0 ? list[(idx + 1) % list.length] : null;
    if (!next) {
      var m2 = nowMin();
      next = list.filter(function (it) { return toMin(it.inicio) > m2; })[0] || list[0];
    }
    $(".player__next").hidden = !next || next === cur;
    if (next) {
      $("#nextShow").textContent = next.titulo + (next.apresentador ? " · " + next.apresentador : "");
      $("#nextTime").textContent = next.inicio;
    }
  }
  setInterval(function () {
    updateNow();
    var sel = tabs.filter(function (t) { return t.getAttribute("aria-selected") === "true"; })[0];
    if (sel) render(sel.dataset.day);
  }, 30000);


  /* ---------- Card do apoiador (mesmo código no painel) ---------- */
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

  /* ---------- Apoiadores ---------- */
  var sBox = $("#sponsors");
  var sFilters = $("#sponsorFilters");
  function ativos() { return (site.apoiadores || []).filter(function (s) { return s.ativo; }); }

  function renderTicker() {
    // só a logomarca passando: apoiadores sem logo ficam fora da faixa
    var list = ativos().filter(function (s) { return safeImg(s.logo); });
    $(".strip__faixa").hidden = !list.length;
    if (!list.length) return;
    var item = function (s) {
      var img = safeImg(s.logo), link = safeLink(s.link);
      var inner = '<img src="' + esc(img) + '" alt="' + esc(s.nome) + '" title="' + esc(s.nome) + '" loading="lazy">';
      return link ? '<a class="tick" href="' + esc(link) + '" target="_blank" rel="noopener">' + inner + "</a>"
                  : '<span class="tick">' + inner + "</span>";
    };
    var once = list.map(item).join("");
    // repete até preencher bem a faixa, depois duplica para o loop contínuo
    var reps = Math.max(1, Math.ceil(8 / list.length));
    var half = new Array(reps + 1).join(once);
    var track = $("#ticker");
    track.innerHTML = half + half;
    track.style.setProperty("--dur", Math.max(20, list.length * reps * 4) + "s");
    $$(".tick", track).slice(list.length * reps).forEach(function (el) { el.setAttribute("aria-hidden", "true"); el.tabIndex = -1; });
  }

  function renderSponsors(cat) {
    var list = ativos()
      .filter(function (s) { return cat === "Todos" || s.categoria === cat; })
      .sort(function (a, b) { return (b.master ? 1 : 0) - (a.master ? 1 : 0); });
    sBox.innerHTML = list.map(function (s, i) {
      return htmlApoiador(s, i, { logo: safeImg(s.logo), link: safeLink(s.link) });
    }).join("") || '<p class="sponsors__empty">Nenhum apoiador nesta categoria ainda.</p>';
    $$("button", sFilters).forEach(function (b) { b.setAttribute("aria-selected", b.dataset.cat === cat); });
  }

  function initSponsors() {
    var list = ativos();
    if (!list.length) {
      sFilters.hidden = true;
      sBox.innerHTML = '<p class="sponsors__empty">Seja o primeiro apoiador da ' + esc(nomeRadio()) + "!</p>";
      return;
    }
    var cats = ["Todos"].concat(list.map(function (s) { return s.categoria; })
      .filter(function (c, i, a) { return c && a.indexOf(c) === i; }));
    sFilters.hidden = cats.length < 3; // só mostra filtro com 2+ categorias
    sFilters.innerHTML = cats.map(function (c) {
      return '<button role="tab" data-cat="' + esc(c) + '">' + esc(c) + "</button>";
    }).join("");
    $$("button", sFilters).forEach(function (b) {
      b.addEventListener("click", function () { renderSponsors(b.dataset.cat); });
    });
    renderSponsors("Todos");
  }

  /* ---------- Pedido de música via WhatsApp ---------- */
  var form = $("#requestForm");
  var msg = $("#formMsg");
  var conta = $("#recadoConta");
  function contar() { conta.textContent = form.recado.value.length + "/300"; }
  form.recado.addEventListener("input", contar);
  form.addEventListener("reset", function () { setTimeout(contar, 0); });
  form.addEventListener("submit", function (e) {
    e.preventDefault();
    var data = new FormData(form);
    var nome = (data.get("nome") || "").trim();
    if (!nome) {
      msg.textContent = "Por favor, informe seu nome.";
      msg.className = "form__msg is-error";
      form.nome.focus();
      return;
    }
    if (!site.geral.whatsapp) {
      msg.textContent = "Pedidos pelo site em breve. Ligue para o estúdio!";
      msg.className = "form__msg is-error";
      return;
    }
    var t = "*" + (data.get("tipo") || "Pedido") + " — " + nomeRadio() + " " + (site.geral.frequencia || "") + "*\n" +
      "Nome: " + nome + "\n" +
      (data.get("cidade") ? "Cidade: " + data.get("cidade").trim() + "\n" : "") +
      (data.get("musica") ? "Música: " + data.get("musica").trim() + "\n" : "") +
      (data.get("recado") ? "Recado: " + data.get("recado").trim() : "");
    window.open(whatsLink(t), "_blank", "noopener");
    msg.textContent = "Abrindo o WhatsApp… Obrigado pela participação!";
    msg.className = "form__msg is-ok";
    form.reset();
  });

  /* ---------- Publicidade (card de destaque) ---------- */
  var ads = { i: 0, n: 0, timer: null };
  function renderAnuncios() {
    var lista = (site.anuncios || []).filter(function (a) { return a.ativo && (a.titulo || safeImg(a.imagem)); });
    var sec = $("#publicidade");
    ads.n = lista.length;
    sec.hidden = !ads.n;
    $("#strip").hidden = !ads.n && !ativos().some(function (s) { return safeImg(s.logo); });
    ads.lista = lista;
    sec.classList.toggle("is-single", ads.n < 2);
    if (!ads.n) return;
    $("#adsTrack").innerHTML = lista.map(function (a, i) {
      var img = safeImg(a.imagem);
      var interno = /^#[a-z0-9-]+$/i.test(a.link || "");
      var link = interno ? a.link : safeLink(a.link);
      var alvo = !link ? "" : interno ? ' href="' + esc(link) + '"' : ' href="' + esc(link) + '" target="_blank" rel="noopener sponsored"';
      var rot = ' role="group" aria-roledescription="destaque" aria-label="' + (i + 1) + " de " + lista.length + '"';
      var tag = link ? "a" : "div";
      // arte quadrada inteira; sem imagem, um card com título e subtítulo
      var miolo = img
        ? '<img src="' + esc(img) + '" alt="' + esc(a.titulo || "Destaque") + '" loading="' + (i ? "lazy" : "eager") + '">'
        : '<span class="ad__texto"><img class="ad__marca" src="assets/img/icon-512.png" alt="">' +
          "<strong>" + esc(a.titulo) + "</strong>" + (a.texto ? "<span>" + esc(a.texto) + "</span>" : "") + "</span>";
      return "<" + tag + ' class="ad' + (img ? " ad--img" : "") + '"' + alvo + rot + ">" + miolo + "</" + tag + ">";
    }).join("");
    $("#adsDots").innerHTML = lista.map(function (a, i) {
      return '<button type="button" role="tab" aria-label="Destaque ' + (i + 1) + '"></button>';
    }).join("");
    $$("#adsDots button").forEach(function (b, i) { b.addEventListener("click", function () { irAnuncio(i, true); }); });
    irAnuncio(0);
  }
  function irAnuncio(i, manual) {
    if (!ads.n) return;
    ads.i = (i + ads.n) % ads.n;
    $("#adsTrack").style.transform = "translateX(" + (-100 * ads.i) + "%)";
    $$("#adsDots button").forEach(function (b, k) { b.setAttribute("aria-selected", k === ads.i); });
    $$("#adsTrack > .ad").forEach(function (el, k) { el.setAttribute("aria-hidden", k !== ads.i); el.inert = k !== ads.i; });
    // chamada de uma palavra acima da arte (ex.: "Oportunidade")
    var ch = $("#adsChamada"), txt = ((ads.lista || [])[ads.i] || {}).etiqueta || "";
    ch.hidden = !txt; ch.textContent = txt;
    ch.classList.remove("is-novo"); void ch.offsetWidth; ch.classList.add("is-novo");
    autoAnuncio(manual);
  }
  function autoAnuncio(parar) {
    clearInterval(ads.timer);
    if (ads.n > 1 && !parar && !matchMedia("(prefers-reduced-motion: reduce)").matches) {
      ads.timer = setInterval(function () { irAnuncio(ads.i + 1); }, 7000);
    }
  }
  $$("#adsNav [data-dir]").forEach(function (b) {
    b.addEventListener("click", function () { irAnuncio(ads.i + +b.dataset.dir, true); });
  });
  (function () {
    var vp = $("#publicidade .ads__viewport"), x0 = null;
    vp.addEventListener("mouseenter", function () { clearInterval(ads.timer); });
    vp.addEventListener("mouseleave", function () { autoAnuncio(); });
    vp.addEventListener("touchstart", function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    vp.addEventListener("touchend", function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) irAnuncio(ads.i + (dx < 0 ? 1 : -1), true);
      x0 = null;
    });
  })();

  /* ---------- Animações ao aparecer ---------- */
  var io = "IntersectionObserver" in window ? new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); }
    });
  }, { threshold: 0.1, rootMargin: "0px 0px -40px 0px" }) : null;
  function animar() {
    if (!io) return;
    $$(".section__head, .feature, .host, .request, .sponsor, .cta, .contact > *").forEach(function (el, i) {
      if (el.classList.contains("reveal")) return;
      el.classList.add("reveal");
      el.style.transitionDelay = (i % 4) * 60 + "ms";
      io.observe(el);
    });
  }

  $("#year").textContent = new Date().getFullYear();
  setState("stopped", "Clique para ouvir");

  /* ---------- Futebol (cards em js/futebol.js) ---------- */
  var fxLigado = false;
  function renderFutebol() {
    var F = window.Futebol;
    if (!F) return;
    var sec = $("#futebol"), track = $("#fxTrack");
    var lista = F.proximos(site.jogos);
    if (!lista.length) lista = F.resultados(site.jogos).slice(0, 6);
    sec.hidden = !lista.length;
    if (!lista.length) return;
    var opt = { freq: site.geral.frequencia || "104,9", radioNome: nomeRadio() + " " + (site.geral.frequencia || "104,9") };
    track.innerHTML = lista.slice(0, 12).map(function (j) { return F.card(j, opt); }).join("");
    if (fxLigado) return atualizarSetas();
    fxLigado = true;
    // "Ouvir" no card: toca a rádio pelo player do site
    F.ligar(track, function () { var pl = $("[data-play]"); if (state === "stopped" && pl) pl.click(); });
    function passo() { var c = track.firstElementChild; return c ? c.offsetWidth + 16 : 260; }
    $("#fxAnt").addEventListener("click", function () { track.scrollBy({ left: -passo() * 2, behavior: "smooth" }); });
    $("#fxProx").addEventListener("click", function () { track.scrollBy({ left: passo() * 2, behavior: "smooth" }); });
    function atualizarSetas() {
      var fim = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      $("#fxAnt").disabled = track.scrollLeft <= 4;
      $("#fxProx").disabled = fim;
      $("#fxStrip").classList.toggle("no-fim", fim);
    }
    track.addEventListener("scroll", atualizarSetas, { passive: true });
    window.addEventListener("resize", atualizarSetas);
    atualizarSetas();
  }

  // capa das notícias: usa a proporção real da imagem (ela cobre o quadro sem ser cortada antes)
  document.addEventListener("load", function (e) {
    var im = e.target;
    if (im && im.classList && im.classList.contains("nt-enq") && im.naturalWidth && im.naturalHeight) {
      im.style.setProperty("--r", (im.naturalWidth / im.naturalHeight).toFixed(4));
    }
  }, true);
  /* ---------- Notícias (últimas 4) e Mais tocadas ---------- */
  var ntLista = [];
  function dataCurta(iso) {
    var d = new Date(iso);
    if (isNaN(d)) return "";
    var hoje = new Date(); hoje.setHours(0, 0, 0, 0);
    var hora = String(d.getHours()).padStart(2, "0") + "h" + String(d.getMinutes()).padStart(2, "0");
    if (d >= hoje) return "Hoje, " + hora;
    if (d >= hoje - 864e5) return "Ontem, " + hora;
    return d.toLocaleDateString("pt-BR") + " · " + hora;
  }
  function cardNoticia(n) {
    var img = safeImg(n.imagem)
      ? '<img class="nt-enq" src="' + esc(n.imagem) + '" alt="" loading="lazy" style="--z:' + num(n.z, 1) + ";--x:" + num(n.x, 0) + ";--y:" + num(n.y, 0) + ";--r:" + num(n.r, 1.7778) + '">'
      : '<span class="nt-card__semimg" aria-hidden="true"><img src="assets/img/icon-192.png" alt=""></span>';
    return '<article class="nt-card"><a href="noticia.php?n=' + encodeURIComponent(n.slug) + '" class="nt-card__link">' +
      '<div class="nt-card__img">' + img + (n.categoria ? '<span class="nt-cat">' + esc(n.categoria) + "</span>" : "") + "</div>" +
      '<div class="nt-card__body"><h3>' + esc(n.titulo) + "</h3>" + (n.subtitulo ? "<p>" + esc(n.subtitulo) + "</p>" : "") +
      '<span class="nt-meta"><time datetime="' + esc(n.criado) + '">' + esc(n.quando || dataCurta(n.criado)) + "</time>" +
      (n.autor ? " · Por " + esc(n.autor) : "") + "</span></div></a></article>";
  }
  function renderNoticiasHome() {
    var bloco = $("#ntBloco"), grade = $("#ntGrade");
    bloco.hidden = !ntLista.length;
    grade.classList.toggle("is-um", ntLista.length === 1);
    grade.innerHTML = ntLista.map(cardNoticia).join("");
    layoutNt();
  }
  function layoutNt() {
    var temNt = !$("#ntBloco").hidden, temTop = !$("#mais-tocadas").hidden;
    $("#noticias").hidden = !temNt && !temTop;
    $("#homeNt").classList.toggle("is-so-noticias", temNt && !temTop);
    $("#homeNt").classList.toggle("is-so-tocadas", !temNt && temTop);
  }
  function carregarNoticias() {
    fetch("noticias.php?formato=json&limite=4&t=" + Date.now(), { cache: "no-store" })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (j) { ntLista = (j && j.lista) || []; renderNoticiasHome(); })
      .catch(function () { ntLista = []; renderNoticiasHome(); });
  }

  // Mais tocadas: um trecho de cada música; nunca toca junto com a rádio ao vivo.
  var musica = new Audio(), musicaAtual = -1;
  musica.preload = "none";
  function safeAudio(src) {
    return /^uploads\/[a-f0-9]+\.(mp3|m4a|aac|ogg|oga|wav)$/.test(src || "") || /^https:\/\/[^\s"'<>]+$/i.test(src || "") ? src : "";
  }
  var icoPlay = '<svg class="i-play" viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>';
  var icoPausa = '<svg class="i-pausa" viewBox="0 0 24 24"><path d="M6 4h4v16H6zm8 0h4v16h-4z"/></svg>';
  var icoNota = '<svg viewBox="0 0 24 24"><path d="M19 3v12.5a3.5 3.5 0 1 1-2-3.16V7l-8 1.6v8.9a3.5 3.5 0 1 1-2-3.16V5.4z"/></svg>';
  function tocadas() {
    return (site.maisTocadas || []).filter(function (m) { return m && (m.musica || m.artista); }).slice(0, 5);
  }
  function renderTocadas() {
    var lista = tocadas(), box = $("#topLista");
    pararMusica();
    $("#mais-tocadas").hidden = !lista.length;
    box.innerHTML = lista.map(function (m, i) {
      var foto = safeImg(m.foto)
        ? '<img class="top__foto" src="' + esc(m.foto) + '" alt="' + esc(m.artista) + '" loading="lazy">'
        : '<span class="top__foto top__foto--vazia">' + icoNota + "</span>";
      var tem = !!safeAudio(m.audio);
      return '<li class="top__item" data-i="' + i + '"><span class="top__pos">' + (i + 1) + "</span>" + foto +
        '<div class="top__txt"><strong>' + esc(m.musica || "Música") + "</strong><span>" + esc(m.artista || "") + '</span><span class="top__barra"><i></i></span></div>' +
        '<button type="button" class="top__play"' + (tem ? "" : " disabled") + ' aria-label="' + (tem ? "Ouvir " : "Sem áudio: ") + esc(m.musica) + '">' + icoPlay + icoPausa + "</button></li>";
    }).join("");
    $$(".top__play", box).forEach(function (b) {
      b.addEventListener("click", function () { tocarMusica(+b.closest(".top__item").dataset.i); });
    });
    layoutNt();
  }
  function marcarTocando() {
    $$("#topLista .top__item").forEach(function (li) {
      var on = +li.dataset.i === musicaAtual;
      li.classList.toggle("is-tocando", on && !musica.paused);
      li.classList.toggle("is-carregando", on && musica.dataset.carregando === "1");
      var b = $(".top__play", li);
      if (b && !b.disabled) b.setAttribute("aria-label", (on && !musica.paused ? "Pausar " : "Ouvir ") + ($("strong", li).textContent));
    });
  }
  function pararMusica() {
    if (musicaAtual === -1) return;
    musica.pause();
    musicaAtual = -1;
    musica.dataset.carregando = "";
    marcarTocando();
  }
  function tocarMusica(i) {
    var m = tocadas()[i];
    if (!m) return;
    if (i === musicaAtual && !musica.paused) { pararMusica(); return; }
    if (state !== "stopped") stop();                       // pausa a rádio ao vivo
    if (canal) canal.postMessage({ t: "tocando", de: "site" }); // e a janela do player
    if (i !== musicaAtual) { musica.src = safeAudio(m.audio); }
    musicaAtual = i;
    musica.volume = parseFloat(volume.value) || 1;
    musica.dataset.carregando = "1";
    marcarTocando();
    musica.play().catch(function () { musica.dataset.carregando = ""; pararMusica(); });
  }
  musica.addEventListener("playing", function () { musica.dataset.carregando = ""; marcarTocando(); });
  musica.addEventListener("pause", marcarTocando);
  musica.addEventListener("ended", function () { pararMusica(); });
  musica.addEventListener("error", function () { if (musicaAtual !== -1) pararMusica(); });
  musica.addEventListener("timeupdate", function () {
    var li = $('#topLista .top__item[data-i="' + musicaAtual + '"] .top__barra i');
    if (li && musica.duration) li.style.width = (musica.currentTime / musica.duration) * 100 + "%";
  });

  /* ---------- Carregar conteúdo do painel ---------- */
  function aplicar(d) {
    if (d && typeof d === "object") {
      Object.keys(d).forEach(function (k) { site[k] = d[k]; });
      site.geral = site.geral || {};
    }
    aplicarTextos();
    renderLocutores();
    render(dayKey(new Date()));
    updateNow();
    renderTicker();
    renderAnuncios();
    renderFutebol();
    renderTocadas();
    initSponsors();
    animar();
  }
  function buscar(url) {
    return fetch(url + "?t=" + Date.now(), { cache: "no-store" }).then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.json();
    });
  }
  carregarNoticias();
  buscar("data/site.json")
    .catch(function () { return buscar("data/site.default.json"); })
    .then(aplicar)
    .catch(function () { aplicar(null); });
})();

/* celular: a lupa fechada abre a caixa de digitação em vez de ir direto para as notícias */
(function () {
  var f = document.querySelector(".hsearch");
  if (!f) return;
  f.addEventListener("submit", function (e) {
    var i = f.querySelector("input");
    if (!i || i.value.trim() || document.activeElement === i) return;
    if (!window.matchMedia("(max-width: 900px)").matches) return;
    e.preventDefault();
    i.focus();
  });
})();
