/* =========================================================
   Player em janela separada: continua tocando mesmo que o
   ouvinte feche o site ou navegue em outros endereços.
   Conversa com o site pelo BroadcastChannel para nunca
   tocarem os dois ao mesmo tempo.
   ========================================================= */
(function () {
  "use strict";
  var $ = function (s) { return document.querySelector(s); };
  var site = { geral: {}, programacao: {} };
  var canal = "BroadcastChannel" in window ? new BroadcastChannel("fm-sertao-player") : null;

  // barras animadas
  (function () {
    var html = "";
    for (var i = 0; i < 36; i++) {
      var hi = 35 + Math.round(Math.abs(Math.sin(i * 0.55)) * 45 + Math.random() * 20);
      var lo = 10 + Math.round(Math.random() * 18);
      html += '<i style="--hi:' + hi + "%;--lo:" + lo + "%;animation-delay:" + (-Math.random() * 1.2).toFixed(2) + "s;animation-duration:" + (0.9 + Math.random() * 0.7).toFixed(2) + 's"></i>';
    }
    $("#pwWave").innerHTML = html;
  })();

  /* ---------- áudio ---------- */
  var audio = new Audio();
  audio.hidden = true;
  document.body.appendChild(audio); // no documento, para o contador de visitas ver o play
  audio.preload = "none";
  var state = "stopped";
  var vol = $("#pwVolume");
  try { var v = localStorage.getItem("fm-volume"); if (v !== null) vol.value = v; } catch (e) {}

  function setState(s, msg) {
    state = s;
    document.body.dataset.player = s;
    $("#pwStatus").textContent = msg;
    document.title = (s === "playing" ? "▶ " : "") + "Ao vivo · " + (site.geral.nome || "FM Sertão Central") + " " + (site.geral.frequencia || "104,9");
    if ("mediaSession" in navigator) navigator.mediaSession.playbackState = s === "stopped" ? "paused" : "playing";
  }
  function play() {
    var url = site.geral.streamUrl;
    if (!url) { setState("stopped", "Transmissão on-line em breve"); return; }
    setState("loading", "Conectando…");
    audio.src = url + (url.indexOf("?") === -1 ? "?" : "&") + "t=" + Date.now();
    audio.volume = parseFloat(vol.value);
    if (canal) canal.postMessage({ t: "tocando", de: "janela" });
    return audio.play().catch(function (err) {
      // navegador bloqueou o som automático: espera um toque
      setState("stopped", err && err.name === "NotAllowedError" ? "Toque no play para ouvir" : "Não foi possível conectar. Tente novamente.");
    });
  }
  function stop(msg) {
    audio.pause();
    audio.removeAttribute("src");
    audio.load();
    setState("stopped", msg || "Pausado — toque para ouvir");
  }
  audio.addEventListener("playing", function () { setState("playing", "Você está ouvindo ao vivo"); });
  audio.addEventListener("waiting", function () { if (state === "playing") setState("loading", "Carregando…"); });
  audio.addEventListener("error", function () { if (audio.getAttribute("src")) setState("stopped", "Sinal indisponível no momento"); });
  // se a conexão cair no meio, tenta voltar sozinho
  audio.addEventListener("stalled", function () {
    if (state !== "playing") return;
    setTimeout(function () { if (state !== "stopped" && audio.paused) play(); }, 4000);
  });

  $("#pwPlay").addEventListener("click", function () { if (state === "stopped") play(); else stop(); });
  vol.addEventListener("input", function () {
    audio.volume = parseFloat(vol.value);
    try { localStorage.setItem("fm-volume", vol.value); } catch (e) {}
  });
  document.addEventListener("keydown", function (e) {
    if (e.code === "Space" && e.target === document.body) { e.preventDefault(); $("#pwPlay").click(); }
  });

  if (canal) {
    canal.onmessage = function (e) {
      var m = e.data || {};
      if (m.t === "tocando" && m.de === "site" && state !== "stopped") stop("Pausado: a rádio está tocando no site");
      if (m.t === "abrir-janela") { play(); }
      if (m.t === "quem-esta-aberta") canal.postMessage({ t: "janela-aberta" });
    };
    canal.postMessage({ t: "janela-aberta" });
    window.addEventListener("pagehide", function () { canal.postMessage({ t: "janela-fechada" }); });
  }

  /* ---------- programa no ar ---------- */
  function toMin(h) { var p = String(h || "0:0").split(":"); return parseInt(p[0], 10) * 60 + parseInt(p[1], 10); }
  function dayKey(d) { var w = d.getDay(); return w === 0 ? "domingo" : w === 6 ? "sabado" : "semana"; }
  function nowMin() { var n = new Date(); return n.getHours() * 60 + n.getMinutes(); }
  function noAr(it) {
    var m = nowMin(), s = toMin(it.inicio), e = toMin(it.fim);
    return s < e ? m >= s && m < e : m >= s || m < e;
  }
  function atualizar() {
    var lista = ((site.programacao || {})[dayKey(new Date())] || []).filter(function (it) { return it.titulo; });
    var i = -1;
    lista.forEach(function (it, k) { if (i < 0 && noAr(it)) i = k; });
    var cur = lista[i];
    var nome = site.geral.nome || "FM Sertão Central";
    $("#pwShow").textContent = cur ? cur.titulo : "Programação ao vivo";
    $("#pwHost").textContent = cur ? (cur.apresentador || nome) : nome;
    var prox = i >= 0 && lista.length > 1 ? lista[(i + 1) % lista.length] : null;
    $("#pwNext").hidden = !prox;
    if (prox) { $("#pwNextShow").textContent = prox.titulo; $("#pwNextTime").textContent = prox.inicio; }
    if ("mediaSession" in navigator && window.MediaMetadata) {
      navigator.mediaSession.metadata = new MediaMetadata({
        title: cur ? cur.titulo : nome + " " + (site.geral.frequencia || "104,9"),
        artist: (cur && cur.apresentador ? cur.apresentador + " · " : "") + nome + " · Ao vivo",
        artwork: [{ src: "assets/img/icon-512.png", sizes: "512x512", type: "image/png" }]
      });
    }
  }
  if ("mediaSession" in navigator) {
    navigator.mediaSession.setActionHandler("play", function () { play(); });
    navigator.mediaSession.setActionHandler("pause", function () { stop(); });
    try { navigator.mediaSession.setActionHandler("stop", function () { stop(); }); } catch (e) {}
  }

  /* ---------- carregar dados do painel ---------- */
  function buscar(url) {
    return fetch(url + "?t=" + Date.now(), { cache: "no-store" }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
  }
  buscar("data/site.json").catch(function () { return buscar("data/site.default.json"); }).then(function (d) {
    if (d && typeof d === "object") { site = d; site.geral = site.geral || {}; }
  }).catch(function () {}).then(function () {
    atualizar();
    setInterval(atualizar, 30000);
    setState("stopped", site.geral.streamUrl ? "Toque para ouvir" : "Transmissão on-line em breve");
    if (/[?&]play=1/.test(location.search)) play();
  });
})();
