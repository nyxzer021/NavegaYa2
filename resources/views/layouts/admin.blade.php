<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.partials.site-icon')
    <title>{{ trim($__env->yieldContent('title')) ?: \App\Support\AdminPageTitle::fromRoute(request()->route()?->getName()) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script>try{if(localStorage.getItem('navegaya.sidebar.hidden')==='1'){document.documentElement.classList.add('ny-sidebar-hidden')}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script type="module">
        import * as Turbo from 'https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.12/+esm';
        window.Turbo = Turbo;
    </script>

    <style>
.ny-admin-portal{font-family:'Plus Jakarta Sans',sans-serif}
.ny-admin-portal .ny-side{background:#062C21}
.ny-portal-label{margin:14px 8px 6px;color:#d7ebe3;font-size:12.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
.ny-portal-link{position:relative;display:flex;align-items:center;gap:10px;min-height:40px;margin:2px 0;border-radius:8px;padding:4px 8px;color:#d7ebe3;font-size:13.5px;font-weight:600;text-decoration:none}
.ny-portal-link.is-on{background:rgba(255,255,255,.11);color:#fff;box-shadow:inset 3px 0 0 #F4B820}
.ny-portal-link:hover{background:rgba(255,255,255,.08);color:#fff}
.ny-portal-link:focus-visible{outline:2px solid #F4B820;outline-offset:2px}
.ny-portal-icon{display:grid;width:26px;height:26px;flex:0 0 26px;place-items:center;border-radius:7px;color:#fff}
.ny-portal-icon svg{width:15px;height:15px}
.ny-portal-badge{margin-left:auto;border-radius:999px;background:#F4B820;color:#10231D;padding:0 6px;font-size:12.5px;font-weight:700}
.ny-category{font-size:12.5px}
@media(max-width:767px){.ny-admin-portal .ny-menu-toggle{z-index:120}}
.ny-subname,.ny-user-role{font-size:12.5px}

[x-cloak]{display:none!important}

:root{--forest:#10352f;--deep:#09241f;--gold:#eab634;--ink:#12372d;--muted:#8db0a7}.ny-shell{display:flex;min-height:100vh}.ny-side{position:sticky;top:0;height:100vh;overflow:hidden;width:276px;flex:0 0 276px;background:linear-gradient(180deg,var(--forest),var(--deep));color:#fff}.ny-main{min-width:0;flex:1}.ny-main>main{position:relative;z-index:1}.ny-page-title{margin:0;color:var(--ink);font-size:22px;font-weight:750}.ny-brand{display:flex;align-items:center;gap:12px;padding:27px 25px 22px;border-bottom:1px solid rgba(226,246,239,.11)}.ny-boat{width:35px;height:35px;padding:7px;border-radius:11px;color:#153b32;background:var(--gold)}.ny-name{font-size:21px;font-weight:800}.ny-subname{display:block;margin-top:1px;color:var(--muted);font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}.ny-nav{height:calc(100vh - 73px);overflow-y:auto;overscroll-behavior:contain;padding:14px 14px 30px;scrollbar-width:thin;scrollbar-color:#3b7668 transparent}.ny-group{margin-top:19px}.ny-group:first-child{margin-top:0}.ny-category{display:flex;align-items:center;gap:8px;margin:0 10px 8px;font-size:10px;font-weight:800;letter-spacing:.11em;text-transform:uppercase}.ny-category:after{content:"";flex:1;height:1px;background:currentColor;opacity:.2}.blue{color:#78c5ff}.green{color:#70e0b1}.gold{color:#f6cf61}.violet{color:#c9a9ff}.rose{color:#fb9fb6}.ny-link{position:relative;display:flex;align-items:center;gap:11px;min-height:42px;margin:3px 0;padding:10px 12px;border-radius:10px;color:#dcebe6;font-size:13px;font-weight:600;text-decoration:none}.ny-link:hover,.ny-link.active{background:rgba(255,255,255,.075);color:#fff}.ny-link.active:before{content:"";position:absolute;left:0;width:3px;height:21px;background:var(--gold)}.ny-icon{display:grid;place-items:center;width:26px;height:26px;border-radius:8px;background:rgba(255,255,255,.08);color:#b9d9cf}.ny-icon svg{width:16px;height:16px}.ny-link:hover .ny-icon,.ny-link.active .ny-icon{color:var(--gold);background:rgba(234,182,52,.12)}.ny-user{display:none}.ny-account{position:relative}.ny-account summary{display:flex;align-items:center;gap:10px;cursor:pointer;list-style:none}.ny-account summary::-webkit-details-marker{display:none}.ny-account-menu{position:absolute;right:0;top:calc(100% + 10px);z-index:110;min-width:180px;padding:8px;border:1px solid #dce7e2;border-radius:10px;background:#fff;box-shadow:0 10px 28px #12372d25}.ny-account-menu a,.ny-account-menu button{display:block;width:100%;padding:9px 10px;border:0;border-radius:7px;background:transparent;color:#173b33;text-align:left;text-decoration:none;font:inherit;font-size:13px;cursor:pointer}.ny-account-menu a:hover,.ny-account-menu button:hover{background:#eef7f3}.ny-avatar{display:grid;place-items:center;width:31px;height:31px;border-radius:50%;background:#2a655a;color:#ddf7ed}.ny-avatar svg{width:18px;height:18px}.ny-user-name{font-size:12px;font-weight:700}.ny-user-role{margin-top:2px;color:var(--muted);font-size:10px}.ny-admin-header{position:relative;z-index:100;isolation:isolate;overflow:visible;background:linear-gradient(90deg,rgba(255,255,255,.97),rgba(242,248,246,.96))!important}.ny-admin-header:before{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(90deg,rgba(255,255,255,.88),rgba(255,255,255,.78)),url('https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?auto=format&fit=crop&w=1600&q=70') center 58%/cover;opacity:.22;pointer-events:none}.ny-admin-header>div,.ny-admin-header>.ny-account{position:relative;z-index:1}@media(max-width:768px){.ny-shell{display:block}.ny-side{position:relative;height:auto;overflow:visible;width:100%}.ny-brand{padding:17px 20px}.ny-nav{height:auto;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2px;padding:10px}.ny-group{display:contents}.ny-category{grid-column:1/-1;margin-top:12px}.ny-link{margin:0;padding:8px;min-height:38px;font-size:12px}.ny-user{display:none}.ny-main>header{padding:16px!important}}
.ny-menu-toggle{display:none;align-items:center;justify-content:center;min-height:44px;min-width:44px;border:0;border-radius:12px;background:#10352f;color:#fff;font-weight:800}
@media(max-width:767px){.ny-menu-toggle{display:inline-flex;position:fixed;top:12px;left:12px;z-index:80}.ny-shell{display:block}.ny-side{position:fixed;z-index:70;top:0;left:0;height:100vh;width:min(276px,88vw);transform:translateX(-105%);transition:transform .2s ease;box-shadow:none}.ny-side.is-open{transform:none;box-shadow:0 16px 40px #09241f55}.ny-nav{display:block;height:calc(100vh - 73px);padding:14px}.ny-group{display:block}.ny-main{width:100%}.ny-admin-header{padding-left:4.5rem!important}}

        .turbo-progress-bar {
            height: 3px;
            background-color: #10b981;
        }
    </style>
</head>
<body class="ny-app ny-admin-portal bg-slate-100 font-sans antialiased text-slate-800">
    <div class="ny-shell min-h-screen">
        <button type="button" class="ny-menu-toggle" aria-controls="admin-sidebar" aria-expanded="false">Menú</button>
        @include('layouts.partials.admin-sidebar')

        <section class="ny-main flex min-w-0 flex-1 flex-col">
            @include('layouts.partials.admin-header')

            <main class="@yield('main-class', 'flex-1 p-5 md:p-6')">
                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </section>
    </div>

    <script>
        (() => {
            const restoreAdminSidebar = () => {
                const nav = document.querySelector('.ny-side .ny-nav');
                if (!nav || window.innerWidth <= 768 || nav.dataset.scrollReady) return;
                nav.dataset.scrollReady = 'true';
                const key = 'navegaya.admin.sidebar.scroll';
                nav.scrollTop = Number(sessionStorage.getItem(key) || 0);
                nav.addEventListener('scroll', () => sessionStorage.setItem(key, String(nav.scrollTop)), { passive: true });
                if (!sessionStorage.getItem(key)) {
                    nav.querySelector('a.bg-emerald-800, a.active')?.scrollIntoView({ block: 'center' });
                }
            };
            const bindAdminMenu = () => {
                const button = document.querySelector('.ny-menu-toggle');
                const side = document.getElementById('admin-sidebar');
                if (!button || !side || button.dataset.ready) return;
                button.dataset.ready = 'true';
                button.addEventListener('click', () => {
                    const open = side.classList.toggle('is-open');
                    button.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
                side.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
                    side.classList.remove('is-open');
                    button.setAttribute('aria-expanded', 'false');
                }));
            };
            document.addEventListener('DOMContentLoaded', restoreAdminSidebar);
            document.addEventListener('DOMContentLoaded', bindAdminMenu);
            document.addEventListener('turbo:load', restoreAdminSidebar);
            document.addEventListener('turbo:load', bindAdminMenu);
        })();
    </script>

    <x-platform-admin-theme />
</body>
</html>
