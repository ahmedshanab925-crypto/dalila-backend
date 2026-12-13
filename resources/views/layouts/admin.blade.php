<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('img/brand/logo-emblem.png') }}">
    <title>@yield('title', 'DALILA Scarves — Admin Dashboard')</title>
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="dns-prefetch" href="https://cdn.tailwindcss.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
                        serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
                    },
                    colors: {
                        dalila: {
                            DEFAULT: '#0F544D',
                            dark: '#0A3F39',
                            mint: '#BFE0CF',
                            'mint-deep': '#B0D6C2',
                            light: '#DFEDE6',
                            sidebar: '#F3EFE8',
                            bg: '#FAF7F2',
                            border: '#E3DFD7',
                            ink: '#1F2D2A',
                            muted: '#64736E',
                            amber: '#F2A93B',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @keyframes dalilaFadeSlideIn {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        @keyframes dalilaToastSpringIn {
            0% { opacity: 0; transform: translate3d(28px, -10px, 0) scale(0.94); }
            65% { opacity: 1; transform: translate3d(-4px, 2px, 0) scale(1.015); }
            100% { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
        }
        @keyframes dalilaToastProgress {
            from { transform: scaleX(1); }
            to { transform: scaleX(0); }
        }
        @keyframes dalilaModalIn {
            0% { opacity: 0; transform: translateY(14px) scale(0.94); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        .dalila-page-enter {
            animation: dalilaFadeSlideIn 0.36s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .dalila-toast-3d {
            animation: dalilaToastSpringIn 0.44s cubic-bezier(0.22, 1, 0.36, 1) both;
            box-shadow:
                inset 0 1.5px 0 rgba(255, 255, 255, 0.95),
                0 6px 0 rgba(15, 84, 77, 0.08),
                0 22px 44px -10px rgba(15, 84, 77, 0.28);
        }
        .dalila-toast-3d.is-error {
            box-shadow:
                inset 0 1.5px 0 rgba(255, 255, 255, 0.95),
                0 6px 0 rgba(180, 35, 24, 0.1),
                0 22px 44px -10px rgba(180, 35, 24, 0.28);
        }
        .dalila-toast-3d.is-warning {
            box-shadow:
                inset 0 1.5px 0 rgba(255, 255, 255, 0.95),
                0 6px 0 rgba(217, 119, 6, 0.1),
                0 22px 44px -10px rgba(217, 119, 6, 0.26);
        }
        .dalila-toast-bar {
            transform-origin: left center;
            animation: dalilaToastProgress 5s linear forwards;
        }
        .dalila-modal-card {
            animation: dalilaModalIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
            box-shadow:
                inset 0 1.5px 0 rgba(255, 255, 255, 0.95),
                0 8px 0 rgba(15, 84, 77, 0.07),
                0 28px 60px -12px rgba(15, 84, 77, 0.32);
        }
        .dalila-nav-link {
            transition: transform 0.26s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.22s ease, color 0.22s ease, box-shadow 0.26s ease;
        }
        .dalila-nav-link:not(.is-active):hover {
            transform: translateX(4px);
        }
        .dalila-nav-link.is-active {
            background: linear-gradient(135deg, #0F544D 0%, #1E564E 100%);
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.18),
                0 8px 18px -4px rgba(15, 84, 77, 0.38);
        }
    </style>
</head>
<body class="bg-[#FAF7F2] text-[#1F2D2A] font-sans antialiased">
    @php
        $notifVer = (int) \Illuminate\Support\Facades\Cache::get('cache_ver:notifications', 1);
        $msgVer = (int) \Illuminate\Support\Facades\Cache::get('cache_ver:contact_messages', 1);
        $unreadNotifications = \Illuminate\Support\Facades\Cache::remember("notifications:v{$notifVer}:unread_count", now()->addMinutes(10), fn () => \App\Models\Notification::where('is_read', false)->count());
        $unreadMessages = \Illuminate\Support\Facades\Cache::remember("contact_messages:v{$msgVer}:unread_count", now()->addMinutes(10), fn () => \App\Models\ContactMessage::where('is_read', false)->count());
        $adminUser = auth()->user();
        $isSettingsGroup = request()->routeIs('admin.coupons.*', 'admin.articles.*', 'admin.contact-messages.*');
    @endphp

    <!-- Fixed Left Sidebar -->
    <aside class="fixed inset-y-0 left-0 z-30 w-60 bg-[#F3EFE8] border-r border-[#E3DFD7] flex flex-col justify-between">
        <div>
            <!-- DALILA Official Brand Crest -->
            <div class="pt-6 pb-5 px-6 flex flex-col items-center justify-center border-b border-[#E3DFD7]/70">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group transition duration-300 hover:opacity-90">
                    <img src="{{ asset('img/brand/logo-emblem.png') }}" alt="DALILA" class="h-9 w-auto object-contain transition-transform duration-300 group-hover:scale-105">
                    <span class="flex flex-col items-center">
                        <span class="font-serif text-[22px] font-bold tracking-[0.16em] text-[#0F544D] leading-none uppercase">DALILA</span>
                        <span class="inline-flex items-center gap-1.5 text-[8px] font-semibold tracking-[0.34em] text-[#0F544D] mt-1 uppercase">
                            <span class="w-2.5 h-[0.75px] bg-[#0F544D]/55"></span>
                            SCARVES
                            <span class="w-2.5 h-[0.75px] bg-[#0F544D]/55"></span>
                        </span>
                    </span>
                </a>
            </div>

            <!-- Main Nav Menu -->
            <nav class="px-4 pt-4 space-y-1.5" aria-label="Admin Navigation">
                <a href="{{ route('admin.dashboard') }}"
                   class="group dalila-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ request()->routeIs('admin.dashboard') ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                    <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6.5h-5V21H4a1 1 0 01-1-1v-9.5z"/></svg>
                    <span>Home</span>
                </a>

                <a href="{{ route('admin.categories.index') }}"
                   class="group dalila-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ request()->routeIs('admin.categories.*') ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                    <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h5v5H4V5zm10 0h5a1 1 0 011 1v5h-6V5zM4 14h6v6H5a1 1 0 01-1-1v-5zm10 0h6v5a1 1 0 01-1 1h-5v-6z"/></svg>
                    <span>Category</span>
                </a>

                <a href="{{ route('admin.products.index') }}"
                   class="group dalila-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ request()->routeIs('admin.products.*') ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                    <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 13H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7a3 3 0 016 0"/></svg>
                    <span>Collections</span>
                </a>

                <a href="{{ route('admin.notifications.index') }}"
                   class="group dalila-nav-link flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ request()->routeIs('admin.notifications.*') ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span>Notifications</span>
                    </span>
                    @if ($unreadNotifications > 0)
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ request()->routeIs('admin.notifications.*') ? 'bg-white text-[#0F544D]' : 'bg-[#DFEDE6] text-[#0F544D]' }}">
                            {{ $unreadNotifications }}
                        </span>
                    @endif
                </a>

                <a href="{{ route('admin.orders.index') }}"
                   class="group dalila-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ request()->routeIs('admin.orders.*') ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                    <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v10H3V7zm11 3h4l3 3v4h-7v-7z"/><circle cx="7.5" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/></svg>
                    <span>Orders</span>
                </a>

                <a href="{{ route('admin.customers.index') }}"
                   class="group dalila-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ request()->routeIs('admin.customers.*') ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                    <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2m14-9a4 4 0 11-8 0 4 4 0 018 0zm4 9v-2a3 3 0 00-2-2.83"/></svg>
                    <span>Customers</span>
                </a>

                <a href="{{ route('admin.coupons.index') }}"
                   class="group dalila-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ $isSettingsGroup ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                    <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:rotate-45" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5a3.5 3.5 0 100 7 3.5 3.5 0 000-7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 11-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 11-4 0v-.09a1.65 1.65 0 00-1-1.51 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 11-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 110-4h.09a1.65 1.65 0 001.51-1 1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 112.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 114 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 112.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9c.26.6.78 1 1.51 1H21a2 2 0 110 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                    <span>Settings</span>
                </a>
            </nav>
        </div>

        <!-- Bottom Profile & Sign Out -->
        <div class="px-4 pb-5 pt-4 border-t border-[#E3DFD7] space-y-1.5">
            <a href="{{ route('admin.profile.edit') }}"
               class="group dalila-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium {{ request()->routeIs('admin.profile.*') ? 'is-active text-white' : 'text-[#4A5A55] hover:bg-white/85 hover:text-[#0F544D] hover:shadow-sm' }}">
                <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span>Profile</span>
            </a>

            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="group dalila-nav-link w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-[13.5px] font-medium text-[#DC2626] hover:bg-red-50/90 hover:translate-x-1">
                    <svg class="w-[18px] h-[18px] transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Fixed Top Navbar -->
    <header class="fixed top-0 left-60 right-0 z-20 h-16 bg-[#FAF7F2]/90 backdrop-blur-md border-b border-[#E3DFD7] px-7 flex items-center justify-between">
        <!-- Global Live Search -->
        <div id="globalAdminSearchWrap" class="relative w-72 sm:w-96">
            <form method="GET" action="{{ route('admin.search') }}" class="relative">
                <svg class="w-4 h-4 text-[#87948F] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="globalAdminSearchInput" type="search" name="q" value="{{ request('q', request('search')) }}" autocomplete="off"
                       placeholder="Search products, orders, users, categories..."
                       class="w-full bg-white border border-[#E3DFD7] rounded-full pl-10 pr-4 py-2 text-sm text-[#1F2D2A] placeholder-[#87948F] shadow-[0_2px_8px_rgba(15,84,77,0.04)] focus:outline-none focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 transition">
            </form>

            <!-- Instant Live Search Dropdown -->
            <div id="globalSearchDropdown"
                 class="hidden absolute left-0 right-0 mt-2 bg-white/95 backdrop-blur-md rounded-2xl border border-[#E3DFD7] shadow-[0_20px_50px_-10px_rgba(15,84,77,0.22)] overflow-hidden z-50">
                <div id="globalSearchBody" class="max-h-[380px] overflow-y-auto divide-y divide-[#EFECE4]"></div>
                <a id="globalSearchViewAll" href="{{ route('admin.search') }}"
                   class="block px-4 py-2.5 bg-[#F3EFE8] text-center text-xs font-semibold text-[#0F544D] hover:bg-[#DFEDE6] transition">
                    View all results &rarr;
                </a>
            </div>
        </div>

        <!-- Right Utilities & Profile Widget -->
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.articles.index') }}" title="Storefront Blog Articles"
               class="w-9 h-9 rounded-full flex items-center justify-center text-[#4A5A55] hover:text-[#0F544D] hover:bg-[#DFEDE6]/70 hover:-translate-y-0.5 transition duration-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M3.6 9h16.8M3.6 15h16.8M12 3a15 15 0 010 18M12 3a15 15 0 000 18"/></svg>
            </a>

            <a href="{{ route('admin.contact-messages.index') }}" title="Contact Messages"
               class="relative w-9 h-9 rounded-full flex items-center justify-center text-[#4A5A55] hover:text-[#0F544D] hover:bg-[#DFEDE6]/70 hover:-translate-y-0.5 transition duration-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m-9 6l1.5-4.5A8.5 8.5 0 1112 20.5a8.4 8.4 0 01-4.5-1.3L4 20z"/></svg>
                @if ($unreadMessages > 0)
                    <span class="absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-[#0F544D] ring-2 ring-[#FAF7F2]"></span>
                @endif
            </a>

            <a href="{{ route('admin.notifications.index') }}" title="Notifications"
               class="relative w-9 h-9 rounded-full flex items-center justify-center text-[#4A5A55] hover:text-[#0F544D] hover:bg-[#DFEDE6]/70 hover:-translate-y-0.5 transition duration-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                @if ($unreadNotifications > 0)
                    <span class="absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#EF4444] text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-[#FAF7F2]">
                        {{ $unreadNotifications }}
                    </span>
                @endif
            </a>

            <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-3 pl-4 ml-1 border-l border-[#E3DFD7] group transition">
                @php
                    $hasAvatar = ! empty($adminUser?->avatar) && (
                        str_starts_with($adminUser->avatar, 'http://')
                        || str_starts_with($adminUser->avatar, 'https://')
                        || file_exists(public_path(ltrim($adminUser->avatar, '/\\')))
                    );
                    $adminInitial = $adminUser?->name ? strtoupper(mb_substr($adminUser->name, 0, 1)) : 'A';
                @endphp
                @if ($hasAvatar && $adminUser?->avatar_url)
                    <img src="{{ $adminUser->avatar_url }}" alt="{{ $adminUser->name }}" loading="lazy" decoding="async" class="w-9 h-9 rounded-full object-cover border border-[#E3DFD7] shrink-0">
                @else
                    <div class="w-9 h-9 rounded-full bg-[#DFEDE6] border border-[#BFE0CF] flex items-center justify-center text-[#0F544D] shrink-0">
                        <span class="text-xs font-semibold">{{ $adminInitial }}</span>
                    </div>
                @endif
                <div class="text-left leading-tight">
                    <div class="text-[13px] font-semibold text-[#1F2D2A] group-hover:text-[#0F544D] transition">{{ auth()->user()->name }}</div>
                    <div class="text-[11px] text-[#64736E]">{{ auth()->user()->job_role ?: 'Admin' }}</div>
                </div>
            </a>
        </div>
    </header>

    <!-- Luxury 3D Floating Toast Stack -->
    <div id="dalilaToastContainer" class="fixed top-20 right-6 z-50 flex flex-col gap-3 w-[min(390px,calc(100vw-2rem))] pointer-events-none" aria-live="polite">
        @if (session('success'))
            <div class="dalila-toast-3d pointer-events-auto relative overflow-hidden rounded-2xl bg-white/95 backdrop-blur-md border border-[#BFE0CF] px-4 py-3.5" data-auto-toast>
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#0F544D] to-[#1E564E] text-white flex items-center justify-center shrink-0 shadow-[0_6px_14px_rgba(15,84,77,0.3)]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#0F544D]">Success</div>
                        <p class="text-[13px] font-medium text-[#1F2D2A] mt-0.5">{{ session('success') }}</p>
                    </div>
                    <button type="button" data-close-toast aria-label="Close notification" class="text-[#64736E] hover:text-[#1F2D2A] p-1 rounded-lg hover:bg-[#F3EFE8] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="dalila-toast-bar absolute bottom-0 left-0 right-0 h-[3px] bg-gradient-to-r from-[#0F544D] to-[#BFE0CF]"></div>
            </div>
        @endif

        @if (session('error'))
            <div class="dalila-toast-3d is-error pointer-events-auto relative overflow-hidden rounded-2xl bg-white/95 backdrop-blur-md border border-[#FECACA] px-4 py-3.5" data-auto-toast>
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#B42318] to-[#DC2626] text-white flex items-center justify-center shrink-0 shadow-[0_6px_14px_rgba(180,35,24,0.3)]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.52 20h14.96a2 2 0 001.73-3l-7.5-13a2 2 0 00-3.42 0z"/></svg>
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#B42318]">Action Blocked</div>
                        <p class="text-[13px] font-medium text-[#1F2D2A] mt-0.5">{{ session('error') }}</p>
                    </div>
                    <button type="button" data-close-toast aria-label="Close notification" class="text-[#64736E] hover:text-[#1F2D2A] p-1 rounded-lg hover:bg-[#F3EFE8] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="dalila-toast-bar absolute bottom-0 left-0 right-0 h-[3px] bg-gradient-to-r from-[#B42318] to-[#FCA5A5]"></div>
            </div>
        @endif

        @if (session('warning'))
            <div class="dalila-toast-3d is-warning pointer-events-auto relative overflow-hidden rounded-2xl bg-white/95 backdrop-blur-md border border-[#FDE68A] px-4 py-3.5" data-auto-toast>
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#D97706] to-[#F59E0B] text-white flex items-center justify-center shrink-0 shadow-[0_6px_14px_rgba(217,119,6,0.3)]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01"/></svg>
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#B45309]">Notice</div>
                        <p class="text-[13px] font-medium text-[#1F2D2A] mt-0.5">{{ session('warning') }}</p>
                    </div>
                    <button type="button" data-close-toast aria-label="Close notification" class="text-[#64736E] hover:text-[#1F2D2A] p-1 rounded-lg hover:bg-[#F3EFE8] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="dalila-toast-bar absolute bottom-0 left-0 right-0 h-[3px] bg-gradient-to-r from-[#D97706] to-[#FCD34D]"></div>
            </div>
        @endif

        @if ($errors->any())
            <div class="dalila-toast-3d is-error pointer-events-auto relative overflow-hidden rounded-2xl bg-white/95 backdrop-blur-md border border-[#FECACA] px-4 py-3.5" data-auto-toast>
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#B42318] to-[#DC2626] text-white flex items-center justify-center shrink-0 shadow-[0_6px_14px_rgba(180,35,24,0.3)]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <div class="flex-1 min-w-0 pt-0.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-[#B42318]">Please fix these errors</div>
                        <ul class="text-[12.5px] font-medium text-[#1F2D2A] mt-1 list-disc list-inside space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" data-close-toast aria-label="Close notification" class="text-[#64736E] hover:text-[#1F2D2A] p-1 rounded-lg hover:bg-[#F3EFE8] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="dalila-toast-bar absolute bottom-0 left-0 right-0 h-[3px] bg-gradient-to-r from-[#B42318] to-[#FCA5A5]"></div>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="pl-60 pt-16 min-h-screen">
        <div class="dalila-page-enter p-6 max-w-[1400px] mx-auto space-y-5">
            @if ($isSettingsGroup)
                <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-sm px-4 py-2.5 flex flex-wrap items-center gap-2 text-xs font-medium">
                    <span class="text-[#64736E] mr-2">Store Management:</span>
                    <a href="{{ route('admin.coupons.index') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('admin.coupons.*') ? 'bg-[#0F544D] text-white shadow-sm' : 'text-[#4A5A55] hover:bg-[#F3EFE8]' }}">Coupons</a>
                    <a href="{{ route('admin.articles.index') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('admin.articles.*') ? 'bg-[#0F544D] text-white shadow-sm' : 'text-[#4A5A55] hover:bg-[#F3EFE8]' }}">Blog Articles</a>
                    <a href="{{ route('admin.contact-messages.index') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('admin.contact-messages.*') ? 'bg-[#0F544D] text-white shadow-sm' : 'text-[#4A5A55] hover:bg-[#F3EFE8]' }}">Contact Messages</a>
                    <a href="{{ route('admin.profile.edit') }}" class="px-3 py-1.5 rounded-lg transition {{ request()->routeIs('admin.profile.*') ? 'bg-[#0F544D] text-white shadow-sm' : 'text-[#4A5A55] hover:bg-[#F3EFE8]' }}">Admin Profile</a>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Custom Luxury Delete Confirmation Modal -->
    <div id="dalilaDeleteModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1F2D2A]/45 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <div class="dalila-modal-card w-full max-w-md rounded-2xl bg-white border border-[#E3DFD7] overflow-hidden">
            <div class="px-6 pt-6 pb-4 flex items-start gap-4">
                <div class="w-11 h-11 rounded-2xl bg-[#FDECEC] border border-[#FECACA] text-[#B42318] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3m-9 0h10"/></svg>
                </div>
                <div>
                    <h2 id="deleteModalTitle" class="font-serif text-xl font-bold text-[#1F2D2A]">Confirm Deletion</h2>
                    <p class="text-xs text-[#64736E] mt-1 leading-relaxed">
                        You are about to permanently remove <strong id="deleteModalItemType" class="text-[#1F2D2A]">item</strong>
                        <span id="deleteModalItemNameWrap" class="font-semibold text-[#0F544D]">&ldquo;<span id="deleteModalItemName"></span>&rdquo;</span>.
                        This action cannot be undone.
                    </p>
                </div>
            </div>
            <div class="px-6 py-4 bg-[#FAF7F2] border-t border-[#EFECE4] flex items-center justify-end gap-3">
                <button type="button" id="deleteModalCancel" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-semibold text-[#4A5A55] transition">
                    Cancel
                </button>
                <button type="button" id="deleteModalConfirm" class="px-5 py-2 rounded-xl bg-gradient-to-r from-[#B42318] to-[#DC2626] hover:opacity-95 text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(180,35,24,0.4)] transition">
                    Confirm Delete
                </button>
            </div>
        </div>
    </div>

    <script>
        // Live image preview on file inputs
        document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
            input.addEventListener('change', (e) => {
                const target = document.getElementById(input.dataset.preview);
                const file = e.target.files && e.target.files[0];
                if (target && file) {
                    target.src = URL.createObjectURL(file);
                    target.classList.remove('hidden');
                }
            });
        });

        // Luxury 3D Toasts: auto-dismiss & manual close
        document.querySelectorAll('[data-auto-toast]').forEach((toast) => {
            const dismiss = () => {
                toast.style.transition = 'opacity 0.28s ease, transform 0.28s ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translate3d(24px, -6px, 0) scale(0.96)';
                setTimeout(() => toast.remove(), 300);
            };
            const closeBtn = toast.querySelector('[data-close-toast]');
            if (closeBtn) closeBtn.addEventListener('click', dismiss);
            setTimeout(dismiss, 5200);
        });

        // Custom Luxury Delete Confirmation Modal
        (() => {
            const modal = document.getElementById('dalilaDeleteModal');
            if (!modal) return;
            const cancelBtn = document.getElementById('deleteModalCancel');
            const confirmBtn = document.getElementById('deleteModalConfirm');
            const itemTypeEl = document.getElementById('deleteModalItemType');
            const itemNameEl = document.getElementById('deleteModalItemName');
            const itemNameWrap = document.getElementById('deleteModalItemNameWrap');
            let pendingForm = null;

            const closeModal = () => {
                modal.classList.add('hidden');
                pendingForm = null;
            };

            document.addEventListener('submit', (e) => {
                const form = e.target.closest('form[data-confirm-delete]');
                if (!form) return;
                if (form.dataset.confirmed === '1') return;
                e.preventDefault();
                pendingForm = form;
                itemTypeEl.textContent = form.dataset.itemType || 'this item';
                const name = form.dataset.itemName || '';
                if (name) {
                    itemNameEl.textContent = name;
                    itemNameWrap.classList.remove('hidden');
                } else {
                    itemNameWrap.classList.add('hidden');
                }
                modal.classList.remove('hidden');
            });

            cancelBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });
            confirmBtn.addEventListener('click', () => {
                if (!pendingForm) return;
                pendingForm.dataset.confirmed = '1';
                pendingForm.submit();
            });
        })();

        // Top Navbar Instant Live Global Search
        (() => {
            const wrap = document.getElementById('globalAdminSearchWrap');
            const input = document.getElementById('globalAdminSearchInput');
            const dropdown = document.getElementById('globalSearchDropdown');
            const body = document.getElementById('globalSearchBody');
            const viewAll = document.getElementById('globalSearchViewAll');
            if (!wrap || !input || !dropdown || !body || !viewAll) return;

            const searchEndpoint = @json(route('admin.search'));
            let timer = null;
            let controller = null;

            const escapeHtml = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');

            const renderGroup = (label, items) => {
                if (!items || items.length === 0) return '';
                const rows = items.map((item) => `
                    <a href="${escapeHtml(item.url)}" class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-[#FAF7F2] transition">
                        <div class="min-w-0">
                            <div class="text-[13px] font-semibold text-[#1F2D2A] truncate">${escapeHtml(item.title)}</div>
                            <div class="text-[11px] text-[#64736E] truncate">${escapeHtml(item.subtitle)}</div>
                        </div>
                        <span class="text-[11px] font-semibold text-[#0F544D] shrink-0">${escapeHtml(item.meta)}</span>
                    </a>
                `).join('');
                return `
                    <div>
                        <div class="px-4 py-1.5 bg-[#F3EFE8]/80 text-[10px] font-bold uppercase tracking-wider text-[#64736E]">${escapeHtml(label)}</div>
                        ${rows}
                    </div>
                `;
            };

            input.addEventListener('input', () => {
                const q = input.value.trim();
                clearTimeout(timer);
                if (q.length < 2) {
                    dropdown.classList.add('hidden');
                    return;
                }
                timer = setTimeout(async () => {
                    if (controller) controller.abort();
                    controller = new AbortController();
                    try {
                        const url = `${searchEndpoint}?q=${encodeURIComponent(q)}`;
                        const res = await fetch(url, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            signal: controller.signal,
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        viewAll.href = url;
                        if (!data.total) {
                            body.innerHTML = `<div class="px-4 py-5 text-center text-xs text-[#64736E]">No matches found for &ldquo;${escapeHtml(q)}&rdquo;.</div>`;
                        } else {
                            const r = data.results || {};
                            body.innerHTML =
                                renderGroup('Products', r.products) +
                                renderGroup('Orders', r.orders) +
                                renderGroup('Users & Customers', r.customers) +
                                renderGroup('Categories', r.categories);
                        }
                        dropdown.classList.remove('hidden');
                    } catch (err) {
                        if (err.name !== 'AbortError') dropdown.classList.add('hidden');
                    }
                }, 220);
            });

            document.addEventListener('click', (e) => {
                if (!wrap.contains(e.target)) dropdown.classList.add('hidden');
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') dropdown.classList.add('hidden');
            });
        })();
    </script>
</body>
</html>
