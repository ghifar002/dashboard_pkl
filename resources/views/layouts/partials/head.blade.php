{{-- Dipakai layouts.app dan layouts.guest. Token desain mengikuti desain Stitch (navy gelap). --}}
<script>
    // Terapkan tema sebelum render agar tidak berkedip. Default: gelap.
    (function () {
        try {
            if (localStorage.getItem('theme') === 'light') {
                document.documentElement.classList.remove('dark');
            }
        } catch (e) {}
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Red+Hat+Mono:wght@500&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

<style>
    /* Palet terang (default) dan gelap (.dark). Nilai berupa triplet RGB agar mendukung opacity Tailwind. */
    :root {
        color-scheme: light;
        --surface: 244 246 251;
        --surface-container-low: 247 248 252;
        --surface-container: 255 255 255;
        --surface-container-high: 236 240 249;
        --on-surface: 15 23 42;
        --on-surface-variant: 71 85 105;
        --outline: 203 213 225;
        --outline-variant: 221 227 238;
        --primary: 37 99 235;
        --on-primary: 255 255 255;
        --electric-blue: 37 99 235;
        --primary-container: 219 231 255;
        --on-primary-container: 30 58 138;
        --secondary-container: 237 229 255;
        --on-secondary-container: 76 29 149;
        --success: 5 150 105;
        --on-success: 255 255 255;
        --success-container: 209 250 229;
        --on-success-container: 6 95 70;
        --warning: 217 119 6;
        --warning-container: 254 243 199;
        --on-warning-container: 146 64 14;
        --error: 220 38 38;
        --on-error: 255 255 255;
    }
    .dark {
        color-scheme: dark;
        --surface: 11 16 33;
        --surface-container-low: 16 22 43;
        --surface-container: 20 27 51;
        --surface-container-high: 28 37 69;
        --on-surface: 255 255 255;
        --on-surface-variant: 166 170 193;
        --outline: 43 48 66;
        --outline-variant: 30 41 75;
        --primary: 37 99 235;
        --on-primary: 255 255 255;
        --electric-blue: 59 130 246;
        --primary-container: 23 46 102;
        --on-primary-container: 216 226 255;
        --secondary-container: 40 27 89;
        --on-secondary-container: 233 221 255;
        --success: 16 185 129;
        --on-success: 5 46 30;
        --success-container: 11 46 43;
        --on-success-container: 110 231 183;
        --warning: 245 158 11;
        --warning-container: 51 34 17;
        --on-warning-container: 252 211 77;
        --error: 239 68 68;
        --on-error: 28 28 28;
    }

    .material-symbols-outlined {
        display: inline-block;
        width: 1em;
        height: 1em;
        line-height: 1 !important;
        box-sizing: content-box;
        overflow: hidden;
        white-space: nowrap;
        direction: ltr;
        vertical-align: middle;
    }
    [hidden] { display: none !important; }

    /* Saat mode "Pilih" aktif, klik kartu memilih kartu (bukan membuka detail). */
    .select-mode .card-link::after { pointer-events: none; }

    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { transition-duration: 0.01ms !important; animation-duration: 0.01ms !important; }
    }
</style>

<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<script>
    function token(name) { return 'rgb(var(--' + name + ') / <alpha-value>)'; }

    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: {
                    'surface': token('surface'),
                    'surface-container-low': token('surface-container-low'),
                    'surface-container': token('surface-container'),
                    'surface-container-high': token('surface-container-high'),
                    'on-surface': token('on-surface'),
                    'on-surface-variant': token('on-surface-variant'),
                    'outline': token('outline'),
                    'outline-variant': token('outline-variant'),
                    'primary': token('primary'),
                    'on-primary': token('on-primary'),
                    'electric-blue': token('electric-blue'),
                    'primary-container': token('primary-container'),
                    'on-primary-container': token('on-primary-container'),
                    'secondary-container': token('secondary-container'),
                    'on-secondary-container': token('on-secondary-container'),
                    'success': token('success'),
                    'on-success': token('on-success'),
                    'success-container': token('success-container'),
                    'on-success-container': token('on-success-container'),
                    'warning': token('warning'),
                    'warning-container': token('warning-container'),
                    'on-warning-container': token('on-warning-container'),
                    'error': token('error'),
                    'on-error': token('on-error'),
                    'warm-orange': 'rgb(245 158 11 / <alpha-value>)',
                },
                borderRadius: { 'sm': '6px', 'DEFAULT': '8px', 'md': '12px', 'lg': '16px', 'xl': '20px', 'full': '9999px' },
                spacing: {
                    'gutter-xs': '4px', 'gutter-sm': '8px', 'gutter-md': '16px',
                    'gutter-lg': '24px', 'gutter-xl': '32px', 'section': '24px', 'page-margin': '24px',
                },
                fontFamily: {
                    'display': ['"Plus Jakarta Sans"', 'sans-serif'],
                    'headline': ['"Plus Jakarta Sans"', 'sans-serif'],
                    'title': ['"Plus Jakarta Sans"', 'sans-serif'],
                    'body': ['"Plus Jakarta Sans"', 'sans-serif'],
                    'label': ['"Plus Jakarta Sans"', 'sans-serif'],
                    'mono': ['"Red Hat Mono"', 'monospace'],
                },
                fontSize: {
                    'display-lg': ['36px', { lineHeight: '44px', letterSpacing: '-0.5px', fontWeight: '700' }],
                    'headline-lg': ['28px', { lineHeight: '34px', letterSpacing: '-0.3px', fontWeight: '700' }],
                    'headline-md': ['20px', { lineHeight: '28px', letterSpacing: '-0.2px', fontWeight: '700' }],
                    'title-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
                    'title-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
                    'body-lg': ['15px', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '400' }],
                    'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
                    'body-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '400' }],
                    'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
                    'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '600' }],
                    'label-sm': ['11px', { lineHeight: '14px', letterSpacing: '0.2px', fontWeight: '600' }],
                    'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '500' }],
                },
                transitionDuration: { 'state-change': '150ms', 'surface-enter': '220ms' },
                transitionTimingFunction: {
                    'state-change': 'ease-out',
                    'surface-enter': 'cubic-bezier(0.2, 0, 0, 1)',
                },
            },
        },
    };
</script>
