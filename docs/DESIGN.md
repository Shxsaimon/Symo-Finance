---
name: Symo
colors:
  surface: '#faf9f9'
  surface-dim: '#dadada'
  surface-bright: '#faf9f9'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f4f3f3'
  surface-container: '#efeeed'
  surface-container-high: '#e9e8e8'
  surface-container-highest: '#e3e2e2'
  on-surface: '#1a1c1c'
  on-surface-variant: '#4a4457'
  inverse-surface: '#2f3131'
  inverse-on-surface: '#f1f0f0'
  outline: '#7b7489'
  outline-variant: '#ccc3da'
  surface-tint: '#7114ff'
  primary: '#5300c4'
  on-primary: '#ffffff'
  primary-container: '#6f02ff'
  on-primary-container: '#ddcdff'
  inverse-primary: '#d0bcff'
  secondary: '#600de6'
  on-secondary: '#ffffff'
  secondary-container: '#793cfe'
  on-secondary-container: '#f1e8ff'
  tertiary: '#004d4d'
  on-tertiary: '#ffffff'
  tertiary-container: '#006767'
  on-tertiary-container: '#55e9e9'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#e9ddff'
  primary-fixed-dim: '#d0bcff'
  on-primary-fixed: '#23005c'
  on-primary-fixed-variant: '#5600ca'
  secondary-fixed: '#e9ddff'
  secondary-fixed-dim: '#cfbdff'
  on-secondary-fixed: '#22005d'
  on-secondary-fixed-variant: '#5300cc'
  tertiary-fixed: '#66f7f7'
  tertiary-fixed-dim: '#41dbdb'
  on-tertiary-fixed: '#002020'
  on-tertiary-fixed-variant: '#004f50'
  background: '#faf9f9'
  on-background: '#1a1c1c'
  surface-variant: '#e3e2e2'
typography:
  display-lg:
    fontFamily: Inter
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.02em
  display-lg-mobile:
    fontFamily: Inter
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 36px
    letterSpacing: -0.01em
  headline-md:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
    letterSpacing: -0.01em
  title-sm:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 24px
  body-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-sm:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  label-caps:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.05em
  data-mono:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '500'
    lineHeight: 20px
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  container-max: 1440px
  gutter: 1.5rem
  margin-mobile: 1rem
  margin-desktop: 2rem
  stack-xs: 0.25rem
  stack-sm: 0.5rem
  stack-md: 1rem
  stack-lg: 1.5rem
---

## Marca e Estilo
O design system do **Symo** foi projetado para gestão financeira pessoal e compartilhada, equilibrando clareza, confiança e uma estética acolhedora e fluida. A personalidade da marca combina a energia moderna do **Electric Violet (`#6F02FF`)** com curvas macias, contrastes limpos e zero fricção visual.

### Identidade Visual, Logotipo e Ícone (Seda Entrelaçada)
- **Conceito do Símbolo:** Monograma **S** formado por duas ondas contínuas e entrelaçadas com curvas principais 100% circulares, margem interna rigorosamente uniforme e pontas com arredondamento suavemente contido, onde a fita superior (`#6F02FF` ➔ `#793CFE`) sobrepõe suavemente a fita inferior (`#A78BFA` ➔ `#6F02FF`). Representa equilíbrio financeiro, fluxo contínuo e colaboração compartilhada.
- **Wordmark:** `Symo` customizado (variação `01B`), combinando **Red Hat Display Bold (700)** com cantos suavemente arredondados (`S`, `m`, `o`) e o glifo **`y` reto da Rubik Bold (700)** embutidos em Base64 (`.woff2` subsetted) nos SVGs oficiais, garantindo renderização fiel e offline sem subtítulos corporativos.
- **Arquivos Oficiais (`public/img/`):**
  - `logo.svg`: Logotipo horizontal para fundos claros (`226×68`, símbolo gradiente + wordmark `#18181B`). Usado em autenticação (`/login`, `/registrar`) e páginas de erro (`403`, `404`, `500`, `503`).
  - `logo-dark.svg`: Logotipo horizontal para fundos escuros (`226×68`, símbolo gradiente idêntico + wordmark `#FAFAFA`).
  - `logo-white.svg`: Logotipo horizontal monocromático branco (`226×68`, `#FAFAFA`). Usado na sidebar desktop e offcanvas mobile sobre o gradiente roxo.
  - `favicon.svg`: Ícone de aplicativo em formato squircle (`80×80`, `rx="18"`) com fundo gradiente `#6F02FF` ➔ `#793CFE` e símbolo branco centralizado.
  - `icon.svg` / `icon-white.svg`: Símbolo isolado colorido e monocromático branco (`68×68`) para usos reduzidos e sidebar recolhida.

## Cores
Este design system utiliza uma paleta estruturada para comunicar hierarquia e significado funcional. A paleta neutra foi calibrada para tons de cinza limpos e equilibrados, priorizando legibilidade universal e neutralidade na interface.

- **Electric Violet (`#6F02FF`):** Cor primária da marca, usada em ações principais, estados ativos e identidade central.
- **Deep Lavender (`#7A3DFF`):** Usada em ações secundárias e elementos visuais de apoio, criando coesão cromática sem excesso de saturação.
- **Bright Teal (`#3BD7D7`):** Reservada para destaques de dados específicos, ações terciárias ou indicadores financeiros diferenciados, oferecendo alto contraste visual.
- **Cinza Equilibrado (`#9F9F9F` / escala neutra):** Paleta neutra usada em bordas, textos secundários e superfícies de fundo para manter uma leitura limpa e confortável.

### Tema Escuro (`[data-bs-theme="dark"]`)
O Symo oferece suporte nativo aos modos **Claro**, **Escuro** e **Automático (Sistema)** (padrão inicial), integrando o `color-scheme` nativo do navegador com o Bootstrap 5.3 (`data-bs-theme`) e os tokens `--symo-*`:
- **Superfícies Escuras:** Fundo principal `#121216`, cards/navbar/modais `#18181B`, sub-superfícies/hover `#1F1F24`, bordas `#27272F` / `#35353F`.
- **Texto e Contraste:** Texto primário `#F4F4F6`, secundário `#D4D4D8`, muted `#B4B4BD` (cinza neutro limpo, sem subtom rosado/roxo). Botões sólidos mantêm `#6F02FF` com texto branco; links, ícones e rótulos roxos sobre fundo escuro usam `--symo-primary-text: #A78BFA` para garantir contraste AA.
- **Ícones de KPI (Receita, Despesa e Balanço):** No modo claro, caixas de ícone usam fundo pastel claro com ícone escuro; no modo escuro, invertem a hierarquia para fundo translúcido escuro com ícone claro de alto contraste (`.symo-kpi-icon-*`).
- **Gráficos e Tabelas:** Linhas de grade do Chart.js usam transparência sutil adaptada ao tema (`rgba(255,255,255,0.07)` no escuro) e o gráfico de rosca renderiza sem borda branca (`borderWidth: 0`). Cabeçalhos de tabela utilizam linha divisória fina (`1px`) em ambos os temas.
- **Sidebar:** Mantém o gradiente roxo profundo oficial em ambos os temas, com borda direita sutil no modo escuro.
- **Logotipo:** Alternância automática por CSS entre `logo.svg` (claro) e `logo-dark.svg` (escuro) nas telas de autenticação e páginas de erro.

## Tipografia
O sistema utiliza a fonte **Inter** pela excelente legibilidade em telas ricas em dados financeiros e em todos os níveis de texto.

Regras principais:
- **Numerais Tabulares:** Utilizar `tabular-nums` em todas as tabelas de dados e valores financeiros para garantir o alinhamento vertical preciso dos dígitos.
- **Hierarquia:** Utilizar `on-surface` (Neutral 900 no claro / `#F4F4F6` no escuro) em títulos e texto principal, e Neutral 600 / `--symo-outline` em textos secundários para preservar clareza na leitura.
- **Escaneabilidade:** Utilizar `.label-caps` em cabeçalhos de tabela e subtítulos de seção para diferenciá-los visualmente do conteúdo interativo.

## Layout e Espaçamento
O layout adota um **Grid Fluido** dentro de um contêiner com largura máxima de `1440px`.

- **Sidebar:** Largura fixa de `280px` no desktop, recolhível para uma barra compacta de ícones de `72px` (com preferência salva e tooltips laterais) ou exibida em menu lateral *offcanvas* acionado pelo botão hambúrguer no mobile (`< 992px`).
- **Grid do Dashboard:** Baseado no sistema de 12 colunas. Widgets padrão ocupam 3, 4 ou 6 colunas; tabelas amplas ocupam 12 colunas.
- **Ritmo Visual:** Unidade base de `8px` guiando todos os espaçamentos. Usar `stack-md` (`16px`) para espaçamento interno de componentes e `stack-lg` (`24px`) para separação entre cards e widgets distintos.

## Elevação e Profundidade
O design system combina **Camadas Tonais** com **Sombras Ambientais** para estabelecer hierarquia visual clara:

- **Nível 0 (Fundo):** Superfície base (`--symo-surface`), sem sombra.
- **Nível 1 (Cards e Widgets):** Fundo elevado (`#FFFFFF` no claro / `#18181B` no escuro), borda de `1px` (`--symo-neutral-200`) e sombra suave (`Soft Drop`).
- **Nível 2 (Dropdowns e Modais):** Fundo elevado com borda de `1px` (`--symo-neutral-200` / `--symo-neutral-300`), sombra profunda (`Deep Ambient`) e *backdrop* escurecido com desfoque sutil (`blur(2px)`) nos modais.

Evitar desfoques pesados sobre superfícies internas; a profundidade é sugerida principalmente por bordas finas de alta nitidez e contraste tonal equilibrado.

## Formas
A linguagem de formas é moderna e acolhedora, priorizando cantos **arredondados (`8px`)** nos componentes padrão da interface.

- **Elementos Padrão:** Cards, campos de entrada e botões utilizam raio de `0.5rem` (`8px`).
- **Elementos Grandes:** Modais e banners de destaque utilizam raio de `1rem` (`16px`).
- **Elementos Pequenos:** Tooltips e badges utilizam raio de `0.25rem` (`4px`).
- **Estados Interativos:** Áreas clicáveis devem exibir mudança sutil de fundo ou borda dentro do raio definido para confirmar foco e interação.

## Componentes
- **Botões Principais e Secundários:** Botões primários usam fundo Electric Violet com texto branco (`.btn-symo-primary` / `.btn-symo-revenue`). Botões secundários usam fundo da superfície com borda neutra e texto Electric Violet / Lavender (`.btn-symo-secondary`). Ações destrutivas principais utilizam `.btn-symo-danger`.
- **Botões de Ação em Tabelas:** Grupo unido e segmentado dentro de `.symo-action-group` (`height: 36px`, `margin-left: -1px`, cantos arredondados externos de `0.45rem` preservados mesmo com botões dentro de `<form>`) com preenchimentos tonais semânticos encorpados que aprofundam suavemente no hover (`.symo-action-view`, `.symo-action-edit`, `.symo-action-neutral`, `.symo-action-success`, `.symo-action-danger`, `.symo-action-primary`), garantindo alto contraste na pílula de status ativo/inativo em ambos os temas.
- **Modais, Confirmações e Toasts Flutuantes:** O `<dialog id="symoConfirmDialog">` nativo (`window.SymoConfirm`) substitui 100% dos `confirm()` nativos com renderização no Top Layer, ícone semântico, foco inicial no botão seguro (**Cancelar**) e *backdrop* desfocado (`blur(2px)`). Todos os modais Bootstrap compartilham o mesmo *backdrop* desfocado, rodapé com botões de altura uniforme (`42px`) e botão **Cancelar / Fechar** padronizado. O contêiner global `#symoToastRegion` (`popover="manual"`, `window.SymoToast`) exibe mensagens flash e feedbacks JS no topo centralizado em todas as telas (inclusive Login/Cadastro) com barra de auto-fechamento que pausa ao passar o mouse ou focar.
- **Proteção Anti-Duplo Clique (Loading):** Interceptador global para formulários `POST` bloqueia envios duplicados, exibe spinner inline no botão acionado e preserva o valor (`name`/`value`) do botão clicado.
- **Tabelas de Dados e Cards Mobile:** No desktop, `.symo-table` e `.table-finance` adotam tipografia legível (`15px` nos dados principais e `14px` nos textos `.small`), cabeçalhos em caixa alta discreta (`--symo-on-surface`) com divisória de `1px` (`--symo-neutral-200`), linhas uniformes (`height: 66px`, `padding: 0.65rem 0.85rem`), divisórias horizontais sutis e hover suave em grafite neutro no modo escuro. Em telas pequenas (`< 768px`), todas as 23 tabelas eliminam a rolagem horizontal transformando-se em cards compactos empilhados: modo feed/extrato bancário (`.symo-mobile-feed`) nas telas financeiras e modo card estruturado com `data-label` (`.symo-mobile-cards`) nas telas administrativas.
- **Empty States Ilustrados:** Listagens e widgets vazios utilizam `.symo-empty-state` (com versão compacta `.symo-empty-state-sm`) exibindo medalhão temático em camadas suaves (variante padrão violeta, `.symo-empty-state-success` positiva para *"Tudo em dia!"* e `.symo-empty-state-neutral` grafite para telas administrativas), título claro, subtítulo orientativo e CTAs diretos de criação ou limpeza de filtros.
- **Campos de Entrada, Validação Inline e Máscaras:** Cantos arredondados de `8px`, borda de `1px` (`--symo-neutral-300`) e anel de foco suave na cor da marca. Todos os formulários de entrada aplicam validação visual inline pós-interação (`blur` após edição e `submit`, sem erros prematuros ao carregar ou digitar), destacando o campo com borda vermelha suave (`.symo-is-invalid`), mensagem explicativa com ícone logo abaixo (`.symo-field-error`), sincronização acessível (`aria-invalid` / `aria-describedby`) e foco automático no primeiro campo pendente. Campos monetários (`.money-mask`) formatam `R$ 0,00` em tempo real (com teclado numérico mobile, colagem inteligente e suporte opcional a sinal negativo em ajustes de investimento); campos de data adotam máscara `DD/MM/AAAA` acompanhada de botão discreto para o calendário nativo (`.symo-date-field`), enviando o formato ISO `YYYY-MM-DD` ao backend.
- **Chips e Badges:** Pílulas suaves (`border-radius: 9999px`) com borda sutil e contraste AA calibrado nos dois temas para status de lançamentos, contas, faturas, investimentos e auditoria (verde esmeralda para efetivado/ativo, âmbar para pendente/aberta, vermelho para despesa/vencido, azul celeste para cartão/fechada, violeta para crédito/aporte e grafite neutro para inativo).
- **Seletor Unificado de Mês/Ano (`.symo-month-nav` e `#symoMonthPickerDialog`):** Controle segmentado com setas laterais (`<` e `>`) e gatilho central clicável que abre o modal nativo global `#symoMonthPickerDialog` (`<dialog closedby="any">`, grade `4×3` de meses, alternador de ano e atalho **Mês atual**). No cabeçalho do Dashboard (`.symo-dashboard-actions`), o seletor (`.symo-month-nav-lg`, fonte `1rem` semibold e altura `46px`) divide a grade `repeat(2, 1fr)` com o botão **Novo Lançamento**, garantindo largura e altura idênticas no desktop e empilhamento em largura total (`44px` por seta) no mobile. Em Investimentos (`.symo-month-nav-compact`), usa quebra flexível segura e rótulo abreviado no mobile para impedir corte das setas.
- **Gráficos:** Paleta customizada com Electric Violet (primária), Deep Lavender (dados secundários) e verde esmeralda / vermelho semânticos (`#10B981` / `#EF4444` para receitas e despesas), com grade, rótulos, bordas e tooltips estilizados para os modos Claro e Escuro (`symo:themechange`). Os tooltips utilizam `multiKeyBackground: 'transparent'` e contraste WCAG adaptativo nos indicadores de cor (borda sutil automática apenas quando o contraste com o fundo do tooltip ficar abaixo de `2.2:1`). No mobile (`< 768px`), o gráfico *Evolução Financeira (Últimos 6 Meses)* exibe **3 meses por vez** (iniciando pelos mais recentes) com paginador discreto (`.symo-chart-pager`), suporte a *swipe* horizontal, rótulos compactos (`k`/`M`) no eixo Y e proporção ajustada das barras (`borderRadius: 4`).
- **Navegação Lateral (Sidebar):** Gradiente roxo profundo oficial em ambos os temas, com indicador de item ativo em pílula vertical de `4px` na borda esquerda (`--symo-tertiary-brand`).