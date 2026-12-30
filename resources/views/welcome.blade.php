<!DOCTYPE html>
<html lang="pt-BR" class="dark" data-theme="combinadinhos-dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Combinadinhos 🤝</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Outfit:wght@600;800&display=swap" rel="stylesheet">

    <!-- PWA Meta Tags -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#0f172a">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased w-full">
    <main class="hero min-h-screen px-4 py-8">
        <div class="hero-content w-full max-w-md p-0">
            <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-2xl w-full">
                <div class="card-body p-7 sm:p-8 text-center gap-5">
                    <h1 class="header-logo text-4xl leading-tight">Combinadinhos 🤝</h1>
                    <p class="text-base text-slate-300 leading-relaxed">
                        Cadastre sua Família e comece a transformação de quem você ama!
                    </p>

                    @guest
                        <div class="flex flex-col gap-3 mt-1">
                            <a href="/login" class="btn btn-primary btn-lg btn-block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300">
                                Já tenho conta / Acessar 🔑
                            </a>
                            <a href="/register" class="btn btn-ghost btn-lg btn-block border border-white/15 text-base-content hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300">
                                Cadastre-se Grátis 🚀
                            </a>
                        </div>
                    @endguest

                    <ul class="list bg-base-100/40 rounded-box border border-white/10 text-left mt-2">
                        <li class="list-row items-start gap-3">
                            <span class="text-2xl leading-none" aria-hidden="true">🎯</span>
                            <div>
                                <strong class="block text-sm font-semibold text-base-content">Desenvolva melhores comportamentos</strong>
                                <span class="text-xs text-slate-300">Não consegue acordar no horário? Não ajuda em casa? Crie missões e transforme em algo mais divertido</span>
                            </div>
                        </li>
                        <li class="list-row items-start gap-3">
                            <span class="text-2xl leading-none" aria-hidden="true">🎁</span>
                            <div>
                                <strong class="block text-sm font-semibold text-base-content">Recompense o esforço</strong>
                                <span class="text-xs text-slate-300">Defina recompensas e aprove tudo pelo app!</span>
                            </div>
                        </li>
                        <li class="list-row items-start gap-3">
                            <span class="text-2xl leading-none" aria-hidden="true">👨‍👩‍👧‍👦</span>
                            <div>
                                <strong class="block text-sm font-semibold text-base-content">Reforce o diálogo</strong>
                                <span class="text-xs text-slate-300">Aproveite esse momento para conversarem sobre as recompensas e os esforços.</span>
                            </div>
                        </li>
                        <li class="list-row items-start gap-3">
                            <span class="text-2xl leading-none" aria-hidden="true">🌱</span>
                            <div>
                                <strong class="block text-sm font-semibold text-base-content">Crie novos hábitos</strong>
                                <span class="text-xs text-slate-300">Faça desse jogo uma fonte de bons hábitos</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
