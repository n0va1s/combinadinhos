<?php

use App\Models\User;
use App\Models\Reward;
use App\Models\Transaction;
use App\Enums\TransactionStatus;
use App\Actions\ResolverFilhoSelecionado;
use function Livewire\Volt\{state, mount, layout};

layout('layouts.app');

state([
    'filho' => null,
    'ehResponsavel' => false,
    'precisaSelecionar' => false,
    'recompensas' => [],
    'descricaoNovaRecompensa' => '',
    'custoNovaRecompensa' => '',
]);

mount(function (ResolverFilhoSelecionado $resolver) {
    if (!auth()->check()) {
        return;
    }

    $resultado = $resolver->executar(request()->query('filho'));
    $this->filho = $resultado['filho'];
    $this->ehResponsavel = $resultado['ehResponsavel'];
    $this->precisaSelecionar = $resultado['precisaSelecionar'];

    if ($this->filho) {
        $this->carregarRecompensas();
    }
});

$carregarRecompensas = function () {
    if ($this->filho) {
        $this->recompensas = Reward::where('user_id', $this->filho->id)->orderBy('cost', 'asc')->get();
    } else {
        $this->recompensas = [];
    }
};

$adicionarRecompensa = function () {
    if (!$this->filho) return;
    if (!$this->descricaoNovaRecompensa || !$this->custoNovaRecompensa) return;

    Reward::create([
        'description' => $this->descricaoNovaRecompensa,
        'cost' => (int) $this->custoNovaRecompensa,
        'user_id' => $this->filho->id,
    ]);

    $this->descricaoNovaRecompensa = '';
    $this->custoNovaRecompensa = '';
    $this->carregarRecompensas();

    $this->dispatch(
        'notificar-toast',
        titulo: 'Recompensa Adicionada! 🎁',
        mensagem: 'Nova recompensa disponível para resgate.',
        variante: 'sucesso'
    );
};

$resgatarRecompensa = function ($idRecompensa) {
    if (!$this->filho) return;

    $recompensa = Reward::find($idRecompensa);
    if (!$recompensa) return;

    $usuarioLogado = auth()->user();
    $ehResponsavel = $usuarioLogado && in_array($usuarioLogado->role->value, ['P', 'M']);

    if ($ehResponsavel) {
        $this->filho->balance -= $recompensa->cost;
        $this->filho->save();

        Transaction::create([
            'action' => 'Resgatou',
            'user_name' => $this->filho->name,
            'detail' => 'Resgatou recompensa: ' . $recompensa->description,
            'amount' => -$recompensa->cost,
            'status' => TransactionStatus::APROVADO,
            'user_id' => $this->filho->id,
        ]);

        // Sem carregarUsuarios aqui; recarregamos o filho do banco para refletir o novo saldo.
        $this->filho = User::find($this->filho->id);

        $this->dispatch(
            'notificar-toast',
            titulo: 'Recompensa Resgatada! 🎉',
            mensagem: "{$this->filho->name} resgatou: {$recompensa->description}",
            variante: 'sucesso'
        );

        $this->dispatch('play-task-alert', ['sound' => 'applause']);
    } else {
        if ($this->filho->balance < $recompensa->cost) {
            $this->dispatch(
                'notificar-toast',
                titulo: 'Saldo Insuficiente 😢',
                mensagem: "Você precisa de mais " . ($recompensa->cost - $this->filho->balance) . " moedas.",
                variante: 'erro'
            );
            return;
        }

        Transaction::create([
            'action' => 'Resgate',
            'user_name' => $this->filho->name,
            'detail' => 'Aguardando Aprovação (Resgate): ' . $recompensa->description,
            'amount' => -$recompensa->cost,
            'status' => TransactionStatus::PENDENTE,
            'user_id' => $this->filho->id,
        ]);

        $this->dispatch(
            'notificar-toast',
            titulo: 'Enviado para Aprovação! ⏳',
            mensagem: "Seu pedido de resgate foi enviado.",
            variante: 'info'
        );
    }
};

$excluirRecompensa = function ($idRecompensa) {
    $recompensa = Reward::find($idRecompensa);
    if ($recompensa) {
        $recompensa->delete();
        $this->carregarRecompensas();
    }
};

?>

<div class="w-full">
    <!-- Header -->
    <x-ui.page-header
        titulo="Loja de Recompensas 🎁"
        :voltar-href="route('dashboard', $filho ? ['filho' => $filho->id] : [])"
        :saldo="$filho?->balance"
        :nome-saldo="$filho?->name"
    />

    @if($precisaSelecionar)
        <!-- Responsável sem filho selecionado -->
        <x-ui.selecionar-filho-aviso />
    @elseif($filho)
        <!-- Seção de Recompensas -->
        <section class="px-4 my-4">
            <div class="card bg-base-200/75 backdrop-blur-md border-2 border-purple-500/80 shadow-xl">
                <div class="card-body p-5 gap-4">
                    @if(count($recompensas) === 0)
                        <p class="text-sm text-slate-300 text-center py-2">
                            Nenhuma recompensa cadastrada.
                        </p>
                    @else
                        <ul class="list bg-base-100/40 rounded-box border border-white/10 divide-y divide-white/10">
                            @foreach($recompensas as $recompensa)
                                <li class="list-row flex items-center justify-between gap-3 p-3.5">
                                    <div class="min-w-0 space-y-1">
                                        <h4 class="text-base font-bold text-base-content">{{ $recompensa->description }}</h4>
                                        <span class="badge badge-sm bg-amber-950/80 text-amber-200 border-amber-500/40 font-semibold">
                                            <span aria-hidden="true">🪙</span> {{ $recompensa->cost }} moedas
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        @if(auth()->check() && in_array(auth()->user()->role->value, ['P', 'M']))
                                            <button
                                                type="button"
                                                wire:click="excluirRecompensa('{{ $recompensa->id }}')"
                                                class="btn btn-error btn-soft btn-sm btn-square border border-red-400/40 text-red-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300 tooltip tooltip-left"
                                                data-tip="Excluir recompensa"
                                                title="Excluir recompensa"
                                                aria-label="Excluir recompensa {{ $recompensa->description }}"
                                                onclick="confirm('Excluir recompensa?') || event.stopImmediatePropagation()"
                                            >
                                                <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                                            </button>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="resgatarRecompensa('{{ $recompensa->id }}')"
                                            class="btn btn-primary btn-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300"
                                            aria-label="Resgatar recompensa {{ $recompensa->description }}"
                                        >
                                            Resgatar
                                        </button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if(auth()->check() && in_array(auth()->user()->role->value, ['P', 'M']))
                        <div class="divider my-0 opacity-20"></div>
                        <div class="space-y-2.5">
                            <h4 class="text-sm font-semibold text-base-content">Adicionar Recompensa (Pais)</h4>
                            <form wire:submit.prevent="adicionarRecompensa" class="flex items-center gap-2">
                                <label for="descricao-nova-recompensa" class="sr-only">Descrição da recompensa</label>
                                <input
                                    id="descricao-nova-recompensa"
                                    type="text"
                                    wire:model="descricaoNovaRecompensa"
                                    placeholder="Ex: Sorvete"
                                    class="input input-bordered input-sm flex-1 min-w-0 bg-base-100/80 border-white/15 text-base-content placeholder:text-slate-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                    required
                                >
                                <label for="custo-nova-recompensa" class="sr-only">Custo em moedas</label>
                                <input
                                    id="custo-nova-recompensa"
                                    type="number"
                                    wire:model="custoNovaRecompensa"
                                    placeholder="Valor"
                                    class="input input-bordered input-sm w-24 bg-base-100/80 border-white/15 text-base-content placeholder:text-slate-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                    required
                                >
                                <button
                                    type="submit"
                                    class="btn btn-secondary btn-sm btn-square shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                    aria-label="Adicionar recompensa"
                                >
                                    <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
