import './bootstrap';

import Alpine from 'alpinejs';
import {
    initDashboardCharts,
    initDashboardExtraCharts,
    initMerchantStandardPageCharts,
    initProfileMerchantCharts,
    initRelatoriosPageCharts,
} from './dashboard-charts';

window.Alpine = Alpine;

Alpine.start();

/**
 * Overlay “Aguarde” ao navegar (links e submissões de formulário de página completa).
 */
function initPageNavLoader() {
    const overlay = document.getElementById('app-page-loader');
    if (!overlay || window.__unnicapayPageLoaderInit) {
        return;
    }
    window.__unnicapayPageLoaderInit = true;

    const show = () => {
        overlay.classList.remove('opacity-0', 'invisible', 'pointer-events-none');
        overlay.classList.add('opacity-100');
        overlay.setAttribute('aria-hidden', 'false');
        overlay.setAttribute('aria-busy', 'true');
    };

    const hide = () => {
        overlay.classList.add('opacity-0', 'invisible', 'pointer-events-none');
        overlay.classList.remove('opacity-100');
        overlay.setAttribute('aria-hidden', 'true');
        overlay.setAttribute('aria-busy', 'false');
    };

    hide();

    document.addEventListener('click', (e) => {
        const a = e.target.closest?.('a[href]');
        if (!a || e.defaultPrevented) {
            return;
        }
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }
        if (e.button !== 0) {
            return;
        }
        if (a.target === '_blank' || a.hasAttribute('download')) {
            return;
        }
        if (a.hasAttribute('data-no-nav-loader')) {
            return;
        }

        const hrefAttr = a.getAttribute('href');
        if (!hrefAttr || hrefAttr === '#' || hrefAttr.trim() === '' || hrefAttr.toLowerCase().startsWith('javascript:')) {
            return;
        }

        let url;
        try {
            url = new URL(a.href, window.location.href);
        } catch {
            return;
        }

        if (url.origin !== window.location.origin) {
            return;
        }

        if (/^(mailto:|tel:)/i.test(url.protocol)) {
            return;
        }

        if (
            url.pathname === window.location.pathname &&
            url.search === window.location.search &&
            url.hash !== '' &&
            (hrefAttr.startsWith('#') || hrefAttr.includes('#'))
        ) {
            return;
        }

        if (hrefAttr.startsWith('#') && !hrefAttr.startsWith('#/')) {
            const id = hrefAttr.slice(1);
            if (id === '' || document.getElementById(id)) {
                return;
            }
        }

        show();
    });

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) {
            return;
        }
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.hasAttribute('data-no-nav-loader')) {
            return;
        }
        if (form.getAttribute('target') === '_blank') {
            return;
        }
        show();
    });

    window.addEventListener('pageshow', () => {
        hide();
    });
}

/**
 * Máscaras para inputs (Valor, CPF/CNPJ, Telefone, CEP).
 */
function initMoneyMasks() {
    if (typeof IMask === 'undefined') {
        return;
    }

    // Máscara Monetária
    const moneyOptions = {
        mask: 'R$ num',
        blocks: {
            num: {
                mask: Number,
                thousandsSeparator: '.',
                padFractionalZeros: true,
                normalizeZeros: true,
                radix: ',',
                mapToRadix: ['.'],
                min: 0,
                max: 999999999.99
            }
        }
    };

    // Máscara CPF/CNPJ Dinâmica
    const docOptions = {
        mask: [
            { mask: '000.000.000-00', type: 'CPF' },
            { mask: '00.000.000/0000-00', type: 'CNPJ' }
        ],
        dispatch: function (appended, dynamicMasked) {
            const number = (dynamicMasked.value + appended).replace(/\D/g, '');
            return number.length <= 11 ? dynamicMasked.compiledMasks[0] : dynamicMasked.compiledMasks[1];
        }
    };

    // Máscara Telefone (8 ou 9 dígitos)
    const phoneOptions = {
        mask: [
            { mask: '(00) 0000-0000' },
            { mask: '(00) 00000-0000' }
        ],
        dispatch: function (appended, dynamicMasked) {
            const number = (dynamicMasked.value + appended).replace(/\D/g, '');
            return number.length <= 10 ? dynamicMasked.compiledMasks[0] : dynamicMasked.compiledMasks[1];
        }
    };

    // Máscara CEP
    const zipOptions = { mask: '00000-000' };

    const configs = [
        { selectors: ['#ch-create-amount', '#ch-edit-amount', '#cr-create-valor', '#cr-edit-valor', '#cp-create-valor', '#cp-create-disc', '#cp-create-int', '#cp-edit-valor', '#cp-edit-disc', '#cp-edit-int'], options: moneyOptions, type: 'money' },
        { selectors: ['#create-document', 'input[name="document"]'], options: docOptions, type: 'doc' },
        { selectors: ['#create-phone', 'input[name="phone"]'], options: phoneOptions, type: 'phone' },
        { selectors: ['#create-zip', 'input[name="zip_code"]'], options: zipOptions, type: 'zip' }
    ];

    configs.forEach(config => {
        config.selectors.forEach(selector => {
            const elements = document.querySelectorAll(selector);
            elements.forEach(el => {
                if (el && !el.dataset.maskInit) {
                    const mask = IMask(el, config.options);
                    el.dataset.maskInit = config.type;

                    if (config.type === 'money') {
                        mask.on('accept', () => el.dispatchEvent(new Event('input', { bubbles: true })));
                    }

                    const form = el.closest('form');
                    if (form && !form.dataset.maskSubmitInit) {
                        form.dataset.maskSubmitInit = 'true';
                        form.addEventListener('submit', () => {
                            form.querySelectorAll('[data-mask-init="money"]').forEach(input => {
                                const m = IMask.createMask(moneyOptions);
                                m.value = input.value;
                                if (m.typedValue !== undefined) input.value = m.typedValue;
                            });
                            // Para documentos, telefones e CEP, removemos a formatação para enviar apenas números
                            form.querySelectorAll('[data-mask-init]:not([data-mask-init="money"])').forEach(input => {
                                input.value = input.value.replace(/\D/g, '');
                            });
                        });
                    }
                }
            });
        });
    });
}

function initFinanceChatWidget() {
    const root = document.getElementById('finance-chat-widget');
    if (!root || window.__unnicapayFinanceChatInit) {
        return;
    }
    window.__unnicapayFinanceChatInit = true;

    const panel = document.getElementById('finance-chat-panel');
    const toggle = document.getElementById('finance-chat-toggle');
    const closeBtn = document.getElementById('finance-chat-close');
    const form = document.getElementById('finance-chat-form');
    const input = document.getElementById('finance-chat-input');
    const messages = document.getElementById('finance-chat-messages');
    const status = document.getElementById('finance-chat-status');
    const shortcuts = document.getElementById('finance-chat-shortcuts');
    if (!panel || !toggle || !closeBtn || !form || !input || !messages || !status || !shortcuts) {
        return;
    }

    const history = [];
    const assistantName = 'Dindin GPT';

    const appendMessage = (role, text) => {
        const row = document.createElement('article');
        row.className = role === 'user'
            ? 'ml-auto flex w-full max-w-[96%] items-end justify-end gap-2'
            : 'flex w-full max-w-[96%] items-start gap-2';

        if (role === 'assistant') {
            const avatar = document.createElement('span');
            avatar.className = 'mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--brand,#1d4ed8)] text-[10px] font-bold text-white';
            avatar.textContent = 'DD';
            row.appendChild(avatar);
        }

        const bubbleWrap = document.createElement('div');
        bubbleWrap.className = role === 'user' ? 'flex flex-col items-end' : 'flex flex-col items-start';

        if (role === 'assistant') {
            const name = document.createElement('p');
            name.className = 'mb-1 text-[11px] font-semibold text-slate-500';
            name.textContent = assistantName;
            bubbleWrap.appendChild(name);
        }

        const bubble = document.createElement('div');
        bubble.className = role === 'user'
            ? 'max-w-[92%] rounded-2xl rounded-br-md bg-[var(--brand,#1d4ed8)] px-3 py-2 text-sm text-white shadow-sm'
            : 'max-w-[92%] rounded-2xl rounded-tl-md bg-white px-3 py-2 text-sm text-slate-700 shadow-sm';
        bubble.textContent = text;
        bubbleWrap.appendChild(bubble);
        row.appendChild(bubbleWrap);

        messages.appendChild(row);
        messages.scrollTop = messages.scrollHeight;
    };

    const setOpen = (open) => {
        panel.classList.toggle('hidden', !open);
        if (open) {
            input.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));
    closeBtn.addEventListener('click', () => setOpen(false));
    shortcuts.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-shortcut]');
        if (!btn) {
            return;
        }
        const text = btn.getAttribute('data-shortcut') ?? '';
        if (!text) {
            return;
        }
        input.value = text;
        form.requestSubmit();
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (text.length < 2) {
            return;
        }

        appendMessage('user', text);
        history.push({ role: 'user', text });
        input.value = '';
        status.textContent = `${assistantName} está analisando seus dados...`;

        try {
            const response = await fetch('/ai-finance/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    message: text,
                    history: history.slice(-8),
                }),
            });

            if (!response.ok) {
                throw new Error('Falha ao consultar IA');
            }

            const data = await response.json();
            const reply = typeof data.reply === 'string' && data.reply !== '' ? data.reply : 'Não consegui responder agora.';
            appendMessage('assistant', reply);
            history.push({ role: 'assistant', text: reply });
            status.textContent = 'Respondido agora';
        } catch {
            const fallback = 'Não consegui responder agora. Tente novamente em instantes.';
            appendMessage('assistant', fallback);
            history.push({ role: 'assistant', text: fallback });
            status.textContent = 'Erro de conexão';
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initDashboardCharts();
    initDashboardExtraCharts();
    initMerchantStandardPageCharts();
    initProfileMerchantCharts();
    initRelatoriosPageCharts();
    initPageNavLoader();
    initFinanceChatWidget();
    initMoneyMasks();
});

// Re-inicializa máscaras quando modais Alpine abrem
document.addEventListener('alpine:init', () => {
    Alpine.effect(() => {
        // Observa mudanças globais que podem indicar abertura de modal
        // Como o Alpine não tem um hook global de "DOM changed", usamos um pequeno delay ou MutationObserver se necessário.
        // Mas para simplificar, vamos expor a função globalmente.
        window.initMoneyMasks = initMoneyMasks;
    });
});
