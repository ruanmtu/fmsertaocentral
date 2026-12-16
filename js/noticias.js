/* Páginas de notícias: menu do celular, ouvir ao vivo (janela do player) e copiar link. */
(function () {
  "use strict";
  var $ = function (s) { return document.querySelector(s); };
  // capa das notícias: usa a proporção real da imagem (ela cobre o quadro sem ser cortada antes)
  document.addEventListener("load", function (e) {
    var im = e.target;
    if (im && im.classList && im.classList.contains("nt-enq") && im.naturalWidth && im.naturalHeight) {
      im.style.setProperty("--r", (im.naturalWidth / im.naturalHeight).toFixed(4));
    }
  }, true);
  var tog = $("#menuToggle");
  if (tog) tog.addEventListener("click", function () {
    var open = document.body.classList.toggle("menu-open");
    tog.setAttribute("aria-expanded", String(open));
  });
  document.querySelectorAll("#nav a").forEach(function (a) {
    a.addEventListener("click", function () { document.body.classList.remove("menu-open"); });
  });

  function ouvir() {
    var w = window.open("player.html?play=1", "fmSertaoPlayer", "popup,width=400,height=760");
    if (w) { try { w.focus(); } catch (e) {} } else location.href = "player.html?play=1";
  }
  document.querySelectorAll("#ntOuvir, [data-ouvir]").forEach(function (b) { b.addEventListener("click", ouvir); });

  document.querySelectorAll("[data-copiar]").forEach(function (b) {
    b.addEventListener("click", function () {
      var url = b.getAttribute("data-copiar");
      var ok = function () {
        b.classList.add("is-ok");
        b.setAttribute("title", "Link copiado!");
        setTimeout(function () { b.classList.remove("is-ok"); b.setAttribute("title", "Copiar link"); }, 1800);
      };
      if (navigator.share && /Mobi|Android|iPhone/i.test(navigator.userAgent)) {
        navigator.share({ title: document.title, url: url }).catch(function () {});
        return;
      }
      if (navigator.clipboard) navigator.clipboard.writeText(url).then(ok, function () { prompt("Copie o link:", url); });
      else prompt("Copie o link:", url);
    });
  });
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
