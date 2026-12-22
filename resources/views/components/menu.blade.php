@props(['label'])
<div {{ $attributes->class(['menu']) }} x-data="menu" @click.outside="close()" @keydown.escape="escape($event)">
    <button type="button" class="btn btn-quiet btn-icon" x-ref="trigger" aria-haspopup="true" :aria-expanded="String(open)" aria-label="{{ $label }}" data-tip="{{ $label }}" @click="toggle()">
        <x-icon name="ellipsis" :size="18" />
    </button>
    <div class="menu-pop" x-show="open" x-cloak @click="close()">{{ $slot }}</div>
</div>
