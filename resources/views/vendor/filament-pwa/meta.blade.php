<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ $config['theme_color'] }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $config['short_name'] }}">
<link rel="apple-touch-icon" href="{{ last($config['icons'])['src'] }}">
@foreach($config['splash'] as $size => $image)
    @php([$width, $height] = explode('x', $size))
    <link rel="apple-touch-startup-image" href="{{ $image }}" media="(device-width: {{ $width }}px) and (device-height: {{ $height }}px)">
@endforeach
<script>
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/admin/worker', {scope: '/admin'})
            .catch(error => console.error('Valensa PWA', error));
    }
</script>
