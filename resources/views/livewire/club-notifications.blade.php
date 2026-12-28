{{-- Presenta las notificaciones del usuario. --}}

<x-club.refreshable class="club-section">

    <h1>Mis notificaciones</h1>

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @if (! $registered)

        <p class="club-empty">Las notificaciones push requieren activar la integración Firebase del dispositivo. Aún no está disponible en esta instalación.</p>

    @else

        <ul class="club-notifications">

            @forelse ($notifications as $notification)

                <li wire:key="notification-{{ $notification['id'] }}">

                    <button
                        wire:click="read({{ (int) $notification['id'] }}, true)"
                        class="club-notification-open"
                        wire:loading.attr="disabled"
                    >

                        <x-club.image
                            :src="$notification['image'] ?? null"
                            alt=""
                        />

                        <span><strong>{{ $notification['title'] ?? '' }}</strong><span>{{ $notification['body'] ?? '' }}</span><small>{{ $notification['date'] ?? '' }}</small></span>

                    </button>

                    <button
                        wire:click="read({{ (int) $notification['id'] }})"
                        wire:loading.attr="disabled"
                        aria-label="Marcar como leída"
                        class="club-close-inline"
                    >×</button>

                </li>

            @empty

                @if ($notice === '')

                    <li class="club-empty">No hay notificaciones pendientes.</li>

                @endif

            @endforelse

        </ul>

    @endif

</x-club.refreshable>
