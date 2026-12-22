<?php

arch('personal does not depend on configuration or operations')
    ->expect('App\Modules\Personal')
    ->not->toUse(['App\Modules\Configuracion', 'App\Modules\Operaciones']);

arch('configuration does not depend on operations')
    ->expect('App\Modules\Configuracion')
    ->not->toUse('App\Modules\Operaciones');

arch('operations only uses public configuration and personal contracts')
    ->expect([
        'App\Modules\Configuracion\Models',
        'App\Modules\Configuracion\Services',
        'App\Modules\Personal\Models',
        'App\Modules\Personal\Services',
    ])
    ->not->toBeUsedIn('App\Modules\Operaciones');

arch('configuration cannot access personal implementation')
    ->expect(['App\Modules\Personal\Models', 'App\Modules\Personal\Services'])
    ->not->toBeUsedIn('App\Modules\Configuracion');

arch('module data contracts are immutable')
    ->expect([
        'App\Modules\Personal\PublicApi\PersonaData',
        'App\Modules\Configuracion\PublicApi\UsuarioData',
    ])
    ->toBeReadonly();

test('module source references only permitted public boundaries', function (string $modulo, array $permitidos) {
    $directorio = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path('Modules/'.$modulo)));
    $violaciones = [];
    foreach ($directorio as $archivo) {
        if (! $archivo->isFile() || $archivo->getExtension() !== 'php') {
            continue;
        }
        foreach (token_get_all(file_get_contents($archivo->getPathname())) as $token) {
            if (! is_array($token) || ! in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                continue;
            }
            $partes = explode('\\', ltrim($token[1], '\\'));
            if (array_slice($partes, 0, 2) !== ['App', 'Modules'] || ($partes[2] ?? null) === $modulo) {
                continue;
            }
            if (! in_array($partes[2] ?? '', $permitidos, true) || ! in_array($partes[3] ?? '', ['PublicApi', 'Contracts'], true)) {
                $violaciones[] = $archivo->getPathname().':'.$token[2].' '.$token[1];
            }
        }
    }

    expect($violaciones)->toBe([]);
})->with([
    'Personal' => ['Personal', []],
    'Configuracion' => ['Configuracion', ['Personal']],
    'Operaciones' => ['Operaciones', ['Personal', 'Configuracion']],
]);
