@extends('layouts.console')

@section('title', 'Profil Saya - ZefoCrew')
@section('page_title', 'Profil & Keamanan Akun')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left: Profile Info & Password -->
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
