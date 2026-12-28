{{-- Regresa a la pantalla previa de Livewire o abre el destino indicado si no existe una pantalla anterior compatible. --}}

@props (['href'])

<button
    type="button"
    {{ $attributes->merge(['class' => 'club-back']) }}
    data-club-back="{{ $href }}"
>{{ $slot->isEmpty() ? '‹ Regresar' : $slot }}</button>
