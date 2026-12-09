<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Planora — Se retrouver, tout simplement')</title>
    <script src="{{ asset('js/theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="planora">
    <a href="#main" class="skip-link">Aller au contenu</a>
    <header class="site-header">
        <a class="brand" href="{{ url('/') }}"><span class="brand-mark" aria-hidden="true">↗</span>planora<span class="brand-dot">.</span></a>
        <span class="header-note">Des idées. Des rencontres. Près de chez vous.</span>
        <div class="header-actions">
            <button type="button" class="theme-toggle" data-theme-toggle aria-label="Changer le thème">◐ <span data-theme-label>Changer le thème</span></button>
            @auth
                <a
                    href="{{ route('users.account') }}"
                    class="avatar"
                    aria-label="Mon compte"
                >
                    @php
                        $photoPath = auth()->user()->profile_photo_path;
                    @endphp

                    @if ($photoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($photoPath))
                        <img
                            src="{{ asset('storage/'.$photoPath) }}"
                            alt=""
                            width="39"
                            height="39"
                        >
                    @else
                        {{ mb_strtoupper(mb_substr(auth()->user()->email, 0, 1)) }}
                    @endif
                </a>
            @else
                <a href="{{ route('users.set') }}" class="button button-secondary">
                    Se connecter
                </a>
            @endauth
        </div>
    </header>
    <main id="main" class="page-shell">@yield('content')</main>
    <footer class="site-footer"><span>Planora © {{ date('Y') }}</span><span>Les amitiés commencent avec une rencontre.</span></footer>
    @stack('scripts')
</body>
</html>
