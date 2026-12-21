<?php

namespace App\Http\Controllers;

use App\Preview\PreviewRenderer;
use App\Preview\PreviewTokenService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PreviewController extends Controller
{
    public function __construct(
        private readonly PreviewTokenService $tokenService,
        private readonly PreviewRenderer $previewRenderer,
    ) {}

    public function render(Request $request): Response
    {
        $token = (string) $request->query('token', '');
        $session = $this->tokenService->consume($token);

        if ($session === null) {
            return response('Invalid, expired, or already used preview token.', 403)
                ->header('Cache-Control', 'no-store, private');
        }

        $html = $this->previewRenderer->render($session);
        $allowedOrigins = array_unique(array_filter([
            rtrim((string) env('CMS_ADMIN_ORIGIN', ''), '/'),
            rtrim((string) config('app.url', 'http://localhost:8000'), '/'),
            app()->environment('local') ? $request->getSchemeAndHttpHost() : null,
        ]));
        $frameAncestors = "'self' ".implode(' ', $allowedOrigins);

        $response = response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Security-Policy' => "default-src 'self' 'unsafe-inline' data:; script-src 'none'; frame-ancestors {$frameAncestors};",
        ]);

        // Ensure preview responses never set or leak CMS admin session cookies,
        // and let CSP frame-ancestors govern embedding cleanly.
        $response->headers->remove('Set-Cookie');
        $response->headers->remove('X-Frame-Options');

        return $response;
    }
}
