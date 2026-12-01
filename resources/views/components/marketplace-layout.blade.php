<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials.site-icon')
    <title>{{ $title ?? 'Portal de mi negocio · NavegaYA' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>try{if(localStorage.getItem('navegaya.sidebar.hidden')==='1'){document.documentElement.classList.add('ny-sidebar-hidden')}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .mk-nav-icon{display:grid;width:30px;height:30px;flex:0 0 30px;place-items:center;border-radius:9px;background:color-mix(in srgb,var(--c) 32%,transparent);color:color-mix(in srgb,var(--c) 25%,white);transition:background .15s ease,color .15s ease}
        .mk-nav-icon svg{width:16px;height:16px}
        a:hover .mk-nav-icon,a.bg-emerald-600 .mk-nav-icon{background:var(--c);color:#fff}
        .mk-kpi-icon{display:grid;width:40px;height:40px;flex:0 0 40px;place-items:center;border-radius:12px;background:color-mix(in srgb,var(--c) 16%,white);color:var(--c)}
        .mk-kpi-icon svg{width:20px;height:20px}
        .mk-empty-icon{display:inline-grid;width:64px;height:64px;place-items:center;border-radius:18px;background:#e8f5ef;color:#0F6E56}
        .mk-empty-icon svg{width:30px;height:30px}
        .advertiser-menu-toggle{display:none;align-items:center;justify-content:center;gap:6px;min-height:44px;border:0;border-radius:12px;background:#fff;color:#052f25;font-size:12px;font-weight:800;padding:0 12px}
        @media(max-width:767px){
            .advertiser-menu-toggle{display:inline-flex}
            #advertiser-sidebar{position:fixed;z-index:60;top:64px;left:0;height:calc(100vh - 64px);width:min(18rem,88vw);transform:translateX(-105%);transition:transform .2s ease}
            #advertiser-sidebar.is-open{transform:none}
            #advertiser-sidebar nav{display:block}
        }
    </style>
</head>
<body class="ny-marketplace-portal min-h-full bg-slate-50 font-sans text-slate-800 antialiased">
    @php($unreadSupportCount = auth()->check() ? \App\Models\SupportTicket::query()->where('user_id', auth()->id())->whereNotNull('admin_response')->where(fn($query) => $query->whereNull('requester_viewed_at')->orWhereColumn('requester_viewed_at', '<', 'responded_at'))->count() : 0)
    @php($businessOrganizationId = auth()->check() ? auth()->user()->organizations()->value('organizations.id') : null)
    @php($unreadBusinessMessages = $businessOrganizationId ? \App\Models\BusinessConversation::query()->where('organization_id',$businessOrganizationId)->whereHas('messages',fn($query)=>$query->whereHas('sender.roles',fn($roles)=>$roles->whereIn('code',['super_admin','admin']))->where(fn($unread)=>$unread->whereColumn('business_messages.created_at','>','business_conversations.business_last_read_at')->orWhereNull('business_conversations.business_last_read_at')))->count() : 0)
    <header class="sticky top-0 z-40 border-b border-emerald-950/10 bg-[#052f25] text-white shadow-sm">
        <div class="mx-auto flex h-16 max-w-[1500px] items-center justify-between px-5">
            <div class="flex min-w-0 items-center gap-3">
            <button type="button" class="advertiser-menu-toggle" aria-controls="advertiser-sidebar" aria-expanded="false"><x-ui.icon name="menu" class="h-5 w-5" />Menú</button>
            <button type="button" class="ny-sidebar-show is-dark" data-sidebar-show aria-label="Mostrar menú" title="Mostrar menú"><x-ui.icon name="menu" class="h-5 w-5" />Menú</button>
            <a href="{{ route('marketplace.dashboard') }}" class="flex items-center gap-3 font-black">
                <span class="grid h-11 w-11 place-items-center overflow-hidden rounded-xl bg-gradient-to-br from-amber-300 via-orange-400 to-fuchsia-600 shadow-lg shadow-orange-950/20" aria-hidden="true">
                    <svg viewBox="0 0 48 48" class="h-8 w-8" fill="none"><path d="M8 27h7l19-9v20l-19-8H8a3 3 0 0 1-3-3v-1a3 3 0 0 1 3-3Z" fill="white"/><path d="m15 30 3 10h7l-3-8" fill="#FDE68A"/><path d="M37 20c3 2 4 4 4 7s-1 5-4 7" stroke="white" stroke-width="3" stroke-linecap="round"/><circle cx="13" cy="26.5" r="2.5" fill="#7C2D12"/></svg>
                </span>
                <span class="hidden sm:inline">Navega<span class="text-amber-400">YA</span><small class="block text-xs uppercase tracking-[.2em] text-emerald-200">Portal del anunciante</small></span>
            </a>
            </div>
            <div class="flex items-center justify-end gap-2 sm:gap-3">
                <a href="{{ route('messages.index') }}" aria-label="Mensajes comerciales" class="relative grid h-10 w-10 place-items-center rounded-xl border border-white/15 bg-white/10 text-lg transition hover:bg-white/20">@if($unreadBusinessMessages)<span class="absolute -right-1.5 -top-1.5 grid min-h-5 min-w-5 place-items-center rounded-full bg-rose-500 px-1 text-xs font-black text-white">{{ $unreadBusinessMessages > 99 ? '99+' : $unreadBusinessMessages }}</span>@endif<x-ui.icon name="messages" class="h-5 w-5" /></a>
                <a href="{{ route('support.index') }}" aria-label="Respuestas nuevas de soporte" class="relative grid h-10 w-10 place-items-center rounded-xl border border-white/15 bg-white/10 text-lg transition hover:bg-white/20">@if($unreadSupportCount)<span class="absolute -right-1.5 -top-1.5 grid min-h-5 min-w-5 place-items-center rounded-full bg-rose-500 px-1 text-xs font-black text-white">{{ $unreadSupportCount > 99 ? '99+' : $unreadSupportCount }}</span>@endif<x-ui.icon name="support" class="h-5 w-5" /></a>
                <span class="hidden text-xs text-emerald-100/70 sm:block">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="whitespace-nowrap rounded-xl border border-white/15 bg-white/10 px-3 py-2 text-xs font-black transition hover:bg-white/20 sm:px-4">Cerrar sesión</button>
                </form>
            </div>
        </div>
    </header>
    {{ $slot }}
    <script>
        (() => {
            const button = document.querySelector('.advertiser-menu-toggle');
            const side = document.getElementById('advertiser-sidebar');
            if (!button) return;
            if (!side) {
                button.remove();
                return;
            }
            button.addEventListener('click', () => {
                const open = side.classList.toggle('is-open');
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        })();
    </script>
</body>
</html>
