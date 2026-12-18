// Only handle panel navigations. Never cache authenticated pages, reports or Livewire data.
self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || request.mode !== 'navigate' ||
        url.origin !== self.location.origin ||
        !(url.pathname === '/admin' || url.pathname.startsWith('/admin/'))) return;

    event.respondWith(fetch(request).catch(() => new Response(
        '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Sin conexión</title><body style="font:18px system-ui;padding:10%;color:#12295d"><h1>Servicios Valensa</h1><p>Sin conexión. Vuelve a conectarte para consultar el panel.</p><a href="/admin">Reintentar</a></body></html>',
        { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
    )));
});
