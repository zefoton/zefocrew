@extends('layouts.console')

@section('title', 'Profil Saya - ZefoCrew')
@section('page_title', 'Profil & Keamanan Akun')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left: Profile Info, Password & 2FA -->
    <div class="lg:col-span-7 space-y-6">
        <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
            <h2 class="font-display font-bold text-[17px] text-white">Informasi Profil</h2>
            <form method="POST" action="{{ route('console.profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Nomor WhatsApp / Telepon</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="628123456789"
                               class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                    </div>
                </div>
                <div class="flex justify-end pt-1">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                        Simpan Profil
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
            <h2 class="font-display font-bold text-[17px] text-white">Ganti Password</h2>
            <form method="POST" action="{{ route('console.profile.password') }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Password Saat Ini</label>
                    <input type="password" name="current_password" required
                           class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Password Baru (min. 8 karakter)</label>
                        <input type="password" name="password" required minlength="8"
                               class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[12px] font-mono text-[var(--zf-muted)]">Konfirmasi Password Baru</label>
                        <input type="password" name="password_confirmation" required minlength="8"
                               class="w-full rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                </div>
                <div class="flex justify-end pt-1">
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-semibold transition">
                        Perbarui Password
                    </button>
                </div>
            </form>
        </div>

        <!-- Two-Factor Authentication (TOTP) -->
        <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-[17px] text-white">Autentikasi Dua Faktor (2FA TOTP)</h2>
                    <p class="text-[12px] text-[var(--zf-muted)] mt-0.5">
                        Kompatibel dengan Google Authenticator, Proton Authenticator, Authy, dan 1Password.
                    </p>
                </div>
                @if ($user->hasTwoFactorEnabled())
                    <span class="rounded-full bg-[#00B67A]/15 border border-[#00B67A]/35 px-3 py-1 font-mono text-[11px] font-semibold text-[#00B67A]">
                        AKTIF
                    </span>
                @elseif ($pendingSecret)
                    <span class="rounded-full bg-[#F6B94E]/15 border border-[#F6B94E]/35 px-3 py-1 font-mono text-[11px] font-semibold text-[#F6B94E]">
                        MENUNGGU KONFIRMASI
                    </span>
                @else
                    <span class="rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1 font-mono text-[11px] font-semibold text-[var(--zf-dim)]">
                        NONAKTIF
                    </span>
                @endif
            </div>

            @if (session('recovery_codes_once'))
                <div class="rounded-[16px] bg-[#00B67A]/10 border border-[#00B67A]/35 p-4 space-y-3">
                    <div>
                        <p class="font-display font-bold text-[14px] text-white">Simpan Recovery Codes Anda</p>
                        <p class="text-[12px] text-[var(--zf-muted)] mt-0.5">
                            Setiap kode hanya bisa dipakai satu kali jika perangkat autentikator hilang. Kode ini tidak akan ditampilkan ulang.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach (session('recovery_codes_once') as $rCode)
                            <code class="rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-2.5 py-2 text-center font-mono text-[12px] text-white">
                                {{ $rCode }}
                            </code>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (! $user->hasTwoFactorEnabled() && ! $pendingSecret)
                <form method="POST" action="{{ route('console.profile.two-factor.setup') }}">
                    @csrf
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                        Aktifkan 2FA (TOTP)
                    </button>
                </form>
            @elseif ($pendingSecret)
                <div class="rounded-[16px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row items-center gap-5">
                        <div class="rounded-[14px] bg-white p-3 shrink-0">
                            {!! $pendingQrSvg !!}
                        </div>
                        <div class="space-y-2.5 text-[13px] text-[var(--zf-muted)] min-w-0 w-full">
                            <p class="text-white font-medium">1. Pindai QR Code dengan Google Authenticator atau Proton Authenticator.</p>
                            <p>Atau masukkan kunci rahasia manual ini:</p>
                            <div class="rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-2 font-mono text-[12px] text-[#9EB2FF] break-all">
                                {{ $pendingSecret }}
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('console.profile.two-factor.confirm') }}" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 pt-2 border-t border-[var(--zf-divider)]">
                        @csrf
                        <div class="flex-1 space-y-1.5">
                            <label class="block text-[12px] font-mono text-[var(--zf-muted)]">2. Masukkan Kode 6 Digit untuk Verifikasi</label>
                            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required maxlength="6"
                                   placeholder="000000"
                                   class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[15px] font-mono tracking-[0.2em] text-white">
                        </div>
                        <button type="submit" class="px-6 py-2.5 rounded-full bg-[#00B67A] hover:bg-[#009E69] text-white text-[13px] font-semibold transition">
                            Verifikasi &amp; Aktifkan
                        </button>
                    </form>

                    <form method="POST" action="{{ route('console.profile.two-factor.disable') }}" class="pt-1">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[12px] font-mono text-[var(--zf-dim)] hover:text-white transition">
                            Batalkan setup 2FA
                        </button>
                    </form>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <form method="POST" action="{{ route('console.profile.two-factor.recovery') }}" class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3">
                        @csrf
                        <p class="text-[12px] font-mono text-[var(--zf-muted)]">Buat Ulang Recovery Codes</p>
                        <input type="password" name="current_password" required placeholder="Password saat ini"
                               class="w-full rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-2 text-[12px] text-white">
                        <button type="submit" class="w-full px-4 py-2 rounded-full bg-[var(--zf-subtle)] hover:bg-[var(--zf-card)] border border-[var(--zf-border)] text-white text-[12px] font-medium transition">
                            Regenerate Codes
                        </button>
                    </form>

                    <form method="POST" action="{{ route('console.profile.two-factor.disable') }}" class="rounded-[14px] bg-[var(--zf-surface)] border border-[#EF4444]/30 p-4 space-y-3">
                        @csrf
                        @method('DELETE')
                        <p class="text-[12px] font-mono text-[#FCA5A5]">Nonaktifkan 2FA</p>
                        <input type="password" name="current_password" required placeholder="Password saat ini"
                               class="w-full rounded-[10px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3 py-2 text-[12px] text-white">
                        <button type="submit" class="w-full px-4 py-2 rounded-full bg-[#EF4444]/15 hover:bg-[#EF4444]/25 border border-[#EF4444]/40 text-[#FCA5A5] text-[12px] font-medium transition">
                            Nonaktifkan 2FA
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Right: Account Status & Permissions Summary -->
    <div class="lg:col-span-5 space-y-6">
        <div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
            <div class="flex items-center gap-3">
                <div class="h-12 w-12 rounded-full bg-[var(--zf-accent)]/20 border border-[var(--zf-accent)]/40 flex items-center justify-center font-display font-bold text-[16px] text-[#9EB2FF]">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div>
                    <h3 class="font-display font-bold text-[16px] text-white">{{ $user->name }}</h3>
                    <p class="text-[12px] font-mono text-[var(--zf-muted)]">{{ $user->email }}</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 text-[12px]">
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Role</p>
                    <p class="font-mono font-bold text-white uppercase mt-0.5">{{ $user->role }}</p>
                </div>
                <div class="rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Status</p>
                    <p class="font-mono font-bold mt-0.5 {{ $user->is_active ? 'text-[#00B67A]' : 'text-[#FCA5A5]' }}">{{ $user->is_active ? 'AKTIF' : 'NONAKTIF' }}</p>
                </div>
                <div class="col-span-2 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Keamanan 2FA</p>
                    <p class="font-mono mt-0.5 {{ $user->hasTwoFactorEnabled() ? 'text-[#00B67A]' : 'text-[var(--zf-muted)]' }}">
                        {{ $user->hasTwoFactorEnabled() ? 'Aktif (TOTP Authenticator)' : 'Belum Diaktifkan' }}
                    </p>
                </div>
                <div class="col-span-2 rounded-[12px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-3">
                    <p class="font-mono text-[10px] uppercase text-[var(--zf-dim)]">Pemakaian Token AI Hari Ini</p>
                    <p class="font-mono text-white mt-0.5">
                        {{ number_format($dailyUsage) }} / {{ $user->daily_token_limit ? number_format($user->daily_token_limit) : 'Unlimited' }}
                    </p>
                </div>
            </div>

            <div class="space-y-2 pt-2 border-t border-[var(--zf-divider)]">
                <p class="text-[11px] font-mono uppercase text-[var(--zf-dim)]">Hak Akses Aktif</p>
                @if ($user->isAdmin())
                    <p class="text-[12px] text-[#00B67A]">Akses Penuh Administrator di seluruh fitur & pengaturan.</p>
                @else
                    @php $uFeatures = $user->permissions['features'] ?? []; @endphp
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($uFeatures as $f)
                            <span class="rounded-full bg-[#3B5BFF]/20 px-2.5 py-0.5 font-mono text-[10px] text-[#9EB2FF]">{{ $features[$f] ?? $f }}</span>
                        @empty
                            <span class="text-[12px] text-[var(--zf-dim)]">Mode Read-Only (tidak ada izin edit khusus).</span>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
