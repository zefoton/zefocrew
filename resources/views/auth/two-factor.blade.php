<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi 2FA - ZefoCrew</title>
    <link rel="icon" type="image/png" href="/images/zefoton-icon-white.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[var(--zf-canvas)] text-[var(--zf-text)] font-sans antialiased flex items-center justify-center p-6 zf-hero-glow">
    <div class="w-full max-w-[420px] rounded-[24px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-8 space-y-6 shadow-2xl">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[12px] bg-gradient-to-br from-[#3B5BFF] to-[#0022CC] p-2 shadow-[0_0_24px_-6px_rgba(59,91,255,0.85)]">
                <img src="/images/zefoton-icon-white.png" alt="Zefoton" class="h-full w-full object-contain">
            </span>
            <div>
                <p class="text-[11px] font-mono uppercase tracking-[0.14em] text-[#9EB2FF]">Verifikasi Dua Faktor</p>
                <h1 class="font-display font-bold text-[22px] text-white leading-tight">Masukkan Kode TOTP</h1>
            </div>
        </div>

        <p class="text-[13px] leading-relaxed text-[var(--zf-muted)]">
            Buka aplikasi <strong class="text-white">Google Authenticator</strong>, <strong class="text-white">Proton Authenticator</strong>, atau aplikasi TOTP lainnya untuk akun <span class="font-mono text-white">{{ $email }}</span>, lalu masukkan kode 6 digit atau recovery code.
        </p>

        @if ($errors->any())
            <div class="rounded-[14px] bg-[#EF4444]/10 border border-[#EF4444]/40 px-4 py-3 text-[13px] text-[#FCA5A5]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.two-factor.verify', ['entranceToken' => $entranceToken]) }}" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label for="code" class="block text-[13px] font-medium text-[var(--zf-muted)]">Kode 6 Digit / Recovery Code</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required autofocus
                    class="w-full rounded-[14px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-4 py-3 text-[18px] font-mono tracking-[0.2em] text-center text-white placeholder-[var(--zf-dim)] focus:border-[var(--zf-accent)] focus:outline-none"
                    placeholder="000000">
            </div>

            <button type="submit" class="w-full px-6 py-3 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[14px] font-medium shadow-[0_0_28px_-6px_rgba(59,91,255,0.75)] transition">
                Verifikasi & Masuk
            </button>
        </form>

        <div class="pt-2 border-t border-[var(--zf-divider)] text-center">
            <a href="{{ route('login', ['entranceToken' => $entranceToken]) }}" class="text-[12px] font-mono text-[var(--zf-muted)] hover:text-white transition">
                Kembali ke halaman login
            </a>
        </div>
    </div>
</body>
</html>
