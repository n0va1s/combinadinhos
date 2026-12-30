<?php

use App\Models\Transaction;
use App\Enums\TransactionStatus;
use App\Actions\ResolverFilhoSelecionado;
use function Livewire\Volt\{state, mount, computed, layout};

layout('layouts.app');

state([
    'usuarioSelecionado' => null,
    'precisaSelecionar' => false,
]);

mount(function (ResolverFilhoSelecionado $resolver) {
    if (!auth()->check()) {
        return;
    }

    // Fonte única da seleção é o dashboard, que envia o filho via ?filho= na URL.
    $resultado = $resolver->executar(request()->query('filho'));
    $this->usuarioSelecionado = $resultado['filho'];
    $this->precisaSelecionar = $resultado['precisaSelecionar'];
});

// Lista cronológica de transações aprovadas do usuário selecionado.
$transacoes = computed(function () {
    if (!$this->usuarioSelecionado) {
        return collect();
    }

    return Transaction::where('user_id', $this->usuarioSelecionado->id)
        ->where('status', TransactionStatus::APROVADO)
        ->orderBy('updated_at', 'desc')
        ->get();
});

?>

<div class="w-full">
    <!-- Header -->
    <x-ui.page-header
        titulo="Extrato 🧾"
        :voltar-href="route('dashboard', $usuarioSelecionado ? ['filho' => $usuarioSelecionado->id] : [])"
        :saldo="$usuarioSelecionado?->balance"
        :nome-saldo="$usuarioSelecionado?->name"
    />

    <!-- Resumo do saldo -->
    @if($usuarioSelecionado)
        <div class="px-4 mb-4">
            <div class="stats bg-base-200/75 backdrop-blur-md border border-white/10 shadow-xl w-full">
                <div class="stat flex items-center justify-between gap-3 py-4 px-5">
                    <div>
                        <div class="stat-title text-slate-300 text-xs">Saldo atual</div>
                        <div class="text-lg font-bold text-base-content">{{ $usuarioSelecionado->name }}</div>
                    </div>
                    <div class="stat-value text-2xl font-extrabold text-amber-300" aria-label="{{ $usuarioSelecionado->balance }} moedas">
                        <span aria-hidden="true">🪙</span> {{ $usuarioSelecionado->balance }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Lista de transações -->
    @if($usuarioSelecionado)
        <section class="px-4 space-y-3" aria-labelledby="tituloHistorico">
            <h2 id="tituloHistorico" class="text-xl font-extrabold text-base-content">Histórico</h2>

            @php $listaTransacoes = $this->transacoes; @endphp

            @if($listaTransacoes->isEmpty())
                <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-lg">
                    <div class="card-body items-center text-center p-6 gap-2">
                        <span class="text-4xl leading-none" aria-hidden="true">🧾</span>
                        <h4 class="text-lg font-bold text-base-content">Nenhuma movimentação ainda</h4>
                        <p class="text-sm text-slate-300">
                            As missões concluídas e recompensas resgatadas aparecerão aqui.
                        </p>
                    </div>
                </div>
            @else
                @foreach($listaTransacoes as $transacao)
                    @php $ehPositivo = $transacao->amount >= 0; @endphp
                    <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 border-l-4 shadow-md {{ $ehPositivo ? 'border-l-emerald-500' : 'border-l-red-500' }}">
                        <div class="card-body p-4 flex-row justify-between items-center gap-3">
                            <div class="min-w-0 space-y-1">
                                <h4 class="text-base font-bold text-base-content">{{ $transacao->detail }}</h4>
                                <p class="text-xs text-slate-300">
                                    <span aria-hidden="true">📅</span> {{ $transacao->updated_at->format('d/m/Y \à\s H:i') }}
                                </p>
                            </div>
                            <span class="badge font-bold shrink-0 whitespace-nowrap py-3 px-2.5 {{ $ehPositivo ? 'bg-emerald-950/80 text-emerald-200 border-emerald-500/40' : 'bg-red-950/80 text-red-200 border-red-500/40' }}">
                                <span aria-hidden="true">🪙</span> {{ $ehPositivo ? '+' : '' }}{{ $transacao->amount }}
                            </span>
                        </div>
                    </div>
                @endforeach
            @endif
        </section>
    @elseif($precisaSelecionar)
        <x-ui.selecionar-filho-aviso />
    @endif
</div>
