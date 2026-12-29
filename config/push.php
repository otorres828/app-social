<?php

use Lumi\NativePush\Events\PushNotificationReceived;
use Native\Mobile\Events\PushNotification\TokenGenerated;

return [
    'allowed_events' => [
        TokenGenerated::class,
        PushNotificationReceived::class,
    ],
];
