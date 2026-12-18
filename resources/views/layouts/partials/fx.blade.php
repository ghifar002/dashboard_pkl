{{-- Tema gradasi navy + animasi. Dipakai lewat layouts.partials.head. Semua gerakan dimatikan bila pengguna memilih "kurangi gerakan". --}}
<style>
    /* ---------- Latar gradasi ---------- */
    body { background-color: rgb(var(--surface)); min-height: 100vh; }

    .dark body {
        background-image:
            radial-gradient(60rem 36rem at 88% -10%, rgb(37 99 235 / .32), transparent 60%),
            radial-gradient(50rem 34rem at -10% 110%, rgb(99 70 229 / .24), transparent 58%),
            linear-gradient(180deg, #0b1236 0%, #070b1e 55%);
        background-attachment: fixed;
    }
    html:not(.dark) body {
        background-image:
            radial-gradient(55rem 32rem at 88% -8%, rgb(37 99 235 / .10), transparent 60%),
            radial-gradient(45rem 30rem at -8% 108%, rgb(99 102 241 / .08), transparent 55%),
            linear-gradient(180deg, #eaf0ff 0%, #f6f8fd 55%);
        background-attachment: fixed;
    }

    /* Cahaya lembut yang bergeser pelan di belakang konten. */
    body::before {
        content: '';
        position: fixed;
        inset: -20%;
        z-index: -1;
        pointer-events: none;
        background:
            radial-gradient(28rem 28rem at 70% 20%, rgb(59 130 246 / .16), transparent 60%),
            radial-gradient(24rem 24rem at 20% 75%, rgb(139 92 246 / .13), transparent 60%);
        animation: drift 28s ease-in-out infinite alternate;
    }
    html:not(.dark) body::before { opacity: .45; }

    /* ---------- Permukaan ---------- */
    .dark .bg-surface-container      { background-image: linear-gradient(150deg, rgb(37 53 120 / .50), rgb(14 21 52 / 0) 72%); }
    .dark .bg-surface-container-high { background-image: linear-gradient(150deg, rgb(48 68 148 / .38), rgb(20 30 70 / 0) 82%); }
    .dark article.bg-surface-container { box-shadow: 0 18px 40px -26px rgb(2 6 23 / .9); }
    html:not(.dark) article.bg-surface-container { box-shadow: 0 1px 2px rgb(15 23 42 / .04), 0 14px 30px -18px rgb(30 58 138 / .28); }

    .dark #sidebar { background-image: linear-gradient(180deg, rgb(15 24 68) 0%, rgb(8 13 38) 100%); }
    html:not(.dark) #sidebar { background-image: linear-gradient(180deg, #ffffff 0%, #f1f5ff 100%); }

    /* Tombol, menu aktif, dan pil terpilih memakai gradasi biru. */
    .bg-primary { background-image: linear-gradient(135deg, rgb(37 99 235) 0%, rgb(59 130 246) 100%); }
    a.bg-primary:hover, button.bg-primary:hover { filter: brightness(1.1); }
    .btn-glow { box-shadow: 0 10px 24px -10px rgb(37 99 235 / .85); }
    #sidebar a[aria-current="page"] { box-shadow: 0 10px 26px -12px rgb(37 99 235 / .9); }
    .logo-glow { box-shadow: 0 0 26px rgb(59 130 246 / .6); }

    /* Judul sambutan */
    .hero-card {
        background-image:
            radial-gradient(26rem 14rem at 100% 0%, rgb(59 130 246 / .35), transparent 70%),
            linear-gradient(120deg, rgb(37 99 235 / .30), rgb(99 70 229 / .16) 60%, transparent);
    }
    html:not(.dark) .hero-card {
        background-image:
            radial-gradient(26rem 14rem at 100% 0%, rgb(59 130 246 / .20), transparent 70%),
            linear-gradient(120deg, rgb(37 99 235 / .10), rgb(99 102 241 / .06) 60%, transparent);
    }
    .hero-icon { background-image: linear-gradient(135deg, rgb(147 197 253), rgb(99 102 241)); -webkit-background-clip: text; background-clip: text; color: transparent; }


    /* ---------- Warna status: merah, kuning, hijau, ungu diselaraskan dengan biru ---------- */
    .bg-error   { background-image: linear-gradient(135deg, rgb(190 18 60), rgb(225 29 72)); }
    .bg-success { background-image: linear-gradient(135deg, rgb(13 148 136), rgb(52 211 153)); }
    .dark .bg-error   { background-image: linear-gradient(135deg, rgb(190 18 60), rgb(225 29 72)); box-shadow: 0 8px 20px -12px rgb(244 63 94 / .8); }
    .bg-warning-container, .bg-success-container, .bg-secondary-container, .bg-primary-container { box-shadow: inset 0 0 0 1px rgb(var(--electric-blue) / .18); }
    .dark .bg-warning-container   { background-image: linear-gradient(135deg, rgb(70 52 40), rgb(42 38 56)); }
    .dark .bg-success-container   { background-image: linear-gradient(135deg, rgb(10 62 78), rgb(14 40 78)); }
    .dark .bg-secondary-container { background-image: linear-gradient(135deg, rgb(58 62 160), rgb(36 40 110)); }
    .dark .bg-primary-container   { background-image: linear-gradient(135deg, rgb(32 64 150), rgb(22 40 104)); }
    .dark .bg-error\/10 { background-image: linear-gradient(135deg, rgb(244 63 94 / .16), rgb(59 130 246 / .06)); }

    /* ---------- Animasi ---------- */
    @keyframes drift  { from { transform: translate3d(0, 0, 0) scale(1); } to { transform: translate3d(-3%, 2%, 0) scale(1.08); } }
    @keyframes rise   { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    @keyframes pop    { from { opacity: 0; transform: translateY(-6px) scale(.97); } to { opacity: 1; transform: none; } }
    @keyframes grow   { from { transform: scaleX(0); } to { transform: scaleX(1); } }
    @keyframes float  { 0%, 100% { transform: translateY(0) rotate(-6deg); } 50% { transform: translateY(-10px) rotate(-2deg); } }
    @keyframes wave   { 0%, 60%, 100% { transform: rotate(0); } 10%, 30% { transform: rotate(16deg); } 20%, 40% { transform: rotate(-8deg); } 50% { transform: rotate(10deg); } }
    @keyframes ping-soft { 0% { box-shadow: 0 0 0 0 rgb(239 68 68 / .55); } 80%, 100% { box-shadow: 0 0 0 8px rgb(239 68 68 / 0); } }

    /* Elemen utama halaman muncul berurutan. */
    main > * { animation: rise .55s cubic-bezier(.2, .7, .2, 1) both; }
    main > *:nth-child(2) { animation-delay: .06s; }
    main > *:nth-child(3) { animation-delay: .12s; }
    main > *:nth-child(4) { animation-delay: .18s; }
    main > *:nth-child(5) { animation-delay: .24s; }
    main > *:nth-child(n+6) { animation-delay: .30s; }

    /* Kolom tanggal muncul berurutan, juga setelah filter diganti. */
    [data-board] > * { animation: rise .5s cubic-bezier(.2, .7, .2, 1) both; }
    [data-board] > *:nth-child(2) { animation-delay: .07s; }
    [data-board] > *:nth-child(3) { animation-delay: .14s; }
    [data-board] > *:nth-child(n+4) { animation-delay: .20s; }

    .card-hover { transition: transform .22s cubic-bezier(.2, .7, .2, 1), box-shadow .22s, border-color .2s; }
    .card-hover:hover { transform: translateY(-3px); box-shadow: 0 16px 34px -16px rgb(37 99 235 / .6); border-color: rgb(var(--electric-blue)); }

    .seg-grow { transform-origin: left; animation: grow .7s cubic-bezier(.2, .7, .2, 1) both; animation-delay: calc(var(--i, 0) * 120ms + 250ms); }
    .badge-ping { animation: ping-soft 2.2s ease-out infinite; }
    .float-slow { animation: float 6s ease-in-out infinite; }
    .wave { display: inline-block; transform-origin: 70% 70%; animation: wave 2.4s ease-in-out .6s 1; }
    #notif-panel:not([hidden]) { animation: pop .18s ease-out; }

    /* Denyut saat kartu diklik untuk pindah halaman */
    @keyframes card-go {
        0%   { transform: scale(1);    box-shadow: 0 0 0 0 rgb(59 130 246 / .6); }
        35%  { transform: scale(.965); }
        100% { transform: scale(1.012); box-shadow: 0 0 0 14px rgb(59 130 246 / 0); }
    }
    .card-go { animation: card-go .28s ease-out both !important; border-color: rgb(var(--electric-blue)) !important; }

    dialog[open] { animation: pop .22s cubic-bezier(.2, .7, .2, 1); }
    dialog[open]::backdrop { animation: fade .22s ease-out; }
    @keyframes fade { from { opacity: 0; } to { opacity: 1; } }
    body:has(dialog[open]) { overflow: hidden; }

    @media (prefers-reduced-motion: reduce) {
        body::before, .badge-ping, .float-slow { animation: none !important; }
        *, *::before, *::after { animation-iteration-count: 1 !important; scroll-behavior: auto !important; }
    }
</style>

<script>
    // Angka pada kartu ringkasan menghitung naik dari 0 (kecuali pengguna memilih kurangi gerakan).
    window.countUp = function (scope) {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        (scope || document).querySelectorAll('[data-count]').forEach(function (el) {
            var target = parseInt(el.getAttribute('data-count'), 10);
            if (isNaN(target) || target <= 0 || reduce) { return; }
            var start = null, duration = 800;
            el.textContent = '0';
            function step(t) {
                if (start === null) start = t;
                var p = Math.min((t - start) / duration, 1);
                el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
                if (p < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
        });
    };
    // Pindah halaman dengan denyut pada kartu, supaya jelas bahwa klik kartu = membuka detail.
    var going = false;
    window.goWithPulse = function (card, url) {
        if (going) { return; }
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!card || reduce) { window.location.href = url; return; }
        going = true;
        card.classList.add('card-go');
        setTimeout(function () { window.location.href = url; }, 260);
        // Bila pengguna kembali lewat tombol Back (halaman dari cache), reset keadaan.
        window.addEventListener('pageshow', function () { going = false; card.classList.remove('card-go'); }, { once: true });
    };
    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var a = e.target.closest('a.card-link');
        if (!a || (a.target && a.target !== '_self')) { return; }
        var card = a.closest('article');
        if (!card) { return; }
        e.preventDefault();
        window.goWithPulse(card, a.href);
    });

    document.addEventListener('DOMContentLoaded', function () { window.countUp(document); });
    document.addEventListener('swapped', function (e) { window.countUp(e.target); });
</script>
