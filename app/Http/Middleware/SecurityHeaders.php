<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Agrega las cabeceras de seguridad que el navegador necesita para defender la sesión.
 *
 * El escaneo de ZAP en el pipeline marca como FAIL las tres primeras (10038, 10020
 * y 10021): sin ellas la aplicación queda expuesta a clickjacking, a sniffing de
 * tipo MIME y a que un script inyectado se ejecute sin restricción alguna.
 */
class SecurityHeaders
{
    /**
     * Directivas de la política de contenido.
     *
     * 'unsafe-inline' sigue habilitado en scripts y estilos porque Livewire y Alpine
     * inyectan atributos y bloques en línea; quitarlo exige migrar a nonces y se deja
     * fuera de este cambio. Aun así la política acota de dónde puede venir el código,
     * que es lo que hoy no existe.
     *
     * @var array<string, string>
     */
    private const CSP = [
        'default-src' => "'self'",
        // jsdelivr sirve SweetAlert2 en el layout de administración.
        'script-src' => "'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        'style-src' => "'self' 'unsafe-inline' https://fonts.bunny.net",
        'font-src' => "'self' https://fonts.bunny.net data:",
        'img-src' => "'self' data:",
        'connect-src' => "'self'",
        'frame-ancestors' => "'self'",
        'base-uri' => "'self'",
        'form-action' => "'self'",
    ];

    /**
     * @var array<string, string>
     */
    private const CABECERAS = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Cross-Origin-Opener-Policy' => 'same-origin',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::CABECERAS as $nombre => $valor) {
            $response->headers->set($nombre, $valor);
        }

        $response->headers->set('Content-Security-Policy', $this->politica());

        // Lo pone PHP, no la aplicación, y le dice al atacante qué versión corre.
        $response->headers->remove('X-Powered-By');

        return $response;
    }

    private function politica(): string
    {
        $directivas = [];

        foreach (self::CSP as $nombre => $valor) {
            $directivas[] = "{$nombre} {$valor}";
        }

        return implode('; ', $directivas);
    }
}
