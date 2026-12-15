(function () {
  "use strict";

  var cfg = window.RADIO_CONFIG || {};
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- Menu mobile ---------- */
  var toggle = $("#menuToggle");
  var nav = $("#nav");
  toggle.addEventListener("click", function () {
    var open = document.body.classList.toggle("menu-open");
    toggle.setAttribute("aria-expanded", open);
  });
  $$("#nav a").forEach(function (a) {
    a.addEventListener("click", function () {
      document.body.classList.remove("menu-open");
      toggle.setAttribute("aria-expanded", "false");
    });
  });

  /* ---------- Header ao rolar + mini player ---------- */
  var header = $(".header");
  var mini = $("#miniPlayer");
  var heroPlayer = $("#player");
  function onScroll() {
    header.classList.toggle("is-scrolled", window.scrollY > 20);
    var r = heroPlayer.getBoundingClientRect();
    var show = r.bottom < 0;
    mini.classList.toggle("is-visible", show);
    mini.setAttribute("aria-hidden", !show);
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  /* ---------- Player ---------- */
  var audio = new Audio();
  audio.preload = "none";
  var status = $("#playerStatus");
  var volume = $("#volume");
  var state = "stopped"; // stopped | loading | playing

  function setState(s, msg) {
    state = s;
    document.body.dataset.player = s;
    status.textContent = msg;
  }

  function play() {
    if (!cfg.streamUrl || cfg.streamUrl.indexOf("SEU-SERVIDOR") !== -1) {
      setState("stopped", "Streaming ainda não configurado");
      return;
    }
    setState("loading", "Conectando…");
    // recarrega o stream para tocar sempre "ao vivo", sem atraso
    audio.src = cfg.streamUrl + (cfg.streamUrl.indexOf("?") === -1 ? "?" : "&") + "t=" + Date.now();
    audio.volume = parseFloat(volume.value);
    audio.play().catch(function () {
      setState("stopped", "Não foi possível conectar. Tente novamente.");
    });
  }

  function stop() {
    audio.pause();
    audio.removeAttribute("src");
    audio.load();
    setState("stopped", "Pausado — clique para ouvir");
  }

  audio.addEventListener("playing", function () { setState("playing", "Você está ouvindo ao vivo"); });
  audio.addEventListener("waiting", function () { if (state === "playing") setState("loading", "Carregando…"); });
  audio.addEventListener("error", function () {
    if (audio.getAttribute("src")) setState("stopped", "Sinal indisponível no momento");
  });

  $$("[data-play]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      if (state === "stopped") play(); else stop();
    });
  });
  volume.addEventListener("input", function () { audio.volume = parseFloat(volume.value); });

  if ("mediaSession" in navigator) {
    navigator.mediaSession.metadata = new MediaMetadata({
      title: "FM Sertão Central 104,9",
      artist: "Ao vivo",
      artwork: [{ src: "assets/img/favicon.png", sizes: "256x256", type: "image/png" }]
    });
    navigator.mediaSession.setActionHandler("play", play);
    navigator.mediaSession.setActionHandler("pause", stop);
  }

  /* ---------- Programação ---------- */
  var schedule = cfg.schedule || {};
  var box = $("#schedule");
  var tabs = $$(".tabs [role=tab]");

  function toMin(hhmm) {
    var p = hhmm.split(":");
    return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
  }
  function dayKey(d) {
    var w = d.getDay();
    return w === 0 ? "domingo" : w === 6 ? "sabado" : "semana";
  }
  function isNow(item, key) {
    var now = new Date();
    if (dayKey(now) !== key) return false;
    var m = now.getHours() * 60 + now.getMinutes();
    var s = toMin(item.start), e = toMin(item.end);
    return s < e ? m >= s && m < e : m >= s || m < e; // atravessa meia-noite
  }
  function escapeHtml(t) {
    var d = document.createElement("div");
    d.textContent = t;
    return d.innerHTML;
  }

  function render(key) {
    var list = schedule[key] || [];
    box.innerHTML = list.map(function (it) {
      var live = isNow(it, key);
      return '<article class="slot' + (live ? " is-live" : "") + '">' +
        '<div class="slot__time">' + it.start + '<span>' + it.end + "</span></div>" +
        '<div class="slot__info"><h3>' + escapeHtml(it.title) + "</h3><p>" + escapeHtml(it.host) + "</p></div>" +
        (live ? '<span class="slot__badge"><span class="dot"></span>No ar</span>' : "") +
        "</article>";
    }).join("");
    tabs.forEach(function (t) { t.setAttribute("aria-selected", t.dataset.day === key); });
  }

  tabs.forEach(function (t) {
    t.addEventListener("click", function () { render(t.dataset.day); });
  });

  function updateNow() {
    var key = dayKey(new Date());
    var current = (schedule[key] || []).filter(function (it) { return isNow(it, key); })[0];
    if (current) {
      $("#nowShow").textContent = current.title;
      $("#miniShow").textContent = current.title + " — Ao vivo";
    }
  }

  render(dayKey(new Date()));
  updateNow();
  setInterval(function () {
    updateNow();
    var sel = tabs.filter(function (t) { return t.getAttribute("aria-selected") === "true"; })[0];
    if (sel) render(sel.dataset.day);
  }, 60000);

  /* ---------- Pedido de música via WhatsApp ---------- */
  var form = $("#requestForm");
  var msg = $("#formMsg");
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
    var texto = "*Pedido — FM Sertão Central 104,9*\n" +
      "Nome: " + nome + "\n" +
      (data.get("cidade") ? "Cidade: " + data.get("cidade").trim() + "\n" : "") +
      (data.get("musica") ? "Música: " + data.get("musica").trim() + "\n" : "") +
      (data.get("recado") ? "Recado: " + data.get("recado").trim() : "");
    window.open("https://wa.me/" + (cfg.whatsapp || "") + "?text=" + encodeURIComponent(texto), "_blank", "noopener");
    msg.textContent = "Abrindo o WhatsApp… Obrigado pela participação!";
    msg.className = "form__msg is-ok";
    form.reset();
  });

  $$("[data-whatsapp]").forEach(function (a) {
    if (cfg.whatsapp) a.href = "https://wa.me/" + cfg.whatsapp;
  });

  /* ---------- Animações ao aparecer ---------- */
  if ("IntersectionObserver" in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    $$(".feature, .section__head, .host, .request > *, .contact > *").forEach(function (el) {
      el.classList.add("reveal");
      io.observe(el);
    });
  }

  $("#year").textContent = new Date().getFullYear();
})();
