{{-- Regresa a la pantalla previa de Livewire o abre el destino indicado si no existe una pantalla anterior compatible. --}}

@props (['href'])

<button
    type="button"
    class="club-back"
    data-club-back="{{ $href }}"
>‹ Regresar</button>
