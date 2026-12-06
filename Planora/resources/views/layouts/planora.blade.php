<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Planora — Se retrouver, tout simplement')</title>
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('planora-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch (_) {}</script>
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
            {{-- TODO PHP: display the signed-in account or the login link. --}}
            @yield('account', ' ')
        </div>
    </header>
    <main id="main" class="page-shell">@yield('content')</main>
    <footer class="site-footer"><span>Planora © {{ date('Y') }}</span><span>Les amitiés commencent avec une rencontre.</span></footer>
    @stack('scripts')
</body>
</html>
