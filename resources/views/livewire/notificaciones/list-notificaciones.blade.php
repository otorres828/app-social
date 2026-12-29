{{-- Presenta las notificaciones del usuario. --}}

<x-club.refreshable class="club-section">

    <h1>Mis notificaciones</h1>

    @if ($deviceAvailable)

        <div wire:init="enablePush">

            @if ($waitingForToken)

                <p class="club-empty" wire:poll.3s="checkDeviceToken" role="status">Esperando la autorización y el registro de notificaciones…</p>

            @elseif (! $registered || $notice !== '')

                <button type="button" class="club-button" wire:click="enablePush" wire:loading.attr="disabled">Activar notificaciones</button>

            @endif

        </div>

    @endif

    <x-club.status
        :notice="$notice"
        :tone="$noticeTone"
    />

    @if (! $registered)

        @if (! $deviceAvailable)

            <p class="club-empty">Para consultar tus notificaciones, abre la app instalada con la integración de Firebase.</p>

        @elseif (! $waitingForToken && $notice === '')

            <p class="club-empty">Activa las notificaciones para consultar los avisos de este dispositivo.</p>

        @endif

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
