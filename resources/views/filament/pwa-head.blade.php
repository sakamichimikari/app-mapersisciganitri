@php $panelId = \Filament\Facades\Filament::getCurrentPanel()?->getId() === 'ortu' ? 'ortu' : 'admin'; @endphp
{{-- Bisa dipasang di layar utama HP seperti aplikasi (PWA), tanpa cache halaman (08 C8). --}}
<link rel="manifest" href="{{ asset("manifest-{$panelId}.webmanifest") }}">
<meta name="theme-color" content="#13261d">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="{{ $panelId === 'ortu' ? 'MA Persis Ortu' : 'MA Persis Guru' }}">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<meta name="robots" content="noindex, nofollow">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {}));
    }
</script>
