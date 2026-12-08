import './bootstrap';
import gsap from 'gsap';
import {
    InequalityGraph,
    initAmbientParticles,
    renderNumberLine,
    renderTelemetryGauge,
} from './math-visuals';

document.addEventListener('DOMContentLoaded', () => {
    const config = window.APP_CONFIG || {};
    let currentData = window.__INITIAL_DATA__ || null;
    let currentHistories = window.__INITIAL_HISTORIES__ || [];
    let currentTestPoint = null;
    let solveTimer = null;

    initAmbientParticles(document.getElementById('ambient-particles'));

    // DOM references
    const opButtons = document.querySelectorAll('[data-op-btn]');
    const inputA = document.getElementById('input-a');
    const inputB = document.getElementById('input-b');
    const inputC = document.getElementById('input-c');
    const structuredControls = document.getElementById('structured-controls');
    const structuredControlsHint = document.getElementById('structured-controls-hint');
    const exprForm = document.getElementById('expr-form');
    const exprInput = document.getElementById('expr-input');
    const exprError = document.getElementById('expr-error');
    const livePreview = document.getElementById('live-expression-preview');
    const autoDetectedBadge = document.getElementById('auto-detected-badge');
    const sidebarModeEl = document.getElementById('sidebar-active-mode');
    let liveParseTimer = null;

    // Math Keypad references
    const keypadToggle = document.getElementById('math-keypad-toggle');
    const keypadPanel = document.getElementById('math-keypad-panel');
    const keypadChevron = document.getElementById('math-keypad-chevron');
    const keypadBackspace = document.getElementById('keypad-backspace');
    const keypadClear = document.getElementById('keypad-clear');
    const fractionToggle = document.getElementById('fraction-toggle');
    const fractionBuilder = document.getElementById('fraction-builder');
    const fractionNumerator = document.getElementById('fraction-numerator');
    const fractionDenominator = document.getElementById('fraction-denominator');
    const fractionInsert = document.getElementById('fraction-insert');
    const fractionCancel = document.getElementById('fraction-cancel');

    // History elements
    const saveHistoryBtn = document.getElementById('save-history-btn');
    const historySaveHint = document.getElementById('history-save-hint');
    const historyListEl = document.getElementById('history-list');
    const historyCountBadge = document.getElementById('history-count-badge');
    const navHistoryBadge = document.getElementById('nav-history-badge');
    const gotoHistoryBtn = document.getElementById('goto-history-btn');
    const clearHistoryBtn = document.getElementById('clear-history-btn');
    const refreshHistoryBtn = document.getElementById('refresh-history-btn');
    const historyTbody = document.getElementById('history-tbody');
    const historySummaryBadge = document.getElementById('history-summary-badge');

    // Point check elements
    const testXInput = document.getElementById('test-x-input');
    const testXClear = document.getElementById('test-x-clear');
    const testXResult = document.getElementById('test-x-result');

    // Output elements
    const hpIntervalEl = document.getElementById('hp-interval');
    const hpSetEl = document.getElementById('hp-set');
    const hpSummaryEl = document.getElementById('hp-summary');
    const hpBadgeEl = document.getElementById('hp-special-badge');
    const copyHpBtn = document.getElementById('copy-hp-btn');
    const casesSection = document.getElementById('absolute-cases-section');
    const stepsContainer = document.getElementById('steps-container');
    const numberLineEl = document.getElementById('number-line-container');
    const graphCanvas = document.getElementById('inequality-graph');
    const graphHoverEl = document.getElementById('graph-hover-readout');

    // Telemetry gauges
    const sidebarGaugeEl = document.getElementById('sidebar-telemetry-gauge');
    const historyGaugeEl = document.getElementById('history-telemetry-gauge');

    // Navigation & Theme
    const tabButtons = document.querySelectorAll('[data-tab-target]');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');
    const themeToggle = document.getElementById('theme-toggle');

    const graph = graphCanvas ? new InequalityGraph(graphCanvas, graphHoverEl) : null;

    const state = {
        mode: currentData?.input?.mode || 'structured',
        rawExpression: currentData?.input?.rawExpression || currentData?.input?.expression || '|2x + 1| >= 5',
        type: currentData?.input?.type || 'absolute',
        a: currentData?.input?.a ?? 2,
        b: currentData?.input?.b ?? 1,
        operator: currentData?.input?.operator || '>=',
        c: currentData?.input?.c ?? 5,
    };

    // --- Collapsible Math Keypad ---
    let keypadOpen = false;
    keypadToggle?.addEventListener('click', () => {
        keypadOpen = !keypadOpen;
        keypadToggle.setAttribute('aria-expanded', String(keypadOpen));
        keypadChevron?.classList.toggle('rotate-180', keypadOpen);

        if (keypadOpen) {
            keypadPanel.classList.remove('hidden');
            gsap.fromTo(
                keypadPanel,
                { height: 0, opacity: 0 },
                { height: 'auto', opacity: 1, duration: 0.28, ease: 'power2.out', clearProps: 'height' }
            );
        } else {
            gsap.to(keypadPanel, {
                height: 0,
                opacity: 0,
                duration: 0.22,
                ease: 'power2.in',
                onComplete: () => {
                    keypadPanel.classList.add('hidden');
                    keypadPanel.style.height = '';
                    keypadPanel.style.opacity = '';
                },
            });
        }
    });

    function insertAtCursor(text, cursorOffsetFromEnd = 0) {
        if (!exprInput) return;
        const start = exprInput.selectionStart ?? exprInput.value.length;
        const end = exprInput.selectionEnd ?? exprInput.value.length;
        const before = exprInput.value.slice(0, start);
        const after = exprInput.value.slice(end);
        exprInput.value = before + text + after;
        const newPos = start + text.length - cursorOffsetFromEnd;
        exprInput.focus();
        exprInput.setSelectionRange(newPos, newPos);
    }

    function wrapSelection(prefix, suffix) {
        if (!exprInput) return;
        const start = exprInput.selectionStart ?? exprInput.value.length;
        const end = exprInput.selectionEnd ?? exprInput.value.length;
        const selected = exprInput.value.slice(start, end);
        const before = exprInput.value.slice(0, start);
        const after = exprInput.value.slice(end);
        exprInput.value = before + prefix + selected + suffix + after;
        const caret = selected.length > 0 ? start + prefix.length + selected.length + suffix.length : start + prefix.length;
        exprInput.focus();
        exprInput.setSelectionRange(caret, caret);
    }

    document.querySelectorAll('[data-insert]').forEach((btn) => {
        btn.addEventListener('click', () => {
            insertAtCursor(btn.dataset.insert);
            scheduleLiveExpressionCheck();
        });
    });

    document.querySelectorAll('[data-insert-wrap]').forEach((btn) => {
        btn.addEventListener('click', () => {
            wrapSelection(btn.dataset.insertWrap, btn.dataset.wrapEnd || '');
            scheduleLiveExpressionCheck();
        });
    });

    keypadBackspace?.addEventListener('click', () => {
        if (!exprInput) return;
        const start = exprInput.selectionStart ?? exprInput.value.length;
        const end = exprInput.selectionEnd ?? exprInput.value.length;
        if (start !== end) {
            exprInput.value = exprInput.value.slice(0, start) + exprInput.value.slice(end);
            exprInput.setSelectionRange(start, start);
        } else if (start > 0) {
            exprInput.value = exprInput.value.slice(0, start - 1) + exprInput.value.slice(end);
            exprInput.setSelectionRange(start - 1, start - 1);
        }
        exprInput.focus();
        scheduleLiveExpressionCheck();
    });

    keypadClear?.addEventListener('click', () => {
        if (!exprInput) return;
        exprInput.value = '';
        exprError.classList.add('hidden');
        exprInput.focus();
    });

    function closeFractionBuilder() {
        if (!fractionBuilder || !fractionToggle) return;
        fractionBuilder.classList.add('hidden');
        fractionBuilder.classList.remove('flex');
        fractionToggle.setAttribute('aria-expanded', 'false');
    }

    fractionToggle?.addEventListener('click', () => {
        if (!fractionBuilder || !fractionToggle) return;
        const isOpen = fractionToggle.getAttribute('aria-expanded') === 'true';
        if (isOpen) {
            closeFractionBuilder();
            return;
        }

        fractionBuilder.classList.remove('hidden');
        fractionBuilder.classList.add('flex');
        fractionToggle.setAttribute('aria-expanded', 'true');
        fractionNumerator?.focus();
    });

    fractionCancel?.addEventListener('click', closeFractionBuilder);

    function insertFraction() {
        if (!fractionNumerator || !fractionDenominator) return;
        const numerator = fractionNumerator.value.trim();
        const denominator = fractionDenominator.value.trim();
        if (!numerator || !denominator) {
            fractionNumerator?.classList.toggle('ring-2', !numerator);
            fractionDenominator?.classList.toggle('ring-2', !denominator);
            (!numerator ? fractionNumerator : fractionDenominator)?.focus();
            return;
        }

        fractionNumerator.classList.remove('ring-2');
        fractionDenominator.classList.remove('ring-2');
        insertAtCursor(`(${numerator})/(${denominator})`);
        fractionNumerator.value = '';
        fractionDenominator.value = '';
        closeFractionBuilder();
        scheduleLiveExpressionCheck();
    }

    fractionInsert?.addEventListener('click', insertFraction);
    [fractionNumerator, fractionDenominator].forEach((field) => {
        field?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                insertFraction();
            }
        });
    });

    exprInput?.addEventListener('input', () => {
        exprError.classList.add('hidden');
        scheduleLiveExpressionCheck();
    });

    function scheduleLiveExpressionCheck() {
        clearTimeout(liveParseTimer);
        liveParseTimer = setTimeout(() => {
            const raw = exprInput?.value?.trim() || '';
            if (raw && /<=|>=|<|>|≤|≥/.test(raw)) {
                submitExpressionInput(false, true);
            }
        }, 220);
    }

    document.querySelectorAll('[data-quick-expr]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!exprInput) return;
            exprInput.value = btn.dataset.quickExpr;
            await submitExpressionInput(false);
        });
    });

    // --- Theme ---
    function initTheme() {
        const saved = localStorage.getItem('mtk-theme');
        if (saved === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
        updateThemeIcon();
    }

    function updateThemeIcon() {
        if (!themeToggle) return;
        const isDark = document.documentElement.classList.contains('dark');
        themeToggle.setAttribute('aria-pressed', String(isDark));
        const sun = themeToggle.querySelector('[data-icon-sun]');
        const moon = themeToggle.querySelector('[data-icon-moon]');
        if (sun && moon) {
            sun.classList.toggle('hidden', !isDark);
            moon.classList.toggle('hidden', isDark);
        }
    }

    themeToggle?.addEventListener('click', () => {
        document.documentElement.classList.toggle('dark');
        const isDark = document.documentElement.classList.contains('dark');
        localStorage.setItem('mtk-theme', isDark ? 'dark' : 'light');
        updateThemeIcon();
        if (currentData) {
            renderNumberLine(numberLineEl, currentData, currentTestPoint, false);
            graph?.draw();
        }
        updateGauges(currentHistories);
    });

    function updateGauges(histories) {
        const count = histories.length;
        const ratio = count > 0 ? Math.min(1, count / 10) : 0;
        const labelTop = String(count);
        const labelBottom = 'HISTORI';
        renderTelemetryGauge(sidebarGaugeEl, ratio, labelTop, labelBottom);
        renderTelemetryGauge(historyGaugeEl, ratio, labelTop, labelBottom);
    }

    function activateTab(tabName) {
        tabButtons.forEach((btn) => {
            const active = btn.dataset.tabTarget === tabName;
            const indicator = btn.querySelector('[data-nav-bar]');
            if (indicator) {
                indicator.classList.toggle('opacity-100', active);
                indicator.classList.toggle('scale-y-100', active);
                indicator.classList.toggle('opacity-0', !active);
                indicator.classList.toggle('scale-y-0', !active);
            }
            btn.classList.toggle('text-cyan-600', active);
            btn.classList.toggle('dark:text-white', active);
            btn.classList.toggle('bg-cyan-500/10', active);
            btn.classList.toggle('dark:bg-white/[0.06]', active);
            btn.classList.toggle('text-slate-500', !active);
            btn.classList.toggle('dark:text-slate-400', !active);
        });

        tabPanels.forEach((panel) => {
            const isTarget = panel.dataset.tabPanel === tabName;
            panel.classList.toggle('hidden', !isTarget);
            if (isTarget) {
                const cards = panel.querySelectorAll('.glass-card');
                gsap.fromTo(
                    cards,
                    { opacity: 0, y: 12, scale: 0.99 },
                    { opacity: 1, y: 0, scale: 1, duration: 0.38, stagger: 0.05, ease: 'power3.out', clearProps: 'transform' }
                );
            }
        });

        if (tabName === 'calculator' && currentData) {
            requestAnimationFrame(() => {
                renderNumberLine(numberLineEl, currentData, currentTestPoint, true);
                graph?.setData(currentData, currentTestPoint, false, true);
            });
        } else if (tabName === 'history') {
            updateGauges(currentHistories);
        }
    }

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => activateTab(btn.dataset.tabTarget));
    });

    gotoHistoryBtn?.addEventListener('click', () => activateTab('history'));

    function syncControlUI() {
        const isGeneral = state.mode === 'general';
        structuredControls?.setAttribute('aria-disabled', String(isGeneral));
        structuredControls?.classList.toggle('opacity-50', isGeneral);
        if (structuredControlsHint) {
            structuredControlsHint.classList.toggle('hidden', !isGeneral);
        }
        structuredControls?.querySelectorAll('input, button').forEach((control) => {
            control.disabled = isGeneral;
        });

        opButtons.forEach((btn) => {
            const active = !isGeneral && btn.dataset.opBtn === state.operator;
            btn.classList.toggle('bg-cyan-600', active);
            btn.classList.toggle('dark:bg-cyan-500/25', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('dark:text-cyan-200', active);
            btn.classList.toggle('border-cyan-500', active);
            btn.classList.toggle('shadow-[0_0_16px_rgba(56,189,248,0.28)]', active);
            btn.classList.toggle('bg-white/50', !active);
            btn.classList.toggle('text-slate-700', !active);
            btn.classList.toggle('border-slate-300/70', !active);
            btn.classList.toggle('dark:bg-slate-900/50', !active);
            btn.classList.toggle('dark:text-slate-300', !active);
            btn.classList.toggle('dark:border-slate-700/70', !active);
        });

        let detectedLabel = state.type === 'absolute' ? 'Harga Mutlak' : 'Linear';
        if (state.mode === 'general') {
            detectedLabel = state.type === 'absolute' ? 'Mutlak Umum' : 'Ekspresi Umum';
        }

        if (sidebarModeEl) {
            sidebarModeEl.textContent = detectedLabel.toUpperCase();
        }
        if (autoDetectedBadge) {
            autoDetectedBadge.textContent = `Otomatis · ${detectedLabel}`;
        }

        if (inputA && document.activeElement !== inputA) inputA.value = state.a;
        if (inputB && document.activeElement !== inputB) inputB.value = state.b;
        if (inputC && document.activeElement !== inputC) inputC.value = state.c;
    }

    async function requestSolve(resetZoom = false, animate = true) {
        let payload;
        if (state.mode === 'general') {
            payload = {
                mode: 'general',
                expression: state.rawExpression,
            };
        } else {
            const aVal = parseFloat(inputA.value);
            const bVal = parseFloat(inputB.value);
            const cVal = parseFloat(inputC.value);
            if (Number.isNaN(aVal) || Number.isNaN(bVal) || Number.isNaN(cVal)) {
                return;
            }
            state.a = aVal;
            state.b = bVal;
            state.c = cVal;
            payload = {
                type: state.type,
                a: state.a,
                b: state.b,
                operator: state.operator,
                c: state.c,
            };
        }

        const rawTestX = testXInput?.value?.trim();
        if (rawTestX !== '' && !Number.isNaN(Number(rawTestX))) {
            payload.testX = Number(rawTestX);
        }

        try {
            const res = await fetch(config.solveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken || '',
                },
                body: JSON.stringify(payload),
            });

            const json = await res.json();
            if (json.ok && json.data) {
                currentData = json.data;
                currentTestPoint = json.data.pointCheck || null;
                renderAll(resetZoom, animate);
            }
        } catch (err) {
            console.error('Gagal memanggil solver API:', err);
        }
    }

    function scheduleSolve(resetZoom = false) {
        clearTimeout(solveTimer);
        solveTimer = setTimeout(() => requestSolve(resetZoom, true), 90);
    }

    function renderAll(resetZoom = false, animate = true) {
        if (!currentData) return;

        const { input, solution, cases, steps, pointCheck } = currentData;

        if (livePreview) {
            livePreview.textContent = input.expression;
            if (animate) {
                gsap.fromTo(livePreview, { scale: 0.94, opacity: 0.6 }, { scale: 1, opacity: 1, duration: 0.3, ease: 'power2.out' });
            }
        }
        if (exprInput && document.activeElement !== exprInput) {
            exprInput.value = (input.rawExpression || input.expression).replaceAll('≤', '<=').replaceAll('≥', '>=');
        }

        hpIntervalEl.textContent = solution.intervalNotation;
        hpSetEl.textContent = solution.setNotation;
        hpSummaryEl.textContent = solution.summary;

        if (animate) {
            gsap.fromTo(
                [hpIntervalEl, hpSetEl],
                { y: 6, opacity: 0.3 },
                { y: 0, opacity: 1, duration: 0.35, stagger: 0.04, ease: 'power2.out' }
            );
        }

        const badgeStyles = {
            empty: {
                text: 'Kasus Khusus · Himpunan Kosong (∅)',
                dot: 'bg-rose-400',
            },
            all_real: {
                text: 'Kasus Khusus · Seluruh Bilangan Real (ℝ)',
                dot: 'bg-emerald-400',
            },
            sign_flipped: {
                text: 'Tanda Berbalik (a < 0)',
                dot: 'bg-amber-400',
            },
            single_point: {
                text: 'Kasus Batas · Titik Tunggal',
                dot: 'bg-violet-400',
            },
            punctured_real: {
                text: 'Kasus Batas · Real Kecuali Satu Titik',
                dot: 'bg-cyan-400',
            },
        };

        const setTagBadge = (label, dotCls) => {
            hpBadgeEl.innerHTML = `<span class="h-1.5 w-1.5 rounded-full ${dotCls}"></span><span>${escapeHtml(label)}</span>`;
            hpBadgeEl.className = 'status-tag';
            hpBadgeEl.classList.remove('hidden');
        };

        if (solution.specialCase && badgeStyles[solution.specialCase]) {
            const b = badgeStyles[solution.specialCase];
            setTagBadge(b.text, b.dot);
        } else if (cases) {
            if (cases.combination === 'piecewise') {
                setTagBadge('Dua Kasus · Definisi |u|', 'bg-cyan-400');
            } else {
                const isInt = cases.combination === 'intersection';
                setTagBadge(isInt ? 'Dua Kasus · Irisan (∩)' : 'Dua Kasus · Gabungan (∪)', 'bg-cyan-400');
            }
        } else if (input.mode === 'general') {
            setTagBadge('Analisis Ekspresi Umum', 'bg-indigo-400');
        } else {
            hpBadgeEl.classList.add('hidden');
        }

        if (cases) {
            casesSection.classList.remove('hidden');
            const opBadge =
                cases.combination === 'intersection'
                    ? 'Digabung dengan ∩ (Irisan)'
                    : cases.combination === 'union'
                      ? 'Digabung dengan ∪ (Gabungan)'
                      : cases.combinationLabel || 'Definisi +(u) & -(u)';
            casesSection.innerHTML = `
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold tracking-tight text-slate-900 dark:text-white">
                        Pemecahan Dua Kasus Harga Mutlak
                    </h3>
                    <span class="status-tag">
                        <span class="h-1.5 w-1.5 rounded-full bg-cyan-400"></span>
                        ${escapeHtml(opBadge)}
                    </span>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="glass-sub p-3.5">
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-cyan-600 dark:text-cyan-400">
                                ${escapeHtml(cases.positive.label)}
                            </span>
                            ${cases.positive.flipped ? '<span class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">Tanda Berbalik</span>' : ''}
                        </div>
                        <div class="math-font text-xs text-slate-500 dark:text-slate-400">${escapeHtml(cases.positive.initial)}</div>
                        <div class="math-font mt-1 text-base font-bold text-slate-900 dark:text-white">${escapeHtml(cases.positive.result)}</div>
                    </div>
                    <div class="glass-sub p-3.5">
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-violet-600 dark:text-violet-400">
                                ${escapeHtml(cases.negative.label)}
                            </span>
                            ${cases.negative.flipped ? '<span class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">Tanda Berbalik</span>' : ''}
                        </div>
                        <div class="math-font text-xs text-slate-500 dark:text-slate-400">${escapeHtml(cases.negative.initial)} → ${escapeHtml(cases.negative.expanded)}</div>
                        <div class="math-font mt-1 text-base font-bold text-slate-900 dark:text-white">${escapeHtml(cases.negative.result)}</div>
                    </div>
                </div>
            `;
        } else {
            casesSection.classList.add('hidden');
            casesSection.innerHTML = '';
        }

        stepsContainer.innerHTML = steps
            .map(
                (step, idx) => `
                <div data-step-item class="relative flex gap-3.5 pb-4 last:pb-0">
                    ${idx < steps.length - 1 ? '<span class="absolute left-3.5 top-8 bottom-0 w-px bg-slate-300/70 dark:bg-slate-700/70"></span>' : ''}
                    <div class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-cyan-500 to-indigo-600 text-xs font-bold text-white shadow-[0_0_12px_rgba(56,189,248,0.4)]">
                        ${idx + 1}
                    </div>
                    <div class="glass-sub min-w-0 flex-1 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-sm font-semibold text-slate-900 dark:text-white">${escapeHtml(step.title)}</h4>
                            ${step.badge ? `<span class="status-tag"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>${escapeHtml(step.badge)}</span>` : ''}
                        </div>
                        <div class="math-font mt-2 overflow-x-auto rounded-lg border border-slate-200/70 bg-white/75 px-3 py-2 text-sm font-semibold text-indigo-700 dark:border-slate-700/70 dark:bg-slate-950/70 dark:text-cyan-300">
                            ${escapeHtml(step.math)}
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">${escapeHtml(step.detail)}</p>
                    </div>
                </div>
            `
            )
            .join('');

        if (animate) {
            const stepItems = stepsContainer.querySelectorAll('[data-step-item]');
            gsap.fromTo(
                stepItems,
                { opacity: 0, x: -10 },
                { opacity: 1, x: 0, duration: 0.35, stagger: 0.06, ease: 'power2.out' }
            );
        }

        if (testXResult) {
            if (pointCheck) {
                testXResult.classList.remove('hidden');
                testXResult.innerHTML = `
                    <div class="rounded-xl border p-3 text-xs backdrop-blur-md ${
                        pointCheck.satisfied
                            ? 'border-emerald-400/35 bg-emerald-500/15 text-emerald-900 dark:text-emerald-200'
                            : 'border-rose-400/35 bg-rose-500/15 text-rose-900 dark:text-rose-200'
                    }">
                        <div class="flex items-center justify-between gap-2 font-bold">
                            <span>Substitusi x = ${escapeHtml(pointCheck.xDisplay)}</span>
                            <span>${pointCheck.satisfied ? '✓ MEMENUHI' : '✕ TIDAK MEMENUHI'}</span>
                        </div>
                        <div class="math-font mt-1">
                            Ruas kiri = ${escapeHtml(pointCheck.lhsDisplay)} ${escapeHtml(input.operatorSymbol)} ${escapeHtml(pointCheck.cDisplay)}
                            (${pointCheck.satisfied ? 'Benar' : 'Salah'})
                        </div>
                    </div>
                `;
            } else {
                testXResult.classList.add('hidden');
                testXResult.innerHTML = '';
            }
        }

        renderNumberLine(numberLineEl, currentData, currentTestPoint, animate);
        graph?.setData(currentData, currentTestPoint, resetZoom, animate);
    }

    // --- History Database Operations ---
    const canUseHistory = Boolean(config.auth?.loggedIn && config.auth?.verified);

    async function saveCurrentToHistory() {
        if (!canUseHistory) {
            if (historySaveHint) {
                historySaveHint.classList.remove('hidden');
                if (!config.auth?.loggedIn) {
                    historySaveHint.innerHTML = `Silakan <a href="${config.auth?.loginUrl}" class="underline font-bold">Masuk</a> atau <a href="${config.auth?.registerUrl}" class="underline font-bold">Daftar</a> untuk menyimpan histori.`;
                } else {
                    historySaveHint.innerHTML = `Verifikasi email Anda terlebih dahulu di <a href="${config.auth?.verifyUrl}" class="underline font-bold">halaman verifikasi</a>.`;
                }
            }
            return false;
        }

        if (historySaveHint) historySaveHint.classList.add('hidden');

        try {
            const body =
                state.mode === 'general'
                    ? { mode: 'general', expression: state.rawExpression }
                    : {
                          type: state.type,
                          a: state.a,
                          b: state.b,
                          operator: state.operator,
                          c: state.c,
                      };

            const res = await fetch(config.storeHistoryUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken || '',
                },
                body: JSON.stringify(body),
            });
            const json = await res.json();
            if (json.ok && json.histories) {
                currentHistories = json.histories;
                renderHistoryViews(currentHistories);
                return true;
            }
        } catch (err) {
            console.error('Gagal menyimpan histori:', err);
        }
        return false;
    }

    async function deleteHistoryById(id) {
        const res = await fetch(`${config.destroyHistoryBaseUrl}/${id}`, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrfToken || '',
            },
        });
        const json = await res.json();
        if (json.ok && json.histories) {
            currentHistories = json.histories;
            renderHistoryViews(currentHistories);
        }
    }

    function loadHistoryParams(params) {
        state.mode = params.mode || 'structured';
        state.rawExpression = params.expression || '';
        state.type = params.type;
        state.a = params.a;
        state.b = params.b;
        state.operator = params.operator;
        state.c = params.c;
        if (exprInput && params.expression) {
            exprInput.value = params.expression.replaceAll('≤', '<=').replaceAll('≥', '>=');
        }
        syncControlUI();
        activateTab('calculator');
        requestSolve(true, true);
    }

    function renderHistoryViews(histories) {
        const countStr = String(histories.length);
        if (historyCountBadge) historyCountBadge.textContent = countStr;
        if (navHistoryBadge) navHistoryBadge.textContent = countStr;
        if (historySummaryBadge) historySummaryBadge.textContent = `${countStr} Data`;
        updateGauges(histories);

        if (historyListEl) {
            if (!canUseHistory) {
                const msg = !config.auth?.loggedIn
                    ? `<a href="${config.auth?.loginUrl}" class="font-bold text-cyan-600 underline dark:text-cyan-400">Masuk</a> atau <a href="${config.auth?.registerUrl}" class="font-bold text-indigo-600 underline dark:text-indigo-400">Daftar</a> untuk menyimpan histori perhitungan pribadi.`
                    : `Verifikasi email Anda di <a href="${config.auth?.verifyUrl}" class="font-bold text-amber-600 underline dark:text-amber-300">halaman verifikasi</a> untuk mengakses histori.`;
                historyListEl.innerHTML = `
                    <div class="rounded-xl border border-dashed border-slate-300/60 p-3 text-center text-xs text-slate-500 dark:border-slate-700/70 dark:text-slate-400">
                        ${msg}
                    </div>
                `;
            } else if (histories.length === 0) {
                historyListEl.innerHTML = `
                    <div class="rounded-xl border border-dashed border-slate-300/60 p-3 text-center text-xs text-slate-500 dark:border-slate-700/70 dark:text-slate-400">
                        Belum ada histori tersimpan. Klik <strong>+ Simpan Perhitungan</strong> atau <strong>Terapkan</strong> ekspresi.
                    </div>
                `;
            } else {
                historyListEl.innerHTML = histories
                    .slice(0, 5)
                    .map(
                        (h) => `
                        <div class="glass-sub flex items-center justify-between gap-2 px-3 py-2">
                            <button type="button" data-load-history='${JSON.stringify(h.params)}' class="min-w-0 flex-1 text-left transition hover:text-cyan-400">
                                <div class="math-font truncate text-xs font-bold text-slate-900 dark:text-white">${escapeHtml(h.expression)}</div>
                                <div class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span class="math-font font-semibold text-cyan-700 dark:text-cyan-300">${escapeHtml(h.intervalNotation)}</span>
                                    <span>· ${escapeHtml(h.createdAt || '')}</span>
                                </div>
                            </button>
                            <button type="button" data-delete-history="${h.id}" title="Hapus histori" class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-xs font-bold text-slate-400 transition hover:bg-rose-500/20 hover:text-rose-400">
                                ✕
                            </button>
                        </div>
                    `
                    )
                    .join('');

                historyListEl.querySelectorAll('[data-load-history]').forEach((btn) => {
                    btn.addEventListener('click', () => loadHistoryParams(JSON.parse(btn.dataset.loadHistory)));
                });
                historyListEl.querySelectorAll('[data-delete-history]').forEach((btn) => {
                    btn.addEventListener('click', () => deleteHistoryById(btn.dataset.deleteHistory));
                });
            }
        }

        if (historyTbody) {
            if (!canUseHistory) {
                const cta = !config.auth?.loggedIn
                    ? `<a href="${config.auth?.loginUrl}" class="inline-block rounded-lg border border-cyan-400/40 bg-cyan-500/15 px-3 py-1.5 font-bold text-cyan-700 dark:text-cyan-300">Masuk</a> <a href="${config.auth?.registerUrl}" class="ml-2 inline-block rounded-lg border border-indigo-400/40 bg-indigo-500/15 px-3 py-1.5 font-bold text-indigo-700 dark:text-indigo-300">Daftar Akun</a>`
                    : `<a href="${config.auth?.verifyUrl}" class="inline-block rounded-lg border border-amber-400/40 bg-amber-500/15 px-3 py-1.5 font-bold text-amber-700 dark:text-amber-300">Verifikasi Email Sekarang</a>`;
                historyTbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            <p class="mb-3">Fitur histori pribadi hanya tersedia untuk pengguna yang sudah masuk dan memverifikasi email.</p>
                            ${cta}
                        </td>
                    </tr>
                `;
            } else if (histories.length === 0) {
                historyTbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-500 dark:text-slate-400">
                            Belum ada histori perhitungan di akun Anda. Hitung pertidaksamaan di tab <strong>01 // Kalkulator</strong> lalu tekan <strong>+ Simpan Perhitungan ke Histori</strong>.
                        </td>
                    </tr>
                `;
            } else {
                historyTbody.innerHTML = histories
                    .map(
                        (h) => `
                        <tr class="border-b border-slate-200/50 transition hover:bg-white/40 dark:border-slate-800/70 dark:hover:bg-white/[0.03]">
                            <td class="math-font px-4 py-3.5 align-top text-xs text-slate-500 dark:text-slate-400">${escapeHtml(h.createdAt || '-')}</td>
                            <td class="px-4 py-3.5 align-top">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${
                                    h.type === 'absolute'
                                        ? 'border-indigo-400/35 bg-indigo-500/15 text-indigo-700 dark:text-indigo-300'
                                        : 'border-cyan-400/35 bg-cyan-500/15 text-cyan-700 dark:text-cyan-300'
                                }">
                                    ${h.mode === 'general' ? 'Ekspresi Umum' : h.type === 'absolute' ? 'Harga Mutlak' : 'Linear'}
                                </span>
                            </td>
                            <td class="math-font px-4 py-3.5 align-top text-sm font-bold text-slate-900 dark:text-white">${escapeHtml(h.expression)}</td>
                            <td class="math-font px-4 py-3.5 align-top text-sm font-bold text-cyan-700 dark:text-cyan-300">${escapeHtml(h.intervalNotation)}</td>
                            <td class="math-font px-4 py-3.5 align-top text-xs text-slate-600 dark:text-slate-300">${escapeHtml(h.setNotation)}</td>
                            <td class="px-4 py-3.5 align-top text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" data-table-load='${JSON.stringify(h.params)}' class="rounded-lg border border-cyan-400/35 bg-cyan-500/15 px-2.5 py-1.5 text-xs font-semibold text-cyan-700 transition hover:bg-cyan-500 hover:text-white dark:text-cyan-300 dark:hover:bg-cyan-500 dark:hover:text-slate-950">
                                        Muat
                                    </button>
                                    <button type="button" data-table-delete="${h.id}" class="rounded-lg border border-rose-400/30 bg-rose-500/10 px-2 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-500 hover:text-white dark:text-rose-300">
                                        ✕
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `
                    )
                    .join('');

                historyTbody.querySelectorAll('[data-table-load]').forEach((btn) => {
                    btn.addEventListener('click', () => loadHistoryParams(JSON.parse(btn.dataset.tableLoad)));
                });
                historyTbody.querySelectorAll('[data-table-delete]').forEach((btn) => {
                    btn.addEventListener('click', () => deleteHistoryById(btn.dataset.tableDelete));
                });
            }
        }
    }

    saveHistoryBtn?.addEventListener('click', async () => {
        const orig = saveHistoryBtn.textContent;
        saveHistoryBtn.textContent = 'Menyimpan...';
        const saved = await saveCurrentToHistory();
        saveHistoryBtn.textContent = saved ? '✓ Tersimpan ke Histori' : orig;
        if (saved) {
            setTimeout(() => {
                saveHistoryBtn.textContent = orig;
            }, 1100);
        }
    });

    refreshHistoryBtn?.addEventListener('click', async () => {
        refreshHistoryBtn.disabled = true;
        try {
            const res = await fetch(config.historiesUrl, {
                headers: { Accept: 'application/json' },
            });
            const json = await res.json();
            if (json.ok && json.histories) {
                currentHistories = json.histories;
                renderHistoryViews(currentHistories);
            }
        } finally {
            refreshHistoryBtn.disabled = false;
        }
    });

    clearHistoryBtn?.addEventListener('click', async () => {
        const res = await fetch(config.clearHistoriesUrl, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': config.csrfToken || '',
            },
        });
        const json = await res.json();
        if (json.ok) {
            currentHistories = [];
            renderHistoryViews([]);
        }
    });

    // --- Event Bindings: Operator & Structured Parameters ---
    opButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            state.mode = 'structured';
            state.operator = btn.dataset.opBtn;
            syncControlUI();
            requestSolve(false, true);
        });
    });

    [inputA, inputB, inputC].forEach((el) => {
        el?.addEventListener('input', () => {
            state.mode = 'structured';
            if (el === inputA && !Number.isNaN(parseFloat(el.value))) state.a = parseFloat(el.value);
            if (el === inputB && !Number.isNaN(parseFloat(el.value))) state.b = parseFloat(el.value);
            if (el === inputC && !Number.isNaN(parseFloat(el.value))) state.c = parseFloat(el.value);
            syncControlUI();
            scheduleSolve(false);
        });
    });

    document.querySelectorAll('[data-step-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.stepTarget;
            const delta = parseFloat(btn.dataset.stepDelta);
            const targetEl = document.getElementById(targetId);
            if (!targetEl) return;
            state.mode = 'structured';
            const current = parseFloat(targetEl.value) || 0;
            const nextVal = Math.round((current + delta) * 100) / 100;
            targetEl.value = String(nextVal);
            if (targetId === 'input-a') state.a = nextVal;
            else if (targetId === 'input-b') state.b = nextVal;
            else if (targetId === 'input-c') state.c = nextVal;
            syncControlUI();
            requestSolve(false, true);
        });
    });

    async function submitExpressionInput(autoSaveHistory = true, silent = false) {
        if (!silent) exprError.classList.add('hidden');
        const expression = exprInput.value.trim();
        if (!expression) return;

        try {
            const res = await fetch(config.parseUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken || '',
                },
                body: JSON.stringify({ expression }),
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                if (!silent) {
                    exprError.textContent = json.message || 'Ekspresi tidak dapat dipahami.';
                    exprError.classList.remove('hidden');
                }
                return;
            }

            exprError.classList.add('hidden');
            currentData = json.data;
            const inp = currentData.input;
            state.mode = inp.mode || 'structured';
            state.rawExpression = inp.rawExpression || inp.expression;
            state.type = inp.type;
            state.a = inp.a ?? 1;
            state.b = inp.b ?? 0;
            state.operator = inp.operator;
            state.c = inp.c ?? 0;
            syncControlUI();
            renderAll(true, true);
            if (autoSaveHistory && canUseHistory) {
                await saveCurrentToHistory();
            }
        } catch (err) {
            if (!silent) {
                exprError.textContent = 'Terjadi kesalahan saat memproses ekspresi.';
                exprError.classList.remove('hidden');
            }
        }
    }

    exprForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        await submitExpressionInput(true);
    });

    testXInput?.addEventListener('input', () => scheduleSolve(false));
    testXClear?.addEventListener('click', () => {
        if (testXInput) testXInput.value = '';
        currentTestPoint = null;
        requestSolve(false, true);
    });

    document.getElementById('graph-zoom-in')?.addEventListener('click', () => graph?.zoomIn());
    document.getElementById('graph-zoom-out')?.addEventListener('click', () => graph?.zoomOut());
    document.getElementById('graph-zoom-reset')?.addEventListener('click', () => graph?.resetView());

    copyHpBtn?.addEventListener('click', async () => {
        if (!currentData) return;
        const text = `HP = ${currentData.solution.intervalNotation}`;
        try {
            await navigator.clipboard.writeText(text);
            const orig = copyHpBtn.innerHTML;
            copyHpBtn.textContent = 'Tersalin!';
            setTimeout(() => {
                copyHpBtn.innerHTML = orig;
            }, 1400);
        } catch {
            // Ignore clipboard errors
        }
    });

    if (window.ResizeObserver && numberLineEl) {
        const ro = new ResizeObserver(() => {
            if (currentData) {
                renderNumberLine(numberLineEl, currentData, currentTestPoint, false);
                graph?.draw();
            }
        });
        ro.observe(numberLineEl);
        if (graphCanvas) ro.observe(graphCanvas);
    }

    // Initialize
    initTheme();
    syncControlUI();
    renderAll(true, true);
    renderHistoryViews(currentHistories);

    gsap.fromTo(
        '.glass-card',
        { opacity: 0, y: 16 },
        { opacity: 1, y: 0, duration: 0.5, stagger: 0.055, ease: 'power3.out', clearProps: 'transform' }
    );
});

function escapeHtml(str) {
    return String(str)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
