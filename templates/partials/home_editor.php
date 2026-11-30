<?php
if (empty($isGlobalEditMode)) {
    return;
}
?>
    <div id="modalEditorHome" class="qe-modal footer-editor-modal" role="dialog" aria-modal="true">
        <div class="qe-card">
            <?php echo ui_close_button(['class' => 'qe-close', 'onclick' => 'fecharEditorHome()']); ?>
            <?php ob_start(); ?>
                <input type="hidden" id="home-edit-chave">
                <div id="home-edit-text-fields">
                    <div class="form-group">
                        <label>Conteúdo</label>
                        <?php echo ui_textarea('', '', ['id' => 'home-edit-conteudo', 'rows' => 4, 'class' => 'admin-textarea']); ?>
                    </div>
                </div>

                <div id="home-edit-image-fields" style="display: none;">
                    <div class="header-logo-preview home-hero-upload-preview" id="home-hero-preview-container">
                    </div>
                    <div class="form-group">
                        <label class="custom-file-upload home-hero-upload-dropzone">
                            <input type="file" id="home-edit-imagem" accept="image/jpeg,image/png,image/webp,image/avif" style="display: none;">
                            <svg class="home-hero-upload-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            <div class="home-hero-upload-title">Clique para escolher a nova imagem</div>
                            <div class="home-hero-upload-hint">Formatos suportados: JPG, PNG, WebP, AVIF. Max: 5MB</div>
                        </label>
                    </div>
                </div>

                <div class="form-footer-actions">
                    <?php
                    echo ui_button('Cancelar', ['onclick' => 'fecharEditorHome()']);
                    echo ui_button('Guardar Alterações', ['variant' => 'primary', 'class' => 'add-btn', 'onclick' => 'guardarAlteracaoHome()']);
                    ?>
                </div>
            <?php
            echo ui_card(ob_get_clean(), [
                'variant'     => 'form',
                'style'       => 'border:0; box-shadow:none; margin:0;',
                'header_html' => '<div class="card-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4L18.5 2.5z"></path></svg></div><h3>Editar Texto Inicial</h3>',
            ]);
            ?>
        </div>
    </div>

    <div id="modalEditorCategoriaHome" class="qe-modal footer-editor-modal" role="dialog" aria-modal="true">
        <div class="qe-card">
            <?php echo ui_close_button(['class' => 'qe-close', 'onclick' => 'fecharEditorCategoriaHome()']); ?>
            <?php ob_start(); ?>
                <input type="hidden" id="home-category-edit-id">
                <div class="form-group">
                    <label>Nome da categoria</label>
                    <?php echo ui_input('', ['id' => 'home-category-edit-nome', 'class' => 'admin-input-style', 'maxlength' => '80']); ?>
                </div>
                <div class="form-footer-actions">
                    <?php
                    echo ui_button('Cancelar', ['onclick' => 'fecharEditorCategoriaHome()']);
                    echo ui_button('Guardar Alterações', ['variant' => 'primary', 'class' => 'add-btn', 'onclick' => 'guardarCategoriaHome()']);
                    ?>
                </div>
            <?php
            echo ui_card(ob_get_clean(), [
                'variant'     => 'form',
                'style'       => 'border:0; box-shadow:none; margin:0;',
                'header_html' => '<div class="card-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4L18.5 2.5z"></path></svg></div><h3>Editar Categoria</h3>',
            ]);
            ?>
        </div>
    </div>

    <script>
        let currentHomeElement = null;
        let currentHomeCategoryTitle = null;

        document.addEventListener('click', (e) => {
            const editable = e.target.closest('.home-editable');
            if (editable && editable.classList.contains('inline-editavel')) return; // edição inline trata disto (sem modal)
            if (editable) {
                const rect = editable.getBoundingClientRect();
                const clickX = e.clientX - rect.left;
                const clickY = e.clientY - rect.top;

                // O ícone está em posições diferentes no Hero vs outros elementos
                const isHeroBg = editable.classList.contains('hero-section');
                const hitAreaSize = isHeroBg ? 60 : 35; // Hero icon está a 30px da borda, outros a -10px
                
                if (clickX >= rect.width - hitAreaSize && clickY <= hitAreaSize) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    currentHomeElement = editable;
                    const chave = editable.dataset.chave;
                    document.getElementById('home-edit-chave').value = chave;

                    if (chave === 'home_hero_bg') {
                        document.getElementById('home-edit-text-fields').style.display = 'none';
                        document.getElementById('home-edit-image-fields').style.display = 'block';
                        document.getElementById('home-edit-imagem').value = '';
                        
                        // Preview da imagem atual
                        const bgElement = editable.querySelector('.hero-bg') || editable;
                        const currentBg = window.getComputedStyle(bgElement).backgroundImage;
                        document.getElementById('home-hero-preview-container').style.backgroundImage = currentBg;
                    } else {
                        document.getElementById('home-edit-text-fields').style.display = 'block';
                        document.getElementById('home-edit-image-fields').style.display = 'none';
                        document.getElementById('home-edit-conteudo').value = editable.innerText.trim();
                    }

                    document.querySelectorAll('.home-editable.editing-current, .header-editable.editing-current, .footer-editable.editing-current').forEach(el => el.classList.remove('editing-current'));
                    editable.classList.add('editing-current');

                    document.getElementById('modalEditorHome').classList.add('active');
                    document.getElementById('modalEditorHome').style.display = 'flex';
                }
            }
        });

        function fecharEditorHome() {
            const modal = document.getElementById('modalEditorHome');
            if (modal) {
                modal.classList.remove('active');
                modal.style.display = 'none';
            }
            document.querySelectorAll('.home-editable.editing-current').forEach(el => el.classList.remove('editing-current'));
            currentHomeElement = null;
        }

        function fecharEditorCategoriaHome() {
            const modal = document.getElementById('modalEditorCategoriaHome');
            if (modal) {
                modal.classList.remove('active');
                modal.style.display = 'none';
            }
            document.querySelectorAll('.category-name-editable.editing-current').forEach(el => el.classList.remove('editing-current'));
            currentHomeCategoryTitle = null;
        }

        async function guardarCategoriaHome() {
            const id = parseInt(document.getElementById('home-category-edit-id').value, 10);
            const nome = document.getElementById('home-category-edit-nome').value.trim();
            const btn = document.querySelector('#modalEditorCategoriaHome .add-btn');
            const origHTML = btn.innerHTML;

            if (!nome) {
                if (typeof mostrarPopup === 'function') mostrarPopup('O nome não pode estar vazio.', 'erro');
                return;
            }

            btn.innerHTML = 'A Guardar...';
            btn.disabled = true;

            try {
                const data = await homeAjaxCat({ acao: 'editar', id, nome });
                if (data.sucesso) {
                    currentHomeCategoryTitle?.querySelector('h3') && (currentHomeCategoryTitle.querySelector('h3').textContent = nome);
                    fecharEditorCategoriaHome();
                    if (typeof mostrarPopup === 'function') mostrarPopup('Categoria atualizada.', 'sucesso');
                } else if (typeof mostrarPopup === 'function') {
                    mostrarPopup(data.mensagem || 'Erro ao atualizar categoria.', 'erro');
                }
            } catch (err) {
                if (typeof mostrarPopup === 'function') mostrarPopup('Erro de ligação.', 'erro');
            } finally {
                btn.innerHTML = origHTML;
                btn.disabled = false;
            }
        }

        async function guardarAlteracaoHome() {
            const chave = document.getElementById('home-edit-chave').value;
            const csrf_token = '<?php echo $_SESSION['csrf_token'] ?? ''; ?>';
            const btn = document.querySelector('#modalEditorHome .add-btn');
            const origHTML = btn.innerHTML;

            btn.innerHTML = 'A Guardar...';
            btn.disabled = true;

            try {
                let response;
                if (chave === 'home_hero_bg') {
                    const input = document.getElementById('home-edit-imagem');
                    if (!input.files || !input.files[0]) {
                        fecharEditorHome();
                        btn.innerHTML = origHTML;
                        btn.disabled = false;
                        return;
                    }

                    const formData = new FormData();
                    formData.append('chave', 'home_hero_bg');
                    formData.append('csrf_token', csrf_token);
                    formData.append('imagem', input.files[0]);

                    response = await fetch('/admin/ajax_save_home.php', { method: 'POST', body: formData });
                } else {
                    const conteudo = document.getElementById('home-edit-conteudo').value.trim();
                    response = await fetch('/admin/ajax_save_home.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ chave, conteudo, csrf_token })
                    });
                }

                const data = await response.json();

                if (data.sucesso) {
                    if (currentHomeElement) {
                        if (chave === 'home_hero_bg') {
                            const bg = currentHomeElement.querySelector('.hero-bg') || currentHomeElement;
                            bg.style.backgroundImage = `url('${data.url}?v=${Date.now()}')`;
                        } else {
                            currentHomeElement.innerText = document.getElementById('home-edit-conteudo').value.trim();
                        }
                    }
                    fecharEditorHome();
                    if(typeof mostrarPopup === 'function') mostrarPopup(data.mensagem, 'sucesso');
                } else {
                    if(typeof mostrarPopup === 'function') mostrarPopup(data.mensagem, 'erro');
                }
            } catch (err) {
                if(typeof mostrarPopup === 'function') mostrarPopup('Erro de comunicação.', 'erro');
            } finally {
                btn.innerHTML = origHTML;
                btn.disabled = false;
            }
        }

        // Preview de imagem ao selecionar ficheiro
        document.getElementById('home-edit-imagem')?.addEventListener('change', function(e) {
            const file = e.target.files && e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    document.getElementById('home-hero-preview-container').style.backgroundImage = `url('${ev.target.result}')`;
                };
                reader.readAsDataURL(file);
            }
        });

        const homeBentoGrid = document.getElementById('home-bento-grid');
        const homeLayoutSelector = document.getElementById('home-layout-selector');
        const homeBentoDesktop = window.matchMedia('(min-width: 993px)');
        let homeBentoSortable = null;
        let homeActivePicker = null;
        let homeBentoInitRetry = null;
        let homeSavedLayouts = <?php echo json_encode($saved_layouts ?: (object)[]); ?>;

        const homeBentoVariants = <?php echo json_encode($bento_variants); ?>;

        function homeAjaxCat(dados) {
            return fetch('/admin/ajax_categoria.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...dados, csrf_token: '<?php echo $_SESSION['csrf_token'] ?? ''; ?>' })
            }).then(r => r.json());
        }

        function homeBuildBentoClasses(n) {
            if (n === 1) return { cls: 'count-1', cards: [''] };
            if (n === 2) return { cls: 'count-2', cards: ['', ''] };
            if (n === 3) return { cls: 'count-3', cards: ['', '', ''] };
            if (n >= 4 && n <= 8) {
                const variant = parseInt(homeSavedLayouts[n] || 1, 10);
                const variants = homeBentoVariants[n] || homeBentoVariants[String(n)] || [];
                return {
                    cls: 'count-' + n,
                    cards: variants[variant - 1] || variants[0] || Array(n).fill('')
                };
            }
            return { cls: 'count-many', cards: Array(n).fill('') };
        }

        function homeUpdateLayoutSelector(n) {
            if (!homeLayoutSelector) return;
            const editbar = document.getElementById('home-bento-editbar');
            if (n >= 4 && n <= 8 && homeBentoDesktop.matches) {
                if (editbar) editbar.style.display = 'flex';
                homeLayoutSelector.style.display = 'flex';
                const variant = parseInt(homeSavedLayouts[n] || 1, 10);
                homeLayoutSelector.querySelectorAll('.layout-btn').forEach(btn => {
                    btn.classList.toggle('active', parseInt(btn.dataset.variant, 10) === variant);
                });
            } else {
                if (editbar) editbar.style.display = 'none';
                homeLayoutSelector.style.display = 'none';
            }
        }

        function homeApplyBentoClasses() {
            if (!homeBentoGrid) return;
            const cards = Array.from(homeBentoGrid.querySelectorAll('.category-card'));
            const layout = homeBuildBentoClasses(cards.length);
            homeBentoGrid.classList.remove('count-1', 'count-2', 'count-3', 'count-4', 'count-5', 'count-6', 'count-7', 'count-8', 'count-many');
            homeBentoGrid.classList.add(layout.cls);
            cards.forEach((card, i) => {
                card.classList.remove('large', 'wide');
                if (layout.cards[i]) card.classList.add(layout.cards[i]);
            });
            homeUpdateLayoutSelector(cards.length);
        }

        function homeSaveLayout(variant) {
            const count = homeBentoGrid ? homeBentoGrid.querySelectorAll('.category-card').length : 0;
            if (count < 4 || count > 8) return;

            homeSavedLayouts[count] = variant;
            homeApplyBentoClasses();

            const fd = new FormData();
            fd.append('home_bento_layouts', JSON.stringify(homeSavedLayouts));
            fd.append('csrf_token', '<?php echo $_SESSION['csrf_token'] ?? ''; ?>');

            fetch('/admin/ajax_salvar_layouts.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (typeof mostrarPopup === 'function') {
                        mostrarPopup(data.sucesso ? 'Layout atualizado.' : (data.mensagem || 'Erro ao guardar layout.'), data.sucesso ? 'sucesso' : 'erro');
                    }
                })
                .catch(() => {
                    if (typeof mostrarPopup === 'function') mostrarPopup('Erro de ligação.', 'erro');
                });
        }

        homeLayoutSelector?.querySelectorAll('.layout-btn').forEach(btn => {
            btn.addEventListener('click', () => homeSaveLayout(parseInt(btn.dataset.variant, 10)));
        });

        function homeInitBentoEditor() {
            if (!homeBentoGrid) return false;
            homeApplyBentoClasses();
            if (!homeBentoDesktop.matches) return false;
            if (typeof Sortable === 'undefined') return false;
            if (homeBentoSortable) return true;

            homeBentoSortable = Sortable.create(homeBentoGrid, {
                animation: 150,
                ghostClass: 'preview-sortable-ghost',
                filter: '.btn-edit-framing, .category-name-editable, .focal-picker-overlay',
                preventOnFilter: true,
                onStart: () => homeCloseFocalPicker(),
                onChange: homeApplyBentoClasses,
                onEnd: () => {
                    const ids = Array.from(homeBentoGrid.querySelectorAll('.category-card')).map(card => parseInt(card.dataset.catId, 10));
                    homeApplyBentoClasses();
                    homeAjaxCat({ acao: 'reordenar', ids })
                        .then(data => {
                            if (typeof mostrarPopup === 'function') {
                                mostrarPopup(data.sucesso ? 'Ordem das categorias guardada.' : (data.mensagem || 'Erro ao guardar ordem.'), data.sucesso ? 'sucesso' : 'erro');
                            }
                        })
                        .catch(() => {
                            if (typeof mostrarPopup === 'function') mostrarPopup('Erro de ligação.', 'erro');
                        });
                }
            });
            return true;
        }

        function homeQueueBentoEditorInit() {
            if (!homeBentoGrid) return;
            homeApplyBentoClasses();
            if (!homeBentoDesktop.matches || homeInitBentoEditor() || homeBentoInitRetry) return;

            let attempts = 0;
            const retryInit = () => {
                homeBentoInitRetry = null;
                if (!homeBentoGrid || !homeBentoDesktop.matches || homeInitBentoEditor()) return;
                attempts += 1;
                if (attempts < 20) {
                    homeBentoInitRetry = window.setTimeout(retryInit, 150);
                }
            };

            if (document.readyState === 'complete') {
                retryInit();
            } else {
                window.addEventListener('load', retryInit, { once: true });
            }
        }

        function homeDestroyBentoEditorOnMobile() {
            if (homeBentoDesktop.matches) {
                homeQueueBentoEditorInit();
                return;
            }
            homeCloseFocalPicker();
            if (homeBentoInitRetry) {
                window.clearTimeout(homeBentoInitRetry);
                homeBentoInitRetry = null;
            }
            if (homeBentoSortable) {
                homeBentoSortable.destroy();
                homeBentoSortable = null;
            }
            homeUpdateLayoutSelector(0);
        }

        function homeOpenFocalPicker(card) {
            if (!homeBentoDesktop.matches) return;
            homeCloseFocalPicker();

            const img = card.querySelector('img');
            if (!img) {
                if (typeof mostrarPopup === 'function') mostrarPopup('Adiciona primeiro uma foto de capa a esta categoria.', 'info');
                return;
            }

            const catId = parseInt(card.dataset.catId, 10);
            const originalPos = card.dataset.pos || img.style.objectPosition || '50% 50%';
            const originalZoom = parseFloat(card.dataset.zoom || '1') || 1;
            const parts = originalPos.split(' ');
            let curX = parseFloat(parts[0]) || 50;
            let curY = parseFloat(parts[1]) || 50;
            let curZoom = originalZoom;

            const overlay = document.createElement('div');
            overlay.className = 'focal-picker-overlay';
            overlay.innerHTML = `
                <div class="focal-label">Arrasta para enquadrar · Roda p/ Zoom</div>
                <div class="focal-crosshair" style="left:${curX}%;top:${curY}%;">
                    <div class="focal-dot"></div>
                </div>`;

            const controls = document.createElement('div');
            controls.className = 'focal-controls-global';
            controls.innerHTML = `
                <div class="zoom-control">
                    <input type="range" class="zoom-slider" min="1" max="3" step="0.01" value="${curZoom}">
                    <span class="zoom-val">${curZoom.toFixed(2)}x</span>
                </div>
                <div class="focal-btns">
                    <button type="button" class="ui-btn ui-btn--sm focal-btn-cancel">Cancelar</button>
                    <button type="button" class="ui-btn ui-btn--primary ui-btn--sm focal-btn-save">Guardar</button>
                </div>`;

            card.appendChild(overlay);
            document.body.appendChild(controls);
            card.classList.add('focal-adjusting');
            homeActivePicker = { card, overlay, controls };
            if (homeBentoSortable) homeBentoSortable.option('disabled', true);

            const crosshair = overlay.querySelector('.focal-crosshair');
            const slider = controls.querySelector('.zoom-slider');
            const zoomVal = controls.querySelector('.zoom-val');
            let rafId = null;

            function applyState(fromSlider = false) {
                if (rafId) cancelAnimationFrame(rafId);
                rafId = requestAnimationFrame(() => {
                    crosshair.style.left = curX + '%';
                    crosshair.style.top = curY + '%';
                    img.style.objectPosition = `${curX}% ${curY}%`;
                    img.style.transform = `scale(${curZoom})`;
                    if (!fromSlider) slider.value = curZoom;
                    zoomVal.textContent = curZoom.toFixed(2) + 'x';
                });
            }

            function getXY(e) {
                const rect = overlay.getBoundingClientRect();
                return {
                    x: Math.max(0, Math.min(100, Math.round(((e.clientX - rect.left) / rect.width) * 100))),
                    y: Math.max(0, Math.min(100, Math.round(((e.clientY - rect.top) / rect.height) * 100)))
                };
            }

            slider.addEventListener('input', e => {
                curZoom = parseFloat(e.target.value);
                applyState(true);
            });

            const handleWheel = e => {
                e.preventDefault();
                curZoom = Math.max(1, Math.min(3, curZoom + (e.deltaY > 0 ? -0.1 : 0.1)));
                applyState();
            };
            overlay.addEventListener('wheel', handleWheel, { passive: false });
            controls.addEventListener('wheel', handleWheel, { passive: false });
            overlay.addEventListener('contextmenu', e => {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
                isDragging = false;
            });

            let isDragging = false;
            let activePointerId = null;
            const startDrag = e => {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
                if (e.button !== 0 && e.buttons !== 1) {
                    isDragging = false;
                    return;
                }
                isDragging = true;
                activePointerId = e.pointerId ?? null;
                if (activePointerId !== null && overlay.setPointerCapture) {
                    try { overlay.setPointerCapture(activePointerId); } catch (err) {}
                }
                const xy = getXY(e);
                curX = xy.x;
                curY = xy.y;
                applyState();
            };
            overlay.addEventListener('pointerdown', startDrag, true);
            overlay.addEventListener('auxclick', e => {
                e.preventDefault();
                e.stopPropagation();
                if (e.stopImmediatePropagation) e.stopImmediatePropagation();
                isDragging = false;
            }, true);

            const onMove = e => {
                if (!isDragging) return;
                if (activePointerId !== null && e.pointerId !== undefined && e.pointerId !== activePointerId) return;
                if (e.buttons !== undefined && (e.buttons & 1) !== 1) {
                    isDragging = false;
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                const xy = getXY(e);
                curX = xy.x;
                curY = xy.y;
                applyState();
            };
            const onUp = e => {
                if (activePointerId !== null && e?.pointerId !== undefined && e.pointerId !== activePointerId) return;
                isDragging = false;
                activePointerId = null;
            };
            const onKey = e => {
                if (e.key === 'Escape') {
                    img.style.objectPosition = originalPos;
                    img.style.transform = `scale(${originalZoom})`;
                    homeCloseFocalPicker();
                }
            };

            document.addEventListener('pointermove', onMove, { passive: false });
            document.addEventListener('pointerup', onUp);
            document.addEventListener('pointercancel', onUp);
            document.addEventListener('keydown', onKey);

            overlay._cleanup = () => {
                document.removeEventListener('pointermove', onMove);
                document.removeEventListener('pointerup', onUp);
                document.removeEventListener('pointercancel', onUp);
                document.removeEventListener('keydown', onKey);
            };

            controls.querySelector('.focal-btn-cancel').addEventListener('click', () => {
                img.style.objectPosition = originalPos;
                img.style.transform = `scale(${originalZoom})`;
                homeCloseFocalPicker();
            });

            controls.querySelector('.focal-btn-save').addEventListener('click', () => {
                const posicao = `${curX}% ${curY}%`;
                card.dataset.pos = posicao;
                card.dataset.zoom = curZoom;
                homeAjaxCat({ acao: 'set_posicao', id: catId, posicao, zoom: curZoom, device: 'desktop' })
                    .then(data => {
                        if (typeof mostrarPopup === 'function') {
                            mostrarPopup(data.sucesso ? 'Enquadramento e zoom guardados.' : (data.mensagem || 'Erro ao guardar enquadramento.'), data.sucesso ? 'sucesso' : 'erro');
                        }
                    })
                    .catch(() => {
                        if (typeof mostrarPopup === 'function') mostrarPopup('Erro de ligação.', 'erro');
                    });
                homeCloseFocalPicker();
            });
        }

        function homeCloseFocalPicker() {
            if (!homeActivePicker) return;
            const { card, overlay, controls } = homeActivePicker;
            card?.classList.remove('focal-adjusting');
            if (overlay?._cleanup) overlay._cleanup();
            overlay?.remove();
            controls?.remove();
            homeActivePicker = null;
            if (homeBentoSortable) homeBentoSortable.option('disabled', false);
        }

        homeBentoGrid?.addEventListener('click', e => {
            const btn = e.target.closest('.btn-edit-framing');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();
            homeOpenFocalPicker(btn.closest('.category-card'));
        });

        homeBentoGrid?.addEventListener('click', e => {
            const editable = e.target.closest('.category-name-editable');
            if (!editable || !homeBentoDesktop.matches) return;

            const rect = editable.getBoundingClientRect();
            const clickX = e.clientX - rect.left;
            const clickY = e.clientY - rect.top;
            if (clickX < rect.width - 36 || clickY > 36) return;

            e.preventDefault();
            e.stopPropagation();
            abrirEditorCategoriaHome(editable);
        });

        function abrirEditorCategoriaHome(editable) {
            currentHomeCategoryTitle = editable;
            document.querySelectorAll('.category-name-editable.editing-current').forEach(el => el.classList.remove('editing-current'));
            editable.classList.add('editing-current');

            document.getElementById('home-category-edit-id').value = editable.dataset.catId;
            document.getElementById('home-category-edit-nome').value = editable.querySelector('h3')?.textContent.trim() || '';
            const modal = document.getElementById('modalEditorCategoriaHome');
            modal.classList.add('active');
            modal.style.display = 'flex';
            setTimeout(() => document.getElementById('home-category-edit-nome').focus(), 50);
        }

        homeQueueBentoEditorInit();
        homeBentoDesktop.addEventListener?.('change', homeDestroyBentoEditorOnMobile);
    </script>
