<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

{{-- PWA / app nativo --}}
<meta name="theme-color" content="#f7f7f5" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#12141a" media="(prefers-color-scheme: dark)">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Pagamento Canônico">
@if (file_exists(public_path('build/manifest.webmanifest')))
    <link rel="manifest" href="/build/manifest.webmanifest">
@endif
@if (file_exists(public_path('build/registerSW.js')))
    <script src="/build/registerSW.js" defer></script>
@endif

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

{{-- Tema (light | dark | system) — aplicado antes da pintura para evitar FOUC --}}
<script>
    (function () {
        if (window.Tema) { window.Tema.aplicar(); return; }

        var root = document.documentElement;
        var midia = window.matchMedia('(prefers-color-scheme: dark)');

        function preferencia() {
            var p = localStorage.getItem('theme') || 'system';
            return ['light', 'dark', 'system'].indexOf(p) === -1 ? 'system' : p;
        }

        function efetivo(p) {
            return p === 'dark' || (p === 'system' && midia.matches) ? 'dark' : 'light';
        }

        function aplicar() {
            var p = preferencia();
            var t = efetivo(p);
            root.setAttribute('data-theme', t);
            root.setAttribute('data-theme-preference', p);
            root.classList.toggle('dark', t === 'dark');
            root.style.colorScheme = t;
            document.dispatchEvent(new CustomEvent('tema-alterado', { detail: { preferencia: p, tema: t } }));
        }

        function definir(p) {
            localStorage.setItem('theme', p);
            aplicar();
        }

        window.Tema = {
            preferencia: preferencia,
            efetivo: function () { return efetivo(preferencia()); },
            aplicar: aplicar,
            definir: definir,
            alternar: function () { definir(efetivo(preferencia()) === 'dark' ? 'light' : 'dark'); },
        };

        aplicar();

        midia.addEventListener('change', function () { if (preferencia() === 'system') aplicar(); });
        document.addEventListener('livewire:navigated', aplicar);
    })();
</script>

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
