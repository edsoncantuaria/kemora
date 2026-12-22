@props(['title', 'id', 'alert' => false, 'wide' => false])
<dialog x-ref="dialog" @cancel.prevent="hide()" @click="if ($event.target === $el) hide()"
        class="modal {{ $wide ? 'modal-wide' : '' }}" aria-labelledby="{{ $id }}" @if ($alert) role="alertdialog" @endif>
    <div class="modal-box">
        <div class="modal-head">
            <div>
                <h2 id="{{ $id }}">{{ $title }}</h2>
                {{ $sub ?? '' }}
            </div>
            <button type="button" class="btn btn-quiet btn-icon" @click="hide()" aria-label="{{ __('Fechar') }}"><x-icon name="x" :size="18" /></button>
        </div>
        {{ $slot }}
    </div>
</dialog>
