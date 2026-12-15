/* Página de jogos: lê os jogos do painel e mostra por dia, com filtro de campeonato. */
(function () {
  "use strict";
  var F = window.Futebol;
  var $ = function (s) { return document.querySelector(s); };
  var site = { geral: {}, jogos: [] };
  var aba = "proximos", camp = "Todos";

  // menu do celular
  $("#menuToggle").addEventListener("click", function () {
    var open = document.body.classList.toggle("menu-open");
    this.setAttribute("aria-expanded", String(open));
  });
  document.querySelectorAll("#nav a").forEach(function (a) {
    a.addEventListener("click", function () { document.body.classList.remove("menu-open"); });
  });
  $("#year").textContent = new Date().getFullYear();

  // ouvir: abre o player em janela (continua tocando fora do site)
  function ouvir() {
    var w = window.open("player.html?play=1", "fmSertaoPlayer", "popup,width=400,height=760");
    if (w) { try { w.focus(); } catch (e) {} } else location.href = "player.html?play=1";
  }
  $("#fxOuvirTopo").addEventListener("click", ouvir);
  F.ligar($("#fxLista"), ouvir);

  function opt() {
    var g = site.geral || {};
    return { freq: g.frequencia || "104,9", radioNome: (g.nome || "FM Sertão Central") + " " + (g.frequencia || "104,9") };
  }

  function render() {
    document.querySelectorAll("[data-aba]").forEach(function (b) { b.setAttribute("aria-selected", String(b.dataset.aba === aba)); });
    var todos = aba === "proximos" ? F.proximos(site.jogos) : F.resultados(site.jogos);
    // campeonatos desta aba
    var camps = [];
    todos.forEach(function (j) { var c = j.campeonato || "Futebol"; if (camps.indexOf(c) < 0) camps.push(c); });
    if (camp !== "Todos" && camps.indexOf(camp) < 0) camp = "Todos";
    var chips = $("#fxChips");
    chips.hidden = camps.length < 2;
    chips.innerHTML = ["Todos"].concat(camps).map(function (c) {
      return '<button type="button" data-camp="' + F.esc(c) + '" aria-pressed="' + (c === camp) + '">' + F.esc(c) + "</button>";
    }).join("");
    var lista = todos.filter(function (j) { return camp === "Todos" || (j.campeonato || "Futebol") === camp; });
    if (!lista.length) {
      $("#fxLista").innerHTML = '<div class="fx-vazio"><strong>' + (aba === "proximos" ? "Nenhum jogo agendado no momento" : "Nenhum resultado ainda") +
        "</strong>Volte em breve: a agenda é atualizada pela equipe da rádio.</div>";
      return;
    }
    // agrupa por dia
    var grupos = [], atual = null;
    lista.forEach(function (j) {
      if (!atual || atual.data !== j.data) { atual = { data: j.data, jogos: [] }; grupos.push(atual); }
      atual.jogos.push(j);
    });
    var o = opt();
    $("#fxLista").innerHTML = '<div class="fx-dias">' + grupos.map(function (g) {
      return '<section class="fx-dia"><h2>' + F.esc(F.rotuloDiaLongo(g.jogos[0])) + " <small>" + g.jogos.length + (g.jogos.length > 1 ? " jogos" : " jogo") + "</small></h2>" +
        '<div class="fx-grid">' + g.jogos.map(function (j) { return F.card(j, o); }).join("") + "</div></section>";
    }).join("") + "</div>";
  }

  document.querySelectorAll("[data-aba]").forEach(function (b) {
    b.addEventListener("click", function () { aba = b.dataset.aba; render(); });
  });
  $("#fxChips").addEventListener("click", function (e) {
    var b = e.target.closest("[data-camp]");
    if (b) { camp = b.dataset.camp; render(); }
  });

  function buscar(url) {
    return fetch(url + "?t=" + Date.now(), { cache: "no-store" }).then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.json();
    });
  }
  buscar("data/site.json").catch(function () { return buscar("data/site.default.json"); }).then(function (d) {
    site = d || site;
    var nome = (site.geral || {}).nome;
    if (nome) document.querySelectorAll('[data-c="nome"]').forEach(function (el) { el.textContent = nome; });
    if (location.hash === "#resultados") aba = "resultados";
    render();
  }).catch(render);
  // atualiza "ao vivo" e placares de tempos em tempos
  setInterval(function () { buscar("data/site.json").then(function (d) { site = d; render(); }).catch(function () {}); }, 60000);
})();
