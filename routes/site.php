<?php

use App\Models\Producto;
use Illuminate\Support\Facades\Route;
use TomatoPHP\FilamentPWA\Services\ManifestService;

Route::get('/admin/manifest.json', function () {
    $manifest = ManifestService::generate();
    // Keep only local panel shortcuts after moving off the subdomain.
    if (isset($manifest['shortcuts'])) {
        $manifest['shortcuts'] = array_values(array_filter($manifest['shortcuts'], function ($shortcut) {
            $url = $shortcut['url'] ?? '';
            return str_starts_with($url, '/admin/') && !str_contains(rawurldecode($url), '..');
        }));
    }
    return response()->json(array_replace($manifest, [
        'start_url' => '/admin', 'scope' => '/admin', 'id' => '/admin',
    ]))->header('Content-Type', 'application/manifest+json');
})->name('pwa.manifest');

Route::get('/admin/worker', fn () => response(
    file_get_contents(resource_path('js/admin-worker.js')), 200, [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/admin',
        'Cache-Control' => 'no-cache',
    ]
))->name('pwa.worker');

foreach (['/' => 'Inicio', 'productos' => 'Catálogo', 'contacto' => 'Contacto',
    'quienes-somos' => 'Quiénes somos', 'mision-vision' => 'Misión y visión'] as $path => $title) {
    Route::view($path, 'site.page', compact('title'))->name($path === '/' ? 'inicio' : $path);
}

Route::get('/productos/{slug}', function (string $slug) {
    $item = Producto::catalog()->where('slug', $slug)->firstOrFail();
    $alternatives = Producto::catalog()->whereKeyNot($item->getKey())
        ->orderByRaw('ABS(pro_precio_venta_max - ?) ASC', [$item->pro_precio_venta_max])
        ->orderBy('pro_id')->limit(3)->get();
    return view('site.page', ['item' => $item, 'title' => $item->pro_nombre, 'alternatives' => $alternatives]);
})->name('producto');
