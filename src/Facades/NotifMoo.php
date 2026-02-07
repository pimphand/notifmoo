<?php

namespace Pimphand\Notifmoo\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array notify(array $payload)
 * @method static array trigger(string|array $channel, string $event, array $data = [])
 *
 * @see \Pimphand\Notifmoo\NotifMooService
 */
class NotifMoo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'notifmoo';
    }
}
