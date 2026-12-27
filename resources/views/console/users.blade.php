@extends('layouts.console')

@section('title', 'Users & Roles - ZefoCrew')
@section('page_title', 'Manajemen Pengguna, Role & Izin Granular')

@section('content')
@php
    $roleOpts = ['admin' => 'ADMIN', 'user' => 'USER'];
    $statusOpts = ['1' => 'AKTIF', '0' => 'NONAKTIF'];
@endphp

<div x-data="{ addUserOpen: false }" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display font-bold text-[17px] text-white">Daftar Pengguna (Role: Admin & User)</h2>
            <p class="text-[12px] text-[var(--zf-muted)] mt-1">Secara default, role <span class="font-mono text-white">USER</span> bersifat 100% Read-Only di seluruh fitur kecuali izin khusus yang Anda aktifkan di tombol Atur Izin & Limit.</p>
        </div>
        <button type="button" @click="addUserOpen = true"
                class="px-5 py-2.5 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium shadow-[0_0_24px_-6px_rgba(59,91,255,0.7)] transition">
            + Tambah User
        </button>
    </div>

    <!-- Add User Popup Modal -->
    <div x-show="addUserOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
        <div @click.away="addUserOpen = false" class="w-full max-w-[480px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
            <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                <h3 class="font-display font-bold text-[18px] text-white">Tambah Pengguna Internal</h3>
                <button type="button" @click="addUserOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
            </div>
            <form method="POST" action="{{ route('console.users.store') }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Nama Lengkap</label>
                    <input type="text" name="name" required placeholder="Nama Lengkap"
                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Email</label>
                        <input type="email" name="email" required placeholder="email@zefoton.com"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">No. WhatsApp (Opsional)</label>
                        <input type="text" name="phone" placeholder="628123456789"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Password</label>
                        <input type="password" name="password" required minlength="8" placeholder="Min 8 karakter"
                               class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Role</label>
                        <x-zf-select name="role" :options="$roleOpts" value="user" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addUserOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                    <button type="submit" class="px-6 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium transition">
                        Simpan User
                    </button>
                </div>
            </form>
        </div>
    </div>

<div class="rounded-[20px] bg-[var(--zf-card)] border border-[var(--zf-border)] p-6 space-y-4">
    <div class="space-y-3">
        @foreach ($users as $u)
            @php
                $perms = $u->permissions ?? [];
                $uFeatures = $perms['features'] ?? [];
                $uAssistants = $perms['assistants'] ?? [];
                $uAgents = $perms['agents'] ?? [];
            @endphp
            <div class="rounded-[14px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-4 space-y-3" x-data="{ permOpen: false, editOpen: false }">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <p class="font-medium text-[14px] text-white">
                            {{ $u->name }}
                            @if ($u->id === auth()->id()) <span class="text-[11px] font-mono text-[#9EB2FF]">(Anda)</span> @endif
                        </p>
                        <p class="text-[12px] font-mono text-[var(--zf-muted)]">
                            {{ $u->email }}
                            @if ($u->phone) • {{ $u->phone }} @endif
                            @if ($u->role !== 'admin')
                                • Limit AI: {{ $u->daily_token_limit ? number_format($u->daily_token_limit) . ' token/hari' : 'Unlimited' }}
                                • Izin: {{ count($uFeatures) }} fitur, {{ count($uAssistants) }} assistant, {{ count($uAgents) }} agent
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('console.users.update', $u) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <div class="w-32"><x-zf-select name="role" :options="$roleOpts" :value="$u->role" :compact="true" /></div>
                            <div class="w-32"><x-zf-select name="is_active" :options="$statusOpts" :value="$u->is_active ? '1' : '0'" :compact="true" /></div>
                            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[var(--zf-subtle)] hover:bg-[var(--zf-accent)] border border-[var(--zf-border)] text-[12px] text-white transition">
                                Simpan
                            </button>
                        </form>

                        <button type="button" @click="editOpen = true"
                                class="px-3.5 py-1.5 rounded-full bg-[var(--zf-card)] hover:bg-[var(--zf-subtle)] border border-[var(--zf-border)] text-[12px] text-white transition">
                            Edit
                        </button>

                        @if ($u->role !== 'admin')
                            <button type="button" @click="permOpen = !permOpen"
                                    class="px-3.5 py-1.5 rounded-full bg-[#3B5BFF]/20 hover:bg-[#3B5BFF]/30 border border-[#3B5BFF]/40 text-[12px] text-[#9EB2FF] transition">
                                Atur Izin & Limit
                            </button>
                        @endif

                        @if ($u->hasTwoFactorEnabled())
                            <form method="POST" action="{{ route('console.users.reset-two-factor', $u) }}"
                                  @submit.prevent="zfConfirmSubmit($el, 'Reset 2FA', 'Reset 2FA untuk {{ $u->email }}? Pengguna harus setup ulang autentikatornya.')">
                                @csrf
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#F6B94E]/15 hover:bg-[#F6B94E]/25 border border-[#F6B94E]/40 text-[#F6B94E] text-[12px] transition">
                                    Reset 2FA
                                </button>
                            </form>
                        @endif

                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route('console.users.destroy', $u) }}"
                                  @submit.prevent="zfConfirmSubmit($el, 'Hapus Pengguna', 'Hapus pengguna {{ $u->email }} dari ZefoCrew?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#EF4444]/20 text-[#FCA5A5] text-[12px]">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>

                <!-- Edit Identity Modal -->
                <div x-show="editOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" style="display: none;">
                    <div @click.away="editOpen = false" class="w-full max-w-[480px] rounded-[20px] bg-[var(--zf-surface)] border border-[var(--zf-border)] p-6 space-y-5 shadow-2xl">
                        <div class="flex items-center justify-between border-b border-[var(--zf-divider)] pb-3">
                            <h3 class="font-display font-bold text-[18px] text-white">Edit Identitas Pengguna</h3>
                            <button type="button" @click="editOpen = false" class="text-[var(--zf-muted)] hover:text-white">✕</button>
                        </div>
                        <form method="POST" action="{{ route('console.users.update', $u) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Nama Lengkap</label>
                                <input type="text" name="name" value="{{ $u->name }}" required
                                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Email</label>
                                    <input type="email" name="email" value="{{ $u->email }}" required
                                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                                </div>
                                <div class="space-y-1.5">
                                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">No. WhatsApp</label>
                                    <input type="text" name="phone" value="{{ $u->phone }}" placeholder="628123456789"
                                           class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] font-mono text-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Role</label>
                                    <x-zf-select name="role" :options="$roleOpts" :value="$u->role" />
                                </div>
                                <div class="space-y-1.5">
                                    <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Status</label>
                                    <x-zf-select name="is_active" :options="$statusOpts" :value="$u->is_active ? '1' : '0'" />
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-[11px] font-mono uppercase text-[var(--zf-dim)]">Reset Password (Opsional)</label>
                                <input type="password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah"
                                       class="w-full rounded-[12px] bg-[var(--zf-canvas)] border border-[var(--zf-border)] px-3.5 py-2.5 text-[13px] text-white">
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Batal</button>
                                <button type="submit" class="px-6 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[13px] font-medium">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>

                @if ($u->role !== 'admin')
                    <form x-show="permOpen" x-cloak method="POST" action="{{ route('console.users.permissions', $u) }}"
                          class="pt-4 border-t border-[var(--zf-border)] space-y-5">
                        @csrf
                        @method('PATCH')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)] mb-1.5">
                                    Limit Pemakaian Token AI Harian (Kosongkan / 0 = Unlimited)
                                </label>
                                <input type="number" name="daily_token_limit" min="0" value="{{ $u->daily_token_limit }}"
                                       placeholder="Contoh: 50000 (kosong = unlimited)"
                                       class="w-full rounded-[12px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3.5 py-2 text-[13px] font-mono text-white">
                            </div>
                        </div>

                        <div>
                            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)] mb-2">Izin Edit Fitur Umum</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                                @foreach ($features as $fKey => $fLabel)
                                    <label class="flex items-center justify-between gap-2 rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-2 cursor-pointer"
                                           x-data="{ on: {{ in_array($fKey, $uFeatures, true) ? 'true' : 'false' }} }">
                                        <span class="text-[12px] text-white">{{ $fLabel }}</span>
                                        <input type="checkbox" name="features[]" value="{{ $fKey }}" class="sr-only" x-model="on">
                                        <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'">
                                            <span class="inline-block h-4 w-4 transform rounded-full bg-white transition mt-0.5" :class="on ? 'translate-x-4 ml-0.5' : 'translate-x-0.5'"></span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)] mb-2">Izin Edit Assistant Spesifik</p>
                                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                                    @forelse ($assistants as $ast)
                                        <label class="flex items-center justify-between gap-2 rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-2 cursor-pointer"
                                               x-data="{ on: {{ in_array($ast->id, $uAssistants, true) ? 'true' : 'false' }} }">
                                            <span class="text-[12px] text-white">{{ $ast->name }} <span class="text-[10px] font-mono text-[var(--zf-dim)]">({{ strtoupper($ast->channel) }})</span></span>
                                            <input type="checkbox" name="assistants[]" value="{{ $ast->id }}" class="sr-only" x-model="on">
                                            <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'">
                                                <span class="inline-block h-4 w-4 transform rounded-full bg-white transition mt-0.5" :class="on ? 'translate-x-4 ml-0.5' : 'translate-x-0.5'"></span>
                                            </span>
                                        </label>
                                    @empty
                                        <p class="text-[12px] text-[var(--zf-dim)]">Belum ada assistant.</p>
                                    @endforelse
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)] mb-2">Izin Edit Agent Spesifik</p>
                                <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                                    @forelse ($agents as $ag)
                                        <label class="flex items-center justify-between gap-2 rounded-[10px] bg-[var(--zf-card)] border border-[var(--zf-border)] px-3 py-2 cursor-pointer"
                                               x-data="{ on: {{ in_array($ag->id, $uAgents, true) ? 'true' : 'false' }} }">
                                            <span class="text-[12px] text-white">{{ $ag->name }} <span class="text-[10px] font-mono text-[var(--zf-dim)]">({{ $ag->role_title }})</span></span>
                                            <input type="checkbox" name="agents[]" value="{{ $ag->id }}" class="sr-only" x-model="on">
                                            <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full transition" :class="on ? 'bg-[#00B67A]' : 'bg-[#2E3136]'">
                                                <span class="inline-block h-4 w-4 transform rounded-full bg-white transition mt-0.5" :class="on ? 'translate-x-4 ml-0.5' : 'translate-x-0.5'"></span>
                                            </span>
                                        </label>
                                    @empty
                                        <p class="text-[12px] text-[var(--zf-dim)]">Belum ada agent.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button" @click="permOpen = false" class="px-4 py-2 rounded-full bg-[var(--zf-card)] border border-[var(--zf-border)] text-[12px] text-[var(--zf-muted)]">Tutup</button>
                            <button type="submit" class="px-5 py-2 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-[12px] font-medium text-white">Simpan Izin & Limit</button>
                        </div>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>
</div>
@endsection
