"use strict";
/* =====================================================================
   scripts.js - Doce Encomenda
   Organização:
   1. Utilidades e regras         6. Formulário de pedido (cálculo em tempo real)
   2. Menu                        7. Calculadora de festa
   3. Slider da Home              8. Busca em tabelas
   4. Filtros (sumário/galeria)   9. Prévia de foto do produto
   5. Lightbox da galeria        10. Interações gerais
   As regras de negócio chegam do PHP (config.php) pela variável window.REGRAS.
   ===================================================================== */

// ---------- 1. UTILIDADES E REGRAS ----------
// ---------- OBJETO COM AS REGRAS DE NEGÓCIO (vem do PHP quando existir) ----------
const REGRAS = window.REGRAS || { qtdDesconto: 10, pctDesconto: 0.1, modalidades: {} };
const REDUZIR = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

// ---------- FUNÇÕES UTILITÁRIAS ----------
const brl = (valor) => valor.toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
const norm = (texto) => String(texto).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();

/** Mesma conta do PHP (calcular() em config.php). */
function calcularPedido(preco, qtd, modalidade) {
  const cfg = REGRAS.modalidades[modalidade] || { taxa: 0, gratis_acima: 0 };
  const subtotal = preco * qtd;
  const desconto = qtd >= REGRAS.qtdDesconto ? subtotal * REGRAS.pctDesconto : 0;
  const base = subtotal - desconto;
  const taxa = cfg.taxa > 0 && base < cfg.gratis_acima ? cfg.taxa : 0;
  return { subtotal, desconto, base, taxa, total: base + taxa };
}

function mascaraTelefone(valor) {
  const d = valor.replace(/\D/g, "").slice(0, 11);
  if (d.length === 0) return "";
  if (d.length <= 2) return "(" + d;
  if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
  if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
  return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
}

function dataISO(dias) {
  const d = new Date();
  d.setDate(d.getDate() + dias);
  const mes = String(d.getMonth() + 1).padStart(2, "0");
  const dia = String(d.getDate()).padStart(2, "0");
  return `${d.getFullYear()}-${mes}-${dia}`;
}

// ---------- 2. MENU ----------
function iniciarMenu() {
  const botao = document.querySelector(".menu-toggle");
  const menu = document.getElementById("menu");
  if (!botao || !menu) return;
  botao.addEventListener("click", () => {
    const aberto = menu.classList.toggle("aberto");
    botao.setAttribute("aria-expanded", String(aberto));
  });
}

// ---------- 3. SLIDER DA HOME ----------
function iniciarSlider() {
  const container = document.querySelector(".slider");
  if (!container) return;

  const prevButton = document.getElementById("prev");
  const nextButton = document.getElementById("next");
  const itens = container.querySelectorAll(".list .item");
  const indicator = container.querySelector(".indicators");
  const dots = indicator.querySelectorAll("ul li"); // somente as barrinhas do slider

  const firstPosition = 0;
  const lastPosition = itens.length - 1;
  let active = 0;
  let timer = null;

  function setSlider() {
    const itemOld = container.querySelector(".list .item.active");
    if (itemOld) itemOld.classList.remove("active");
    const dotOld = indicator.querySelector("ul li.active");
    if (dotOld) dotOld.classList.remove("active");

    itens[active].classList.add("active");
    dots[active].classList.add("active");
    indicator.querySelector(".number").textContent = (active + 1 < 10 ? "0" : "") + (active + 1);
  }

  function proximo() { active = active + 1 > lastPosition ? firstPosition : active + 1; setSlider(); }
  function anterior() { active = active - 1 < firstPosition ? lastPosition : active - 1; setSlider(); }

  // Troca automática (pausa ao passar o mouse; desligada se o usuário prefere menos movimento)
  function iniciarAuto() {
    if (REDUZIR) return;
    pararAuto();
    timer = setInterval(proximo, 7000);
  }
  function pararAuto() { if (timer) clearInterval(timer); timer = null; }

  nextButton.addEventListener("click", () => { proximo(); iniciarAuto(); });
  prevButton.addEventListener("click", () => { anterior(); iniciarAuto(); });
  dots.forEach((li, index) => {
    li.addEventListener("click", () => { active = index; setSlider(); iniciarAuto(); });
  });

  container.addEventListener("mouseenter", pararAuto);
  container.addEventListener("mouseleave", iniciarAuto);

  // Teclado e toque (arrastar para o lado)
  document.addEventListener("keydown", (ev) => {
    if (ev.key === "ArrowRight") { proximo(); iniciarAuto(); }
    if (ev.key === "ArrowLeft") { anterior(); iniciarAuto(); }
  });
  let inicioX = null;
  container.addEventListener("touchstart", (ev) => { inicioX = ev.touches[0].clientX; }, { passive: true });
  container.addEventListener("touchend", (ev) => {
    if (inicioX === null) return;
    const diff = ev.changedTouches[0].clientX - inicioX;
    if (Math.abs(diff) > 50) { diff < 0 ? proximo() : anterior(); iniciarAuto(); }
    inicioX = null;
  });

  iniciarAuto();
}

// ---------- ENTRADA ELEGANTE AO ROLAR A PÁGINA ----------
function iniciarReveal() {
  const itens = document.querySelectorAll(".reveal");
  if (REDUZIR || !("IntersectionObserver" in window)) {
    itens.forEach((i) => i.classList.add("visivel"));
    return;
  }
  const obs = new IntersectionObserver((entradas) => {
    entradas.forEach((e) => {
      if (e.isIntersecting) { e.target.classList.add("visivel"); obs.unobserve(e.target); }
    });
  }, { threshold: 0.15 });
  itens.forEach((i) => obs.observe(i));
}

// ---------- 4. FILTROS: sumário de produtos, chips da galeria e busca ----------
function iniciarFiltros() {
  const grade = document.querySelector("[data-filtravel]");
  if (!grade) return;

  const cards = Array.from(grade.querySelectorAll(".card-produto"));
  const botoes = Array.from(document.querySelectorAll("[data-filtro-cat], [data-filtro-grupo]"));
  const busca = document.getElementById("busca-catalogo");
  const vazio = document.getElementById("sem-resultados");
  const contador = document.getElementById("contador-resultados");
  let cat = "todos";
  let grupo = "";

  function combina(card) {
    const okFiltro = grupo
      ? card.dataset.grupo === grupo
      : cat === "todos" || card.dataset.cat === cat;
    const termo = busca ? norm(busca.value.trim()) : "";
    return okFiltro && norm(card.dataset.busca).includes(termo);
  }

  // Mostra/oculta o card com fade (sem trancos)
  function mostrar(card, visivel) {
    if (visivel) {
      if (card.hidden) {
        card.hidden = false;
        if (REDUZIR) { card.classList.remove("some"); return; }
        requestAnimationFrame(() => requestAnimationFrame(() => card.classList.remove("some")));
      } else {
        card.classList.remove("some");
      }
    } else if (!card.hidden) {
      card.classList.add("some");
      if (REDUZIR) { card.hidden = true; return; }
      clearTimeout(card._t);
      card._t = setTimeout(() => { if (card.classList.contains("some")) card.hidden = true; }, 250);
    }
  }

  function aplicar() {
    let total = 0;
    cards.forEach((card) => {
      const ok = combina(card);
      if (ok) total++;
      mostrar(card, ok);
    });
    if (vazio) vazio.hidden = total > 0;
    if (contador) contador.textContent = total === 1 ? "1 produto" : total + " produtos";
  }

  botoes.forEach((botao) => {
    botao.addEventListener("click", () => {
      botoes.forEach((b) => b.classList.remove("ativo"));
      botao.classList.add("ativo");
      if (botao.dataset.filtroGrupo) { grupo = botao.dataset.filtroGrupo; cat = "todos"; }
      else { cat = botao.dataset.filtroCat; grupo = ""; }
      aplicar();
    });
  });
  if (busca) busca.addEventListener("input", aplicar);

  // Filtro inicial vindo da URL (produtos.php?cat=Bolos)
  const inicial = grade.dataset.inicial;
  if (inicial) {
    const alvo = botoes.find((b) => b.dataset.filtroCat === inicial);
    if (alvo) alvo.click();
  }
}

// ---------- 5. LIGHTBOX DA GALERIA ----------
function iniciarLightbox() {
  const caixa = document.getElementById("lightbox");
  if (!caixa) return;
  const el = {
    img: document.getElementById("lb-img"),
    cat: document.getElementById("lb-cat"),
    titulo: document.getElementById("lb-titulo"),
    desc: document.getElementById("lb-desc"),
    preco: document.getElementById("lb-preco"),
    link: document.getElementById("lb-link"),
    fechar: document.getElementById("lb-fechar"),
  };
  let ultimoFoco = null;

  function abrir(botao) {
    ultimoFoco = botao;
    el.img.src = botao.dataset.img;
    el.img.alt = botao.dataset.nome;
    el.cat.textContent = botao.dataset.cat;
    el.titulo.textContent = botao.dataset.nome;
    el.desc.textContent = botao.dataset.desc;
    el.preco.textContent = botao.dataset.preco;
    el.link.href = "pedido_form.php?produto=" + botao.dataset.id;
    caixa.classList.add("aberto");
    caixa.setAttribute("aria-hidden", "false");
    document.body.style.overflow = "hidden";
    el.fechar.focus();
  }
  function fechar() {
    caixa.classList.remove("aberto");
    caixa.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
    if (ultimoFoco) ultimoFoco.focus();
  }

  document.querySelectorAll(".abrir-lightbox").forEach((b) => b.addEventListener("click", () => abrir(b)));
  el.fechar.addEventListener("click", fechar);
  caixa.addEventListener("click", (ev) => { if (ev.target === caixa) fechar(); });
  document.addEventListener("keydown", (ev) => {
    if (ev.key === "Escape" && caixa.classList.contains("aberto")) fechar();
  });
}

// ---------- 6. FORMULÁRIO DE PEDIDO (cálculo em tempo real) ----------
function iniciarFormularioPedido() {
  const form = document.getElementById("form-pedido");
  if (!form) return;

  const campos = form.elements;
  const dicaEl = document.getElementById("dica");
  const blocoEndereco = document.getElementById("bloco-endereco");
  const blocoFesta = document.getElementById("bloco-festa");
  const opcoes = Array.from(form.querySelectorAll(".opcao-mod"));
  const novo = form.dataset.novo === "1";

  const modalidadeAtual = () => form.querySelector("input[name=modalidade]:checked").value;

  function atualizar() {
    const mod = modalidadeAtual();
    const cfg = REGRAS.modalidades[mod];
    const opcao = campos.produto_id.options[campos.produto_id.selectedIndex];
    const preco = parseFloat(opcao && opcao.dataset.preco ? opcao.dataset.preco : 0);
    const qtd = parseInt(campos.quantidade.value) || 0;
    const r = calcularPedido(preco, qtd, mod);

    // Destaca a opção escolhida e abre/fecha os blocos extras
    opcoes.forEach((o) => o.classList.toggle("marcada", o.querySelector("input").checked));
    blocoEndereco.classList.toggle("aberto", cfg.endereco);
    blocoFesta.classList.toggle("aberto", cfg.festa);

    // Data mínima conforme a modalidade (somente em pedidos novos)
    if (novo) {
      const minimo = dataISO(cfg.dias_min);
      campos.data_entrega.min = minimo;
      if (campos.data_entrega.value && campos.data_entrega.value < minimo) campos.data_entrega.value = "";
    }

    // Resumo
    document.getElementById("r-loja").textContent = campos.loja_id.options[campos.loja_id.selectedIndex].text;
    document.getElementById("r-modalidade").textContent = cfg.rotulo;
    document.getElementById("r-subtotal").textContent = brl(r.subtotal);
    document.getElementById("r-desconto").textContent = "- " + brl(r.desconto);
    document.getElementById("linha-taxa").hidden = cfg.taxa === 0;
    document.getElementById("r-taxa-rotulo").textContent = cfg.rotulo_taxa;
    document.getElementById("r-taxa").textContent = brl(r.taxa);
    document.getElementById("r-total").textContent = brl(r.total);

    // Estruturas condicionais: dicas ao usuário
    const dicas = [];
    if (preco > 0 && qtd > 0) {
      if (qtd < REGRAS.qtdDesconto) {
        dicas.push(`Leve mais ${REGRAS.qtdDesconto - qtd} unidade(s) e ganhe ${REGRAS.pctDesconto * 100}% de desconto.`);
      } else {
        dicas.push(`Desconto de ${REGRAS.pctDesconto * 100}% aplicado.`);
      }
      if (cfg.taxa > 0) {
        if (r.base < cfg.gratis_acima) {
          dicas.push(`Faltam ${brl(cfg.gratis_acima - r.base)} para a taxa de entrega ficar grátis.`);
        } else {
          dicas.push("Taxa de entrega grátis!");
        }
      }
    }
    if (mod === "local") dicas.push("Sua mesa será preparada no salão da loja escolhida.");
    if (mod === "levar") dicas.push("Retire no balcão da loja escolhida na data combinada.");
    if (mod === "aniversario") dicas.push("Enviamos embalagem de presente e cartão com a sua mensagem.");
    dicaEl.textContent = dicas.join(" ");
  }

  form.addEventListener("input", atualizar);
  form.addEventListener("change", atualizar);

  campos.telefone.addEventListener("input", () => {
    campos.telefone.value = mascaraTelefone(campos.telefone.value);
  });

  // Validação antes de enviar (o PHP valida de novo)
  form.addEventListener("submit", (ev) => {
    const cfg = REGRAS.modalidades[modalidadeAtual()];
    const erros = [];
    if (campos.cliente.value.trim().length < 3) erros.push("Informe o nome do cliente.");
    if (campos.telefone.value.replace(/\D/g, "").length < 10) erros.push("Informe um telefone válido.");
    if (!campos.produto_id.value) erros.push("Selecione um produto.");
    if (!campos.quantidade.value || parseInt(campos.quantidade.value) < 1) erros.push("A quantidade mínima é 1.");
    if (!campos.data_entrega.value) erros.push("Escolha a data.");
    if (cfg.endereco && campos.endereco.value.trim().length < 8) erros.push("Informe o endereço completo da entrega.");
    if (cfg.festa && campos.homenageado.value.trim().length < 2) erros.push("Informe o nome do homenageado.");
    if (erros.length > 0) {
      ev.preventDefault();
      alert(erros.join("\n"));
    }
  });

  atualizar();
}

// ---------- 7. CALCULADORA DE FESTA (quantidades por convidado) ----------
function iniciarCalculadoraFesta() {
  const form = document.getElementById("form-calc");
  if (!form) return;
  const catalogo = window.CATALOGO_FESTA || {};
  const corpo = document.getElementById("calc-corpo");
  const totalEl = document.getElementById("calc-total");

  // Proporção por convidado conforme a duração da festa (horas)
  const PROPORCAO = {
    2: { docinhos: 4, salgados: 5, bebida: 1 },
    3: { docinhos: 5, salgados: 8, bebida: 1.5 },
    4: { docinhos: 6, salgados: 10, bebida: 2 },
  };

  function calcular() {
    const convidados = Math.max(0, parseInt(form.convidados.value) || 0);
    const p = PROPORCAO[form.duracao.value];
    const itens = [
      { cat: "Bolos", rotulo: "Bolos (cada um serve 10)", qtd: Math.ceil(convidados / 10) },
      { cat: "Docinhos", rotulo: "Docinhos", qtd: Math.ceil(convidados * p.docinhos) },
      { cat: "Salgados", rotulo: "Salgados", qtd: Math.ceil(convidados * p.salgados) },
      { cat: "Sucos", rotulo: "Sucos (copos)", qtd: Math.ceil(convidados * p.bebida) },
      { cat: "Refrigerantes", rotulo: "Refrigerantes (latas)", qtd: Math.ceil(convidados * p.bebida) },
    ];

    corpo.innerHTML = "";
    let total = 0;
    itens.forEach((item) => {
      const info = catalogo[item.cat];
      const valor = info ? info.media * item.qtd : 0;
      total += valor;

      const tr = document.createElement("tr");
      [item.rotulo, String(item.qtd), brl(valor)].forEach((txt) => {
        const td = document.createElement("td");
        td.textContent = txt;
        tr.appendChild(td);
      });
      const tdLink = document.createElement("td");
      if (info && item.qtd > 0) {
        const a = document.createElement("a");
        a.className = "botao pequeno claro";
        a.textContent = "Encomendar";
        a.href = `pedido_form.php?modalidade=aniversario&produto=${info.id}&qtd=${Math.min(item.qtd, 500)}`;
        tdLink.appendChild(a);
      }
      tr.appendChild(tdLink);
      corpo.appendChild(tr);
    });
    totalEl.innerHTML = "";
    const forte = document.createElement("strong");
    forte.textContent = brl(total);
    totalEl.appendChild(forte);
  }

  form.addEventListener("input", calcular);
  form.addEventListener("change", calcular);
  calcular();
}

// ---------- 8. BUSCA EM TABELAS (pedidos e produtos do painel) ----------
function iniciarBuscaTabelas() {
  document.querySelectorAll("[data-busca-tabela]").forEach((campo) => {
    const tabela = document.getElementById(campo.dataset.buscaTabela);
    if (!tabela) return;
    campo.addEventListener("input", () => {
      const termo = norm(campo.value);
      tabela.querySelectorAll("tbody tr").forEach((linha) => {
        const ok = norm(linha.textContent).includes(termo);
        linha.style.opacity = ok ? "1" : "0";
        linha.hidden = !ok;
      });
    });
  });
}

// ---------- 9. PRÉVIA DA FOTO DO PRODUTO (painel) ----------
function iniciarPreviaImagem() {
  const input = document.getElementById("arquivo-imagem");
  const previa = document.getElementById("previa");
  if (!input || !previa) return;
  input.addEventListener("change", () => {
    const arquivo = input.files[0];
    if (!arquivo) return;
    if (arquivo.size > 2 * 1024 * 1024) {
      alert("A imagem deve ter no máximo 2 MB.");
      input.value = "";
      return;
    }
    const leitor = new FileReader();
    leitor.onload = () => { previa.src = leitor.result; };
    leitor.readAsDataURL(arquivo);
  });
}

// ---------- 10. INTERAÇÕES GERAIS ----------
function iniciarInteracoes() {
  // Confirmação antes de excluir
  document.querySelectorAll("form.confirmar").forEach((f) => {
    f.addEventListener("submit", (ev) => {
      if (!confirm(f.dataset.msg || "Confirmar a exclusão?")) ev.preventDefault();
    });
  });

  // Selects que enviam o formulário ao mudar (status e filtros)
  document.querySelectorAll("select.auto-submit").forEach((s) => {
    s.addEventListener("change", () => s.form.submit());
  });

  // Automatização: a mensagem de feedback some sozinha
  const aviso = document.querySelector(".aviso-flash");
  if (aviso) {
    setTimeout(() => {
      aviso.classList.add("saindo");
      setTimeout(() => { aviso.hidden = true; }, REDUZIR ? 0 : 500);
    }, 6000);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  iniciarMenu();
  iniciarSlider();
  iniciarReveal();
  iniciarFiltros();
  iniciarLightbox();
  iniciarFormularioPedido();
  iniciarCalculadoraFesta();
  iniciarBuscaTabelas();
  iniciarPreviaImagem();
  iniciarInteracoes();
});