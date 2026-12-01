// public/js/carrinho.js

// Fotos dos itens do carrinho. Fica fora do DOMContentLoaded porque o checkout
// desenha o sumário ao arrancar e já precisa de window.cartImageUrl nessa altura.
(() => {
  const FOTO_DEFAULT = "/public/images/default.jpg";
  const esc = (str) =>
    String(str ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" })[c]);

  // Aceita URL absoluto/relativo à raiz e, para carrinhos antigos guardados no browser,
  // o nome do ficheiro simples (ex.: "abc123.jpg"); sem foto válida usa a imagem por defeito.
  window.cartImageUrl = (url) => {
    const val = String(url ?? "").trim();
    if (/^(?:\/(?!\/)|https?:\/\/)/i.test(val)) return esc(val);
    if (/^[\w.-]+\.(?:jpe?g|png|webp|avif|gif)$/i.test(val)) return "/public/images/" + encodeURIComponent(val);
    return FOTO_DEFAULT;
  };

  // Se a foto de um item deixar de existir (produto editado/apagado depois de ir para o
  // carrinho), mostra a imagem por defeito em vez de uma imagem partida.
  document.addEventListener("error", (e) => {
    const img = e.target;
    if (!(img instanceof HTMLImageElement) || img.dataset.fotoFallback) return;
    if (!img.closest(".item-carrinho, .side-cart-item, .ck-prod-item")) return;
    img.dataset.fotoFallback = "1";
    img.src = FOTO_DEFAULT;
  }, true);
})();

document.addEventListener("DOMContentLoaded", () => {
  const escapeHtml = (str) =>
    String(str ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  const safeImageUrl = window.cartImageUrl;

  const canonicalizeSelecoes = (sel) => {
    if (!sel || typeof sel !== "object" || Array.isArray(sel)) return {};
    const out = {};
    Object.keys(sel)
      .sort()
      .forEach((k) => {
        if (sel[k] !== undefined && sel[k] !== null) {
          out[String(k)] = String(sel[k]);
        }
      });
    return out;
  };

  const sanitizeCartItem = (raw) => {
    if (!raw || typeof raw !== "object" || Array.isArray(raw)) return null;
    const id = parseInt(raw.id, 10);
    if (!Number.isInteger(id) || id <= 0) return null;
    const qty = parseInt(raw.quantidade, 10);
    const quantidade = Number.isInteger(qty) && qty >= 1 ? qty : 1;
    const precoNum = parseFloat(raw.preco);
    const preco = Number.isFinite(precoNum) && precoNum >= 0 ? precoNum : 0;
    const stockNum =
      raw.stock !== undefined && raw.stock !== null && raw.stock !== ""
        ? Number(raw.stock)
        : null;
    const stock =
      stockNum !== null && Number.isFinite(stockNum) && stockNum >= 0
        ? Math.floor(stockNum)
        : null;
    return {
      ...raw,
      id: String(raw.id),
      quantidade: stock !== null && stock > 0 ? Math.min(quantidade, stock) : quantidade,
      preco: preco,
      stock: stock,
      selecoes: canonicalizeSelecoes(raw.selecoes),
    };
  };

  const lerCarrinhoStorage = () => {
    try {
      const parsed = JSON.parse(localStorage.getItem("carrinho") || "[]");
      return Array.isArray(parsed)
        ? parsed.map(sanitizeCartItem).filter(Boolean)
        : [];
    } catch (e) {
      return [];
    }
  };

  let carrinho = lerCarrinhoStorage();

  const sideCart = document.getElementById("side-cart");
  const sideCartOverlay = document.getElementById("side-cart-overlay");
  const sideCartItemsContainer = document.getElementById("side-cart-items");
  const sideCartSubtotal = document.getElementById("side-cart-subtotal");
  const sideCartTitle = document.querySelector(".side-cart-header h4");
  const fecharSideCartBtn = document.getElementById("btn-fechar-side-cart");
  const iconCarrinhoHeader = document.querySelector(".icon-carrinho");
  const finalizarSideCartBtn = document.getElementById("side-cart-finalizar");
  const CART_FLIGHT_DURATION = 800;

  // Esta variável agora é usada de forma consistente
  const isPaginaCarrinho = document.getElementById("itens-carrinho") !== null;
  const isPaginaCheckout =
    document.getElementById("formCheckout") !== null ||
    document.getElementById("form-dados") !== null ||
    document.querySelector(".checkout-page") !== null;

  const atualizarEstadoIconeCarrinho = (aberto) => {
    if (!iconCarrinhoHeader) return;
    iconCarrinhoHeader.classList.toggle("ativo", aberto);
    iconCarrinhoHeader.setAttribute("aria-expanded", aberto ? "true" : "false");
    iconCarrinhoHeader.setAttribute("aria-label", aberto ? "Fechar carrinho" : "Abrir carrinho");
    iconCarrinhoHeader.setAttribute("title", aberto ? "Fechar Carrinho" : "Ver Carrinho");
  };

  let sideCartTrap = null;

  const abrirSideCart = () => {
    // CORREÇÃO DEFINITIVA: A verificação é feita aqui.
    // Se estivermos na página do carrinho ou do checkout, a função para imediatamente.
    if (isPaginaCarrinho || isPaginaCheckout) {
      return;
    }

    window.dispatchEvent(new CustomEvent("app:close-main-nav"));
    window.dispatchEvent(new CustomEvent("app:close-search"));
    if (typeof window.ttFixHeaderOnPanelOpen === "function") {
      window.ttFixHeaderOnPanelOpen();
    }
    renderSideCart();
    if (sideCart) sideCart.classList.add("ativo");
    if (sideCartOverlay) sideCartOverlay.classList.add("ativo");
    atualizarEstadoIconeCarrinho(true);
    document.body.classList.add("app-panel-open");
    if (window.ttScrollLock) window.ttScrollLock.lock("side-cart");
    else document.body.style.overflow = "hidden";
    if (typeof window.ttFocusTrap === "function" && sideCart) {
      if (sideCartTrap) sideCartTrap.release();
      sideCartTrap = window.ttFocusTrap(sideCart, fecharSideCart);
    }
  };

  const fecharSideCart = () => {
    const estavaAberto = sideCart && sideCart.classList.contains("ativo");
    if (sideCart) sideCart.classList.remove("ativo");
    if (sideCartOverlay) sideCartOverlay.classList.remove("ativo");
    atualizarEstadoIconeCarrinho(false);
    if (sideCartTrap) {
      sideCartTrap.release();
      sideCartTrap = null;
    }
    if (estavaAberto) {
      document.body.classList.remove("app-panel-open");
      if (window.ttScrollLock) window.ttScrollLock.unlock("side-cart");
      else document.body.style.overflow = "";
    }
  };

  const getDadosEntregaEstimados = () => {
    try {
      return JSON.parse(localStorage.getItem("checkout_cliente_dados") || "{}");
    } catch (e) {
      return {};
    }
  };

  const temPortesGratisEstimados = (subtotal) => {
    const regra = window.LOJA_CONFIG_PORTES_GRATIS || {};
    if (regra.ativo !== true) return false;
    const dadosEntrega = getDadosEntregaEstimados();
    const pais = String(dadosEntrega.pais_regiao || "").toUpperCase();
    const match = String(dadosEntrega.codigo_postal || "").trim().match(/^(\d{4})-\d{3}$/);
    if (!match || pais !== String(regra.pais || "PT").toUpperCase()) return false;

    const prefixo = Number.parseInt(match[1], 10);
    const minimoCents = Math.round(Number(regra.valor_minimo || 0) * 100);
    const subtotalCents = Math.round(Number(subtotal || 0) * 100);
    return minimoCents > 0
      && subtotalCents >= minimoCents
      && prefixo >= Number(regra.cp_min || 1000)
      && prefixo <= Number(regra.cp_max || 8999);
  };

  const atingiuLimitePortesGratis = (subtotal) => {
    const regra = window.LOJA_CONFIG_PORTES_GRATIS || {};
    const minimoCents = Math.round(Number(regra.valor_minimo || 0) * 100);
    const subtotalCents = Math.round(Number(subtotal || 0) * 100);
    return regra.ativo === true && minimoCents > 0 && subtotalCents >= minimoCents;
  };

  const getPortesEstimados = (pesoTotal, subtotal) => {
    const config = window.LOJA_CONFIG_PORTES || {};
    const paisRaw = String(getDadosEntregaEstimados().pais_regiao || "PT").toUpperCase();
    if (paisRaw === "OUTRO") return 0;
    const pais = paisRaw === "UK" ? (config["UK"] ? "UK" : "GB") : (paisRaw === "GB" ? (config["GB"] ? "GB" : "UK") : paisRaw);
    const regras = [...(config[pais] || config["PT"] || [])].sort((a, b) => Number(a.min) - Number(b.min));

    if (temPortesGratisEstimados(subtotal)) return 0;
    if (regras.length === 0) return 0;

    if (pesoTotal < Number(regras[0].min || 0)) {
      return parseFloat(regras[0].preco) || 0;
    }

    for (let r of regras) {
      const min = Number(r.min || 0);
      const max = Number(r.max || 0);
      if (pesoTotal >= min && (max === 0 || pesoTotal < max)) {
        return parseFloat(r.preco) || 0;
      }
    }

    return parseFloat(regras[regras.length - 1].preco) || 0;
  };

  const renderSideCart = () => {
    if (!sideCartItemsContainer || !sideCartSubtotal) return;

    sideCartItemsContainer.innerHTML = "";
    const totalItemsCarrinho = carrinho.reduce((acc, item) => acc + item.quantidade, 0);
    if (sideCartTitle) {
      sideCartTitle.innerHTML = `O Meu Carrinho <span>${totalItemsCarrinho} ${totalItemsCarrinho === 1 ? "item" : "itens"}</span>`;
    }
    if (carrinho.length === 0) {
      sideCartItemsContainer.innerHTML = `
        <div class="side-cart-vazio">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="9" cy="21" r="1"></circle>
            <circle cx="20" cy="21" r="1"></circle>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
          </svg>
          <h5>O seu carrinho está vazio.</h5>
          <p>Explore a loja e adicione os seus produtos favoritos.</p>
          <a href="/produtos.php" class="ui-btn">Explorar produtos</a>
        </div>`;
      sideCartSubtotal.parentElement.style.display = "none";
      if (finalizarSideCartBtn) finalizarSideCartBtn.style.display = "none";
      return;
    }

    sideCartSubtotal.parentElement.style.display = "block";
    if (finalizarSideCartBtn) finalizarSideCartBtn.style.display = "block";
    let totalPrecoCents = 0;
    let totalPeso = 0;

    let sideCartItemsHTML = "";
    carrinho.forEach((item, index) => {
      const qty = parseInt(item.quantidade, 10) || 1;
      totalPrecoCents += Math.round((parseFloat(item.preco) || 0) * 100) * qty;
      totalPeso += (parseInt(item.peso_gramas, 10) || 0) * qty;

      let selecoesHTML = "";
      if (item.selecoes && Object.keys(item.selecoes).length > 0) {
        selecoesHTML = Object.entries(item.selecoes)
          .map(
            ([nome, valor]) =>
              `<p class="side-cart-item-atributo">${escapeHtml(nome)}: <strong>${escapeHtml(valor)}</strong></p>`,
          )
          .join("");
      }

      const hasStock = item.stock !== undefined && item.stock !== null && item.stock !== "" && Number.isFinite(Number(item.stock));
      const isMaxStock = hasStock && qty >= Number(item.stock);
      const isMinStock = qty <= 1;
      const qtyVal = parseInt(item.quantidade, 10) || 1;
      const quantidadeHTML = typeof window.uiQtyStepperHtml === "function"
        ? window.uiQtyStepperHtml({
            value: qtyVal,
            size: "sm",
            minDisabled: isMinStock,
            maxDisabled: isMaxStock,
            onDec: `diminuirQuantidade(${index})`,
            onInc: `aumentarQuantidade(${index})`,
          })
        : `
                <div class="ui-qty ui-qty--sm" role="group" aria-label="Quantidade">
                    <button type="button" class="ui-qty__btn" data-action="minus" aria-label="Diminuir quantidade" onclick="diminuirQuantidade(${index})" ${isMinStock ? "disabled" : ""}>-</button>
                    <span class="ui-qty__value">${qtyVal}</span>
                    <button type="button" class="ui-qty__btn" data-action="plus" aria-label="Aumentar quantidade" onclick="aumentarQuantidade(${index})" ${isMaxStock ? "disabled" : ""}>+</button>
                </div>
            `;

      const nomeSeguro = escapeHtml(item.nome);
      sideCartItemsHTML += `
                <div class="side-cart-item">
                    <img src="${safeImageUrl(item.foto)}" alt="${nomeSeguro}">
                    <div class="side-cart-item-info">
                        <h5>${nomeSeguro}</h5>
                        ${selecoesHTML}
                        <p class="side-cart-item-preco"><strong>€${number_format(item.preco, 2, ",", ".")}</strong></p>
                    </div>
                    <div class="side-cart-item-acoes">
                         <button class="remover-item-btn" onclick="removerDoCarrinho(${index})" title="Remover item">&times;</button>
                        ${quantidadeHTML}
                    </div>
                </div>
            `;
    });
    sideCartItemsContainer.innerHTML = sideCartItemsHTML;

    const totalPreco = totalPrecoCents / 100;
    const valorPortes = getPortesEstimados(totalPeso, totalPreco);
    const portesGratis = temPortesGratisEstimados(totalPreco);
    const valorSubtotal = sideCartSubtotal.children[1];
    if (valorSubtotal) {
      valorSubtotal.innerHTML =
        `€${number_format(totalPreco, 2, ",", ".")} <small>${portesGratis ? "Portes grátis para Portugal Continental" : `+ €${number_format(valorPortes, 2, ",", ".")} de portes estimados`}</small>`;
    }

    sideCartSubtotal.querySelector('.free-shipping-pending')?.remove();
    if (atingiuLimitePortesGratis(totalPreco) && !portesGratis) {
      sideCartSubtotal.insertAdjacentHTML(
        'beforeend',
        '<p class="free-shipping-pending">Portes grátis para Portugal Continental</p>'
      );
    }
  };

  const guardarCarrinho = (notificar = true) => {
    try {
      localStorage.setItem("carrinho", JSON.stringify(carrinho));
    } catch (_) {}
    if (notificar) window.dispatchEvent(new Event('cartUpdated'));
  };

  // Sincronização em tempo real (mesma aba e abas diferentes)
  const syncCarrinho = () => {
    carrinho = lerCarrinhoStorage();
    atualizarIconeCarrinho();
    if (isPaginaCarrinho) carregarItensCarrinho();
    if (sideCart && sideCart.classList.contains("ativo")) renderSideCart();
  };

  window.addEventListener('cartUpdated', syncCarrinho);

  window.addEventListener('storage', (e) => {
    if (e.key === 'carrinho') syncCarrinho();
  });

  const atualizarIconeCarrinho = (animar = false) => {
    const contagemElemento = document.getElementById("contagem-carrinho");
    if (contagemElemento) {
      const totalItems = carrinho.reduce(
        (acc, item) => acc + item.quantidade,
        0,
      );
      contagemElemento.textContent = totalItems;

      contagemElemento.style.display = ""; // Limpar inline style antigo se existir

      if (totalItems > 0) {
        contagemElemento.classList.add("visivel");
      } else {
        contagemElemento.classList.remove("visivel");
      }

      if (animar && totalItems > 0) {
        contagemElemento.classList.remove("pop");
        void contagemElemento.offsetWidth;
        contagemElemento.classList.add("pop");
        setTimeout(() => {
          contagemElemento.classList.remove("pop");
        }, 260);
      }

    }
  };
  window.atualizarIconeCarrinho = atualizarIconeCarrinho;

  const finalizarEncomenda = () => {
    if (carrinho.length === 0) {
      mostrarPopup("O seu carrinho está vazio.", "erro");
      return;
    }
    window.location.href = "/checkout";
  };

  window.adicionarAoCarrinho = (produtoRaw, startElement = null) => {
    const produto = sanitizeCartItem(produtoRaw);
    if (!produto) return;
    const produtoSelJson = JSON.stringify(produto.selecoes);
    const itemExistenteIndex = carrinho.findIndex(
      (item) =>
        String(item.id) === String(produto.id) &&
        (produto.variacao_id && item.variacao_id
          ? String(item.variacao_id) === String(produto.variacao_id)
          : JSON.stringify(canonicalizeSelecoes(item.selecoes)) === produtoSelJson),
    );

    if (itemExistenteIndex > -1) {
      const novaQuantidade =
        carrinho[itemExistenteIndex].quantidade + produto.quantidade;
      const maxStock = carrinho[itemExistenteIndex].stock;
      if (maxStock !== null && novaQuantidade > maxStock) {
        if (typeof mostrarPopup === "function") {
          mostrarPopup(
            `Não pode adicionar mais. Stock máximo (${maxStock}) atingido.`,
            "erro",
          );
        }
        return;
      }
      carrinho[itemExistenteIndex].quantidade = novaQuantidade;
    } else {
      if (produto.stock !== null && produto.quantidade > produto.stock) {
        if (typeof mostrarPopup === "function") {
          mostrarPopup(
            `A quantidade excede o stock disponível (${produto.stock}).`,
            "erro",
          );
        }
        return;
      }
      carrinho.push(produto);
    }

    // --- ANIMAÇÃO DE ADICIONAR AO CARRINHO ---
    const temAnimacaoVoo = startElement && iconCarrinhoHeader;
    if (temAnimacaoVoo) {
      const imgToClone = document.createElement('img');
      imgToClone.src = safeImageUrl(produto.foto);
      imgToClone.style.position = 'fixed';
      imgToClone.style.zIndex = '10005'; // Acima de modais
      imgToClone.style.width = '60px';
      imgToClone.style.height = '60px';
      imgToClone.style.objectFit = 'cover';
      imgToClone.style.borderRadius = '50%';
      imgToClone.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
      imgToClone.style.transition = `all ${CART_FLIGHT_DURATION}ms cubic-bezier(0.2, 0.8, 0.2, 1)`;
      imgToClone.style.pointerEvents = 'none';

      const startRect = startElement.getBoundingClientRect();
      const endRect = iconCarrinhoHeader.getBoundingClientRect();

      imgToClone.style.top = `${startRect.top + startRect.height / 2 - 30}px`;
      imgToClone.style.left = `${startRect.left + startRect.width / 2 - 30}px`;

      document.body.appendChild(imgToClone);

      // Force reflow
      imgToClone.getBoundingClientRect();

      // Target
      imgToClone.style.top = `${endRect.top + endRect.height / 2 - 30}px`;
      imgToClone.style.left = `${endRect.left + endRect.width / 2 - 30}px`;
      imgToClone.style.transform = 'scale(0.1)';
      imgToClone.style.opacity = '0.5';

      setTimeout(() => {
        if (document.body.contains(imgToClone)) {
            imgToClone.remove();
        }
      }, CART_FLIGHT_DURATION);
    }

    guardarCarrinho(!temAnimacaoVoo);
    if (temAnimacaoVoo) {
      setTimeout(() => {
        window.dispatchEvent(new Event('cartUpdated'));
        atualizarIconeCarrinho(true);
      }, CART_FLIGHT_DURATION);
    } else {
      atualizarIconeCarrinho(true);
    }
    if (typeof mostrarPopup === "function") {
      mostrarPopup(`"${produto.nome}" foi adicionado ao carrinho!`);
    }
  };

  window.removerDoCarrinho = (index) => {
    carrinho.splice(index, 1);
    guardarCarrinho();
  };

  window.aumentarQuantidade = (index) => {
    if (carrinho[index]) {
      if (carrinho[index].quantidade < carrinho[index].stock) {
        carrinho[index].quantidade++;
        guardarCarrinho();
      } else {
        mostrarPopup("Stock máximo atingido para este item.", "erro");
      }
    }
  };

  window.diminuirQuantidade = (index) => {
    if (carrinho[index] && carrinho[index].quantidade > 1) {
      carrinho[index].quantidade--;
      guardarCarrinho();
    }
  };

  const carregarItensCarrinho = () => {
    if (!isPaginaCarrinho) return;

    const container = document.getElementById("itens-carrinho");
    const totalContainer = document.getElementById("total-carrinho");
    const btnFinalizar = document.getElementById(
      "finalizar-encomenda-checkout",
    );
    const cartContainer = document.querySelector('.cart-container');

    if (cartContainer) cartContainer.classList.remove('vazio');
    container.innerHTML = "";
    if (carrinho.length === 0) {
      container.innerHTML = `
        <div class="ui-empty cart-empty-state">
            <span class="ui-empty__icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            </span>
            <p>O seu carrinho está vazio.</p>
            <a class="ui-btn" href="/produtos">Explorar Produtos</a>
        </div>`;
      const cartContainer = document.querySelector('.cart-container');
      if (cartContainer) cartContainer.classList.add('vazio');

      const checkoutWrapper = document.querySelector('.cart-summary-wrapper');
      if (checkoutWrapper) checkoutWrapper.hidden = true;
      return;
    }

    const checkoutWrapper = document.querySelector('.cart-summary-wrapper');
    if (checkoutWrapper) checkoutWrapper.hidden = false;

    let totalPrecoCents = 0;
    let totalPeso = 0;
    let itensHTML = "";
    carrinho.forEach((item, index) => {
      const qty = parseInt(item.quantidade, 10) || 1;
      totalPrecoCents += Math.round((parseFloat(item.preco) || 0) * 100) * qty;
      totalPeso += (parseInt(item.peso_gramas, 10) || 0) * qty;

      let precoHTML = item.emPromocao
        ? `<strong>€${number_format(item.preco, 2, ",", ".")} <del class="cart-preco-antigo">€${number_format(item.precoOriginal, 2, ",", ".")}</del></strong>`
        : `<strong>€${number_format(item.preco, 2, ",", ".")}</strong>`;

      let selecoesHTML = "";
      if (item.selecoes) {
        for (const nomeAtributo in item.selecoes) {
          selecoesHTML += `<p class="side-cart-item-atributo">${escapeHtml(nomeAtributo)}: <strong>${escapeHtml(item.selecoes[nomeAtributo])}</strong></p>`;
        }
      }

      const hasStock = item.stock !== undefined && item.stock !== null && item.stock !== "" && Number.isFinite(Number(item.stock));
      const isMaxStock = hasStock && qty >= Number(item.stock);
      const isMinStock = qty <= 1;
      const qtyVal = parseInt(item.quantidade, 10) || 1;

      const quantidadeHTML = typeof window.uiQtyStepperHtml === "function"
        ? window.uiQtyStepperHtml({
            value: qtyVal,
            size: "sm",
            minDisabled: isMinStock,
            maxDisabled: isMaxStock,
            onDec: `diminuirQuantidade(${index})`,
            onInc: `aumentarQuantidade(${index})`,
          })
        : `
        <div class="ui-qty ui-qty--sm" role="group" aria-label="Quantidade">
            <button type="button" class="ui-qty__btn" data-action="minus" aria-label="Diminuir quantidade" onclick="diminuirQuantidade(${index})" ${isMinStock ? "disabled" : ""}>-</button>
            <span class="ui-qty__value">${qtyVal}</span>
            <button type="button" class="ui-qty__btn" data-action="plus" aria-label="Aumentar quantidade" onclick="aumentarQuantidade(${index})" ${isMaxStock ? "disabled" : ""}>+</button>
        </div>
      `;

      const nomeSeguro = escapeHtml(item.nome);
      itensHTML += `
        <div class="item-carrinho side-cart-item">
            <img src="${safeImageUrl(item.foto)}" alt="${nomeSeguro}">
            <div class="side-cart-item-info">
                <h5>${nomeSeguro}</h5>
                ${selecoesHTML}
                <p class="side-cart-item-preco">${precoHTML}</p>
            </div>
            <div class="side-cart-item-acoes">
                <button class="remover-item-btn" onclick="removerDoCarrinho(${index})" title="Remover item">&times;</button>
                ${quantidadeHTML}
            </div>
        </div>`;
    });
    container.innerHTML = itensHTML;

    if (totalContainer) {
      const totalPreco = totalPrecoCents / 100;
      const valorPortes = getPortesEstimados(totalPeso, totalPreco);
      const portesGratis = temPortesGratisEstimados(totalPreco);
      const mostrarNotaPortesGratis = atingiuLimitePortesGratis(totalPreco) && !portesGratis;
      const totalFinal = totalPreco + valorPortes;
      totalContainer.innerHTML = `
        <h3>Sumário da Encomenda</h3>
        <div class="cart-sum-row">
            <span>Subtotal</span>
            <span>€${number_format(totalPreco, 2, ",", ".")}</span>
        </div>
        <div class="cart-sum-row">
            <span>Envio Estimado</span>
            <span>${portesGratis ? "Grátis" : `€${number_format(valorPortes, 2, ",", ".")}`}</span>
        </div>
        ${mostrarNotaPortesGratis ? '<p class="cart-shipping-note">Portes grátis para Portugal Continental</p>' : ''}
        <div class="cart-sum-row total">
            <span>Total</span>
            <div>
                €${number_format(totalFinal, 2, ",", ".")}
                <small>IVA incluído</small>
            </div>
        </div>`;
    }
  };

  // A lógica de clique no ícone do header não precisa de ser alterada,
  // pois a função `abrirSideCart` já faz a verificação.
  if (iconCarrinhoHeader) {
    iconCarrinhoHeader.addEventListener("click", (e) => {
      e.preventDefault();
      if (sideCart && sideCart.classList.contains("ativo")) {
        fecharSideCart();
      } else {
        abrirSideCart();
      }
    });
  }

  window.addEventListener("app:close-side-cart", fecharSideCart);
  window.fecharSideCart = fecharSideCart;

  if (fecharSideCartBtn)
    fecharSideCartBtn.addEventListener("click", fecharSideCart);
  if (sideCartOverlay)
    sideCartOverlay.addEventListener("click", fecharSideCart);
  if (finalizarSideCartBtn) {
    finalizarSideCartBtn.addEventListener("click", (e) => {
      e.preventDefault();
      finalizarEncomenda();
    });
  }

  atualizarIconeCarrinho();
  if (isPaginaCarrinho) {
    carregarItensCarrinho();
  }
});
