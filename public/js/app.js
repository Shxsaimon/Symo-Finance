/**
 * Symo — Script Principal da Aplicação (Vanilla JS)
 * Gerencia interações de interface, responsividade, máscaras e modais.
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Inicialização de Tooltips do Bootstrap (quando existirem)
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));
    }

    // 2. Controle de alternância de visibilidade de senha
    const togglePassButtons = document.querySelectorAll('.btn-toggle-password');
    togglePassButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (input) {
                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                const icon = button.querySelector('i');
                if (icon) {
                    icon.classList.toggle('bi-eye', !isPassword);
                    icon.classList.toggle('bi-eye-slash', isPassword);
                }
            }
        });
    });

    // 3. Máscara de Moeda Brasileira (R$ 0,00) em campos monetários
    const moneyInputs = document.querySelectorAll('.money-mask');
    moneyInputs.forEach(input => {
        input.addEventListener('input', (e) => {
            let value = e.target.value.replace(/\D/g, '');
            if (value === '') {
                e.target.value = '';
                return;
            }
            value = (Number(value) / 100).toFixed(2) + '';
            value = value.replace('.', ',');
            value = value.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
            e.target.value = 'R$ ' + value;
        });
    });

    // 4. Sistema Global de Toasts Flutuantes (Topo Centralizado / Top Layer)
    const toastRegion = document.getElementById('symoToastRegion');
    const liveRegion = document.getElementById('symoLiveRegion');
    const supportsNativePopover = typeof HTMLElement !== 'undefined' && Object.hasOwn(HTMLElement.prototype, 'popover');

    const syncToastRegionVisibility = () => {
        if (!toastRegion) return;
        const hasToasts = toastRegion.querySelectorAll('.symo-toast').length > 0;
        if (hasToasts) {
            if (supportsNativePopover) {
                try {
                    if (!toastRegion.matches(':popover-open')) {
                        toastRegion.showPopover();
                    }
                } catch (e) {
                    toastRegion.classList.add('is-fallback-open');
                }
            } else {
                toastRegion.classList.add('is-fallback-open');
            }
        } else {
            if (supportsNativePopover) {
                try {
                    if (toastRegion.matches(':popover-open')) {
                        toastRegion.hidePopover();
                    }
                } catch (e) {}
            }
            toastRegion.classList.remove('is-fallback-open');
        }
    };

    const announceToast = (text) => {
        if (!text) return;
        if (typeof document.ariaNotify === 'function') {
            try {
                document.ariaNotify(text);
                return;
            } catch (e) {}
        }
        if (liveRegion) {
            liveRegion.textContent = '';
            requestAnimationFrame(() => {
                liveRegion.textContent = text;
            });
        }
    };

    const TOAST_ICONS = {
        success: 'bi-check-circle-fill',
        error: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-circle-fill',
        info: 'bi-info-circle-fill',
    };

    const showToast = (message, type = 'info', options = {}) => {
        if (!message || !toastRegion) return null;
        const normalizedType = TOAST_ICONS[type] ? type : 'info';
        const duration = typeof options.duration === 'number'
            ? options.duration
            : (normalizedType === 'error' ? 7500 : 5500);

        const toast = document.createElement('div');
        toast.className = `symo-toast symo-toast-${normalizedType}`;

        const iconWrap = document.createElement('div');
        iconWrap.className = 'symo-toast-icon';
        iconWrap.setAttribute('aria-hidden', 'true');
        const iconEl = document.createElement('i');
        iconEl.className = `bi ${TOAST_ICONS[normalizedType]}`;
        iconWrap.appendChild(iconEl);

        const content = document.createElement('div');
        content.className = 'symo-toast-content';
        content.textContent = String(message);

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'symo-toast-close';
        closeBtn.setAttribute('aria-label', 'Fechar notificação');
        closeBtn.innerHTML = '<i class="bi bi-x-lg" style="font-size: 0.8rem;" aria-hidden="true"></i>';

        toast.appendChild(iconWrap);
        toast.appendChild(content);
        toast.appendChild(closeBtn);

        let progressBar = null;
        if (duration > 0) {
            progressBar = document.createElement('div');
            progressBar.className = 'symo-toast-progress';
            progressBar.style.transform = 'scaleX(1)';
            toast.appendChild(progressBar);
        }

        const priorFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        let remaining = duration;
        let startTime = 0;
        let timerId = null;
        let isHovered = false;
        let isFocused = false;
        let dismissed = false;

        const removeToast = (wasManual = false) => {
            if (dismissed) return;
            dismissed = true;
            if (timerId) {
                clearTimeout(timerId);
                timerId = null;
            }

            const focusWasInside = toast.contains(document.activeElement);
            toast.classList.remove('is-visible');
            toast.classList.add('is-leaving');

            setTimeout(() => {
                const nextToast = toast.nextElementSibling || toast.previousElementSibling;
                toast.remove();
                syncToastRegionVisibility();

                if (wasManual && focusWasInside) {
                    const nextBtn = nextToast ? nextToast.querySelector('.symo-toast-close') : null;
                    if (nextBtn instanceof HTMLElement) {
                        nextBtn.focus();
                    } else if (priorFocus && document.contains(priorFocus)) {
                        priorFocus.focus();
                    }
                }
            }, 220);
        };

        const startTimer = () => {
            if (duration <= 0 || dismissed || isHovered || isFocused) return;
            startTime = performance.now();
            if (progressBar) {
                progressBar.style.transition = `transform ${remaining}ms linear`;
                requestAnimationFrame(() => {
                    if (!dismissed && !isHovered && !isFocused) {
                        progressBar.style.transform = 'scaleX(0)';
                    }
                });
            }
            timerId = setTimeout(() => removeToast(false), remaining);
        };

        const pauseTimer = () => {
            if (duration <= 0 || dismissed || !timerId) return;
            clearTimeout(timerId);
            timerId = null;
            const elapsed = performance.now() - startTime;
            remaining = Math.max(0, remaining - elapsed);
            if (progressBar) {
                const ratio = duration > 0 ? (remaining / duration) : 0;
                progressBar.style.transition = 'none';
                progressBar.style.transform = `scaleX(${ratio.toFixed(4)})`;
            }
        };

        toast.addEventListener('mouseenter', () => {
            isHovered = true;
            pauseTimer();
        });
        toast.addEventListener('mouseleave', () => {
            isHovered = false;
            startTimer();
        });
        toast.addEventListener('focusin', () => {
            isFocused = true;
            pauseTimer();
        });
        toast.addEventListener('focusout', (e) => {
            if (!toast.contains(e.relatedTarget)) {
                isFocused = false;
                startTimer();
            }
        });
        closeBtn.addEventListener('click', () => removeToast(true));

        toastRegion.appendChild(toast);
        syncToastRegionVisibility();
        announceToast(String(message));

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                toast.classList.add('is-visible');
                startTimer();
            });
        });

        return { close: () => removeToast(false) };
    };

    window.SymoToast = {
        show: showToast,
        success: (msg, opts) => showToast(msg, 'success', opts),
        error: (msg, opts) => showToast(msg, 'error', opts),
        warning: (msg, opts) => showToast(msg, 'warning', opts),
        info: (msg, opts) => showToast(msg, 'info', opts),
    };

    // Consome mensagens flash renderizadas pelo FlashHelper (painel + login/cadastro)
    document.querySelectorAll('[data-symo-flashes]').forEach((el) => {
        try {
            const items = JSON.parse(el.getAttribute('data-symo-flashes') || '[]');
            if (Array.isArray(items)) {
                items.forEach((item, idx) => {
                    if (item && item.message) {
                        setTimeout(() => showToast(item.message, item.type || 'info'), idx * 110);
                    }
                });
            }
        } catch (e) {}
        el.remove();
    });

    // 4.1. Modal Nativo Global de Confirmação (<dialog>) + Fallback Top-Layer
    const confirmDialog = document.getElementById('symoConfirmDialog');
    let supportsDisplayTransition;
    const canTransitionDisplay = () => {
        if (supportsDisplayTransition !== undefined) return supportsDisplayTransition;
        if (!window.CSS?.supports?.('transition-behavior', 'allow-discrete') || !document.body) {
            return false;
        }
        const probe = document.createElement('div');
        probe.style.cssText = 'transition: display 1s allow-discrete !important; display: block;';
        document.body.appendChild(probe);
        getComputedStyle(probe).display;
        probe.style.display = 'none';
        supportsDisplayTransition = getComputedStyle(probe).display === 'block';
        probe.remove();
        return supportsDisplayTransition;
    };

    const supportsTopLayerExit = () => window.CSS?.supports?.('overlay', 'auto') && canTransitionDisplay();

    const closeDialogSmoothly = async (dialogEl, returnVal = '') => {
        if (!dialogEl || !dialogEl.open) return;
        if (!supportsTopLayerExit()) {
            dialogEl.setAttribute('data-closing', '');
            const animations = typeof dialogEl.getAnimations === 'function'
                ? dialogEl.getAnimations({ subtree: true })
                : [];
            if (animations.length > 0) {
                await Promise.race([
                    Promise.allSettled(animations.map((a) => a.finished)),
                    new Promise((r) => setTimeout(r, 400)),
                ]);
            }
            if (!dialogEl.hasAttribute('data-closing')) return;
            dialogEl.removeAttribute('data-closing');
        }
        if (dialogEl.open) {
            dialogEl.close(returnVal);
        }
    };

    if (confirmDialog) {
        // Evita que FocusTrap/Esc de modais Bootstrap subjacentes interfiram no <dialog> Top Layer
        confirmDialog.addEventListener('focusin', (e) => e.stopPropagation());
        confirmDialog.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') e.stopPropagation();
        });

        // Fallback para clique fora em navegadores sem closedby (ex.: Safari)
        if (!('closedBy' in HTMLDialogElement.prototype)) {
            const isOutside = (e) => {
                const r = confirmDialog.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            let pressedOutside = false;
            confirmDialog.addEventListener('pointerdown', (e) => {
                pressedOutside = isOutside(e);
            });
            confirmDialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && isOutside(e)) {
                    closeDialogSmoothly(confirmDialog, 'cancel');
                }
            });
        }

        // Intercepta cancel (Esc) para animar saída em browsers sem overlay/allow-discrete
        confirmDialog.addEventListener('cancel', (e) => {
            if (!supportsTopLayerExit()) {
                e.preventDefault();
                closeDialogSmoothly(confirmDialog, 'cancel');
            }
        });

        const confirmForm = confirmDialog.querySelector('form[method="dialog"]');
        if (confirmForm) {
            confirmForm.addEventListener('submit', (e) => {
                if (!supportsTopLayerExit()) {
                    e.preventDefault();
                    const val = e.submitter ? e.submitter.value : 'cancel';
                    closeDialogSmoothly(confirmDialog, val);
                }
            });
        }
    }

    let confirmResolver = null;
    const CONFIRM_VARIANTS = {
        danger: {
            iconWrap: 'symo-confirm-icon-danger',
            icon: 'bi-exclamation-triangle-fill',
            btn: 'symo-confirm-btn-danger',
            defaultTitle: 'Confirmar exclusão',
            defaultBtn: 'Excluir',
        },
        warning: {
            iconWrap: 'symo-confirm-icon-warning',
            icon: 'bi-exclamation-circle-fill',
            btn: 'symo-confirm-btn-warning',
            defaultTitle: 'Confirmar ação',
            defaultBtn: 'Confirmar',
        },
        primary: {
            iconWrap: 'symo-confirm-icon-primary',
            icon: 'bi-question-circle-fill',
            btn: 'symo-confirm-btn-primary',
            defaultTitle: 'Confirmar ação',
            defaultBtn: 'Confirmar',
        },
    };

    const openSymoConfirm = (opts = {}) => {
        if (!confirmDialog || typeof confirmDialog.showModal !== 'function') {
            return Promise.resolve(false);
        }

        const variantKey = CONFIRM_VARIANTS[opts.variant] ? opts.variant : 'danger';
        const cfg = CONFIRM_VARIANTS[variantKey];

        const titleEl = document.getElementById('symoConfirmTitle');
        const msgEl = document.getElementById('symoConfirmMessage');
        const iconWrap = document.getElementById('symoConfirmIconWrap');
        const iconEl = document.getElementById('symoConfirmIcon');
        const cancelBtn = document.getElementById('symoConfirmCancelBtn');
        const okBtn = document.getElementById('symoConfirmOkBtn');

        if (titleEl) titleEl.textContent = opts.title || cfg.defaultTitle;
        if (msgEl) msgEl.textContent = opts.message || 'Deseja realmente prosseguir com esta ação?';
        if (cancelBtn) cancelBtn.textContent = opts.cancelText || 'Cancelar';
        if (okBtn) {
            okBtn.textContent = opts.confirmText || cfg.defaultBtn;
            okBtn.className = `symo-confirm-btn-ok ${cfg.btn}`;
        }
        if (iconWrap) iconWrap.className = `symo-confirm-icon ${cfg.iconWrap}`;
        if (iconEl) iconEl.className = `bi ${opts.icon || cfg.icon}`;

        if (confirmResolver) {
            confirmResolver(false);
            confirmResolver = null;
        }

        return new Promise((resolve) => {
            confirmResolver = resolve;
            confirmDialog.returnValue = '';

            const onClose = () => {
                confirmDialog.removeEventListener('close', onClose);
                const accepted = confirmDialog.returnValue === 'confirm';
                confirmDialog.returnValue = '';
                const fn = confirmResolver;
                confirmResolver = null;
                if (fn) fn(accepted);
            };

            confirmDialog.addEventListener('close', onClose);
            confirmDialog.showModal();
            if (cancelBtn) {
                cancelBtn.focus();
            }
        });
    };

    window.SymoConfirm = openSymoConfirm;

    // 4.2. Proteção Anti-Duplo Clique, Spinner de Loading e Confirmação Declarativa em Formulários
    const setFormLoadingState = (form, submitter) => {
        if (!form || form.dataset.symoSubmitting === '1') return;
        form.dataset.symoSubmitting = '1';

        // Preserva name/value do botão acionado antes de desabilitá-lo
        if (submitter && submitter.name) {
            const existingHidden = form.querySelector('input[data-symo-submitter-mirror="1"]');
            if (existingHidden) existingHidden.remove();
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitter.name;
            hidden.value = submitter.value || '';
            hidden.setAttribute('data-symo-submitter-mirror', '1');
            form.appendChild(hidden);
        }

        const buttons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
        const activeBtn = (submitter && (submitter.tagName === 'BUTTON' || submitter.tagName === 'INPUT'))
            ? submitter
            : buttons[0] || null;

        buttons.forEach((btn) => {
            btn.disabled = true;
        });

        if (activeBtn && activeBtn.tagName === 'BUTTON') {
            if (!activeBtn.dataset.symoOriginalHtml) {
                activeBtn.dataset.symoOriginalHtml = activeBtn.innerHTML;
            }
            const rect = activeBtn.getBoundingClientRect();
            if (rect.width > 0 && !activeBtn.classList.contains('symo-action-icon')) {
                activeBtn.style.minWidth = `${Math.ceil(rect.width)}px`;
            }
            activeBtn.classList.add('symo-btn-loading');

            const isIconOnly = activeBtn.classList.contains('symo-action-icon')
                || activeBtn.textContent.trim() === '';

            if (isIconOnly) {
                activeBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            } else {
                const label = activeBtn.getAttribute('data-loading-text') || activeBtn.textContent.trim();
                activeBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>${label.replace(/[<>&"']/g, (c) => ({ '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;', "'": '&#39;' }[c]))}</span>`;
            }
        }
    };

    const resetLoadingForms = () => {
        document.querySelectorAll('form[data-symo-submitting="1"]').forEach((form) => {
            delete form.dataset.symoSubmitting;
            delete form.dataset.symoConfirmed;
            form.querySelectorAll('input[data-symo-submitter-mirror="1"]').forEach((el) => el.remove());
            form.querySelectorAll('button, input[type="submit"]').forEach((btn) => {
                btn.disabled = false;
                btn.classList.remove('symo-btn-loading');
                if (btn.dataset.symoOriginalHtml) {
                    btn.innerHTML = btn.dataset.symoOriginalHtml;
                    delete btn.dataset.symoOriginalHtml;
                    btn.style.minWidth = '';
                }
            });
        });
    };

    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            resetLoadingForms();
        }
    });

    window.SymoLoading = {
        activate: setFormLoadingState,
        reset: resetLoadingForms,
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (event.defaultPrevented) return;

        // Bloqueia duplo clique se já estiver submetendo
        if (form.dataset.symoSubmitting === '1') {
            event.preventDefault();
            return;
        }

        const submitter = event.submitter || null;
        const confirmMsg = form.getAttribute('data-symo-confirm');

        // Intercepta formulários com confirmação declarativa via <dialog>
        if (confirmMsg && form.dataset.symoConfirmed !== '1') {
            event.preventDefault();
            openSymoConfirm({
                title: form.getAttribute('data-symo-confirm-title') || undefined,
                message: confirmMsg,
                confirmText: form.getAttribute('data-symo-confirm-btn') || undefined,
                variant: form.getAttribute('data-symo-confirm-variant') || 'danger',
            }).then((accepted) => {
                if (!accepted) return;
                form.dataset.symoConfirmed = '1';
                const method = (form.getAttribute('method') || 'get').toLowerCase();
                if (method === 'post' && !form.hasAttribute('data-no-loading') && form.target !== '_blank') {
                    setFormLoadingState(form, submitter);
                }
                HTMLFormElement.prototype.submit.call(form);
            });
            return;
        }

        // Ativa spinner e trava anti-duplo clique em formulários POST comuns
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'post' && !form.hasAttribute('data-no-loading') && form.target !== '_blank') {
            setFormLoadingState(form, submitter);
        }
    });

    // 5. Controle de visibilidade dinâmica da barra de rolagem (Auto-hide scrollbar)
    const activeScrollTimers = new WeakMap();
    let currentHoverTarget = null;
    let hoverTimer = null;

    const deactivateScrollbar = (element) => {
        if (!element || !element.classList) return;
        element.classList.remove('is-scrolling');
        const timer = activeScrollTimers.get(element);
        if (timer) {
            clearTimeout(timer);
            activeScrollTimers.delete(element);
        }
    };

    const activateScrollbar = (element, duration = 1200) => {
        if (!element || !element.classList) return;
        element.classList.add('is-scrolling');

        const existingTimer = activeScrollTimers.get(element);
        if (existingTimer) {
            clearTimeout(existingTimer);
        }

        const newTimer = setTimeout(() => {
            if (currentHoverTarget !== element) {
                element.classList.remove('is-scrolling');
                activeScrollTimers.delete(element);
            }
        }, duration);

        activeScrollTimers.set(element, newTimer);
    };

    // Ativa a scrollbar ao rolar a página ou container
    window.addEventListener('scroll', (event) => {
        const target = event.target === document ? document.documentElement : event.target;
        activateScrollbar(target, 1200);
    }, { capture: true, passive: true });

    // Ativa a scrollbar instantaneamente ao girar a roda do mouse
    window.addEventListener('wheel', (event) => {
        let el = event.target;
        while (el && el !== document) {
            if (el.scrollHeight > el.clientHeight || el.scrollWidth > el.clientWidth) {
                activateScrollbar(el, 1200);
                break;
            }
            el = el.parentElement;
        }
    }, { passive: true });

    // Localiza o ancestral rolável
    const findScrollableAncestor = (target) => {
        let el = target;
        while (el && el !== document) {
            if (el.scrollHeight > el.clientHeight) {
                return el;
            }
            el = el.parentElement;
        }
        return null;
    };

    // Monitora a posição do cursor: ativa apenas se o mouse repousar imóvel por pelo menos 1s (1000ms) na calha da barra
    document.addEventListener('mousemove', (event) => {
        const scrollable = findScrollableAncestor(event.target);
        let isDirectlyOverScrollbar = false;

        if (scrollable) {
            const rect = scrollable.getBoundingClientRect();
            // A calha ocupa a borda direita (últimos 12px)
            isDirectlyOverScrollbar = (
                event.clientX >= rect.right - 12 &&
                event.clientX <= rect.right &&
                event.clientY >= rect.top &&
                event.clientY <= rect.bottom
            );
        }

        if (isDirectlyOverScrollbar && scrollable) {
            currentHoverTarget = scrollable;

            // Se a barra já estiver ativada e o mouse estiver na calha, mantém sem reiniciar
            if (scrollable.classList.contains('is-scrolling')) {
                return;
            }

            // O mouse está se movendo na calha: reseta o temporizador de 1s
            // Qualquer movimento contínuo cancela o disparo; só ativa se o cursor parar imóvel por 1s
            if (hoverTimer) {
                clearTimeout(hoverTimer);
            }
            hoverTimer = setTimeout(() => {
                if (currentHoverTarget === scrollable) {
                    activateScrollbar(scrollable, 2500);
                }
                hoverTimer = null;
            }, 300); // 0.3 segundo (300ms) de repouso ininterrupto
        } else {
            // Saiu da calha da scrollbar: cancela timer pendente imediatamente
            if (hoverTimer) {
                clearTimeout(hoverTimer);
                hoverTimer = null;
            }
            if (currentHoverTarget) {
                const prev = currentHoverTarget;
                currentHoverTarget = null;
                activateScrollbar(prev, 150); // Inicia desvanecimento suave imediato
            }
        }
    }, { passive: true });

    // Cancela e esconde ao sair da janela
    document.addEventListener('mouseleave', () => {
        if (hoverTimer) {
            clearTimeout(hoverTimer);
            hoverTimer = null;
        }
        if (currentHoverTarget) {
            deactivateScrollbar(currentHoverTarget);
            currentHoverTarget = null;
        }
    });

    // 6. Gerenciador Global de Tema (Claro, Escuro e Automático)
    const THEME_KEY = 'symo_theme';
    const PENDING_SYNC_KEY = 'symo_theme_pending_sync';
    const VALID_THEMES = ['claro', 'escuro', 'sistema'];
    const mediaDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    const getSystemResolved = () => (mediaDark && mediaDark.matches ? 'dark' : 'light');

    const resolveTheme = (pref) => {
        if (pref === 'escuro') return 'dark';
        if (pref === 'claro') return 'light';
        return getSystemResolved();
    };

    const getCurrentPref = () => {
        const attr = document.documentElement.getAttribute('data-symo-theme');
        if (VALID_THEMES.includes(attr)) return attr;
        try {
            const stored = localStorage.getItem(THEME_KEY);
            if (VALID_THEMES.includes(stored)) return stored;
        } catch (e) {}
        return 'sistema';
    };

    const updateThemeControlsUI = (pref, resolved) => {
        // 6.1 Botões do seletor compacto no dropdown do usuário
        document.querySelectorAll('[data-symo-theme-choice]').forEach((btn) => {
            const isSelected = btn.getAttribute('data-symo-theme-choice') === pref;
            btn.classList.toggle('active', isSelected);
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        });

        // 6.2 Radios da tela /configuracoes
        document.querySelectorAll('input[name="tema"].symo-theme-option-input').forEach((radio) => {
            radio.checked = radio.value === pref;
        });

        // 6.3 Rótulo dinâmico do modo Automático (ex.: "Claro agora" / "Escuro agora")
        const autoStateEl = document.getElementById('symoAutoThemeState');
        if (autoStateEl) {
            autoStateEl.textContent = getSystemResolved() === 'dark' ? 'Escuro agora' : 'Claro agora';
        }

        // 6.4 Botão discreto de alternância na tela de login/cadastro
        const authBtn = document.getElementById('btnAuthThemeToggle');
        if (authBtn) {
            const isDark = resolved === 'dark';
            const icon = authBtn.querySelector('i');
            if (icon) {
                icon.className = isDark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
            }
            const nextLabel = isDark ? 'Alternar para tema claro' : 'Alternar para tema escuro';
            authBtn.setAttribute('aria-label', nextLabel);
            authBtn.setAttribute('title', nextLabel);
        }
    };

    const applyTheme = (pref, { persistLocal = true } = {}) => {
        const normalized = VALID_THEMES.includes(pref) ? pref : 'sistema';
        const resolved = resolveTheme(normalized);

        document.documentElement.setAttribute('data-bs-theme', resolved);
        document.documentElement.setAttribute('data-symo-theme', normalized);

        const metaScheme = document.querySelector('meta[name="color-scheme"]');
        if (metaScheme) {
            metaScheme.setAttribute('content', normalized === 'escuro' ? 'dark' : (normalized === 'claro' ? 'light' : 'light dark'));
        }

        if (persistLocal) {
            try {
                localStorage.setItem(THEME_KEY, normalized);
            } catch (e) {}
        }

        updateThemeControlsUI(normalized, resolved);
        window.dispatchEvent(new CustomEvent('symo:themechange', { detail: { pref: normalized, resolved } }));
    };

    const persistThemeToServer = async (pref) => {
        const isAuthenticated = document.querySelector('meta[name="symo-authenticated"]')?.getAttribute('content') === '1';
        if (!isAuthenticated) return;

        const baseUrl = document.querySelector('meta[name="symo-base-url"]')?.getAttribute('content') || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        if (!csrfToken) return;

        const body = new URLSearchParams();
        body.set('tema', pref);
        body.set('csrf_token', csrfToken);

        try {
            await fetch(`${baseUrl}/configuracoes/tema`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: body.toString(),
                credentials: 'same-origin',
            });
        } catch (e) {
            // Falha silenciosa de rede; o tema já permanece aplicado localmente
        }
    };

    // Inicializa estado visual dos controles conforme o tema já aplicado pelo script anti-FOUC no <head>
    const initialPref = getCurrentPref();
    updateThemeControlsUI(initialPref, resolveTheme(initialPref));

    // Se o usuário alterou o tema na tela de login/cadastro antes de autenticar,
    // sincroniza automaticamente essa escolha com configuracoes_usuario no servidor.
    const isAuthPageLoggedIn = document.querySelector('meta[name="symo-authenticated"]')?.getAttribute('content') === '1';
    if (isAuthPageLoggedIn) {
        try {
            if (localStorage.getItem(PENDING_SYNC_KEY) === '1') {
                const pendingPref = localStorage.getItem(THEME_KEY);
                localStorage.removeItem(PENDING_SYNC_KEY);
                if (pendingPref === 'claro' || pendingPref === 'escuro') {
                    applyTheme(pendingPref, { persistLocal: true });
                    persistThemeToServer(pendingPref);
                }
            }
        } catch (e) {}
    }

    // Clique nos botões do seletor compacto no dropdown do usuário
    document.querySelectorAll('[data-symo-theme-choice]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const chosen = btn.getAttribute('data-symo-theme-choice');
            if (!VALID_THEMES.includes(chosen)) return;
            try { localStorage.removeItem(PENDING_SYNC_KEY); } catch (err) {}
            applyTheme(chosen, { persistLocal: true });
            persistThemeToServer(chosen);
        });
    });

    // Pré-visualização imediata ao selecionar opção de tema em /configuracoes
    document.querySelectorAll('input[name="tema"].symo-theme-option-input').forEach((radio) => {
        radio.addEventListener('change', () => {
            if (radio.checked && VALID_THEMES.includes(radio.value)) {
                applyTheme(radio.value, { persistLocal: true });
            }
        });
    });

    // Botão discreto na tela de login/cadastro (alterna Claro <-> Escuro e marca para sincronizar ao logar)
    const authThemeBtn = document.getElementById('btnAuthThemeToggle');
    if (authThemeBtn) {
        authThemeBtn.addEventListener('click', () => {
            const currentlyDark = resolveTheme(getCurrentPref()) === 'dark';
            const nextPref = currentlyDark ? 'claro' : 'escuro';
            applyTheme(nextPref, { persistLocal: true });
            try {
                localStorage.setItem(PENDING_SYNC_KEY, '1');
            } catch (e) {}
        });
    }

    // Reage em tempo real quando o SO alterna Claro/Escuro e o usuário está no modo Automático
    if (mediaDark && typeof mediaDark.addEventListener === 'function') {
        mediaDark.addEventListener('change', () => {
            const pref = getCurrentPref();
            if (pref === 'sistema') {
                applyTheme('sistema', { persistLocal: false });
            } else {
                updateThemeControlsUI(pref, resolveTheme(pref));
            }
        });
    }

    // Sincroniza troca de tema entre abas abertas do Symo
    window.addEventListener('storage', (event) => {
        if (event.key === THEME_KEY && VALID_THEMES.includes(event.newValue)) {
            applyTheme(event.newValue, { persistLocal: false });
        }
    });

    // 7. Gerenciador de Sidebar Colapsável no Desktop (com persistência e tooltips no modo ícones)
    const SIDEBAR_KEY = 'symo_sidebar_collapsed';
    const sidebarDesktop = document.getElementById('sidebarDesktop');
    const sidebarToggleBtn = document.getElementById('btnSidebarToggle');

    if (sidebarDesktop && sidebarToggleBtn) {
        const sidebarTooltipLinks = sidebarDesktop.querySelectorAll('[data-sidebar-tooltip]');
        const desktopQuery = window.matchMedia ? window.matchMedia('(min-width: 992px)') : null;
        const activeTooltips = [];

        const disposeSidebarTooltips = () => {
            while (activeTooltips.length > 0) {
                const instance = activeTooltips.pop();
                try {
                    instance.dispose();
                } catch (e) {}
            }
            sidebarTooltipLinks.forEach((link) => {
                link.removeAttribute('title');
                link.removeAttribute('data-bs-original-title');
            });
        };

        const syncSidebarTooltips = (isCollapsed) => {
            disposeSidebarTooltips();
            const isDesktop = !desktopQuery || desktopQuery.matches;
            if (!isCollapsed || !isDesktop || typeof bootstrap === 'undefined' || !bootstrap.Tooltip) {
                return;
            }
            sidebarTooltipLinks.forEach((link) => {
                const label = link.getAttribute('data-sidebar-tooltip') || '';
                if (!label) return;
                const tooltip = new bootstrap.Tooltip(link, {
                    title: label,
                    placement: 'right',
                    trigger: 'hover focus',
                    container: 'body',
                });
                activeTooltips.push(tooltip);
            });
        };

        const applySidebarState = (collapsed, { persist = true, animate = false } = {}) => {
            if (animate) {
                document.documentElement.classList.add('symo-sidebar-animate');
            }
            if (collapsed) {
                document.documentElement.setAttribute('data-symo-sidebar', 'collapsed');
                sidebarToggleBtn.setAttribute('aria-expanded', 'false');
                sidebarToggleBtn.setAttribute('aria-label', 'Expandir menu lateral');
                sidebarToggleBtn.setAttribute('title', 'Expandir menu lateral');
            } else {
                document.documentElement.removeAttribute('data-symo-sidebar');
                sidebarToggleBtn.setAttribute('aria-expanded', 'true');
                sidebarToggleBtn.setAttribute('aria-label', 'Recolher menu lateral');
                sidebarToggleBtn.setAttribute('title', 'Recolher menu lateral');
            }

            if (persist) {
                try {
                    localStorage.setItem(SIDEBAR_KEY, collapsed ? '1' : '0');
                } catch (e) {}
            }

            syncSidebarTooltips(collapsed);
        };

        const isInitiallyCollapsed = document.documentElement.getAttribute('data-symo-sidebar') === 'collapsed';
        applySidebarState(isInitiallyCollapsed, { persist: false, animate: false });

        sidebarToggleBtn.addEventListener('click', () => {
            const currentlyCollapsed = document.documentElement.getAttribute('data-symo-sidebar') === 'collapsed';
            applySidebarState(!currentlyCollapsed, { persist: true, animate: true });
        });

        if (desktopQuery && typeof desktopQuery.addEventListener === 'function') {
            desktopQuery.addEventListener('change', () => {
                const collapsed = document.documentElement.getAttribute('data-symo-sidebar') === 'collapsed';
                syncSidebarTooltips(collapsed);
            });
        }

        window.addEventListener('storage', (event) => {
            if (event.key === SIDEBAR_KEY) {
                applySidebarState(event.newValue === '1', { persist: false, animate: true });
            }
        });
    }
});
