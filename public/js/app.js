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

    // 4. Auto-dismiss amigável para alertas flash após 8 segundos
    const flashAlerts = document.querySelectorAll('.flash-messages-container .alert');
    flashAlerts.forEach(alert => {
        setTimeout(() => {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) {
                    bsAlert.close();
                }
            }
        }, 8000);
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
