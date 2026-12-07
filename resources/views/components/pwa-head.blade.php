<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#58cc02">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Hadirin">
<link rel="apple-touch-icon" href="/icons/icon-192.png">
<link rel="icon" type="image/svg+xml" href="/icons/icon.svg">

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }

    window.isHadirinPwaInstalled = () => {
        return window.matchMedia('(display-mode: standalone)').matches
            || window.navigator.standalone === true
            || localStorage.getItem('hadirin_pwa_installed') === '1';
    };

    window.hadirinInstallPrompt = null;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        if (window.isHadirinPwaInstalled()) return;
        window.hadirinInstallPrompt = e;
        window.dispatchEvent(new CustomEvent('pwa-install-available'));
    });

    window.addEventListener('appinstalled', () => {
        localStorage.setItem('hadirin_pwa_installed', '1');
        window.hadirinInstallPrompt = null;
        window.dispatchEvent(new CustomEvent('pwa-install-done'));
    });

    window.installHadirinPwa = async () => {
        if (!window.hadirinInstallPrompt) return;
        window.hadirinInstallPrompt.prompt();
        const choice = await window.hadirinInstallPrompt.userChoice;
        if (choice && choice.outcome === 'accepted') {
            localStorage.setItem('hadirin_pwa_installed', '1');
            window.hadirinInstallPrompt = null;
            window.dispatchEvent(new CustomEvent('pwa-install-done'));
        }
    };
</script>
