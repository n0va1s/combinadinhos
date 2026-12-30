@props([
    'titulo',
    'voltarHref',
    'saldo' => null,
    'nomeSaldo' => null,
])

<header class="navbar px-4 pt-5 pb-3 justify-between gap-2 min-h-0">
    <a
        href="{{ $voltarHref }}"
        wire:navigate
        class="btn btn-ghost btn-sm gap-1.5 px-2 min-w-0 max-w-full text-base-content hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300"
        aria-label="Voltar ao painel"
    >
        <x-heroicon-o-chevron-left class="size-5 shrink-0" aria-hidden="true" />
        <span class="header-logo text-lg sm:text-xl truncate">{{ $titulo }}</span>
    </a>

    @if($saldo !== null)
        <div
            class="badge badge-lg bg-base-200/80 border border-white/10 text-base-content gap-1.5 font-semibold px-3 py-3 shrink-0"
            role="status"
            aria-label="Saldo atual de {{ $nomeSaldo ?: $saldo . ' moedas' }}"
        >
            <span aria-hidden="true">🪙</span>
            <span>{{ $saldo }}</span>
        </div>
    @endif
</header>
