@props(['key', 'label' => null])
@php
    [$tone, $icon, $text] = match ($key) {
        'recebido' => ['paid', 'check', __('Recebido')],
        'atraso-pago' => ['paid', 'check', __('Recebido com atraso')],
        'parcial' => ['partial', 'circle-dollar-sign', __('Parcial')],
        'atrasado' => ['late', 'triangle-alert', __('Atrasado')],
        'aberto', 'aguardando' => ['due', 'clock', __('A receber')],
        'agendada' => ['due', 'calendar-days', __('Agendada')],
        'ativo' => ['paid', 'check', __('Ativo')],
        'cancelado' => ['cancelled', 'x', __('Cancelado')],
        'vago' => ['none', 'house', __('Vago')],
        default => ['none', 'info', __('Sem competência')],
    };
@endphp
<span {{ $attributes->class(['status', 'status-'.$tone]) }}><x-icon :name="$icon" :size="14" />{{ $label ?? $text }}</span>
