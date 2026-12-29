<?php

namespace SocialClub\Biometrics\Events;

use Native\Mobile\Events\Contracts\DispatchableFromNative;

class Completed implements DispatchableFromNative
{
    public function __construct(public bool $success, public ?string $id = null) {}
}
