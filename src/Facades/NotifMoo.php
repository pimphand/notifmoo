<?php

namespace Pimphand\Notifmoo\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array notify(array $payload)
 * @method static array trigger(string|array $channel, string $event, array $data = [])
 * @method static array triggerNotification(string|array $channel, string $event, string $title, string $body, string|null $icon = null, array $extra = [])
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
