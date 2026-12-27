<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ZefoCrew - AI Workspace Pribadi Zefoton')</title>
    <meta name="description" content="@yield('description', 'ZefoCrew adalah AI workspace pribadi 24/7 untuk Zefoton yang dikendalikan lewat WhatsApp dengan saling review antar-agen dan kontrol token.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="id" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'ZefoCrew - AI Workspace Pribadi Zefoton')">
    <meta property="og:description" content="@yield('description', 'AI workspace pribadi 24/7 untuk Zefoton via WhatsApp.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--zf-canvas)] text-[var(--zf-text)] font-sans antialiased overflow-x-clip">
    <div id="zf-scroll-progress" class="fixed top-0 left-0 right-0 h-[2px] z-50 origin-left scale-x-0 bg-gradient-to-r from-[#3B5BFF] via-[#6B85FF] to-[#00B67A]"></div>

    <header id="zf-header" class="sticky top-0 z-40 h-16 transition-colors duration-200">
        <div class="max-w-[1200px] mx-auto h-full px-6 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3 font-display font-bold tracking-tight text-white">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-[10px] bg-[var(--zf-accent)] text-sm font-mono">ZF</span>
                <span class="text-[17px]">ZefoCrew</span>
                <span class="hidden sm:inline-block rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] px-2.5 py-0.5 text-[11px] font-mono text-[var(--zf-muted)]">v1.0</span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-[14px] text-[var(--zf-muted)]">
                <a href="{{ route('home') }}#arsitektur" class="hover:text-white transition-colors">Arsitektur</a>
                <a href="{{ route('home') }}#divisi" class="hover:text-white transition-colors">Divisi AI</a>
                <a href="{{ route('home') }}#keamanan" class="hover:text-white transition-colors">Keamanan</a>
                <a href="{{ route('home') }}#faq" class="hover:text-white transition-colors">FAQ</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('console.index') }}" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_28px_-6px_rgba(59,91,255,0.75)] transition">
                        ZEFOTON Console
                    </a>
                @else
                    <a href="{{ route('login') }}" class="px-5 py-2 rounded-full bg-[var(--zf-surface)]/90 hover:bg-[var(--zf-card)] border border-[var(--zf-border)] text-white text-[13px] font-medium transition">
                        Console Login
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-[var(--zf-divider)] bg-[var(--zf-canvas)] py-10">
        <div class="max-w-[1200px] mx-auto px-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-[13px] text-[var(--zf-dim)]">
            <div class="flex items-center gap-3">
                <span class="font-display font-semibold text-white">Zefoton Technologies</span>
                <span>-</span>
                <span>ZefoCrew Personal AI Workspace</span>
            </div>
            <div class="flex items-center gap-4 font-mono text-[12px]">
                <a href="/api/health" class="hover:text-[var(--zf-muted)]">Health API</a>
                <a href="/llms.txt" class="hover:text-[var(--zf-muted)]">llms.txt</a>
                <a href="/sitemap.xml" class="hover:text-[var(--zf-muted)]">Sitemap</a>
            </div>
        </div>
    </footer>
</body>
</html>
