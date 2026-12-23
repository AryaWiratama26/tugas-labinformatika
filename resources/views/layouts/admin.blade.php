<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Beranda') · Admin Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400;12..96,500;12..96,600;12..96,700&family=Space+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        body { font-family: 'Space Grotesk', sans-serif; background-color: #FFFFFF; color: #000000; }
        .font-display { font-family: 'Bricolage Grotesque', sans-serif; }
        .swal2-popup { font-family: 'Space Grotesk', sans-serif !important; border-radius: 1.25rem !important; }
        .swal2-confirm, .swal2-cancel { border-radius: 0.75rem !important; font-weight: 600 !important; }
    </style>
</head>
<body class="min-h-screen flex text-sm">
    
    <!-- Mobile overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-20 hidden lg:hidden backdrop-blur-sm" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="w-64 bg-white border-r border-black/5 flex flex-col fixed h-full z-30 transition-transform duration-300 -translate-x-full lg:translate-x-0">
        <div class="h-20 flex items-center justify-between px-6 border-b border-black/5">
            <div class="flex items-center space-x-3">
                <img src="{{ asset('images/logo-upb.png') }}" alt="UPB" class="h-8 w-auto">
                <div class="w-px h-6 bg-black/10"></div>
                <img src="{{ asset('images/simbaft.png') }}" alt="SIMBA FT" class="h-7 w-auto">
            </div>
            <button type="button" class="lg:hidden text-black/60" onclick="toggleSidebar()" aria-label="Tutup menu">
                <i class="ph ph-x text-2xl"></i>
            </button>
        </div>
        @php
            $navGroups = [
                '' => [
                    ['Beranda', 'dashboard', 'admin.dashboard', 'ph-house'],
                    ['Tugas Masuk', 'submissions.*', 'admin.submissions.index', 'ph-tray'],
                ],
                'Isi form mahasiswa' => [
                    ['Mata Kuliah', 'subjects.*', 'admin.subjects.index', 'ph-book-open-text'],
                    ['Modul & Tenggat', 'modules.*', 'admin.modules.index', 'ph-files'],
                    ['Kelas Lab', 'classes.*', 'admin.classes.index', 'ph-users-three'],
                ],
                'Lainnya' => [
                    ['Panduan', 'help.*', 'admin.help.index', 'ph-question'],
                    ['API Key', 'api-keys.*', 'admin.api-keys.index', 'ph-key'],
                ],
            ];
        @endphp
        <nav class="flex-1 p-4 overflow-y-auto" aria-label="Menu utama">
            @foreach($navGroups as $group => $items)
            @if($group)<p class="px-4 pt-5 pb-1.5 text-xs font-semibold text-black/60">{{ $group }}</p>@endif
            <div class="space-y-1">
                @foreach($items as [$label, $pattern, $route, $icon])
                @php $isActive = request()->routeIs('admin.'.$pattern); @endphp
                <a href="{{ route($route) }}" @if($isActive) aria-current="page" @endif class="flex items-center gap-3 px-4 py-2.5 rounded-2xl transition-colors {{ $isActive ? 'bg-[#193CB8] text-white' : 'text-black/70 hover:bg-black/5' }}">
                    <i class="ph {{ $icon }} text-xl" aria-hidden="true"></i>
                    <span class="font-medium">{{ $label }}</span>
                    @if($route === 'admin.submissions.index' && $navUngradedCount > 0)
                    <span class="ml-auto min-w-6 px-1.5 py-0.5 rounded-full bg-[#FFDF20] text-black text-xs font-bold text-center" title="{{ $navUngradedCount }} tugas belum dinilai">{{ $navUngradedCount > 99 ? '99+' : $navUngradedCount }}</span>
                    @endif
                </a>
                @endforeach
            </div>
            @endforeach
        </nav>
        <div class="p-4 border-t border-black/5 space-y-1">
            <a href="{{ route('submissions.create') }}" target="_blank" rel="noopener" class="flex items-center gap-3 px-4 py-2.5 rounded-2xl text-black/70 hover:bg-black/5 font-medium transition-colors">
                <i class="ph ph-arrow-square-out text-xl" aria-hidden="true"></i>Lihat form mahasiswa
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 rounded-2xl text-red-600 hover:bg-red-50 font-medium transition-colors cursor-pointer">
                    <i class="ph ph-sign-out text-xl" aria-hidden="true"></i>Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 lg:ml-64 flex flex-col min-h-screen transition-all duration-300 w-full">
        <header class="h-20 bg-white/90 backdrop-blur-md border-b border-black/5 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-10">
            <div class="flex items-center space-x-4 min-w-0">
                <button type="button" class="lg:hidden flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-black/15 text-black/75 font-semibold" onclick="toggleSidebar()">
                    <i class="ph ph-list text-xl" aria-hidden="true"></i>Menu
                </button>
                <div class="min-w-0">
                    @php
                        $crumbLabels = ['subjects' => 'Mata Kuliah', 'modules' => 'Modul & Tenggat', 'classes' => 'Kelas Lab', 'submissions' => 'Tugas Masuk', 'help' => 'Panduan', 'api-keys' => 'API Key'];
                        $crumbActions = ['index' => null, 'create' => 'Tambah', 'edit' => 'Ubah', 'show' => 'Detail'];
                        $routeParts = explode('.', request()->route()?->getName() ?? '');
                        $crumbs = [['label' => 'Beranda', 'url' => route('admin.dashboard')]];
                        if (($routeParts[1] ?? '') !== 'dashboard' && isset($routeParts[1])) {
                            $section = $routeParts[1];
                            $action = $routeParts[2] ?? 'index';
                            $crumbs[] = ['label' => $crumbLabels[$section] ?? ucfirst($section), 'url' => ($action === 'index' ? null : route('admin.'.$section.'.index'))];
                            if (!empty($crumbActions[$action])) $crumbs[] = ['label' => $crumbActions[$action], 'url' => null];
                        }
                    @endphp
                    @if(count($crumbs) > 1)
                    <nav class="flex items-center space-x-1.5 text-xs text-black/60 mb-0.5" aria-label="Breadcrumb">
                        @foreach($crumbs as $i => $crumb)
                            @if($i > 0)<i class="ph ph-caret-right text-[10px]"></i>@endif
                            @if($crumb['url'])
                                <a href="{{ $crumb['url'] }}" class="hover:text-[#193CB8] transition-colors truncate">{{ $crumb['label'] }}</a>
                            @else
                                <span class="{{ $loop->last ? 'text-black/70 font-medium' : '' }} truncate">@yield('breadcrumb_last', $crumb['label'])</span>
                            @endif
                        @endforeach
                    </nav>
                    @endif
                    <h2 class="font-display text-lg lg:text-xl font-semibold truncate">@yield('title', 'Beranda')</h2>
                </div>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-full bg-gray-200 border-2 border-white shadow-sm flex items-center justify-center hidden sm:flex">
                    <i class="ph ph-user text-gray-500"></i>
                </div>
                <div class="hidden sm:block">
                    <p class="font-medium leading-none text-sm">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-xs text-black/60 mt-1 hidden sm:block">Administrator</p>
                </div>
            </div>
        </header>

        <div class="p-4 lg:p-8 overflow-x-clip w-full max-w-full">
            {{-- Pesan hasil aksi tetap tampil sampai ditutup, jadi tidak keburu hilang sebelum dibaca --}}
            @foreach(['success' => ['ph-check-circle', 'bg-green-50 border-green-200 text-green-800'], 'error' => ['ph-warning-circle', 'bg-red-50 border-red-200 text-red-800']] as $type => [$icon, $color])
            @if(session($type))
            <div data-flash role="status" class="mb-5 flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 rounded-2xl border {{ $color }}">
                <i class="ph {{ $icon }} text-xl" aria-hidden="true"></i>
                <p class="font-medium flex-1 min-w-0 basis-40">{{ session($type) }}</p>
                @if($type === 'success' && ($next = session('next')))
                <a href="{{ $next['url'] }}" class="font-semibold underline underline-offset-2">{{ $next['label'] }}</a>
                @endif
                @if($type === 'success' && ($undo = session('undo')))
                <form action="{{ $undo['url'] }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="{{ $undo['action'] }}">
                    @foreach($undo['ids'] as $id)<input type="hidden" name="ids[]" value="{{ $id }}">@endforeach
                    <button type="submit" class="font-semibold underline underline-offset-2 cursor-pointer">Urungkan</button>
                </form>
                @endif
                <button type="button" data-flash-close class="p-1 cursor-pointer" aria-label="Tutup pesan"><i class="ph ph-x"></i></button>
            </div>
            @endif
            @endforeach

            @yield('content')
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/admin.js') }}"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }
    </script>
    @stack('scripts')
</body>
</html>
