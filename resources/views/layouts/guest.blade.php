<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" data-theme="combinadinhos-dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Combinadinhos') }}</title>

        <!-- Google Fonts: Inter & Outfit -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased w-full">
        <div class="min-h-screen w-full flex flex-col justify-center items-center px-4 py-10">
            <div>
                <a href="/" wire:navigate class="no-underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-300 rounded-lg">
                    <span class="header-logo text-3xl">Combinadinhos 🤝</span>
                </a>
            </div>

            <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-2xl w-full max-w-md mt-6">
                <div class="card-body p-6 sm:p-7">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
