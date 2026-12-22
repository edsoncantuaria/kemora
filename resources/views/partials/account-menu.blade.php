<a class="menu-item" href="{{ route('account.show') }}"><x-icon name="user-round" :size="16" />{{ __('Conta') }}</a>
<button type="button" class="menu-item" @click="$store.theme.toggle()"><x-icon name="moon" :size="16" /><span x-text="$store.theme.label()">{{ __('Usar tema escuro') }}</span></button>
<hr class="menu-sep">
<div style="padding:4px 8px;" @click.stop><x-language-switcher /></div>
<hr class="menu-sep">
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="menu-item"><x-icon name="log-out" :size="16" />{{ __('Sair') }}</button>
</form>
