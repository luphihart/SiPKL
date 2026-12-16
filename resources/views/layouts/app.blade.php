<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $branding['theme_primary'] }}">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="icon" href="{{ ! empty($branding['school_logo_path']) ? asset('storage/'.$branding['school_logo_path']) : asset('icons/icon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>@yield('title', 'Dashboard') — {{ $branding['app_name'] }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --brand-primary: {{ $branding['theme_primary'] }};
            --brand-accent: {{ $branding['theme_accent'] }};
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen text-slate-900 antialiased selection:bg-brand/15 selection:text-slate-900"
      x-data="{
          sidebarOpen: false,
          sidebarCollapsed: localStorage.getItem('sipkl_sidebar_collapsed') === '1',
          toggleDesktopSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('sipkl_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
          }
      }">
@php
    $authUser = auth()->user();

    $icons = [
        'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25a2.25 2.25 0 01-2.25 2.25h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>',
        'megaphone' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73"/>',
        'chat' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/>',
        'bell' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>',
        'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>',
        'academic' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342"/>',
        'layers' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75L2.25 12l4.179 2.25m0-4.5l5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0l4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0l-5.571 3-5.571-3"/>',
        'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>',
        'building' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/>',
        'clock' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'sun' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/>',
        'pin' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>',
        'camera' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"/><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0z"/>',
        'book' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>',
        'envelope' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>',
        'clipboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0118 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3l1.5 1.5 3-3.75"/>',
        'eye' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
        'star' => '<path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>',
        'award' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 002.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 012.916.52 6.003 6.003 0 01-5.395 4.972m0 0a6.726 6.726 0 01-2.749 1.35m0 0a6.772 6.772 0 01-3.044 0"/>',
        'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>',
        'card' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z"/>',
        'document' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>',
        'cog' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
        'shield' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>',
        'briefcase' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0"/>',
    ];

    $navLink = function (string $routeName, string $label, string $pattern, string $iconKey = 'dashboard', ?int $badge = null) use ($icons) {
        if (! \Illuminate\Support\Facades\Route::has($routeName)) {
            return '';
        }
        $active = request()->routeIs($pattern);
        $classes = $active
            ? 'btn-brand text-white font-semibold'
            : 'text-slate-300 hover:bg-white/[0.07] hover:text-white font-medium';
        $iconColor = $active ? 'text-white' : 'text-slate-400 group-hover:text-slate-200';
        $svgPath = $icons[$iconKey] ?? $icons['dashboard'];
        $iconHtml = '<svg class="h-4.5 w-4.5 shrink-0 transition-colors '.$iconColor.'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">'.$svgPath.'</svg>';
        $badgeHtml = ($badge && $badge > 0)
            ? '<span class="ml-auto inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums '.($active ? 'bg-white/25 text-white' : 'bg-rose-500/90 text-white').'">'.$badge.'</span>'
            : '';
        return '<a href="'.e(route($routeName)).'" class="group flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-all duration-150 '.$classes.'">'.$iconHtml.'<span class="leading-snug">'.e($label).'</span>'.$badgeHtml.'</a>';
    };

    $activeGroup = match (true) {
        request()->routeIs('dashboard', 'announcements.*', 'chat.*', 'notifications.*') => 'utama',
        request()->routeIs('admin.periods.*', 'admin.majors.*', 'admin.classes.*', 'admin.users.*', 'admin.companies.*', 'admin.work-schedules.*', 'admin.holidays.*', 'admin.placements.*') => 'master',
        request()->routeIs('admin.attendances.*', 'supervisor.journals.*', 'supervisor.leaves.*', 'admin.monitoring-questions.*', 'supervisor.monitorings.*', 'supervisor.visits.*', 'admin.assessment-categories.*', 'supervisor.assessments.*') => $authUser->isAdmin() ? 'operasional' : 'pembimbingan',
        request()->routeIs('reports.*', 'admin.settings.*', 'admin.audit-logs.*') => 'laporan',
        request()->routeIs('student.*') => 'siswa',
        request()->routeIs('supervisor.students.*', 'supervisor.attendances.*') => 'pembimbingan',
        default => 'utama',
    };
@endphp

<div class="flex min-h-screen">
    {{-- Mobile Backdrop --}}
    <div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-950/55 backdrop-blur-xs lg:hidden no-print"></div>

    {{-- Floating Obsidian Sidebar Rail --}}
    <aside :class="[
               sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
               sidebarCollapsed ? 'lg:w-0 lg:m-0 lg:overflow-hidden lg:opacity-0' : 'lg:w-[272px] lg:m-3 lg:opacity-100'
           ]"
           class="sidebar-rail fixed inset-y-0 left-0 z-50 flex w-[276px] shrink-0 flex-col text-white transition-all duration-200 lg:sticky lg:top-3 lg:h-[calc(100vh-1.5rem)] lg:z-auto lg:rounded-[26px] no-print">
        {{-- Brand Header --}}
        <div class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
            @if($branding['school_logo_path'])
                <img src="{{ asset('storage/'.$branding['school_logo_path']) }}" alt="Logo" class="h-10 w-10 rounded-xl object-contain bg-white p-1 shadow-sm">
            @else
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl btn-brand font-display font-bold text-base tracking-tight">
                    {{ strtoupper(substr($branding['app_name'], 0, 2)) }}
                </div>
            @endif
            <div class="min-w-0 flex-1">
                <div class="truncate font-display text-base font-bold tracking-tight text-white">{{ $branding['app_name'] }}</div>
                <div class="truncate text-xs font-medium text-slate-400">{{ $branding['school_name'] }}</div>
            </div>
            <button type="button" @click="sidebarOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden cursor-pointer" aria-label="Tutup Menu">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Collapsible Navigation --}}
        <nav class="flex-1 space-y-2.5 overflow-y-auto px-3 py-4"
             x-data="{
                 groups: (() => {
                     const defaults = { utama: true, master: true, operasional: true, laporan: true, siswa: true, pembimbingan: true };
                     try {
                         const saved = JSON.parse(localStorage.getItem('sipkl_menu_groups') || '{}');
                         const merged = { ...defaults, ...saved };
                         merged['{{ $activeGroup }}'] = true;
                         return merged;
                     } catch (e) {
                         return defaults;
                     }
                 })(),
                 toggle(key) {
                     this.groups[key] = !this.groups[key];
                     try { localStorage.setItem('sipkl_menu_groups', JSON.stringify(this.groups)); } catch (e) {}
                 }
             }">

            {{-- Utama --}}
            <div>
                <button type="button" @click="toggle('utama')"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition cursor-pointer">
                    <span>Utama</span>
                    <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="groups.utama ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="groups.utama" x-cloak class="mt-1 space-y-0.5">
                    {!! $navLink('dashboard', 'Dashboard', 'dashboard', 'dashboard') !!}
                    {!! $navLink('announcements.index', 'Pengumuman', 'announcements.*', 'megaphone') !!}
                    {!! $navLink('chat.index', 'Chat Pribadi', 'chat.*', 'chat', $unreadMessagesCount) !!}
                    {!! $navLink('notifications.index', 'Notifikasi', 'notifications.*', 'bell', $unreadNotificationsCount) !!}
                </div>
            </div>

            @if($authUser->isStudent())
                <div class="pt-1">
                    <button type="button" @click="toggle('siswa')"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition cursor-pointer">
                        <span>Kegiatan PKL</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="groups.siswa ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="groups.siswa" x-cloak class="mt-1 space-y-0.5">
                        {!! $navLink('student.attendance.index', 'Presensi Selfie + GPS', 'student.attendance.*', 'camera') !!}
                        {!! $navLink('student.journals.index', 'Jurnal Harian', 'student.journals.*', 'book') !!}
                        {!! $navLink('student.leaves.index', 'Pengajuan Izin', 'student.leaves.*', 'envelope') !!}
                        {!! $navLink('student.performance', 'Performa & Nilai', 'student.performance', 'chart') !!}
                        {!! $navLink('student.card', 'Kartu Siswa', 'student.card*', 'card') !!}
                    </div>
                </div>
            @endif

            @if($authUser->isSupervisor())
                <div class="pt-1">
                    <button type="button" @click="toggle('pembimbingan')"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition cursor-pointer">
                        <span>Pembimbingan</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="groups.pembimbingan ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="groups.pembimbingan" x-cloak class="mt-1 space-y-0.5">
                        {!! $navLink('supervisor.students.index', 'Siswa Bimbingan', 'supervisor.students.*', 'users') !!}
                        {!! $navLink('supervisor.attendances.index', 'Presensi Siswa', 'supervisor.attendances.*', 'camera') !!}
                        {!! $navLink('supervisor.journals.index', 'Review Jurnal', 'supervisor.journals.*', 'book') !!}
                        {!! $navLink('supervisor.leaves.index', 'Pengajuan Izin', 'supervisor.leaves.*', 'envelope') !!}
                        {!! $navLink('supervisor.monitorings.index', 'Monitoring Siswa', 'supervisor.monitorings.*', 'eye') !!}
                        @if($authUser->isSchoolSupervisor())
                            {!! $navLink('supervisor.visits.index', 'Kunjungan Pembimbing', 'supervisor.visits.*', 'briefcase') !!}
                        @endif
                        {!! $navLink('supervisor.assessments.index', 'Penilaian Siswa', 'supervisor.assessments.*', 'award') !!}
                        {!! $navLink('reports.index', 'Laporan PDF & CSV', 'reports.*', 'document') !!}
                    </div>
                </div>
            @endif

            @if($authUser->isAdmin())
                {{-- Data Master --}}
                <div class="pt-1">
                    <button type="button" @click="toggle('master')"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition cursor-pointer">
                        <span>Data Master</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="groups.master ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="groups.master" x-cloak class="mt-1 space-y-0.5">
                        {!! $navLink('admin.periods.index', 'Periode PKL', 'admin.periods.*', 'calendar') !!}
                        {!! $navLink('admin.majors.index', 'Data Jurusan', 'admin.majors.*', 'academic') !!}
                        {!! $navLink('admin.classes.index', 'Data Kelas', 'admin.classes.*', 'layers') !!}
                        {!! $navLink('admin.users.index', 'Pengguna & Import Siswa', 'admin.users.*', 'users') !!}
                        {!! $navLink('admin.companies.index', 'Perusahaan / Mitra Industri', 'admin.companies.*', 'building') !!}
                        {!! $navLink('admin.work-schedules.index', 'Jadwal Kerja & Shift', 'admin.work-schedules.*', 'clock') !!}
                        {!! $navLink('admin.holidays.index', 'Hari Libur', 'admin.holidays.*', 'sun') !!}
                        {!! $navLink('admin.placements.index', 'Penempatan Siswa PKL', 'admin.placements.*', 'pin') !!}
                    </div>
                </div>

                {{-- Operasional & Evaluasi --}}
                <div class="pt-1">
                    <button type="button" @click="toggle('operasional')"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition cursor-pointer">
                        <span>Operasional</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="groups.operasional ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="groups.operasional" x-cloak class="mt-1 space-y-0.5">
                        {!! $navLink('admin.attendances.index', 'Presensi & Koreksi', 'admin.attendances.*', 'camera') !!}
                        {!! $navLink('supervisor.journals.index', 'Review Jurnal', 'supervisor.journals.*', 'book') !!}
                        {!! $navLink('supervisor.leaves.index', 'Pengajuan Izin', 'supervisor.leaves.*', 'envelope') !!}
                        {!! $navLink('admin.monitoring-questions.index', 'Pertanyaan Monitoring', 'admin.monitoring-questions.*', 'clipboard') !!}
                        {!! $navLink('supervisor.monitorings.index', 'Monitoring Siswa', 'supervisor.monitorings.*', 'eye') !!}
                        {!! $navLink('supervisor.visits.index', 'Kunjungan Pembimbing', 'supervisor.visits.*', 'briefcase') !!}
                        {!! $navLink('admin.assessment-categories.index', 'Tujuan & Indikator Penilaian', 'admin.assessment-categories.*', 'star') !!}
                        {!! $navLink('supervisor.assessments.index', 'Penilaian Siswa', 'supervisor.assessments.*', 'award') !!}
                    </div>
                </div>

                {{-- Laporan & Sistem --}}
                <div class="pt-1">
                    <button type="button" @click="toggle('laporan')"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200 transition cursor-pointer">
                        <span>Sistem</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="groups.laporan ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="groups.laporan" x-cloak class="mt-1 space-y-0.5">
                        {!! $navLink('reports.index', 'Laporan PDF & CSV', 'reports.*', 'document') !!}
                        {!! $navLink('admin.settings.edit', 'Pengaturan & Branding', 'admin.settings.*', 'cog') !!}
                        {!! $navLink('admin.audit-logs.index', 'Audit Log', 'admin.audit-logs.*', 'shield') !!}
                    </div>
                </div>
            @endif
        </nav>

        {{-- User Footer Card --}}
        <div class="border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-2xl bg-white/[0.06] border border-white/10 p-2.5">
                <a href="{{ route('profile.edit') }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-xs font-bold text-white overflow-hidden ring-1 ring-white/20">
                    @if($authUser->avatar_path)
                        <img src="{{ asset('storage/'.$authUser->avatar_path) }}" alt="{{ $authUser->name }}" class="h-full w-full object-cover">
                    @else
                        {{ $authUser->initials() }}
                    @endif
                </a>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('profile.edit') }}" class="block truncate text-sm font-semibold text-white hover:text-sky-300 transition">{{ $authUser->name }}</a>
                    <div class="truncate text-xs font-medium text-slate-400">{{ $authUser->role->label() }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-500/20 hover:text-rose-300 transition cursor-pointer">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Airy Floating Topbar --}}
        <header class="sticky top-0 z-30 px-4 pt-3 lg:px-7 lg:pt-3 no-print">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between rounded-2xl border border-slate-200/80 bg-white/85 px-3.5 shadow-xs shadow-slate-900/5 backdrop-blur-md lg:px-5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button @click="sidebarOpen = true" class="rounded-xl p-2 text-slate-700 hover:bg-slate-100 lg:hidden cursor-pointer" title="Menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        </svg>
                    </button>
                    <button @click="toggleDesktopSidebar()" class="hidden lg:inline-flex rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer" title="Tampilkan / Sembunyikan Menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h10.5m-10.5 5.25h16.5"/>
                        </svg>
                    </button>
                    <div class="min-w-0 flex items-baseline gap-2.5">
                        <h1 class="truncate font-display text-base font-bold tracking-tight text-slate-900 sm:text-lg">@yield('title', 'Dashboard')</h1>
                        @hasSection('subtitle')
                            <span class="hidden truncate text-xs font-medium text-slate-500 md:inline">&middot; @yield('subtitle')</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Live Server Clock --}}
                    <div class="hidden md:inline-flex items-center gap-2 rounded-full bg-slate-100/90 px-3 py-1 text-xs font-semibold text-slate-700 tabular-nums"
                         x-data="{
                             ts: {{ now()->timestamp * 1000 }},
                             timeStr: '{{ now()->format('H:i:s') }}',
                             init() {
                                 setInterval(() => {
                                     this.ts += 1000;
                                     const d = new Date(this.ts);
                                     this.timeStr = d.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' }).replace(/\./g, ':');
                                 }, 1000);
                             }
                         }">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                        </span>
                        <span class="text-slate-500 font-medium">{{ now()->translatedFormat('d M') }}</span>
                        <span x-text="timeStr" class="font-mono text-slate-900"></span>
                        <span class="text-xs font-semibold text-slate-400">WIB</span>
                    </div>

                    <span class="hidden sm:inline-flex items-center whitespace-nowrap rounded-full border px-2.5 py-1 text-xs font-semibold {{ $authUser->role->badgeClass() }}">
                        {{ $authUser->role->label() }}
                    </span>

                    @if(\Illuminate\Support\Facades\Route::has('notifications.index'))
                        <a href="{{ route('notifications.index') }}" class="relative rounded-xl p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition" title="Notifikasi">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                            </svg>
                            @if($unreadNotificationsCount > 0)
                                <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] leading-none font-bold text-white ring-2 ring-white tabular-nums">{{ $unreadNotificationsCount }}</span>
                            @endif
                        </a>
                    @endif
                </div>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1 p-4 {{ $authUser->isStudent() ? 'pb-28' : 'pb-8' }} lg:px-7 lg:py-6 lg:pb-10">
            <div class="mx-auto max-w-7xl">
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-transition class="mb-5 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200/90 bg-emerald-50/95 px-4 py-3 text-sm text-emerald-900 shadow-xs no-print">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white text-xs font-bold">&#10003;</span>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="show = false" aria-label="Tutup" class="rounded-lg p-1 text-emerald-700/80 hover:bg-emerald-100 hover:text-emerald-900 transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" x-transition class="mb-5 flex items-center justify-between gap-3 rounded-2xl border border-rose-200/90 bg-rose-50/95 px-4 py-3 text-sm text-rose-900 shadow-xs no-print">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-500 text-white text-xs font-bold">!</span>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button type="button" @click="show = false" aria-label="Tutup" class="rounded-lg p-1 text-rose-700/80 hover:bg-rose-100 hover:text-rose-900 transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endif

                @if($errors->any())
                    @if($errors->count() === 1)
                        <div x-data="{ show: true }" x-show="show" x-transition class="mb-5 flex items-start justify-between gap-3 rounded-2xl border border-rose-200/90 bg-rose-50/95 px-4 py-3.5 text-sm text-rose-900 shadow-xs no-print">
                            <div class="flex items-start gap-2.5">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-500 text-white text-xs font-bold">!</span>
                                <span class="font-medium leading-relaxed">{{ $errors->first() }}</span>
                            </div>
                            <button type="button" @click="show = false" aria-label="Tutup" class="rounded-lg p-1 text-rose-700/80 hover:bg-rose-100 hover:text-rose-900 transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    @else
                        <div class="mb-5 rounded-2xl border border-rose-200/90 bg-rose-50/95 px-4 py-3.5 text-sm text-rose-900 shadow-xs no-print">
                            <div class="font-bold mb-1">Perlu diperbaiki:</div>
                            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif

                @yield('content')
            </div>
        </main>

        {{-- Floating Obsidian Mobile Bottom Dock (khusus Siswa) --}}
        @if($authUser->isStudent())
            @php
                $isAttendanceActive = request()->routeIs('student.attendance.*');
            @endphp
            <nav class="fixed inset-x-3 bottom-3 z-30 grid grid-cols-5 items-end rounded-2xl border border-white/10 bg-slate-950/95 px-1.5 py-2 shadow-2xl shadow-slate-950/35 backdrop-blur-md lg:hidden no-print">
                <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-0.5 rounded-xl py-1 text-xs font-semibold transition {{ request()->routeIs('dashboard') ? 'text-white font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">{!! $icons['dashboard'] !!}</svg>
                    <span>Beranda</span>
                </a>
                <a href="{{ route('student.journals.index') }}" class="flex flex-col items-center gap-0.5 rounded-xl py-1 text-xs font-semibold transition {{ request()->routeIs('student.journals.*') ? 'text-white font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">{!! $icons['book'] !!}</svg>
                    <span>Jurnal</span>
                </a>
                <a href="{{ route('student.attendance.index') }}" class="flex flex-col items-center -mt-7 pb-0.5 transition group">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full btn-brand text-white shadow-xl ring-4 ring-slate-950 transition-transform duration-150 group-active:scale-95 {{ $isAttendanceActive ? 'scale-105' : '' }}">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">{!! $icons['camera'] !!}</svg>
                    </span>
                    <span class="mt-1 text-xs {{ $isAttendanceActive ? 'font-bold text-white' : 'font-semibold text-slate-300' }}">Presensi</span>
                </a>
                <a href="{{ route('student.leaves.index') }}" class="flex flex-col items-center gap-0.5 rounded-xl py-1 text-xs font-semibold transition {{ request()->routeIs('student.leaves.*') ? 'text-white font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">{!! $icons['envelope'] !!}</svg>
                    <span>Izin</span>
                </a>
                <a href="{{ route('student.card') }}" class="flex flex-col items-center gap-0.5 rounded-xl py-1 text-xs font-semibold transition {{ request()->routeIs('student.card*') ? 'text-white font-bold' : 'text-slate-400 hover:text-slate-200' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.85">{!! $icons['card'] !!}</svg>
                    <span>Kartu</span>
                </a>
            </nav>
        @endif
    </div>
</div>

@stack('scripts')
</body>
</html>
