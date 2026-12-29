<?php

/**
 * Declara los proveedores propios de la aplicación.
 */

use App\Providers\AppServiceProvider;
use App\Providers\NativeServiceProvider;

return [
    AppServiceProvider::class,
    NativeServiceProvider::class,
];
