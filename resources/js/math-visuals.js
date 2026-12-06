import gsap from 'gsap';

/**
 * Interactive & Animated HUD Visualizers:
 * 1. Animated SVG Number Line with glowing critical nodes
 * 2. Animated High-DPI Canvas Cartesian Graph supporting both linear/abs and general expressions
 * 3. Segmented Radial Telemetry Gauge
 * 4. Subtle Ambient Particle Field
 */

const SVG_NS = 'http://www.w3.org/2000/svg';

function isDarkMode() {
    return document.documentElement.classList.contains('dark');
}

function niceStep(range, targetTicks = 8) {
    if (range <= 0) return 1;
    const rough = range / targetTicks;
    const pow10 = Math.pow(10, Math.floor(Math.log10(rough)));
    const frac = rough / pow10;
    let nice;
    if (frac <= 1.2) nice = 1;
    else if (frac <= 2.5) nice = 2;
    else if (frac <= 5.5) nice = 5;
    else nice = 10;
    return nice * pow10;
}

function formatTick(val) {
    if (Math.abs(val) < 1e-10) return '0';
    const rounded = Math.round(val * 1000) / 1000;
    return Number.isInteger(rounded) ? String(rounded) : String(rounded);
}

/**
 * Safe lightweight client-side evaluator for preprocessed expressions (abs, sqrt, +, -, *, /, ^, x).
 */
function buildJsEvaluator(normalizedExpr) {
    if (!normalizedExpr) return null;

    // Insert implicit multiplication like PHP parser does
    let s = String(normalizedExpr).replace(/\s+/g, '');
    // Safe character whitelist check (digits, x, ., +, -, *, /, ^, (, ), abs, sqrt)
    const stripped = s.replace(/abs|sqrt/g, '');
    if (!/^[0-9x.+\-*/^()]+$/.test(stripped)) {
        return null;
    }

    // Tokenize into values/ops to insert implicit *
    const tokens = [];
    let i = 0;
    while (i < s.length) {
        const ch = s[i];
        if (/[0-9.]/.test(ch)) {
            let num = '';
            while (i < s.length && /[0-9.]/.test(s[i])) num += s[i++];
            tokens.push({ t: 'num', v: num });
        } else if (/[a-z]/.test(ch)) {
            let id = '';
            while (i < s.length && /[a-z]/.test(s[i])) id += s[i++];
            tokens.push({ t: id === 'x' ? 'var' : 'fn', v: id });
        } else if (ch === '(') {
            tokens.push({ t: 'lp', v: '(' });
            i++;
        } else if (ch === ')') {
            tokens.push({ t: 'rp', v: ')' });
            i++;
        } else {
            tokens.push({ t: 'op', v: ch });
            i++;
        }
    }

    const withMul = [];
    for (let j = 0; j < tokens.length; j++) {
        const cur = tokens[j];
        if (j > 0) {
            const prev = tokens[j - 1];
            const prevVal = prev.t === 'num' || prev.t === 'var' || prev.t === 'rp';
            const curVal =
                cur.t === 'var' || cur.t === 'lp' || cur.t === 'fn' || (prev.t === 'var' && cur.t === 'num');
            if (prevVal && curVal) {
                withMul.push({ t: 'op', v: '*' });
            }
        }
        withMul.push(cur);
    }

    const jsExpr = withMul
        .map((tok) => {
            if (tok.t === 'fn') {
                return tok.v === 'abs' ? 'Math.abs' : 'Math.sqrt';
            }
            if (tok.t === 'op' && tok.v === '^') {
                return '**';
            }
            return tok.v;
        })
        .join('');

    try {
        const fn = new Function('x', `try { const v = (${jsExpr}); return Number.isFinite(v) ? v : NaN; } catch { return NaN; }`);
        return fn;
    } catch {
        return null;
    }
}

export function initAmbientParticles(canvas) {
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let width = 0;
    let height = 0;
    const count = 48;
    const particles = [];

    const resize = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };

    resize();
    window.addEventListener('resize', resize);

    for (let i = 0; i < count; i++) {
        particles.push({
            x: Math.random() * width,
            y: Math.random() * height,
            r: Math.random() * 1.5 + 0.5,
            vx: (Math.random() - 0.5) * 0.18,
            vy: (Math.random() - 0.5) * 0.18,
            alpha: Math.random() * 0.45 + 0.15,
        });
    }

    const tick = () => {
        const dark = isDarkMode();
        ctx.clearRect(0, 0, width, height);

        for (const p of particles) {
            p.x += p.vx;
            p.y += p.vy;
            if (p.x < 0) p.x = width;
            if (p.x > width) p.x = 0;
            if (p.y < 0) p.y = height;
            if (p.y > height) p.y = 0;

            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fillStyle = dark
                ? `rgba(148, 197, 255, ${p.alpha})`
                : `rgba(79, 70, 229, ${p.alpha * 0.45})`;
            ctx.fill();
        }
        requestAnimationFrame(tick);
    };

    requestAnimationFrame(tick);
}

export function renderTelemetryGauge(container, ratio = 1, labelTop = '0', labelBottom = 'HISTORI') {
    if (!container) return;
    const dark = isDarkMode();
    const size = 136;
    const cx = size / 2;
    const cy = size / 2;
    const totalTicks = 36;
    const activeTicks = Math.round(Math.max(0, Math.min(1, ratio)) * totalTicks);

    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${size} ${size}`);
    svg.setAttribute('class', 'w-full h-full overflow-visible select-none');

    const outerRing = document.createElementNS(SVG_NS, 'circle');
    outerRing.setAttribute('cx', cx);
    outerRing.setAttribute('cy', cy);
    outerRing.setAttribute('r', 60);
    outerRing.setAttribute('fill', 'none');
    outerRing.setAttribute('stroke', dark ? 'rgba(56, 189, 248, 0.2)' : 'rgba(79, 70, 229, 0.2)');
    outerRing.setAttribute('stroke-width', '1');
    outerRing.setAttribute('stroke-dasharray', '3 5');
    outerRing.setAttribute('class', 'animate-spin-slow');
    svg.appendChild(outerRing);

    const bars = [];
    for (let i = 0; i < totalTicks; i++) {
        const angle = ((i / totalTicks) * 360 - 90) * (Math.PI / 180);
        const rInner = 42;
        const rOuter = i % 3 === 0 ? 54 : 50;
        const x1 = cx + Math.cos(angle) * rInner;
        const y1 = cy + Math.sin(angle) * rInner;
        const x2 = cx + Math.cos(angle) * rOuter;
        const y2 = cy + Math.sin(angle) * rOuter;

        const isActive = i < activeTicks;
        const line = document.createElementNS(SVG_NS, 'line');
        line.setAttribute('x1', x1.toFixed(2));
        line.setAttribute('y1', y1.toFixed(2));
        line.setAttribute('x2', x2.toFixed(2));
        line.setAttribute('y2', y2.toFixed(2));
        line.setAttribute('stroke-width', i % 3 === 0 ? '2.4' : '1.6');
        line.setAttribute('stroke-linecap', 'round');

        if (isActive) {
            line.setAttribute('stroke', i > totalTicks * 0.72 ? '#34d399' : '#38bdf8');
        } else {
            line.setAttribute('stroke', dark ? 'rgba(148, 163, 184, 0.2)' : 'rgba(148, 163, 184, 0.35)');
        }

        svg.appendChild(line);
        bars.push(line);
    }

    const tTop = document.createElementNS(SVG_NS, 'text');
    tTop.setAttribute('x', cx);
    tTop.setAttribute('y', cy + 2);
    tTop.setAttribute('text-anchor', 'middle');
    tTop.setAttribute('fill', dark ? '#f8fafc' : '#0f172a');
    tTop.setAttribute('font-size', '18');
    tTop.setAttribute('font-weight', '800');
    tTop.setAttribute('font-family', 'var(--font-mono)');
    tTop.textContent = labelTop;
    svg.appendChild(tTop);

    const tSub = document.createElementNS(SVG_NS, 'text');
    tSub.setAttribute('x', cx);
    tSub.setAttribute('y', cy + 17);
    tSub.setAttribute('text-anchor', 'middle');
    tSub.setAttribute('fill', dark ? '#38bdf8' : '#4f46e5');
    tSub.setAttribute('font-size', '9');
    tSub.setAttribute('font-weight', '700');
    tSub.setAttribute('letter-spacing', '1.4');
    tSub.textContent = labelBottom;
    svg.appendChild(tSub);

    container.innerHTML = '';
    container.appendChild(svg);

    gsap.fromTo(
        bars,
        { opacity: 0.1, scale: 0.85, transformOrigin: 'center' },
        { opacity: 1, scale: 1, duration: 0.45, stagger: 0.014, ease: 'power2.out' }
    );
}

export function renderNumberLine(container, data, testPoint = null, animate = true) {
    if (!container || !data || !data.solution) return;

    const dark = isDarkMode();
    const { solution } = data;
    const criticalPoints = solution.criticalPoints || [];
    const intervals = solution.intervals || [];

    const width = Math.max(container.clientWidth || 640, 320);
    const height = 154;
    const padX = 44;
    const lineY = 76;

    const values = criticalPoints.map((p) => p.value);
    if (testPoint && Number.isFinite(testPoint.x)) {
        values.push(testPoint.x);
    }

    let minX, maxX;
    if (values.length === 0) {
        minX = -6;
        maxX = 6;
    } else {
        const minVal = Math.min(...values, 0);
        const maxVal = Math.max(...values, 0);
        const span = Math.max(maxVal - minVal, 4);
        const margin = Math.max(span * 0.45, 2.5);
        minX = Math.floor(minVal - margin);
        maxX = Math.ceil(maxVal + margin);
    }

    if (maxX - minX < 6) {
        const mid = (minX + maxX) / 2;
        minX = Math.floor(mid - 3);
        maxX = Math.ceil(mid + 3);
    }

    const toPx = (x) => padX + ((x - minX) / (maxX - minX)) * (width - 2 * padX);

    const colors = {
        axis: dark ? 'rgba(148, 163, 184, 0.45)' : '#94a3b8',
        tick: dark ? 'rgba(148, 163, 184, 0.35)' : '#94a3b8',
        tickLabel: dark ? '#94a3b8' : '#475569',
        accent: dark ? '#38bdf8' : '#4f46e5',
        accentGlow: dark ? 'rgba(56, 189, 248, 0.35)' : 'rgba(79, 70, 229, 0.2)',
        accentSoft: dark ? 'rgba(56, 189, 248, 0.16)' : 'rgba(79, 70, 229, 0.14)',
        hollowFill: dark ? '#090e1c' : '#ffffff',
        labelBg: dark ? 'rgba(15, 23, 42, 0.85)' : '#eef2ff',
        labelText: dark ? '#e0f2fe' : '#312e81',
        emptyText: dark ? '#fda4af' : '#b91c1c',
        testOk: '#34d399',
        testFail: '#fb7185',
    };

    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
    svg.setAttribute('class', 'w-full h-auto select-none overflow-visible');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', `Garis bilangan untuk ${solution.intervalNotation}`);

    const defs = document.createElementNS(SVG_NS, 'defs');
    defs.innerHTML = `
        <filter id="nl-glow" x="-30%" y="-30%" width="160%" height="160%">
            <feGaussianBlur stdDeviation="3.5" result="blur" />
            <feMerge>
                <feMergeNode in="blur" />
                <feMergeNode in="SourceGraphic" />
            </feMerge>
        </filter>
    `;
    svg.appendChild(defs);

    const addEl = (tag, attrs = {}, text = null) => {
        const el = document.createElementNS(SVG_NS, tag);
        for (const [k, v] of Object.entries(attrs)) {
            el.setAttribute(k, String(v));
        }
        if (text !== null) el.textContent = text;
        svg.appendChild(el);
        return el;
    };

    addEl('line', {
        x1: padX - 18,
        y1: lineY,
        x2: width - padX + 18,
        y2: lineY,
        stroke: colors.axis,
        'stroke-width': 2,
        'stroke-linecap': 'round',
    });

    addEl('polygon', {
        points: `${padX - 24},${lineY} ${padX - 13},${lineY - 4.5} ${padX - 13},${lineY + 4.5}`,
        fill: colors.axis,
    });
    addEl('polygon', {
        points: `${width - padX + 24},${lineY} ${width - padX + 13},${lineY - 4.5} ${width - padX + 13},${lineY + 4.5}`,
        fill: colors.axis,
    });

    const step = niceStep(maxX - minX, width < 480 ? 6 : 10);
    const firstTick = Math.ceil(minX / step) * step;
    for (let v = firstTick; v <= maxX + 1e-9; v += step) {
        const px = toPx(v);
        const isZero = Math.abs(v) < 1e-9;
        addEl('line', {
            x1: px,
            y1: lineY - (isZero ? 8 : 5),
            x2: px,
            y2: lineY + (isZero ? 8 : 5),
            stroke: isZero ? (dark ? '#cbd5e1' : '#334155') : colors.tick,
            'stroke-width': isZero ? 2 : 1.2,
        });

        const nearCritical = criticalPoints.some((cp) => Math.abs(toPx(cp.value) - px) < 24);
        if (!nearCritical) {
            addEl(
                'text',
                {
                    x: px,
                    y: lineY + 25,
                    'text-anchor': 'middle',
                    fill: colors.tickLabel,
                    'font-size': 11,
                    'font-family': 'var(--font-mono)',
                },
                formatTick(v)
            );
        }
    }

    const animBands = [];
    const animLines = [];
    const animNodes = [];

    if (solution.status === 'empty') {
        addEl(
            'text',
            {
                x: width / 2,
                y: lineY - 26,
                'text-anchor': 'middle',
                fill: colors.emptyText,
                'font-size': 13,
                'font-weight': 600,
            },
            '∅ — Tidak ada daerah penyelesaian pada garis bilangan'
        );
    } else {
        for (const iv of intervals) {
            const x1 = iv.left === null ? padX - 18 : toPx(iv.left);
            const x2 = iv.right === null ? width - padX + 18 : toPx(iv.right);

            if (iv.left !== null && iv.right !== null && Math.abs(iv.left - iv.right) < 1e-8) {
                continue;
            }

            if (solution.status !== 'point') {
                const band = addEl('rect', {
                    x: Math.min(x1, x2),
                    y: lineY - 15,
                    width: Math.max(Math.abs(x2 - x1), 2),
                    height: 30,
                    rx: 7,
                    fill: colors.accentSoft,
                });
                animBands.push(band);

                const solLine = addEl('line', {
                    x1,
                    y1: lineY,
                    x2,
                    y2: lineY,
                    stroke: colors.accent,
                    'stroke-width': 5,
                    'stroke-linecap': 'round',
                    filter: 'url(#nl-glow)',
                });
                animLines.push(solLine);

                if (iv.left === null) {
                    addEl('polygon', {
                        points: `${padX - 27},${lineY} ${padX - 12},${lineY - 7} ${padX - 12},${lineY + 7}`,
                        fill: colors.accent,
                    });
                    addEl(
                        'text',
                        {
                            x: padX - 18,
                            y: lineY - 22,
                            'text-anchor': 'start',
                            fill: colors.accent,
                            'font-size': 12,
                            'font-weight': 700,
                            'font-family': 'var(--font-mono)',
                        },
                        '-∞'
                    );
                }

                if (iv.right === null) {
                    addEl('polygon', {
                        points: `${width - padX + 27},${lineY} ${width - padX + 12},${lineY - 7} ${width - padX + 12},${lineY + 7}`,
                        fill: colors.accent,
                    });
                    addEl(
                        'text',
                        {
                            x: width - padX + 18,
                            y: lineY - 22,
                            'text-anchor': 'end',
                            fill: colors.accent,
                            'font-size': 12,
                            'font-weight': 700,
                            'font-family': 'var(--font-mono)',
                        },
                        '+∞'
                    );
                }
            }
        }

        if (solution.status === 'all_real') {
            addEl(
                'text',
                {
                    x: width / 2,
                    y: lineY - 27,
                    'text-anchor': 'middle',
                    fill: colors.accent,
                    'font-size': 12.5,
                    'font-weight': 600,
                },
                'Seluruh Garis Bilangan Real (ℝ) Terarsir'
            );
        }
    }

    for (const cp of criticalPoints) {
        const cx = toPx(cp.value);

        addEl('line', {
            x1: cx,
            y1: lineY - 22,
            x2: cx,
            y2: lineY + 12,
            stroke: colors.accent,
            'stroke-width': 1.4,
            'stroke-dasharray': '3 3',
            opacity: 0.65,
        });

        addEl('circle', {
            cx,
            cy: lineY,
            r: 13.5,
            fill: colors.accentGlow,
            class: 'animate-pulse-ring',
        });

        const dot = addEl('circle', {
            cx,
            cy: lineY,
            r: 7.5,
            fill: cp.closed ? colors.accent : colors.hollowFill,
            stroke: colors.accent,
            'stroke-width': 3,
            filter: 'url(#nl-glow)',
        });
        animNodes.push(dot);

        const label = cp.display;
        const pillW = Math.max(label.length * 8.5 + 18, 32);
        addEl('rect', {
            x: cx - pillW / 2,
            y: lineY - 47,
            width: pillW,
            height: 22,
            rx: 7,
            fill: colors.labelBg,
            stroke: colors.accent,
            'stroke-width': 1,
        });
        addEl(
            'text',
            {
                x: cx,
                y: lineY - 32,
                'text-anchor': 'middle',
                fill: colors.labelText,
                'font-size': 12,
                'font-weight': 700,
                'font-family': 'var(--font-mono)',
            },
            label
        );

        addEl(
            'text',
            {
                x: cx,
                y: lineY + 43,
                'text-anchor': 'middle',
                fill: colors.accent,
                'font-size': 10.5,
                'font-weight': 600,
            },
            cp.closed ? '● penuh' : '○ kosong'
        );
    }

    if (testPoint && Number.isFinite(testPoint.x)) {
        const tx = toPx(testPoint.x);
        const tColor = testPoint.satisfied ? colors.testOk : colors.testFail;
        addEl('polygon', {
            points: `${tx},${lineY + 11} ${tx - 5},${lineY + 21} ${tx + 5},${lineY + 21}`,
            fill: tColor,
        });
        addEl(
            'text',
            {
                x: tx,
                y: lineY + 59,
                'text-anchor': 'middle',
                fill: tColor,
                'font-size': 11,
                'font-weight': 700,
                'font-family': 'var(--font-mono)',
            },
            `uji x=${testPoint.xDisplay}`
        );
    }

    container.innerHTML = '';
    container.appendChild(svg);

    if (animate) {
        if (animBands.length) {
            gsap.fromTo(
                animBands,
                { opacity: 0, scaleX: 0.25, transformOrigin: 'center' },
                { opacity: 1, scaleX: 1, duration: 0.55, ease: 'power3.out' }
            );
        }
        if (animLines.length) {
            gsap.fromTo(
                animLines,
                { opacity: 0, scaleX: 0.2, transformOrigin: 'center' },
                { opacity: 1, scaleX: 1, duration: 0.5, ease: 'power3.out' }
            );
        }
        if (animNodes.length) {
            gsap.fromTo(
                animNodes,
                { scale: 0, transformOrigin: 'center' },
                { scale: 1, duration: 0.45, stagger: 0.08, ease: 'back.out(1.8)' }
            );
        }
    }
}

export class InequalityGraph {
    constructor(canvas, hoverReadoutEl) {
        this.canvas = canvas;
        this.hoverEl = hoverReadoutEl;
        this.ctx = canvas.getContext('2d');
        this.data = null;
        this.testPoint = null;
        this.zoomFactor = 1;
        this.hoverX = null;
        this.animProgress = 1;
        this.animRaf = null;
        this.pulsePhase = 0;

        this.lhsFn = null;
        this.rhsFn = null;

        this.bounds = { xMin: -6, xMax: 6, yMin: -4, yMax: 8 };

        this.bindEvents();
        this.startPulseLoop();
    }

    startPulseLoop() {
        const loop = (ts) => {
            this.pulsePhase = (ts * 0.0035) % (Math.PI * 2);
            if (this.data && this.animProgress >= 1 && this.data.solution?.criticalPoints?.length > 0) {
                this.draw();
            }
            requestAnimationFrame(loop);
        };
        requestAnimationFrame(loop);
    }

    bindEvents() {
        const updateHover = (clientX) => {
            if (!this.data) return;
            const rect = this.canvas.getBoundingClientRect();
            const px = clientX - rect.left;
            const { xMin, xMax } = this.bounds;
            const x = xMin + (px / rect.width) * (xMax - xMin);
            this.hoverX = x;
            this.draw();
            this.updateHoverReadout(x);
        };

        this.canvas.addEventListener('mousemove', (e) => updateHover(e.clientX));
        this.canvas.addEventListener(
            'touchmove',
            (e) => {
                if (e.touches.length > 0) {
                    updateHover(e.touches[0].clientX);
                }
            },
            { passive: true }
        );

        const clearHover = () => {
            this.hoverX = null;
            this.draw();
            if (this.hoverEl) {
                this.hoverEl.textContent = 'Arahkan kursor atau sentuh grafik untuk inspeksi nilai (x, y)';
            }
        };

        this.canvas.addEventListener('mouseleave', clearHover);
        this.canvas.addEventListener('touchend', clearHover);
    }

    setData(data, testPoint = null, resetZoom = false, animate = true) {
        this.data = data;
        this.testPoint = testPoint;
        if (resetZoom) this.zoomFactor = 1;

        const inp = data.input;
        if (inp.mode === 'general' && inp.lhsNormalized && inp.rhsNormalized) {
            this.lhsFn = buildJsEvaluator(inp.lhsNormalized);
            this.rhsFn = buildJsEvaluator(inp.rhsNormalized);
        } else {
            this.lhsFn = (x) => (inp.type === 'absolute' ? Math.abs(inp.a * x + inp.b) : inp.a * x + inp.b);
            this.rhsFn = () => inp.c;
        }

        this.computeBounds();

        if (animate) {
            this.startRevealAnimation();
        } else {
            this.animProgress = 1;
            this.draw();
        }
    }

    evalLhs(x) {
        if (this.lhsFn) return this.lhsFn(x);
        const inp = this.data.input;
        const raw = inp.a * x + inp.b;
        return inp.type === 'absolute' ? Math.abs(raw) : raw;
    }

    evalRhs(x) {
        if (this.rhsFn) return this.rhsFn(x);
        return this.data.input.c;
    }

    startRevealAnimation() {
        if (this.animRaf) cancelAnimationFrame(this.animRaf);
        const start = performance.now();
        const duration = 560;

        const step = (now) => {
            const t = Math.min((now - start) / duration, 1);
            this.animProgress = 1 - Math.pow(1 - t, 3);
            this.draw();
            if (t < 1) {
                this.animRaf = requestAnimationFrame(step);
            } else {
                this.animProgress = 1;
                this.animRaf = null;
            }
        };

        this.animProgress = 0.02;
        this.animRaf = requestAnimationFrame(step);
    }

    zoomIn() {
        this.zoomFactor = Math.min(this.zoomFactor * 1.35, 8);
        this.computeBounds();
        this.draw();
    }

    zoomOut() {
        this.zoomFactor = Math.max(this.zoomFactor / 1.35, 0.25);
        this.computeBounds();
        this.draw();
    }

    resetView() {
        this.zoomFactor = 1;
        this.computeBounds();
        this.startRevealAnimation();
    }

    computeBounds() {
        if (!this.data) return;
        const { input, solution } = this.data;

        const keyXs = [0];
        if (input.mode !== 'general' && Math.abs(input.a) > 1e-9) {
            keyXs.push(-input.b / input.a);
        }
        for (const cp of solution.criticalPoints || []) {
            keyXs.push(cp.value);
        }
        if (this.testPoint && Number.isFinite(this.testPoint.x)) {
            keyXs.push(this.testPoint.x);
        }

        const xCenter =
            solution.criticalPoints && solution.criticalPoints.length > 0
                ? solution.criticalPoints.reduce((acc, p) => acc + p.value, 0) / solution.criticalPoints.length
                : input.mode !== 'general' && Math.abs(input.a) > 1e-9
                  ? -input.b / input.a
                  : 0;

        const xSpread = Math.max(...keyXs.map((v) => Math.abs(v - xCenter)), 3);
        const halfW = Math.max(xSpread * 1.65, 5) / this.zoomFactor;

        const xMin = xCenter - halfW;
        const xMax = xCenter + halfW;

        const ys = [0];
        for (let i = 0; i <= 40; i++) {
            const x = xMin + (i / 40) * (xMax - xMin);
            const yl = this.evalLhs(x);
            const yr = this.evalRhs(x);
            if (Number.isFinite(yl) && Math.abs(yl) < 50) ys.push(yl);
            if (Number.isFinite(yr) && Math.abs(yr) < 50) ys.push(yr);
        }

        const yLow = Math.min(...ys, -2);
        const yHigh = Math.max(...ys, 2);
        const ySpan = Math.max(yHigh - yLow, 6);
        const yPad = ySpan * 0.18;

        this.bounds = {
            xMin,
            xMax,
            yMin: yLow - yPad,
            yMax: yHigh + yPad,
        };
    }

    updateHoverReadout(x) {
        if (!this.hoverEl || !this.data) return;
        const { operator, operatorSymbol, lhsExpression, rhsExpression, c } = this.data.input;
        const yl = this.evalLhs(x);
        const yr = this.evalRhs(x);

        if (!Number.isFinite(yl) || !Number.isFinite(yr)) {
            this.hoverEl.innerHTML = `<span class="math-font font-semibold">x = ${x.toFixed(2)}</span> · <span class="text-amber-500 font-semibold">Tak terdefinisi pada domain</span>`;
            return;
        }

        const ok = compareNumeric(yl, operator, yr);
        const rhsLabel = rhsExpression ?? String(c);

        this.hoverEl.innerHTML = `<span class="math-font font-semibold">x = ${x.toFixed(2)}</span> · <span class="math-font">kiri = ${yl.toFixed(2)}</span> ${operatorSymbol} <span class="math-font">${rhsLabel} (${yr.toFixed(2)})</span> → <span class="font-bold ${ok ? 'text-emerald-500 dark:text-emerald-400' : 'text-rose-500 dark:text-rose-400'}">${ok ? 'MEMENUHI' : 'TIDAK MEMENUHI'}</span>`;
    }

    draw() {
        if (!this.data) return;

        const dpr = window.devicePixelRatio || 1;
        const cssW = Math.max(this.canvas.clientWidth || 600, 280);
        const cssH = Math.max(this.canvas.clientHeight || 310, 240);

        if (this.canvas.width !== Math.round(cssW * dpr) || this.canvas.height !== Math.round(cssH * dpr)) {
            this.canvas.width = Math.round(cssW * dpr);
            this.canvas.height = Math.round(cssH * dpr);
        }

        const ctx = this.ctx;
        ctx.save();
        ctx.scale(dpr, dpr);

        const dark = isDarkMode();
        const prog = this.animProgress;
        const { xMin, xMax, yMin, yMax } = this.bounds;
        const toPxX = (x) => ((x - xMin) / (xMax - xMin)) * cssW;
        const toPxY = (y) => cssH - ((y - yMin) / (yMax - yMin)) * cssH;

        const palette = {
            bg: dark ? 'rgba(7, 12, 26, 0.55)' : 'rgba(255, 255, 255, 0.58)',
            gridMinor: dark ? 'rgba(148, 163, 184, 0.07)' : 'rgba(148, 163, 184, 0.18)',
            axis: dark ? 'rgba(148, 163, 184, 0.5)' : '#64748b',
            axisText: dark ? '#94a3b8' : '#475569',
            solutionBand: dark ? `rgba(52, 211, 153, ${0.1 * prog})` : `rgba(16, 185, 129, ${0.12 * prog})`,
            solutionXAxis: dark ? '#34d399' : '#059669',
            fnLine: dark ? '#38bdf8' : '#4f46e5',
            cLine: dark ? '#fb7185' : '#ea580c',
            hollowFill: dark ? '#080e1d' : '#ffffff',
            crosshair: dark ? 'rgba(226, 232, 240, 0.35)' : 'rgba(15, 23, 42, 0.25)',
        };

        ctx.clearRect(0, 0, cssW, cssH);
        ctx.fillStyle = palette.bg;
        ctx.fillRect(0, 0, cssW, cssH);

        // 1. Grid
        const xStep = niceStep(xMax - xMin, cssW < 450 ? 6 : 10);
        const yStep = niceStep(yMax - yMin, 7);

        ctx.strokeStyle = palette.gridMinor;
        ctx.lineWidth = 1;

        for (let x = Math.ceil(xMin / xStep) * xStep; x <= xMax; x += xStep) {
            const px = toPxX(x);
            ctx.beginPath();
            ctx.moveTo(px, 0);
            ctx.lineTo(px, cssH);
            ctx.stroke();
        }

        for (let y = Math.ceil(yMin / yStep) * yStep; y <= yMax; y += yStep) {
            const py = toPxY(y);
            ctx.beginPath();
            ctx.moveTo(0, py);
            ctx.lineTo(cssW, py);
            ctx.stroke();
        }

        // 2. Vertical Solution Band
        const { solution, input } = this.data;
        if (solution.status !== 'empty' && solution.status !== 'point') {
            ctx.fillStyle = palette.solutionBand;
            for (const iv of solution.intervals) {
                if (iv.left !== null && iv.right !== null && Math.abs(iv.left - iv.right) < 1e-8) {
                    continue;
                }
                const leftPx = iv.left === null ? 0 : Math.max(0, toPxX(iv.left));
                const rightPx = iv.right === null ? cssW : Math.min(cssW, toPxX(iv.right));
                if (rightPx > leftPx) {
                    ctx.fillRect(leftPx, 0, rightPx - leftPx, cssH);
                }
            }
        }

        // 3. Axes
        const zeroX = toPxX(0);
        const zeroY = toPxY(0);

        ctx.strokeStyle = palette.axis;
        ctx.lineWidth = 1.5;

        if (zeroY >= 0 && zeroY <= cssH) {
            ctx.beginPath();
            ctx.moveTo(0, zeroY);
            ctx.lineTo(cssW, zeroY);
            ctx.stroke();
        }
        if (zeroX >= 0 && zeroX <= cssW) {
            ctx.beginPath();
            ctx.moveTo(zeroX, 0);
            ctx.lineTo(zeroX, cssH);
            ctx.stroke();
        }

        ctx.fillStyle = palette.axisText;
        ctx.font = '11px "JetBrains Mono", monospace';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';

        const xLabelY = Math.min(Math.max(zeroY + 6, 8), cssH - 18);
        for (let x = Math.ceil(xMin / xStep) * xStep; x <= xMax; x += xStep) {
            if (Math.abs(x) < 1e-9) continue;
            const px = toPxX(x);
            if (px > 16 && px < cssW - 16) {
                ctx.fillText(formatTick(x), px, xLabelY);
            }
        }

        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        const yLabelX = Math.min(Math.max(zeroX - 6, 30), cssW - 6);
        for (let y = Math.ceil(yMin / yStep) * yStep; y <= yMax; y += yStep) {
            if (Math.abs(y) < 1e-9) continue;
            const py = toPxY(y);
            if (py > 14 && py < cssH - 14) {
                ctx.fillText(formatTick(y), yLabelX, py);
            }
        }

        // 4. Luminous x-axis solution bars
        if (zeroY >= -12 && zeroY <= cssH + 12 && solution.status !== 'empty') {
            const clampedY = Math.min(Math.max(zeroY, 6), cssH - 6);
            if (solution.status !== 'point') {
                ctx.save();
                ctx.strokeStyle = palette.solutionXAxis;
                ctx.lineWidth = 5.5;
                ctx.lineCap = 'round';
                ctx.shadowColor = palette.solutionXAxis;
                ctx.shadowBlur = dark ? 14 : 4;
                for (const iv of solution.intervals) {
                    if (iv.left !== null && iv.right !== null && Math.abs(iv.left - iv.right) < 1e-8) {
                        continue;
                    }
                    const x1 = iv.left === null ? 0 : toPxX(iv.left);
                    const x2 = iv.right === null ? cssW : toPxX(iv.right);
                    const animX2 = x1 + (x2 - x1) * prog;
                    ctx.beginPath();
                    ctx.moveTo(x1, clampedY);
                    ctx.lineTo(animX2, clampedY);
                    ctx.stroke();
                }
                ctx.restore();
            }

            for (const cp of solution.criticalPoints || []) {
                const cx = toPxX(cp.value);
                ctx.beginPath();
                ctx.arc(cx, clampedY, 5.5, 0, Math.PI * 2);
                ctx.fillStyle = cp.closed ? palette.solutionXAxis : palette.hollowFill;
                ctx.fill();
                ctx.lineWidth = 2.5;
                ctx.strokeStyle = palette.solutionXAxis;
                ctx.stroke();
            }
        }

        // 5. Plot RHS(x) (dashed line/curve)
        const totalSamples = 320;
        const maxSample = Math.max(1, Math.floor(totalSamples * prog));

        ctx.save();
        ctx.strokeStyle = palette.cLine;
        ctx.lineWidth = 2.2;
        ctx.setLineDash([7, 5]);
        ctx.shadowColor = palette.cLine;
        ctx.shadowBlur = dark ? 10 : 0;
        ctx.beginPath();
        let rhsStarted = false;
        let lastPyRhs = null;
        for (let i = 0; i <= maxSample; i++) {
            const x = xMin + (i / totalSamples) * (xMax - xMin);
            const yr = this.evalRhs(x);
            if (!Number.isFinite(yr)) {
                rhsStarted = false;
                lastPyRhs = null;
                continue;
            }
            const px = toPxX(x);
            const py = toPxY(yr);
            if (!rhsStarted || (lastPyRhs !== null && Math.abs(py - lastPyRhs) > cssH * 0.9)) {
                ctx.moveTo(px, py);
                rhsStarted = true;
            } else {
                ctx.lineTo(px, py);
            }
            lastPyRhs = py;
        }
        ctx.stroke();
        ctx.restore();

        // RHS Pill
        const rhsLabelText = `y = ${input.rhsExpression ?? input.c}`;
        ctx.font = '600 11.5px "JetBrains Mono", monospace';
        const tw = ctx.measureText(rhsLabelText).width + 14;
        const rhsEndY = this.evalRhs(xMax);
        const cyLabel = Number.isFinite(rhsEndY) ? toPxY(rhsEndY) : 24;
        const lx = cssW - tw - 10;
        const ly = Math.max(8, Math.min(cyLabel - 24, cssH - 28));
        ctx.fillStyle = dark ? 'rgba(251, 113, 133, 0.18)' : 'rgba(255, 237, 213, 0.92)';
        ctx.strokeStyle = palette.cLine;
        ctx.lineWidth = 1;
        roundRect(ctx, lx, ly, tw, 20, 6);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = palette.cLine;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(rhsLabelText, lx + tw / 2, ly + 10);

        // 6. Plot LHS(x) curve with discontinuity protection
        ctx.save();
        ctx.strokeStyle = palette.fnLine;
        ctx.lineWidth = 3;
        ctx.lineJoin = 'round';
        ctx.shadowColor = palette.fnLine;
        ctx.shadowBlur = dark ? 14 : 3;
        ctx.beginPath();
        let started = false;
        let lastPy = null;
        for (let i = 0; i <= maxSample; i++) {
            const x = xMin + (i / totalSamples) * (xMax - xMin);
            const y = this.evalLhs(x);
            if (!Number.isFinite(y)) {
                started = false;
                lastPy = null;
                continue;
            }
            const px = toPxX(x);
            const py = toPxY(y);
            if (!started || (lastPy !== null && Math.abs(py - lastPy) > cssH * 0.9)) {
                ctx.moveTo(px, py);
                started = true;
            } else {
                ctx.lineTo(px, py);
            }
            lastPy = py;
        }
        ctx.stroke();
        ctx.restore();

        // Function pill
        const fnText =
            input.mode === 'general'
                ? `y = ${input.lhsExpression}`
                : input.type === 'absolute'
                  ? `y = |${input.lhsExpression}|`
                  : `y = ${input.lhsExpression}`;
        ctx.font = '600 12px "JetBrains Mono", monospace';
        const fw = Math.min(ctx.measureText(fnText).width + 16, cssW - 40);
        ctx.fillStyle = dark ? 'rgba(56, 189, 248, 0.15)' : 'rgba(238, 242, 255, 0.92)';
        ctx.strokeStyle = palette.fnLine;
        ctx.lineWidth = 1;
        roundRect(ctx, 10, 10, fw, 24, 7);
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = dark ? '#bae6fd' : '#3730a3';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(fnText, 10 + fw / 2, 22);

        // 7. Critical points on curve
        if (prog > 0.65) {
            const pulse = 1 + Math.sin(this.pulsePhase) * 0.25;
            for (const cp of solution.criticalPoints || []) {
                const px = toPxX(cp.value);
                const yr = this.evalRhs(cp.value);
                const yl = this.evalLhs(cp.value);
                const yVal = Number.isFinite(yl) && Number.isFinite(yr) && Math.abs(yl - yr) < 1e-3 ? yr : yl;

                if (Number.isFinite(yVal)) {
                    const py = toPxY(yVal);
                    if (py >= -20 && py <= cssH + 20) {
                        if (zeroY >= 0 && zeroY <= cssH) {
                            ctx.save();
                            ctx.strokeStyle = palette.solutionXAxis;
                            ctx.lineWidth = 1.4;
                            ctx.setLineDash([4, 4]);
                            ctx.beginPath();
                            ctx.moveTo(px, py);
                            ctx.lineTo(px, zeroY);
                            ctx.stroke();
                            ctx.restore();
                        }

                        ctx.beginPath();
                        ctx.arc(px, py, 11 * pulse, 0, Math.PI * 2);
                        ctx.fillStyle = dark ? 'rgba(56, 189, 248, 0.22)' : 'rgba(79, 70, 229, 0.16)';
                        ctx.fill();

                        ctx.beginPath();
                        ctx.arc(px, py, 6, 0, Math.PI * 2);
                        ctx.fillStyle = cp.closed ? palette.fnLine : palette.hollowFill;
                        ctx.fill();
                        ctx.lineWidth = 2.6;
                        ctx.strokeStyle = palette.fnLine;
                        ctx.stroke();
                    }
                }
            }
        }

        // 8. Test Point on curve
        if (this.testPoint && Number.isFinite(this.testPoint.x)) {
            const tx = this.testPoint.x;
            const ty = this.evalLhs(tx);
            if (Number.isFinite(ty)) {
                const px = toPxX(tx);
                const py = toPxY(ty);
                const color = this.testPoint.satisfied ? '#34d399' : '#fb7185';

                ctx.beginPath();
                ctx.arc(px, py, 11, 0, Math.PI * 2);
                ctx.fillStyle = this.testPoint.satisfied ? 'rgba(52, 211, 153, 0.25)' : 'rgba(251, 113, 133, 0.25)';
                ctx.fill();

                ctx.beginPath();
                ctx.arc(px, py, 6.5, 0, Math.PI * 2);
                ctx.fillStyle = color;
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = '#ffffff';
                ctx.stroke();
            }
        }

        // 9. Hover crosshair
        if (this.hoverX !== null) {
            const hx = this.hoverX;
            const hy = this.evalLhs(hx);
            const px = toPxX(hx);

            ctx.save();
            ctx.strokeStyle = palette.crosshair;
            ctx.lineWidth = 1;
            ctx.setLineDash([4, 4]);
            ctx.beginPath();
            ctx.moveTo(px, 0);
            ctx.lineTo(px, cssH);
            ctx.stroke();
            ctx.restore();

            if (Number.isFinite(hy)) {
                const py = toPxY(hy);
                ctx.beginPath();
                ctx.arc(px, py, 5, 0, Math.PI * 2);
                ctx.fillStyle = palette.fnLine;
                ctx.fill();
                ctx.lineWidth = 2;
                ctx.strokeStyle = '#ffffff';
                ctx.stroke();
            }
        }

        ctx.restore();
    }
}

function compareNumeric(lhs, operator, rhs) {
    const eps = 1e-12;
    switch (operator) {
        case '<':
            return lhs < rhs - eps;
        case '<=':
            return lhs <= rhs + eps;
        case '>':
            return lhs > rhs + eps;
        case '>=':
            return lhs >= rhs - eps;
        default:
            return false;
    }
}

function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}
