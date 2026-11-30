document.addEventListener('DOMContentLoaded', () => {
    const hamburgerBtn = document.getElementById('hamburger-btn');
    const siteHeader = document.querySelector('.site-header');
    const menuNav = document.getElementById('main-nav-mobile');
    const menuOverlay = document.getElementById('menu-overlay');
    const fecharMenuBtn = document.getElementById('fechar-menu-btn');
    const categoriasDesktopItem = document.querySelector('.nav-item-categorias');
    const categoriasDesktopToggle = document.querySelector('.nav-categorias-toggle');
    const categoriasMobileItem = document.querySelector('.nav-mobile-categorias');
    const categoriasMobileToggle = document.querySelector('.nav-mobile-category-toggle');

    if (categoriasDesktopItem && categoriasDesktopToggle) {
        let fecharCategoriasTimer;

        const abrirCategoriasDesktop = () => {
            clearTimeout(fecharCategoriasTimer);
            categoriasDesktopItem.classList.add('aberto');
            categoriasDesktopToggle.setAttribute('aria-expanded', 'true');
        };

        const fecharCategoriasDesktop = () => {
            clearTimeout(fecharCategoriasTimer);
            categoriasDesktopItem.classList.remove('aberto');
            categoriasDesktopToggle.setAttribute('aria-expanded', 'false');
        };

        categoriasDesktopToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const vaiAbrir = !categoriasDesktopItem.classList.contains('aberto');
            categoriasDesktopItem.classList.toggle('aberto', vaiAbrir);
            categoriasDesktopToggle.setAttribute('aria-expanded', vaiAbrir ? 'true' : 'false');
        });

        categoriasDesktopItem.addEventListener('mouseenter', abrirCategoriasDesktop);
        categoriasDesktopItem.addEventListener('mouseleave', () => {
            fecharCategoriasTimer = setTimeout(fecharCategoriasDesktop, 220);
        });

        document.addEventListener('click', (event) => {
            if (!categoriasDesktopItem.contains(event.target)) fecharCategoriasDesktop();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') fecharCategoriasDesktop();
        });
    }

    if (categoriasMobileItem && categoriasMobileToggle) {
        categoriasMobileToggle.addEventListener('click', () => {
            const vaiAbrir = !categoriasMobileItem.classList.contains('aberto');
            categoriasMobileItem.classList.toggle('aberto', vaiAbrir);
            categoriasMobileToggle.setAttribute('aria-expanded', vaiAbrir ? 'true' : 'false');
        });
    }

    const atualizarAlturaHeader = () => {
        if (!siteHeader) return;
        document.documentElement.style.setProperty('--site-header-height', `${siteHeader.offsetHeight}px`);
    };

    const fixarHeaderVisivel = () => {
        if (!siteHeader) return;
        siteHeader.classList.remove('is-hidden', 'is-tracking-top');
        siteHeader.style.transform = '';
        atualizarAlturaHeader();
    };
    window.ttFixHeaderOnPanelOpen = fixarHeaderVisivel;

    if (hamburgerBtn && menuNav && menuOverlay) {
        const abrirMenu = () => {
            window.dispatchEvent(new CustomEvent('app:close-side-cart'));
            window.dispatchEvent(new CustomEvent('app:close-search'));
            fixarHeaderVisivel();
            menuNav.classList.add('ativo');
            menuOverlay.classList.add('ativo');
            hamburgerBtn.classList.add('ativo');
            hamburgerBtn.setAttribute('aria-expanded', 'true');
            hamburgerBtn.setAttribute('aria-label', 'Fechar menu');
            document.body.classList.add('app-panel-open');
            if (window.ttScrollLock) window.ttScrollLock.lock('menu');
            else document.body.style.overflow = 'hidden';
        };

        const fecharMenu = () => {
            if (!menuNav.classList.contains('ativo')) return;
            menuNav.classList.remove('ativo');
            menuOverlay.classList.remove('ativo');
            hamburgerBtn.classList.remove('ativo');
            hamburgerBtn.setAttribute('aria-expanded', 'false');
            hamburgerBtn.setAttribute('aria-label', 'Abrir menu');
            if (categoriasMobileItem && categoriasMobileToggle) {
                categoriasMobileItem.classList.remove('aberto');
                categoriasMobileToggle.setAttribute('aria-expanded', 'false');
            }
            document.body.classList.remove('app-panel-open');
            if (window.ttScrollLock) window.ttScrollLock.unlock('menu');
            else document.body.style.overflow = '';
        };

        const alternarMenu = () => {
            if (menuNav.classList.contains('ativo')) {
                fecharMenu();
            } else {
                abrirMenu();
            }
        };

        window.addEventListener('app:close-main-nav', fecharMenu);
        window.fecharMainNav = fecharMenu;

        let resizeRaf = 0;
        const onResize = () => {
            if (resizeRaf) return;
            resizeRaf = requestAnimationFrame(() => {
                resizeRaf = 0;
                atualizarAlturaHeader();
            });
        };

        atualizarAlturaHeader();
        window.addEventListener('load', atualizarAlturaHeader, { once: true });
        window.addEventListener('resize', onResize, { passive: true });
        window.addEventListener('orientationchange', onResize, { passive: true });

        hamburgerBtn.addEventListener('click', alternarMenu);
        if (fecharMenuBtn) fecharMenuBtn.addEventListener('click', fecharMenu);
        menuOverlay.addEventListener('click', fecharMenu);
        menuNav.querySelectorAll('a').forEach((link) => link.addEventListener('click', fecharMenu));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') fecharMenu();
        });
    }

});
