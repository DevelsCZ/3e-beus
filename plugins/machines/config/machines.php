<?php

declare(strict_types=1);

use Devels\Beus\Machines\Models\Machine;

return [

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Point these at your own subclasses to extend the plugin's models. The
    | resolver uses them everywhere the plugin needs a concrete class, so
    | relations, policies and factories all follow the swap.
    |
    */

    'models' => [
        'machine' => Machine::class,
    ],

];
