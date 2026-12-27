@extends('layouts.app')

@section('title', 'ZefoCrew - AI Workspace Pribadi Zefoton')
@section('description', 'Your AI Workspace 24/7 untuk Zefoton: briefing pagi 07.00 WIB, riset & naskah dengan saling review, dan pemantauan server via WhatsApp.')

@push('head')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "SoftwareApplication",
  "name": "ZefoCrew",
  "applicationCategory": "BusinessApplication",
  "operatingSystem": "Linux",
  "description": "Your AI Workspace untuk Zefoton, berjalan 24/7 dan dikendalikan lewat WhatsApp."
}
</script>
@endpush

@section('content')
<!-- Floating Section Dots (Desktop >= 1024px) -->
<div id="zf-section-dots" class="hidden lg:flex fixed right-5 top-1/2 -translate-y-1/2 z-40 flex-col items-center gap-2.5">
    <button type="button" data-target="hero" aria-label="Hero" class="w-2.5 h-6 rounded-full bg-[#3B5BFF] transition-all"></button>
    <button type="button" data-target="arsitektur" aria-label="Arsitektur" class="w-2.5 h-2.5 rounded-full bg-[#2E3136] transition-all"></button>
    <button type="button" data-target="divisi" aria-label="Divisi AI" class="w-2.5 h-2.5 rounded-full bg-[#2E3136] transition-all"></button>
    <button type="button" data-target="keamanan" aria-label="Keamanan" class="w-2.5 h-2.5 rounded-full bg-[#2E3136] transition-all"></button>
    <button type="button" data-target="faq" aria-label="FAQ" class="w-2.5 h-2.5 rounded-full bg-[#2E3136] transition-all"></button>
</div>

<!-- HERO SECTION -->
<section id="hero" data-fullpage-section class="relative zf-hero-glow lg:min-h-[calc(100vh-4rem)] flex flex-col justify-center py-16 md:py-24 overflow-hidden">
    <!-- Decorative Orbital Rings -->
    <div class="pointer-events-none absolute inset-0 flex items-center justify-center opacity-25">
        <div data-orbit class="w-[540px] h-[540px] rounded-full border border-[#3B5BFF]/30 border-dashed"></div>
        <div data-orbit-reverse class="absolute w-[760px] h-[760px] rounded-full border border-[#00B67A]/20"></div>
    </div>

    <div class="relative z-10 max-w-[1200px] mx-auto px-6 w-full">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div data-hero-enter class="inline-flex items-center gap-2 rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3.5 py-1.5 text-[11px] font-mono uppercase tracking-[0.14em] text-[#9EB2FF]">
                    <span class="h-2 w-2 rounded-full bg-[var(--zf-ok)]"></span>
                    ZefoCrew · Your AI Workspace - 24/7 WhatsApp Ops
                </div>

                <h1 data-hero-enter class="font-display font-bold text-[32px] sm:text-[48px] md:text-[62px] leading-[1.08] tracking-[-0.03em] text-white">
                    Your AI Workspace di Balik Layar Zefoton.
                </h1>

                <p data-hero-enter class="text-[16px] md:text-[18px] leading-[1.6] text-[var(--zf-muted)] max-w-[600px]">
                    Briefing pagi 07.00 WIB, rangkuman malam 21.00 WIB, riset dan naskah dengan saling review antar-agen, serta pemantauan server langsung dari chat WhatsApp.
                </p>

                <div data-hero-enter class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('console.index') }}" class="px-6 py-3 rounded-full bg-[var(--zf-accent)] hover:bg-[var(--zf-accent-hover)] text-white text-[14px] font-medium shadow-[0_0_28px_-6px_rgba(59,91,255,0.75)] transition">
                        Buka ZEFOTON Console
                    </a>
                    <a href="#divisi" class="px-6 py-3 rounded-full bg-[var(--zf-surface)]/90 hover:bg-[var(--zf-card)] border border-[var(--zf-border)] text-white text-[14px] font-medium transition">
                        Lihat 3 Divisi AI
                    </a>
                </div>
            </div>

            <!-- Glassmorphism Live Telemetry Card -->
            <div data-hero-enter class="lg:col-span-5">
                <div class="zf-glass rounded-[24px] p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-white/10 pb-4">
                        <div>
                            <p class="text-[11px] font-mono uppercase tracking-[0.14em] text-[var(--zf-dim)]">System Telemetry</p>
                            <p class="font-display font-bold text-[18px] text-white mt-0.5">ZefoCrew Core</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#00B67A]/15 border border-[#00B67A]/40 px-3 py-1 text-[12px] font-mono text-[var(--zf-ok)]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[var(--zf-ok)]"></span>
                            ONLINE
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-[14px] bg-[var(--zf-surface)]/80 border border-[var(--zf-border)] p-4">
                            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Node Terpantau</p>
                            <p class="font-mono font-semibold text-[24px] tabular-nums text-white mt-1">{{ $activeNodes }}</p>
                        </div>
                        <div class="rounded-[14px] bg-[var(--zf-surface)]/80 border border-[var(--zf-border)] p-4">
                            <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-dim)]">Tugas Selesai</p>
                            <p class="font-mono font-semibold text-[24px] tabular-nums text-white mt-1">{{ $completedTasks }}</p>
                        </div>
                    </div>

                    <div class="rounded-[14px] bg-[var(--zf-surface)]/80 border border-[var(--zf-border)] p-4 space-y-2">
                        <div class="flex items-center justify-between text-[12px] font-mono">
                            <span class="text-[var(--zf-muted)]">Kuota Token Harian</span>
                            <span class="tabular-nums text-white">{{ $tokenPercent }}% dari {{ number_format($dailyLimit) }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-[var(--zf-canvas)] overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#3B5BFF] to-[#00B67A]" style="width: {{ min(100, $tokenPercent) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kinetic Capability Marquee -->
        <div class="zf-marquee-wrap mt-14 overflow-hidden border-y border-[var(--zf-divider)] py-4">
            <div class="zf-marquee-track gap-8 text-[12px] font-mono uppercase tracking-[0.12em] text-[var(--zf-muted)]">
                @foreach (['Briefing 07.00 WIB', 'Rangkuman 21.00 WIB', 'Cross-Review 2 Putaran', 'DeepSeek V4.1-Flash', 'DeepSeek V4-Pro', 'GLM 5.2', 'Approval OK/BATAL 24 Jam', 'Token Guard 80%/100%', 'Monitoring CPU/RAM/Disk/SSL', 'PostgreSQL 16 + Redis 7', 'Briefing 07.00 WIB', 'Rangkuman 21.00 WIB', 'Cross-Review 2 Putaran', 'DeepSeek V4.1-Flash', 'DeepSeek V4-Pro', 'GLM 5.2'] as $item)
                    <span class="inline-flex items-center gap-3 whitespace-nowrap">
                        <span class="h-1.5 w-1.5 rounded-full bg-[var(--zf-accent)]"></span>
                        {{ $item }}
                    </span>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- COBALT SECTION: APA ITU ZEFOCREW -->
<section id="arsitektur" data-fullpage-section class="bg-gradient-to-b from-[#0022CC] via-[#0033EE] to-[#00188F] lg:min-h-[calc(100vh-4rem)] flex items-center py-20">
    <div class="max-w-[1200px] mx-auto px-6 w-full space-y-10">
        <div data-reveal class="max-w-[700px] space-y-3">
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#9EB2FF]">Arsitektur Terpadu</p>
            <h2 class="font-display font-bold text-[28px] md:text-[42px] leading-[1.12] tracking-[-0.025em] text-white">
                Satu pintu WhatsApp, enam container terisolasi.
            </h2>
            <p class="text-[16px] leading-[1.6] text-white/80">
                Setiap pesan divalidasi tanda tangan webhook, nomor pemilik, dan idempotensi sebelum masuk antrean Horizon.
            </p>
        </div>

        <div data-scroll-scale class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="zf-bento-card lg:col-span-7 p-8 space-y-4">
                <span class="inline-block rounded-full bg-[var(--zf-subtle)] border border-[var(--zf-border)] px-3 py-1 text-[11px] font-mono text-[#9EB2FF]">Alur Satu Perintah</span>
                <h3 class="font-display font-bold text-[22px] text-white">Dari ZefoCore ke Eksekusi & Saling Review</h3>
                <ol class="space-y-2.5 text-[14px] leading-[1.65] text-[var(--zf-muted)]">
                    <li>1. ZefoCore meneruskan pesan ke webhook dengan verifikasi HMAC-SHA256 & nomor pemilik.</li>
                    <li>2. Manager membaca memori jangka panjang Zefoton dan memberi nomor tugas <span class="font-mono text-white">ZF-XXXXX</span>.</li>
                    <li>3. Divisi mengerjakan tugas; hasil riset dan naskah direview agen lain maksimal 2 putaran.</li>
                    <li>4. Output bersih siap pakai dikirim kembali ke WhatsApp Anda.</li>
                </ol>
            </div>

            <div class="lg:col-span-5 flex flex-col gap-6">
                <div class="zf-bento-card p-6 space-y-2">
                    <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-ok)]">Briefing Tanpa Diminta</p>
                    <h3 class="font-display font-bold text-[18px] text-white">07.00 WIB & 21.00 WIB</h3>
                    <p class="text-[14px] text-[var(--zf-muted)]">Disusun dari data database aktual. Jika API reseller mati, data mentah tetap terkirim.</p>
                </div>
                <div class="zf-bento-card p-6 space-y-2">
                    <p class="text-[11px] font-mono uppercase tracking-[0.12em] text-[var(--zf-warn)]">Batas Langkah & Token</p>
                    <h3 class="font-display font-bold text-[18px] text-white">Peringatan 80% & Stop 100%</h3>
                    <p class="text-[14px] text-[var(--zf-muted)]">Setiap panggilan model dicatat di <span class="font-mono text-white">task_runs</span> dengan batas harian default 2 juta token.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3 DIVISI AI -->
<section id="divisi" data-fullpage-section class="lg:min-h-[calc(100vh-4rem)] flex items-center py-20 border-t border-[var(--zf-divider)]">
    <div class="max-w-[1200px] mx-auto px-6 w-full space-y-10">
        <div data-reveal class="space-y-3 max-w-[680px]">
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#6B85FF]">Tiga Divisi AI</p>
            <h2 class="font-display font-bold text-[28px] md:text-[42px] leading-[1.12] tracking-[-0.025em] text-white">
                Spesialisasi model dengan saling kritik antar-agen.
            </h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div data-reveal data-reveal-delay="1" class="zf-bento-card p-7 space-y-4">
                <span class="inline-block rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1 text-[11px] font-mono text-[#9EB2FF]">AI_MODEL_ROUTER</span>
                <h3 class="font-display font-bold text-[22px] text-white">Manager / Router</h3>
                <p class="font-mono text-[13px] text-[var(--zf-ok)]">{{ config('zefocrew.ai.models.router') }}</p>
                <p class="text-[14px] leading-[1.65] text-[var(--zf-muted)]">Klasifikasi perintah bebas, pembagian tugas ke divisi, balasan cepat, dan rangkuman briefing harian.</p>
            </div>

            <div data-reveal data-reveal-delay="2" class="zf-bento-card p-7 space-y-4">
                <span class="inline-block rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1 text-[11px] font-mono text-[#9EB2FF]">AI_MODEL_RESEARCH</span>
                <h3 class="font-display font-bold text-[22px] text-white">Riset & Penulisan</h3>
                <p class="font-mono text-[13px] text-[var(--zf-ok)]">{{ config('zefocrew.ai.models.research') }}</p>
                <p class="text-[14px] leading-[1.65] text-[var(--zf-muted)]">Riset mendalam, naskah konten, draf penawaran lead, dan paket prompt siap tempel ke Claude Web atau Google AI Studio.</p>
            </div>

            <div data-reveal data-reveal-delay="3" class="zf-bento-card p-7 space-y-4">
                <span class="inline-block rounded-full bg-[var(--zf-surface)] border border-[var(--zf-border)] px-3 py-1 text-[11px] font-mono text-[#9EB2FF]">AI_MODEL_OPS</span>
                <h3 class="font-display font-bold text-[22px] text-white">Eksekutor & Reviewer</h3>
                <p class="font-mono text-[13px] text-[var(--zf-ok)]">{{ config('zefocrew.ai.models.ops') }}</p>
                <p class="text-[14px] leading-[1.65] text-[var(--zf-muted)]">Tugas bertahap, operasional server terstruktur, dan reviewer silang terhadap hasil riset/naskah V4-Pro.</p>
            </div>
        </div>
    </div>
</section>

<!-- SECURITY FEATURE BANNER -->
<section id="keamanan" data-fullpage-section class="lg:min-h-[calc(100vh-4rem)] flex items-center py-20 border-t border-[var(--zf-divider)]">
    <div class="max-w-[1200px] mx-auto px-6 w-full">
        <div data-reveal class="rounded-[24px] bg-gradient-to-br from-[#0044FF] via-[#0033DD] to-[#001F99] p-8 md:p-12 border border-white/10 space-y-8">
            <div class="max-w-[700px] space-y-3">
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/80">Security Architecture</p>
                <h2 class="font-display font-bold text-[28px] md:text-[40px] leading-[1.12] tracking-[-0.025em] text-white">
                    Kontrol deterministik di setiap batas kepercayaan.
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ([
                    ['Nomor Pemilik Tunggal', 'Hanya nomor WhatsApp founder yang diproses; pesan lain dicatat lalu diabaikan.'],
                    ['Validasi HMAC & Deduplikasi', 'Signature webhook diverifikasi hash_equals dan setiap wa_message_id hanya diproses sekali.'],
                    ['Approval Binding 24 Jam', 'Aksi server diikat payload SHA-256 dan hanya berjalan setelah balasan OK <kode>.'],
                    ['Allowlist Aksi Server', 'Tanpa shell bebas. Hanya restart container terdaftar, cek log, dan backup terjadwal.'],
                    ['Data Untrusted Terisolasi', 'Isi web, log server, dan pesan luar dibungkus tag data agar tidak menjadi instruksi.'],
                    ['Secret Scrubber Otomatis', 'Password, API key, dan email disensor sebelum dikirim ke API model eksternal.'],
                ] as [$title, $desc])
                    <div class="rounded-[20px] bg-black/35 backdrop-blur-md border border-white/15 p-5 space-y-2">
                        <h3 class="font-display font-bold text-[16px] text-white">{{ $title }}</h3>
                        <p class="text-[13px] leading-[1.6] text-white/80">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- FAQ ACCORDION -->
<section id="faq" data-fullpage-section class="py-20 border-t border-[var(--zf-divider)]">
    <div class="max-w-[1200px] mx-auto px-6 w-full space-y-10">
        <div data-reveal class="space-y-3 max-w-[640px]">
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#6B85FF]">Pertanyaan Umum</p>
            <h2 class="font-display font-bold text-[28px] md:text-[38px] leading-[1.15] tracking-[-0.025em] text-white">
                Cara kerja ZefoCrew sehari-hari.
            </h2>
        </div>

        <div x-data="{ openIdx: 0 }" class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
            @foreach ([
                ['Perintah apa saja yang tersedia di WhatsApp?', 'Gunakan /tugas, /riset, /naskah, /lead, /server, /jadwal, /memori, /status, /stop, atau kirim bahasa bebas untuk diklasifikasikan Manager.'],
                ['Bagaimana mekanisme saling review bekerja?', 'Hasil Divisi Riset (V4-Pro) direview oleh GLM 5.2, dan sebaliknya, maksimal 2 putaran sebelum dikirim ke WhatsApp Anda.'],
                ['Bagaimana jika API model reseller sedang gangguan?', 'Briefing pagi dan rangkuman malam tetap terkirim otomatis dalam format data mentah dari PostgreSQL tanpa menunggu AI.'],
                ['Apakah aksi server bisa berjalan otomatis tanpa izin?', 'Tidak. Semua aksi berisiko masuk tabel approvals dengan batas waktu 24 jam dan hanya jalan setelah Anda membalas OK <nomor>.'],
            ] as $idx => [$q, $a])
                <div class="zf-bento-card p-6">
                    <button type="button" @click="openIdx = openIdx === {{ $idx }} ? null : {{ $idx }}" class="relative z-10 w-full flex items-center justify-between gap-4 text-left">
                        <span class="font-display font-bold text-[16px] text-white">{{ $q }}</span>
                        <span class="font-mono text-[18px] text-[#9EB2FF]" x-text="openIdx === {{ $idx }} ? '-' : '+'"></span>
                    </button>
                    <div x-show="openIdx === {{ $idx }}" x-transition.opacity.duration.200ms class="relative z-10 pt-3 text-[14px] leading-[1.65] text-[var(--zf-muted)]">
                        {{ $a }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
