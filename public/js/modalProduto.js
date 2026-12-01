// public/js/modalProduto.js (VERSÃO FINAL E CORRIGIDA)

document.addEventListener("DOMContentLoaded", function () {
  // --- Seletores e Estado ---
  const modal = document.getElementById("produtoModal");
  // Se o modal não existe (estamos na página do produto), usa o body como referência
  const escopo = modal || document.body;

  if (!escopo) return;

  const modalConteudo = escopo.querySelector(".modal-conteudo");
  const modalNome = escopo.querySelector("#modalNome");
  const modalPreco = escopo.querySelector("#modalPreco");
  const modalDescricao = escopo.querySelector("#modalDescricao");
  const modalImagemPrincipal = escopo.querySelector("#modalImagemPrincipal");
  const modalThumbnails = escopo.querySelector("#modalThumbnails");
  const variacoesContainer = escopo.querySelector("#variacoesContainer");
  const fecharModalBtn = escopo.querySelector(".fechar");
  const inputQuantidade = escopo.querySelector("#modalQuantidade");
  const seletorQuantidadeWrapper = escopo.querySelector(".seletor-quantidade");
  const adicionarCarrinhoBtn = escopo.querySelector("#adicionarCarrinhoBtn");
  const relacionadosContainers = escopo.querySelectorAll(
    ".produtos-relacionados-container",
  );
  const zoomContainer = escopo.querySelector(".zoom-container");
  const metaReferencia = escopo.querySelector("#meta-referencia");
  const metaStock = escopo.querySelector("#meta-stock");

  if (
    !modalImagemPrincipal ||
    !modalThumbnails ||
    !adicionarCarrinhoBtn ||
    !seletorQuantidadeWrapper
  ) {
    return;
  }

  let isZoomed = false;
  let lastPan = { x: 0, y: 0 };
  let currentPan = { x: 0, y: 0 };
  let modalAbortController = null;
  let modalRequestId = 0;

  function obterSimboloMoeda() {
    return (window.LOJA_BRAND && window.LOJA_BRAND.currencySymbol) || "€";
  }

  function construirUrlImagem(nomeFicheiro) {
    const seguro = String(nomeFicheiro || "default.jpg");
    return (
      "/public/images/" +
      seguro
        .split("/")
        .map((parte) => encodeURIComponent(parte))
        .join("/")
    );
  }

  function fecharModalGuia(modalGuia) {
    if (!modalGuia) return;
    modalGuia.classList.remove("ativo");
    if (window.ttScrollLock) {
      window.ttScrollLock.unlock("guia-tamanhos");
    }
  }

  function obterElementosGuia() {
    const modalGuia = document.getElementById("modalGuiaTamanhos");
    const guiaTitulo = document.getElementById("modalGuiaTamanhos-title");
    const guiaConteudo = document.getElementById("guia-conteudo");
    const btnFecharGuia = modalGuia
      ? modalGuia.querySelector(".btn-fechar-guia, .qe-close")
      : null;

    if (!modalGuia || !guiaTitulo || !guiaConteudo) return null;

    if (!modalGuia.dataset.guiaListenersAtivos) {
      if (btnFecharGuia) {
        btnFecharGuia.addEventListener("click", () => fecharModalGuia(modalGuia));
      }
      modalGuia.addEventListener("click", (e) => {
        if (e.target === modalGuia) {
          fecharModalGuia(modalGuia);
        }
      });
      modalGuia.dataset.guiaListenersAtivos = "true";
    }

    return { modalGuia, guiaTitulo, guiaConteudo };
  }

  let estado = {
    produtoAtual: null,
    variacoes: [],
    selecaoAtual: {},
    variacaoSelecionada: null,
    isModalOpen: false,
    fotosOriginais: [],
    galeriaCompleta: [],
    atributosDeVariacao: [],
  };

  function scrollModalParaTopo() {
    if (!modal) return;

    modal.scrollTop = 0;
    if (modalConteudo) modalConteudo.scrollTop = 0;

    requestAnimationFrame(() => {
      modal.scrollTop = 0;
      if (modalConteudo) modalConteudo.scrollTop = 0;
    });
  }

  window.abrirModalProduto = async function (
    elementoProduto,
    imagemPreSelecionada = null,
  ) {
    if (!elementoProduto || estado.isModalOpen) return;

    const modalLoadingOverlay = modal
      ? modal.querySelector(".modal-loading-overlay")
      : null;
    const modalGridConteudo = modal
      ? modal.querySelector(".modal-grid-conteudo")
      : null;

    if (modal) {
      if (zoomContainer) {
        zoomContainer.classList.add("loading");
      }
      modal.classList.add("ativo");
      if (window.ttScrollLock) {
        window.ttScrollLock.lock("produto-modal");
      } else {
        document.body.style.overflow = "hidden";
      }
      estado.isModalOpen = true;
      if (modalLoadingOverlay) modalLoadingOverlay.classList.add("ativo");
      if (modalGridConteudo) modalGridConteudo.style.visibility = "hidden";
      scrollModalParaTopo();
    }

    document
      .querySelectorAll(".produto.loading")
      .forEach((p) => p.classList.remove("loading"));
    elementoProduto.classList.add("loading");

    resetarModalParaEstadoInicial();
    estado.produtoAtual = elementoProduto;
    const produtoData = elementoProduto.dataset;

    if (modalAbortController) {
      modalAbortController.abort();
    }
    modalAbortController = new AbortController();
    const { signal } = modalAbortController;
    const currentReqId = ++modalRequestId;

    try {
      const filtrosUrl = JSON.parse(produtoData.filtrosUrl || "{}");
      const filtrosEstavamAtivos = produtoData.filtrosAtivos === "true";
      const atributosDoProduto = JSON.parse(produtoData.atributos || "{}");
      const temAtributos = Object.keys(atributosDoProduto).length > 0;

      if (metaReferencia) metaReferencia.hidden = true;
      if (metaStock) metaStock.hidden = true;

      const blocoAcoes = escopo.querySelector(".bloco-acoes-compra");
      if (blocoAcoes && !temAtributos) {
        blocoAcoes.classList.add("sem-variacoes");
      }

      const temSsrVariacoes =
        !modal &&
        window.__PRODUTO_VARIACOES_SSR__ &&
        Number(window.__PRODUTO_VARIACOES_SSR__.id) ===
          Number(produtoData.id || 0);

      let dadosVariacoes = null;
      let relacionadosPromessa = null;
      const relacionadosUrl = `/ajax_get_relacionados.php?id_atual=${encodeURIComponent(produtoData.id || "")}&categoria=${encodeURIComponent(produtoData.categoria || "")}`;

      if (temSsrVariacoes) {
        dadosVariacoes = {
          variacoes: window.__PRODUTO_VARIACOES_SSR__.variacoes || [],
          sucesso: true,
        };
        relacionadosPromessa = fetch(relacionadosUrl, { signal }).then(
          (response) =>
            response.ok
              ? response.json()
              : Promise.reject(new Error("Falha ao buscar relacionados.")),
        );
      } else {
        const promessasDeDados = [];
        const cacheBuster = `&t=${Date.now()}`;
        promessasDeDados.push(
          fetch(`/ajax_get_variacoes.php?id=${encodeURIComponent(produtoData.id || "")}${cacheBuster}`, { signal })
            .then((response) =>
              response.ok
                ? response.json()
                : Promise.reject(new Error("Falha ao buscar variações.")),
            ),
        );
        promessasDeDados.push(
          fetch(relacionadosUrl, { signal }).then((response) =>
            response.ok
              ? response.json()
              : Promise.reject(new Error("Falha ao buscar relacionados.")),
          ),
        );

        const resultados = await Promise.all(promessasDeDados);
        if (currentReqId !== modalRequestId) return;
        dadosVariacoes = resultados[0];
        renderizarRelacionados(resultados[1]);
      }

      if (dadosVariacoes) {
        estado.variacoes = dadosVariacoes.variacoes || [];
        if (estado.variacoes.length > 0 && estado.variacoes[0].atributos) {
          estado.atributosDeVariacao = Object.keys(
            estado.variacoes[0].atributos,
          );
        }
        const imagensDeVariacoes = new Set(
          estado.variacoes
            .flatMap((v) => v.imagens || [])
            .map((img) => img.split("/").pop()),
        );
        estado.fotosOriginais = JSON.parse(produtoData.fotos || "[]");
        estado.galeriaCompleta = [
          ...new Set([
            ...estado.fotosOriginais,
            ...Array.from(imagensDeVariacoes),
          ]),
        ];
      } else {
        estado.fotosOriginais = JSON.parse(produtoData.fotos || "[]");
        estado.galeriaCompleta = [...estado.fotosOriginais];
      }

      if (!temAtributos && estado.variacoes.length > 0) {
        const variacaoBase = estado.variacoes.find(
          (v) => v.atributos && Object.keys(v.atributos).length === 0,
        );
        if (variacaoBase && variacaoBase.quantidade > 0) {
          estado.variacaoSelecionada = variacaoBase;
        }
      }

      const guiaId = produtoData.guiaTamanhoId;
      const descricaoBloco = escopo.querySelector(
        ".produto-descricao-bloco",
      );
      escopo
        .querySelectorAll("#btn-guia-tamanhos, .guia-tamanhos-fallback")
        .forEach((el) => el.remove());

      modalNome.textContent = produtoData.nome;
      modalDescricao.textContent = produtoData.descricao;
      if (descricaoBloco) {
        descricaoBloco.hidden = !String(produtoData.descricao || "").trim();
      }
      atualizarPreco(
        parseFloat(produtoData.preco) || 0,
        parseFloat(produtoData.precoPromocional) || 0,
      );
      renderizarGaleriaCompleta();
      if (temAtributos) renderizarSeletoresDeAtributos(atributosDoProduto);

      if (guiaId) {
        const btnGuia = document.createElement("button");
        btnGuia.type = "button";
        btnGuia.id = "btn-guia-tamanhos";
        btnGuia.className = "btn-guia-tamanhos-link";
        btnGuia.innerHTML =
          '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2"/><path d="m11.5 9.5 2-2"/><path d="m8.5 6.5 2-2"/><path d="m17.5 15.5 2-2"/></svg>';
        const spanGuia = document.createElement("span");
        spanGuia.textContent = "Guia de tamanhos";
        btnGuia.appendChild(spanGuia);

        btnGuia.addEventListener("click", async () => {
          const guiaModal = obterElementosGuia();
          if (!guiaModal) {
            mostrarPopup(
              "Não foi possível abrir o guia de tamanhos.",
              "erro",
            );
            return;
          }

          try {
            const response = await fetch(
              `/ajax_get_guia_tamanho.php?id=${encodeURIComponent(guiaId)}&t=${Date.now()}`,
            );
            const data = await response.json();
            if (!response.ok) {
              mostrarPopup(
                data?.mensagem || "Não foi possível carregar o guia de tamanhos.",
                "erro",
              );
              return;
            }
            if (data.sucesso) {
              guiaModal.guiaTitulo.textContent = data.guia.titulo;
              guiaModal.guiaConteudo.innerHTML = data.guia.conteudo;
              // Guias sem cabeçalho trazem um <thead> só com <br>: não mostrar a barra vazia
              guiaModal.guiaConteudo.querySelectorAll("thead").forEach((thead) => {
                if (!thead.textContent.trim()) thead.remove();
              });
              guiaModal.modalGuia.classList.add("ativo");
              if (window.ttScrollLock) {
                window.ttScrollLock.lock("guia-tamanhos");
              }
            } else {
              mostrarPopup(
                "Não foi possível carregar o guia de tamanhos.",
                "erro",
              );
            }
          } catch (error) {
            mostrarPopup("Erro ao carregar o guia.", "erro");
          }
        });

        const variacaoBlocos = Array.from(
          variacoesContainer.querySelectorAll(".selecao-variacao"),
        );
        const blocoTamanho = variacaoBlocos.find((bloco) => {
          const sel = bloco.querySelector("select[data-nome-atributo]");
          const attr = sel ? String(sel.dataset.nomeAtributo || "") : "";
          return /tamanho|tamanhos|medida|n[uú]mero|size/i.test(attr);
        });
        const labelTamanho = blocoTamanho
          ? blocoTamanho.querySelector("label")
          : null;

        if (blocoTamanho && labelTamanho) {
          const head = document.createElement("div");
          head.className = "selecao-variacao-head";
          blocoTamanho.insertBefore(head, labelTamanho);
          head.appendChild(labelTamanho);
          head.appendChild(btnGuia);
        } else {
          const fallbackWrap = document.createElement("div");
          fallbackWrap.className = "guia-tamanhos-fallback";
          fallbackWrap.appendChild(btnGuia);
          const acoesPrincipais = blocoAcoes
            ? blocoAcoes.querySelector(".modal-acoes-principais")
            : null;
          if (blocoAcoes && acoesPrincipais) {
            blocoAcoes.insertBefore(fallbackWrap, acoesPrincipais);
          } else if (descricaoBloco && descricaoBloco.parentNode) {
            descricaoBloco.parentNode.insertBefore(
              fallbackWrap,
              descricaoBloco.nextSibling,
            );
          }
        }
      }

      // Lógica de pré-seleção UNIFICADA
      const filtrosParaPreencher = {};
      let imagemFiltrada = imagemPreSelecionada
        ? imagemPreSelecionada.split("/").pop()
        : null;

      // Se está na página do produto e tem filtros no URL, tentamos encontrar uma imagem.
      if (!modal && Object.keys(filtrosUrl).length > 0) {
        const variacaoExata = estado.variacoes.find((v) => {
          return (
            v.atributos &&
            Object.keys(filtrosUrl).every(
              (key) => v.atributos[key] === filtrosUrl[key],
            )
          );
        });
        if (
          variacaoExata &&
          variacaoExata.imagens &&
          variacaoExata.imagens.length > 0
        ) {
          imagemFiltrada = variacaoExata.imagens[0].split("/").pop();
        }
      }

      // Se uma imagem foi determinada (pelo clique na grelha OU pelo URL na página do produto),
      // encontramos os atributos comuns a essa imagem.
      if (imagemFiltrada) {
        // SÓ TENTA ADIVINHAR O ATRIBUTO SE OS FILTROS ESTAVAM ATIVOS
        if (filtrosEstavamAtivos) {
          const variacoesComImagem = estado.variacoes.filter(
            (v) =>
              v.imagens &&
              v.imagens.some((img) => img.split("/").pop() === imagemFiltrada),
          );

          if (
            variacoesComImagem.length > 0 &&
            variacoesComImagem[0].atributos
          ) {
            const primeiroAtributo = variacoesComImagem[0].atributos;
            for (const attr in primeiroAtributo) {
              const valor = primeiroAtributo[attr];
              if (
                variacoesComImagem.every(
                  (v) => v.atributos && v.atributos[attr] === valor,
                )
              ) {
                filtrosParaPreencher[attr] = valor;
              }
            }
          }
        }
        mudarImagemAtiva(imagemFiltrada);
      }

      // Se não encontrámos atributos pela imagem, mas temos filtros no URL, usamos esses como fallback.
      // Isto mantém o comportamento para links diretos com todos os parâmetros.
      if (
        Object.keys(filtrosParaPreencher).length === 0 &&
        Object.keys(filtrosUrl).length > 0
      ) {
        Object.assign(filtrosParaPreencher, filtrosUrl);
      }

      // Finalmente, aplicamos os filtros que foram determinados
      if (Object.keys(filtrosParaPreencher).length > 0) {
        estado.selecaoAtual = filtrosParaPreencher;
        for (const attr in estado.selecaoAtual) {
          const select = variacoesContainer.querySelector(
            `select[data-nome-atributo="${CSS.escape(attr)}"]`,
          );
          if (select) {
            select.value = estado.selecaoAtual[attr];
            if (typeof window.uiRefreshSelect === "function") {
              window.uiRefreshSelect(select);
            }
          }
        }
      }

      atualizarUIComBaseNaSelecao();

      if (relacionadosPromessa) {
        relacionadosPromessa
          .then((dadosRelacionados) => {
            if (currentReqId === modalRequestId) {
              renderizarRelacionados(dadosRelacionados);
            }
          })
          .catch((err) => {
            if (!err || err.name !== "AbortError") {
              console.error("Erro ao carregar relacionados:", err);
            }
          });
      }
      // --- FIM DA CORREÇÃO ---
      if (modal) {
        atualizarURL(produtoData.slug, produtoData.nome);
        if (modalLoadingOverlay) modalLoadingOverlay.classList.remove("ativo");
        if (modalGridConteudo) modalGridConteudo.style.visibility = "visible";
        scrollModalParaTopo();
      }
    } catch (error) {
      if (error && error.name === "AbortError") return;
      console.error("Erro ao carregar dados para o modal:", error);
      mostrarPopup("Não foi possível abrir os detalhes do produto.", "erro");
      if (modal) fecharModal();
    } finally {
      elementoProduto.classList.remove("loading");
    }
  };

  function renderizarRelacionados(produtos) {
    relacionadosContainers.forEach((container) => {
      container.textContent = "";
      if (produtos && produtos.length > 0) {
        const heading = document.createElement("h4");
        heading.textContent = "Também pode gostar";
        container.appendChild(heading);

        const grid = document.createElement("div");
        grid.className = "produtos-relacionados-grid";
        produtos.forEach((p) => {
          const nomeSeguro = String(p.nome || "");
          const slug = p.slug || criar_slug(`${nomeSeguro}-${p.id}`);
          const link = document.createElement("a");
          link.href = `/produto/${encodeURIComponent(slug)}`;
          link.className = "relacionado-item";
          link.dataset.slug = slug;
          link.dataset.id = p.id;
          link.title = nomeSeguro;

          const img = document.createElement("img");
          img.src = construirUrlImagem(p.foto_principal || "default.jpg");
          img.alt = nomeSeguro;
          img.loading = "lazy";

          const span = document.createElement("span");
          span.textContent = nomeSeguro;

          link.appendChild(img);
          link.appendChild(span);

          link.addEventListener("click", (e) => {
            if (!modal || window.matchMedia("(max-width: 768px)").matches) return;
            e.preventDefault();
            const produtoParaAbrir = document.querySelector(
              `.produto[data-id='${CSS.escape(String(p.id))}']`,
            );
            if (produtoParaAbrir) {
              fecharModal(false);
              setTimeout(() => {
                abrirModalProduto(produtoParaAbrir);
              }, 150);
            } else {
              window.location.href = link.href;
            }
          });
          grid.appendChild(link);
        });
        container.appendChild(grid);
      }
    });
  }

  function resetarModalParaEstadoInicial() {
    estado.selecaoAtual = {};
    estado.variacaoSelecionada = null;
    estado.atributosDeVariacao = [];
    variacoesContainer.innerHTML = "";
    inputQuantidade.value = 1;
    adicionarCarrinhoBtn.textContent = "Selecione as opções";
    adicionarCarrinhoBtn.disabled = true;
    if (modalConteudo) modalConteudo.style.opacity = "1";
    const blocoAcoes = escopo.querySelector(".bloco-acoes-compra");
    if (blocoAcoes) {
      blocoAcoes.classList.remove("sem-variacoes");
    }

    escopo
      .querySelectorAll("#btn-guia-tamanhos, .guia-tamanhos-fallback")
      .forEach((el) => el.remove());

    if (relacionadosContainers) {
      relacionadosContainers.forEach((container) => (container.innerHTML = ""));
    }

    const acoesPrincipaisContainer = escopo.querySelector(
      ".modal-acoes-principais",
    );
    if (acoesPrincipaisContainer) {
      acoesPrincipaisContainer.classList.remove("seletor-visivel");
    }

    // --- INÍCIO DA CORREÇÃO ---
    // Adiciona o reset do estado do zoom para dispositivos móveis
    if (modalImagemPrincipal) {
      // Remove qualquer transição para que a redefinição seja instantânea
      modalImagemPrincipal.style.transition = "none";
      isZoomed = false; // A variável global 'isZoomed' é reiniciada
      lastPan = { x: 0, y: 0 };
      currentPan = { x: 0, y: 0 };
      // Força a imagem a voltar à sua escala e posição originais
      modalImagemPrincipal.style.transform = "translate(0px, 0px) scale(1)";
    }
    // --- FIM DA CORREÇÃO ---
  }

  function renderizarGaleriaCompleta() {
    if (estado.galeriaCompleta.length === 0) {
      modalImagemPrincipal.src = "/public/images/default.jpg";
      modalThumbnails.textContent = "";
      if (zoomContainer) {
        zoomContainer.classList.remove("loading");
      }
      return;
    }

    modalThumbnails.textContent = "";
    const nomeProduto = estado.produtoAtual
      ? String(estado.produtoAtual.dataset.nome || "Produto")
      : "Produto";

    estado.galeriaCompleta.forEach((foto, index) => {
      const img = document.createElement("img");
      img.src = construirUrlImagem(foto);
      img.className = "modal-thumbnail" + (index === 0 ? " ativa" : "");
      img.alt = `${nomeProduto} - imagem ${index + 1}`;
      img.loading = "lazy";
      img.tabIndex = 0;
      img.setAttribute("role", "button");
      img.setAttribute("aria-label", `Ver imagem ${index + 1} de ${nomeProduto}`);
      img.dataset.fotoNome = foto;
      modalThumbnails.appendChild(img);
    });

    mudarImagemAtiva(estado.galeriaCompleta[0]);
  }

  function mudarImagemAtiva(nomeFicheiro) {
    if (!nomeFicheiro || !modalImagemPrincipal) {
      if (zoomContainer) zoomContainer.classList.remove("loading");
      return;
    }

    const thumbParaAtivar = modalThumbnails.querySelector(
      `[data-foto-nome="${CSS.escape(nomeFicheiro)}"]`,
    );
    const novoSrc = thumbParaAtivar
      ? thumbParaAtivar.src
      : construirUrlImagem(nomeFicheiro);

    if (thumbParaAtivar) {
      escopo
        .querySelectorAll(".modal-thumbnail")
        .forEach((t) => t.classList.remove("ativa"));
      thumbParaAtivar.classList.add("ativa");
    }

    let mesmaImagem = false;
    try {
      const resolvedNovoSrc = new URL(novoSrc, window.location.origin).href;
      mesmaImagem =
        Boolean(modalImagemPrincipal.src) &&
        modalImagemPrincipal.src === resolvedNovoSrc &&
        modalImagemPrincipal.complete &&
        modalImagemPrincipal.naturalWidth > 0;
    } catch (_) {
      mesmaImagem = false;
    }

    if (mesmaImagem) {
      if (zoomContainer) zoomContainer.classList.remove("loading");
      modalImagemPrincipal.style.opacity = "1";
      return;
    }

    if (zoomContainer) {
      zoomContainer.classList.add("loading");
    }

    if (modalImagemPrincipal._currentLoadHandler) {
      modalImagemPrincipal.removeEventListener("load", modalImagemPrincipal._currentLoadHandler);
      modalImagemPrincipal.removeEventListener("error", modalImagemPrincipal._currentLoadHandler);
    }

    const onImageLoad = () => {
      modalImagemPrincipal.removeEventListener("load", onImageLoad);
      modalImagemPrincipal.removeEventListener("error", onImageLoad);
      if (modalImagemPrincipal._currentLoadHandler === onImageLoad) {
        modalImagemPrincipal._currentLoadHandler = null;
      }
      if (zoomContainer) {
        zoomContainer.classList.remove("loading");
      }
      modalImagemPrincipal.style.opacity = "1";
    };
    modalImagemPrincipal._currentLoadHandler = onImageLoad;
    modalImagemPrincipal.addEventListener("load", onImageLoad);
    modalImagemPrincipal.addEventListener("error", onImageLoad);

    modalImagemPrincipal.src = novoSrc;
    if (modalImagemPrincipal.complete && modalImagemPrincipal.naturalWidth > 0) {
      onImageLoad();
    }
  }

  function obterThumbnailsGaleria() {
    if (!modalThumbnails) return [];
    return Array.from(modalThumbnails.querySelectorAll(".modal-thumbnail"));
  }

  function galeriaAceitaTeclado() {
    const guiaAtivo =
      document.getElementById("modalGuiaTamanhos")?.classList.contains("ativo");

    if (guiaAtivo || !estado.produtoAtual) return false;
    if (modal) return estado.isModalOpen && modal.classList.contains("ativo");

    return true;
  }

  function alvoUsaSetasProprias(alvo) {
    if (!(alvo instanceof Element)) return false;

    return Boolean(
      alvo.closest(
        'input, textarea, select, .select-wrapper, [contenteditable="true"], [contenteditable=""]',
      ),
    );
  }

  function navegarGaleriaPorTeclado(direcao) {
    const thumbnails = obterThumbnailsGaleria();
    if (thumbnails.length <= 1) return false;

    let indiceAtual = thumbnails.findIndex((thumb) =>
      thumb.classList.contains("ativa"),
    );

    if (indiceAtual === -1 && modalImagemPrincipal) {
      const srcAtual = modalImagemPrincipal.currentSrc || modalImagemPrincipal.src;
      indiceAtual = thumbnails.findIndex((thumb) => {
        const fotoNome = thumb.dataset.fotoNome;
        return fotoNome && (thumb.src === srcAtual || srcAtual.endsWith(`/${fotoNome}`));
      });
    }

    if (indiceAtual === -1) indiceAtual = 0;

    const proximoIndice =
      (indiceAtual + direcao + thumbnails.length) % thumbnails.length;
    const proximaFoto = thumbnails[proximoIndice]?.dataset.fotoNome;
    if (!proximaFoto || proximoIndice === indiceAtual) return false;

    mudarImagemAtiva(proximaFoto);
    thumbnails[proximoIndice].scrollIntoView({
      behavior: "smooth",
      block: "nearest",
      inline: "nearest",
    });

    return true;
  }

  modalThumbnails.addEventListener("click", (e) => {
    if (e.target.classList.contains("modal-thumbnail")) {
      mudarImagemAtiva(e.target.dataset.fotoNome);
    }
  });

  modalThumbnails.addEventListener("keydown", (e) => {
    if (
      (e.key === "Enter" || e.key === " ") &&
      e.target.classList.contains("modal-thumbnail")
    ) {
      e.preventDefault();
      mudarImagemAtiva(e.target.dataset.fotoNome);
    }
  });

  function atualizarPreco(precoNormal, precoPromocional, variacaoPreco = null) {
    const moeda = obterSimboloMoeda();
    const temPromoBase =
      precoPromocional > 0 && precoPromocional < precoNormal;
    const precoFinal =
      variacaoPreco > 0
        ? variacaoPreco
        : temPromoBase
          ? precoPromocional
          : precoNormal;
    const precoOriginal =
      variacaoPreco > 0 ? null : temPromoBase ? precoNormal : null;

    modalPreco.textContent = "";
    if (precoOriginal) {
      const spanPromo = document.createElement("span");
      spanPromo.className = "preco-promocao";
      const del = document.createElement("del");
      del.textContent = `${moeda}${number_format(precoOriginal, 2, ",", ".")}`;
      const strong = document.createElement("strong");
      strong.textContent = `${moeda}${number_format(precoFinal, 2, ",", ".")}`;
      spanPromo.appendChild(del);
      spanPromo.appendChild(document.createTextNode(" "));
      spanPromo.appendChild(strong);
      modalPreco.appendChild(spanPromo);
    } else {
      modalPreco.textContent = `${moeda}${number_format(precoFinal, 2, ",", ".")}`;
    }
  }

  function renderizarSeletoresDeAtributos(atributosDoProduto) {
    variacoesContainer.innerHTML = "";
    for (const nomeAtributo in atributosDoProduto) {
      const valores = atributosDoProduto[nomeAtributo];
      if (Array.isArray(valores) && valores.length > 0) {
        const div = document.createElement("div");
        div.classList.add("selecao-variacao");
        const selectId = `attr-select-${escopo.id || "pagina"}-${criar_slug(nomeAtributo)}`;
        const label = document.createElement("label");
        label.htmlFor = selectId;
        label.textContent = `${nomeAtributo}:`;

        let selectWrapper;
        if (typeof window.uiCreateSelect === "function") {
          const created = window.uiCreateSelect({
            id: selectId,
            placeholder: `Escolha um ${nomeAtributo.toLowerCase()}...`,
            options: valores,
            dataset: { nomeAtributo: nomeAtributo },
            onChange: handleSelecaoDeAtributo,
          });
          selectWrapper = created.wrapper;
        } else {
          selectWrapper = document.createElement("div");
          selectWrapper.classList.add("select-wrapper");
          const select = document.createElement("select");
          select.id = selectId;
          select.classList.add("select-estilizado");
          select.dataset.nomeAtributo = nomeAtributo;
          const ph = document.createElement("option");
          ph.value = "";
          ph.textContent = `Escolha um ${nomeAtributo.toLowerCase()}...`;
          select.appendChild(ph);
          valores.forEach((valor) => {
            const opt = document.createElement("option");
            opt.value = String(valor);
            opt.textContent = String(valor);
            select.appendChild(opt);
          });
          select.addEventListener("change", handleSelecaoDeAtributo);
          selectWrapper.appendChild(select);
        }

        div.appendChild(label);
        div.appendChild(selectWrapper);
        variacoesContainer.appendChild(div);
      }
    }
    atualizarOpcoesDisponiveis();
  }

  function atualizarOpcoesDisponiveis() {
    const selects = variacoesContainer.querySelectorAll("select");
    selects.forEach((select) => {
      const nomeAtributoAtual = select.dataset.nomeAtributo;

      if (estado.atributosDeVariacao.length === 0) {
        return;
      }

      select.querySelectorAll("option").forEach((opt) => {
        if (opt.value) opt.disabled = false;
      });

      for (const option of select.options) {
        if (!option.value) continue;

        const selecaoTeste = {
          ...estado.selecaoAtual,
          [nomeAtributoAtual]: option.value,
        };

        const isPossivel = estado.variacoes.some((v) => {
          return estado.atributosDeVariacao.every((key) => {
            return (
              !selecaoTeste[key] ||
              !v.atributos[key] ||
              v.atributos[key] === selecaoTeste[key]
            );
          });
        });

        if (!isPossivel) option.disabled = true;
      }

      if (typeof window.uiRefreshSelect === "function") {
        window.uiRefreshSelect(select);
      }
    });
  }

  function atualizarUIComBaseNaSelecao() {
    const precoBase = parseFloat(estado.produtoAtual.dataset.preco) || 0;
    const precoPromoBase =
      parseFloat(estado.produtoAtual.dataset.precoPromocional) || 0;

    const totalAtributos = variacoesContainer.querySelectorAll("select").length;
    const selecaoCompleta =
      Object.keys(estado.selecaoAtual).length === totalAtributos;

    if (totalAtributos === 0) {
      if (estado.variacoes.length > 0) {
        const variacaoBase = estado.variacoes.find(
          (v) => v.atributos && Object.keys(v.atributos).length === 0,
        );
        if (variacaoBase && variacaoBase.quantidade > 0) {
          estado.variacaoSelecionada = variacaoBase;
        } else {
          estado.variacaoSelecionada = null;
        }
      }
    } else if (
      selecaoCompleta &&
      estado.atributosDeVariacao.every((key) => estado.selecaoAtual[key])
    ) {
      estado.variacaoSelecionada =
        estado.variacoes.find((v) => {
          return estado.atributosDeVariacao.every(
            (key) => v.atributos[key] === estado.selecaoAtual[key],
          );
        }) || null;
    } else {
      estado.variacaoSelecionada = null;
    }

    const v = estado.variacaoSelecionada;
    const acoesPrincipaisContainer = escopo.querySelector(
      ".modal-acoes-principais",
    );

    if (v) {
      const refTexto = v.referencia || estado.produtoAtual.dataset.referencia;
      if (refTexto && metaReferencia) {
        metaReferencia.querySelector(".meta-texto").textContent =
          `Ref: ${refTexto}`;
        metaReferencia.hidden = false;
      }
      if (metaStock) {
        metaStock.classList.remove("stock-ok", "stock-low", "stock-out");

        if (v.quantidade > 1) {
          metaStock.querySelector(".meta-texto").textContent =
            `${v.quantidade} em stock`;
          metaStock.classList.add("stock-ok");
        } else if (v.quantidade === 1) {
          metaStock.querySelector(".meta-texto").textContent =
            "Apenas 1 em stock!";
          metaStock.classList.add("stock-low");
        } else {
          metaStock.querySelector(".meta-texto").textContent = "Esgotado";
          metaStock.classList.add("stock-out");
        }
        metaStock.hidden = false;
      }
      const precoVariacao = v.preco !== null && v.preco !== undefined ? parseFloat(v.preco) : 0;
      atualizarPreco(
        precoBase,
        precoPromoBase,
        precoVariacao > 0 ? precoVariacao : null,
      );
      if (v.quantidade > 0) {
        adicionarCarrinhoBtn.textContent = "Adicionar ao Carrinho";
        adicionarCarrinhoBtn.disabled = false;
        acoesPrincipaisContainer.classList.add("seletor-visivel");
        inputQuantidade.max = v.quantidade;
        const currentQty = parseInt(inputQuantidade.value, 10) || 1;
        inputQuantidade.value = Math.max(1, Math.min(v.quantidade, currentQty));
      } else {
        adicionarCarrinhoBtn.textContent = "Esgotado";
        adicionarCarrinhoBtn.disabled = true;
        acoesPrincipaisContainer.classList.remove("seletor-visivel");
      }
    } else {
      if (metaReferencia) metaReferencia.hidden = true;
      if (metaStock) metaStock.hidden = true;
      atualizarPreco(precoBase, precoPromoBase);
      adicionarCarrinhoBtn.textContent = "Selecione as opções";
      adicionarCarrinhoBtn.disabled = true;
      acoesPrincipaisContainer.classList.remove("seletor-visivel");
    }

    let imagemParaMostrar = estado.fotosOriginais[0] || null;
    if (v && v.imagens && v.imagens.length > 0) {
      imagemParaMostrar = v.imagens[0].split("/").pop();
    } else if (Object.keys(estado.selecaoAtual).length > 0) {
      const variacoesCompatveis = estado.variacoes.filter((variacao) => {
        return Object.keys(estado.selecaoAtual).every(
          (key) => variacao.atributos[key] === estado.selecaoAtual[key],
        );
      });
      const imagensUnicas = new Set(
        variacoesCompatveis
          .flatMap((comp) => comp.imagens || [])
          .map((img) => img.split("/").pop()),
      );
      if (imagensUnicas.size === 1) {
        imagemParaMostrar = imagensUnicas.values().next().value;
      }
    }
    mudarImagemAtiva(imagemParaMostrar);

    atualizarEstadoBotoesQty();
  }

  function handleSelecaoDeAtributo(e) {
    const select = e.target;
    const nomeAtributo = select.dataset.nomeAtributo;
    const valor = select.value;

    valor
      ? (estado.selecaoAtual[nomeAtributo] = valor)
      : delete estado.selecaoAtual[nomeAtributo];

    atualizarUIComBaseNaSelecao();
    atualizarOpcoesDisponiveis();
  }

  adicionarCarrinhoBtn.addEventListener("click", () => {
    if (!estado.variacaoSelecionada || !estado.produtoAtual) return;
    const v = estado.variacaoSelecionada;
    const precoBase = parseFloat(estado.produtoAtual.dataset.preco) || 0;
    const precoPromoBase =
      parseFloat(estado.produtoAtual.dataset.precoPromocional) || 0;
    const precoVar = v.preco !== null && v.preco !== undefined ? parseFloat(v.preco) : 0;
    const temPromoBase = precoPromoBase > 0 && precoPromoBase < precoBase;
    const precoFinal = precoVar > 0
      ? precoVar
      : temPromoBase
        ? precoPromoBase
        : precoBase;

    let fotoParaCarrinho =
      v.imagens && v.imagens.length > 0
        ? `/public/images/${v.imagens[0].split("/").pop()}`
        : `/public/images/${estado.fotosOriginais[0] || "default.jpg"}`;

    const maxStock = Math.max(1, parseInt(v.quantidade, 10) || 1);
    const qtdClamped = Math.max(1, Math.min(maxStock, parseInt(inputQuantidade.value, 10) || 1));
    inputQuantidade.value = qtdClamped;

    const produtoParaCarrinho = {
      id: estado.produtoAtual.dataset.id,
      variacao_id: v.id,
      referencia: v.referencia || estado.produtoAtual.dataset.referencia,
      nome: estado.produtoAtual.dataset.nome,
      preco: precoFinal,
      precoOriginal: precoBase,
      emPromocao: precoFinal < precoBase,
      foto: fotoParaCarrinho,
      selecoes: { ...estado.selecaoAtual },
      quantidade: qtdClamped,
      stock: v.quantidade,
      peso_gramas: parseInt(estado.produtoAtual.dataset.peso, 10) || 0
    };

    if (typeof window.adicionarAoCarrinho === "function") {
      window.adicionarAoCarrinho(produtoParaCarrinho, adicionarCarrinhoBtn);
    }
    if (modal) fecharModal();
  });

  if (fecharModalBtn)
    fecharModalBtn.addEventListener("click", () => fecharModal());
  if (modal)
    modal.addEventListener("click", (e) => {
      if (e.target == modal) fecharModal();
    });
  window.addEventListener("popstate", () => {
    if (modal && estado.isModalOpen && !window.location.hash) {
      fecharModal(false);
    }
  });
  window.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      const modalGuia = document.getElementById("modalGuiaTamanhos");
      if (modalGuia && modalGuia.classList.contains("ativo")) {
        fecharModalGuia(modalGuia);
        return;
      }
      if (estado.isModalOpen) {
        fecharModal();
        return;
      }
    }

    if (
      e.key !== "ArrowLeft" &&
      e.key !== "ArrowRight"
    ) {
      return;
    }

    if (
      e.altKey ||
      e.ctrlKey ||
      e.metaKey ||
      !galeriaAceitaTeclado() ||
      alvoUsaSetasProprias(e.target)
    ) {
      return;
    }

    const direcao = e.key === "ArrowRight" ? 1 : -1;
    if (navegarGaleriaPorTeclado(direcao)) {
      e.preventDefault();
    }
  });

  const btnMinus = seletorQuantidadeWrapper.querySelector(
    '[data-action="minus"]',
  );
  const btnPlus = seletorQuantidadeWrapper.querySelector(
    '[data-action="plus"]',
  );

  function atualizarEstadoBotoesQty() {
    if (!inputQuantidade) return;
    const min = parseInt(inputQuantidade.min, 10) || 1;
    const max = parseInt(inputQuantidade.max, 10) || 1;
    const qty = parseInt(inputQuantidade.value, 10) || min;

    if (btnMinus) btnMinus.disabled = qty <= min;
    if (btnPlus) btnPlus.disabled = qty >= max;
  }

  seletorQuantidadeWrapper.addEventListener("click", (e) => {
    const btn = e.target.closest(".ui-qty__btn:not(:disabled), .btn-qty:not(:disabled)");
    if (!btn) return;

    const action = btn.dataset.action;
    let qty = parseInt(inputQuantidade.value, 10) || 1;
    const max = parseInt(inputQuantidade.max, 10) || 1;
    const min = parseInt(inputQuantidade.min, 10) || 1;

    if (action === "plus" && qty < max) {
      inputQuantidade.value = qty + 1;
    } else if (action === "minus" && qty > min) {
      inputQuantidade.value = qty - 1;
    }

    inputQuantidade.classList.add("qty-updated");
    setTimeout(() => {
      inputQuantidade.classList.remove("qty-updated");
    }, 200);

    atualizarEstadoBotoesQty();
  });

  if (inputQuantidade) {
    inputQuantidade.addEventListener("change", () => {
      const max = parseInt(inputQuantidade.max, 10) || 1;
      const min = parseInt(inputQuantidade.min, 10) || 1;
      const val = parseInt(inputQuantidade.value, 10) || min;
      inputQuantidade.value = Math.max(min, Math.min(max, val));
      atualizarEstadoBotoesQty();
    });
  }

  if (zoomContainer && modalImagemPrincipal) {
    const supportsHoverZoom =
      window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches;

    if (supportsHoverZoom) {
      zoomContainer.addEventListener("mousemove", (e) => {
        const rect = zoomContainer.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        modalImagemPrincipal.style.transition = "none";
        modalImagemPrincipal.style.transformOrigin = `${(x / rect.width) * 100}% ${(y / rect.height) * 100}%`;
        modalImagemPrincipal.style.transform = "scale(2)";
      });
      zoomContainer.addEventListener("mouseleave", () => {
        modalImagemPrincipal.style.transition = "transform 0.3s ease";
        modalImagemPrincipal.style.transform = "scale(1)";
        modalImagemPrincipal.style.transformOrigin = "center center";
      });
    } else {
      isZoomed = false;
      let isDragging = false;
      let startX, startY;
      lastPan = { x: 0, y: 0 };
      currentPan = { x: 0, y: 0 };

      const applyTransform = () => {
        modalImagemPrincipal.style.transform = `translate(${currentPan.x}px, ${currentPan.y}px) scale(${isZoomed ? 2 : 1})`;
      };

      const resetZoom = () => {
        modalImagemPrincipal.style.transition = "transform 0.3s ease";
        isZoomed = false;
        lastPan = { x: 0, y: 0 };
        currentPan = { x: 0, y: 0 };
        applyTransform();
        setTimeout(() => {
          modalImagemPrincipal.style.transition = "none";
        }, 300);
      };

      zoomContainer.addEventListener("touchstart", (e) => {
        if (e.touches.length !== 1) return;
        isDragging = false;
        const touch = e.touches[0];
        startX = touch.clientX;
        startY = touch.clientY;
        if (isZoomed) {
          lastPan = { ...currentPan };
        }
      });
      zoomContainer.addEventListener("touchmove", (e) => {
        if (e.touches.length !== 1 || !isZoomed) return;

        e.preventDefault();
        isDragging = true;

        const touch = e.touches[0];
        const deltaX = touch.clientX - startX;
        const deltaY = touch.clientY - startY;

        // Calcula a nova posição de arrasto
        currentPan.x = lastPan.x + deltaX;
        currentPan.y = lastPan.y + deltaY;

        // --- INÍCIO DA CORREÇÃO ---
        // Adiciona limites para impedir o arrasto infinito
        const rect = zoomContainer.getBoundingClientRect();

        // A imagem está com escala 2x, então o espaço extra que pode ser "arrastado"
        // é metade da largura/altura do contentor em cada direção.
        const maxPanX = rect.width / 2;
        const maxPanY = rect.height / 2;

        // Restringe os valores de 'pan' dentro dos limites calculados
        currentPan.x = Math.max(-maxPanX, Math.min(maxPanX, currentPan.x));
        currentPan.y = Math.max(-maxPanY, Math.min(maxPanY, currentPan.y));
        // --- FIM DA CORREÇÃO ---

        applyTransform();
      });

      zoomContainer.addEventListener("touchend", (e) => {
        if (isDragging) {
          return;
        }

        if (!isZoomed) {
          const rect = zoomContainer.getBoundingClientRect();
          const touch = e.changedTouches[0];
          const tapX = touch.clientX - rect.left;
          const tapY = touch.clientY - rect.top;

          const centerX = rect.width / 2;
          const centerY = rect.height / 2;

          currentPan.x = -(tapX - centerX);
          currentPan.y = -(tapY - centerY);

          modalImagemPrincipal.style.transition = "transform 0.3s ease";
          isZoomed = true;
          applyTransform();
          setTimeout(() => {
            modalImagemPrincipal.style.transition = "none";
          }, 300);
        } else {
          resetZoom();
        }
      });

      modalThumbnails.addEventListener("click", (e) => {
        if (e.target.classList.contains("modal-thumbnail") && isZoomed) {
          resetZoom();
        }
      });
    }
  }
  const partilharBtn = escopo.querySelector("#partilharProdutoBtn");
  if (partilharBtn) {
    partilharBtn.addEventListener("click", async () => {
      if (!estado.produtoAtual) return;

      const nomeProduto = estado.produtoAtual.dataset.nome;
      const slug = estado.produtoAtual.dataset.slug;
      const urlParaPartilhar = `${window.location.origin}/produto/${slug}`;

      const dadosPartilha = {
        title: nomeProduto,
        text: `Espreita este produto incrível da ${(window.LOJA_BRAND && window.LOJA_BRAND.name) || document.title}: ${nomeProduto}`,
        url: urlParaPartilhar,
      };

      const copiarLinkComoFallback = () => {
        if (!navigator.clipboard || typeof navigator.clipboard.writeText !== "function") {
          mostrarPopup("Não foi possível copiar o link neste navegador.", "erro");
          return;
        }
        navigator.clipboard
          .writeText(urlParaPartilhar)
          .then(() => {
            mostrarPopup("Link do produto copiado!", "sucesso");
          })
          .catch((err) => {
            console.error("Erro ao copiar link: ", err);
            mostrarPopup("Não foi possível copiar o link.", "erro");
          });
      };

      if (navigator.share) {
        try {
          await navigator.share(dadosPartilha);
        } catch (err) {
          if (err && err.name === "AbortError") return;
          console.error("Erro na Web Share API, a usar fallback:", err);
          copiarLinkComoFallback();
        }
      } else {
        copiarLinkComoFallback();
      }
    });
  }

  function fecharModal(updateHistory = true) {
    if (!estado.isModalOpen) return;

    if (modalAbortController) {
      modalAbortController.abort();
      modalAbortController = null;
    }

    modal.classList.remove("ativo");
    if (window.ttScrollLock) {
      window.ttScrollLock.unlock("produto-modal");
    } else {
      document.body.style.overflow = "";
    }
    estado.isModalOpen = false;

    resetarModalParaEstadoInicial();

    const activeCard = document.querySelector(
      ".produto.mobile-actions-visible",
    );

    if (activeCard) {
      activeCard.classList.remove("mobile-actions-visible");
    }

    if (updateHistory && window.location.hash) {
      history.pushState(
        {},
        "",
        window.location.pathname + window.location.search,
      );
    }
  }

  function atualizarURL(slug, nome) {
    const novaUrl =
      window.location.pathname + window.location.search + "#" + slug;
    if (window.location.hash !== "#" + slug) {
      history.pushState({ slug: slug }, nome, novaUrl);
    }
  }

  function criar_slug(texto) {
    const a =
      "àáâäæãåāăąçćčđďèéêëēėęěğǵḧîïíīįìłḿñńǹňôöòóœøōõőṕŕřßśšşșťțûüùúūǘůűųẃẍÿýžźż·/_,:;";
    const b =
      "aaaaaaaaaacccddeeeeeeeegghiiiiiilmnnnnoooooooooprrsssssttuuuuuuuuuwxyyzzz------";
    const p = new RegExp(a.split("").join("|"), "g");
    return texto
      .toString()
      .toLowerCase()
      .replace(/\s+/g, "-")
      .replace(p, (c) => b.charAt(a.indexOf(c)))
      .replace(/&/g, "-e-")
      .replace(/[^\w\-]+/g, "")
      .replace(/\-\-+/g, "-")
      .replace(/^-+/, "")
      .replace(/-+$/, "");
  }

  if (modal) {
    const slugNoUrl = window.location.hash.substring(1);
    if (slugNoUrl && !window.matchMedia("(max-width: 768px)").matches) {
      const produtoParaAbrir = document.querySelector(
        `.produto[data-slug="${CSS.escape(slugNoUrl)}"]`,
      );
      if (
        produtoParaAbrir &&
        !produtoParaAbrir.classList.contains("esgotado")
      ) {
        setTimeout(() => abrirModalProduto(produtoParaAbrir), 100);
      }
    }
  }
});
