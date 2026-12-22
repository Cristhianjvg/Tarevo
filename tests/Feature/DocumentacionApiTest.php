<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

test('the documentation serves the local interactive client and OpenAPI contract', function () {
    $this->withoutVite()->get('/api/docs')->assertOk()
        ->assertSee('swagger-ui')->assertSee(route('api.docs.spec'), false);
    $response = $this->getJson('/api/docs/openapi.json')->assertOk()
        ->assertJsonPath('openapi', '3.0.3')
        ->assertJsonPath('servers.0.url', '/api/v1');

    $spec = $response->json();
    foreach ($spec['paths'] as $path => $operations) {
        foreach ($operations as $method => $operation) {
            $parameters = array_merge($operations['parameters'] ?? [], $operation['parameters'] ?? []);
            $resolvedPath = preg_replace_callback('/\\{([^}]+)\\}/', function (array $match) use ($parameters): string {
                $parameter = collect($parameters)->first(fn (array $parameter): bool => $parameter['in'] === 'path' && $parameter['name'] === $match[1]);
                $example = $parameter['example'] ?? $parameter['schema']['example'] ?? null;
                expect($example)->not->toBeNull();

                return rawurlencode((string) $example);
            }, $path);
            $route = Route::getRoutes()->match(Request::create('/api/v1'.$resolvedPath, strtoupper($method)));
            expect($route->getName())->not->toBeNull();
            expect($operation['responses'])->toHaveKey('200');
        }
    }
});

test('the interactive API documentation is not exposed in production', function () {
    $entorno = app()->environment();
    app()->instance('env', 'production');
    try {
        $this->get(route('api.docs'))->assertNotFound();
        $this->getJson(route('api.docs.spec'))->assertNotFound();
    } finally {
        app()->instance('env', $entorno);
    }
});
