<script @if ($nonce) nonce="{{ $nonce }}" @endif>
(() => {
    const form = document.querySelector('[data-sign-form]');
    if (!form) return;

    const PEN = '#1e2f6b';
    const EXPORT_W = 900, EXPORT_H = 300;
    const canvas = form.querySelector('[data-canvas]');
    const surface = canvas.parentElement;
    const ctx = canvas.getContext('2d');
    const undoBtn = form.querySelector('[data-undo]');
    const clearBtn = form.querySelector('[data-clear]');
    const methodInput = form.querySelector('[data-method]');
    const signatureInput = form.querySelector('[data-signature]');
    const typed = form.querySelector('[data-typed]');
    const preview = form.querySelector('[data-typed-preview]');
    const nameInput = form.querySelector('[data-name]');
    const padError = form.querySelector('[data-pad-error]');
    const submit = form.querySelector('[data-submit]');
    const tabs = [...form.querySelectorAll('[data-tab]')];
    let strokes = [];
    let current = null;
    let typedTouched = false;

    // ---- Drawing -------------------------------------------------------------------------
    const resize = () => {
        const r = canvas.getBoundingClientRect();
        const dpr = Math.max(1, window.devicePixelRatio || 1);
        canvas.width = Math.round(r.width * dpr);
        canvas.height = Math.round(r.height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        redraw(ctx, r.width, r.height, 1);
    };

    const drawStroke = (c, pts, scale) => {
        if (pts.length === 1) {
            c.beginPath();
            c.arc(pts[0].x * scale, pts[0].y * scale, 1.3 * scale, 0, Math.PI * 2);
            c.fill();
            return;
        }
        c.beginPath();
        c.moveTo(pts[0].x * scale, pts[0].y * scale);
        for (let i = 1; i < pts.length - 1; i++) {
            const mx = (pts[i].x + pts[i + 1].x) / 2, my = (pts[i].y + pts[i + 1].y) / 2;
            c.quadraticCurveTo(pts[i].x * scale, pts[i].y * scale, mx * scale, my * scale);
        }
        const last = pts[pts.length - 1];
        c.lineTo(last.x * scale, last.y * scale);
        c.stroke();
    };

    const style = (c, scale) => {
        c.strokeStyle = PEN; c.fillStyle = PEN;
        c.lineWidth = 2.4 * scale; c.lineCap = 'round'; c.lineJoin = 'round';
    };

    function redraw(c, w, h, scale) {
        c.clearRect(0, 0, w * scale, h * scale);
        style(c, scale);
        strokes.forEach((s) => drawStroke(c, s, scale));
    }

    const point = (e) => {
        const r = canvas.getBoundingClientRect();
        return { x: e.clientX - r.left, y: e.clientY - r.top };
    };

    const sync = () => {
        surface.classList.toggle('is-inked', strokes.length > 0);
        undoBtn.disabled = clearBtn.disabled = strokes.length === 0;
        if (strokes.length) padError.hidden = true;
    };

    canvas.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return;
        canvas.setPointerCapture(e.pointerId);
        current = [point(e)];
        strokes.push(current);
        redraw(ctx, canvas.clientWidth, canvas.clientHeight, 1);
        e.preventDefault();
    });
    canvas.addEventListener('pointermove', (e) => {
        if (!current) return;
        const events = e.getCoalescedEvents ? e.getCoalescedEvents() : [e];
        events.forEach((ev) => current.push(point(ev)));
        redraw(ctx, canvas.clientWidth, canvas.clientHeight, 1);
    });
    const end = () => { if (current) { current = null; sync(); } };
    canvas.addEventListener('pointerup', end);
    canvas.addEventListener('pointercancel', end);
    canvas.addEventListener('pointerleave', end);

    undoBtn.addEventListener('click', () => { strokes.pop(); redraw(ctx, canvas.clientWidth, canvas.clientHeight, 1); sync(); });
    clearBtn.addEventListener('click', () => { strokes = []; redraw(ctx, canvas.clientWidth, canvas.clientHeight, 1); sync(); });

    // ---- Typed ---------------------------------------------------------------------------
    const renderPreview = () => { preview.textContent = typed.value.trim(); };
    typed.addEventListener('input', () => { typedTouched = true; renderPreview(); padError.hidden = true; });
    nameInput.addEventListener('input', () => { if (!typedTouched) { typed.value = nameInput.value; renderPreview(); } });
    renderPreview();

    // ---- Tabs (arrow keys move between them) ---------------------------------------------
    const select = (method, focus) => {
        tabs.forEach((tab) => {
            const on = tab.dataset.tab === method;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.tabIndex = on ? 0 : -1;
            form.querySelector(`[data-panel="${tab.dataset.tab}"]`).hidden = !on;
            if (on && focus) tab.focus();
        });
        methodInput.value = method;
        padError.hidden = true;
        if (method === 'drawn') requestAnimationFrame(resize);
    };
    tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(tab.dataset.tab, false));
        tab.addEventListener('keydown', (e) => {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            e.preventDefault();
            select(tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length].dataset.tab, true);
        });
    });

    // ---- Export to PNG -------------------------------------------------------------------
    const exportDrawn = () => {
        const out = document.createElement('canvas');
        out.width = EXPORT_W; out.height = EXPORT_H;
        const c = out.getContext('2d');
        const scale = Math.min(EXPORT_W / canvas.clientWidth, EXPORT_H / canvas.clientHeight);
        style(c, scale);
        strokes.forEach((s) => drawStroke(c, s, scale));
        return out.toDataURL('image/png');
    };

    const exportTyped = async (text) => {
        try { await document.fonts.load('120px "DS Signature"'); } catch (e) {}
        const out = document.createElement('canvas');
        out.width = EXPORT_W; out.height = EXPORT_H;
        const c = out.getContext('2d');
        let size = 150;
        c.font = `${size}px "DS Signature", "Snell Roundhand", "Segoe Script", serif`;
        while (c.measureText(text).width > EXPORT_W - 60 && size > 40) {
            size -= 6;
            c.font = `${size}px "DS Signature", "Snell Roundhand", "Segoe Script", serif`;
        }
        c.fillStyle = PEN;
        c.textBaseline = 'alphabetic';
        c.fillText(text, 30, EXPORT_H * 0.68);
        return out.toDataURL('image/png');
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const method = methodInput.value;
        const text = typed.value.trim();

        // Native checks first (name, email, consent), so the drawing is never lost to a reload.
        if (!form.reportValidity()) return;

        if ((method === 'drawn' && strokes.length === 0) || (method === 'typed' && text.length < 2)) {
            padError.hidden = false;
            (method === 'drawn' ? form.querySelector('[data-tab="drawn"]') : typed).focus();
            const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            padError.scrollIntoView({ block: 'center', behavior: still ? 'auto' : 'smooth' });
            return;
        }

        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        const label = submit.querySelector('[data-submit-label]');
        if (label && label.dataset.busyLabel) label.textContent = label.dataset.busyLabel;
        signatureInput.value = method === 'drawn' ? exportDrawn() : await exportTyped(text);
        form.submit();
    });

    // A server error under a field goes away once the signer changes that field.
    form.querySelectorAll('[aria-invalid="true"]').forEach((field) => {
        field.addEventListener('input', () => {
            field.removeAttribute('aria-invalid');
            const err = document.getElementById(field.id + '-error');
            if (err) err.hidden = true;
        }, { once: true });
        field.addEventListener('change', () => field.dispatchEvent(new Event('input')), { once: true });
    });

    // Back/forward cache: a restored page must be usable again.
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        submit.disabled = false;
        submit.removeAttribute('aria-busy');
        const label = submit.querySelector('[data-submit-label]');
        if (label) label.textContent = @json(__('filament-document-signing::signing.signer.sign_button'));
    });

    window.addEventListener('resize', resize);
    resize();
    select(methodInput.value === 'typed' ? 'typed' : 'drawn', false);

    const summary = document.querySelector('[data-error-summary]');
    if (summary) summary.focus();
})();
</script>
