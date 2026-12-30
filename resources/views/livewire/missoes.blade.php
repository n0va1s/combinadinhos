<?php

use App\Models\Mission;
use App\Enums\PlaylistMissao;
use App\Services\MissaoSugeridaService;
use App\Actions\ResolverFilhoSelecionado;
use function Livewire\Volt\{state, mount, layout};

layout('layouts.app');

state([
    'filho' => null,
    'ehResponsavel' => false,
    'precisaSelecionar' => false,
    'exibirSecaoNovaMissao' => false,
    'descricaoNovaTarefa' => '',
    'moedasNovaTarefa' => '',
    'diaNovaTarefa' => '',
    'playlistSelecionada' => PlaylistMissao::EXPLORADORES_ROTINA->value,
    'missoesSugeridasSelecionadas' => [],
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
        $idade = $this->filho->obterIdade();
        $playlistPadrao = PlaylistMissao::porIdade($idade);
        $this->playlistSelecionada = $playlistPadrao->value;

        // Pré-seleciona as missões da playlist padrão recomendada por idade.
        $chaves = [];
        foreach ($playlistPadrao->missoes() as $indice => $missao) {
            $chaves[] = "{$playlistPadrao->value}_{$indice}";
        }
        $this->missoesSugeridasSelecionadas = $chaves;
    }
});

$adicionarTarefaRapida = function () {
    if (!$this->filho) return;
    if (!$this->descricaoNovaTarefa || !$this->moedasNovaTarefa) return;

    Mission::create([
        'description' => $this->descricaoNovaTarefa,
        'coins' => (int) $this->moedasNovaTarefa,
        'day' => $this->diaNovaTarefa ?: null,
        'user_id' => $this->filho->id,
    ]);

    $this->descricaoNovaTarefa = '';
    $this->moedasNovaTarefa = '';
    $this->diaNovaTarefa = '';

    $this->dispatch(
        'notificar-toast',
        titulo: 'Missão Adicionada! 📝',
        mensagem: "Nova missão criada para {$this->filho->name}.",
        variante: 'sucesso'
    );
};

$alternarExpansaoPlaylist = function (string $valorPlaylist) {
    if ($this->playlistSelecionada === $valorPlaylist) {
        $this->playlistSelecionada = null;
    } else {
        $this->playlistSelecionada = $valorPlaylist;
    }
};

$alternarSelecaoMissao = function (string $chaveMissao) {
    if (in_array($chaveMissao, $this->missoesSugeridasSelecionadas)) {
        $this->missoesSugeridasSelecionadas = array_values(array_diff($this->missoesSugeridasSelecionadas, [$chaveMissao]));
    } else {
        $this->missoesSugeridasSelecionadas[] = $chaveMissao;
    }
};

$alternarTodasMissoesDaPlaylist = function (string $valorPlaylist) {
    $playlist = PlaylistMissao::tryFrom($valorPlaylist);
    if (!$playlist) return;

    $totalMissoes = count($playlist->missoes());
    $chavesDesta = [];
    for ($i = 0; $i < $totalMissoes; $i++) {
        $chavesDesta[] = "{$valorPlaylist}_{$i}";
    }

    $todasJaMarcadas = count(array_intersect($chavesDesta, $this->missoesSugeridasSelecionadas)) === $totalMissoes;

    if ($todasJaMarcadas) {
        $this->missoesSugeridasSelecionadas = array_values(array_diff($this->missoesSugeridasSelecionadas, $chavesDesta));
    } else {
        $this->missoesSugeridasSelecionadas = array_values(array_unique(array_merge($this->missoesSugeridasSelecionadas, $chavesDesta)));
    }
};

$adicionarMissoesSugeridas = function (MissaoSugeridaService $servicoMissoes) {
    if (!$this->filho || !in_array($this->filho->role->value, ['S', 'D'])) {
        $this->dispatch(
            'notificar-toast',
            titulo: 'Atenção ⚠️',
            mensagem: 'Selecione um filho ou filha no painel para adicionar as missões.',
            variante: 'aviso'
        );
        return;
    }

    $missoesParaAdicionar = [];
    foreach (PlaylistMissao::cases() as $pl) {
        $todasMissoes = $pl->missoes();
        foreach ($todasMissoes as $idx => $missao) {
            $chave = "{$pl->value}_{$idx}";
            if (in_array($chave, $this->missoesSugeridasSelecionadas)) {
                $missoesParaAdicionar[] = $missao;
            }
        }
    }

    if (empty($missoesParaAdicionar)) {
        $this->dispatch(
            'notificar-toast',
            titulo: 'Nenhuma missão selecionada',
            mensagem: 'Selecione ao menos uma missão para adicionar à rotina.',
            variante: 'aviso'
        );
        return;
    }

    $quantidadeCriada = $servicoMissoes->vincularMissoesAoUsuario($this->filho, $missoesParaAdicionar);

    $this->dispatch(
        'notificar-toast',
        titulo: 'Playlist Adicionada! 🎵',
        mensagem: "{$quantidadeCriada} missões foram adicionadas para {$this->filho->name}.",
        variante: 'sucesso'
    );
};

?>

<div class="w-full">
    <!-- Header -->
    <x-ui.page-header
        titulo="Novas Missões 🎯"
        :voltar-href="route('dashboard', $filho ? ['filho' => $filho->id] : [])"
        :saldo="$filho?->balance"
        :nome-saldo="$filho?->name"
    />

    @if($precisaSelecionar)
        <!-- Responsável sem filho selecionado -->
        <x-ui.selecionar-filho-aviso />
    @elseif($filho)
        <!-- Criação avulsa de missão (Pais) -->
        @if(auth()->check() && in_array(auth()->user()->role->value, ['P', 'M']))
            <section class="px-4 mt-4 mb-4">
                <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-xl">
                    <div class="card-body p-5 gap-3">
                        <h3 class="text-lg font-bold text-purple-300">Nova missão para {{ $filho->name }}</h3>
                        <p class="text-sm text-slate-300">
                            Adicione uma nova tarefa rápida para notificar imediatamente as crianças com aviso em texto e sinal sonoro!
                        </p>
                        <form wire:submit.prevent="adicionarTarefaRapida" class="flex flex-col gap-3">
                            <label for="descricao-nova-tarefa" class="sr-only">Descrição da missão</label>
                            <input
                                id="descricao-nova-tarefa"
                                type="text"
                                wire:model="descricaoNovaTarefa"
                                placeholder="Ex: Escovar os dentes"
                                class="input input-bordered w-full bg-base-100/80 border-white/15 text-base-content placeholder:text-slate-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                required
                            >
                            <label for="moedas-nova-tarefa" class="sr-only">Quantas moedas a missão vale</label>
                            <input
                                id="moedas-nova-tarefa"
                                type="number"
                                wire:model="moedasNovaTarefa"
                                placeholder="Quantas moedas vale? Ex: 10"
                                class="input input-bordered w-full bg-base-100/80 border-white/15 text-base-content placeholder:text-slate-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                required
                            >
                            <label for="dia-nova-tarefa" class="sr-only">Dia específico da missão</label>
                            <select
                                id="dia-nova-tarefa"
                                wire:model="diaNovaTarefa"
                                class="select select-bordered w-full bg-base-100/80 border-white/15 text-base-content focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                            >
                                <option value="">Um dia específico?</option>
                                <option value="Segunda">Segunda</option>
                                <option value="Terça">Terça</option>
                                <option value="Quarta">Quarta</option>
                                <option value="Quinta">Quinta</option>
                                <option value="Sexta">Sexta</option>
                                <option value="Sábado">Sábado</option>
                                <option value="Domingo">Domingo</option>
                            </select>
                            <button
                                type="submit"
                                class="btn btn-secondary btn-block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                            >
                                Salvar
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        @endif

        <!-- Playlists de Missões Sugeridas (conteúdo da página) -->
        <section class="px-4 mb-4" aria-labelledby="tituloPlaylists">
            @php
                $playlistAtiva = PlaylistMissao::tryFrom($playlistSelecionada) ?? PlaylistMissao::EXPLORADORES_ROTINA;
                $todasPlaylists = PlaylistMissao::cases();
                $idadeFilho = $filho?->obterIdade();
                $basesTerapeuticas = PlaylistMissao::basesTerapeuticas();
            @endphp

            <div class="card bg-base-200/75 backdrop-blur-md border-2 border-purple-500/80 shadow-xl">
                <div class="card-body p-5 gap-4">
                    <!-- Cabeçalho -->
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl leading-none" aria-hidden="true">🎧</span>
                            <h3 id="tituloPlaylists" class="text-xl font-extrabold text-purple-300">Playlists de Missões</h3>
                        </div>
                        <p class="text-xs text-slate-300">
                            @if($filho && in_array($filho->role->value, ['S', 'D']))
                                Sugestões para <strong class="text-base-content">{{ $filho->name }}</strong>
                                @if($idadeFilho !== null) ({{ $idadeFilho }} anos) @endif
                            @else
                                Toque em uma playlist para ver e selecionar as tarefas:
                            @endif
                        </p>
                    </div>

                    <!-- Destaque das Bases Terapêuticas e de Desenvolvimento -->
                    <div class="card bg-purple-950/35 border border-purple-400/35">
                        <div class="card-body p-3.5 gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-lg leading-none" aria-hidden="true">🌱</span>
                                <h4 class="text-sm font-bold text-purple-200">
                                    Fundamentação Terapêutica & Desenvolvimento
                                </h4>
                            </div>
                            <p class="text-xs text-slate-200 leading-relaxed">
                                As atividades e faixas etárias são fundamentadas em referenciais clínicos e pedagógicos de desenvolvimento infantil e autonomia:
                            </p>
                            <div class="grid grid-cols-2 gap-1.5 mt-1">
                                @foreach($basesTerapeuticas as $base)
                                    <div class="bg-base-100/60 border border-purple-400/25 rounded-lg p-2">
                                        <strong class="block text-xs text-purple-300">{{ $base['sigla'] }}</strong>
                                        <span class="block text-[11px] text-slate-300 leading-snug">{{ $base['descricao'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Lista de Playlists em Accordion Expansível -->
                    <div class="flex flex-col gap-2.5">
                        @foreach($todasPlaylists as $pl)
                            @php
                                $estaExpandida = $playlistSelecionada === $pl->value;
                                $missoesDaPlaylist = $pl->missoes();
                                $totalMissoes = count($missoesDaPlaylist);

                                $selecionadasDestaPlaylist = 0;
                                foreach(range(0, $totalMissoes - 1) as $idx) {
                                    if (in_array("{$pl->value}_{$idx}", $missoesSugeridasSelecionadas)) {
                                        $selecionadasDestaPlaylist++;
                                    }
                                }
                                $todasDestaMarcadas = $selecionadasDestaPlaylist === $totalMissoes;
                            @endphp

                            <div class="card border transition-colors {{ $estaExpandida ? 'bg-purple-950/25 border-purple-400' : 'bg-base-100/45 border-white/10' }}">
                                <!-- Cabeçalho Clicável da Playlist -->
                                <button
                                    type="button"
                                    wire:click="alternarExpansaoPlaylist('{{ $pl->value }}')"
                                    aria-expanded="{{ $estaExpandida ? 'true' : 'false' }}"
                                    aria-label="{{ $estaExpandida ? 'Recolher' : 'Expandir' }} a playlist {{ $pl->titulo() }}"
                                    class="w-full text-left px-3.5 py-3 flex justify-between items-center gap-2.5 cursor-pointer rounded-box focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                >
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <span class="text-xl shrink-0" aria-hidden="true">{{ $pl->icone() }}</span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold {{ $estaExpandida ? 'text-purple-200' : 'text-base-content' }}">
                                                {{ $pl->titulo() }}
                                            </span>
                                            <span class="flex flex-wrap items-center gap-1.5 mt-1">
                                                <span class="badge badge-ghost badge-xs text-slate-300">
                                                    {{ $pl->faixaEtaria() }}
                                                </span>
                                                <span class="badge badge-ghost badge-xs text-slate-300">
                                                    {{ $totalMissoes }} tarefas
                                                </span>
                                                @if($selecionadasDestaPlaylist > 0)
                                                    <span class="badge badge-secondary badge-xs font-semibold">
                                                        {{ $selecionadasDestaPlaylist }} marcadas
                                                    </span>
                                                @endif
                                            </span>
                                        </span>
                                    </span>

                                    <x-heroicon-o-chevron-down
                                        class="size-4 text-slate-300 shrink-0 transition-transform duration-200 {{ $estaExpandida ? 'rotate-180' : '' }}"
                                        aria-hidden="true"
                                    />
                                </button>

                                <!-- Tarefas da Playlist (Expandidas Abaixo Dela) -->
                                @if($estaExpandida)
                                    <div class="px-3.5 pb-3.5 pt-3 border-t border-white/10 space-y-2.5">
                                        <div class="flex justify-between items-start gap-2">
                                            <p class="text-xs text-slate-300 leading-snug">
                                                {{ $pl->descricao() }}
                                            </p>
                                            <button
                                                type="button"
                                                wire:click="alternarTodasMissoesDaPlaylist('{{ $pl->value }}')"
                                                class="btn btn-ghost btn-xs text-purple-200 hover:bg-purple-500/20 shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                                aria-label="{{ $todasDestaMarcadas ? 'Desmarcar todas as tarefas desta playlist' : 'Marcar todas as tarefas desta playlist' }}"
                                            >
                                                {{ $todasDestaMarcadas ? 'Desmarcar' : 'Marcar todas' }}
                                            </button>
                                        </div>

                                        <!-- Base Terapêutica Específica da Playlist -->
                                        <div class="alert bg-purple-950/40 border-l-4 border-l-purple-400 border-y-0 border-r-0 rounded-lg py-2 px-3 text-xs text-slate-200 block">
                                            <strong class="text-purple-300">Base Terapêutica:</strong> {{ $pl->baseTerapeutica() }}
                                        </div>

                                        <!-- Lista de Tarefas Inline -->
                                        <div class="flex flex-col gap-2">
                                            @foreach($missoesDaPlaylist as $indice => $missao)
                                                @php
                                                    $chave = "{$pl->value}_{$indice}";
                                                    $marcada = in_array($chave, $missoesSugeridasSelecionadas);
                                                    $idCheckbox = "missao-{$pl->value}-{$indice}";
                                                @endphp
                                                <label
                                                    for="{{ $idCheckbox }}"
                                                    class="flex justify-between items-center gap-2.5 rounded-xl px-3 py-2.5 border cursor-pointer transition-colors {{ $marcada ? 'bg-purple-950/40 border-purple-400' : 'bg-base-100/40 border-white/10 hover:bg-base-100/60' }}"
                                                >
                                                    <span class="flex items-center gap-2.5 min-w-0">
                                                        <input
                                                            type="checkbox"
                                                            id="{{ $idCheckbox }}"
                                                            wire:click="alternarSelecaoMissao('{{ $chave }}')"
                                                            {{ $marcada ? 'checked' : '' }}
                                                            class="checkbox checkbox-secondary checkbox-sm shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                                                        />
                                                        <span class="text-sm font-medium {{ $marcada ? 'text-base-content' : 'text-slate-300' }}">
                                                            {{ $missao['descricao'] }}
                                                        </span>
                                                    </span>
                                                    <span class="flex items-center gap-1.5 shrink-0">
                                                        @if(!empty($missao['dia']))
                                                            <span class="badge badge-ghost badge-xs text-slate-300">
                                                                <span aria-hidden="true">📅</span> {{ $missao['dia'] }}
                                                            </span>
                                                        @endif
                                                        <span class="badge badge-sm bg-indigo-950/80 text-indigo-200 border-indigo-500/40 font-semibold">
                                                            <span aria-hidden="true">🪙</span> +{{ $missao['moedas'] }}
                                                        </span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Rodapé com Ação -->
                    <div class="border-t border-white/10 pt-3">
                        <button
                            type="button"
                            wire:click="adicionarMissoesSugeridas"
                            class="btn btn-secondary btn-block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-300"
                            aria-label="Adicionar as missões selecionadas à rotina"
                            {{ count($missoesSugeridasSelecionadas) === 0 ? 'disabled' : '' }}
                        >
                            ➕ Adicionar à Rotina ({{ count($missoesSugeridasSelecionadas) }})
                        </button>
                    </div>
                </div>
            </div>
        </section>
    @endif
</div>
