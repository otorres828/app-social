{{-- Envuelve una pantalla con el gesto y el estado de actualización. --}}

<section
    {{ $attributes->class('club-pull-refresh') }}
    x-data="clubPullRefresh"
    @touchstart.passive="begin($event)"
    @touchmove="move($event)"
    @touchend="finish()"
    @touchcancel="cancel()"
    :aria-busy="refreshing"
>

    <div
        x-cloak
        x-show="distance > 0 || refreshing"
        class="club-pull-indicator"
        :style="{ height: (refreshing ? 56 : distance) + 'px' }"
        role="status"
        aria-live="polite"
    >
        <span x-text="refreshing ? 'Actualizando…' : (distance >= 64 ? 'Suelta para actualizar' : 'Desliza para actualizar')"></span>
    </div>

    {{ $slot }}

</section>
