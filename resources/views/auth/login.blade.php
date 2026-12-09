@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="min-h-screen lg:grid lg:grid-cols-12"
     x-data="{
         email: @js((string) old('email', '')),
         password: '',
         showPass: false,
         activeDemo: '',
         ts: {{ now()->timestamp * 1000 }},
         clockStr: '{{ now()->format('H:i') }}',
         init() {
             setInterval(() => {
                 this.ts += 1000;
                 const d = new Date(this.ts);
                 this.clockStr = d.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false, hour: '2-digit', minute: '2-digit' }).replace(/\./g, ':');
             }, 1000);
         },
         fillDemo(e, key) {
             this.email = e;
             this.password = 'password123';
             this.activeDemo = key;
         }
     }">

    {{-- Desktop Left Showcase Panel (Rich Glass Visual Stage) --}}
    <div class="hero-mesh relative hidden lg:col-span-6 xl:col-span-7 lg:flex lg:flex-col lg:justify-between overflow-hidden p-10 xl:p-14 text-white">
        <div class="pointer-events-none absolute inset-0 grid-pattern opacity-60"></div>
        <div class="pointer-events-none absolute -top-24 -right-24 h-80 w-80 rounded-full opacity-35 blur-3xl" style="background: var(--brand-primary);"></div>
        <div class="pointer-events-none absolute -bottom-28 -left-20 h-80 w-80 rounded-full bg-emerald-400/20 blur-3xl"></div>

        {{-- Top Brand & Live Clock --}}
        <div class="relative z-10 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                @if($branding['school_logo_path'])
                    <img src="{{ asset('storage/'.$branding['school_logo_path']) }}" alt="Logo Sekolah" class="h-12 w-12 rounded-2xl object-contain bg-white p-1.5 shadow-lg">
                @else
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl btn-brand font-display text-lg font-bold tracking-tight">
                        {{ strtoupper(substr($branding['app_name'], 0, 2)) }}
                    </div>
                @endif
                <div>
                    <div class="font-display text-lg font-bold tracking-tight text-white">{{ $branding['app_name'] }}</div>
                    <div class="text-xs font-medium text-slate-300">{{ $branding['school_name'] }}</div>
                </div>
            </div>

            <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.07] px-3.5 py-1.5 text-xs font-semibold text-slate-200 backdrop-blur-sm tabular-nums">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                </span>
                <span x-text="clockStr + ' WIB'">{{ now()->format('H:i') }} WIB</span>
            </div>
        </div>

        {{-- Center Headline + Interactive Visual Product Stage --}}
        <div class="relative z-10 my-auto max-w-xl space-y-7 py-8">
            <div class="space-y-3.5">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.08] px-3.5 py-1.5 text-xs font-semibold text-sky-200 backdrop-blur-sm">
                    <span class="h-1.5 w-1.5 rounded-full bg-sky-300"></span>
                    Satu Ekosistem &middot; Sekolah, Siswa &amp; Industri
                </div>
                <h2 class="font-display text-4xl xl:text-[2.85rem] font-bold tracking-tight leading-[1.12] text-white">
                    Kelola PKL lebih <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-300 via-blue-300 to-emerald-300">rapi, cepat, dan real-time.</span>
                </h2>
                <p class="text-sm leading-relaxed text-slate-300 max-w-lg">
                    {{ $branding['app_tagline'] }}.
                </p>
            </div>

            {{-- Visual Preview Bento Stage (Layered Glass UI) --}}
            <div class="grid grid-cols-12 gap-3.5">
                {{-- Simulated Live Attendance Card --}}
                <div class="col-span-7 rounded-2xl border border-white/15 bg-white/[0.08] p-4 backdrop-blur-md shadow-xl space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-400/20 text-emerald-300 ring-1 ring-emerald-400/30">
                                <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/></svg>
                            </span>
                            <div>
                                <div class="text-xs font-bold text-white">Presensi Selfie + GPS</div>
                                <div class="text-xs text-slate-400">Validasi radius &amp; server WIB</div>
                            </div>
                        </div>
                        <span class="rounded-full bg-emerald-400/20 px-2 py-0.5 text-xs font-semibold text-emerald-300">Tervalidasi</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <div class="rounded-xl bg-slate-950/45 border border-white/10 px-3 py-2">
                            <div class="text-xs text-slate-400">Radius Area</div>
                            <div class="font-mono text-sm font-bold text-emerald-300">Dalam Batas</div>
                        </div>
                        <div class="rounded-xl bg-slate-950/45 border border-white/10 px-3 py-2">
                            <div class="text-xs text-slate-400">Kamera</div>
                            <div class="font-mono text-sm font-bold text-sky-300">Live Selfie</div>
                        </div>
                    </div>
                </div>

                {{-- Simulated Journal & Score Card --}}
                <div class="col-span-5 rounded-2xl border border-white/15 bg-white/[0.08] p-4 backdrop-blur-md shadow-xl flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-400/20 text-sky-300 ring-1 ring-sky-400/30">
                            <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25v14.25"/></svg>
                        </span>
                        <span class="font-mono text-xs font-bold text-sky-200">PDF &amp; CSV</span>
                    </div>
                    <div class="mt-3">
                        <div class="text-xs font-bold text-white">Jurnal &amp; Penilaian</div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white/10">
                            <div class="h-full w-4/5 rounded-full bg-gradient-to-r from-sky-400 to-emerald-400"></div>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-xs text-slate-400">
                            <span>Review cepat</span>
                            <span class="font-semibold text-white">4 Peran</span>
                        </div>
                    </div>
                </div>

                {{-- Bottom Compact Feature Strip --}}
                <div class="col-span-12 grid grid-cols-3 gap-2.5">
                    <div class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.05] px-3.5 py-2.5">
                        <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                        <span class="text-xs font-semibold text-slate-200">Monitoring Industri</span>
                    </div>
                    <div class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.05] px-3.5 py-2.5">
                        <span class="h-2 w-2 rounded-full bg-sky-400"></span>
                        <span class="text-xs font-semibold text-slate-200">Izin &amp; Lampiran</span>
                    </div>
                    <div class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.05] px-3.5 py-2.5">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span class="text-xs font-semibold text-slate-200">Kartu &amp; Nilai Final</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="relative z-10 flex items-center justify-between text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ $branding['school_name'] }}</span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.06] px-3 py-1 font-medium text-slate-200">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                PWA Installable
            </span>
        </div>
    </div>

    {{-- Mobile Curved Hero Banner (< lg) --}}
    <div class="hero-mesh relative overflow-hidden px-6 pt-10 pb-20 text-white lg:hidden">
        <div class="pointer-events-none absolute inset-0 grid-pattern opacity-50"></div>
        <div class="relative z-10 mx-auto max-w-md">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    @if($branding['school_logo_path'])
                        <img src="{{ asset('storage/'.$branding['school_logo_path']) }}" alt="Logo Sekolah" class="h-12 w-12 rounded-2xl object-contain bg-white p-1.5 shadow-md">
                    @else
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl btn-brand font-display text-lg font-bold">
                            {{ strtoupper(substr($branding['app_name'], 0, 2)) }}
                        </div>
                    @endif
                    <div>
                        <h1 class="font-display text-xl font-bold tracking-tight text-white">{{ $branding['app_name'] }}</h1>
                        <p class="text-xs font-medium text-slate-300">{{ $branding['school_name'] }}</p>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 font-mono text-xs font-semibold text-sky-200 backdrop-blur-xs">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                    <span x-text="clockStr">{{ now()->format('H:i') }}</span>
                </span>
            </div>

            <p class="mt-5 font-display text-lg font-bold leading-snug text-white">
                Kelola PKL lebih <span class="text-sky-300">rapi &amp; real-time.</span>
            </p>
            <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
                <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-slate-200">Selfie + GPS</span>
                <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-slate-200">Jurnal Harian</span>
                <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-slate-200">Monitoring</span>
            </div>
        </div>
    </div>

    {{-- Right Login Form Panel (Overlaps Mobile Hero Cleanly) --}}
    <div class="relative z-20 -mt-12 flex flex-col items-center justify-center px-4 pb-10 lg:mt-0 lg:col-span-6 xl:col-span-5 lg:px-10 lg:py-10">
        <div class="w-full max-w-md space-y-5">
            <div class="surface-card rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-900/8">
                <div>
                    <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900">Selamat datang</h2>
                    <p class="mt-1 text-sm text-slate-500">Masuk dengan akun PKL Anda.</p>
                </div>

                @if(session('success'))
                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Email</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                            </span>
                            <input id="email" name="email" type="email" x-model="email" required autofocus autocomplete="email"
                                   placeholder="nama@sipkl.sch.id"
                                   class="w-full rounded-xl border border-slate-300/90 bg-white pl-10 pr-4 py-2.5 text-sm placeholder:text-slate-400">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            </span>
                            <input id="password" name="password" :type="showPass ? 'text' : 'password'" x-model="password" required autocomplete="current-password"
                                   placeholder="Masukkan kata sandi"
                                   class="w-full rounded-xl border border-slate-300/90 bg-white pl-10 pr-11 py-2.5 text-sm placeholder:text-slate-400">
                            <button type="button" @click="showPass = !showPass"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1 text-slate-400 hover:text-slate-700 cursor-pointer"
                                    :title="showPass ? 'Sembunyikan' : 'Tampilkan'">
                                <svg x-show="!showPass" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <svg x-show="showPass" x-cloak class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-slate-300">
                            Tetap masuk di perangkat ini
                        </label>
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl btn-brand px-4 py-3 text-sm font-bold cursor-pointer">
                        <span>Masuk ke {{ $branding['app_name'] }}</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </button>
                </form>

                @if(app()->isLocal())
                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2.5">Isi Cepat Akun Demo</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="fillDemo('admin@sipkl.sch.id', 'admin')"
                                    :class="activeDemo === 'admin' ? 'border-blue-400 bg-blue-50 ring-2 ring-blue-100' : 'border-slate-200 bg-slate-50/80 hover:border-blue-300 hover:bg-blue-50/50'"
                                    class="rounded-xl border px-3 py-2 text-left text-xs transition cursor-pointer">
                                <div class="font-bold text-slate-900">Admin Sekolah</div>
                                <div class="truncate text-slate-500 font-mono">admin@sipkl.sch.id</div>
                            </button>
                            <button type="button" @click="fillDemo('guru@sipkl.sch.id', 'guru')"
                                    :class="activeDemo === 'guru' ? 'border-sky-400 bg-sky-50 ring-2 ring-sky-100' : 'border-slate-200 bg-slate-50/80 hover:border-sky-300 hover:bg-sky-50/50'"
                                    class="rounded-xl border px-3 py-2 text-left text-xs transition cursor-pointer">
                                <div class="font-bold text-slate-900">Guru Pembimbing</div>
                                <div class="truncate text-slate-500 font-mono">guru@sipkl.sch.id</div>
                            </button>
                            <button type="button" @click="fillDemo('industri@sipkl.sch.id', 'industri')"
                                    :class="activeDemo === 'industri' ? 'border-amber-400 bg-amber-50 ring-2 ring-amber-100' : 'border-slate-200 bg-slate-50/80 hover:border-amber-300 hover:bg-amber-50/50'"
                                    class="rounded-xl border px-3 py-2 text-left text-xs transition cursor-pointer">
                                <div class="font-bold text-slate-900">Pemb. Industri</div>
                                <div class="truncate text-slate-500 font-mono">industri@sipkl.sch.id</div>
                            </button>
                            <button type="button" @click="fillDemo('siswa@sipkl.sch.id', 'siswa')"
                                    :class="activeDemo === 'siswa' ? 'border-emerald-400 bg-emerald-50 ring-2 ring-emerald-100' : 'border-slate-200 bg-slate-50/80 hover:border-emerald-300 hover:bg-emerald-50/50'"
                                    class="rounded-xl border px-3 py-2 text-left text-xs transition cursor-pointer">
                                <div class="font-bold text-slate-900">Siswa PKL</div>
                                <div class="truncate text-slate-500 font-mono">siswa@sipkl.sch.id</div>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <p class="text-center text-xs text-slate-400 lg:hidden">
                &copy; {{ date('Y') }} {{ $branding['school_name'] }}
            </p>
        </div>
    </div>
</div>
@endsection
