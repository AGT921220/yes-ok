<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') | yes-ok</title>
    <link rel="icon" href="{{ asset('images/yes-ok.png') }}">
    @include('partials.assets')
    <link rel="stylesheet" href="{{ asset('css/yes-ok.css') }}?v={{ filemtime(public_path('css/yes-ok.css')) }}">
    @stack('styles')
</head>
<body class="yo-app">
    <div class="yo-shell">
        <div class="yo-backdrop" id="yo-backdrop" hidden></div>
        @include('partials.dashboard.header')
        <div class="yo-main">
            <div class="yo-top">
                <div class="yo-top-left">
                    <button class="yo-menu" type="button" id="yo-menu-btn" aria-controls="yo-side" aria-expanded="false">Menú</button>
                    <h1>@yield('page-title', 'Agenda')</h1>
                </div>
                <div class="btn-list yo-top-actions">@yield('page-actions')</div>
            </div>
            <div class="yo-body">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('warning'))
                    <div class="alert alert-warning">{{ session('warning') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')
            </div>
        </div>
    </div>
    <script>
        (function () {
            const side = document.getElementById('yo-side');
            const backdrop = document.getElementById('yo-backdrop');
            const btn = document.getElementById('yo-menu-btn');
            if (!side || !backdrop || !btn) return;

            function setOpen(open) {
                side.classList.toggle('open', open);
                backdrop.hidden = !open;
                document.body.classList.toggle('yo-nav-open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            btn.addEventListener('click', () => setOpen(!side.classList.contains('open')));
            backdrop.addEventListener('click', () => setOpen(false));
            side.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => setOpen(false));
            });
            window.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') setOpen(false);
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
