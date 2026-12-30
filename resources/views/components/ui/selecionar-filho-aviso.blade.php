<div class="px-4 my-4">
    <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-xl" role="status">
        <div class="card-body items-center text-center gap-3 p-6">
            <span class="text-4xl leading-none" aria-hidden="true">👆</span>
            <p class="text-base text-base-content">
                Selecione um filho no painel
            </p>
            <a
                href="{{ route('dashboard') }}"
                wire:navigate
                class="btn btn-primary btn-sm mt-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300"
                aria-label="Voltar ao painel"
            >
                Voltar ao painel
            </a>
        </div>
    </div>
</div>
