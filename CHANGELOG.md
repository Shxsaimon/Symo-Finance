# Changelog — Symo Finance

Todas as alterações notáveis, melhorias contínuas, polimentos visuais e correções do sistema **Symo Finance** são documentadas neste arquivo.

O formato é baseado no [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/) e este projeto adere ao [Versionamento Semântico (SemVer)](https://semver.org/lang/pt-BR/).

---

## Categorias de Alterações

- **Adicionado:** para novas funcionalidades, telas, opções ou capacidades.
- **Modificado:*  * para alterações em funcionalidades ou comportamentos existentes.
- **Descontinuado:** para recursos que serão removidos em versões futuras (aviso prévio).
- **Removido:** para recursos que foram efetivamente removidos do sistema.
- **Corrigido:** para qualquer correção de bug, erro de cálculo, falha visual ou link quebrado.
- **Segurança:** para correções preventivas de vulnerabilidades ou melhorias de isolamento/proteção.

---

## [2.12.0] — 2026-12-17 — Seletor Unificado de Mês/Ano e Gráficos do Dashboard Adaptados ao Mobile e Temas (Fase 21 — Etapa 21.6 · Parte 1)

### Adicionado
- **Seletor Unificado de Mês/Ano com Picker Central (`feedback-components.php`, `public/js/app.js`, `public/css/custom.css`, `dashboard/index.php`, `investments/index.php` e `investments/show.php`):**
  - Substituídos os dois `<select>` separados do cabeçalho do Dashboard pelo componente unificado `< Mês/Ano >` (`.symo-month-nav`) com navegação por setas (incluindo virada de ano automática), botão central clicável e mesma altura, fonte (`1rem`) e largura do botão **Novo Lançamento** via CSS Grid (`repeat(2, 1fr)`);
  - Criado o modal nativo global `#symoMonthPickerDialog` (`<dialog closedby="any">` com fallback de light-dismiss, suporte a teclado e atalho rápido **Mês atual**) com grade `4×3` dos meses (`Jan`–`Dez`) e alternador de ano (`2000`–`2100`), estilizado nos temas claro e escuro grafite neutro;
  - Aplicado o mesmo picker central clicável também nos seletores de período de **Investimentos** (`/investimentos` e `/investimentos/{id}`), preservando os filtros ativos na URL.
- **Paginação Mobile de 3 Meses e Suporte a Swipe no Gráfico de Evolução Financeira (`app/Views/dashboard/index.php` e `public/css/custom.css`):**
  - No mobile (`< 768px`), o gráfico *Evolução Financeira (Últimos 6 Meses)* passa a exibir **3 meses por vez** em largura confortável (iniciando pelos 3 meses mais recentes), com controles discretos `<` / `>`, indicador de intervalo/páginas, suporte a **arraste/swipe horizontal** no canvas sem interferir na rolagem vertical da página e proporção ajustada das colunas (`borderRadius: 4` no mobile vs. `6` no desktop);
  - Mantida a visualização integral de 6 meses no desktop (`>= 768px`), com transição automática ao redimensionar, escala Y proporcional ao semestre e rótulos compactos (`k`/`M`) no eixo Y mobile.

### Modificado
- **Tooltips e Harmonização de Cores do Chart.js nos Modos Claro e Escuro (`app/Views/dashboard/index.php`):**
  - Tooltips de ambos os gráficos (*Evolução Financeira* e *Despesas por Categoria*) estilizados conforme o Design System do Symo nos dois temas, exibindo também o **Balanço do mês** no rodapé do tooltip de barras e **valor + percentual** no Donut com `hoverOffset` suave;
  - Eliminado o halo branco pixelado nos indicadores de cor dos tooltips (`multiKeyBackground: 'transparent'`) com cálculo de **contraste WCAG adaptativo** (borda limpa de `1px` aplicada automaticamente apenas quando a cor da categoria tiver baixo contraste em relação ao fundo do tema ativo);
  - Atualização ao vivo de ambos os gráficos (Barras e Donut) ao alternar o tema via evento `symo:themechange`.

### Corrigido
- **Corte de setas do seletor de Mês/Ano no mobile (`public/css/custom.css`, `investments/index.php`, `investments/show.php` e `dashboard/index.php`):**
  - Corrigido o transbordamento horizontal que escondia a seta direita do `.symo-month-nav` em telas pequenas de smartphone, adotando quebra flexível segura, rótulo compacto no mobile (`Jan/2026`–`Dez/2026`) nos cards de Investimentos e barra em largura total com alvos de toque de `44px` no Dashboard mobile.

---

## [2.11.1] — 2026-12-15 — Tabelas Modernas, Mobile em Cards Compactos Empilhados e Empty States com CTAs (Fase 21 — Etapa 21.5 · Parte 2)

### Adicionado
- **Visualização Mobile em Cards Compactos Empilhados (`public/css/custom.css` + 14 views com tabelas):**
  - Eliminada a rolagem horizontal em **100% das 23 tabelas** da aplicação em telas pequenas (`< 768px`), sem duplicação de markup HTML/PHP:
  - **Modo Feed / Extrato Bancário Compacto (`.symo-mobile-feed`):** aplicado em `transactions`, `dashboard` (*Compromissos Pendentes*), `accounts`, `categories` (Despesas e Receitas), `payment-methods`, `transfers`, `investments`, `investments/show`, `credit-cards/show`, `credit-cards/invoice` e `reports` (Visão Sintética e Extrato Analítico com totalizador adaptado), destacando título/descrição à esquerda, valor/status à direita, metadados limpos no centro e ações no rodapé;
  - **Modo Card Estruturado (`.symo-mobile-cards`):** aplicado nas listagens administrativas (`trash` nas 5 abas, `users`, `audit`, `feedback` e `system` em Migrations e Histórico de Atualizações), com cabeçalho destacado, rótulos discretos por campo (`data-label`) e ocultação automática da faixa de ações quando vazia.
- **Componente Global de Empty States Ilustrados com CTAs (`.symo-empty-state` em `public/css/custom.css` + 15 views):**
  - Novo padrão visual com medalhão temático em camadas suaves (variantes padrão violeta Symo, positiva verde esmeralda `.symo-empty-state-success` para *"Tudo em dia!"* no Dashboard e neutra grafite `.symo-empty-state-neutral` para módulos administrativos), título, texto orientativo e botões de ação direta (CTA de criação ou atalho **Limpar filtros** quando há filtro ativo) em todas as listagens e widgets.

### Modificado
- **Refinamento Visual das Tabelas Desktop e Badges Semânticos (`public/css/custom.css` + views):**
  - Unificação tipográfica e de espaçamento nas tabelas desktop (`.symo-table` / `.table-finance`): cabeçalhos limpos em caixa alta leve, linhas respiradas com divisórias sutis de `1px`, hover grafite neutro no modo escuro e remoção da borda inferior da última linha;
  - Badges de status padronizados em formato pílula suave com contraste AA calibrado nos modos claro e escuro (corrigindo especialmente o contraste de estados *Pendente / Aberta* e *Fechada / Cartão*).

---

## [2.11.0] — 2026-12-15 — Validação Visual Inline em Formulários e Máscaras Monetárias/Datas (Fase 21 — Etapa 21.5 · Parte 1)

### Adicionado
- **Motor Global de Validação Visual Inline (`window.SymoForms` em `public/js/app.js`, `public/css/custom.css`):**
  - Substituição dos balões nativos do navegador por destaque suave (`.symo-is-invalid`) e mensagem explicativa com ícone logo abaixo do campo (`.symo-field-error`) nos temas claro e escuro;
  - Validação não intrusiva pós-interação (`blur` após edição e `submit`, limpando automaticamente no `input`/`change`), com foco automático no primeiro erro, reset ao fechar modais Bootstrap (`hidden.bs.modal`), sincronização acessível (`aria-invalid` e `aria-describedby`) e integração direta com a trava anti-duplo clique da Etapa 21.4;
  - Mensagens claras em português do Brasil para campos obrigatórios, e-mail rigoroso, tamanhos mínimos/máximos, intervalos numéricos, padrões de senha/código OTP, correspondência de senhas (`data-match`), valores distintos (`data-not-equal`), intervalos de data (`data-date-min-ref`) e limites de upload (`data-max-file-size`).
- **Campos de Data Mascarados `DD/MM/AAAA` com Botão de Calendário Nativo (`.symo-date-field` em `public/js/app.js`, `public/css/custom.css`):**
  - Aprimoramento progressivo automático de todos os `<input type="date">` da aplicação para exibição/digitação fluida em `DD/MM/AAAA` (incluindo atalho de zero à esquerda com `/`, colagem ISO e validação real de calendário/ano bissexto) somado a botão de calendário nativo (`showPicker()`), mantendo sincronização bidirecional transparente e envio no padrão `YYYY-MM-DD` esperado pelo backend e pelo carregamento dinâmico de faturas.

### Modificado
- **Máscara Monetária Aprimorada (`.money-mask` em `public/js/app.js`):** Adicionado `inputmode="numeric"` para teclado numérico mobile, colagem inteligente de valores (`1500`, `1500.50`, `R$ 1.500,50`), validação de valor positivo (`> R$ 0,00`) nos campos obrigatórios (com suporte explícito a `R$ 0,00` via `data-money-allow-zero="1"` em saldos iniciais e atualização de valor de investimento) e suporte opcional a valores negativos (`data-money-allow-negative="1"`) aplicado na edição de ajustes de investimento (`investments/show.php`).
- **Integração de Regras Contextuais nas Views (`transfers`, `users/profile`, `users`, `reports`, `auth/*`, `accounts`, `investments`, `transactions`, `dashboard`, `layouts/navbar`):**
  - Transferências passam a validar contas distintas e saldo insuficiente com mensagem inline sob os campos correspondentes (substituindo o alerta em toast);
  - Perfil (`/perfil`) valida troca condicional de senha (exigindo senha atual, complexidade e confirmação apenas quando algum campo de senha é preenchido) e limite de 2 MB no avatar;
  - Cadastro, redefinição de senha e verificação de e-mail passam a exibir validação inline de complexidade, confirmação de senha e código de 6 dígitos com `autocomplete` semântico;
  - Relatórios validam intervalo de datas (`data_fim >= data_inicio`) no período personalizado e o modal de Feedback valida inline o limite de 5 imagens / 2 MB cada.

---

## [2.10.0] — 2026-12-14 — Modais de Confirmação, Toasts Flutuantes, Anti-Duplo Clique e Botões de Ação Padronizados (Fase 21 — Etapa 21.4)

### Adicionado
- **Modal Nativo Global de Confirmação (`feedback-components.php`, `public/js/app.js`, `public/css/custom.css`):** Novo componente `<dialog id="symoConfirmDialog">` (`window.SymoConfirm` + suporte declarativo via `data-symo-confirm`) no Top Layer com variantes semânticas (`danger`, `warning`, `primary`), foco inicial no botão seguro (**Cancelar**), suporte a `Esc`, clique fora (`closedby="any"` + fallback), contenção de scroll e animações suaves nos dois temas.
- **Sistema Global de Toasts Flutuantes (`FlashHelper`, `feedback-components.php`, `public/js/app.js`, `public/css/custom.css`):** Contêiner no **topo centralizado** (`#symoToastRegion` em Top Layer com `popover="manual"` e fallback fixo) disponível em **todas as telas** (incluindo Login, Cadastro e Recuperação de Senha), com ícones por severidade (`success`, `error`, `warning`, `info`), botão fechar acessível, barra de progresso de auto-fechamento que pausa ao passar o mouse ou focar, e anúncio para leitores de tela (`ariaNotify()` + fallback `aria-live`).
- **Proteção Global Anti-Duplo Clique e Spinner de Loading (`public/js/app.js`, `public/css/custom.css`):** Interceptação global de formulários `POST` desabilitando reenvios duplicados, preservando nome/valor do botão acionado, exibindo spinner inline no botão durante o processamento e restaurando o estado automaticamente em navegação pelo histórico (`pageshow`).
- **Família Padronizada de Botões de Ação em Tabelas (`public/css/custom.css`):** Novas classes `.symo-action-group`, `.symo-action-btn` (`.symo-action-view`, `.symo-action-edit`, `.symo-action-neutral`, `.symo-action-success`, `.symo-action-danger`, `.symo-action-primary`) e `.btn-symo-danger` em grupo unido (`36px`, cantos arredondados perfeitos apenas nas extremidades externas mesmo envolvendo `<form>`), com paleta tonal refinada nos modos claro e escuro que aprofunda suavemente no hover.

### Modificado
- **Eliminação de 100% dos `confirm()` e `alert()` nativos do navegador:** Substituídas todas as 29 chamadas `confirm()` e 7 chamadas `alert()` nas views (`accounts`, `audit`, `categories`, `credit-cards`, `investments/show`, `payment-methods`, `system`, `transactions`, `transfers`, `trash` e `users`) pelo novo `SymoConfirm` e `SymoToast`.
- **Padronização de ações em tabelas e modais:** Substituídos todos os `.btn-group` legados pelo grupo unido refinado `.symo-action-group` com paleta semântica em `accounts`, `audit`, `categories`, `credit-cards`, `credit-cards/show`, `dashboard`, `feedback`, `investments/show`, `payment-methods`, `transactions`, `transfers`, `trash` e `users`, e unificados todos os modais Bootstrap com o mesmo backdrop desfocado (`blur(2px)`), altura uniforme de botões (`42px`) e botão **Cancelar / Fechar** idêntico ao modal de confirmação nos modos claro e escuro.

---

## [2.9.0] — 2026-12-09 — Sidebar Colapsável no Desktop e Harmonização do Layout Mestre (Fase 21 — Etapa 21.3)

### Adicionado
- **Sidebar Desktop Colapsável (`sidebar.php`, `main.php`, `public/css/custom.css`, `public/js/app.js`):**
  - Botão circular discreto fixado na borda direita superior da sidebar (ao lado do logotipo) para alternar entre o modo expandido (`280px`) e o modo compacto de ícones (`72px`) com transição suave sem quebra de linha;
  - Troca automática de `logo-white.svg` para o símbolo isolado `icon-white.svg` quando recolhida, com os títulos de seção convertidos em divisores sutis e tooltips laterais do Bootstrap ativados dinamicamente apenas no modo recolhido;
  - Persistência da preferência no navegador (`localStorage`, chave `symo_sidebar_collapsed`) com aplicação imediata no `<head>` antes da pintura inicial (anti-pulo) e sincronização entre abas abertas (`storage`).

### Modificado
- **Harmonização da Navbar e Offcanvas Mobile (`navbar.php`, `main.php`, `public/css/custom.css`):** Alinhada a altura do cabeçalho da sidebar e do offcanvas mobile (`70px`) à barra superior, unificada a detecção de rota ativa de `/faturas` no menu mobile e ajustado o contraste do botão hambúrguer, link "Versão BETA" e borda do indicador de notificações no modo escuro.

---

## [2.8.1] — 2026-12-09 — Correção de Contraste nas Telas de Autenticação no Modo Escuro

### Corrigido
- **Campos, botão Google e links das telas de autenticação no modo escuro (`auth.php`, `login.php`, `register.php`, `forgot-password.php`, `reset-password.php`, `verify-email.php`):** Substituídos estilos inline fixos (`#ffffff`) pelas classes tematizadas `.auth-input`, `.auth-btn-google`, `.auth-btn-primary`, `.auth-link` e `.auth-toggle-pass`, garantindo inputs em grafite escuro legíveis, botão **"Continuar com o Google"** / **"Cadastrar com o Google"** com alto contraste e links roxos em tom acessível (`--symo-primary-text`) no modo escuro.

---

## [2.8.0] — 2026-12-09 — Suporte a Tema Claro, Escuro e Automático (Fase 21 — Etapa 21.2)

### Adicionado
- **Fundação de Tema Escuro (`public/css/custom.css`, `docs/DESIGN.md`):** Novos Design Tokens em `[data-bs-theme="dark"]` integrados ao Bootstrap 5.3 e `color-scheme: light dark` (superfícies grafite `#121216`/`#18181B`, contraste AA com `--symo-primary-text: #A78BFA`, harmonização de cards, tabelas, formulários, modais, dropdowns, scrollbars e preservação da sidebar roxa).
- **Persistência por Usuário e Endpoint Assíncrono (`Setting`, `SettingsController`, `DefaultDataHelper`, `index.php`):** Nova preferência `tema` (`claro`, `escuro` ou `sistema` como padrão) em `configuracoes_usuario` e rota `POST /configuracoes/tema` protegida por autenticação e CSRF para alternância instantânea sem recarregar a página.
- **Seletor de Tema em 3 Pontos Estratégicos (`navbar.php`, `settings/index.php`, `auth.php`):**
  - Seletor compacto (**Claro / Escuro / Auto**) no menu suspenso do perfil na barra superior;
  - Seletor formal em cartões selecionáveis em `/configuracoes` exibindo dinamicamente o estado atual do sistema operacional no modo Automático;
  - Botão discreto sol/lua no canto superior direito das telas de login/cadastro (`auth.php`) que salva a escolha no navegador e, ao autenticar (login local, Google OAuth ou cadastro), sobrescreve automaticamente a preferência do usuário no banco mantendo o tema escolhido no login.
- **Prevenção de *Flash* (Anti-FOUC) e Telas de Erro Tematizadas (`main.php`, `auth.php`, `403.php`, `404.php`, `500.php`, `503.php`, `public/js/app.js`):** Script inline no `<head>` aplicando o tema antes da pintura inicial, reação em tempo real a `prefers-color-scheme` e sincronização entre abas (`storage`), com alternância automática entre `logo.svg` e `logo-dark.svg` em autenticação e páginas de erro.

### Modificado
- **Refinamento visual de contraste, tabelas, gráficos e ações (`public/css/custom.css`, `app/Views/dashboard/index.php`, `app/Views/reports/index.php`):**
  - Neutralizada a paleta de textos secundários e rótulos (`--symo-outline`, `--symo-on-surface-variant`, `--bs-secondary-color`) para cinza limpo mais legível no modo escuro (`#B4B4BD` / `#D4D4D8`), removendo o subtom rosado;
  - Adaptados os gráficos do Dashboard ao tema ativo: grade sutil em *Evolução Financeira* (com atualização ao vivo ao alternar o tema) e remoção da borda branca no gráfico de rosca (*Despesas por Categoria*);
  - Suavizada a linha divisória entre cabeçalho (`thead`) e corpo (`tbody`) das tabelas para `1px` fino em ambos os temas;
  - Unificada a cor do botão **Nova Receita** (`.btn-symo-revenue`) com **Nova Despesa** (`.btn-symo-primary`) em ambos os temas;
  - Invertida a hierarquia de cores das caixas de ícone de **Receitas**, **Despesas** e **Balanço Líquido** no Dashboard e em Relatórios no modo escuro (fundo escuro translúcido + ícone claro).

---

## [2.7.1] — 2026-12-08 — Refinamento do Logotipo e Ícone (Pontas Suavizadas e Wordmark Customizado 01B)

### Modificado
- **Refinamento do símbolo Seda Entrelaçada (`public/img/*.svg`):** Ajustadas as 4 pontas das fitas em `logo.svg`, `logo-dark.svg`, `logo-white.svg`, `favicon.svg`, `icon.svg` e `icon-white.svg` para um arredondamento suavemente contido (preservando as curvas principais 100% circulares e a margem interna uniforme), harmonizando o símbolo com a tipografia do wordmark.
- **Novo wordmark customizado `Symo` (`logo.svg`, `logo-dark.svg`, `logo-white.svg`):** Substituída a tipografia `Inter` pelo wordmark customizado combinando **Red Hat Display Bold** com cantos suavemente arredondados (`S`, `m`, `o`) e o **`y` reto da Rubik Bold**, com os glifos `.woff2` embutidos em Base64 diretamente nos SVGs (`viewBox="0 0 226 68"`) para renderização fiel e offline sem dependência externa.
- **Documentação de Design (`docs/DESIGN.md`, `docs/STATUS.md`):** Atualizada a especificação oficial da marca, dos arquivos vetoriais e da tipografia do wordmark.

---

## [2.7.0] — 2026-12-08 — Nova Identidade Visual (Seda Entrelaçada), Limpeza de Legado Corporativo e Títulos Limpos (Fase 21 — Etapa 21.1)

### Adicionado
- **Nova família vetorial de marca em `public/img/`:** Substituição do logotipo e favicon legados pela nova identidade **Seda Entrelaçada** desenhada no Figma, incluindo variantes dedicadas:
  - `logo.svg` (fundo claro: símbolo gradiente `#A78BFA`/`#6F02FF`/`#793CFE` + wordmark `#18181B`);
  - `logo-dark.svg` (fundo escuro: símbolo gradiente + wordmark `#FAFAFA`, pronta para o Tema Escuro da Etapa 21.2);
  - `logo-white.svg` (monocromática branca para a barra lateral desktop e offcanvas mobile);
  - `favicon.svg` (ícone de aplicativo em squircle roxo com símbolo branco);
  - `icon.svg` e `icon-white.svg` (símbolo isolado para usos reduzidos e sidebar colapsada da Etapa 21.3).
- **Cache-busting de ativos de marca e identidade nas telas de erro:** Adicionada versão por `filemtime` nas referências de logotipo e favicon em todos os layouts (`main.php`, `sidebar.php`, `auth.php`) e inclusão do novo `logo.svg` e `favicon.svg` em todas as telas de erro (`403.php`, `404.php`, `500.php`, `503.php`).

### Modificado
- **Cabeçalhos internos limpos sem sufixo `" — Symo"`:** Removido o sufixo redundante `" — Symo"` do título retornado pelos 17 controllers e exibido na navbar interna (`navbar.php`), mantendo a identificação `- Symo` com hífen clássico na tag `<title>` da aba do navegador (`main.php`, `auth.php` e telas de erro).
- **Tela de autenticação (`auth.php`) e página de atualização (`503.php`):** Removido o bloco roxo artificial ao redor do logotipo na tela de login/cadastro, exibindo o novo `logo.svg` diretamente sobre o fundo claro com leitura limpa.
- **Unificação de `/configuracoes` (`SettingsController`, `settings/index.php`):** A tela de Configurações passa a gerenciar exclusivamente preferências pessoais de exibição em `configuracoes_usuario` para todos os perfis autenticados (inclusive `dev`).

### Removido
- **Configurações corporativas legadas:** Removidos o campo "Nome da Aplicação / Empresa" (`nome_aplicacao`), o card e a rota de upload de logotipo customizado (`POST /configuracoes/upload-logo`), a rota `GET /media/logo` (`BlobController::logo`) e o seed desses parâmetros em `database/seeds/initial_data.php`.

---

## [2.6.2] — 2026-12-04 — Carregamento Assíncrono e Isolamento de Consultas por Aba em `/sistema`

### Modificado
- **Abertura e troca de abas instantâneas em `/sistema` (`SystemController`, `system/index.php`, `index.php`):**
  - Removidas as chamadas bloqueantes à API do GitHub (`getPendingUpdates` e `latestRun`) e consultas de abas inativas durante a renderização inicial do PHP.
  - Adicionados endpoints exclusivos do perfil `dev` (`GET /sistema/pendencias` e `GET /sistema/diagnostico`) com `Cache-Control: private, no-store`.
  - A aba **Histórico de Atualizações** passa a consultar exclusivamente o banco Neon (sem chamadas externas ao GitHub).
  - As abas **Atualizações e Migrations** e **Diagnóstico e Ambiente** abrem imediatamente exibindo spinners e mensagens de carregamento em cada card enquanto aguardam as respostas assíncronas, e os botões **Verificar agora** e **Reexecutar Diagnóstico** atualizam os cards sem recarregar a página.
  - A tabela **Status das Migrations** passa a exibir os registros em ordem **decrescente** por padrão (da mais recente para a mais antiga), com ordenação interativa crescente/decrescente ao clicar nos cabeçalhos das colunas (**Arquivo / Versão**, **Status** e **Lote**).

---

## [2.6.1] — 2026-12-04 — Blindagem do Modo Atualização em Falhas Pós-Migration

### Segurança
- **Prevenção contra Command Injection no workflow (`.github/workflows/system-update.yml`):** Parâmetros `target_sha` e `update_id` passaram a ser repassados exclusivamente via variáveis de ambiente (`env:`) com validação estrita por expressão regular antes de qualquer operação no runner.
- **Remoção da expiração automática de 15 minutos (`SystemGatekeeperHelper`, `SystemUpdate`, `scripts/system-update.php`):** O Modo Atualização não expira mais automaticamente por tempo, encerrando-se exclusivamente quando o novo SHA entra no ar na Vercel ou por desativação manual do perfil `dev` em `/sistema`.
- **Proteção contra falha no Deploy Hook após migration aplicada (`.github/workflows/system-update.yml`, `scripts/system-update.php`):** Caso ocorra erro antes ou durante as migrations (sem alteração no banco), o Modo Atualização é desativado automaticamente. Se uma ou mais migrations já tiverem sido aplicadas e o Deploy Hook falhar, o Modo Atualização é mantido ativo (`--keep-maintenance=1`) protegendo usuários comuns na tela 503 até intervenção do `dev`.

---

## [2.6.0] — 2026-12-04 — Gestão do Sistema (`/sistema`), Histórico de Atualizações, Diagnóstico de Ambiente e Pipeline Seguro de Migrations (Fase 22)

### Adicionado
- **Migration 025 (`025_criar_tabela_atualizacoes_sistema.php`):** Cria a tabela `atualizacoes_sistema` (compatível com PostgreSQL e MySQL legado) para registro consolidado de releases, armazenando versão anterior/alvo, SHA anterior/alvo, status (`solicitada`, `migrando`, `implantando`, `concluida`, `falhou`), commits e migrations do lote em JSON, autor da autorização, ID da execução no GitHub Actions e timestamps.
- **Módulo de Gestão do Sistema (`/sistema`, exclusivo `dev`):**
  - Novos `SystemController`, `SystemUpdate` e view dedicada `app/Views/system/index.php` com item **Sistema** na barra lateral (desktop e mobile) protegido por `AuthHelper::requireDev()`.
  - **Aba Atualizações e Migrations:** Exibe versão em execução (`CHANGELOG.md`), SHA ativo (`VERCEL_GIT_COMMIT_SHA`), comparativo com a branch `main` via API do GitHub (commits pendentes com versão correspondente no `CHANGELOG.md` em paralelo via `curl_multi`), indicador de migrations pendentes na `main`, botão **"Autorizar e Atualizar Sistema"** e painel de logs do GitHub Actions.
  - **Aba Histórico de Atualizações:** Lista o histórico consolidado de releases da tabela `atualizacoes_sistema` com data/hora, versões, SHA alvo, status, autor, contagem de commits/migrations e eventuais mensagens de falha.
  - **Aba Diagnóstico e Ambiente (`SystemDiagnosticsHelper`):** Testes ativos de conectividade e saúde do PostgreSQL/Neon (`SELECT 1`, latência em ms e SSL), proxy autenticado do Vercel Blob (nova ação `health` em `api/blob.js`), API do GitHub e Runtime PHP (versão, SAPI, timezone, limites e extensões essenciais), sem expor segredos ou tokens.
- **Pipeline Seguro de Atualização (`.github/workflows/system-update.yml` e `scripts/system-update.php`):**
  - Workflow exclusivo acionado apenas por autorização do `dev` em `/sistema`, com controle de concorrência (`concurrency`), checkout no SHA exato autorizado, validação de integridade da `main`, ativação do Modo Atualização, execução atômica de `php migrate.php` no Neon e disparo do Deploy Hook da Vercel (`VERCEL_DEPLOY_HOOK_URL`) somente após 100% de sucesso. Em caso de falha, aborta o deploy, desativa o Modo Atualização e registra o erro.
- **Guardião de Contingência e Modo Atualização (`SystemGatekeeperHelper`, `app/Views/errors/503.php`):**
  - Verificação no bootstrap (`index.php`): durante o Modo Atualização ou quando o código contiver migrations à frente do banco, usuários comuns recebem página amigável HTTP 503 (*"O Symo está sendo atualizado. Voltamos em alguns instantes."*, com `Retry-After`), enquanto o perfil `dev` mantém acesso livre e botão de desativação manual de emergência.
  - Na primeira requisição do código novo (SHA alvo em produção), o Modo Atualização é encerrado automaticamente e a atualização é marcada como `concluida`.

### Modificado
- **Desativação do auto-deploy na `main` (`vercel.json`):** Adicionado `git.deploymentEnabled.main = false` para impedir publicações automáticas em push direto na `main`; o deploy de produção passa a ocorrer exclusivamente via Deploy Hook autorizado pelo pipeline seguro.
- **Separação de `/configuracoes` e `/sistema` (`SettingsController`, `settings/index.php`):** Os controles e logs de migrations e GitHub Actions foram transferidos para `/sistema`, deixando `/configuracoes` dedicada às preferências de formatação, paginação e identidade visual, com layout ajustado para largura total (`col-12`).

---

## [2.5.0] — 2026-11-23 — Compartilhamento de Contas Bancárias e Investimentos, Notificações de Convites e Controle de Exibição no Dashboard (Fase 18)

### Adicionado
- **Migration 024 (`024_criar_tabelas_compartilhamento.php`):** Renomeia a coluna `incluir_saldo_atual` da tabela `contas` para `exibir_dashboard`, adiciona a coluna `exibir_dashboard` (`BOOLEAN DEFAULT TRUE`) na tabela `investimentos` e cria as tabelas `compartilhamentos` (vínculo por recurso `conta` ou `investimento`, proprietário, participante, nível de permissão `visualizar`/`proprios`/`total`, status e preferência individual `exibir_dashboard`) e `compartilhamento_periodos` (janelas temporais `[aceito_em, encerrado_em]`), compatíveis com PostgreSQL e MySQL legado.
- **Compartilhamento Seletivo de Contas Bancárias e Investimentos (`Share`, `ShareController`):**
  - Convite por e-mail restrito a usuários ativos do Symo, com validação contra auto-convite e duplicidade.
  - Três níveis de permissão determinados pelo proprietário: **Apenas visualizar (`visualizar`)**, **Lançar e alterar apenas os próprios (`proprios`)** e **Acesso completo aos lançamentos (`total`)**.
  - Modais dedicados de gestão de compartilhamento em `/contas` (`#modalCompartilharConta_{id}`) e em `/investimentos/{id}` (`#modalCompartilharInvestimento`), permitindo ao proprietário convidar, alterar permissões e revogar acessos, e ao participante visualizar o proprietário, seu nível de permissão, alternar **"Exibir no Dashboard"** e sair do compartilhamento.
- **Central de Notificações no Menu do Perfil (`navbar.php`, `MailHelper::sendShareInvite`):**
  - Item **"Notificações"** com ícone de sino (`bi-bell`) integrado dentro do menu suspenso do perfil do usuário (canto superior direito).
  - Indicador visual em bolinha roxa (`var(--symo-primary-brand)`, sem contador numérico) exibido no canto superior direito da foto/avatar e ao lado do ícone de sino quando houver convites pendentes.
  - Modal `#modalNotificacoes` permitindo **Aceitar** ou **Recusar** convites 100% dentro do Symo, acompanhado de envio não bloqueante de e-mail informativo via Resend (`MailHelper::sendShareInvite`).
- **Histórico Multi-Período (`compartilhamento_periodos`):** Participantes enxergam o saldo atual do recurso compartilhado e, nos extratos, gráficos, relatórios e lixeira, visualizam estritamente os lançamentos/movimentações ocorridos dentro das janelas `[aceito_em, encerrado_em]` em que estiveram ativos, preservando períodos anteriores em caso de saída/revogação seguida de reconvite e ocultando o período em que estiveram fora.
- **Trava de Conta Bancária Vinculada em Investimentos Compartilhados:** Ao compartilhar um investimento sem compartilhar a conta bancária vinculada (`conta_id`), o participante visualiza a posição, mas os botões de movimentação/ajuste (aporte, resgate, rendimento, atualização de valor, edição e exclusão) ficam desabilitados (`disabled`) com *tooltip* explicativo no desktop e alerta visível na página (mobile e desktop) até que também possua acesso ativo de lançamento na conta vinculada.
- **Switch "Exibir no Dashboard" para Contas e Investimentos:** Controle padronizado em formato de pílula (`form-switch`) na criação/edição de contas e investimentos (para o proprietário) e no modal de compartilhamento (para o participante). Em investimentos, define se o valor atual da posição compõe a linha `"Investimentos"` no card do Dashboard, mantendo a soma intacta nas telas `/investimentos` e `/contas`.

### Modificado
- **Escopo e padronização de `exibir_dashboard` em Contas Bancárias:** A antiga coluna `incluir_saldo_atual` em `contas` foi renomeada para `exibir_dashboard` (unificando a nomenclatura com `investimentos.exibir_dashboard` e `compartilhamentos.exibir_dashboard`) e agora controla a presença da conta em **todo o Dashboard** (`Saldo Atual`, `Receitas do Mês`, `Despesas do Mês`, `Balanço Líquido`, `Evolução Financeira (6 meses)`, `Despesas por Categoria` e `Compromissos Pendentes (7 dias)`).
- **Categorias Dinâmicas e Identificação de Autoria em Lançamentos e Relatórios:**
  - Ao selecionar uma conta compartilhada nos modais de Receita, Despesa ou Edição, o seletor de categorias carrega dinamicamente as categorias ativas do proprietário da conta selecionada.
  - Em `/transacoes` e `/relatorios`, a coluna Descrição passa a exibir `Por: [Nome do Usuário]` identificando o autor real de cada lançamento, e os filtros de categoria listam as categorias próprias ativas somadas às categorias utilizadas em lançamentos visíveis de contas compartilhadas.
- **Lixeira Compartilhada proporcional à permissão (`Trash`, `trash/index.php`):** Participantes ativos visualizam lançamentos e movimentações de investimento excluídos ocorridos dentro de seus períodos válidos de participação; usuários com permissão `total` podem restaurar e expurgar itens próprios e de terceiros, usuários com `proprios` restauram/expurgam apenas os de sua autoria, e registros de contas/investimentos cujo compartilhamento foi encerrado deixam imediatamente de aparecer na lixeira do ex-participante.
- **Blindagem de Transferências e Cartões de Crédito (`TransferController`, `CreditCardController`):** Seletores e validações utilizam `Account::getOwnedActiveAccounts()`, garantindo que transferências entre contas e débitos de faturas de cartão permaneçam estritamente restritos às contas próprias do titular.

---

## [2.4.1] — 2026-11-20 — Remoção Definitiva do Perfil Legado Operador e Padronização do Badge DEV

### Adicionado
- **Migration 023 (`023_remover_perfil_operador_usuarios.php`):** Atualiza a restrição (`CHECK` no PostgreSQL e `ENUM` no MySQL legado) da coluna `perfil` na tabela `usuarios` para aceitar exclusivamente `'admin'` e `'dev'`, com valor padrão `'admin'`.
- **Classe CSS `.badge-role-dev`:** Nova classe dedicada em `public/css/custom.css` com destaque roxo (`var(--symo-primary-fixed)` / `var(--symo-on-primary-fixed)`) para o selo do perfil técnico `DEV`.

### Modificado
- **Exibição exclusiva do badge `DEV`:** Na barra de navegação superior (`navbar.php`) e no cartão de Meu Perfil (`users/profile.php`), o selo de perfil agora é exibido exclusivamente para usuários com perfil `dev`, ocultando o selo redundante de `ADMIN` para usuários padrão.
- **Seletores de perfil na Gestão de Usuários (`users/index.php`, `UserController.php`, `User.php`):** Substituída a antiga opção `Operador` pelos perfis oficiais `admin` (Administrador padrão) e `dev` (Desenvolvedor).

### Removido
- **Perfil legado `operador`:** Eliminadas todas as referências, métodos (`AuthHelper::isOperador()`), classes CSS (`.badge-role-operador`), avisos de "Modo Consulta (Operador)" nas telas financeiras e menções na documentação ativa (`AGENTS.md`, `docs/FSD.md` e `docs/MANUTENCAO.md`).

---

## [2.4.0] — 2026-11-17 — Autenticação Social Google OAuth 2.0 e E-mails Transacionais (Verificação e Redefinição de Senha)

### Adicionado
- **Verificação de E-mail com Código de 6 Dígitos:** Novos usuários cadastrados por e-mail e senha recebem um código de 6 dígitos com validade de 15 minutos via e-mail transacional (Resend), com tela de validação dedicada (`/verificar-email`), proteção contra força bruta (máximo de 5 tentativas) e reenvio com cooldown de 60 segundos.
- **Povoamento Postergado de Dados Padrão (Otimização do Banco):** A clonagem de dados iniciais (`categorias` e `configuracoes_usuario`) agora ocorre estritamente após a confirmação efetiva do e-mail do usuário, evitando o acúmulo de dados órfãos ou lixo no PostgreSQL em cadastros não ativados ou abandonados.
- **Envio Automático Imediato ao Tentar Login ou Confirmar no Perfil:** Usuários com e-mail pendente que tentem logar ou que cliquem em "Confirmar agora" em `/perfil` recebem automaticamente um novo código de 6 dígitos gerado e despachado na hora para sua caixa de entrada, sem a necessidade de clicar manualmente em reenviar.
- **Indicadores Visuais de Verificação de E-mail:** Inclusão de selos de status de e-mail na tela de Meu Perfil (`/perfil`) e na listagem de usuários do sistema (`/usuarios`), permitindo auditoria visual rápida por parte do usuário e da equipe técnica (`dev`).
- **Recuperação e Redefinição Segura de Senha:** Fluxo completo e funcional de "Esqueci minha senha" (`/esqueci-senha`) disparando e-mail transacional com link criptográfico de uso único e validade de 60 minutos, com tela protegida para cadastro de nova senha (`/redefinir-senha`), validação de força e proteção anti-enumeração de usuários.
- **Helper de E-mails Transacionais (`MailHelper`):** Integração nativa com a API REST do Resend via cURL do PHP, sem dependências externas pesadas, com templates HTML responsivos no padrão visual do Symo e texto plano de fallback.
- **Model `AuthToken` e Migration 022:** Adicionada a coluna `email_verificado_em` na tabela `usuarios` e criada a tabela `tokens_verificacao` com suporte a hashes seguros (SHA-256), contador de tentativas e controle de expiração.
- **Login Social com Google OAuth 2.0 (Fase 14):** Implementação completa da autenticação com contas Google via OAuth 2.0 com suporte a autorização, callback seguro com validação anti-CSRF por `state`, e consulta de perfil no endpoint UserInfo do Google. Contas criadas via Google já nascem com e-mail verificado.
- **Resolução Inteligente de Identidade Google:**
  - *Login Direto:* Acesso instantâneo de contas já vinculadas pelo identificador único e imutável `google_id`, garantindo o acesso contínuo aos dados financeiros mesmo diante de alterações cadastrais externas.
  - *Vínculo de Conta Existente:* Contas locais criadas anteriormente com e-mail/senha são automaticamente vinculadas ao `google_id` mediante a comprovação da titularidade do e-mail verificado pelo Google, preservando todos os dados financeiros.
  - *Novo Autocadastro com Dados Padrão:* Contas criadas a partir do Google nascem com perfil `admin` e recebem a clonagem atômica do template de categorias e preferências pessoais via `DefaultDataHelper`, mantendo o isolamento financeiro total.
- **Helper `GoogleAuthHelper`:** Utilitário nativo em PHP para montagem de URLs de consentimento, troca de authorization code por access token e recuperação de dados de perfil com timeouts e tratamento de falhas.
- **Botão "Continuar com o Google" nas Telas de Autenticação:** Adicionado botão estilizado com o ícone oficial do Google e divisor contextual nas telas de Login (`/login`) e Cadastro (`/registrar`), harmonizado com a identidade visual do Symo.
- **Variáveis de Ambiente Documentadas:** Adicionadas `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `RESEND_API_KEY` e `RESEND_FROM_EMAIL` em `load-env.example.ps1`.

## [2.3.0] — 2026-11-06 — Pacote de Usabilidade do Dashboard, Refinamento de Lançamentos e Faturas de Cartão

### Adicionado
- **Exclusão de investimentos com Soft Delete e Lixeira (Feedback 16):** Adicionado botão e fluxo de exclusão de posições de investimento na página de detalhes (`/investimentos/{id}`). Exige que o saldo atual seja R$ 0,00 para garantir a consistência patrimonial e a rastreabilidade financeira.
- **Aba de Investimentos na Lixeira:** Integração completa do módulo de investimentos com a Lixeira do sistema (`/lixeira?aba=investimentos`), permitindo visualizar investimentos excluídos, restaurá-los (reativando a posição e seus movimentos associados) ou expurgá-los definitivamente em cascata.
- **Lixeira de movimentações de investimentos:** Movimentações de investimentos (aportes, resgates, rendimentos e ajustes) excluídas individualmente agora contam com listagem, restauração segura com reprocessamento atômico de saldos e expurgo físico na Lixeira.
- **Migration 021:** Adicionadas colunas `excluido_em` e `excluido_por` na tabela `investimentos` (PostgreSQL e MySQL legado), com índice de escopo `idx_investimentos_excluido_em`.
- **Modal unificado no Dashboard:** Botão "+ Novo Lançamento" abre modal interativo (`#modalNovoLancamento`) com abas superiores para alternância rápida entre Despesa e Receita, evitando trocas de página.
- **Campo de Fatura de Destino dinâmico:** Seletor de fatura no modal de despesa em compras no crédito com cálculo dinâmico, exibição do status e total acumulado do ciclo.
- **Endpoint assíncrono de faturas:** Rota `GET /cartoes/faturas-disponiveis/{id}` em `CreditCardController` alimentando as faturas abertas e fechadas não pagas disponíveis para seleção.
- **Cálculo determinístico de datas de fatura:** Novos métodos `CreditCardCalendar::invoiceOpeningDate` e `CreditCardCalendar::nextInvoiceReference` calculando a data de abertura do ciclo e a progressão das referências de fatura.
- **Fallback inteligente em faturas pagas:** Compras datadas em ciclo cuja fatura já foi quitada são automaticamente alocadas na próxima fatura aberta, com aviso contextual explicativo.

### Modificado
- **Prioridade de faturas nos cards de cartão:** O resumo de cartões no Dashboard passa a priorizar faturas com status `fechada` pendentes de quitação, exibindo o ciclo aberto apenas na ausência de pendências.
- **Ancoragem de parcelas no cartão:** Em compras parceladas no crédito, a 1ª parcela registra a data real da transação e as parcelas 2 em diante são registradas contabilmente no dia de abertura da respectiva fatura mensal.
- **Modalidade orientada pelo meio de pagamento:** O meio de pagamento define exclusivamente a saída: meios do tipo crédito exigem seleção de cartão; demais meios exigem conta bancária e status pago/pendente.
- **Padronização visual de receitas:** Criação da classe `.btn-symo-revenue` com tom roxo secundário (`#600de6` / hover `#5300c4`) no `public/css/custom.css`, eliminando o verde genérico nos botões de receita do Dashboard e da tela de lançamentos.
- **Padronização de inputs e seletores:** Altura unificada de 38px e remoção de tipografia desproporcional (`fs-5`) nos formulários dos modais de Despesa, Receita, Edição e Transferências.
- **Preservação de navegação:** Adicionado suporte ao parâmetro `redirect_to` no salvamento de lançamentos para manter o usuário no Dashboard com o período de mês/ano selecionado preservado.
- **Rótulo "Data da Compra":** Substituição do termo "Data de Vencimento" por "Data da Compra" no modal de despesas, refletindo a data de competência da operação.

### Corrigido
- **Restauração de movimentações de investimento na lixeira com PostgreSQL (Feedback 16):** Refatorada a query de bloqueio transacional (`FOR UPDATE`) no método `Trash::restoreInvestmentMovement`, substituindo a junção com `LEFT JOIN` por consultas atômicas dedicadas para cada tabela envolvida (`investimento_movimentos`, `investimentos` e `contas`), eliminando a incompatibilidade do PostgreSQL com locks em tabelas do lado anulável de outer joins (`SQLSTATE[0A000]`).
- **Auto-quitação de faturas de cartão zeradas (Feedback 15):** Faturas de cartão com valor total zerado (`valor_total <= 0`) cujo dia de fechamento já passou passam automaticamente para o status `paga` sem débito em conta bancária, evitando que fiquem travadas como pendências impagáveis no card de cartões.
- **Transição de faturas fechadas ao cancelar ou excluir lançamentos (Feedback 15):** Ao excluir ou cancelar transações vinculadas a uma fatura fechada que reduzam seu saldo devedor a zero, o status da fatura é atualizado automaticamente para `paga`, impedindo que faturas vazias fiquem retidas como fechadas.
- **Restauração de transações em faturas auto-quitadas (Feedback 15):** Ao restaurar da lixeira uma despesa vinculada a uma fatura que foi quitada automaticamente por saldo zerado (sem conta bancária de liquidação), a fatura é reaberta/fechada adequadamente sem bloquear a recuperação do lançamento.
- **Ações na tabela de faturas do cartão (Feedback 15):** O botão "Pagar" só é exibido para faturas fechadas com valor estritamente positivo (`valor_total > 0`), e faturas abertas não exibem mais indevidamente o botão de quitação ("Paga em...").
- **Link de faturas no Dashboard:** Corrigido o botão de visualização de fatura no widget de compromissos pendentes para apontar para a rota oficial `/faturas/{fatura_id}`, eliminando erro 404 em rota inexistente `/cartoes/ver/{id}`.
- **Seleção de fatura atual no cartão:** Corrigida a lógica de seleção de fatura nos cards de cartão para refletir o ciclo corrente com base no dia de fechamento, sem transbordar para faturas de parcelas futuras distantes.
- **Preservação da data de lançamento na edição:** Correção em `TransactionController` e `Transaction` para manter inalterada a `data_transacao` ao editar outros campos de um lançamento.
- **Omissão de sufixos legados de parcelas:** Ocultação de sufixos herdados na descrição (`(Parcela X/Y)`) em listagens e extratos, exibindo o número da parcela em coluna própria.

### Segurança
- **Blindagem de faturas pagas:** Bloqueio de novas compras, alterações ou movimentações em faturas com status `paga`.
- **Validação de fundos no UPDATE atômico:** Garantia de concorrência em transferências e liquidações integrais de fatura com verificação direta de saldo suficiente no banco (`saldo_atual >= :valor`).

---

## [2.2.0] — 2026-10-13 — Perfil de Usuário e Gestão de E-mail

### Adicionado
- **Tela de Perfil acessível na navegação:** Item "Perfil" adicionado dentro da seção Administração, abaixo de Configurações, na barra lateral desktop/mobile e no menu superior do usuário.
- **Auto-edição de e-mail:** Possibilidade de qualquer usuário autenticado alterar o próprio e-mail diretamente no perfil, com validação de formato, normalização para minúsculas e unicidade no banco.

### Modificado
- **Atualização atômica de sessão:** Os dados de identidade do usuário na sessão são atualizados imediatamente após edição de perfil via `AuthHelper::refreshUserData()`.

### Segurança
- **Bloqueio de escalonamento de privilégios no perfil:** Alterações no perfil preservam estritamente o papel (`perfil`) e o status da conta, exigindo senha atual confirmada para troca de senha.

---

## [2.1.0] — 2026-10-10 — Módulo de Investimentos e Reservas

### Adicionado
- **Aba Investimentos no menu Movimentações:** Cadastro de posições (aplicações, reservas de emergência e "caixinhas") vinculadas a contas bancárias ativas.
- **Operações atômicas de investimento:** Registro de aportes (debita conta, credita posição), resgates (inverso), rendimentos (aumenta posição sem alterar conta) e atualizações patrimoniais de valor.
- **Resumo patrimonial:** Cards dedicados de patrimônio investido no Dashboard e na tela de Contas, totalmente desacoplados do Saldo Atual bancário.
- **Tabelas estruturais:** Migração `020_criar_tabelas_investimentos.php` criando `investimentos` e `investimento_movimentos` com isolamento estrito por `usuario_id`.

### Modificado
- **Descontinuação do tipo de conta "investimento":** Novas contas bancárias não aceitam mais o tipo `investimento`, mantendo reservas no módulo próprio.
- **Preferência de inclusão no Saldo Atual:** Cada conta bancária ativa possui seletor para inclusão/exclusão da soma do Saldo Atual do Dashboard.

---

## [2.0.0] — 2026-09-20 — Plataforma Multiusuário, PostgreSQL (Neon) e Isolamento Financeiro

### Adicionado
- **Autocadastro público:** Registro aberto em `/registrar` com clonagem automática de categorias padrão via `DefaultDataHelper`.
- **Perfil técnico `dev`:** Perfil operacional para gestão global de usuários, visualização de auditoria com JSON Diff, catálogo de meios de pagamento e migrations.
- **Banco PostgreSQL oficial (Neon):** Migração estrutural com suporte a SSL via `DATABASE_URL` e classe `SymoPostgresConnection`.
- **Armazenamento privado com Vercel Blob:** Upload e entrega segura de avatares e logos via Serverless Function `api/blob.js` autenticada.
- **Catálogo global de meios de pagamento:** Catálogo oficial com administração pelo perfil `dev` e ativação/inativação de uso individual por usuário.

### Segurança
- **Isolamento financeiro estrito (Anti-IDOR):** Todas as entidades financeiras (`contas`, `categorias`, `cartoes_credito`, `transacoes`, `transferencias`, `investimentos`, `lixeira`) ganham filtro obrigatório por `usuario_id`.
- **Proteção contra força bruta:** Bloqueio temporário após 5 falhas consecutivas de login em 15 minutos com registro em `seguranca_logs`.
