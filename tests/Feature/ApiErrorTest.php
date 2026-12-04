<?php

use Illuminate\Support\Facades\Route;

test('la api devuelve 401 en json incluso sin encabezado accept', function () {
    $this->get('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonStructure(['message']);
});

test('una ruta inexistente devuelve 404 en json', function () {
    $this->get('/api/v1/ruta-inexistente')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

test('un metodo http incorrecto devuelve 405', function () {
    $this->deleteJson('/api/v1/products')
        ->assertStatus(405)
        ->assertJsonStructure(['message']);
});

test('los errores de validacion contienen los campos invalidos', function () {
    $this->postJson('/api/v1/auth/login', [])
        ->assertUnprocessable()
        ->assertJsonStructure([
            'message',
            'errors',
        ])
        ->assertJsonValidationErrors([
            'email',
            'password',
        ]);
});

test('un acceso prohibido devuelve 403 en json', function () {
    Route::get('/api/v1/test/forbidden', function () {
        abort(403);
    });

    $this->getJson('/api/v1/test/forbidden')
        ->assertForbidden()
        ->assertJsonStructure(['message']);
});

test('un error interno no expone informacion sensible', function () {
    config(['app.debug' => true]);

    Route::get('/api/v1/test/internal-error', function () {
        throw new RuntimeException(
            'Informacion interna confidencial de prueba'
        );
    });

    $response = $this->getJson(
        '/api/v1/test/internal-error'
    );

    $response->assertStatus(500)
        ->assertExactJson([
            'message' => 'Error interno del servidor.',
        ]);

    expect($response->getContent())
        ->not->toContain('Informacion interna confidencial');
});