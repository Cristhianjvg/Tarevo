<?php

arch('personal does not depend on configuration or operations')
    ->expect('App\Modules\Personal')
    ->not->toUse(['App\Modules\Configuracion', 'App\Modules\Operaciones']);

arch('configuration does not depend on operations')
    ->expect('App\Modules\Configuracion')
    ->not->toUse('App\Modules\Operaciones');
