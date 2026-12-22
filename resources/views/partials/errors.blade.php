@if ($errors->any())
    <div class="notice notice-error" role="alert" style="margin-bottom:16px;">
        <x-icon name="triangle-alert" />
        <div>
            <b>{{ __('Revise os pontos abaixo.') }}</b>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
