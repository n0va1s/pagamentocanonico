# Migração Flux → DaisyUI v5 (Concluída)

Status: **✅ Migração 100% concluída e pacote `livewire/flux` removido.**

## Configurações aplicadas
| Item | Valor |
|---|---|
| Nome fixo na Top App Bar | **Pagamento Canônico** |
| Paleta | Temas DaisyUI `light` e `dark` baseados na identidade tinta (`#1C2332`) + dourado (`#B08520` / `#E7C46A`), verde (`#2A7D4F`), vermelho (`#C0392B`), azul (`#2563EB`) |
| Prefixo de comandos | `php` / `npm` direto no WSL (`./vendor/bin/sail test` para rodar a suíte com MySQL) |
| Dock (admin/diretor) | Painel · Aprovações · Despesas · Membros · Mais (drawer) |
| Dock (membro) | Painel · Perfil · Aparência · Mais (drawer) |
| Dock (público — welcome) | Início · Recursos · Contato · Painel/Entrar |

## Comparativo do CSS de produção (`npm run build`)
| Momento | Tamanho bruto | Gzip |
|---|---|---|
| Antes (Flux UI) | 452,56 kB | 46,70 kB |
| Fase 2 (Coexistência Flux + DaisyUI v5) | 597,63 kB | 64,48 kB |
| **Final (Tailwind v4 + DaisyUI v5 puro)** | **152,84 kB (-66,2%)** | **24,01 kB (-48,6%)** |

## Fases concluídas
| Fase | Escopo | Status |
|---|---|---|
| 0 | Inventário, governança (`design-system.md`, `laravel-volt-architecture.md`, `README.md`), plano | ✅ |
| 1 | DaisyUI v5 + temas, `head.blade.php` anti-FOUC, biblioteca `<x-ui.*>`, App Shell (`drawer lg:drawer-open`) | ✅ |
| 2 | Piloto: Dashboard (visões Membro e Admin/Diretor + bottom sheet da foto do portão) | ✅ |
| 3 | Auth (7 telas + 3 layouts + `auth-header`, `auth-session-status`, `app-logo`, `<x-ui.otp>`) | ✅ |
| 4 | Settings (coluna única `max-w-2xl`, abas `grid-cols-3`, perfil, segurança, aparência, 2FA, exclusão) | ✅ |
| 5 | Financeiro (aprovações, auditoria, despesas, upload OFX + remoção de `resources/views/ofx/upload.blade.php`) | ✅ |
| 6 | Cadastros (associações, regras de classificação, membros e formulário completo com GPS/foto) | ✅ |
| 7 | Mensagens (index, create com Spintax/prévia, show com progresso e disparo WhatsApp) | ✅ |
| 8 | Público (`welcome.blade.php` com dock mobile + `livewire/welcome-contact.blade.php`) | ✅ |
| Final | Layout unificado em `layouts/app.blade.php`, remoção de `views/flux` e legados, limpeza de `app.css` (sem `.pc-*`) e `head.blade.php`, `composer remove livewire/flux`, auditoria `grep` e build final | ✅ |

## Primitivas internas (`resources/views/components/ui/`)
- `toast.blade.php` — DaisyUI `toast`/`alert` ouvindo `$this->dispatch('toast', ...)` e flash sessions (`success`, `error`, `warning`, `info`, `status`).
- `sheet.blade.php` — `<dialog class="modal modal-bottom sm:modal-middle">` com suporte a `open`, `Esc`, backdrop e indicador mobile.
- `input.blade.php`, `select.blade.php`, `textarea.blade.php` — `fieldset` DaisyUI v5, `min-h-12`, suporte a `name`/`old()` e `wire:model`, erros automáticos com `role="alert"` / `aria-describedby` e toggle `viewable`.
- `otp.blade.php` — código numérico com `x-modelable`, auto-avanço, `Backspace`, setas e colagem.
- `page-header.blade.php` — `<h1>` único com `eyebrow`, `title`, `subtitle`, `icon` e slot `actions`.

## Auditoria final
- `grep -rn -i "flux" resources/ app/ routes/ config/` → **0 referências técnicas** (apenas a palavra portuguesa `fluxo` em comentário de docblock de `app/Services/OfxParserService.php:159`).
- `grep -rn "pc-" resources/views/` → **0 referências**.
- `composer.json` / `composer.lock` / `vendor/` → `livewire/flux` removido; `blade-ui-kit/blade-heroicons` instalado.
- `php artisan view:clear && php artisan view:cache && php artisan view:clear` → **passou**.
- `./vendor/bin/pint --test resources/views/pages resources/views/livewire` → **passou**.
- `npm run build` → **passou** (CSS final 152,84 kB / gzip 24,01 kB).
- Testes automatizados no container Sail:
  ```bash
  ./vendor/bin/sail test
  ```
