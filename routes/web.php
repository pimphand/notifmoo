<?php

use Illuminate\Support\Facades\Route;
use Pimphand\Notifmoo\Http\Controllers\NotifMooController;

$prefix = config('notifmoo.route_prefix', 'notifmoo');

Route::prefix($prefix)->middleware('web')->name('notifmoo.')->group(function () {
    Route::post('notify', [NotifMooController::class, 'notify'])->name('notify');
    Route::post('trigger', [NotifMooController::class, 'trigger'])->name('trigger');
});
