<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-brand-100 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="h-16 flex items-center justify-between gap-4">

            {{-- Brand / Logo --}}
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center shadow-sm shadow-brand-600/20 group-hover:scale-105 transition">
                    <span class="text-white font-extrabold text-sm tracking-tight">YIP</span>
                </div>

                <div class="leading-tight">
                    <h1 class="font-extrabold text-brand-950 text-sm sm:text-base tracking-tight">
                        Yayasan Islamiyah Palembang
                    </h1>
                    <p class="text-[11px] sm:text-xs font-medium text-brand-600">
                        Layanan PPDB Online {{ date('Y') }}/{{ date('Y') + 1 }}
                    </p>
                </div>
            </a>

            {{-- Navigasi Desktop --}}
            <nav class="hidden md:flex items-center gap-2 text-sm font-semibold">
                <a href="{{ url('/') }}"
                    class="px-3.5 py-2 rounded-xl transition {{ request()->is('/') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:text-brand-700 hover:bg-brand-50/60' }}">
                    Beranda
                </a>

                @if (Route::has('ppdb.index'))
                <a href="{{ route('ppdb.index') }}"
                    class="px-3.5 py-2 rounded-xl transition {{ request()->routeIs('ppdb.index') ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:text-brand-700 hover:bg-brand-50/60' }}">
                    Formulir PPDB
                </a>
                @endif

                @if (Route::has('ppdb.cek-status'))
                <a href="{{ route('ppdb.cek-status') }}"
                    class="px-3.5 py-2 rounded-xl transition {{ request()->routeIs('ppdb.cek-status') ? 'bg-brand-600 text-white shadow-sm' : 'text-slate-600 hover:text-brand-700 hover:bg-brand-50/60' }}">
                    Cek Status Pendaftaran
                </a>
                @endif
            </nav>

            {{-- Tombol Menu Mobile --}}
            <button id="user-mobile-menu-btn" type="button" aria-label="Buka menu navigasi" aria-expanded="false"
                class="md:hidden p-2 rounded-xl text-brand-800 hover:bg-brand-50 border border-brand-100 transition">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

        </div>
    </div>

    {{-- Dropdown Navigasi Mobile --}}
    <div id="user-mobile-menu" class="hidden md:hidden border-t border-brand-100 bg-white">
        <nav class="px-4 py-3 space-y-1.5 text-sm font-semibold">
            <a href="{{ url('/') }}"
                class="block px-3.5 py-2.5 rounded-xl transition {{ request()->is('/') ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-brand-50' }}">
                Beranda
            </a>

            @if (Route::has('ppdb.index'))
            <a href="{{ route('ppdb.index') }}"
                class="block px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('ppdb.index') ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-brand-50' }}">
                Formulir PPDB
            </a>
            @endif

            @if (Route::has('ppdb.cek-status'))
            <a href="{{ route('ppdb.cek-status') }}"
                class="block px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('ppdb.cek-status') ? 'bg-brand-600 text-white' : 'text-slate-700 hover:bg-brand-50' }}">
                Cek Status Pendaftaran
            </a>
            @endif
        </nav>
    </div>
</header>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('user-mobile-menu-btn');
        const menu = document.getElementById('user-mobile-menu');
        if (!btn || !menu) return;

        btn.addEventListener('click', () => {
            const isHidden = menu.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', String(!isHidden));
        });
    });
</script>