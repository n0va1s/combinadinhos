# Diretrizes de Desenvolvimento

Ao desenvolver ou modificar código neste projeto, as seguintes regras e diretrizes devem ser estritamente seguidas:

## Stack Tecnológico e Arquitetura Frontend (Laravel 13)
- **Livewire & Volt:** Na criação de novas páginas e funcionalidades frontend, utilize sempre o **Livewire Volt** (arquitetura single-file para componentes Livewire), mantendo a lógica de UI e a reatividade juntas de forma coesa.
- **TailwindCSS v4 & DaisyUI v5:** Priorize o uso de utilitários do **TailwindCSS v4**, da biblioteca **DaisyUI v5** (tema semântico `combinadinhos-dark`), dos componentes Blade internos `<x-ui.*>` (ex: `<x-ui.toast />`) e dos ícones `blade-heroicons` (`<x-heroicon-o-*>`) para interfaces mobile-first modernas, acessíveis e leves.
- **Remoção do Flux:** Não utilize Livewire Flux (`<flux:...>`, `\Flux::toast` ou diretivas `@flux*`) — o pacote `livewire/flux` foi removido definitivamente do projeto.

## Padrões de Variáveis
- **Idioma:** Todas as variáveis devem ser nomeadas em Português do Brasil (pt-BR).
- **Semântica:** Use nomes semânticos e descritivos para variáveis. O nome deve refletir claramente a finalidade do dado (ex: evite `x` ou `dados`, prefira nomes que expliquem o conteúdo).
- **Formatação:** Utilize o padrão `camelCase` para o nome de todas as variáveis (ex: `quantidadeUsuarios`, `valorTotalPedido`).

## Arquitetura e Regras de Negócio
- **Separação de Responsabilidades (Actions/Services):** Evite colocar regras de negócio complexas, consultas pesadas ao banco de dados ou chamadas de API externas diretamente dentro dos componentes Volt/Livewire. O Volt deve focar na interface e reatividade. Lógicas pesadas devem ser extraídas para classes de serviço (Services) ou Actions.

## Estilização e Design System
- **Uso de DaisyUI v5 e `<x-ui.*>`:** Prefira os componentes semânticos do **DaisyUI v5** (`btn`, `alert`, `toast`, `join`, `tooltip`, etc.) e os componentes Blade internos `<x-ui.*>` antes de criar classes CSS customizadas ou repetir blocos de utilitários Tailwind. Isso mantém a consistência visual do projeto e reduz a duplicação de código.
- **Ícones:** Utilize `blade-heroicons` (`<x-heroicon-o-*>`) com `aria-hidden="true"` quando forem decorativos ou acompanhados de `aria-label` no elemento interativo.

## Textos e Traduções
- **Internacionalização (pt-BR):** Mantenha mensagens de validação, textos de botões e retornos de erro sempre em pt-BR. Se estiver utilizando o pacote de traduções nativo, dê preferência para a função `__()` em mensagens padronizadas.

## Acessibilidade e Mobile First
- **Padrão WCAG AAA & Mobile First:** Todas as interfaces devem ser construídas com foco em **Mobile First** e garantindo conformidade com o nível AAA das Diretrizes de Acessibilidade para Conteúdo Web (WCAG). Isso inclui contraste de cores adequado, suporte completo à navegação por teclado com indicadores de foco visíveis (`focus-visible:outline-*`), rótulos apropriados, atributos ARIA corretos e suporte a leitores de tela em todos os componentes.
