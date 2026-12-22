@php
    $user = auth()->user();
    $locale = str_replace('_', '-', app()->getLocale());
    $public = request()->routeIs('home', 'login', 'register', 'password.*', 'receipts.public', 'portal.public');
    $showAppNav = $user && ! $public && ! request()->routeIs('onboarding');
    $pageTitle = isset($title) ? $title.' — Kemora' : __('Kemora — aluguéis do mês em um só lugar');
    $pageDescription = $description ?? __('Acompanhe o que foi recebido, o que está atrasado e o que vence. Emita recibos numerados em PDF.');
    $nonce = app()->bound('csp_nonce') ? app('csp_nonce') : '';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1F2428">
    <meta name="description" content="{{ $pageDescription }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ url('/og.png') }}">
    <meta property="og:locale" content="{{ app()->getLocale() }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $pageTitle }}</title>
    <script nonce="{{ $nonce }}">
        (function () {
            var root = document.documentElement;
            var theme = null;
            var panel = null;
            try {
                theme = localStorage.getItem('kemora-theme');
                panel = localStorage.getItem('kemora-panel');
            } catch (e) {}
            if (theme !== 'dark' && theme !== 'light') {
                theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            root.dataset.theme = theme;
            root.dataset.panel = panel === 'closed' ? 'closed' : 'open';
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data>
    <script type="application/json" id="i18n">@json(trans('ui'))</script>
    <a class="skip-link" href="#content">{{ __('Ir para o conteúdo') }}</a>

    @if ($showAppNav)
        <div class="shell">
            @include('partials.rail')
            @include('partials.wallet')
            <div class="main">
                <header class="topline no-print">
                    <span class="only-mobile">@include('partials.brand')</span>
                    <button type="button" class="btn btn-quiet btn-icon desk-only" @click="$store.panel.toggle()" :aria-expanded="String($store.panel.open)" aria-controls="wallet" aria-label="{{ __('Mostrar ou ocultar a carteira') }}" data-tip="{{ __('Carteira') }}">
                        <x-icon name="panel-left" />
                    </button>
                    <button type="button" class="search-trigger" @click="$dispatch('kemora-palette', { trigger: $el })" aria-label="{{ __('Buscar ou ir para…') }}">
                        <x-icon name="search" :size="16" />
                        <span>{{ __('Buscar ou ir para…') }}</span>
                        <kbd aria-hidden="true" data-keys="Ctrl K"></kbd>
                    </button>
                    <span class="spacer"></span>
                    <button type="button" class="btn btn-primary" @click="$dispatch('kemora-picker', { trigger: $el })">
                        <x-icon name="hand-coins" :size="17" />
                        <span>{{ __('Registrar recebimento') }}</span>
                    </button>
                </header>
                <main id="content" class="page" tabindex="-1">
                    @if (session('undo'))
                    <form method="POST" action="{{ session('undo') }}" class="notice notice-ok row row-between" style="margin-bottom:14px;">
                        @csrf
                        <span>{{ session('status') }}</span>
                        <button type="submit" class="btn btn-sm">{{ __('Desfazer') }}</button>
                    </form>
                    @endif
                    @include('partials.errors')
                    @yield('content')
                </main>
            </div>
        </div>
        @include('partials.bottombar')
        @include('partials.dialogs')
    @else
        <header class="public-head no-print">
            <a href="{{ route($user ? 'dashboard' : 'home') }}" class="brand" aria-label="Kemora">
                <span class="seal" aria-hidden="true"><x-icon name="key-round" :size="18" /></span>
                <span class="brand-word">Kemora</span>
            </a>
            <div class="row">
                <x-language-switcher />
                <button type="button" class="btn btn-quiet btn-icon" @click="$store.theme.toggle()" :aria-label="$store.theme.label()">
                    <span x-show="$store.theme.value === 'light'"><x-icon name="moon" /></span>
                    <span x-show="$store.theme.value === 'dark'" x-cloak><x-icon name="sun" /></span>
                </button>
                @if ($user)
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm">{{ __('Sair') }}</button>
                    </form>
                @elseif (! request()->routeIs('login', 'receipts.public', 'portal.public'))
                    <a class="btn btn-quiet btn-sm" href="{{ route('login') }}">{{ __('Entrar') }}</a>
                @endif
            </div>
        </header>
        <main id="content" tabindex="-1">
            @yield('content')
        </main>
    @endif

    <div class="toasts" role="status" aria-live="polite" @if (session('status')) x-init="$nextTick(() => $store.toasts.push(@js(session('status'))))" @endif>
        <template x-for="toast in $store.toasts.items" :key="toast.id">
            <div class="toast">
                <span x-text="toast.message"></span>
                <button type="button" @click="$store.toasts.remove(toast.id)" aria-label="{{ __('Fechar aviso') }}"><x-icon name="x" :size="14" /></button>
            </div>
        </template>
    </div>
</body>
</html>
