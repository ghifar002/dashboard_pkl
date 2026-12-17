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
        --secondary-container: 224 231 255;
        --on-secondary-container: 55 48 163;
        --success: 5 150 105;
        --on-success: 255 255 255;
        --success-container: 205 244 236;
        --on-success-container: 4 84 78;
        --warning: 217 119 6;
        --warning-container: 255 240 205;
        --on-warning-container: 133 66 8;
        --error: 190 18 60;
        --on-error: 255 255 255;
    }
    .dark {
        color-scheme: dark;
        --surface: 7 11 30;
        --surface-container-low: 11 17 44;
        --surface-container: 17 25 60;
        --surface-container-high: 28 40 90;
        --on-surface: 255 255 255;
        --on-surface-variant: 164 174 207;
        --outline: 56 72 130;
        --outline-variant: 34 47 98;
        --primary: 37 99 235;
        --on-primary: 255 255 255;
        --electric-blue: 59 130 246;
        --primary-container: 25 48 112;
        --on-primary-container: 200 218 255;
        --secondary-container: 46 50 134;
        --on-secondary-container: 214 222 255;
        --success: 52 211 153;
        --on-success: 3 28 38;
        --success-container: 9 52 66;
        --on-success-container: 134 239 196;
        --warning: 251 191 36;
        --warning-container: 58 46 38;
        --on-warning-container: 253 217 130;
        --error: 244 63 94;
        --on-error: 255 255 255;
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
</style>

@include('layouts.partials.fx')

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
