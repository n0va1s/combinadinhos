<div
    x-data="{
        notificacoes: [],
        temporizadores: {},
        contadorSequencial: 0,
        normalizarVariante(varianteInformada) {
            const mapaVariantes = {
                sucesso: 'sucesso',
                success: 'sucesso',
                erro: 'erro',
                danger: 'erro',
                error: 'erro',
                aviso: 'aviso',
                warning: 'aviso',
                info: 'info',
            };
            return mapaVariantes[(varianteInformada || 'info').toLowerCase()] || 'info';
        },
        classeAlerta(variante) {
            const mapaClasses = {
                sucesso: 'alert-success border-emerald-300/60',
                erro: 'alert-error border-red-300/60',
                aviso: 'alert-warning border-amber-300/60',
                info: 'alert-info border-blue-300/60',
            };
            return mapaClasses[variante] || mapaClasses.info;
        },
        adicionarNotificacao(detalhes) {
            const dadosEvento = Array.isArray(detalhes) ? detalhes[0] : detalhes;
            if (!dadosEvento) {
                return;
            }

            const varianteNormalizada = this.normalizarVariante(dadosEvento.variante || dadosEvento.variant);
            const tituloNotificacao = dadosEvento.titulo || dadosEvento.heading || '';
            const mensagemNotificacao = dadosEvento.mensagem || dadosEvento.text || '';
            const duracaoMs = typeof dadosEvento.duracao === 'number' ? dadosEvento.duracao : 5000;
            const ehUrgente = varianteNormalizada === 'erro' || varianteNormalizada === 'aviso';

            this.contadorSequencial += 1;
            const identificadorUnico = Date.now() + '-' + this.contadorSequencial;

            const novaNotificacao = {
                id: identificadorUnico,
                titulo: tituloNotificacao,
                mensagem: mensagemNotificacao,
                variante: varianteNormalizada,
                ehUrgente: ehUrgente,
            };

            this.notificacoes.push(novaNotificacao);

            if (duracaoMs > 0) {
                this.temporizadores[identificadorUnico] = setTimeout(() => {
                    this.removerNotificacao(identificadorUnico);
                }, duracaoMs);
            }
        },
        removerNotificacao(identificadorUnico) {
            if (this.temporizadores[identificadorUnico]) {
                clearTimeout(this.temporizadores[identificadorUnico]);
                delete this.temporizadores[identificadorUnico];
            }
            this.notificacoes = this.notificacoes.filter((item) => item.id !== identificadorUnico);
        },
    }"
    x-on:notificar-toast.window="adicionarNotificacao($event.detail)"
    class="toast toast-top toast-center z-50 w-full max-w-md px-4 gap-3 pointer-events-none"
    aria-label="{{ __('Notificações do sistema') }}"
>
    <template x-for="notificacao in notificacoes" :key="notificacao.id">
        <div
            class="alert shadow-xl border pointer-events-auto flex items-start gap-3 text-white"
            :class="classeAlerta(notificacao.variante)"
            :role="notificacao.ehUrgente ? 'alert' : 'status'"
            :aria-live="notificacao.ehUrgente ? 'assertive' : 'polite'"
            aria-atomic="true"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 -translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-4"
        >
            <div class="shrink-0 mt-0.5" aria-hidden="true">
                <template x-if="notificacao.variante === 'sucesso'">
                    <x-heroicon-o-check-circle class="size-6 text-white" />
                </template>
                <template x-if="notificacao.variante === 'erro'">
                    <x-heroicon-o-x-circle class="size-6 text-white" />
                </template>
                <template x-if="notificacao.variante === 'aviso'">
                    <x-heroicon-o-exclamation-triangle class="size-6 text-white" />
                </template>
                <template x-if="notificacao.variante === 'info'">
                    <x-heroicon-o-information-circle class="size-6 text-white" />
                </template>
            </div>

            <div class="flex-1 min-w-0 text-left">
                <p x-show="notificacao.titulo" x-text="notificacao.titulo" class="font-bold text-sm leading-snug text-white"></p>
                <p x-show="notificacao.mensagem" x-text="notificacao.mensagem" class="text-sm leading-snug text-white/95 mt-0.5"></p>
            </div>

            <button
                type="button"
                x-on:click="removerNotificacao(notificacao.id)"
                class="btn btn-ghost btn-xs btn-square shrink-0 text-white hover:bg-white/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                aria-label="{{ __('Fechar notificação') }}"
            >
                <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
            </button>
        </div>
    </template>
</div>
