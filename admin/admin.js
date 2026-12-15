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
    inicio: "Início", geral: "Rádio e topo", destaques: "Destaques", publicidade: "Publicidade", programacao: "Programação",
    locutores: "Locutores", apoiadores: "Apoiadores", contato: "Contato e redes", conta: "Minha conta"
  };
  function abrirAba() {
    var id = (location.hash || "#inicio").slice(1);
    if (!titulos[id]) id = "inicio";
    $$(".tab").forEach(function (t) { t.hidden = t.dataset.tab !== id; });
    $$("#sideNav a").forEach(function (a) { a.classList.toggle("is-on", a.dataset.tab === id); });
    $("#pageTitle").textContent = titulos[id];
    document.body.classList.remove("side-open");
    $("#content").scrollTop = 0;
    window.scrollTo(0, 0);
  }
  window.addEventListener("hashchange", abrirAba);
  // no celular o trilho vira barra embaixo: mantém o item ativo à vista
  function trilhoAtivo() { var a = $("#sideNav a.is-on"); if (a && a.scrollIntoView) a.scrollIntoView({ block: "nearest", inline: "center" }); }
  window.addEventListener("hashchange", trilhoAtivo);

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
    if (!/^image\/(png|jpeg|webp)$/.test(file.type)) return Promise.resolve(file);
    return new Promise(function (ok) {
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(url);
        var w = img.naturalWidth, h = img.naturalHeight;
        if (file.size <= 1.2 * 1024 * 1024 && Math.max(w, h) <= LADO_MAX) return ok(file);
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
          if (!b || b.size >= file.size) return ok(file);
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
  function renderLocutores() {
    var lista = site.locutores = site.locutores || [];
    var box = $("#listaLocutores");
    box.innerHTML = lista.length ? lista.map(function (l, i) {
      var foto = l.foto ? '<img src="../' + esc(l.foto) + '" alt="">' : "<span>" + esc(iniciais(l.nome)) + "</span>";
      return '<div class="person" data-i="' + i + '">' +
        '<label class="person__photo" title="Trocar foto">' + foto +
        '<input type="file" accept="image/png,image/jpeg,image/webp" hidden><em>Trocar foto</em></label>' +
        '<label>Nome <input data-k="nome" maxlength="80" value="' + esc(l.nome) + '"></label>' +
        '<label>Programa <input data-k="programa" maxlength="80" value="' + esc(l.programa) + '"></label>' +
        '<div class="person__actions">' +
        (l.foto ? '<button class="btn btn--link" data-sem-foto>Tirar foto</button>' : "") +
        '<button class="icon-btn" data-del title="Remover locutor" aria-label="Remover locutor">' + icoLixo + "</button></div></div>";
    }).join("") : '<p class="empty">Nenhum locutor cadastrado.</p>';
    $$(".person", box).forEach(function (el) {
      var i = +el.dataset.i;
      $$("input[data-k]", el).forEach(function (inp) {
        inp.addEventListener("input", function () { lista[i][inp.dataset.k] = inp.value; marcar(); });
      });
      $("input[type=file]", el).addEventListener("change", function (e) {
        toast("Enviando foto…");
        enviarImagem(e.target.files[0]).then(function (c) {
          lista[i].foto = c; marcar(); renderLocutores(); toast("Foto enviada. Lembre de salvar.");
        }).catch(function (err) { toast(err.message, true); });
      });
      var sf = $("[data-sem-foto]", el);
      if (sf) sf.addEventListener("click", function () { lista[i].foto = ""; marcar(); renderLocutores(); });
      $("[data-del]", el).addEventListener("click", function () {
        if (!confirm('Remover o locutor "' + (lista[i].nome || "sem nome") + '"?')) return;
        lista.splice(i, 1); marcar(); renderLocutores();
      });
    });
  }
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

  function previewLogo() {
    $("#logoPreview").innerHTML = logoAtual ? '<img src="../' + esc(logoAtual) + '" alt="">' : "<span>Sem logo</span>";
    $("#logoRemover").hidden = !logoAtual;
  }
  function abrirApoiador(i) {
    editando = i;
    var a = i >= 0 ? site.apoiadores[i] : { nome: "", categoria: "", descricao: "", link: "", logo: "", master: false, ativo: true };
    $("#modalTitulo").textContent = i >= 0 ? "Editar apoiador" : "Novo apoiador";
    fAp.nome.value = a.nome; fAp.categoria.value = a.categoria; fAp.link.value = a.link;
    fAp.descricao.value = a.descricao; fAp.ativo.checked = !!a.ativo; fAp.master.checked = !!a.master;
    logoAtual = a.logo || "";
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
    enviarImagem(e.target.files[0]).then(function (c) { logoAtual = c; previewLogo(); })
      .catch(function (err) { toast(err.message, true); })
      .then(function () { up.classList.remove("is-loading"); e.target.value = ""; });
  });
  $("#logoRemover").addEventListener("click", function () { logoAtual = ""; previewLogo(); });

  fAp.addEventListener("submit", function (e) {
    if (e.submitter && e.submitter.value === "cancel") return;
    if (!fAp.nome.value.trim()) { e.preventDefault(); fAp.nome.focus(); return; }
    var a = {
      nome: fAp.nome.value.trim(), categoria: fAp.categoria.value.trim(), link: fAp.link.value.trim(),
      descricao: fAp.descricao.value.trim(), logo: logoAtual, master: fAp.master.checked, ativo: fAp.ativo.checked
    };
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
        '<input type="file" accept="image/png,image/jpeg,image/webp,image/gif" hidden><em>Trocar imagem</em></label>' +
        '<div class="adm-ad__fields">' +
        '<div class="grid-2">' + campo("Etiqueta", "etiqueta", 30, "Ex.: Promoção") + campo("Título", "titulo", 90, "Deixe vazio para banner só com imagem") + "</div>" +
        campo("Texto", "texto", 260, "Uma frase curta sobre a oferta", true) +
        '<div class="grid-2">' + campo("Link (site, Instagram ou WhatsApp)", "link", 500, "https://") + campo("Texto do botão", "botao", 30, "Saiba mais") + "</div>" +
        '<div class="adm-ad__foot">' +
        '<label class="switch"><input type="checkbox" data-ativo' + (a.ativo ? " checked" : "") + "><span></span> Visível no site</label>" +
        '<span class="spacer"></span>' +
        (a.imagem ? '<button class="btn btn--link" data-sem-img>Tirar imagem</button>' : "") +
        '<button class="icon-btn" data-up title="Mover para cima" aria-label="Mover para cima"' + (i === 0 ? " disabled" : "") + ">↑</button>" +
        '<button class="icon-btn" data-down title="Mover para baixo" aria-label="Mover para baixo"' + (i === lista.length - 1 ? " disabled" : "") + ">↓</button>" +
        '<button class="icon-btn" data-del title="Excluir propaganda" aria-label="Excluir propaganda">' + icoLixo + "</button>" +
        "</div></div></article>";
    }).join("") : '<p class="empty">Nenhuma propaganda cadastrada. Clique em “+ Nova propaganda”.</p>';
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
        if (!confirm('Excluir a propaganda "' + (lista[i].titulo || "sem título") + '"?')) return;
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
    site.anuncios.unshift({ etiqueta: "Destaque", titulo: "", texto: "", botao: "Saiba mais", link: "", imagem: "", ativo: true });
    marcar(); renderAnuncios();
    var t = $('#listaAnuncios .adm-ad input[data-k="titulo"]');
    if (t) t.focus();
  });

  /* ---------- Salvar ---------- */
  function ordenarProgramacao() {
    ["semana", "sabado", "domingo"].forEach(function (d) {
      (site.programacao[d] || []).sort(function (a, b) { return (a.inicio || "").localeCompare(b.inicio || ""); });
    });
  }
  function salvar() {
    btnSalvar.disabled = true;
    status.textContent = "Salvando…";
    status.className = "status";
    ordenarProgramacao();
    return api("salvar", { site: site }).then(function (j) {
      site = j.site;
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

  /* ---------- Conta ---------- */
  var fS = $("#formSenha");
  fS.addEventListener("submit", function (e) {
    e.preventDefault();
    var m = $("#senhaMsg");
    var d = Object.fromEntries(new FormData(fS));
    if (d.nova !== d.nova2) { m.textContent = "As novas senhas não conferem."; m.className = "msg"; return; }
    api("senha", { usuario: d.usuario, atual: d.atual, nova: d.nova }).then(function () {
      m.textContent = "Acesso atualizado com sucesso!"; m.className = "msg is-ok";
      fS.atual.value = fS.nova.value = fS.nova2.value = "";
      $("#userName").textContent = d.usuario;
    }).catch(function (err) { m.textContent = err.message; m.className = "msg"; });
  });

  $("#btnSair").addEventListener("click", function () {
    if (sujo && !confirm("Há alterações não salvas. Sair mesmo assim?")) return;
    sujo = false;
    api("sair").then(function () { location.reload(); });
  });

  var icoLixo = '<svg viewBox="0 0 24 24"><path d="M9 3h6l1 2h4v2H4V5h4zm-3 6h12l-1 12H7z"/></svg>';

  function renderTudo() {
    preencherCampos();
    renderDestaques();
    renderProgramacao();
    renderLocutores();
    renderApoiadores();
    renderAnuncios();
    atualizarResumo();
  }

  /* ---------- Carregar ---------- */
  api("dados", null, { method: "GET" }).then(function (j) {
    site = j.site;
    site.geral = site.geral || {};
    site.programacao = site.programacao || {};
    site.destaques = site.destaques || [];
    site.anuncios = site.anuncios || [];
    $("#userName").textContent = j.usuario;
    fS.usuario.value = j.usuario;
    renderTudo();
    abrirAba();
  }).catch(function (err) { toast(err.message, true); });
})();
