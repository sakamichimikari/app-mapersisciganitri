<?php

namespace App\Http\Middleware;

use App\Models\SpmbInfo;
use App\Support\WebsiteMaintenance;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dipasang pada rute website publik (routes/web.php). Lihat App\Support\WebsiteMaintenance.
 * Respons saat mode perawatan menyala selalu `no-store`, supaya halaman pratinjau staf atau halaman
 * perawatan tidak tersimpan di cache CDN/peramban lalu tersaji ke orang lain.
 */
class WebsiteMaintenanceMode
{
    /** Rute yang tetap jalan saat perawatan: pengalihan ke web SPMB. */
    private const ALWAYS_OPEN = ['spmb'];

    public function __construct(private WebsiteMaintenance $maintenance) {}

    public function handle(Request $request, Closure $next): Response
    {
        $state = $this->maintenance->state();

        if (! $state['active'] || $request->routeIs(...self::ALWAYS_OPEN)) {
            return $next($request);
        }

        if ($previewer = $this->maintenance->previewer($request)) {
            View::share('maintenancePreview', $previewer);

            return $this->noStore($next($request));
        }

        $response = response()->view('site.maintenance', [
            'maintenance' => $state,
            'spmb' => SpmbInfo::active(),
        ], 503);

        $response->headers->set('Retry-After', '3600');

        return $this->noStore($response);
    }

    private function noStore(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
