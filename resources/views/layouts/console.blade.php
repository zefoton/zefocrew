<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ZefoCrew - Your AI Workspace')</title>
    <link rel="icon" type="image/png" href="/images/zefoton-icon-white.png">
    <script>
        (function () {
            function applyZefoTheme(mode) {
                var resolved = mode;
                if (mode !== 'dark' && mode !== 'light') {
                    resolved = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                document.documentElement.classList.remove('dark', 'light');
                document.documentElement.classList.add(resolved);
            }
            var saved = localStorage.getItem('zefocrew_theme') || 'system';
            applyZefoTheme(saved);
            window.setZefoTheme = function (mode) {
                localStorage.setItem('zefocrew_theme', mode);
                applyZefoTheme(mode);
            };
            window.getZefoTheme = function () {
                return localStorage.getItem('zefocrew_theme') || 'system';
            };
            if (window.matchMedia) {
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                    if ((localStorage.getItem('zefocrew_theme') || 'system') === 'system') {
                        applyZefoTheme('system');
                    }
                });
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $pendingApprovalsCount = \App\Models\Approval::where('status', 'pending')->where('expires_at', '>', now())->count();
    $runningDivisions = \App\Models\Task::whereIn('status', ['queued', 'running', 'in_review'])->pluck('division')->unique()->all();
    $sidebarAgents = \App\Models\Agent::where('is_active', true)->orderBy('sort_order')->limit(6)->get();
@endphp
@php
    $isWaWeb = request()->routeIs('console.wa.web*');
    $isLocked = $isWaWeb || request()->routeIs('console.agents.show*');
@endphp
<body class="{{ $isLocked ? 'h-screen overflow-hidden' : 'min-h-screen' }} bg-[var(--zf-canvas)] text-[var(--zf-text)] font-sans antialiased overflow-x-clip"
      x-data="{ sidebarOpen: false, newTaskOpen: false, extendModalOpen: false, workOpen: true, orgOpen: true }">
    <div class="flex {{ $isLocked ? 'h-screen overflow-hidden' : 'min-h-screen' }}">
        <!-- Mobile Overlay -->
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/70 lg:hidden" style="display: none;"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:sticky top-0 left-0 z-50 h-screen w-[264px] shrink-0 bg-[#07090E] border-r border-[var(--zf-divider)] flex flex-col transition-transform duration-200">
            <div class="h-14 px-4 border-b border-[var(--zf-divider)] flex items-center justify-between">
                <a href="{{ route('console.index') }}" class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[10px] bg-gradient-to-br from-[#3B5BFF] to-[#0022CC] p-1.5 shadow-[0_0_16px_-4px_rgba(59,91,255,0.75)]">
                        <img src="/images/zefoton-icon-white.png" alt="Zefoton" class="h-full w-full object-contain">
                    </span>
                    <div class="min-w-0">
                        <span class="block truncate font-display font-bold text-[14px] text-white leading-tight">ZefoCrew</span>
                        <span class="block truncate text-[10px] font-mono text-[var(--zf-dim)]">Your AI Workspace</span>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-4">
                <div class="space-y-0.5">
                    @foreach ([
                        ['route' => 'console.index', 'match' => 'console.index', 'label' => 'Dashboard', 'badge' => null, 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                        ['route' => 'console.inbox', 'match' => 'console.inbox*', 'label' => 'Approvals', 'badge' => $pendingApprovalsCount > 0 ? $pendingApprovalsCount : null, 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ['route' => 'console.assistants', 'match' => 'console.assistants*', 'label' => 'Assistants', 'badge' => null, 'icon' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                        ['route' => 'console.wa.web', 'match' => 'console.wa.web*', 'label' => 'WA Web', 'badge' => null, 'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                        ['route' => 'console.usage', 'match' => 'console.usage*', 'label' => 'Usage & Costs', 'badge' => null, 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                    ] as $item)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center justify-between px-3 py-2 rounded-[10px] text-[13px] font-medium transition {{ $active ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:bg-[var(--zf-surface)] hover:text-white' }}">
                            <span class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                                <span>{{ $item['label'] }}</span>
                            </span>
                            @if ($item['badge'])
                                <span class="rounded-full bg-[#F6B94E] px-2 py-0.5 font-mono text-[10px] font-bold text-black">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                <!-- Work -->
                <div class="space-y-1">
                    <button type="button" @click="workOpen = !workOpen" class="w-full px-3 flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.14em] text-[var(--zf-dim)] hover:text-[var(--zf-muted)]">
                        <span>Work</span>
                        <span x-text="workOpen ? '▾' : '▸'"></span>
                    </button>
                    <div x-show="workOpen" class="space-y-0.5">
                        @foreach ([
                            ['route' => 'console.playground', 'match' => 'console.playground*', 'label' => 'Playground', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                            ['route' => 'console.tasks', 'match' => 'console.tasks*', 'label' => 'Tasks & Reviews', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                            ['route' => 'console.notes', 'match' => 'console.notes*', 'label' => 'Catatan', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                            ['route' => 'console.memories', 'match' => 'console.memories*', 'label' => 'Memori Jangka Panjang', 'icon' => 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z'],
                            ['route' => 'console.knowledge', 'match' => 'console.knowledge*', 'label' => 'Knowledge Base (RAG)', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                            ['route' => 'console.leads', 'match' => 'console.leads*', 'label' => 'Leads & Klien', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                            ['route' => 'console.jobs', 'match' => 'console.jobs*', 'label' => 'Jobs & Routines', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                            ['route' => 'console.mcp', 'match' => 'console.mcp*', 'label' => 'MCP Servers', 'icon' => 'M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01'],
                            ['route' => 'console.whatsapp.logs', 'match' => 'console.whatsapp.logs*', 'label' => 'Log WhatsApp', 'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
                        ] as $item)
                            @php $active = request()->routeIs($item['match']); @endphp
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-[10px] text-[13px] font-medium transition {{ $active ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:bg-[var(--zf-surface)] hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Organization -->
                <div class="space-y-1">
                    <button type="button" @click="orgOpen = !orgOpen" class="w-full px-3 flex items-center justify-between text-[10px] font-mono uppercase tracking-[0.14em] text-[var(--zf-dim)] hover:text-[var(--zf-muted)]">
                        <span>Organization</span>
                        <span x-text="orgOpen ? '▾' : '▸'"></span>
                    </button>
                    <div x-show="orgOpen" class="space-y-0.5">
                        @foreach ([
                            ['route' => 'console.org', 'match' => 'console.org*', 'label' => 'Org Chart', 'icon' => 'M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4'],
                            ['route' => 'console.agents', 'match' => 'console.agents*', 'label' => 'Agents', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                            ['route' => 'console.models', 'match' => 'console.models*', 'label' => 'Models', 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                        ] as $item)
                            @php $active = request()->routeIs($item['match']); @endphp
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-[10px] text-[13px] font-medium transition {{ $active ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:bg-[var(--zf-surface)] hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach

                        @if (auth()->user()?->hasRole('admin'))
                            @php $usersActive = request()->routeIs('console.users*'); @endphp
                            <a href="{{ route('console.users') }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-[10px] text-[13px] font-medium transition {{ $usersActive ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:bg-[var(--zf-surface)] hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span>Users & Roles</span>
                            </a>
                        @endif

                        @if (auth()->user()?->hasRole('admin'))
                            @php $settingsActive = request()->routeIs('console.settings*'); @endphp
                            <a href="{{ route('console.settings') }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-[10px] text-[13px] font-medium transition {{ $settingsActive ? 'bg-[var(--zf-accent)] text-white' : 'text-[var(--zf-muted)] hover:bg-[var(--zf-surface)] hover:text-white' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Pengaturan</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Live AI Agents Roster -->
                <div class="pt-2 border-t border-[var(--zf-divider)] space-y-1.5">
                    <p class="px-3 text-[10px] font-mono uppercase tracking-[0.14em] text-[var(--zf-dim)]">Agents</p>
                    @foreach ($sidebarAgents as $ag)
                        @php $isRunning = in_array($ag->division, $runningDivisions, true); @endphp
                        <a href="{{ route('console.org') }}" class="flex items-center justify-between px-3 py-1.5 rounded-[8px] text-[12px] text-[var(--zf-muted)] hover:bg-[var(--zf-surface)] hover:text-white transition">
                            <span class="flex items-center gap-2 truncate">
                                <span class="h-2 w-2 rounded-full {{ $isRunning ? 'bg-[#3B5BFF] animate-pulse' : 'bg-[#00B67A]' }}"></span>
                                <span class="truncate">{{ $ag->name }}</span>
                            </span>
                            <span class="font-mono text-[10px] text-[var(--zf-dim)]">{{ $isRunning ? 'RUN' : 'IDLE' }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>

            <!-- User Footer (links to Profile) -->
            <div class="p-3 border-t border-[var(--zf-divider)] flex items-center justify-between gap-2">
                <a href="{{ route('console.profile') }}" title="Profil Saya"
                   class="flex items-center gap-2.5 min-w-0 flex-1 rounded-[10px] p-1 -m-1 hover:bg-[var(--zf-surface)] transition">
                    <div class="h-8 w-8 shrink-0 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] flex items-center justify-center font-mono text-[11px] text-[#9EB2FF]">
                        {{ strtoupper(substr(auth()->user()->name ?? 'Z', 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-[12px] font-medium text-white">{{ auth()->user()->name }}</p>
                        <p class="truncate text-[10px] font-mono uppercase text-[var(--zf-dim)]">{{ auth()->user()->role ?? 'admin' }} · Profil</p>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="px-2.5 py-1.5 rounded-[8px] bg-[var(--zf-surface)] hover:bg-[var(--zf-card)] border border-[var(--zf-border)] text-[11px] text-[var(--zf-muted)] hover:text-white transition">
                        Out
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="{{ $isLocked ? 'flex-1 min-w-0 flex flex-col h-screen overflow-hidden' : 'flex-1 min-w-0 flex flex-col' }}">
            <header class="sticky top-0 z-30 h-14 bg-[#07090E]/90 backdrop-blur-md border-b border-[var(--zf-divider)] px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-[10px] bg-[var(--zf-surface)] border border-[var(--zf-border)] text-white">☰</button>
                    <h1 class="font-display font-bold text-[16px] text-white">@yield('page_title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-3 text-[11px] font-mono">
                    @php
                        $expiresAtTs = (int) session('zf_session_expires_at', now()->addHours(2)->timestamp);
                        $sysTz = \App\Models\AppSetting::getSystemTimezone();
                        $tzShort = match ($sysTz) {
                            'Asia/Jakarta' => 'WIB',
                            'Asia/Makassar' => 'WITA',
                            'Asia/Jayapura' => 'WIT',
                            'UTC' => 'UTC',
                            default => $sysTz,
                        };
                    @endphp
                    <div x-data="{
                            tz: @js($sysTz),
                            tzLabel: @js($tzShort),
                            clock: '--:--:--',
                            dateStr: '',
                            init() {
                                this.updateClock();
                                setInterval(() => this.updateClock(), 1000);
                            },
                            updateClock() {
                                const now = new Date();
                                this.clock = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: this.tz,
                                    hour: '2-digit',
                                    minute: '2-digit',
                                    second: '2-digit',
                                    hour12: false
                                }).format(now).replace(/\./g, ':');
                                this.dateStr = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: this.tz,
                                    day: '2-digit',
                                    month: 'short'
                                }).format(now);
                            }
                        }"
                         title="Waktu Sistem ({{ $sysTz }})"
                         class="hidden md:inline-flex items-center gap-2 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1 text-[var(--zf-muted)]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#00B67A]"></span>
                        <span x-text="dateStr" class="text-[var(--zf-dim)]"></span>
                        <strong x-text="clock" class="text-white tabular-nums"></strong>
                        <span x-text="tzLabel" class="text-[#9EB2FF]"></span>
                    </div>
                    <button type="button"
                            @click="extendModalOpen = true"
                            x-data="{
                                expiresAt: {{ $expiresAtTs }},
                                label: '...',
                                init() {
                                    this.tick();
                                    setInterval(() => this.tick(), 1000);
                                },
                                tick() {
                                    const diff = this.expiresAt - Math.floor(Date.now() / 1000);
                                    if (diff <= 0) {
                                        this.label = '00:00:00';
                                        window.location.reload();
                                        return;
                                    }
                                    const d = Math.floor(diff / 86400);
                                    const h = Math.floor((diff % 86400) / 3600);
                                    const m = Math.floor((diff % 3600) / 60);
                                    const s = diff % 60;
                                    const pad = n => String(n).padStart(2, '0');
                                    this.label = (d > 0 ? d + 'h ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s);
                                }
                            }"
                            title="Klik untuk memperpanjang sesi"
                            class="inline-flex items-center gap-2 rounded-full bg-[var(--zf-surface)] hover:bg-[var(--zf-card)] border border-[var(--zf-border)] hover:border-[#3B5BFF] px-3 py-1 text-white transition cursor-pointer">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#3B5BFF]"></span>
                        <span>Sesi: <strong x-text="label" class="text-[#9EB2FF] tabular-nums"></strong></span>
                    </button>

                    <a href="/api/health" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-[#00B67A]/10 border border-[#00B67A]/30 px-3 py-1 text-[var(--zf-ok)]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[var(--zf-ok)]"></span>
                        HEARTBEAT OK
                    </a>
                </div>
            </header>

            <main class="{{ $isLocked ? 'flex-1 min-w-0 min-h-0 flex flex-col overflow-hidden p-4 w-full ' . ($isWaWeb ? '' : 'max-w-[1360px] mx-auto gap-3') : 'flex-1 min-w-0 p-4 sm:p-6 max-w-[1360px] w-full mx-auto space-y-6' }}">
                @if (session('status'))
                    <div class="rounded-[14px] bg-[#00B67A]/15 border border-[#00B67A]/40 px-4 py-3 text-[13px] text-[#6EE7B7]">
                        {{ session('status') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="rounded-[14px] bg-[#EF4444]/15 border border-[#EF4444]/40 px-4 py-3 text-[13px] text-[#FCA5A5]">
                        {{ session('error') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div class="rounded-[14px] bg-[#EF4444]/15 border border-[#EF4444]/40 px-4 py-3 text-[13px] text-[#FCA5A5]">
                        {{ $errors->first() }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Zefoton Global Confirmation Modal (Replaces native browser confirm()) -->
    <div x-data="{
            open: false,
            title: 'Konfirmasi Tindakan',
            message: 'Apakah Anda yakin ingin melanjutkan?',
            confirmLabel: 'Ya, Lanjutkan',
            targetForm: null,
            show(detail) {
                this.title = detail.title || 'Konfirmasi Tindakan';
                this.message = detail.message || 'Apakah Anda yakin?';
                this.confirmLabel = detail.confirmLabel || 'Ya, Hapus';
                this.targetForm = detail.form || null;
                this.open = true;
            },
            proceed() {
                this.open = false;
                if (this.targetForm) {
                    this.targetForm.submit();
                }
            }
        }"
        @zf-confirm.window="show($event.detail)"
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
        style="display: none;">
        <div @click.away="open = false" class="w-full max-w-[420px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-start gap-3">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[12px] bg-[#EF4444]/15 border border-[#EF4444]/30 text-[#FCA5A5] font-mono font-bold">!</span>
                <div class="space-y-1">
                    <h3 class="font-display font-bold text-[17px] text-white" x-text="title"></h3>
                    <p class="text-[13px] leading-relaxed text-[var(--zf-muted)]" x-text="message"></p>
                </div>
            </div>
            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" @click="open = false"
                        class="px-4 py-2 rounded-full bg-[var(--zf-card)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[13px] text-[var(--zf-muted)] hover:text-white transition">
                    Batal
                </button>
                <button type="button" @click="proceed()"
                        class="px-5 py-2 rounded-full bg-[#EF4444] hover:bg-[#DC2626] text-white text-[13px] font-medium transition">
                    <span x-text="confirmLabel"></span>
                </button>
            </div>
        </div>
    </div>

    <script>
        window.zfConfirmSubmit = function (form, title, message, confirmLabel = 'Ya, Hapus') {
            window.dispatchEvent(new CustomEvent('zf-confirm', {
                detail: { form, title, message, confirmLabel }
            }));
        };
    </script>

    <!-- Extend Session Modal -->
    <div x-show="extendModalOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="extendModalOpen = false" class="w-full max-w-[460px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display font-bold text-[18px] text-white">Perpanjang Masa Aktif Sesi</h2>
                    <p class="text-[12px] text-[var(--zf-muted)]">Pilih durasi cepat atau masukkan jumlah hari (× 24 jam).</p>
                </div>
                <button type="button" @click="extendModalOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                @foreach ([5 => '5 Jam', 10 => '10 Jam', 24 => '24 Jam (1 Hari)', 48 => '2×24 Jam (48 Jam)'] as $hrs => $lbl)
                    <form method="POST" action="{{ route('console.session.extend') }}">
                        @csrf
                        <input type="hidden" name="hours" value="{{ $hrs }}">
                        <button type="submit" class="w-full py-2.5 px-3 rounded-[12px] bg-[var(--zf-card)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[13px] font-mono text-white transition">
                            + {{ $lbl }}
                        </button>
                    </form>
                @endforeach
            </div>

            <form method="POST" action="{{ route('console.session.extend') }}" x-data="{ days: 5 }" class="space-y-3 pt-2 border-t border-[var(--zf-divider)]">
                @csrf
                <label class="block text-[12px] font-mono text-[var(--zf-muted)]">
                    Custom Hari (<span x-text="days"></span> × 24 jam = <span class="text-[#9EB2FF]" x-text="(days || 0) * 24 + ' jam'"></span>)
                </label>
                <div class="flex gap-2.5">
                    <input type="number" name="days" x-model.number="days" min="1" max="365" required
                           class="flex-1 rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2 text-[14px] font-mono text-white">
                    <button type="submit" class="px-5 py-2 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-medium transition">
                        Perpanjang
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
