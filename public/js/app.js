/**
 * Symo — Script Principal da Aplicação (Vanilla JS)
 * Gerencia interações de interface, responsividade, máscaras, validação e modais.
 */
(() => {
    // 0. Módulo Global de Máscaras (Moeda + Datas DD/MM/AAAA) e Validação Visual Inline (Etapa 21.5)
    // Inicializado sincronamente no fim do <body> para que window.SymoForms já exista antes do DOMContentLoaded das views.
    const nativeInputValueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
    const nativeInputDisabledDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'disabled');
    const nativeInputRequiredDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'required');

    // 3.1. Utilitários de Moeda Brasileira (R$ 0,00)
    const parseMoneyValue = (raw) => {
        if (raw === null || raw === undefined) return null;
        const str = String(raw).trim();
        if (str === '') return null;
        const isNegative = str.includes('-');
        let cleaned = str.replace(/[^\d,\.]/g, '');
        if (cleaned === '') return null;

        if (cleaned.includes(',') && cleaned.includes('.')) {
            cleaned = cleaned.replace(/\./g, '').replace(',', '.');
        } else if (cleaned.includes(',')) {
            cleaned = cleaned.replace(',', '.');
        }
        const num = Number(cleaned);
        if (!Number.isFinite(num)) return null;
        return isNegative ? -Math.abs(num) : num;
    };

    const formatMoneyFromNumber = (num, allowNegative = false) => {
        if (num === null || num === undefined || !Number.isFinite(num)) return '';
        const neg = allowNegative && num < 0;
        const abs = Math.abs(num);
        const fixed = abs.toFixed(2).replace('.', ',');
        const parts = fixed.split(',');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return `${neg ? '-' : ''}R$ ${parts[0]},${parts[1]}`;
    };

    const formatMoneyTyping = (raw, allowNegative = false) => {
        const str = String(raw || '');
        const hasPlus = str.includes('+');
        const isNegative = allowNegative && !hasPlus && str.includes('-');
        let digits = str.replace(/\D/g, '');
        if (digits === '') {
            return isNegative ? '-' : '';
        }
        // Limita a 15 dígitos (até trilhões com centavos) para manter precisão segura
        if (digits.length > 15) {
            digits = digits.slice(0, 15);
        }
        const cents = Number(digits) / 100;
        return formatMoneyFromNumber(isNegative ? -cents : cents, allowNegative);
    };

    const initMoneyMask = (input) => {
        if (!(input instanceof HTMLInputElement) || input.dataset.symoMoneyInit === '1') return;
        input.dataset.symoMoneyInit = '1';

        const syncMoneyAttrs = () => {
            const allowNeg = input.getAttribute('data-money-allow-negative') === '1';
            input.setAttribute('inputmode', allowNeg ? 'text' : 'numeric');
            if (!input.hasAttribute('autocomplete')) {
                input.setAttribute('autocomplete', 'off');
            }
        };
        syncMoneyAttrs();

        // Normaliza valor inicial caso já venha preenchido (ex.: "150,00" ou "1000.00")
        if (input.value.trim() !== '') {
            const parsed = parseMoneyValue(input.value);
            if (parsed !== null) {
                const allowNeg = input.getAttribute('data-money-allow-negative') === '1';
                input.value = formatMoneyFromNumber(parsed, allowNeg);
            }
        }

        input.addEventListener('keydown', (e) => {
            const allowNeg = input.getAttribute('data-money-allow-negative') === '1';
            if (!allowNeg) return;
            if (e.key === '-') {
                e.preventDefault();
                const parsed = parseMoneyValue(input.value);
                if (parsed === null || parsed === 0) {
                    input.value = '-';
                } else {
                    input.value = formatMoneyFromNumber(-Math.abs(parsed), true);
                }
                input.dispatchEvent(new Event('input', { bubbles: true }));
            } else if (e.key === '+') {
                e.preventDefault();
                const parsed = parseMoneyValue(input.value);
                if (parsed !== null) {
                    input.value = formatMoneyFromNumber(Math.abs(parsed), true);
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        });

        input.addEventListener('paste', (e) => {
            const text = (e.clipboardData || window.clipboardData)?.getData('text');
            if (!text) return;
            const parsed = parseMoneyValue(text);
            if (parsed !== null) {
                e.preventDefault();
                const allowNeg = input.getAttribute('data-money-allow-negative') === '1';
                input.value = formatMoneyFromNumber(parsed, allowNeg);
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });

        input.addEventListener('input', () => {
            const allowNeg = input.getAttribute('data-money-allow-negative') === '1';
            const formatted = formatMoneyTyping(input.value, allowNeg);
            if (input.value !== formatted) {
                input.value = formatted;
            }
        });
    };

        // (initAll inicializa os campos .money-mask abaixo)

    // 3.2. Campo de Data Mascarado (DD/MM/AAAA) + Botão de Calendário Nativo (envio YYYY-MM-DD)
    const isoToBrDate = (iso) => {
        if (!iso) return '';
        const match = String(iso).trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!match) return '';
        return `${match[3]}/${match[2]}/${match[1]}`;
    };

    const parseBrDate = (br) => {
        const match = String(br || '').trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
        if (!match) return null;
        const day = Number(match[1]);
        const month = Number(match[2]);
        const year = Number(match[3]);
        if (year < 1900 || year > 2100 || month < 1 || month > 12 || day < 1 || day > 31) {
            return null;
        }
        const dt = new Date(year, month - 1, day);
        if (dt.getFullYear() !== year || dt.getMonth() !== month - 1 || dt.getDate() !== day) {
            return null;
        }
        return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    };

    const formatBrDateDigits = (digits) => {
        const clean = digits.slice(0, 8);
        if (clean.length <= 2) return clean;
        if (clean.length <= 4) return `${clean.slice(0, 2)}/${clean.slice(2)}`;
        return `${clean.slice(0, 2)}/${clean.slice(2, 4)}/${clean.slice(4)}`;
    };

    const maskBrDateWithCursor = (raw, cursorPos) => {
        const str = String(raw || '');
        // Suporte a colagem direta em formato ISO (YYYY-MM-DD)
        const isoMatch = str.trim().match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (isoMatch) {
            const converted = `${isoMatch[3]}/${isoMatch[2]}/${isoMatch[1]}`;
            return { value: converted, cursor: converted.length };
        }

        // Atalho ergonômico: digitar "/" após 1 dígito de dia ou mês completa zero à esquerda (ex.: "5/" -> "05/")
        if (/^\d\/$/.test(str)) {
            const v = `0${str[0]}/`;
            return { value: v, cursor: v.length };
        }
        if (/^\d{2}\/\d\/$/.test(str)) {
            const v = `${str.slice(0, 3)}0${str[3]}/`;
            return { value: v, cursor: v.length };
        }

        const safeCursor = typeof cursorPos === 'number' ? cursorPos : str.length;
        const digitsBeforeCursor = str.slice(0, safeCursor).replace(/\D/g, '').length;
        const allDigits = str.replace(/\D/g, '').slice(0, 8);
        const formatted = formatBrDateDigits(allDigits);

        let newCursor = 0;
        let seenDigits = 0;
        while (newCursor < formatted.length && seenDigits < digitsBeforeCursor) {
            if (/\d/.test(formatted[newCursor])) {
                seenDigits += 1;
            }
            newCursor += 1;
        }
        return { value: formatted, cursor: newCursor };
    };

    let autoDateIdCounter = 0;

    const enhanceDateInput = (nativeInput) => {
        if (!(nativeInput instanceof HTMLInputElement)) return;
        if (nativeInput.type !== 'date' || nativeInput.dataset.symoDateEnhanced === '1') return;
        if (nativeInput.hasAttribute('data-no-date-mask')) return;

        nativeInput.dataset.symoDateEnhanced = '1';
        nativeInput.dataset.symoDateNative = '1';

        const origId = nativeInput.id || `symo_date_${++autoDateIdCounter}`;
        const displayId = `${origId}__display`;
        const isSmall = nativeInput.classList.contains('form-control-sm') || nativeInput.classList.contains('form-select-sm');
        const wasRequired = nativeInput.required;
        const wasDisabled = nativeInput.disabled;
        const wasReadOnly = nativeInput.readOnly;

        const wrapper = document.createElement('div');
        wrapper.className = `symo-date-field${isSmall ? ' symo-date-field-sm' : ''}`;

        const displayInput = document.createElement('input');
        displayInput.type = 'text';
        displayInput.id = displayId;
        displayInput.className = `form-control symo-date-display tabular-nums${isSmall ? ' form-control-sm' : ''}`;
        displayInput.inputMode = 'numeric';
        displayInput.maxLength = 10;
        displayInput.placeholder = 'DD/MM/AAAA';
        displayInput.autocomplete = 'off';
        displayInput.required = wasRequired;
        displayInput.disabled = wasDisabled;
        displayInput.readOnly = wasReadOnly;
        displayInput.value = isoToBrDate(nativeInput.value);
        displayInput.dataset.symoInitialDisplay = displayInput.value;

        // Transfere atributos de mensagem/validação para o campo visível
        ['data-msg-required', 'data-msg-date', 'data-date-min-ref', 'data-date-max-ref', 'aria-label'].forEach((attr) => {
            if (nativeInput.hasAttribute(attr)) {
                displayInput.setAttribute(attr, nativeInput.getAttribute(attr) || '');
            }
        });

        // Remove required do input nativo oculto para impedir "invalid form control is not focusable"
        nativeInput.removeAttribute('required');

        // Associa o <label for="origId"> ao campo visível DD/MM/AAAA
        if (nativeInput.id) {
            const label = document.querySelector(`label[for="${CSS.escape(nativeInput.id)}"]`);
            if (label) {
                label.setAttribute('for', displayId);
            }
        }

        const pickerBtn = document.createElement('button');
        pickerBtn.type = 'button';
        pickerBtn.className = 'symo-date-picker-btn';
        pickerBtn.setAttribute('aria-label', 'Abrir calendário');
        pickerBtn.setAttribute('title', 'Selecionar no calendário');
        pickerBtn.disabled = wasDisabled || wasReadOnly;
        pickerBtn.innerHTML = '<i class="bi bi-calendar3" aria-hidden="true"></i>';

        nativeInput.parentNode.insertBefore(wrapper, nativeInput);
        wrapper.appendChild(displayInput);
        wrapper.appendChild(pickerBtn);
        wrapper.appendChild(nativeInput);

        nativeInput.classList.add('symo-date-native');
        nativeInput.setAttribute('tabindex', '-1');
        nativeInput.setAttribute('aria-hidden', 'true');

        displayInput._symoNativeDate = nativeInput;
        nativeInput._symoDateDisplay = displayInput;
        nativeInput._symoDatePickerBtn = pickerBtn;

        let internalSync = false;

        const setNativeRawValue = (isoVal) => {
            if (nativeInputValueDesc && nativeInputValueDesc.set) {
                nativeInputValueDesc.set.call(nativeInput, isoVal);
            }
        };

        const getNativeRawValue = () => (nativeInputValueDesc && nativeInputValueDesc.get
            ? nativeInputValueDesc.get.call(nativeInput)
            : '');

        // Intercepta atribuições programáticas (ex.: edit_data.value = '2026-10-05', .disabled = true)
        if (nativeInputValueDesc && nativeInputValueDesc.configurable) {
            Object.defineProperty(nativeInput, 'value', {
                configurable: true,
                get() {
                    return getNativeRawValue();
                },
                set(newVal) {
                    const str = newVal == null ? '' : String(newVal);
                    const normalizedIso = /^\d{2}\/\d{2}\/\d{4}$/.test(str) ? (parseBrDate(str) || '') : str.slice(0, 10);
                    setNativeRawValue(normalizedIso);
                    if (!internalSync) {
                        displayInput.value = isoToBrDate(normalizedIso);
                        if (typeof clearFieldError === 'function') {
                            clearFieldError(displayInput);
                        }
                    }
                },
            });
        }

        if (nativeInputDisabledDesc && nativeInputDisabledDesc.configurable) {
            Object.defineProperty(nativeInput, 'disabled', {
                configurable: true,
                get() {
                    return nativeInputDisabledDesc.get.call(nativeInput);
                },
                set(flag) {
                    const disabled = Boolean(flag);
                    nativeInputDisabledDesc.set.call(nativeInput, disabled);
                    displayInput.disabled = disabled;
                    pickerBtn.disabled = disabled || displayInput.readOnly;
                    if (disabled && typeof clearFieldError === 'function') {
                        clearFieldError(displayInput);
                    }
                },
            });
        }

        if (nativeInputRequiredDesc && nativeInputRequiredDesc.configurable) {
            Object.defineProperty(nativeInput, 'required', {
                configurable: true,
                get() {
                    return displayInput.required;
                },
                set(flag) {
                    displayInput.required = Boolean(flag);
                },
            });
        }

        // Digitação e máscara fluida no display DD/MM/AAAA
        displayInput.addEventListener('input', () => {
            const { value: masked, cursor } = maskBrDateWithCursor(displayInput.value, displayInput.selectionStart);
            if (displayInput.value !== masked) {
                displayInput.value = masked;
                try {
                    displayInput.setSelectionRange(cursor, cursor);
                } catch (e) {}
            }

            const prevIso = getNativeRawValue();
            let nextIso = '';
            if (masked.length === 10) {
                nextIso = parseBrDate(masked) || '';
            }

            if (prevIso !== nextIso && (nextIso !== '' || masked === '')) {
                internalSync = true;
                setNativeRawValue(nextIso);
                internalSync = false;
                nativeInput.dispatchEvent(new Event('change', { bubbles: true }));
            } else if (masked.length > 0 && masked.length < 10 && prevIso !== '') {
                internalSync = true;
                setNativeRawValue('');
                internalSync = false;
            }
        });

        displayInput.addEventListener('paste', (e) => {
            const text = (e.clipboardData || window.clipboardData)?.getData('text');
            if (!text) return;
            const trimmed = text.trim();
            const isoConverted = isoToBrDate(trimmed);
            if (isoConverted) {
                e.preventDefault();
                displayInput.value = isoConverted;
                displayInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });

        // Seleção pelo calendário nativo
        nativeInput.addEventListener('change', () => {
            if (internalSync) return;
            const iso = getNativeRawValue();
            displayInput.value = isoToBrDate(iso);
            if (typeof validateSingleField === 'function') {
                validateSingleField(displayInput, { announce: false });
            }
        });

        pickerBtn.addEventListener('click', () => {
            if (displayInput.disabled || displayInput.readOnly) return;
            if (typeof nativeInput.showPicker === 'function') {
                try {
                    nativeInput.showPicker();
                    return;
                } catch (e) {}
            }
            nativeInput.focus();
            nativeInput.click();
        });
    };

        // (initAll inicializa os campos input[type="date"] abaixo)

    // 3.3. Motor Global de Validação Visual Inline (Pós-interação + Submit + Acessibilidade)
    const EMAIL_STRICT_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    const fieldDirtyMap = new WeakMap();
    const formAttemptedSet = new WeakSet();
    const customFormValidators = new WeakMap();
    let formErrorAnnounceTimer = null;

    const isFieldVisibleAndActive = (el) => {
        if (!el || el.disabled || el.readOnly) return false;
        if (el.type === 'hidden' || el.dataset?.symoDateNative === '1') return false;
        if (!el.matches('input, select, textarea')) return false;
        // Campos file ocultos estilizados (ex.: anexar imagens do feedback) só são validados via change/submit dedicado
        if (el.type === 'file' && el.classList.contains('d-none')) return false;
        return el.getClientRects().length > 0;
    };

    const resolveVisualField = (el) => {
        if (el && el._symoDateDisplay) return el._symoDateDisplay;
        return el;
    };

    const getErrorInsertionAnchor = (el) => {
        const dateWrap = el.closest('.symo-date-field');
        if (dateWrap) return dateWrap;
        const inputGroup = el.closest('.input-group');
        if (inputGroup) return inputGroup;
        const parent = el.parentElement;
        if (parent && parent.querySelector(':scope > .auth-toggle-pass')) {
            return parent;
        }
        return el;
    };

    const getOrCreateErrorEl = (el) => {
        const anchor = getErrorInsertionAnchor(el);
        const existing = anchor.nextElementSibling;
        if (existing && existing.classList.contains('symo-field-error') && existing.dataset.forField === (el.id || el.name || '')) {
            return existing;
        }

        const errorEl = document.createElement('div');
        errorEl.className = 'symo-field-error';
        const baseId = el.id || el.name || `field_${Math.random().toString(36).slice(2, 8)}`;
        errorEl.id = `${baseId}__symo_error`;
        errorEl.dataset.forField = el.id || el.name || '';
        anchor.insertAdjacentElement('afterend', errorEl);
        return errorEl;
    };

    const syncErrorDescribedBy = (el, errorId, shown) => {
        const ids = (el.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter((id) => id && id !== errorId);
        if (shown && errorId) {
            ids.push(errorId);
        }
        if (ids.length > 0) {
            el.setAttribute('aria-describedby', ids.join(' '));
        } else {
            el.removeAttribute('aria-describedby');
        }
    };

    const clearFieldError = (targetEl) => {
        const el = resolveVisualField(targetEl);
        if (!el || !el.classList) return;
        el.classList.remove('symo-is-invalid');
        el.setAttribute('aria-invalid', 'false');

        const anchor = getErrorInsertionAnchor(el);
        if (anchor !== el) {
            anchor.classList.remove('symo-is-invalid');
        }
        const sibling = anchor.nextElementSibling;
        if (sibling && sibling.classList.contains('symo-field-error')) {
            syncErrorDescribedBy(el, sibling.id, false);
            sibling.remove();
        }
    };

    const setFieldError = (targetEl, message, { announce = false } = {}) => {
        const el = resolveVisualField(targetEl);
        if (!el || !el.classList) return;
        if (!message) {
            clearFieldError(el);
            return;
        }

        el.classList.add('symo-is-invalid');
        el.setAttribute('aria-invalid', 'true');

        const anchor = getErrorInsertionAnchor(el);
        if (anchor !== el) {
            anchor.classList.add('symo-is-invalid');
        }

        const errorEl = getOrCreateErrorEl(el);
        errorEl.innerHTML = '';
        const icon = document.createElement('i');
        icon.className = 'bi bi-exclamation-circle-fill';
        icon.setAttribute('aria-hidden', 'true');
        const textSpan = document.createElement('span');
        textSpan.textContent = String(message);
        errorEl.appendChild(icon);
        errorEl.appendChild(textSpan);

        syncErrorDescribedBy(el, errorEl.id, true);

        if (announce) {
            clearTimeout(formErrorAnnounceTimer);
            const labelEl = el.id ? document.querySelector(`label[for="${CSS.escape(el.id)}"]`) : null;
            const prefix = labelEl ? `${labelEl.textContent.replace('*', '').trim()}: ` : '';
            const fullText = prefix + message;
            formErrorAnnounceTimer = setTimeout(() => {
                if (typeof document.ariaNotify === 'function') {
                    try {
                        document.ariaNotify(fullText);
                        return;
                    } catch (e) {}
                }
                const liveEl = document.getElementById('symoLiveRegion');
                if (liveEl) {
                    liveEl.textContent = '';
                    requestAnimationFrame(() => {
                        liveEl.textContent = fullText;
                    });
                }
            }, 400);
        }
    };

    const getFieldValidationMessage = (el) => {
        if (!el) return '';
        const rawVal = el.value ?? '';
        const trimmed = typeof rawVal === 'string' ? rawVal.trim() : '';

        // 1. Campo de data mascarado DD/MM/AAAA
        if (el.classList.contains('symo-date-display')) {
            if (trimmed === '') {
                if (el.required) {
                    return el.getAttribute('data-msg-required') || 'Informe a data.';
                }
                return '';
            }
            const iso = parseBrDate(trimmed);
            if (!iso) {
                return el.getAttribute('data-msg-date') || 'Informe uma data válida no formato DD/MM/AAAA.';
            }
            const minRefSelector = el.getAttribute('data-date-min-ref');
            if (minRefSelector) {
                const minRefEl = document.querySelector(minRefSelector);
                const minIso = minRefEl ? minRefEl.value : '';
                if (minIso && iso < minIso) {
                    return 'A data final não pode ser anterior à data inicial.';
                }
            }
            return '';
        }

        // 2. Campo monetário (.money-mask)
        if (el.classList.contains('money-mask')) {
            const allowNeg = el.getAttribute('data-money-allow-negative') === '1';
            const allowZero = el.getAttribute('data-money-allow-zero') === '1';
            const nonZero = el.getAttribute('data-money-non-zero') === '1';
            const num = parseMoneyValue(trimmed);

            if (num === null) {
                if (el.required) {
                    return el.getAttribute('data-msg-required') || 'Informe o valor.';
                }
                return '';
            }
            if (nonZero && num === 0) {
                return 'Informe um valor diferente de R$ 0,00.';
            }
            if (!allowNeg && num < 0) {
                return 'O valor não pode ser negativo.';
            }
            if (!allowNeg && !allowZero && el.required && num <= 0) {
                return 'Informe um valor maior que R$ 0,00.';
            }
            return '';
        }

        // 3. Upload de arquivo (tamanho máximo e quantidade máxima)
        if (el.type === 'file' && el.files && el.files.length > 0) {
            const maxFiles = Number(el.getAttribute('data-max-files') || 0);
            if (maxFiles > 0 && el.files.length > maxFiles) {
                return `Selecione no máximo ${maxFiles} arquivos.`;
            }
            const maxSize = Number(el.getAttribute('data-max-file-size') || 0);
            if (maxSize > 0) {
                for (const file of el.files) {
                    if (file.size > maxSize) {
                        const mb = (maxSize / (1024 * 1024)).toFixed(0);
                        return `O arquivo "${file.name}" excede o limite de ${mb} MB.`;
                    }
                }
            }
        }

        // 4. Restrições HTML5 nativas com mensagens amigáveis em pt-BR
        if (el.required) {
            if (el.type === 'checkbox' || el.type === 'radio') {
                if (!el.checked) {
                    return el.getAttribute('data-msg-required') || 'Selecione esta opção para continuar.';
                }
            } else if (trimmed === '') {
                if (el.getAttribute('data-msg-required')) {
                    return el.getAttribute('data-msg-required');
                }
                if (el.tagName === 'SELECT') return 'Selecione uma opção.';
                if (el.type === 'email') return 'Informe um endereço de e-mail.';
                if (el.type === 'password') return 'Informe a senha.';
                return 'Preencha este campo obrigatório.';
            }
        }

        if (trimmed !== '') {
            if (el.type === 'email' && (el.validity.typeMismatch || !EMAIL_STRICT_RE.test(trimmed))) {
                return 'Informe um e-mail válido (ex.: nome@dominio.com).';
            }
            if (el.minLength > 0 && trimmed.length < el.minLength) {
                return `Digite pelo menos ${el.minLength} caracteres.`;
            }
            if (el.maxLength > 0 && trimmed.length > el.maxLength) {
                return `Use no máximo ${el.maxLength} caracteres.`;
            }
            if (el.type === 'number') {
                const n = Number(trimmed);
                const hasMin = el.min !== '';
                const hasMax = el.max !== '';
                if (!Number.isFinite(n)) {
                    return 'Informe um número válido.';
                }
                if ((hasMin && n < Number(el.min)) || (hasMax && n > Number(el.max))) {
                    if (hasMin && hasMax) {
                        return `Informe um número entre ${el.min} e ${el.max}.`;
                    }
                    if (hasMin) return `O valor mínimo permitido é ${el.min}.`;
                    return `O valor máximo permitido é ${el.max}.`;
                }
            }
            if (el.validity && el.validity.patternMismatch) {
                return el.getAttribute('data-msg-pattern')
                    || el.getAttribute('title')
                    || 'O formato informado não é válido.';
            }
        }

        // 5. Regras relacionais declarativas
        const matchSelector = el.getAttribute('data-match');
        if (matchSelector) {
            const matchTarget = document.querySelector(matchSelector);
            if (matchTarget && (trimmed !== '' || el.required) && rawVal !== matchTarget.value) {
                return el.getAttribute('data-msg-match') || 'Os valores informados não conferem.';
            }
        }

        const notEqualSelector = el.getAttribute('data-not-equal');
        if (notEqualSelector && trimmed !== '') {
            const other = document.querySelector(notEqualSelector);
            if (other && other.value !== '' && rawVal === other.value) {
                return el.getAttribute('data-msg-not-equal') || 'Selecione uma opção diferente.';
            }
        }

        return '';
    };

    const validateSingleField = (targetEl, { announce = false } = {}) => {
        const el = resolveVisualField(targetEl);
        if (!el || !isFieldVisibleAndActive(el)) {
            if (el) clearFieldError(el);
            return true;
        }
        const msg = getFieldValidationMessage(el);
        if (msg) {
            setFieldError(el, msg, { announce });
            return false;
        }
        clearFieldError(el);
        return true;
    };

    const clearFormErrors = (form) => {
        if (!(form instanceof HTMLFormElement)) return;
        formAttemptedSet.delete(form);
        form.querySelectorAll('input, select, textarea').forEach((el) => {
            fieldDirtyMap.delete(el);
            clearFieldError(el);
        });
    };

    const shouldManageFormValidation = (form) => {
        if (!(form instanceof HTMLFormElement)) return false;
        if (form.method && form.method.toLowerCase() === 'dialog') return false;
        if (form.hasAttribute('data-no-validate')) return false;
        if (form.hasAttribute('data-symo-validate')) return true;
        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method !== 'post') return false;
        return Boolean(form.querySelector('input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea'));
    };

    const validateForm = (form) => {
        if (!shouldManageFormValidation(form)) return true;
        formAttemptedSet.add(form);

        let firstInvalid = null;
        const fields = Array.from(form.querySelectorAll('input, select, textarea'));
        fields.forEach((el) => {
            if (!isFieldVisibleAndActive(el)) {
                clearFieldError(el);
                return;
            }
            const ok = validateSingleField(el, { announce: false });
            if (!ok && !firstInvalid) {
                firstInvalid = el;
            }
        });

        // Executa validadores customizados registrados na view (ex.: saldo de transferência, troca condicional de senha)
        const validators = customFormValidators.get(form) || [];
        validators.forEach((validatorFn) => {
            try {
                const invalidEl = validatorFn(form);
                if (invalidEl && !firstInvalid) {
                    firstInvalid = resolveVisualField(invalidEl);
                }
            } catch (e) {}
        });

        if (firstInvalid) {
            try {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } catch (e) {}
            firstInvalid.focus();
            return false;
        }
        return true;
    };

    // Inicializa máscaras, campos de data e novalidate/aria-invalid de forma idempotente
    const initAll = (root = document) => {
        root.querySelectorAll('.money-mask').forEach(initMoneyMask);
        root.querySelectorAll('input[type="date"]').forEach(enhanceDateInput);
        root.querySelectorAll('form').forEach((form) => {
            if (!shouldManageFormValidation(form)) return;
            form.setAttribute('novalidate', 'novalidate');
            form.querySelectorAll('input, select, textarea').forEach((el) => {
                if (el.type !== 'hidden' && el.dataset?.symoDateNative !== '1' && !el.hasAttribute('aria-invalid')) {
                    el.setAttribute('aria-invalid', 'false');
                }
            });
        });
    };

    initAll(document);

    // Validação não intrusiva: limpa erro durante a digitação; valida ao sair (se editado) ou após tentativa de submit
    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!(el instanceof HTMLElement) || !el.matches('input, select, textarea')) return;
        const form = el.closest('form');
        if (!form || !shouldManageFormValidation(form)) return;

        fieldDirtyMap.set(el, true);
        if (el.classList.contains('symo-is-invalid')) {
            validateSingleField(el, { announce: false });
        }

        // Revalida campos dependentes (ex.: confirmar senha quando a senha principal muda)
        if (el.id) {
            form.querySelectorAll(`[data-match="#${CSS.escape(el.id)}"]`).forEach((dep) => {
                if (dep.classList.contains('symo-is-invalid') || fieldDirtyMap.get(dep)) {
                    validateSingleField(dep, { announce: false });
                }
            });
        }
    });

    document.addEventListener('blur', (e) => {
        const el = e.target;
        if (!(el instanceof HTMLElement) || !el.matches('input, select, textarea')) return;
        const form = el.closest('form');
        if (!form || !shouldManageFormValidation(form)) return;

        if (fieldDirtyMap.get(el) || formAttemptedSet.has(form)) {
            validateSingleField(el, { announce: true });
        }
    }, true);

    document.addEventListener('change', (e) => {
        const el = e.target;
        if (!(el instanceof HTMLElement) || !el.matches('input, select, textarea')) return;
        const form = el.closest('form');
        if (!form || !shouldManageFormValidation(form)) return;

        if (el.dataset?.symoDateNative === '1') {
            if (el._symoDateDisplay && (fieldDirtyMap.get(el._symoDateDisplay) || formAttemptedSet.has(form))) {
                validateSingleField(el._symoDateDisplay, { announce: false });
            }
            if (el.id) {
                form.querySelectorAll(`[data-date-min-ref="#${CSS.escape(el.id)}"]`).forEach((dep) => {
                    if (dep.classList.contains('symo-is-invalid') || dep.value.trim() !== '') {
                        validateSingleField(dep, { announce: false });
                    }
                });
            }
            return;
        }

        fieldDirtyMap.set(el, true);
        if (el.tagName === 'SELECT' || el.type === 'file' || el.type === 'checkbox' || el.type === 'radio' || el.classList.contains('symo-is-invalid')) {
            validateSingleField(el, { announce: true });
        }

        if (el.id) {
            form.querySelectorAll(`[data-not-equal="#${CSS.escape(el.id)}"]`).forEach((dep) => {
                if (dep.classList.contains('symo-is-invalid') || dep.value !== '') {
                    validateSingleField(dep, { announce: false });
                }
            });
        }
    }, true);

    document.addEventListener('reset', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        setTimeout(() => {
            form.querySelectorAll('input[data-symo-date-native="1"]').forEach((nativeEl) => {
                if (nativeEl._symoDateDisplay) {
                    nativeEl._symoDateDisplay.value = isoToBrDate(nativeEl.value);
                }
            });
            clearFormErrors(form);
        }, 0);
    }, true);

    // Ao fechar qualquer modal Bootstrap, limpa os erros inline de seus formulários
    document.addEventListener('hidden.bs.modal', (e) => {
        const modal = e.target;
        if (modal instanceof HTMLElement) {
            modal.querySelectorAll('form').forEach(clearFormErrors);
        }
    });

    window.SymoForms = {
        parseMoney: parseMoneyValue,
        formatMoney: formatMoneyFromNumber,
        parseBrDate,
        isoToBrDate,
        initMoneyMask,
        enhanceDateInput,
        initAll,
        shouldManageForm: shouldManageFormValidation,
        validateField: validateSingleField,
        validateForm,
        setFieldError,
        clearFieldError,
        clearFormErrors,
        registerValidator: (form, fn) => {
            if (!(form instanceof HTMLFormElement) || typeof fn !== 'function') return;
            const list = customFormValidators.get(form) || [];
            list.push(fn);
            customFormValidators.set(form, list);
        },
    };
})();

document.addEventListener('DOMContentLoaded', () => {
    window.SymoForms?.initAll(document);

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

    // 4.1b. Modal Nativo Global de Seleção de Mês/Ano (<dialog>, Etapa 21.6)
    const monthPickerDialog = document.getElementById('symoMonthPickerDialog');
    if (monthPickerDialog) {
        const pickerTitleEl = document.getElementById('symoMonthPickerTitle');
        const pickerYearLabel = document.getElementById('symoMonthPickerYearLabel');
        const pickerPrevYearBtn = document.getElementById('symoMonthPickerPrevYear');
        const pickerNextYearBtn = document.getElementById('symoMonthPickerNextYear');
        const pickerCloseBtn = document.getElementById('symoMonthPickerCloseBtn');
        const pickerCancelBtn = document.getElementById('symoMonthPickerCancelBtn');
        const pickerTodayBtn = document.getElementById('symoMonthPickerTodayBtn');
        const pickerCells = Array.from(monthPickerDialog.querySelectorAll('[data-picker-month]'));

        const MIN_PICKER_YEAR = 2000;
        const MAX_PICKER_YEAR = 2100;

        let pickerState = {
            selectedMonth: 1,
            selectedYear: new Date().getFullYear(),
            viewYear: new Date().getFullYear(),
            urlBase: '',
            urlExtra: '',
            onSelect: null,
        };

        const renderMonthPicker = () => {
            const now = new Date();
            const nowMonth = now.getMonth() + 1;
            const nowYear = now.getFullYear();

            if (pickerYearLabel) {
                pickerYearLabel.textContent = String(pickerState.viewYear);
            }
            if (pickerPrevYearBtn) {
                pickerPrevYearBtn.disabled = pickerState.viewYear <= MIN_PICKER_YEAR;
            }
            if (pickerNextYearBtn) {
                pickerNextYearBtn.disabled = pickerState.viewYear >= MAX_PICKER_YEAR;
            }

            pickerCells.forEach((btn) => {
                const m = Number(btn.getAttribute('data-picker-month'));
                const isSelected = (m === pickerState.selectedMonth && pickerState.viewYear === pickerState.selectedYear);
                const isToday = (m === nowMonth && pickerState.viewYear === nowYear);
                btn.classList.toggle('is-selected', isSelected);
                btn.classList.toggle('is-today', isToday);
                btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            });
        };

        const navigateToSelectedPeriod = (month, year) => {
            if (typeof pickerState.onSelect === 'function') {
                const cb = pickerState.onSelect;
                closeDialogSmoothly(monthPickerDialog, 'select');
                cb(month, year);
                return;
            }

            const base = pickerState.urlBase || window.location.pathname;
            try {
                const target = new URL(base, window.location.origin);
                // Garante estritamente navegação interna na mesma origem
                if (target.origin !== window.location.origin) {
                    closeDialogSmoothly(monthPickerDialog, 'cancel');
                    return;
                }
                const params = new URLSearchParams(target.search);
                if (pickerState.urlExtra) {
                    const extraParams = new URLSearchParams(pickerState.urlExtra.replace(/^[?&]+/, ''));
                    extraParams.forEach((val, key) => {
                        if (key !== 'mes' && key !== 'ano') {
                            params.set(key, val);
                        }
                    });
                }
                params.set('mes', String(month));
                params.set('ano', String(year));
                target.search = params.toString();
                closeDialogSmoothly(monthPickerDialog, 'select');
                window.location.assign(target.pathname + target.search + target.hash);
            } catch (e) {
                closeDialogSmoothly(monthPickerDialog, 'cancel');
            }
        };

        const openMonthPicker = (opts = {}) => {
            if (typeof monthPickerDialog.showModal !== 'function') return;
            const now = new Date();
            const m = Math.max(1, Math.min(12, Number(opts.month) || (now.getMonth() + 1)));
            const y = Math.max(MIN_PICKER_YEAR, Math.min(MAX_PICKER_YEAR, Number(opts.year) || now.getFullYear()));

            pickerState = {
                selectedMonth: m,
                selectedYear: y,
                viewYear: y,
                urlBase: typeof opts.urlBase === 'string' ? opts.urlBase : window.location.pathname,
                urlExtra: typeof opts.urlExtra === 'string' ? opts.urlExtra : '',
                onSelect: typeof opts.onSelect === 'function' ? opts.onSelect : null,
            };

            if (pickerTitleEl) {
                pickerTitleEl.textContent = opts.title || 'Selecionar período';
            }

            renderMonthPicker();
            monthPickerDialog.returnValue = '';
            monthPickerDialog.showModal();

            const activeCell = pickerCells.find((btn) => Number(btn.getAttribute('data-picker-month')) === m);
            if (activeCell) {
                activeCell.focus();
            }
        };

        // Isolamento de foco/Esc perante modais Bootstrap
        monthPickerDialog.addEventListener('focusin', (e) => e.stopPropagation());
        monthPickerDialog.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') e.stopPropagation();
        });

        // Fallback de clique fora (light-dismiss) para navegadores sem closedby (ex.: Safari)
        if (!('closedBy' in HTMLDialogElement.prototype)) {
            const isOutsidePicker = (e) => {
                const r = monthPickerDialog.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            let pressedOutsidePicker = false;
            monthPickerDialog.addEventListener('pointerdown', (e) => {
                pressedOutsidePicker = isOutsidePicker(e);
            });
            monthPickerDialog.addEventListener('pointerup', (e) => {
                if (pressedOutsidePicker && isOutsidePicker(e)) {
                    closeDialogSmoothly(monthPickerDialog, 'cancel');
                }
            });
        }

        monthPickerDialog.addEventListener('cancel', (e) => {
            if (!supportsTopLayerExit()) {
                e.preventDefault();
                closeDialogSmoothly(monthPickerDialog, 'cancel');
            }
        });

        monthPickerDialog.addEventListener('close', () => {
            monthPickerDialog.returnValue = '';
        });

        pickerPrevYearBtn?.addEventListener('click', () => {
            if (pickerState.viewYear > MIN_PICKER_YEAR) {
                pickerState.viewYear -= 1;
                renderMonthPicker();
            }
        });

        pickerNextYearBtn?.addEventListener('click', () => {
            if (pickerState.viewYear < MAX_PICKER_YEAR) {
                pickerState.viewYear += 1;
                renderMonthPicker();
            }
        });

        pickerCells.forEach((btn) => {
            btn.addEventListener('click', () => {
                const chosenMonth = Number(btn.getAttribute('data-picker-month'));
                if (chosenMonth >= 1 && chosenMonth <= 12) {
                    navigateToSelectedPeriod(chosenMonth, pickerState.viewYear);
                }
            });
        });

        pickerTodayBtn?.addEventListener('click', () => {
            const now = new Date();
            navigateToSelectedPeriod(now.getMonth() + 1, now.getFullYear());
        });

        pickerCloseBtn?.addEventListener('click', () => closeDialogSmoothly(monthPickerDialog, 'cancel'));
        pickerCancelBtn?.addEventListener('click', () => closeDialogSmoothly(monthPickerDialog, 'cancel'));

        // Delegação de clique para qualquer gatilho [data-symo-month-picker]
        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-symo-month-picker]');
            if (!trigger) return;
            e.preventDefault();
            openMonthPicker({
                month: trigger.getAttribute('data-month'),
                year: trigger.getAttribute('data-year'),
                urlBase: trigger.getAttribute('data-url-base') || window.location.pathname,
                urlExtra: trigger.getAttribute('data-url-extra') || '',
                title: trigger.getAttribute('data-picker-title') || 'Selecionar período',
            });
        });

        window.SymoMonthPicker = { open: openMonthPicker };
    }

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

        // Validação visual inline antes de qualquer confirmação ou estado de loading
        if (window.SymoForms && window.SymoForms.shouldManageForm(form) && !window.SymoForms.validateForm(form)) {
            event.preventDefault();
            event.stopImmediatePropagation();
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
