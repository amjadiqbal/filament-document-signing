<style @if ($nonce) nonce="{{ $nonce }}" @endif>
@font-face {
    font-family: "DS Signature";
    src: url("{{ route('document-signing.font') }}") format("truetype");
    font-display: block;
}
:root {
    --ink: {{ $accent }};
    --ink-press: color-mix(in oklab, var(--ink) 82%, #000);
    --ink-soft: color-mix(in oklab, var(--ink) 9%, #fff);
    --pen: #1e2f6b;
    --desk: #eef1f5;
    --paper: #ffffff;
    --text: #0f172a;
    --muted: #4a5568;
    --line: #d5dbe4;
    --line-strong: #aeb8c6;
    --danger: #c81e1e;
    --success: #0f7b4a;
    --radius: 10px;
    --font: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    --ease: cubic-bezier(.16, 1, .3, 1);
}
*, *::before, *::after { box-sizing: border-box; }
[hidden] { display: none !important; }
html { -webkit-text-size-adjust: 100%; -webkit-tap-highlight-color: transparent; }
button, a, summary, label, input[type="checkbox"] { touch-action: manipulation; }
body {
    margin: 0; background: var(--desk); color: var(--text);
    font: 400 1rem/1.5 var(--font); font-feature-settings: "cv11", "ss01";
    caret-color: var(--ink);
}
::selection { background: color-mix(in oklab, var(--ink) 22%, #fff); color: var(--text); }
:focus-visible { outline: 3px solid color-mix(in oklab, var(--ink) 70%, #fff); outline-offset: 2px; }
.num { font-variant-numeric: tabular-nums; letter-spacing: .02em; }
.skip { position: absolute; left: 1rem; top: -4rem; z-index: 10; background: var(--paper); color: var(--text); padding: .75rem 1rem; border-radius: var(--radius); }
.skip:focus { top: 1rem; }

.bar { background: var(--paper); border-bottom: 1px solid var(--line); }
.bar__inner { max-width: 1320px; margin: 0 auto; padding: .875rem 1.25rem; display: flex; justify-content: space-between; gap: 1rem; align-items: center; }
.bar__app { font-weight: 600; letter-spacing: -.005em; }
.bar__ref { color: var(--muted); font-size: .875rem; }

.layout { max-width: 1320px; margin: 0 auto; padding: 1.5rem 1.25rem 3rem; display: grid; gap: 1.5rem; grid-template-columns: minmax(0, 1fr) 400px; align-items: start; }
.desk__head { margin-bottom: 1rem; }
.title { margin: 0; overflow-wrap: anywhere; font-size: 1.5rem; line-height: 1.25; font-weight: 650; letter-spacing: -.015em; text-wrap: balance; }
.meta { margin: .375rem 0 0; color: var(--muted); font-size: .9375rem; }
.paper { background: var(--paper); border-radius: 4px; box-shadow: 0 1px 2px rgba(15, 23, 42, .06), 0 12px 32px -12px rgba(15, 23, 42, .18); overflow: hidden; }
.paper__frame { display: block; width: 100%; height: calc(100vh - 13rem); min-height: 520px; border: 0; background: var(--paper); }
.desk__open { margin: .75rem 0 0; font-size: .9375rem; }
.link { color: var(--ink); text-decoration: underline; text-underline-offset: .2em; text-decoration-thickness: 1px; }
.link:hover { text-decoration-thickness: 2px; }

.rail { position: sticky; top: 1.5rem; background: var(--paper); border: 1px solid var(--line); border-radius: var(--radius); padding: 1.5rem; outline: none; }
.note { margin: 0 0 1.25rem; padding: 0 0 1.25rem; border-bottom: 1px solid var(--line); }
.note__label { margin: 0 0 .25rem; font-size: .875rem; color: var(--muted); }
.note__body { margin: 0; white-space: pre-line; overflow-wrap: anywhere; }

.form { display: grid; gap: 1.25rem; }
.group { border: 0; margin: 0; padding: 0; display: grid; gap: .875rem; min-width: 0; }
.group__title { padding: 0; margin: 0 0 .125rem; font-weight: 650; font-size: 1.0625rem; letter-spacing: -.01em; }
.field { display: grid; gap: .375rem; }
.field label { font-size: .9375rem; font-weight: 550; }
.field input, .field textarea {
    width: 100%; font: inherit; color: var(--text); background: var(--paper);
    border: 1px solid var(--line-strong); border-radius: 8px; padding: .6875rem .75rem; min-height: 44px;
    transition: border-color .15s var(--ease), box-shadow .15s var(--ease);
}
.field input:hover, .field textarea:hover { border-color: #8994a5; }
.field input:focus, .field textarea:focus { outline: none; border-color: var(--ink); box-shadow: 0 0 0 3px color-mix(in oklab, var(--ink) 22%, transparent); }
.field [aria-invalid="true"] { border-color: var(--danger); }
.field__hint { margin: 0; font-size: .875rem; color: var(--muted); }
.field__error { margin: 0; font-size: .875rem; color: var(--danger); font-weight: 550; }

.tabs { display: inline-grid; grid-auto-flow: column; grid-auto-columns: 1fr; background: var(--desk); border-radius: 8px; padding: 3px; justify-self: start; }
.tabs button { font: inherit; font-size: .9375rem; font-weight: 550; color: var(--muted); background: transparent; border: 0; border-radius: 6px; min-height: 44px; padding: 0 1.25rem; cursor: pointer; transition: background .15s var(--ease), color .15s var(--ease); }
.tabs button:hover { color: var(--text); }
.tabs button[aria-selected="true"] { background: var(--paper); color: var(--text); box-shadow: 0 1px 2px rgba(15, 23, 42, .12); }

.pad { display: grid; gap: .625rem; }
.pad__surface { position: relative; height: 168px; border: 1px solid var(--line-strong); border-radius: 8px; background: #fbfcfd; overflow: hidden; touch-action: none; }
.pad__surface:focus-within { border-color: var(--ink); }
.pad__canvas { position: absolute; inset: 0; width: 100%; height: 100%; cursor: crosshair; }
.pad__line { position: absolute; left: 1.25rem; right: 1.25rem; bottom: 2.75rem; border-bottom: 1px solid var(--line-strong); pointer-events: none; }
.pad__x { position: absolute; left: 0; bottom: .125rem; color: var(--muted); font-size: 1.125rem; line-height: 1; }
.pad__hint { position: absolute; left: 0; right: 0; bottom: .875rem; text-align: center; color: var(--muted); font-size: .875rem; pointer-events: none; transition: opacity .2s var(--ease); }
.pad__surface.is-inked .pad__hint { opacity: 0; }
.pad__surface--preview { display: flex; align-items: flex-end; padding: 0 1.5rem 2.6rem 2.75rem; }
.pad__typed { font-family: "DS Signature", "Snell Roundhand", "Segoe Script", serif; font-size: 3.25rem; line-height: 1; color: var(--pen); white-space: nowrap; overflow: hidden; text-overflow: clip; }
.pad__tools { display: flex; gap: .5rem; justify-content: flex-end; }

.consent { display: grid; grid-template-columns: auto 1fr; gap: .75rem; align-items: start; padding: 1rem; background: var(--desk); border-radius: 8px; }
.consent input { width: 22px; height: 22px; margin: .0625rem 0 0; accent-color: var(--ink); }
.consent label { font-size: .9375rem; line-height: 1.5; }

.primary, .danger, .ghost {
    font: inherit; font-weight: 600; border-radius: 8px; cursor: pointer; min-height: 44px;
    display: inline-flex; align-items: center; justify-content: center; gap: .5rem; text-decoration: none;
    transition: background .15s var(--ease), transform .12s var(--ease), box-shadow .15s var(--ease), border-color .15s var(--ease);
}
.primary { width: 100%; min-height: 50px; font-size: 1.0625rem; color: #fff; background: var(--ink); border: 0; box-shadow: 0 1px 2px rgba(15, 23, 42, .15); }
.primary:hover { background: var(--ink-press); }
.primary:active { transform: translateY(1px); box-shadow: none; }
.primary[disabled] { opacity: .65; cursor: progress; }
.danger { color: #fff; background: var(--danger); border: 0; padding: 0 1.125rem; }
.danger:hover { background: #e02424; }
.danger:active, .ghost:active { transform: translateY(1px); }
.ghost { color: var(--text); background: var(--paper); border: 1px solid var(--line-strong); padding: 0 .875rem; font-weight: 550; font-size: .9375rem; }
.ghost:hover:not([disabled]) { border-color: #8994a5; background: #f7f9fb; }
.ghost[disabled] { color: #8a94a3; cursor: not-allowed; }
.fineprint { margin: -.25rem 0 0; font-size: .8125rem; color: var(--muted); text-align: center; }

.alert { margin: 0; padding: .875rem 1rem; border: 1px solid color-mix(in oklab, var(--danger) 45%, #fff); background: #fff5f5; border-radius: 8px; color: var(--danger); outline: none; }
.alert__title { margin: 0 0 .25rem; font-weight: 650; }
.alert ul { margin: 0; padding-left: 1.125rem; }

.decline { margin-top: 1.25rem; border-top: 1px solid var(--line); padding-top: 1rem; }
.decline summary { cursor: pointer; color: var(--muted); font-size: .9375rem; min-height: 44px; display: flex; align-items: center; width: fit-content; }
.decline summary:hover { color: var(--danger); }
.decline__form { display: grid; gap: .875rem; margin-top: .5rem; }
.decline__form .danger { justify-self: start; }

.state { display: grid; gap: .5rem; }
.state__title { margin: 0; font-size: 1.25rem; font-weight: 650; letter-spacing: -.01em; }
.state__body { margin: 0 0 .75rem; color: var(--muted); }
.state--signed .state__title, .state--completed .state__title { color: var(--success); }
.state--you-declined .state__title, .state--declined .state__title { color: var(--danger); }
.people { list-style: none; margin: 1.25rem 0 0; padding: 0; border-top: 1px solid var(--line); }
.people__row { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .75rem 0; border-bottom: 1px solid var(--line); }
.people__name { overflow-wrap: anywhere; }
.chip { font-size: .8125rem; font-weight: 600; padding: .1875rem .625rem; border-radius: 999px; background: var(--desk); color: var(--muted); white-space: nowrap; }
.chip--signed { background: #e7f6ee; color: var(--success); }
.chip--declined { background: #fdecec; color: var(--danger); }
.chip--sent, .chip--viewed { background: var(--ink-soft); color: var(--ink-press); }
.about { margin: 1.25rem 0 0; font-size: .8125rem; color: var(--muted); line-height: 1.5; }

@media (max-width: 1023px) {
    .layout { grid-template-columns: minmax(0, 1fr); padding-top: 1.25rem; }
    .rail { position: static; }
    .paper__frame { height: 62vh; min-height: 380px; }
}
/* Phones: most mobile browsers can't show a PDF inside a page, so offer it as one clear button
   and keep the signing form on the first screen. */
@media (max-width: 640px) {
    .paper { display: none; }
    .desk__head { margin-bottom: .875rem; }
    .desk__open { margin: 0; }
    .desk__open .link {
        display: flex; align-items: center; justify-content: center; min-height: 48px; padding: 0 1rem;
        border: 1px solid var(--line-strong); border-radius: 8px; background: var(--paper);
        font-weight: 600; text-decoration: none; color: var(--ink);
    }
    .desk__open .link:active { background: var(--ink-soft); }
}
@media (max-width: 480px) {
    .bar__inner, .layout { padding-left: 1rem; padding-right: 1rem; }
    .rail { padding: 1.25rem 1rem; }
    .title { font-size: 1.3125rem; }
    .tabs { justify-self: stretch; }
    .decline__form .danger { justify-self: stretch; }
}
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { transition-duration: 0s !important; }
}
</style>
