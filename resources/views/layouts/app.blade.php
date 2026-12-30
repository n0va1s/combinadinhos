<!DOCTYPE html>
<html lang="pt-BR" class="dark" data-theme="combinadinhos-dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Combinadinhos</title>

    <!-- Google Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">

    <!-- PWA Meta Tags -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#0f172a">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
    <div class="mobile-container">
        <audio id="applauseSound" preload="auto">
            <source src="/sounds/applause.mp3" type="audio/mpeg">
        </audio>
        <audio id="suspenseSound" preload="auto">
            <source src="/sounds/suspense.mp3" type="audio/mpeg">
        </audio>

        {{ $slot }}
    </div>

    <x-ui.toast />

    @livewireScripts

    <script>
        window.addEventListener('play-task-alert', event => {
            const soundType = event.detail.sound || 'default';
            let audioId = null;

            if (soundType === 'applause') {
                audioId = 'applauseSound';
            } else if (soundType === 'suspense') {
                audioId = 'suspenseSound';
            }

            if (audioId) {
                const audio = document.getElementById(audioId);
                if (audio) {
                    audio.currentTime = 0;
                    audio.play().catch(err => console.log('Audio blocked', err));
                }
            }
        });
    </script>
</body>
</html>
