/* =========================================================
   Futebol — cards de jogos (página inicial e jogos.html).
   Os jogos são cadastrados no painel (aba Futebol) e lidos do
   mesmo data/site.json do resto do site.
   ========================================================= */
(function () {
  "use strict";

  var DIAS = ["dom", "seg", "ter", "qua", "qui", "sex", "sáb"];
  var DIAS_LONGOS = ["Domingo", "Segunda", "Terça", "Quarta", "Quinta", "Sexta", "Sábado"];
  var MESES = ["janeiro", "fevereiro", "março", "abril", "maio", "junho", "julho", "agosto", "setembro", "outubro", "novembro", "dezembro"];
  var DURACAO = 2 * 60 * 60 * 1000; // um jogo "ao vivo" por até 2 horas

  var ico = {
    tv: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.6 2.6 12 6l3.4-3.4 1.4 1.4L14.8 6H20a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5.2L7.2 4zM4 8v11h16V8z"/></svg>',
    radio: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a4 4 0 0 1 4 4v5a4 4 0 0 1-8 0V6a4 4 0 0 1 4-4zm7 9a7 7 0 0 1-6 6.93V21h-2v-3.07A7 7 0 0 1 5 11h2a5 5 0 0 0 10 0z"/></svg>',
    seta: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5z"/></svg>',
    play: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.6-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>'
  };

  function esc(t) {
    return String(t == null ? "" : t).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function img(src) { return /^uploads\/[a-f0-9]{16,40}\.(jpg|png|webp|gif|avif)$/.test(src || "") ? src : ""; }

  function quando(j) {
    var d = String(j.data || "").split("-"), h = String(j.hora || "00:00").split(":");
    return new Date(+d[0], +d[1] - 1, +d[2], +h[0] || 0, +h[1] || 0);
  }
  function meiaNoite(d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()); }
  function diasAte(j) { return Math.round((meiaNoite(quando(j)) - meiaNoite(new Date())) / 864e5); }
  function temPlacar(j) { return j.casa && j.fora && j.casa.gols !== "" && j.fora.gols !== "" && j.casa.gols != null && j.fora.gols != null; }

  /* "breve", "aovivo" ou "fim" */
  function estado(j) {
    var ini = quando(j).getTime(), agora = Date.now();
    if (agora < ini) return "breve";
    if (agora < ini + DURACAO) return "aovivo";
    return "fim";
  }

  function rotuloDia(j) {
    var n = diasAte(j), d = quando(j);
    if (n === 0) return "Hoje";
    if (n === 1) return "Amanhã";
    if (n === -1) return "Ontem";
    return DIAS[d.getDay()] + ", " + ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth() + 1)).slice(-2);
  }
  function rotuloDiaLongo(j) {
    var n = diasAte(j), d = quando(j);
    var base = d.getDate() + " de " + MESES[d.getMonth()];
    if (n === 0) return "Hoje, " + base;
    if (n === 1) return "Amanhã, " + base;
    if (n === -1) return "Ontem, " + base;
    return DIAS_LONGOS[d.getDay()] + ", " + base;
  }

  function sigla(t) { return (t.sigla || String(t.nome || "?").replace(/[^A-Za-zÀ-ú]/g, "").slice(0, 3)).toUpperCase(); }
  function cor(nome) {
    var h = 0; String(nome || "").split("").forEach(function (c) { h = (h * 31 + c.charCodeAt(0)) % 360; });
    return "hsl(" + h + " 55% 38%)";
  }
  function escudo(t, base) {
    var src = img(t.escudo);
    return src
      ? '<img class="fx-team__crest" src="' + base + esc(src) + '" alt="" loading="lazy">'
      : '<span class="fx-team__crest fx-team__crest--ini" style="--c:' + cor(t.nome) + '">' + esc(sigla(t)) + "</span>";
  }
  function time(t, outro, st, base) {
    var g = st !== "breve" && temPlacar({ casa: t, fora: outro });
    var venceu = g && +t.gols > +outro.gols;
    return '<div class="fx-team' + (venceu ? " is-win" : "") + '">' + escudo(t, base) +
      '<span class="fx-team__nome" title="' + esc(t.nome) + '">' + esc(t.nome) + "</span>" +
      (g ? '<b class="fx-team__gols">' + esc(t.gols) + "</b>" : "") + "</div>";
  }

  /* opt.base: prefixo das imagens ("" no site, "../" no painel) */
  function card(j, opt) {
    opt = opt || {};
    var base = opt.base || "", st = estado(j);
    var canais = String(j.onde || "").split(/[,;\n]+/).map(function (c) { return c.trim(); }).filter(Boolean);
    var lista = (j.radio ? '<li class="fx-onde fx-onde--radio">' + ico.radio + "<span><b>" + esc(opt.radioNome || "FM Sertão Central 104,9") + "</b><small>Narração ao vivo</small></span>" +
        '<button type="button" class="fx-ouvir" data-fx-ouvir>' + ico.play + "Ouvir</button></li>" : "") +
      canais.map(function (c) { return '<li class="fx-onde">' + ico.tv + "<span><b>" + esc(c) + "</b></span></li>"; }).join("");
    var selo = st === "aovivo" ? '<span class="fx-live"><i></i>Ao vivo</span>'
      : st === "fim" && temPlacar(j) ? '<span class="fx-fim">Encerrado</span>'
      : j.radio ? '<span class="fx-radio">' + ico.radio + "Na " + esc(opt.freq || "104,9") + "</span>" : "";
    return '<article class="fx-card fx-card--' + st + (j.radio ? " fx-card--na-radio" : "") + '">' +
      '<div class="fx-card__top"><span class="fx-card__when">' + esc(rotuloDia(j)) + ' <i>•</i> ' + esc(j.hora || "") + "</span>" + selo + "</div>" +
      '<p class="fx-card__camp">' + esc(j.campeonato || "Futebol") + "</p>" +
      '<div class="fx-card__teams">' + time(j.casa || {}, j.fora || {}, st, base) + time(j.fora || {}, j.casa || {}, st, base) + "</div>" +
      (lista
        ? '<div class="fx-card__foot"><button type="button" class="fx-card__btn" data-fx-onde aria-expanded="false">' + ico.tv +
          "<span>" + (st === "fim" ? "Onde passou" : "Onde assistir") + "</span>" + ico.seta + "</button>" +
          '<ul class="fx-card__lista" hidden>' + lista + "</ul></div>"
        : '<div class="fx-card__foot fx-card__foot--vazio"><span>' + ico.tv + "Transmissão a confirmar</span></div>") +
      "</article>";
  }

  function ordenar(lista, desc) {
    return lista.slice().sort(function (a, b) { return desc ? quando(b) - quando(a) : quando(a) - quando(b); });
  }
  function validos(jogos) {
    return (jogos || []).filter(function (j) { return j && j.data && j.casa && j.fora && j.casa.nome && j.fora.nome; });
  }
  /* próximos e ao vivo (e os encerrados de hoje), em ordem */
  function proximos(jogos) {
    return ordenar(validos(jogos).filter(function (j) { return estado(j) !== "fim" || diasAte(j) === 0; }));
  }
  function resultados(jogos) {
    return ordenar(validos(jogos).filter(function (j) { return estado(j) === "fim"; }), true);
  }

  /* abre/fecha "Onde assistir" e liga o botão Ouvir */
  function ligar(root, aoOuvir) {
    root.addEventListener("click", function (e) {
      var b = e.target.closest("[data-fx-onde]");
      if (b) {
        var ul = b.parentNode.querySelector(".fx-card__lista");
        var abrir = ul.hidden;
        ul.hidden = !abrir;
        b.setAttribute("aria-expanded", String(abrir));
        b.closest(".fx-card").classList.toggle("is-aberto", abrir);
        return;
      }
      if (e.target.closest("[data-fx-ouvir]") && aoOuvir) aoOuvir();
    });
  }

  window.Futebol = {
    card: card, proximos: proximos, resultados: resultados, validos: validos, ligar: ligar,
    rotuloDiaLongo: rotuloDiaLongo, diasAte: diasAte, estado: estado, quando: quando, esc: esc
  };
})();
