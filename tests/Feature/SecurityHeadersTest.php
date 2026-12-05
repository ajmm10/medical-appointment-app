<?php

use App\Http\Middleware\SecurityHeaders;

it('manda las tres cabeceras que ZAP marca como FAIL', function (string $cabecera, string $esperado) {
    $response = $this->get('/');

    expect($response->headers->get($cabecera))->toBe($esperado);
})->with([
    'clickjacking' => ['X-Frame-Options', 'DENY'],
    'sniffing de MIME' => ['X-Content-Type-Options', 'nosniff'],
]);

it('manda una política de contenido que acota el origen del código', function () {
    $response = $this->get('/');
    $csp = $response->headers->get('Content-Security-Policy');

    expect($csp)
        ->not->toBeNull()
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("form-action 'self'");
});

it('las manda también en una respuesta de error', function () {
    // Una 404 se renderiza en el navegador igual que cualquier página: si el
    // middleware solo corriera en las rutas que existen, quedaría un hueco.
    $response = $this->get('/esta-ruta-no-existe');

    $response->assertNotFound();
    expect($response->headers->get('X-Frame-Options'))->toBe('DENY');
    expect($response->headers->get('Content-Security-Policy'))->not->toBeNull();
});

it('no filtra la versión de PHP en X-Powered-By', function () {
    $response = $this->get('/');

    expect($response->headers->get('X-Powered-By'))->toBeNull();
});

it('deja pasar la respuesta sin tocar su contenido', function () {
    $middleware = new SecurityHeaders;
    $peticion = Illuminate\Http\Request::create('/');

    $response = $middleware->handle($peticion, fn () => new Illuminate\Http\Response('intacto', 200));

    expect($response->getContent())->toBe('intacto');
    expect($response->getStatusCode())->toBe(200);
});
