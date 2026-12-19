<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

$guard = config('ui-shell.admin.guard');
Route::prefix(config('ui-shell.admin.prefix', 'admin'))
    ->middleware(['web', $guard === null ? 'auth' : 'auth:'.$guard])
    ->name('ui-shell.admin.')
    ->group(static function (): void {
        Route::view('/', 'ui-shell::admin.dashboard')->name('dashboard');
        Route::view('/settings', 'ui-shell::admin.settings')->name('settings');
    });
