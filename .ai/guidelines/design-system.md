# UI Design System — Pagamento Canônico

Stack oficial de frontend: **Tailwind CSS v4 + DaisyUI v5 + Alpine.js (via Livewire) + Blade Heroicons + componentes internos `<x-ui.*>`**.

> [!IMPORTANT]
> O pacote `livewire/flux` está **em descontinuação** neste projeto. É **proibido** criar novas telas ou componentes com `<flux:*>`, `\Flux::toast()`, `$flux.*` ou `@flux*`. Telas legadas são migradas por fases (ver `docs/migracao-flux-daisyui.md`).

## 1. Princípios
- **Mobile-First com ergonomia de app nativo**: o layout é desenhado para 320–390px e expandido via `sm:`, `md:`, `lg:`.
- **WCAG 2.2 AA**: contraste ≥ 4.5:1, touch targets ≥ 48px (`min-h-12`), foco visível, `<h1>` único por página.
- **Tokens semânticos**: use `bg-base-100/200/300`, `border-base-300`, `text-base-content`, `text-base-content/70`, `btn-primary`, `badge-success` etc. **Não** empilhe `dark:*` — os temas `light` e `dark` do DaisyUI já resolvem.
- **Nome do app fixo**: o título na Top App Bar é sempre "Pagamento Canônico" (nunca muda conforme a rota).

## 2. Identidade visual (temas DaisyUI em `resources/css/app.css`)
| Token | Light | Dark | Uso |
|---|---|---|---|
| `primary` | `#1C2332` (tinta) | `#E7C46A` (dourado claro) | Ações principais |
| `secondary` | `#B08520` (dourado) | `#B08520` | Destaques/eyebrows |
| `accent` | `#2563EB` | `#60A5FA` | Links/informativo |
| `base-100` | `#FFFFFF` | `#18181B` | Cards/superfícies |
| `base-200` | `#F7F7F5` | `#111113` | Fundo de página |
| `success` / `error` / `warning` / `info` | `#2A7D4F` / `#C0392B` / `#B45309` / `#2563EB` | variações claras | Estados |

Tipografia: `Inter` (corpo) e `DM Serif Display` (títulos `h1`, classe `font-display`).

## 3. Componentes internos (`resources/views/components/ui/`)
| Componente | Uso |
|---|---|
| `<x-ui.input>` | `label`, `name`, `type`, `hint`, `viewable` (senha), `icon`. Funciona com `name` + `old()` ou `wire:model`. Erros automáticos com `role="alert"` e `aria-describedby`. |
| `<x-ui.select>` | Mesmo contrato do input; opções via slot (`<option>`) ou `:options="[valor => rótulo]"`. |
| `<x-ui.textarea>` | Mesmo contrato do input. |
| `<x-ui.sheet name="...">` | `<dialog class="modal modal-bottom sm:modal-middle">`: bottom sheet no mobile, modal central no desktop. Abrir: `$dispatch('open-modal', { name: '...' })` (JS) ou `$this->dispatch('open-modal', name: '...')` (PHP). Fecha com `Esc`, backdrop ou `close-modal`. |
| `<x-ui.toast />` | Já incluído no App Shell. Disparo: `$this->dispatch('toast', message: '...', variant: 'success|error|warning|info')` ou `session()->flash('success', '...')`. |
| `<x-ui.page-header>` | Cabeçalho padrão com `title`, `subtitle`, `icon` e slot `actions`. |

Ícones: `<x-heroicon-o-nome class="size-5" />` (outline) ou `<x-heroicon-s-nome />` (solid). Ícones decorativos recebem `aria-hidden="true"` (padrão do Blade Icons não adiciona — adicione).

## 4. Estrutura de página
```blade
<div class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6">
    <x-ui.page-header title="Membros" subtitle="Gerencie os associados." icon="users">
        <x-slot:actions>
            <a href="{{ route('membros.create') }}" wire:navigate class="btn btn-primary min-h-12">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" /> Novo membro
            </a>
        </x-slot:actions>
    </x-ui.page-header>
    ...
</div>
```

## 5. Listas e tabelas
- **Mobile (`< md`)**: liste em cards (`<ul class="space-y-3">` com `card bg-base-100 border border-base-300`).
- **Desktop (`>= md`)**: `<div class="hidden md:block overflow-x-auto"><table class="table">...`.
- Estado vazio sempre explícito; paginação dentro do card, separada por `border-t border-base-300`.
- Zero scroll horizontal da página em 320px (tabelas largas ficam dentro de `overflow-x-auto` próprio).

## 6. Modais
- **Disparados por evento** (`open-modal`): use `<x-ui.sheet>`.
- **Controlados por propriedade Livewire** (`$showX`):
```blade
@if($showX)
    <div class="modal modal-open modal-bottom sm:modal-middle" role="dialog" aria-modal="true"
         aria-labelledby="titulo-x" x-data x-on:keydown.escape.window="$wire.set('showX', false)">
        <div class="modal-box">...</div>
        <button type="button" class="modal-backdrop" wire:click="$set('showX', false)">Fechar</button>
    </div>
@endif
```
Modais obrigatórios (não dispensáveis) omitem `Esc` e backdrop.

## 7. Configurações (Settings)
Coluna única centralizada (`max-w-2xl`) com abas horizontais em largura total (`tabs tabs-box grid grid-cols-3`) acima do card. **Nunca** crie uma segunda sidebar dentro do App Shell.

## 8. App Shell
- `< lg`: Top App Bar (logo + nome fixo, alternador de tema, avatar) **sem hambúrguer** + `dock` inferior (máx. 5 itens, último "Mais" abre o drawer).
- `>= lg`: sidebar fixa (`drawer lg:drawer-open`), `dock` oculto.
- `<main id="main-content" class="pb-24 lg:pb-10">` + skip link.

## 9. Acessibilidade (checklist)
- `aria-label` em todo botão só-ícone; `aria-current="page"` no item de navegação ativo.
- Inputs sempre com `<label>`/`legend` visível ou `aria-label`; tamanho de fonte ≥ 16px no mobile (evita zoom do iOS).
- Respeitar `prefers-reduced-motion` (já tratado globalmente no CSS).
- `forced-colors` preservado para foco e bordas.
