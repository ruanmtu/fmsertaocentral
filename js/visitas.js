/* Contador de visitas do site (dados ficam no próprio servidor, em data/visitas).
   Avisa: quando a página abre, quando a rádio começa a tocar e, ao sair,
   quanto tempo a pessoa ficou e quanto tempo ouviu. */
(function () {
  "use strict";
  var ls = {};
  try { ls = window.localStorage || {}; } catch (e) {}
  try { if (ls.getItem && ls.getItem("fmsc_naoconta") === "1") return; } catch (e) {}

  var URL_REG = new URL("registro.php", document.baseURI).href;
  function rid(n) {
    var a = new Uint8Array(n), s = "", c = "abcdefghijklmnopqrstuvwxyz0123456789";
    (window.crypto || {}).getRandomValues ? crypto.getRandomValues(a) : a.forEach(function (_, i) { a[i] = Math.random() * 256; });
    for (var i = 0; i < n; i++) s += c[a[i] % 36];
    return s;
  }
  function enviar(dados) {
    var corpo = JSON.stringify(dados);
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(URL_REG, new Blob([corpo], { type: "text/plain" }))) return;
    } catch (e) {}
    try { fetch(URL_REG, { method: "POST", body: corpo, keepalive: true, credentials: "omit" }); } catch (e) {}
  }

  var vi = "", novo = 0;
  try { vi = ls.getItem("fmsc_vid") || ""; if (!vi) { vi = rid(16); novo = 1; ls.setItem("fmsc_vid", vi); } } catch (e) { vi = ""; }
  var id = rid(12), inicio = Date.now();
  var utm = "";
  try { utm = new URLSearchParams(location.search).get("utm_source") || ""; } catch (e) {}

  // notícia: o link limpo (/nome-da-noticia) vira noticia.php?n=nome-da-noticia para o painel de visitas
  var artigo = "";
  if (document.querySelector(".nt-artigo")) {
    artigo = /noticia\.php$/.test(location.pathname) ? new URLSearchParams(location.search).get("n") || "" : location.pathname.replace(/\/+$/, "").split("/").pop();
  }
  var pagina = location.pathname;
  if (artigo) pagina = "/noticia.php?n=" + artigo;
  else if (/noticia\.php$/.test(location.pathname) && new URLSearchParams(location.search).get("n")) pagina = location.pathname + "?n=" + new URLSearchParams(location.search).get("n");
  enviar({ k: "v", id: id, vi: vi, n: novo, p: pagina, r: document.referrer || "", u: utm });

  /* Tempo ouvindo a rádio (qualquer <audio> da página). */
  var ouvindo = 0, desde = 0, avisouPlay = false;
  function parar() { if (desde) { ouvindo += Date.now() - desde; desde = 0; } }
  document.addEventListener("playing", function (e) {
    if (!e.target || e.target.tagName !== "AUDIO" || e.target.hasAttribute("data-previa")) return;
    if (!desde) desde = Date.now();
    if (!avisouPlay) { avisouPlay = true; enviar({ k: "p", id: id }); }
  }, true);
  ["pause", "ended", "error", "emptied", "waiting"].forEach(function (ev) {
    document.addEventListener(ev, function (e) { if (e.target && e.target.tagName === "AUDIO") parar(); }, true);
  });

  /* Ao sair (ou esconder a aba) manda o tempo; o servidor fica com o maior. */
  var ultimoFim = 0;
  function fim() {
    var agora = Date.now();
    if (agora - ultimoFim < 1500) return;
    ultimoFim = agora;
    var ou = ouvindo + (desde ? agora - desde : 0);
    enviar({ k: "f", id: id, du: Math.round((agora - inicio) / 1000), ou: Math.round(ou / 1000) });
  }
  document.addEventListener("visibilitychange", function () { if (document.visibilityState === "hidden") fim(); });
  window.addEventListener("pagehide", fim);
})();
