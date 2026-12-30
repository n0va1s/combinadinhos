<?php

use App\Models\User;
use App\Models\Mission;
use App\Models\Transaction;
use App\Enums\TransactionStatus;
use App\Actions\ResolverFilhoSelecionado;
use Illuminate\Support\Facades\Auth;
use function Livewire\Volt\{state, mount, layout};

layout('layouts.app');

state([
    'usuarios' => [],
    'idUsuarioSelecionado' => null,
    'usuarioSelecionado' => null,
    'missoes' => [],
    'somVerificado' => false,
    'hashUltimasMissoes' => '',
    'transacoesPendentes' => [],
]);

mount(function (ResolverFilhoSelecionado $resolverFilhoSelecionado) {
    if (auth()->check()) {
        $usuarioLogado = auth()->user();

        // Lê o filho vindo da URL (?filho=) para manter a seleção ao voltar de
        // extrato/loja/missoes. A Action valida que o filho pertence à família.
        $idFilhoDaUrl = request()->query('filho');
        $resolucao = $resolverFilhoSelecionado->executar($idFilhoDaUrl);

        if (! $resolucao['ehResponsavel']) {
            // Filho logado (S/D) vê sempre a si mesmo.
            $this->usuarioSelecionado = $usuarioLogado;
            $this->idUsuarioSelecionado = $usuarioLogado->id;
        } elseif ($resolucao['filho']) {
            // Pai/mãe voltando com um filho válido na URL: mantém a seleção.
            $this->usuarioSelecionado = $resolucao['filho'];
            $this->idUsuarioSelecionado = $resolucao['filho']->id;
        } else {
            // Pai/mãe sem filho na URL: pré-seleciona o primeiro filho da família
            // para facilitar o uso. Se não houver filhos, mantém o próprio responsável.
            $primeiroFilho = collect($resolucao['filhosDaFamilia'])->first();
            $this->usuarioSelecionado = $primeiroFilho ?? $usuarioLogado;
            $this->idUsuarioSelecionado = $this->usuarioSelecionado->id;
        }
    }
    $this->carregarUsuarios();
    $this->carregarMissoes(silencioso: true);
    $this->carregarTransacoesPendentes();
});

$carregarUsuarios = function () {
    // Se o usuário selecionado estiver vinculado a uma família, carregamos apenas os membros daquela família.
    if ($this->usuarioSelecionado && $this->usuarioSelecionado->family_id) {
        $this->usuarios = User::where('family_id', $this->usuarioSelecionado->family_id)->get();
    } else {
        $this->usuarios = User::all();
    }

    if ($this->idUsuarioSelecionado) {
        $this->usuarioSelecionado = User::find($this->idUsuarioSelecionado);
    }
};

$carregarTransacoesPendentes = function () {
    if (auth()->check() && in_array(auth()->user()->role->value, ['P', 'M'])) {
        $idsUsuariosFamilia = User::where('family_id', auth()->user()->family_id)->pluck('id');
        $this->transacoesPendentes = Transaction::whereIn('user_id', $idsUsuariosFamilia)
            ->where('status', TransactionStatus::PENDENTE)
            ->orderBy('created_at', 'desc')
            ->get();
    } else {
        $this->transacoesPendentes = [];
    }
};

$carregarMissoes = function (bool $silencioso = false) {
    // Array para tradução do dia atual do Carbon/PHP para português
    $diasTraduzidos = [
        'Sunday' => 'Domingo',
        'Monday' => 'Segunda',
        'Tuesday' => 'Terça',
        'Wednesday' => 'Quarta',
        'Thursday' => 'Quinta',
        'Friday' => 'Sexta',
        'Saturday' => 'Sábado',
    ];
    $diaAtualPt = $diasTraduzidos[\Carbon\Carbon::now()->format('l')];

    $consulta = Mission::query();

    if ($this->usuarioSelecionado) {
        $consulta->where('user_id', $this->usuarioSelecionado->id);
    }

    $this->missoes = $consulta->where(function ($q) use ($diaAtualPt) {
        $q->where('day', $diaAtualPt)
          ->orWhereNull('day')
          ->orWhere('day', '')
          ->orWhere('day', 'Hoje');
    })->orderBy('description', 'asc')->get();

    $novoHash = md5(json_encode($this->missoes->pluck('id', 'updated_at')->toArray()));

    if (!$silencioso && $this->hashUltimasMissoes && $this->hashUltimasMissoes !== $novoHash) {
        $listaDescricoes = $this->missoes->pluck('description')->implode(', ');
        $this->dispatch(
            'notificar-toast',
            titulo: 'Tarefas Atualizadas! 📝',
            mensagem: 'Novas tarefas disponíveis: ' . $listaDescricoes,
            variante: 'info'
        );
    }
    $this->hashUltimasMissoes = $novoHash;
};

$selecionarUsuario = function ($id) {
    $this->idUsuarioSelecionado = $id;
    $this->usuarioSelecionado = User::find($id);
    $this->carregarUsuarios();
    $this->carregarMissoes(silencioso: true);
};

$marcarComoConcluido = function ($idMissao) {
    if (!$this->usuarioSelecionado) {
        return;
    }

    $missao = Mission::find($idMissao);
    if (!$missao) return;

    $usuarioLogado = auth()->user();
    $ehResponsavel = $usuarioLogado && in_array($usuarioLogado->role->value, ['P', 'M']);
    $ehNegativo = $missao->coins < 0;

    if ($ehResponsavel && $this->usuarioSelecionado->id === $usuarioLogado->id) {
        $this->dispatch(
            'notificar-toast',
            titulo: 'Atenção ⚠️',
            mensagem: 'Selecione um filho no painel acima para registrar a tarefa.',
            variante: 'aviso'
        );
        return;
    }

    if ($ehResponsavel) {
        // Pais aprovam direto.
        $this->usuarioSelecionado->balance += $missao->coins;
        $this->usuarioSelecionado->save();

        Transaction::create([
            'action' => $ehNegativo ? 'Perdeu' : 'Ganhou',
            'user_name' => $this->usuarioSelecionado->name,
            'detail' => 'Realizou: ' . $missao->description,
            'amount' => $missao->coins,
            'status' => TransactionStatus::APROVADO,
            'user_id' => $this->usuarioSelecionado->id,
        ]);

        $this->carregarUsuarios();

        $titulo = $ehNegativo ? 'Continue se esforçando! 💪' : 'Parabéns! 🎉';
        $mensagem = $ehNegativo
            ? "{$this->usuarioSelecionado->name} perdeu " . abs($missao->coins) . " moedas: {$missao->description}"
            : "{$this->usuarioSelecionado->name} ganhou {$missao->coins} moedas!";

        $this->dispatch(
            'notificar-toast',
            titulo: $titulo,
            mensagem: $mensagem,
            variante: $ehNegativo ? 'erro' : 'sucesso'
        );

        $this->dispatch('play-task-alert', [
            'sound' => $ehNegativo ? 'suspense' : 'applause'
        ]);
    } else {
        // Filhos enviando para aprovação (mesmo as negativas)
        Transaction::create([
            'action' => $ehNegativo ? 'Perdeu' : 'Ganhou',
            'user_name' => $this->usuarioSelecionado->name,
            'detail' => 'Aguardando Aprovação: ' . $missao->description,
            'amount' => $missao->coins,
            'status' => TransactionStatus::PENDENTE,
            'user_id' => $this->usuarioSelecionado->id,
        ]);

        $this->dispatch(
            'notificar-toast',
            titulo: 'Enviado para Aprovação! ⏳',
            mensagem: "A tarefa '{$missao->description}' foi enviada para aprovação.",
            variante: 'info'
        );
    }
};

$aprovarTransacao = function ($idTransacao) {
    $transacao = Transaction::find($idTransacao);
    if ($transacao && $transacao->status === TransactionStatus::PENDENTE) {
        $transacao->status = TransactionStatus::APROVADO;
        $ehRecompensa = $transacao->action === 'Resgate';

        if ($ehRecompensa) {
            $transacao->action = 'Resgatou';
            $transacao->detail = str_replace('Aguardando Aprovação (Resgate): ', 'Resgatou recompensa: ', $transacao->detail);
        } else {
            $transacao->detail = str_replace('Aguardando Aprovação: ', 'Realizou: ', $transacao->detail);
        }
        $transacao->save();

        $usuario = User::find($transacao->user_id);
        if ($usuario) {
            $usuario->balance += $transacao->amount;
            $usuario->save();
        }
        $this->carregarTransacoesPendentes();
        $this->carregarUsuarios();

        $ehNegativo = $transacao->amount < 0;
        $ehPunicao = $ehNegativo && !$ehRecompensa;

        $tituloToast = 'Aprovado! ✅';
        $textoToast = "Você aprovou a tarefa para {$usuario->name}.";
        $varianteToast = 'sucesso';
        $somToast = 'applause';

        if ($ehPunicao) {
            $tituloToast = 'Punição Aplicada ⚖️';
            $textoToast = "Você aplicou a punição para {$usuario->name}.";
            $varianteToast = 'erro';
            $somToast = 'suspense';
        } elseif ($ehRecompensa) {
            $tituloToast = 'Recompensa Aprovada! 🎉';
            $textoToast = "Você aprovou o resgate para {$usuario->name}.";
        }

        $this->dispatch(
            'notificar-toast',
            titulo: $tituloToast,
            mensagem: $textoToast,
            variante: $varianteToast
        );

        $this->dispatch('play-task-alert', [
            'sound' => $somToast
        ]);
    }
};

$recusarTransacao = function ($idTransacao) {
    $transacao = Transaction::find($idTransacao);
    if ($transacao && $transacao->status === TransactionStatus::PENDENTE) {
        $transacao->status = TransactionStatus::REJEITADO;
        $transacao->save();
        $this->carregarTransacoesPendentes();

        $this->dispatch(
            'notificar-toast',
            titulo: 'Recusado ❌',
            mensagem: 'A missão foi recusada.',
            variante: 'erro'
        );
    }
};

$excluirMissao = function ($idMissao) {
    $missao = Mission::find($idMissao);
    if ($missao) {
        $missao->delete();
        $this->carregarMissoes();
    }
};

$sair = function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    $this->redirect('/', navigate: true);
};

?>

<div class="w-full">
    <!-- Header -->
    <header class="px-4 pt-5 pb-3 space-y-3">
        {{-- Linha 1: Marca, saldo e sair --}}
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 shrink-0">
                <span class="header-logo text-xl sm:text-2xl whitespace-nowrap">Combinadinhos</span>
                <span class="text-lg sm:text-xl leading-none" aria-hidden="true">🤝</span>
            </div>

            @if($usuarioSelecionado)
                <div class="flex items-center gap-2 shrink-0">
                    {{-- Indicador de saldo (status, não é link) --}}
                    <div class="badge badge-lg bg-base-200/80 border border-white/10 text-base-content gap-1.5 font-semibold px-2.5 py-3"
                         role="status"
                         aria-label="Saldo atual de {{ $usuarioSelecionado->balance }} moedas">
                        <span aria-hidden="true">🪙</span>
                        <span>{{ $usuarioSelecionado->balance }}</span>
                    </div>

                    {{-- Ação de saída (destrutiva, separada) --}}
                    <button
                        type="button"
                        wire:click="sair"
                        class="btn btn-error btn-sm gap-1 whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300"
                        aria-label="Sair da conta">
                        <x-heroicon-o-arrow-right-start-on-rectangle class="size-4 shrink-0" aria-hidden="true" />
                        <span>Sair</span>
                    </button>
                </div>
            @endif
        </div>

        {{-- Linha 2: Barra de navegação em largura total --}}
        @if($usuarioSelecionado)
            @php $ehResponsavelHeader = auth()->check() && in_array(auth()->user()->role->value, ['P', 'M']); @endphp
            <nav aria-label="Ações de navegação" class="join w-full grid {{ $ehResponsavelHeader ? 'grid-cols-3' : 'grid-cols-2' }}">
                <a
                    href="{{ route('extrato', ['filho' => $idUsuarioSelecionado]) }}"
                    wire:navigate
                    class="btn btn-sm join-item bg-base-200/75 border border-white/10 text-base-content hover:bg-white/10 gap-1.5 font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300"
                    aria-label="Ver extrato de pontos">
                    <x-heroicon-o-document-text class="size-4 shrink-0" aria-hidden="true" />
                    <span>Extrato</span>
                </a>

                @if($ehResponsavelHeader)
                    <a
                        href="{{ route('missoes', ['filho' => $idUsuarioSelecionado]) }}"
                        wire:navigate
                        class="btn btn-sm join-item bg-base-200/75 border border-white/10 text-base-content hover:bg-white/10 gap-1.5 font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300"
                        aria-label="Abrir playlists de missões">
                        <x-heroicon-o-musical-note class="size-4 shrink-0" aria-hidden="true" />
                        <span>Missões</span>
                    </a>
                @endif

                <a
                    href="{{ route('loja', ['filho' => $idUsuarioSelecionado]) }}"
                    wire:navigate
                    class="btn btn-sm join-item bg-base-200/75 border border-white/10 text-base-content hover:bg-white/10 gap-1.5 font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300"
                    aria-label="Abrir loja de recompensas">
                    <x-heroicon-o-shopping-bag class="size-4 shrink-0" aria-hidden="true" />
                    <span>Loja</span>
                </a>
            </nav>
        @endif
    </header>

    <!-- Bloco de Perfil / Login -->
    <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-xl mx-4 mt-1">
        <div class="card-body p-5 gap-2">
            @if($usuarioSelecionado)
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-lg font-bold text-base-content">
                        @if(auth()->check() && auth()->user()->id !== $usuarioSelecionado->id)
                            Registrando para {{ $usuarioSelecionado->name }} 👦
                        @else
                            Olá, {{ $usuarioSelecionado->name }}!
                        @endif
                    </h3>
                    @if(auth()->check() && in_array(auth()->user()->role->value, ['P', 'M']))
                        <a
                            href="{{ route('missoes', ['filho' => $idUsuarioSelecionado]) }}"
                            wire:navigate
                            class="btn btn-ghost btn-sm btn-square text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300 tooltip tooltip-left shrink-0"
                            data-tip="Cadastrar nova missão"
                            aria-label="Cadastrar nova missão">
                            <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                        </a>
                    @endif
                </div>

                <p class="text-sm text-slate-300">
                    Seu perfil é de <strong class="text-base-content">{{ auth()->user()->role->label() }}</strong>
                </p>
                <p class="text-sm text-indigo-200 font-semibold">
                    Marque as missões realizadas hoje (positivas ou negativas)
                </p>

                @if(auth()->check() && in_array(auth()->user()->role->value, ['P', 'M']))
                    <div class="divider my-1 opacity-20"></div>
                    <fieldset class="fieldset p-0 gap-1.5">
                        <label for="select-filho" class="fieldset-legend text-xs font-medium text-slate-300 p-0">Registrar em nome de:</label>
                        @php
                            $possuiFilhos = false;
                            foreach($usuarios as $usuario) {
                                if (in_array($usuario->role->value, ['S', 'D'])) {
                                    $possuiFilhos = true;
                                    break;
                                }
                            }
                        @endphp
                        <select id="select-filho"
                                wire:change="selecionarUsuario($event.target.value)"
                                class="select select-bordered w-full bg-base-100/80 border-white/15 text-base-content focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300"
                                {{ !$possuiFilhos ? 'disabled' : '' }}>
                            @if(!$possuiFilhos)
                                <option value="" selected>Nenhum filho cadastrado(a)</option>
                            @else
                                <option value="{{ auth()->user()->id }}" {{ $idUsuarioSelecionado == auth()->user()->id ? 'selected' : '' }}>Selecione um filho...</option>
                                @foreach($usuarios as $usuario)
                                    @if(in_array($usuario->role->value, ['S', 'D']))
                                        <option value="{{ $usuario->id }}" {{ $idUsuarioSelecionado == $usuario->id ? 'selected' : '' }}>
                                            {{ $usuario->role->icon() }} {{ $usuario->name }}
                                        </option>
                                    @endif
                                @endforeach
                            @endif
                        </select>
                    </fieldset>
                @endif
            @else
                <h3 class="text-base font-semibold text-slate-300 mb-1">Identifique-se para começar</h3>
                <div class="flex gap-2">
                    <a href="/login" class="btn btn-primary btn-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300">Acesse</a>
                    <a href="/register" class="btn btn-ghost btn-sm border border-white/15 text-base-content hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300">Cadastre-se</a>
                </div>
            @endif
        </div>
    </div>

    <div wire:poll.10s="carregarMissoes"></div>

    <!-- Aguardando Aprovação (Pais) -->
    @if($usuarioSelecionado && in_array($usuarioSelecionado->role->value, ['P', 'M']) && count($transacoesPendentes) > 0)
        <section class="px-4 mt-4 space-y-3" aria-labelledby="tituloAguardandoAprovacao">
            <h2 id="tituloAguardandoAprovacao" class="text-xl font-extrabold text-amber-300">Aguardando Aprovação ⏳</h2>
            @foreach($transacoesPendentes as $transacao)
                <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 border-l-4 border-l-amber-400 shadow-lg">
                    <div class="card-body p-4 gap-3">
                        <div class="space-y-1">
                            <h4 class="text-base font-bold text-base-content">{{ $transacao->user_name }}</h4>
                            <p class="text-sm text-slate-300">{{ $transacao->detail }}</p>
                            <span class="badge badge-sm bg-amber-950/80 text-amber-200 border-amber-500/40 font-semibold mt-1">
                                <span aria-hidden="true">🪙</span> {{ $transacao->amount > 0 ? '+' : '' }}{{ $transacao->amount }} moedas
                            </span>
                        </div>
                        <div class="card-actions grid grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                wire:click="aprovarTransacao('{{ $transacao->id }}')"
                                class="btn btn-success btn-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-300">
                                Aprovar
                            </button>
                            <button
                                type="button"
                                wire:click="recusarTransacao('{{ $transacao->id }}')"
                                class="btn btn-error btn-soft btn-sm border border-red-400/40 text-red-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300">
                                Recusar
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    <!-- Missões do Dia -->
    @if($usuarioSelecionado)
        <section class="px-4 mt-4 space-y-3" aria-labelledby="tituloMissoesDia">
            <h2 id="tituloMissoesDia" class="text-xl font-extrabold text-base-content">Missões do Dia</h2>

            @if(count($missoes) === 0)
                <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-lg">
                    <div class="card-body items-center text-center p-6 gap-2">
                        @if(auth()->check() && in_array(auth()->user()->role->value, ['P', 'M']) && in_array($usuarioSelecionado->role->value, ['S', 'D']))
                            <span class="text-4xl leading-none" aria-hidden="true">📋✨</span>
                            <h4 class="text-lg font-bold text-base-content">Nenhuma missão ainda</h4>
                            <p class="text-sm text-slate-300 max-w-sm">
                                Que tal uma playlist da nossa comunidade com missões recomendada para a idade de {{ $usuarioSelecionado->name }}?
                            </p>
                            <a
                                href="{{ route('missoes', ['filho' => $idUsuarioSelecionado]) }}"
                                wire:navigate
                                class="btn btn-secondary btn-sm mt-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                aria-label="Explorar playlists de missões">
                                <span aria-hidden="true">🎧</span> Explorar Playlists de Missões
                            </a>
                        @else
                            <p class="text-sm text-slate-300">Selecione seu filho ou filha</p>
                        @endif
                    </div>
                </div>
            @else
                @foreach($missoes as $missao)
                    <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-lg {{ $missao->coins < 0 ? 'border-l-4 border-l-red-500' : '' }}">
                        <div class="card-body p-4 flex-row justify-between items-center gap-3">
                            <div class="min-w-0 space-y-1.5">
                                <h4 class="text-base font-bold text-base-content">{{ $missao->description }}</h4>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($missao->coins < 0)
                                        <span class="badge badge-sm bg-red-950/80 text-red-200 border-red-500/40 font-semibold">
                                            <span aria-hidden="true">🪙</span> {{ $missao->coins }} moedas
                                        </span>
                                    @else
                                        <span class="badge badge-sm bg-indigo-950/80 text-indigo-200 border-indigo-500/40 font-semibold">
                                            <span aria-hidden="true">🪙</span> +{{ $missao->coins }} moedas
                                        </span>
                                    @endif
                                    @if($missao->day)
                                        <span class="badge badge-ghost badge-sm text-slate-300">
                                            <span aria-hidden="true">📅</span> {{ $missao->day }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if(in_array($usuarioSelecionado->role->value, ['P', 'M']))
                                    <button
                                        type="button"
                                        wire:click="excluirMissao('{{ $missao->id }}')"
                                        class="btn btn-error btn-soft btn-sm btn-square border border-red-400/40 text-red-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300 tooltip tooltip-left"
                                        data-tip="Excluir Missão"
                                        title="Excluir Missão"
                                        aria-label="Excluir missão {{ $missao->description }}"
                                        onclick="confirm('Tem certeza que deseja excluir esta missão?') || event.stopImmediatePropagation()"
                                    >
                                        <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                                    </button>
                                @endif

                                <button
                                    type="button"
                                    wire:click="marcarComoConcluido('{{ $missao->id }}')"
                                    class="btn btn-success btn-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-300"
                                >
                                    Feito!
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </section>
    @endif

</div>
