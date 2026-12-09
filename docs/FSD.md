# DOCUMENTO DE ESPECIFICAÇÃO FUNCIONAL E TÉCNICA (FSD)

---

> **Versão 2.5 — 23/11/2026.** Este documento preserva a estrutura integral de 28 seções do FSD original e distingue o estado implantado das evoluções em rollout. Os dados financeiros permanecem isolados por usuário por padrão, com suporte a compartilhamento seletivo de contas bancárias e posições de investimentos por convite e vínculo de permissão (Fase 18), além do catálogo global de meios de pagamento com ativação individual (Fase 17).

## 1. Visão Geral

* **Nome do Sistema:** Symo Finance — Gestão Financeira Pessoal e Compartilhada.
* **Objetivo Principal:** Fornecer uma plataforma web intuitiva para pessoas, casais, famílias, freelancers e MEIs registrarem receitas, despesas, transferências, investimentos e faturas, com clareza entre saldos realizados e compromissos futuros.
* **Resumo do Funcionamento Atual:** Cada pessoa cria sua própria conta Symo. Contas financeiras, categorias, cartões, transações, transferências, investimentos, relatórios e lixeira são isolados pelo usuário autenticado por padrão. Os meios de pagamento operam sob catálogo global com ativação/inativação individual. O sistema oferece lançamentos à vista ou parcelados, acompanhamento de faturas, gestão de posições de investimentos, compartilhamento seletivo de contas bancárias e investimentos entre usuários Symo, central de notificações de convites no menu de perfil, controle individual de exibição no Dashboard, auditoria, exclusão lógica e exportação CSV.
* **Visão de Colaboração (Compartilhamento Seletivo):** O proprietário pode compartilhar seletivamente uma conta bancária ou uma posição de investimento com outros usuários ativos do Symo por convite (com notificação interna no menu do perfil e aviso por e-mail) e níveis de permissão vinculados ao recurso (`visualizar`, `proprios` ou `total`), nunca por papel global. O participante vê o saldo atual do recurso compartilhado, mas no histórico de lançamentos/movimentações enxerga estritamente os registros ocorridos dentro dos seus períodos ativos de participação (`[aceito_em, encerrado_em]`), preservando o histórico de janelas anteriores caso saia e seja reconvidado futuramente, sem acessar períodos em que esteve fora nem o restante do perfil financeiro do proprietário.
* **Público Usuário:**
* Pessoas físicas que buscam organizar o orçamento pessoal e planeamento financeiro;
* Casais, sócios e famílias que colaboram seletivamente em contas bancárias ou posições de investimentos compartilhadas;
* Freelancers e MEIs que demandam um controlo de fluxo de caixa operacional simples, sem complexidades burocráticas ou termos contábeis avançados.


* **Contexto de Uso:** Aplicação web responsiva, otimizada para navegação em computadores, notebooks, tablets e smartphones. Os acessos ocorrem em rotinas diárias e semanais de lançamento e conferência de saldos, bem como no fecho mensal de faturas e análise de relatórios.
* **Observações Relevantes para Implementação:**
* A aplicação adota isolamento lógico por usuário nas entidades financeiras, expandido apenas quando há vínculo ativo na tabela `compartilhamentos` e respeitando o corte temporal de `compartilhamento_periodos`.
* O perfil técnico `dev` opera funções globais da plataforma, mas mantém dados financeiros próprios; o perfil `admin` também administra somente os próprios dados e os recursos que compartilhar ou receber por convite.
* A interface segue estritamente o tema *Symo* definido no `docs/DESIGN.md`, utilizando a tipografia *Inter* com numerais tabulares (`tabular-nums`) para perfeito alinhamento financeiro e paleta cromática corporativa moderna (Electric Violet `#6F02FF`, Deep Lavender `#793CFE`, Bright Teal `#3BD7D7` e tons neutros balanceados).
* O código-fonte é estruturado segundo o padrão arquitetural MVC em PHP 8 nativo, com isolamento total de responsabilidades, independência de caminho de instalação e proteção estrita de arquivos internos.



---

## 2. Documentos do Projeto para Implementação

A IA codificadora e a equipa de desenvolvimento devem utilizar exclusivamente os seguintes documentos para a implementação integral do sistema:

1. **`docs/FSD.md`:** Este Documento de Especificação Funcional e Técnica, que consolida de forma autossuficiente todas as regras de negócio, arquitetura, fluxos, entidades, modelo relacional, permissões, validações e critérios de aceitação.
2. **`docs/DESIGN.md`:** Guia de Estilo e Design System (*Symo*), contendo as diretrizes visuais, paleta de cores, tipografia, elevações, espaçamentos, grids responsivos e padrões de componentes de interface.

O presente FSD consolida e substitui todas as discussões e documentos prévios de especificação funcional e técnica. Não é necessária a consulta a documentos externos anteriores para a codificação da aplicação.

---

## 3. Stack Definida

* **Linguagem de Back-end:** PHP 8.1+ com tipagem estrita, execução nativa e PDO. O workflow de migrations usa PHP 8.2 com `pdo_pgsql`.
* **Banco de Dados Relacional Oficial:** PostgreSQL no Neon, configurado por `DATABASE_URL` e SSL obrigatório. MySQL/MariaDB é compatibilidade temporária para instalações legadas quando `DATABASE_URL` não está definida; não é o caminho de novos ambientes.
* **Tecnologias de Front-end:**
* HTML5 semântico e estruturado;
* CSS3 moderno com variáveis CSS (Design Tokens);
* JavaScript Vanilla (ES6+) para interações assíncronas, manipulação de DOM e modais;
* Framework CSS: Bootstrap 5.3.x (armazenado e servido localmente no projeto);
* Biblioteca de Ícones: Bootstrap Icons (armazenada e servida localmente);
* Biblioteca de Gráficos: Chart.js 4.x (armazenada e servida localmente).


* **Dependências e Bibliotecas Externas:**
* Não há CDN de interface em tempo de execução. CSS, JavaScript, fontes e ícones residem em `public/`.
* `@vercel/blob` é usado apenas pela Function `api/blob.js` para armazenamento privado de avatares e logotipo.


* **Padrão Arquitetural:** MVC desacoplado com Front Controller, roteamento centralizado, sessão persistida no banco e PDO. Em produção, `api/index.php` adapta o Front Controller ao runtime `vercel-php`.
* **Restrições Técnicas:**
* Segredos são fornecidos por variáveis de ambiente e lidos em `config/config.php`; nenhum `.env` com credenciais deve ser versionado;
* Proibida a execução de comandos SQL diretos sem *Prepared Statements*;
* Proibido o acesso direto via URL a qualquer arquivo ou pasta que não seja o ponto de entrada da aplicação ou assets públicos permitidos;
* O token do Vercel Blob e o token do GitHub não podem chegar ao navegador;
* Proibida a instanciação de conexões desprotegidas ou uso de extensões legadas (`mysql_*` ou `mysqli_*` procedural).



---

## 4. Ambientes do Projeto

### 4.1. Desenvolvimento Local

* **Ambiente Recomendado:** PHP 8.2+ com `pdo_pgsql`, PostgreSQL acessível por `DATABASE_URL` e servidor embutido com `php -S localhost:8000 index.php`.
* **Configuração:** `APP_BASE_URL` pode apontar para a URL local e `DATABASE_URL` deve apontar para um PostgreSQL de desenvolvimento ou Neon não produtivo.
* **Compatibilidade Legada:** MySQL/MariaDB e variáveis `DB_*` são aceitos apenas sem `DATABASE_URL`. XAMPP não é ambiente de referência.

### 4.2. Testes e Homologação

* **Ambiente:** Preview na Vercel, banco Neon separado de produção e Blob de teste quando uploads forem validados.
* **Objetivo:** Validar migrations, isolamento por usuário, sessão, assets, uploads privados, rotas autenticadas e relatórios no mesmo modelo da produção.

### 4.3. Produção

* **Ambiente Padronizado:** Vercel para execução HTTP, Neon PostgreSQL para persistência, Vercel Blob privado para arquivos e GitHub Actions para migrations remotas.
* **Entrada Serverless:** `api/index.php` entrega assets permitidos e inclui o `index.php` principal; o rewrite exclui `/public/` e `/api/`.
* **Configuração:** Credenciais ficam nas variáveis da Vercel e nos Secrets do GitHub. O banco remoto não é criado por uma requisição web.

### 4.4. Diretrizes de Deploy e Portabilidade

* A aplicação não deve conter URLs absolutas fixas em código (*hardcoded*). Todas as rotas internas, links de assets e redirecionamentos devem utilizar uma constante base (`BASE_URL` ou `APP_URL`) calculada dinamicamente pelo sistema a partir do ambiente de execução ou definida em `config/config.php`.
* `BASE_URL` continua dinâmica ou definida por `APP_BASE_URL`; em Vercel, `ASSET_URL` usa a URL base sem o prefixo local `/public`.
* O filesystem da Function não é persistente: arquivos privados usam Blob e logs usam banco ou `error_log()`.

---

## 5. Arquitetura do Sistema

### 5.1. Conceito do Diretório Raiz

Toda a arquitetura do sistema toma como referência estrutural o:
`[Diretório do Projeto - Repositório]`

Este diretório representa a raiz versionada enviada à Vercel e executável localmente pelo PHP. Ele não depende de `htdocs`, Hostnet, cPanel ou de qualquer painel de hospedagem compartilhada.

### 5.2. Estrutura de Diretórios Proposta

```text
[Diretório do Projeto - Repositório]/
│
├── api/
│   ├── index.php                # Adaptador PHP da Vercel e entrega segura de assets
│   └── blob.js                  # Function privada para Vercel Blob
├── config/
│   ├── .htaccess                # Bloqueio total de acesso HTTP direto (Require all denied)
│   ├── config.php               # Credenciais de BD, parâmetros técnicos e fallback
│   └── database.php             # Fábrica de conexão Singleton via PDO
│
├── app/
│   ├── .htaccess                # Bloqueio total de acesso HTTP direto
│   ├── Controllers/             # Controladores da aplicação (MVC)
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── TransactionController.php
│   │   ├── AccountController.php
│   │   ├── CategoryController.php
│   │   ├── PaymentMethodController.php
│   │   ├── CreditCardController.php
│   │   ├── TransferController.php
│   │   ├── ReportController.php
│   │   ├── UserController.php
│   │   ├── TrashController.php
│   │   ├── AuditController.php
│   │   ├── SettingsController.php
│   │   ├── ProfileController.php
│   │   ├── BlobController.php
│   │   └── FeedbackController.php
│   │
│   ├── Models/                  # Camada de Dados e Regras de Negócio (PDO)
│   │   ├── User.php
│   │   ├── Account.php
│   │   ├── Category.php
│   │   ├── PaymentMethod.php
│   │   ├── CreditCard.php
│   │   ├── Transaction.php
│   │   ├── CreditCardInvoice.php
│   │   ├── Transfer.php
│   │   ├── AuditLog.php
│   │   ├── Setting.php
│   │   ├── Feedback.php
│   │   ├── Investment.php
│   │   └── Trash.php
│   │
│   ├── Views/                   # Telas e Templates da Aplicação
│   │   ├── layouts/             # Layouts mestres (header, sidebar, footer, alerts)
│   │   │   ├── main.php
│   │   │   ├── auth.php
│   │   │   ├── navbar.php
│   │   │   └── sidebar.php
│   │   ├── auth/                # Telas de login e recuperação
│   │   ├── dashboard/           # Painel principal e cartões de indicadores
│   │   ├── transactions/        # Listagem, modais e formulários de lançamentos
│   │   ├── accounts/            # Gestão de contas bancárias e carteiras
│   │   ├── categories/          # Gestão de categorias de receitas/despesas
│   │   ├── payment-methods/     # Gestão de meios de pagamento
│   │   ├── credit-cards/        # Gestão de cartões e faturas
│   │   ├── transfers/           # Formulários e extratos de transferências
│   │   ├── reports/             # Telas de relatórios analíticos e exportação
│   │   ├── users/               # Gestão de utilizadores (Admin)
│   │   ├── trash/               # Lixeira do sistema e restauração (Admin)
│   │   ├── audit/               # Visualizador de auditoria e histórico (Admin)
│   │   ├── settings/            # Configurações globais do sistema (Admin)
│   │   └── errors/              # Telas de erro amigáveis (403, 404, 500)
│   │
│   └── Helpers/                 # Funções auxiliares (Auth, CSRF, Session, Formatters)
│       ├── AuthHelper.php
│       ├── CsrfHelper.php
│       ├── FlashHelper.php
│       ├── FormatHelper.php
│       ├── LoggerHelper.php
│       ├── DatabaseSessionHandler.php
│       ├── DefaultDataHelper.php
│       └── GitHubActionsHelper.php
│
├── database/
│   ├── .htaccess                # Bloqueio total de acesso HTTP direto
│   ├── migrations/              # Arquivos versionados de migração do banco
│   │   ├── 001_create_users_table.php
│   │   ├── 002_create_accounts_table.php
│   │   ├── 003_create_categories_table.php
│   │   ├── 004_create_payment_methods_table.php
│   │   ├── 005_create_transactions_table.php
│   │   ├── 006_create_transfers_table.php
│   │   ├── 007_create_credit_cards_and_invoices_table.php
│   │   ├── 008_create_audit_logs_table.php
│   │   ├── 009_create_security_logs_table.php
│   │   ├── 010_create_settings_table.php
│   │   └── 011_create_migrations_table.php
│   └── seeds/                   # Carga de dados iniciais essenciais
│       └── initial_data.php
│
├── storage/
│   ├── .htaccess                # Proteção e bloqueio de execução de scripts
│   ├── logs/                    # Arquivos de texto de logs de contingência
│   │   ├── error.log
│   │   └── security.log
│   └── uploads/                 # Arquivos enviados pelo utilizador (Avatares e Logos)
│       ├── avatars/
│       └── logos/
│
├── public/                      # Assets públicos (acessíveis diretamente pelo browser)
│   ├── css/
│   │   ├── bootstrap.min.css    # Bootstrap 5.3 local
│   │   ├── bootstrap-icons.css  # Ícones locais
│   │   └── custom.css           # Tokens do Design System (Symo)
│   ├── js/
│   │   ├── bootstrap.bundle.min.js
│   │   ├── chart.umd.min.js     # Chart.js local
│   │   └── app.js               # Validações, máscaras e scripts assíncronos
│   ├── fonts/                   # WebFonts locais (Inter e Bootstrap Icons)
│   └── img/                     # Favicons e imagens estáticas de interface
│
├── index.php                    # Ponto de entrada único (Front Controller)
├── migrate.php                  # Script CLI para execução segura de migrations
├── vercel.json                  # Runtime, rewrite, headers e bundle Vercel
├── package.json                 # Dependência @vercel/blob
├── .github/workflows/           # Workflow manual de migrations remotas
└── README.md                    # Instruções de instalação e ambiente
```

### 5.3. Fluxo de Requisição no Padrão MVC

1. **Entrada (*Front Controller*):** Na Vercel, o rewrite encaminha a aplicação a `api/index.php`; localmente, o servidor PHP pode usar diretamente o `index.php`.
2. **Inicialização do Core:** O `index.php` inicializa a sessão segura, carrega as configurações de `config/config.php`, inicializa o manipulador de erros global e instancia o roteador.
3. **Roteamento e Autenticação:** O roteador identifica a URI solicitada, verifica a autenticação do utilizador (`AuthHelper`) e valida se o perfil possui autorização para a rota (`RBAC`).
4. **Acionamento do Controller:** O Controller correspondente é instanciado. O método da ação valida tokens CSRF em requisições `POST`, sanitiza os parâmetros de entrada e solicita os dados à camada Model.
5. **Camada Model e Dados:** Os Models executam regras de persistência, cálculos financeiros e escopo por `usuario_id` via PDO e *Prepared Statements*. PostgreSQL é o driver oficial; MySQL é compatibilidade legado.
6. **Auditoria e Logs:** Se a operação for uma mutação (`INSERT`, `UPDATE`, `DELETE`), o model aciona a gravação automática na tabela de auditoria (`audit_logs`) e atualiza o histórico.
7. **Renderização da View:** O Controller passa os dados tratados para a View correspondente, que monta a interface HTML com os componentes do *Symo* e a entrega ao navegador.

### 5.4. Proteção de Diretórios Internos

* Em Apache legado, diretórios sensíveis podem manter `.htaccess`; na Vercel, eles não são expostos como arquivos estáticos públicos.
* Em nível de código, todos os arquivos PHP internos possuem uma guarda inicial que impede execução isolada:
```php
<?php
defined('APP_RUNNING') or die('Acesso direto proibido.');

```


* Uploads não são entregues pelo disco da Function: o Vercel Blob é privado e as imagens passam pelas rotas autenticadas `/media/avatar/{id}` e `/media/logo`.

---

## 6. Escopo Funcional Atual e Evolução Planejada

### 6.1. Módulo de Autenticação e Gestão de Sessão

* **Objetivo:** Garantir acesso individual seguro, criação autônoma de conta e isolamento financeiro.
* **Usuários Envolvidos:** Visitantes, `admin` e `dev` técnico.
* **Ações Entregues:** Autocadastro local com verificação de endereço por código de 6 dígitos enviado por e-mail transacional (Resend), autenticação social via Google OAuth 2.0 (com resolução de identidade: login direto por `google_id`, vínculo automático com comprovação de e-mail e cadastro com dados padrão), login e logout, perfil, senha, avatar, redefinição segura de senha via link com token criptográfico de uso único, sessão persistida no banco e bloqueio por tentativas inválidas.
* **Status do Módulo:** Módulo 100% implementado, testado e validado. Os fluxos de verificação por código de 6 dígitos e redefinição de senha operam via Resend (utilizando o remetente padrão de testes da plataforma temporariamente até a configuração futura de domínio próprio personalizado).

### 6.2. Módulo de Dashboard Financeiro

* **Objetivo:** Apresentar a saúde financeira do escopo permitido ao usuário autenticado, sem expor dados de terceiros.
* **Usuários Envolvidos:** Todos os usuários autenticados.
* **Ações Permitidas:** Filtragem por mês/ano corrente e seleção de contas financeiras (próprias e compartilhadas ativas marcadas para exibição no Dashboard); visualização rápida de cards de indicadores (Saldo Atual + Investimentos, Total de Receitas do Mês, Total de Despesas do Mês, Balanço Mensal Líquido); gráficos interativos de evolução mensal e distribuição de gastos por categoria; widgets de contas pendentes e faturas de cartão próximas do vencimento.
* **Controle "Exibir no Dashboard":**
  * **Para Contas Bancárias:** A preferência `exibir_dashboard` na conta (para o proprietário) e `compartilhamentos.exibir_dashboard` (para o participante) define se a conta aparece no Dashboard. Quando desmarcada, a conta fica oculta de **todo o Dashboard**: seu saldo não entra no `Saldo Atual`, suas receitas e despesas não entram nos indicadores do mês nem nos gráficos de Evolução Financeira e Despesas por Categoria, e seus lançamentos não aparecem nos Compromissos Pendentes (7 dias). Contas do tipo legado `investimento` permanecem sempre fora do `Saldo Atual`. Para contas compartilhadas exibidas no Dashboard, os indicadores mensais, gráficos e pendências consideram apenas lançamentos ocorridos dentro dos períodos ativos de participação do usuário (`compartilhamento_periodos`).
  * **Para Investimentos:** A preferência `exibir_dashboard` na posição de investimento (para o proprietário) e `compartilhamentos.exibir_dashboard` (para o participante) define exclusivamente se o valor atual da posição é somado na linha `"Investimentos: R$ ..."` do card de Saldo Atual no Dashboard. Mesmo desmarcada para o Dashboard, a posição continua somando normalmente nos resumos das telas `/investimentos` e `/contas`.
* **Resultado Esperado:** Resposta instantânea sobre saldos realizados, investimentos e compromissos futuros com atualização em tempo real e controle individual de visibilidade no painel.

### 6.3. Módulo de Transações Financeiras (Receitas e Despesas)

* **Objetivo:** Registar, consultar, editar e gerir todas as entradas e saídas financeiras em contas próprias e contas compartilhadas autorizadas.
* **Usuários Envolvidos:** `admin` e `dev` no próprio escopo financeiro e nos recursos compartilhados ativos em que participam.
* **Ações Permitidas:**
* Registo de Receita (à vista, com data de recebimento, conta bancária própria ou compartilhada com permissão `proprios`/`total`, categoria e status `recebido` ou `pendente`);
* Registo de Despesa com escolha da forma de pagamento. Meios de crédito exigem cartão próprio ativo e geram compra pendente vinculada à fatura; os demais exigem conta bancária (própria ou compartilhada com permissão `proprios`/`total`) e permitem status `pago` ou `pendente`;
* Em lançamentos realizados sobre uma conta compartilhada, o seletor de categorias carrega dinamicamente as **categorias ativas do proprietário da conta selecionada**, garantindo padronização classificatória; o lançamento preserva o `usuario_id` real do autor que o criou;
* Na listagem de `/transacoes` e nos extratos de `/relatorios`, a coluna Descrição exibe a identificação do autor (`Por: [Nome do Usuário]`) e a categoria real do lançamento, mesmo que a categoria pertença a outro usuário em conta compartilhada;
* O campo do modal de despesa é **Data da Compra**. Em despesas fora do crédito, `data_transacao` e `data_vencimento` usam essa data; no crédito, `data_transacao` registra a compra e `data_vencimento` acompanha o vencimento da fatura vinculada. Em compras no crédito, o sistema calcula e sugere automaticamente a fatura de destino com base na data da compra, exibindo sua referência, status e valor acumulado; o usuário pode selecionar manualmente outra fatura não paga caso o processamento do banco tenha postergado o ciclo. Faturas com status `paga` são blindadas e não aceitam lançamentos; caso a data da compra recaia em uma fatura já paga, o sistema aplica fallback automático alocando a despesa na próxima fatura aberta;
* Registo de Compras Parceladas (geração automática de $N$ lançamentos vinculados, com a descrição original sem sufixo de parcela; o número da parcela é exibido separadamente e sufixos legados correspondentes são omitidos na exibição; em cartão de crédito, a primeira parcela preserva a data da compra original e as parcelas posteriores são registradas na data de abertura da sua respectiva fatura mensal; fora do cartão, as datas mensais permanecem ancoradas na data informada com ajuste ao último dia de meses sem o dia original; valores mantêm tratamento de resíduo de centavos na primeira parcela);
* Filtros por período, tipo, conta (próprias e compartilhadas ativas), categoria (categorias próprias ativas mais categorias utilizadas em lançamentos visíveis de contas compartilhadas), meio de pagamento, cartão, status e texto;
* Alteração, alternância de status e exclusão lógica de transações respeitando a permissão na conta: proprietário tem acesso total; participante com `total` pode editar/excluir lançamentos próprios e de terceiros ocorridos dentro de seus períodos ativos; participante com `proprios` pode editar/excluir apenas lançamentos de própria autoria dentro de seus períodos ativos; participante com `visualizar` possui acesso estritamente de leitura.
* A edição de lançamentos fora do cartão atualiza simultaneamente a data da transação (`data_transacao`) e o vencimento (`data_vencimento`) com base no campo informado ("Data da Compra" para despesas e "Data de Recebimento" para receitas). Na tabela de extrato e relatórios, lançamentos fora do cartão exibem apenas uma data (`data_transacao`); a indicação secundária de vencimento (`Venc: DD/MM/AAAA`) é exclusiva para compras no cartão de crédito vinculadas a uma fatura. Para compras no crédito (enquanto a fatura não estiver paga), a edição da "Data da Compra" atualiza `data_transacao` e recalcula automaticamente a fatura do ciclo conforme o dia de fechamento do cartão, movendo a compra entre faturas quando necessário e recalculando o total das faturas afetadas; em compras parceladas, a alteração da data de uma parcela propaga o novo dia mensal para as parcelas subsequentes do mesmo grupo, reenquadrando suas faturas e vencimentos.


* **Resultado Esperado:** Manutenção fidedigna do fluxo de caixa individual e colaborativo, preservando a autoria real e o corte temporal por períodos de participação.

### 6.4. Módulo de Transferências entre Contas

* **Objetivo:** Registar movimentações entre contas do mesmo usuário sem distorcer receitas e despesas operacionais.
* **Usuários Envolvidos:** Exclusivamente o proprietário das duas contas (`Account::getOwnedActiveAccounts()`). Transferências só podem ocorrer entre contas do mesmo proprietário; contas compartilhadas de terceiros não são exibidas nos seletores de origem ou destino de transferências.
* **Ações Permitidas:** Seleção de conta de origem, conta de destino, valor, data e observação.
* **Resultado Esperado:** Criação de transação pareada em banco de dados com dedução no saldo da conta de origem e crédito correspondente na conta de destino sob transação atômica (`DB Transaction`).

### 6.5. Módulo de Cartões de Crédito e Fechamento de Faturas

* **Objetivo:** Controlar os limites de crédito, despesas agrupadas por fatura e pagamento consolidado mensal.
* **Usuários Envolvidos:** Exclusivamente o proprietário do cartão e da conta de débito (`Account::getOwnedActiveAccounts()`); cartões de crédito e faturas são estritamente pessoais e não são compartilhados.
* **Ciclo da compra:** A forma de pagamento de crédito exige cartão ativo. Compras antes do dia de fechamento entram no ciclo corrente; compras no dia do fechamento ou depois entram no ciclo seguinte. Parcelas seguem ciclos mensais consecutivos: a primeira parcela preserva a data da compra original e as parcelas posteriores são lançadas na data de abertura da sua respectiva fatura (dia do fechamento anterior). Nos cards de resumo do cartão de crédito, a exibição prioritária privilegia faturas fechadas pendentes de pagamento antes de exibir a fatura do ciclo aberto.
* **Faturas:** O status passa de aberta para fechada automaticamente após a data de fechamento quando possuir saldo devedor acumulado (`valor_total > 0`). Caso a fatura atinja a data de fechamento sem nenhum lançamento ativo (`valor_total <= 0`), ela é automaticamente quitada com status `paga` sem gerar débito em conta bancária, impedindo que faturas zeradas fiquem retidas como pendências impagáveis. Da mesma forma, se lançamentos vinculados a uma fatura fechada forem cancelados ou excluídos reduzindo seu total a zero, o status da fatura transita imediatamente para `paga`. O vencimento ocorre no mesmo mês quando seu dia é posterior ao fechamento e no mês seguinte quando é igual ou anterior; vencimentos em fins de semana ou feriados bancários nacionais avançam para o próximo dia útil, segundo calendário interno versionado.
* **Limite:** Exceder o limite disponível gera alerta informativo, sem bloquear o lançamento. Cartões inativos não aceitam novas compras; histórico e faturas permanecem acessíveis.
* **Pagamento:** A fatura fechada é quitada integralmente por débito em conta bancária própria ativa. A operação é atômica e recusada se a conta não possuir saldo suficiente. A compra no crédito não debita conta bancária individualmente; a conta é afetada somente pelo pagamento consolidado da fatura.
* **Alocação de faturas e blindagem:** Toda compra no cartão é alocada a uma fatura específica informada ou sugerida no lançamento. Faturas com status `paga` são blindadas e nunca aceitam inclusão, alteração ou exclusão de compras; quando a data de compra pertencer a um ciclo já quitado, o sistema aplica fallback automático direcionando a compra para a próxima fatura aberta.
* **Resultado Esperado:** Previsibilidade do montante da fatura sem duplicar débitos em conta corrente antes do pagamento efetivo.

### 6.6. Módulo de Cadastros Básicos (Contas, Categorias, Investimentos e Meios de Pagamento)

* **Objetivo:** Estruturar a base cadastral de suporte aos lançamentos financeiros e posições patrimoniais.
* **Usuários Envolvidos:** Contas, categorias, investimentos e cartões pertencem ao usuário criador (`usuario_id`); contas bancárias e posições de investimentos podem ser compartilhadas seletivamente com outros usuários do Symo. Meios de pagamento seguem o catálogo global, com disponibilidade individual.
* **Ações Permitidas:**
  * O `dev` cria, edita e altera o status global dos meios de pagamento; cada usuário autenticado ativa/inativa opções para si.
  * Edições estruturais de contas bancárias e investimentos (nome, instituição/custodiante, cor, saldo inicial, conta vinculada, ativação/inativação, exclusão e gestão de convites/permissões de compartilhamento) são **exclusivas do proprietário**.
  * Tanto o proprietário quanto o participante ativo podem marcar individualmente a opção **"Exibir no Dashboard"** para cada conta bancária ou investimento a que tenham acesso.
  * **Trava de Conta Vinculada em Investimentos Compartilhados:** Um investimento pode ser compartilhado individualmente sem compartilhar a conta bancária vinculada (`conta_id`). Contudo, o participante só pode realizar movimentações ou ajustes no investimento (aporte, resgate, rendimento, atualização de valor, edição ou exclusão de movimentos) se possuir permissão `proprios` ou `total` no investimento **E** também possuir acesso ativo de lançamento (proprietário ou participante ativo com `proprios`/`total`) na conta bancária vinculada (`conta_id`). Caso não possua acesso de lançamento na conta bancária vinculada, os botões de movimentação em `/investimentos/{id}` ficam desabilitados (`disabled`) com *tooltip* explicativo no desktop e alerta informativo visível na página (mobile e desktop).
* **Resultado Esperado:** Padronização dos lançamentos financeiros e colaboração segura por recurso sem perda de governança pelo proprietário.

### 6.7. Módulo de Relatórios e Exportação CSV

* **Objetivo:** Disponibilizar extratos consolidados, relatórios analíticos de fluxo de caixa e exportação de dados para planilhas.
* **Usuários Envolvidos:** `admin` e `dev`, abrangendo lançamentos próprios e lançamentos de contas compartilhadas ativas dentro dos períodos válidos de participação (`compartilhamento_periodos`).
* **Ações Permitidas:** Consulta a relatórios por período, categoria (próprias e utilizadas em contas compartilhadas visíveis), conta (próprias e compartilhadas ativas, independentemente da marcação de exibição no Dashboard) e status, exibindo `Por: [Nome do Usuário]` na descrição; download instantâneo de arquivo estruturado em padrão CSV com separador `;` e codificação UTF-8 com BOM.
* **Resultado Esperado:** Extração fidedigna de relatórios com consistência total entre a tabela visualizada na tela e os dados exportados.

### 6.8. Módulo de Gestão de Usuários (Administrativo)

* **Objetivo:** Administrar contas de acesso da plataforma.
* **Usuários Envolvidos:** Exclusivamente `dev`.
* **Ações Permitidas:** Consultar, criar, alterar, inativar, redefinir senha e excluir usuários. O autocadastro é o caminho normal para usuários finais.
* **Resultado Esperado:** Operação global da plataforma sem ampliar o escopo financeiro individual do `dev`.

### 6.9. Módulo de Lixeira e Recuperação (*Soft Delete*)

* **Objetivo:** Proteger os dados contra exclusões acidentais e permitir restauração controlada.
* **Usuários Envolvidos:** Cada usuário autenticado consulta seus próprios registros excluídos e, enquanto for participante ativo (`compartilhamentos.status = 'ativo'`), também visualiza lançamentos (`transacoes`) e movimentações de investimento (`investimento_movimentos`) excluídos pertencentes a recursos compartilhados cujo registro ocorreu dentro dos seus períodos ativos de participação (`compartilhamento_periodos`). Se o usuário sair ou tiver o acesso revogado, registros daquela conta/investimento deixam imediatamente de aparecer na sua lixeira.
* **Ações Permitidas:**
  * **Proprietário do recurso:** pode restaurar e expurgar definitivamente qualquer item próprio ou vinculado à sua conta/investimento;
  * **Participante ativo com permissão `total`:** pode restaurar e expurgar definitivamente lançamentos/movimentações próprios e de outros usuários naquele recurso compartilhado (dentro de seus períodos ativos);
  * **Participante ativo com permissão `proprios`:** pode restaurar e expurgar definitivamente apenas lançamentos/movimentações de sua própria autoria; para itens de terceiros, os botões de ação ficam indisponíveis ("Somente leitura");
  * **Participante ativo com permissão `visualizar`:** apenas visualiza os itens excluídos dentro do período válido, sem permissão para restaurar ou expurgar;
  * Para movimentações de investimento compartilhado, a restauração e o expurgo exigem adicionalmente acesso ativo de lançamento na conta bancária vinculada (`conta_id`).
* **Resultado Esperado:** Segurança operacional e recuperação de dados respeitando rigorosamente o nível de permissão e o vínculo ativo de compartilhamento.

### 6.10. Módulo de Auditoria e Histórico

* **Objetivo:** Rastrear quem criou, alterou ou excluiu cada registo financeiro.
* **Usuários Envolvidos:** Exclusivamente `dev` para a trilha global.
* **Ações Permitidas:** Consulta a trilha de auditoria contendo dados anteriores e novos em formato JSON, data/hora exata, endereço IP e utilizador autor.
* **Resultado Esperado:** Transparência completa no uso colaborativo da plataforma.

### 6.11. Módulo de Configurações Globais do Sistema

* **Objetivo:** Separar preferências pessoais de operação global.
* **Usuários Envolvidos:** Todos para moeda, separadores e paginação; `dev` para identidade visual, migrations e GitHub Actions.
* **Ações Permitidas:** Preferências em `configuracoes_usuario`; parâmetros globais em `configuracoes` exclusivamente para `dev`.
* **Resultado Esperado:** Personalização individual sem vazar dados ou dar privilégio global ao `admin` comum.

---

## 7. Fora de Escopo

Os seguintes itens estão expressamente confirmados como **fora de escopo** desta primeira versão da aplicação:

1. **Anexo e Upload de Comprovantes em Lançamentos:** Não haverá armazenamento de PDFs, fotos de recibos ou notas fiscais anexadas a receitas e despesas.
2. **Metas Orçamentárias e Limites de Gastos por Categoria:** Não haverá definição de tetos de gastos com travas automáticas ou alertas de estouro de orçamento.
3. **Recorrência Contínua e Infinita:** Não haverá lançamentos com regras de repetição perpétua sem prazo determinado (o sistema suporta compras parceladas automáticas com número fechado de $N$ parcelas).
4. **Conciliação Bancária via OFX / Extratos:** Não haverá leitura, parsing ou importação automática de arquivos bancários nos formatos OFX, CSV bancário ou PDF.
5. **Integração Direta com APIs Bancárias (Open Finance):** Não haverá sincronização automática de saldos ou extratos bancários via webhooks ou APIs.
6. **Emissão de Boletos, Cobranças ou Gateways de Pagamento:** Não haverá emissão de cobranças, links de pagamento, integração com Stripe, Asaas, Mercado Pago ou geração de boletos.
7. **Conversão Multi-Moeda em Tempo Real:** A preferência de moeda/símbolo altera somente a exibição dos valores; não há conversão cambial nem moeda armazenada por lançamento.
8. **Compartilhamento amplo de todo o perfil financeiro:** O perfil financeiro permanece individual por padrão. A colaboração é estritamente seletiva por conta bancária ou posição de investimento, mediante convite e nível de permissão (`visualizar`, `proprios` ou `total`); não há compartilhamento automático de todas as entidades.
9. **Exportação Nativa em PDF com Layout Gráfico:** Não haverá gerador interno de relatórios em formato PDF (apenas exportação em formato tabular CSV).
10. **Envio Ativo de Notificações por E-mail (Lembretes de Vencimento):** Não haverá rotinas agendadas (Cron Jobs) para disparo de e-mails diários de contas a vencer.

---

## 8. Perfis de Usuário e Permissões

### 8.1. Perfil Administrador (`admin`)

* **Descrição:** Proprietário da própria conta financeira individual.
* **Permissões:** Acesso integral aos seus dados financeiros e preferências pessoais, além de participação nos recursos (`conta` ou `investimento`) que lhe forem compartilhados conforme o nível concedido (`visualizar`, `proprios` ou `total`). Não é administrador global da plataforma.
* **Ações Exclusivas:**
* Gestão de contas, categorias, cartões, investimentos, transações, transferências, relatórios e lixeira próprios; ativação/inativação individual de meios de pagamento;
* Atualização do próprio perfil, senha e avatar;
* Alteração de preferências individuais de moeda, separadores, paginação e visibilidade de recursos no próprio Dashboard;
* Gestão de convites, níveis de permissão e revogação de participantes nas contas bancárias e posições de investimento de sua propriedade, bem como aceite, recusa ou saída de recursos compartilhados por terceiros.



### 8.2. Perfil Técnico (`dev`) e Matriz de Permissões

* **Descrição:** Usuário técnico interno, criado pelo seed com `SYSTEM_DEV_*`. Além de operar a plataforma, possui seus próprios dados financeiros como qualquer usuário `admin`.
* **Permissões Globais:** Gestão de usuários, trilha de auditoria, identidade visual, status/migrations e GitHub Actions. Essas permissões administrativas não ampliam o escopo de dados financeiros: transações, transferências, contas, dashboard, relatórios e lixeira do `dev` seguem as mesmas regras de propriedade e compartilhamento explícito aplicáveis ao `admin`.

| Módulo / Ação | `admin` individual | `dev` | Participante (`visualizar`) | Participante (`proprios`) | Participante (`total`) |
| --- | --- | --- | --- | --- | --- |
| Visualizar Saldo Atual e Histórico (períodos ativos) | Próprios | Próprios | Sim (recurso compartilhado) | Sim (recurso compartilhado) | Sim (recurso compartilhado) |
| Controlar "Exibir no Dashboard" | Sim | Sim | Sim (para si) | Sim (para si) | Sim (para si) |
| Criar Receitas / Despesas na Conta | Próprias | Próprias | Não | Sim | Sim |
| Criar Movimentos no Investimento | Próprios | Próprios | Não | Sim (exige acesso de lançamento na conta vinculada) | Sim (exige acesso de lançamento na conta vinculada) |
| Editar / Excluir / Restaurar / Expurgar Lançamentos Próprios | Sim | Sim | Não | Sim (dentro de períodos ativos) | Sim (dentro de períodos ativos) |
| Editar / Excluir / Restaurar / Expurgar Lançamentos de Outros | Sim (em conta própria) | Sim (em conta própria) | Não | Não | Sim (dentro de períodos ativos) |
| Editar Dados Estruturais / Excluir Conta ou Investimento | Sim (próprios) | Sim (próprios) | Não | Não | Não |
| Gerenciar Convites e Permissões de Compartilhamento | Sim (próprios) | Sim (próprios) | Não (apenas Sair) | Não (apenas Sair) | Não (apenas Sair) |
| Transferências entre Contas | Contas próprias | Contas próprias | Não | Não | Não |
| Gerenciar Cartões e Faturas | Próprios | Próprios | Não | Não | Não |
| Ativar / Inativar Meios de Pagamento | Individual | Individual | — | — | — |
| Criar / Editar / Alterar Status Global de Meios | Não | Sim | — | — | — |
| Triagem e Gestão de Feedbacks | Não | Sim | — | — | — |
| Auditoria Global e Gestão de Usuários | Não | Sim | — | — | — |
| Configurações globais, logotipo e migrations | Não | Sim | — | — | — |

---

## 9. Recursos Estruturais do Sistema

### 9.1. Autenticação e Gestão de Sessão

* Autenticação com e-mail único e senha criptografada via algoritmo nativo BCRYPT (`password_hash` com *cost* 12).
* Destruição e invalidação imediata de sessão no logout.
* Tempo limite de inatividade de sessão de **60 minutos**, com expiração automática e redirecionamento para a tela de login.
* Proteção contra ataques de força bruta com bloqueio temporário de 15 minutos após 5 tentativas consecutivas de senha inválida por IP/E-mail.
* Revogação instantânea de acesso em caso de inativação de conta pelo `dev`.

### 9.2. Controle de Acesso Baseado em Papéis (RBAC)

* Validação estrita de autorização em duas camadas:
1. *Camada de Visualização (View):* Ocultação condicional de menus, botões e ações no front-end conforme o perfil do utilizador logado;
2. *Camada de Controle (Controller/Backend):* Verificação obrigatória em todas as rotas protegidas. Qualquer tentativa de requisição direta via GET/POST sem autorização resulta em erro `HTTP 403 Forbidden` e gravação imediata no log de segurança.



### 9.3. Auditoria e Rastreabilidade de Dados

* Todas as operações de criação, modificação de valores/datas/status e exclusão lógica de registros financeiros geram automaticamente uma entrada na tabela `audit_logs`.
* Gravação do estado anterior (*old_values*) e do estado posterior (*new_values*) no formato `JSON`, além do identificador do usuário autor, endereço IP, ação executada (`INSERT`, `UPDATE`, `SOFT_DELETE`, `RESTORE`, `PURGE`) e timestamp exato.

### 9.4. Exclusão Lógica (*Soft Delete*) e Lixeira

* Nenhuma movimentação financeira, conta ou categoria é apagada definitivamente do banco de dados na exclusão inicial.
* A aplicação utiliza as colunas `deleted_at` (timestamp da exclusão) e `deleted_by` (ID do usuário autor da exclusão).
* As consultas padrão do sistema incluem obrigatoriamente a cláusula `WHERE deleted_at IS NULL`.
* A lixeira filtra registros pelo proprietário para todos os perfis, inclusive `dev`; restauração e expurgo também ficam limitados aos registros próprios.

### 9.5. Sistema de Logs e Contingência em Arquivo

* Registro detalhado de exceções e erros em `erros_logs` quando o banco estiver disponível.
* **Mecanismo de Contingência:** Em runtime Vercel, a camada usa `error_log()`; em execução local/legada, pode gravar em `storage/logs/error.log`.
* Tratamento de falhas de segurança (`security_logs`) para tentativas de invasão, acessos negados (403), falhas repetidas de login e adulteração de tokens CSRF.

### 9.6. Configurações Globais Dinâmicas

* Preferências individuais ficam em `configuracoes_usuario`; configurações globais de plataforma ficam em `configuracoes` e são restritas ao `dev`.
* Mecanismo de fallback em código (`config/config.php`) garantindo o funcionamento do sistema caso a tabela esteja vazia ou inacessível.

### 9.7. Upload Seguro de Imagens

* Upload restrito a **Avatares de Usuários** e **Logotipo da Aplicação**.
* Limite máximo de arquivo: **2 MB**.
* Tipos aceitos incluem imagens validadas pelo servidor; SVG sanitizado é suportado no fluxo Blob quando aplicável.
* Validação rigorosa via `finfo`, renomeação segura e remoção do objeto anterior. O arquivo é gravado no Vercel Blob privado, não no disco persistente da Function.

### 9.8. Exportação Estruturada em CSV

* Geração nativa de arquivos CSV estruturados para extratos financeiros e relatórios de fluxo de caixa.
* Utilização de codificação UTF-8 com inclusão de BOM (`\xEF\xBB\xBF`) para compatibilidade perfeita com Microsoft Excel, LibreOffice Calc e Google Sheets, utilizando ponto-e-vírgula (`;`) como delimitador padrão de colunas.

---

## 10. Entidades do Sistema

### 10.1. Usuário (`User`)

* **Finalidade:** Representa os membros com acesso ao sistema.
* **Informações:** Nome, e-mail, hash de senha anulável para OAuth, `google_id` único anulável, perfil (`admin` ou `dev`), status, avatar Blob e timestamps.
* **Regras:** E-mail único; autocadastro cria `admin` ativo e dados padrão; inativação revoga acesso; o usuário não pode excluir/inativar a si próprio.

### 10.2. Conta Financeira (`Account`)

* **Finalidade:** Representa contas correntes, poupanças, contas de investimento ou carteiras de dinheiro físico.
* **Informações:** `usuario_id` proprietário, nome, instituição, tipo, saldos, preferência `exibir_dashboard`, cor, status, timestamps e soft delete.
* **Regras:** Saldo individual é atualizado por transação confirmada. A preferência `exibir_dashboard` controla a presença da conta em todo o Dashboard (Saldo Atual, Receitas, Despesas, Balanço, Gráficos e Compromissos Pendentes); contas legadas do tipo `investimento` são sempre excluídas do Saldo Atual, sem perder saldo próprio nem poder ser usadas em lançamentos e transferências. A conta pode ter participantes convidados e níveis de permissão (`compartilhamentos`) sem alterar o proprietário.

### 10.3. Categoria (`Category`)

* **Finalidade:** Classificação orçamentária das transações.
* **Informações:** Nome da categoria, tipo (`receita` ou `despesa`), ícone visual, cor hexadecimal, status (`ativa` ou `inativa`), timestamps e soft delete.
* **Regras:** Categorias não podem ter seu tipo alterado após o primeiro lançamento; exclusão lógica preserva integridade histórica dos relatórios.

### 10.4. Meio de Pagamento (`PaymentMethod`)

* **Finalidade:** Modalidade utilizada para liquidar as transações (ex: Dinheiro, Pix, Débito, Crédito, Boleto, Transferência).
* **Informações:** Nome, tipo de liquidação (imediata ou a prazo/fatura), status (`ativo` ou `inativo`), timestamps e soft delete.
* **Regras:** Catálogo global; o perfil `dev` cria, edita e inativa/reativa opções globalmente pelo status. Cada usuário autenticado ativa/inativa opções somente para si. A inativação global impede novos usos para todos, mas mantém o vínculo histórico e pode ser revertida pelo `dev`.

### 10.5. Cartão de Crédito (`CreditCard`)

* **Finalidade:** Representa um cartão de crédito com limite, fecho de fatura e vencimento.
* **Informações:** Nome do cartão, limite total de crédito, dia de fechamento da fatura, dia de vencimento da fatura, conta bancária padrão de débito vinculada, status, timestamps e soft delete.
* **Regras:** Calcula limite disponível com base nas faturas abertas e parcelas futuras.

### 10.6. Fatura de Cartão (`CreditCardInvoice`)

* **Finalidade:** Agrupamento mensal das despesas realizadas em determinado cartão de crédito.
* **Informações:** Cartão vinculado, mês/ano de competência, data de fechamento, data de vencimento, valor total acumulado, status (`aberta`, `fechada`, `paga`), data de pagamento e conta de liquidação.
* **Regras:** A liquidação da fatura gera automaticamente o débito do montante na conta corrente escolhida.

### 10.7. Transação Financeira (`Transaction`)

* **Finalidade:** Registos de movimentações financeiras de receitas e despesas.
* **Informações:** Tipo (`receita` ou `despesa`), descrição, valor monetário, data de competência/lançamento, data de vencimento, data de liquidação/pagamento, status (`pendente` ou `pago/recebido`), conta bancária vinculada, cartão de crédito vinculado (opcional), fatura vinculada (opcional), categoria, meio de pagamento, ID da compra parcelada agrupada (`installment_group_id`), número da parcela (`installment_number`), total de parcelas (`installment_total`), usuário autor do lançamento, observações, timestamps e soft delete.
* **Regras:** Transações pendentes não afetam o saldo real da conta; transações efetivadas debitam/creditam o saldo da conta imediatamente; compras parceladas geram registros individuais linkados por grupo. A edição de movimentações fora do cartão sincroniza a data da transação e seu vencimento; em compras no cartão (não pagas), a edição da data da compra atualiza `data_transacao` e reavalia automaticamente a fatura do ciclo e seu vencimento conforme o fechamento do cartão.

### 10.8. Transferência (`Transfer`)

* **Finalidade:** Registos de transferências de valores entre contas bancárias internas.
* **Informações:** Conta de origem, conta de destino, valor transferido, data da transferência, observação, usuário autor, IDs das transações de débito e crédito geradas, timestamps e soft delete.
* **Regras:** Execução atômica no banco (débito na origem + crédito no destino); não gera impacto em categorias de receitas ou despesas.

### 10.9. Auditoria (`AuditLog`)

* **Finalidade:** Rastreabilidade de alterações cadastrais e financeiras.
* **Informações:** Tabela auditada, ID do registro afetado, ação executada, valores anteriores (JSON), valores novos (JSON), ID do usuário autor, IP e timestamp.

### 10.10. Log de Segurança (`SecurityLog`)

* **Finalidade:** Rastreabilidade de incidentes de segurança e tentativas de acesso.
* **Informações:** Evento (ex: login falho, acesso 403, bloqueio de IP, CSRF inválido), e-mail informado, endereço IP, cabeçalho User-Agent, dados contextuais (JSON) e timestamp.

### 10.11. Configuração Global (`Setting`)

* **Finalidade:** Parâmetros operacionais e visuais do sistema.
* **Informações:** Chave única, valor textual, tipo de dado (`string`, `integer`, `boolean`, `json`), descrição e timestamp de atualização.

---

## 11. Modelo de Dados Atual e Evolução Proposta

### 11.1. Especificação das Tabelas e Campos

#### Tabela `usuarios`

> A nomenclatura física atual está em português. No PostgreSQL, identificadores usam `INTEGER GENERATED BY DEFAULT AS IDENTITY`, datas usam `TIMESTAMP` e valores monetários usam `NUMERIC(15,2)`; a adaptação MySQL legada preserva os conceitos equivalentes.

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `nome`: VARCHAR(120) NOT NULL
* `email`: VARCHAR(150) NOT NULL UNIQUE
* `senha`: VARCHAR(255) NULL, permitindo conta exclusivamente OAuth (Google)
* `google_id`: VARCHAR(255) UNIQUE NULL
* `perfil`: CHECK em `admin` ou `dev`; autocadastro cria `admin`
* `status`: ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo'
* `avatar`: VARCHAR(255) NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `deleted_at`: DATETIME NULL
* `deleted_by`: INT UNSIGNED NULL
* *Índices:* `idx_users_email (email)`, `idx_users_status (status)`, `idx_users_deleted_at (deleted_at)`

#### Tabela `contas`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `usuario_id`: INTEGER NOT NULL, FK para `usuarios`, proprietário da conta
* `name`: VARCHAR(100) NOT NULL
* `bank_name`: VARCHAR(100) NULL
* `type`: ENUM('corrente', 'poupanca', 'investimento', 'dinheiro', 'outros') NOT NULL DEFAULT 'corrente'
* `initial_balance`: DECIMAL(15,2) NOT NULL DEFAULT 0.00
* `current_balance`: DECIMAL(15,2) NOT NULL DEFAULT 0.00
* `exibir_dashboard`: BOOLEAN NOT NULL DEFAULT TRUE; preferência para exibir a conta no Dashboard (Saldo Atual, Receitas, Despesas, Balanço, Gráficos e Compromissos Pendentes), ignorada no Saldo Atual para contas legadas do tipo `investimento`
* `color`: VARCHAR(7) NOT NULL DEFAULT '#6F02FF'
* `status`: ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa'
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `deleted_at`: DATETIME NULL
* `deleted_by`: INT UNSIGNED NULL
* *Índices:* `idx_accounts_status (status)`, `idx_accounts_deleted_at (deleted_at)`

#### Tabela `categorias`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `usuario_id`: INTEGER NOT NULL, FK para `usuarios`
* `name`: VARCHAR(100) NOT NULL
* `type`: ENUM('receita', 'despesa') NOT NULL
* `icon`: VARCHAR(50) NOT NULL DEFAULT 'bi-tag'
* `color`: VARCHAR(7) NOT NULL DEFAULT '#793CFE'
* `status`: ENUM('ativa', 'inativa') NOT NULL DEFAULT 'ativa'
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `deleted_at`: DATETIME NULL
* `deleted_by`: INT UNSIGNED NULL
* *Índices:* `idx_categories_type (type)`, `idx_categories_status (status)`, `idx_categories_deleted_at (deleted_at)`

#### Tabela `meios_pagamento`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `name`: VARCHAR(80) NOT NULL
* `is_credit`: TINYINT(1) NOT NULL DEFAULT 0
* `status`: ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo'
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `deleted_at`: DATETIME NULL
* `deleted_by`: INT UNSIGNED NULL
* *Índices:* `idx_payment_methods_status (status)`, `idx_payment_methods_deleted_at (deleted_at)`

O catálogo de meios de pagamento é global para todos os usuários. Somente o perfil `dev` pode criar ou alterar o status global da opção.

#### Tabela `meios_pagamento_usuario`

* `usuario_id`: INTEGER NOT NULL, FK para `usuarios`.
* `meio_pagamento_id`: INTEGER NOT NULL, FK para `meios_pagamento`.
* `status`: ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo'; preferência individual de disponibilidade.
* *Chave primária:* (`usuario_id`, `meio_pagamento_id`).

Sem preferência registrada, a opção é considerada ativa para o usuário.

#### Tabela `cartoes_credito`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `usuario_id`: INTEGER NOT NULL, FK para `usuarios`
* `name`: VARCHAR(100) NOT NULL
* `credit_limit`: DECIMAL(15,2) NOT NULL DEFAULT 0.00
* `closing_day`: TINYINT UNSIGNED NOT NULL
* `due_day`: TINYINT UNSIGNED NOT NULL
* `default_account_id`: INT UNSIGNED NULL
* `color`: VARCHAR(7) NOT NULL DEFAULT '#3BD7D7'
* `status`: ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo'
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `deleted_at`: DATETIME NULL
* `deleted_by`: INT UNSIGNED NULL
* *Foreign Keys:* `fk_credit_cards_account (default_account_id) REFERENCES accounts(id) ON DELETE SET NULL`
* *Índices:* `idx_credit_cards_user_status (usuario_id, status, deleted_at)`, `idx_credit_cards_status (status)`, `idx_credit_cards_deleted_at (deleted_at)`

#### Tabela `faturas_cartao`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `credit_card_id`: INT UNSIGNED NOT NULL
* `reference_month`: TINYINT UNSIGNED NOT NULL
* `reference_year`: SMALLINT UNSIGNED NOT NULL
* `closing_date`: DATE NOT NULL
* `due_date`: DATE NOT NULL
* `total_amount`: DECIMAL(15,2) NOT NULL DEFAULT 0.00
* `status`: ENUM('aberta', 'fechada', 'paga') NOT NULL DEFAULT 'aberta'
* `paid_at`: DATETIME NULL
* `payment_account_id`: INT UNSIGNED NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* *Foreign Keys:*
* `fk_invoices_card (credit_card_id) REFERENCES credit_cards(id) ON DELETE RESTRICT`
* `fk_invoices_account (payment_account_id) REFERENCES accounts(id) ON DELETE SET NULL`
* *Índices:* `idx_invoices_card_period (credit_card_id, reference_year, reference_month)`, `idx_invoices_status (status)`

#### Tabela `transacoes`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `user_id`: INT UNSIGNED NOT NULL
* `type`: ENUM('receita', 'despesa') NOT NULL
* `description`: VARCHAR(255) NOT NULL
* `amount`: DECIMAL(15,2) NOT NULL
* `transaction_date`: DATE NOT NULL
* `due_date`: DATE NOT NULL
* `payment_date`: DATE NULL
* `status`: ENUM('pendente', 'pago', 'recebido') NOT NULL DEFAULT 'pendente'
* `account_id`: INT UNSIGNED NULL
* `category_id`: INT UNSIGNED NOT NULL
* `payment_method_id`: INT UNSIGNED NOT NULL
* `credit_card_id`: INT UNSIGNED NULL
* `invoice_id`: INT UNSIGNED NULL
* `installment_group_id`: VARCHAR(64) NULL
* `installment_number`: TINYINT UNSIGNED NULL DEFAULT 1
* `installment_total`: TINYINT UNSIGNED NULL DEFAULT 1
* `notes`: TEXT NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `deleted_at`: DATETIME NULL
* `deleted_by`: INT UNSIGNED NULL
* *Foreign Keys:*
* `fk_trans_user (user_id) REFERENCES users(id) ON DELETE RESTRICT`
* `fk_trans_account (account_id) REFERENCES accounts(id) ON DELETE SET NULL`
* `fk_trans_category (category_id) REFERENCES categories(id) ON DELETE RESTRICT`
* `fk_trans_payment_method (payment_method_id) REFERENCES payment_methods(id) ON DELETE RESTRICT`
* `fk_trans_credit_card (credit_card_id) REFERENCES credit_cards(id) ON DELETE SET NULL`
* `fk_trans_invoice (invoice_id) REFERENCES credit_card_invoices(id) ON DELETE SET NULL`
* *Índices de Alto Desempenho:*
* `idx_trans_user_id (user_id)`
* `idx_trans_date (transaction_date)`
* `idx_trans_due_date (due_date)`
* `idx_trans_status (status)`
* `idx_trans_type (type)`
* `idx_trans_account (account_id)`
* `idx_trans_category (category_id)`
* `idx_trans_installment (installment_group_id)`
* `idx_trans_deleted_at (deleted_at)`
* `idx_trans_user_dashboard_composite (user_id, deleted_at, status, due_date, type)`

#### Tabela `transferencias`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `user_id`: INT UNSIGNED NOT NULL
* `source_account_id`: INT UNSIGNED NOT NULL
* `destination_account_id`: INT UNSIGNED NOT NULL
* `amount`: DECIMAL(15,2) NOT NULL
* `transfer_date`: DATE NOT NULL
* `notes`: TEXT NULL
* `source_transaction_id`: INT UNSIGNED NULL
* `destination_transaction_id`: INT UNSIGNED NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `deleted_at`: DATETIME NULL
* `deleted_by`: INT UNSIGNED NULL
* *Foreign Keys:*
* `fk_transf_user (user_id) REFERENCES users(id) ON DELETE RESTRICT`
* `fk_transf_src (source_account_id) REFERENCES accounts(id) ON DELETE RESTRICT`
* `fk_transf_dst (destination_account_id) REFERENCES accounts(id) ON DELETE RESTRICT`
* *Índices:* `idx_transfers_user_id (user_id)`, `idx_transfers_date (transfer_date)`, `idx_transfers_deleted_at (deleted_at)`

#### Tabela `auditoria_logs`

* `id`: BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `user_id`: INT UNSIGNED NULL
* `table_name`: VARCHAR(64) NOT NULL
* `record_id`: INT UNSIGNED NOT NULL
* `action`: ENUM('INSERT', 'UPDATE', 'SOFT_DELETE', 'RESTORE', 'PURGE') NOT NULL
* `old_values`: JSON NULL
* `new_values`: JSON NULL
* `ip_address`: VARCHAR(45) NOT NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* *Foreign Keys:* `fk_audit_user (user_id) REFERENCES users(id) ON DELETE SET NULL`
* *Índices:* `idx_audit_user_id (user_id)`, `idx_audit_table_record (table_name, record_id)`, `idx_audit_created_at (created_at)`

#### Tabela `seguranca_logs`

* `id`: BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `event`: VARCHAR(80) NOT NULL
* `email`: VARCHAR(150) NULL
* `ip_address`: VARCHAR(45) NOT NULL
* `user_agent`: VARCHAR(255) NULL
* `context`: JSON NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* *Índices:* `idx_sec_event (event)`, `idx_sec_ip (ip_address)`, `idx_sec_created_at (created_at)`

#### Tabela `sessoes`

* `id`: VARCHAR(128) PRIMARY KEY
* `user_id`: INT UNSIGNED NULL, FK para `usuarios`
* `payload`: TEXT NOT NULL
* `last_activity`: INT UNSIGNED NOT NULL
* `ip_address`: VARCHAR(45) NULL
* `user_agent`: VARCHAR(255) NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* *Índices:* `idx_sessoes_last_activity (last_activity)`, `idx_sessoes_user_id (user_id)`

#### Tabela `configuracoes` (Globais)

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `setting_key`: VARCHAR(80) NOT NULL UNIQUE
* `setting_value`: TEXT NULL
* `type`: ENUM('string', 'integer', 'boolean', 'json') NOT NULL DEFAULT 'string'
* `description`: VARCHAR(255) NULL
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* *Índice:* `idx_settings_key (setting_key)`

#### Tabela `configuracoes_usuario` (Preferências Pessoais)

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `usuario_id`: INT UNSIGNED NOT NULL, FK para `usuarios`
* `chave`: VARCHAR(80) NOT NULL
* `valor`: TEXT NULL
* `tipo`: ENUM('string', 'integer', 'boolean', 'json') NOT NULL DEFAULT 'string'
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* *Restrição:* UNIQUE (`usuario_id`, `chave`)
* *Índice:* `idx_config_user_key (usuario_id, chave)`

#### Tabela `migrations`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `migration`: VARCHAR(255) NOT NULL UNIQUE
* `batch`: INT UNSIGNED NOT NULL
* `executed_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP

#### Tabela `feedback`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `usuario_id`: INT UNSIGNED NOT NULL, FK para `usuarios`
* `texto`: TEXT NOT NULL (entre 10 e 3.000 caracteres)
* `tela`: VARCHAR(100) NOT NULL
* `tipo`: ENUM('correcao', 'melhoria', 'duvida') NOT NULL
* `imagens`: JSON NULL (array de URLs privadas do Blob)
* `status`: ENUM('novo', 'em_analise', 'concluido', 'descartado') NOT NULL DEFAULT 'novo'
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* *Índices:* `idx_feedback_usuario (usuario_id)`, `idx_feedback_status (status)`

#### Tabela `investimentos`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `usuario_id`: INT UNSIGNED NOT NULL, FK para `usuarios`
* `conta_id`: INT UNSIGNED NOT NULL, FK para `contas`
* `nome`: VARCHAR(100) NOT NULL
* `custodiante`: VARCHAR(100) NULL
* `classe`: ENUM('renda_fixa', 'renda_variavel', 'fundos', 'previdencia', 'criptoativos', 'outros', 'nao_informado') NOT NULL DEFAULT 'nao_informado'
* `finalidade`: VARCHAR(100) NULL
* `valor_atual`: DECIMAL(15,2) NOT NULL DEFAULT 0.00
* `data_inicio`: DATE NOT NULL
* `status`: ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo'
* `exibir_dashboard`: BOOLEAN NOT NULL DEFAULT TRUE; controla se o valor atual da posição é somado na linha "Investimentos" do card de Saldo Atual no Dashboard do proprietário
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `excluido_em`: DATETIME NULL
* `excluido_por`: INT UNSIGNED NULL, FK para `usuarios`
* *Índices:* `idx_investimentos_user_status (usuario_id, status)`, `idx_investimentos_conta (conta_id)`, `idx_investimentos_excluido_em (usuario_id, excluido_em)`

#### Tabela `investimento_movimentos`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `usuario_id`: INT UNSIGNED NOT NULL, FK para `usuarios`
* `investimento_id`: INT UNSIGNED NOT NULL, FK para `investimentos`
* `conta_id`: INT UNSIGNED NOT NULL, FK para `contas`
* `tipo`: ENUM('aporte', 'resgate', 'rendimento', 'atualizacao_valor') NOT NULL
* `valor`: DECIMAL(15,2) NOT NULL
* `data_movimento`: DATE NOT NULL
* `observacao`: TEXT NULL
* `created_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `updated_at`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* `excluido_em`: DATETIME NULL
* `excluido_por`: INT UNSIGNED NULL, FK para `usuarios`
* *Índices:* `idx_invest_mov_user_invest (usuario_id, investimento_id)`, `idx_invest_mov_date (data_movimento)`

#### Tabela `compartilhamentos`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `recurso_tipo`: CHECK / ENUM('conta', 'investimento') NOT NULL
* `recurso_id`: INT UNSIGNED NOT NULL (ID em `contas` ou `investimentos`)
* `proprietario_id`: INT UNSIGNED NOT NULL, FK para `usuarios`
* `participante_id`: INT UNSIGNED NOT NULL, FK para `usuarios`
* `permissao`: CHECK / ENUM('visualizar', 'proprios', 'total') NOT NULL DEFAULT 'visualizar'
* `status`: CHECK / ENUM('pendente', 'ativo', 'recusado', 'revogado', 'saiu') NOT NULL DEFAULT 'pendente'
* `exibir_dashboard`: BOOLEAN NOT NULL DEFAULT TRUE; preferência individual do participante para exibição no seu próprio Dashboard
* `criado_em`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `atualizado_em`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
* *Restrição única:* `uq_compartilhamento_recurso_participante (recurso_tipo, recurso_id, participante_id)`
* *Índices:* `idx_compartilhamentos_participante_status (participante_id, status, recurso_tipo)`, `idx_compartilhamentos_recurso_status (recurso_tipo, recurso_id, status)`, `idx_compartilhamentos_proprietario (proprietario_id)`

#### Tabela `compartilhamento_periodos`

* `id`: INT UNSIGNED AUTO_INCREMENT PRIMARY KEY
* `compartilhamento_id`: INT UNSIGNED NOT NULL, FK para `compartilhamentos` (`ON DELETE CASCADE`)
* `aceito_em`: DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
* `encerrado_em`: DATETIME NULL (preenchido ao revogar ou sair; `NULL` enquanto o ciclo atual estiver ativo)
* *Índices:* `idx_comp_periodos_compartilhamento (compartilhamento_id)`, `idx_comp_periodos_janela (compartilhamento_id, aceito_em, encerrado_em)`

A tabela `compartilhamento_periodos` registra cada janela `[aceito_em, encerrado_em]` em que o participante esteve ativo no recurso. Se o participante sair ou for revogado e posteriormente for reconvidado e aceitar novamente, uma nova janela é aberta, preservando a visibilidade dos lançamentos/movimentações ocorridos durante o primeiro período e durante o novo período, mantendo invisível o intervalo em que esteve fora.

---

### 11.2. Estratégia de Migrations do Projeto

1. **Objetivo:** Automatizar tabelas, índices e restrições sem intervenção manual no banco remoto.
2. **Localização Segura:** Todos os scripts de migration residem em `database/migrations/`, bloqueados para acesso web via `.htaccess`.
3. **Mecanismo de Controle de Execução:**
* A tabela `migrations` rastreia o histórico de cada arquivo executado com sucesso.
* Antes de executar qualquer migração, o sistema verifica se o nome do arquivo já consta na tabela `migrations`. Se já tiver sido executado, o arquivo é ignorado, evitando duplicações ou erros de integridade.


4. **Execução Controlada:**
* **Via CLI:** `php migrate.php`, `--status`, `--seed` e `--fresh --confirmar` em ambiente com `pdo_pgsql`.
* **Via GitHub Actions:** Workflow manual `database-migrations.yml`, com Secret `NEON_DATABASE_URL`. O painel do `dev` só dispara `status`, `migrate` e `seed`; `fresh` exige confirmação `RESETAR` diretamente no workflow.



---

## 12. Módulos e Telas

### 12.1. Tela de Login, Cadastro e Recuperação (`/login`, `/registrar`, `/esqueci-senha`)

* **Objetivo:** Ponto de entrada do sistema para identificação de credenciais.
* **Usuários:** Todos (público não autenticado).
* **Campos/Informações:** Login por e-mail e senha, autenticação social Google OAuth 2.0, link de autocadastro com tela de validação por código numérico de 6 dígitos (`/verificar-email`), e recuperação funcional de senha via formulário (`/esqueci-senha`) com link seguro de uso único (`/redefinir-senha`). Não existe "lembrar de mim".
* **Estados:** Formulário inicial, estado de carregamento do botão com indicador visual (*spinner*), alerta de credenciais inválidas ou conta inativada, e aviso de bloqueio temporário por excesso de tentativas.
* **Aderência ao Design System:** Layout limpo com fundo `Surface` (`#FAF9F9`), card centralizado em elevação tonal `Surface-Container-Lowest` (`#FFFFFF`), borda sutil de 1px `Neutral 300` e cantos arredondados de 16px.

### 12.2. Dashboard Principal (`/dashboard`)

* **Objetivo:** Central de comando com métricas em tempo real, Saldo Atual e previsibilidade financeira.
* **Usuários:** Usuários autenticados, com dados filtrados por `usuario_id`.
* **Informações e Componentes:**
* Seletor de Período (Mês e Ano corrente) e filtro rápido de conta;
* 4 Cards de Indicadores Principais (KPIs com numerais tabulares):
1. Saldo Atual (somatório das contas ativas incluídas pelo usuário, exceto as do tipo `investimento`), com o total investido exibido abaixo;
2. Total de Receitas Realizadas no Mês;
3. Total de Despesas Pagas no Mês;
4. Balanço Líquido Mensal (com badge semântico verde para positivo ou vermelho para negativo).


* Gráfico 1: Evolução Financeira Mensal (Chart.js - Barras/Linhas em Electric Violet e Deep Lavender);
* Gráfico 2: Despesas por Categoria (Chart.js - Rosca/Donut com paleta customizada);
* Tabela/Widget de Contas a Vencer nos Próximos 7 Dias (com destaque visual de urgência);
* Widget de Faturas de Cartão de Crédito (Limite utilizado vs. Disponível).


* **Ações:** Botões de ação rápida no cabeçalho (+ Nova Receita, + Nova Despesa, + Transferência).

### 12.3. Módulo de Transações (`/transacoes`)

* **Objetivo:** Listagem geral, busca filtrada, auditoria e manutenção de receitas e despesas.
* **Usuários:** `admin` e `dev`, cada um no próprio escopo financeiro.
* **Filtros e Buscas:** Período de datas (de/até), Tipo (Receita/Despesa), Categoria, Conta Financeira, Meio de Pagamento, Status (Pendente/Pago/Recebido) e Busca textual por descrição.
* **Tabela de Dados:** Alta densidade com linhas zebradas sutis (`Surface-Container-Low`), colunas para Data, Tipo (badge semântico), Descrição (com identificação da parcela em badge separado, como `1/12`), Categoria, Conta/Cartão, Valor (numerais tabulares), Status e Botões de Ação (Visualizar Detalhes, Editar, Excluir).
* **Modais Interativos:**
* Modal de Lançamento de Receita;
* Modal de Lançamento de Despesa (forma de pagamento determina seleção de conta ou cartão, campo Data da Compra e opção de parcelamento);
* Modal de Detalhes da Transação (exibindo autor, histórico de edições e logs de auditoria para Administrador).



### 12.4. Módulo de Contas Bancárias (`/contas`)

* **Objetivo:** Gestão de instituições financeiras, caixas e saldos.
* **Usuários:** Proprietário da conta e participantes ativos com compartilhamento concedido (`visualizar`, `proprios` ou `total`).
* **Informações:** Cards de Saldo Atual e de Investimentos com textos explicativos sobre o valor exibido, seguidos da relação de contas com tipo, saldo individual e badge de status. O Saldo Atual exclui contas de investimento e contas desmarcadas; o card de Investimentos exibe o total investido (posições ativas da aba Investimentos mais contas legadas do tipo `investimento`). Novas contas não podem ser do tipo `investimento`; contas com posições ou movimentos de investimento vinculados não podem ser excluídas. Modal de criação e edição com seletor de cor personalizada.

### 12.5. Módulo de Cartões de Crédito e Faturas (`/cartoes`)

* **Objetivo:** Gestão de cartões, limites e fechamento/pagamento de faturas mensais.
* **Usuários:** `admin` e `dev`, cada um no próprio escopo financeiro.
* **Informações:** Card visual do cartão com limite total, limite disponível (barra de progresso), dia de fecho e dia de vencimento. Tabela de faturas históricas com status (Aberta, Fechada, Paga); faturas fechadas podem ser pagas integralmente em conta bancária ativa com saldo suficiente. O fechamento ocorre automaticamente conforme o calendário do cartão.

### 12.6. Módulo de Transferências (`/transferencias`)

* **Objetivo:** Registro e extrato de transferências internas entre contas.
* **Usuários:** `admin` e `dev`, cada um no próprio escopo financeiro.
* **Informações:** Formulário simples com seleção de Conta de Origem, Conta de Destino, Valor, Data e Observação. Tabela histórica das transferências com identificação das contas envolvidas e autor da movimentação.

### 12.7. Módulo de Categorias e Meios de Pagamento (`/categorias`, `/meios-pagamento`)

* **Objetivo:** Cadastro e parametrização das classificações financeiras.
* **Estado atual:** `admin` e `dev` administram os próprios cadastros.
* **Evolução dos meios de pagamento:** catálogo global; criação e alteração de status global exclusivas do `dev`, incluindo reativação pela listagem. Cada usuário, inclusive `dev`, controla apenas a própria disponibilidade individual. A inativação global ou individual impede novos lançamentos no escopo correspondente, preservando os históricos.
* **Informações:** Listagens tabulares com badges de cores, ícones associados, tipo e estado de disponibilidade.

### 12.8. Módulo de Relatórios e Exportação (`/relatorios`)

* **Objetivo:** Emissão de extratos consolidados, análise de fluxo de caixa e exportação para planilhas.
* **Usuários:** `admin` e `dev`, cada um no próprio escopo financeiro.
* **Informações:** Painel de filtros obrigatórios de período (Mês/Ano ou Intervalo Personalizado), agrupamentos opcionais por categoria, conta ou meio de pagamento, tabela analítica consolidada e botão destacado de "Exportar para CSV".

### 12.9. Módulo de Usuários (`/usuarios`)

* **Objetivo:** Administração de contas de acesso ao sistema compartilhado.
* **Usuários:** Exclusivo `dev`.
* **Informações:** Listagem de usuários com avatar, nome, e-mail, perfil (badges para Admin e Dev), status e ações (Editar Perfil, Inativar/Reativar, Redefinir Senha).

### 12.10. Módulo de Lixeira do Sistema (`/lixeira`)

* **Objetivo:** Auditoria e recuperação de itens excluídos logicamente.
* **Usuários:** Registros próprios para todos os perfis, inclusive `dev`.
* **Informações:** Abas separadas para Transações Excluídas, Categorias Excluídas e Contas Excluídas. Tabela detalhada informando data da exclusão, usuário que excluiu, dados originais e botões de ação: "Restaurar" e "Excluir Definitivamente".

### 12.11. Módulo de Auditoria (`/auditoria`)

* **Objetivo:** Inspeção de segurança e conformidade das ações executadas.
* **Usuários:** Exclusivo `dev`.
* **Informações:** Tabela com busca avançada por tabela, ação (`INSERT`, `UPDATE`, `SOFT_DELETE`, `RESTORE`), usuário e período. Modal com visualizador JSON lado a lado (*Diff* entre dados antigos e novos).

### 12.12. Módulo de Configurações Pessoais (`/configuracoes`)

* **Objetivo:** Centralizar as preferências pessoais de exibição de cada usuário, mantendo o perfil do usuário em `/perfil` e a gestão técnica de atualizações/migrations em `/sistema`.
* **Usuários:** Todos os usuários autenticados (incluindo `admin` e `dev`, cada um no próprio escopo pessoal em `configuracoes_usuario`).
* **Informações e Componentes:**
  * **Preferências Pessoais de Exibição:** Símbolo da moeda usado apenas na exibição, separadores de milhar/decimal e quantidade padrão de itens por página nas listagens (`configuracoes_usuario`). Não há conversão cambial;
  * **Identidade Fixa do Produto:** A identidade visual e o logotipo oficiais do Symo são padronizados em assets vetoriais estáticos (`public/img/`), sem campos corporativos legados ("Nome da Empresa") nem upload de logotipo customizado.
* **Fuso horário:** Não é uma configuração editável neste módulo. O valor técnico usado pelo runtime PHP vem da variável de ambiente `APP_TIMEZONE`.

### 12.13. Módulo de Perfil do Usuário (`/perfil`)

* **Objetivo:** Permitir que cada usuário gerencie os dados do próprio perfil e suas credenciais.
* **Usuários:** Todos os usuários autenticados, restritos ao próprio registro.
* **Navegação:** Exibir o item **Perfil** dentro da seção **Administração**, imediatamente abaixo de **Configurações**, disponível a todos os usuários autenticados e vinculado à rota `/perfil`. Não criar uma seção de navegação separada para Perfil.
* **Informações e Componentes:** Formulário para alteração do nome, e-mail e avatar, além da alteração de senha. O avatar usa upload privado pelo Vercel Blob, com pré-visualização instantânea. A troca de senha exige senha atual, nova senha com mínimo de 8 caracteres e confirmação.
* **Validação do e-mail:** Exigir formato válido, máximo de 150 caracteres e unicidade entre usuários, normalizando espaços externos e letras maiúsculas/minúsculas. Não exigir confirmação ou verificação por e-mail.
* **Segurança:** A alteração deve ser autorizada no backend e limitada ao usuário autenticado; formulários mutáveis exigem CSRF.

### 12.14. Consulta de Feedbacks Recebidos (`/feedbacks`)

* **Objetivo:** Permitir a triagem operacional das sugestões, dúvidas e correções enviadas pelos usuários.
* **Usuários:** Exclusivamente o perfil `dev`, com autorização também validada no Controller.
* **Informações:** Tabela paginada em ordem cronológica decrescente com autor, data, tela de origem, tipo, mensagem, imagens, status e ações. Feedback novo recebe status `novo`; `concluido` é exibido como **Concluído**.
* **Ações:** O `dev` pode mudar o status para `em_analise` (Em análise) ou `concluido` (Concluído) usando botões compactos lado a lado. A alteração exige CSRF e gera evento de auditoria. O texto e as imagens podem ser ampliados para leitura.
* **Segurança:** A leitura das imagens passa por rota autenticada exclusiva do `dev`; URLs privadas e credenciais do Vercel Blob não são expostas à interface.

### 12.15. Módulo de Gestão do Sistema (`/sistema`)

* **Objetivo:** Centralizar o controle seguro de atualizações, execução atômica de migrations antes do deploy em produção, histórico consolidado de releases e diagnóstico do ambiente.
* **Usuários:** Exclusivamente o perfil técnico `dev`, protegido por `AuthHelper::requireDev()` e exibido na seção Administração da navegação desktop e mobile.
* **Fluxo de Deploy Controlado:** O auto-deploy de produção por push na branch `main` permanece desativado (`vercel.json` com `git.deploymentEnabled.main = false`). Novas versões são publicadas exclusivamente mediante autorização do `dev` no painel, acionando o workflow `.github/workflows/system-update.yml`, que ativa o Modo Atualização, aplica as migrations pendentes no PostgreSQL/Neon e, somente após 100% de sucesso, dispara o Deploy Hook da Vercel.
* **Abas e Componentes:**
  * **Atualizações e Migrations:** Exibe a versão atual (`CHANGELOG.md`), SHA ativo, comparativo de commits pendentes na `main` via API do GitHub (com versão associada no `CHANGELOG.md`), indicador de migrations pendentes, botão **"Autorizar e Atualizar Sistema"**, operações auxiliares de banco e modal de logs do GitHub Actions;
  * **Histórico de Atualizações:** Consulta consolidada da tabela `atualizacoes_sistema` contendo data/hora, versão anterior/alvo, SHA alvo, status (`solicitada`, `migrando`, `implantando`, `concluida`, `falhou`), autor da autorização, commits e migrations do lote;
  * **Diagnóstico e Ambiente:** Testes ativos de conectividade e latência para PostgreSQL/Neon (`SELECT 1` e SSL), proxy autenticado do Vercel Blob (`health`), GitHub Actions API e Runtime PHP (versão, timezone, limites e extensões essenciais), sem expor segredos ou tokens.
* **Guardião de Contingência (HTTP 503):** No bootstrap (`index.php`), o `SystemGatekeeperHelper` verifica se o Modo Atualização está ativo ou se há migrations no código ainda não aplicadas no banco. Nesse caso, usuários comuns visualizam a página amigável HTTP 503 (*"O Symo está sendo atualizado. Voltamos em alguns instantes."*), enquanto o perfil `dev` mantém acesso livre e controle manual de emergência. Na primeira requisição do código novo (SHA alvo), o Modo Atualização é encerrado automaticamente e o registro no histórico é marcado como `concluida`.

---

## 13. Fluxos Funcionais

### 13.1. Fluxo de Lançamento de Despesa Parcelada

1. **Perfil:** Usuário autorizado no próprio escopo ou participante ativo de conta bancária compartilhada com permissão de lançamento (`proprios` ou `total`). Compras no cartão de crédito permanecem restritas às contas e cartões próprios.
2. **Pré-condições:** Estar autenticado; existirem categorias de despesa e contas/cartões cadastrados e ativos.
3. **Passo a Passo:**
* O utilizador clica em "+ Nova Despesa" no Dashboard ou na tela de Transações;
* Seleciona a opção "Compra Parcelada" e informa a quantidade desejada de parcelas;
* Preenche descrição, valor total, categoria, meio de pagamento, cartão vinculado e data da primeira parcela;
* O sistema calcula o valor base de cada parcela. Eventual diferença de centavos é ajustada na primeira parcela;
* O backend valida o CSRF e os campos, gera um identificador único de grupo e cria atomicamente os lançamentos correspondentes às parcelas, calculando as datas de vencimento subsequentes;
* O usuário submete o formulário;
* Se a transação for em Cartão de Crédito, cada parcela é vinculada à sua respetiva fatura mensal (`credit_card_invoices`).


4. **Resultado:** As parcelas são criadas e visíveis no extrato futuro e nas faturas correspondentes.
5. **Auditoria:** A operação gera o registro de auditoria correspondente.

### 13.2. Fluxo de Transferência entre Contas

1. **Perfil:** Proprietário das duas contas no estado atual.
2. **Pré-condições:** Haver pelo menos duas contas bancárias ativas cadastradas.
3. **Passo a Passo:**
* O utilizador acessa o modal de "+ Transferência";
* Seleciona as contas de origem e destino;
* Informa o valor, a data e uma observação opcional;
* O sistema valida contas distintas, valor positivo, propriedade das duas contas e saldo suficiente na origem;
* O backend inicia uma transação PDO (`beginTransaction`);
* Cria o registro mestre na tabela `transfers`;
* Debita a conta de origem e credita a conta de destino pelo mesmo valor, sob a mesma transação atômica;
* Executa o `commit` da transação no banco de dados.


4. **Resultado:** Os saldos das contas são atualizados instantaneamente e o histórico de transferência fica registrado.
5. **Erros Possíveis:** Falha de banco (executa `rollBack`), contas idênticas (retorna erro de validação).

### 13.3. Fluxo de Fechamento e Pagamento de Fatura de Cartão

1. **Perfil:** Proprietário do cartão e da conta de pagamento.
2. **Pré-condições:** Existir fatura fechada com valor consolidado positivo e conta bancária ativa com saldo igual ou superior ao total.
3. **Passo a Passo:**
* Ao consultar ou operar faturas, o sistema atualiza o status para `fechada` quando a data de fechamento já passou e o valor consolidado é superior a zero; se a fatura não possuir lançamentos ativos (`valor_total <= 0`), ela é quitada automaticamente com status `paga` sem débito em conta bancária;
* O utilizador seleciona uma fatura fechada, uma conta bancária ativa e a data de pagamento;
* O backend bloqueia a fatura durante a operação atômica, recalcula seu total e valida novamente o saldo da conta;
* Se houver saldo suficiente, debita o total consolidado, marca a fatura e as compras vinculadas como pagas e registra a conta de pagamento na fatura;
* O limite utilizado é liberado após a quitação. Compras vinculadas não recebem a conta usada no pagamento, evitando que sua edição, exclusão ou restauração contabilize novamente o débito consolidado;
* A operação é auditada e confirmada integralmente; em caso de saldo insuficiente ou falha, nenhuma alteração financeira parcial permanece.


4. **Resultado:** Fatura liquidada, saldo bancário debitado e limite do cartão liberado.

### 13.4. Fluxo de Exclusão Lógica e Restauração via Lixeira

1. **Perfil de Exclusão:** Cada usuário, inclusive `dev`, opera somente no próprio escopo.
2. **Perfil de Restauração:** Cada usuário restaura somente seus próprios registros.
3. **Passo a Passo:**
* O utilizador solicita a exclusão de uma transação confirmada;
* O sistema executa o *Soft Delete*, gravando `deleted_at = NOW()` e `deleted_by = ID_USER`;
* Se a transação excluída estava com status `pago`/`recebido`, o sistema reverte o impacto financeiro no saldo da conta correspondente;
* O Administrador acessa a tela `/lixeira`, localiza a transação e clica em "Restaurar";
* O sistema limpa as colunas `deleted_at` e `deleted_by`, reprocessa o impacto no saldo da conta e grava evento `RESTORE` na auditoria.


4. **Resultado:** Registro restaurado com consistência financeira total.

---

## 14. Validações e Regras de Negócio

### 14.1. Validações Gerais de Dados

* **Valores Monetários:** Devem ser estritamente positivos ($> 0.00$), com precisão de 2 casas e armazenamento em `NUMERIC(15,2)` no PostgreSQL.
* **Datas:** Não é permitido o lançamento de transações com formatos inválidos. Datas de vencimento devem ser coerentes com o ciclo da movimentação.
* **Sanitização de Strings:** Toda entrada textual é sanitizada contra espaços excessivos e tags HTML. Toda saída renderizada nas Views passa obrigatoriamente por `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')`.
* **Proteção contra CSRF:** Todo formulário HTML mutável deve incluir um token anti-CSRF oculto (`<?= CsrfHelper::inputField() ?>` renderizando `<input type="hidden" name="csrf_token" value="...">`). Para requisições assíncronas em JavaScript (`fetch`/`AJAX`), o token ativo é disponibilizado na meta tag `<meta name="csrf-token" content="<?= CsrfHelper::getToken() ?>">` no layout mestre e enviado via corpo (`csrf_token`) ou cabeçalho HTTP (`X-CSRF-TOKEN`), sendo validado obrigatoriamente pelo Controller antes do processamento.

### 14.2. Regras de Negócio Específicas

1. **Transações Pendentes vs. Realizadas:**
* Transações bancárias com status `pendente` (a pagar ou a receber) não afetam o saldo da conta;
* Receitas recebidas e despesas pagas fora do crédito afetam a conta vinculada;
* Compras de cartão de crédito não afetam individualmente o saldo de conta, mesmo após serem marcadas como pagas pela quitação da fatura; o débito real é o pagamento consolidado da fatura.
2. **Edição de Transações Realizadas:** Caso o usuário altere o valor ou a conta de uma transação bancária já efetivada, o sistema reverte o saldo antigo e aplica o novo saldo em transação atômica. Compras de cartão seguem as regras de fatura e não geram ajuste bancário individual.
3. **Regra de Parcelamento:** O somatório de todas as $N$ parcelas geradas deve ser matematicamente idêntico ao valor total informado no formulário. Quaisquer frações residuais de centavos geradas pela divisão devem ser somadas à primeira parcela. Cada parcela avança um mês a partir da data ancorada, usando o último dia quando o mês não possuir o dia original.
4. **Exclusão de Contas e Categorias com Histórico:** Não é permitida a exclusão física (*Hard Delete*) de contas bancárias ou categorias que possuam transações financeiras vinculadas. O sistema aplica inativação ou exclusão lógica, preservando a integridade dos relatórios históricos.
5. **Transferência entre Mesma Conta:** É terminantemente proibido selecionar a mesma conta como Origem e Destino em uma transferência.
6. **Isolamento de Dados e Compartilhamento:** Conta, categoria, meio de pagamento e cartão usados em um lançamento precisam pertencer ao usuário autenticado ou, no caso de conta bancária compartilhada, passar por validação explícita de participação ativa e nível de permissão (`proprios` ou `total`), utilizando as categorias ativas do proprietário da conta. Transferências e cartões de crédito permanecem estritamente restritos às contas próprias.

---

## 15. Autenticação e Sessão

### 15.1. Mecanismo de Autenticação

* **Algoritmo de Hash:** PHP nativo `password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12])` e validação via `password_verify($senha, $hash)`.
* **Regeneração de ID de Sessão:** A cada autenticação bem-sucedida, o sistema executa obrigatoriamente `session_regenerate_id(true)` para mitigar ataques de fixação de sessão (*Session Fixation*).
* **Parâmetros Seguros de Cookie de Sessão:**
* `session.cookie_httponly = 1` (impede acesso via JavaScript contra XSS);
* `session.cookie_samesite = 'Lax'` ou `'Strict'` (proteção nativa contra CSRF);
* `session.use_only_cookies = 1`.



### 15.2. Gestão de Inatividade e Expiração

* A sessão do utilizador expira automaticamente após **60 minutos** (3600 segundos) de inatividade.
* A cada requisição, o sistema compara `$_SESSION['last_activity']` com o tempo atual. Se o intervalo for superior a 3600 segundos, a sessão é destruída, os dados são limpos e o usuário é redirecionado para `/login?expired=1` com mensagem amigável.

### 15.3. Política de Bloqueio por Tentativas Inválidas (Brute Force)

* Se houver **5 tentativas consecutivas** de login inválido para a mesma combinação de e-mail e endereço IP em um intervalo de 15 minutos, o sistema bloqueia temporariamente as tentativas para aquele IP/e-mail por 15 minutos.
* O evento de bloqueio é registrado na tabela `security_logs`.

---

## 16. Controle de Acesso

### 16.1. Verificação em Nível de Rota e Controlador

O controle de acesso é aplicado de forma centralizada através de métodos auxiliares no `AuthHelper` e em classes base de controle:

* `AuthHelper::requireLogin()`: Interrompe a execução e redireciona para o login caso não haja sessão ativa.
* `AuthHelper::requireRole(...)`: valida perfis permitidos, com `dev` herdando permissões operacionais de `admin`.
* `AuthHelper::requireDev()`: protege usuários, auditoria, operações globais, migrations e GitHub Actions.

### 16.2. Regra de Isolamento por Usuário

* Ao tentar editar ou excluir uma transação financeira, o Controller e o Model restringem a ação ao proprietário autenticado. O perfil `dev` não é exceção para dados financeiros:
```php
if ($transaction->usuario_id !== $userId) {
    FlashHelper::set('error', 'Acesso negado: Você só pode alterar lançamentos criados por você.');
    LoggerHelper::security('UNAUTHORIZED_TRANSACTION_EDIT_ATTEMPT', ['trans_id' => $id]);
    $this->redirect('/transacoes');
}

```



---

## 17. Auditoria e Histórico

### 17.1. Escopo da Auditoria

A auditoria abrange entidades financeiras, cadastros, usuários e configurações. A tela global de consulta é exclusiva do `dev`; a autoria é preservada em `usuario_id`.

### 17.2. Estrutura de Armazenamento

Os dados anteriores e novos são serializados em JSON padrão:

* Os snapshots preservam os valores anteriores e posteriores à operação, sem alterar os dados históricos.

### 17.3. Exibição da Trilha de Auditoria

* O `dev` tem acesso à tela `/auditoria` para consultar todos os eventos com filtros por usuário, tabela e período; essa visão global de auditoria não torna globais as telas financeiras.
* No modal de detalhes de cada transação, é exibida a aba "Histórico de Alterações" listando as modificações ocorridas naquele registro específico.

---

## 18. Soft Delete e Exclusões

### 18.1. Entidades com Soft Delete Ativo

* `transactions` (Transações Financeiras)
* `transfers` (Transferências entre Contas)
* `accounts` (Contas Bancárias)
* `categories` (Categorias)
* `payment_methods` (Meios de Pagamento)
* `credit_cards` (Cartões de Crédito)
* `users` (Usuários)

### 18.2. Regras de Restauração e Expurgo

* **Restauração:** Todos os perfis restauram somente itens próprios. A restauração de transações recalcula os saldos associados.
* **Expurgo Definitivo (*Hard Delete*):** Todos os perfis expurgam somente registros próprios; o evento `PURGE` é auditado com cópia dos dados relevantes.

---

## 19. Logs

### 19.1. Log de Erros e Exceções

* **Erros Registrados:** Exceções não tratadas (`PDOException`, `Throwable`), erros de execução fatal, falhas de I/O em upload e falhas em consultas SQL.
* **Informações Gravadas:** Mensagem de erro, código, arquivo, linha, *stack trace* sanitizado, URL requisitada, método HTTP, IP e ID do usuário autenticado.
* **Mensagens Amigáveis:** O utilizador final nunca visualiza mensagens de erro brutas do banco de dados ou detalhes de código. O sistema exibe telas de erro genéricas e elegantes (ex: "Ocorreu um erro temporário ao processar sua solicitação. O incidente foi registrado para análise.").
* **Contingência:** Se a gravação no banco falhar, a Function usa `error_log()` na Vercel; no ambiente local/legado, `LoggerHelper` pode gravar em `storage/logs/error.log`:
`[YYYY-MM-DD HH:II:SS] [CRITICAL] [IP: 127.0.0.1] Mensagem: ... em Arquivo:Linha`

### 19.2. Log de Eventos de Segurança

* **Eventos Rastreados:** Falhas de autenticação (`LOGIN_FAILED`), tentativas de acesso a áreas restritas (`FORBIDDEN_ACCESS_ATTEMPT`), bloqueios por brute force (`IP_LOCKED_OUT`), tokens CSRF inválidos (`INVALID_CSRF_TOKEN`), tentativas de upload com arquivos maliciosos (`MALICIOUS_UPLOAD_ATTEMPT`).
* **Armazenamento:** Tabela `security_logs` e arquivo de contingência `storage/logs/security.log`.

---

## 20. Configurações Globais

### 20.1. Parâmetros Editáveis pelo Painel

1. Preferências pessoais por usuário em `configuracoes_usuario` (`/configuracoes`): símbolo da moeda, separadores numéricos e registros por página (e futuramente preferência de tema na Etapa 21.2).
2. Operação técnica da plataforma exclusiva do `dev` (`/sistema`): estado do Modo Atualização (`configuracoes`), autorização de releases, execução de migrations via GitHub Actions e diagnóstico do ambiente.

### 20.2. Configuração Técnica (`config/config.php`)

`config/config.php` organiza as configurações da aplicação, define valores padrão não sensíveis e lê os valores específicos de cada ambiente por meio de `getenv()`. O arquivo não carrega `.env` nem deve armazenar credenciais em código versionado. As variáveis são fornecidas ao processo PHP antes da execução: localmente, por um script PowerShell; na Vercel e no GitHub Actions, pelas variáveis de ambiente e Secrets configurados nessas plataformas.

```php
<?php
defined('APP_RUNNING') or die('Acesso direto proibido.');

return [
    'app' => [
        'name'        => getenv('APP_NAME') ?: 'Symo',
        'env'         => getenv('APP_ENV') ?: 'development',
        'debug'       => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'base_url'    => rtrim((string) (getenv('APP_BASE_URL') ?: ''), '/'),
        'timezone'    => getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo',
        'session_ttl' => max(60, (int) (getenv('APP_SESSION_TTL') ?: 3600)),
    ],
    'database' => [
        'url'      => getenv('DATABASE_URL') ?: '',
        'driver'   => getenv('DB_DRIVER') ?: 'mysql', // compatibilidade legado
        'host'     => getenv('DB_HOST') ?: 'localhost',
    ],
    'upload' => [
        'max_size'    => 2097152, // 2 MB em bytes
        'allowed_ext' => ['jpg', 'jpeg', 'png', 'webp'],
        'paths'       => [
            'avatars' => dirname(__DIR__) . '/storage/uploads/avatars/',
            'logos'   => dirname(__DIR__) . '/storage/uploads/logos/',
        ],
    ],
    'storage' => [
        'proxy_secret' => getenv('BLOB_PROXY_SECRET') ?: '',
        'proxy_url' => getenv('BLOB_PROXY_URL') ?: '',
    ],
    'dev' => [
        'nome' => getenv('SYSTEM_DEV_NAME') ?: '',
        'email' => getenv('SYSTEM_DEV_EMAIL') ?: '',
        'senha' => getenv('SYSTEM_DEV_PASSWORD') ?: '',
    ],
    'google_oauth' => [
        'client_id' => getenv('GOOGLE_CLIENT_ID') ?: '',
        'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',
        'redirect_uri' => getenv('GOOGLE_REDIRECT_URI') ?: '',
    ],
];

```

---

## 21. Uploads, Anexos e Arquivos

### 21.1. Escopo de Uploads

* **Permitido:** Avatares de usuários e imagens anexadas a feedbacks.
* **Não Permitido (Fora de Escopo):** Comprovantes de pagamento, notas fiscais, boletos em PDF, anexos em transações financeiras e logotipos corporativos customizados.

### 21.2. Diretrizes de Armazenamento e Segurança

* **Armazenamento Oficial:** Vercel Blob privado, por meio da Function `api/blob.js`, sem exposição do token no navegador. Os diretórios `storage/uploads/` permanecem somente como compatibilidade local.
* **Validação de Arquivo:**
1. Verificação do tamanho máximo de **2 MB** (`$_FILES['file']['size'] <= 2097152`);
2. Validação da extensão real (`pathinfo`) e validação rigorosa de MIME-Type através do `finfo_file` (aceitando apenas `image/jpeg`, `image/png`, `image/webp`);
3. Renomeação mandatória com hash randômico seguro:
`$novoNome = bin2hex(random_bytes(16)) . '.' . $extensao;`


* **Exclusão de Arquivos:** Ao atualizar avatar ou logotipo, o objeto anterior é removido pelo SDK do Blob para evitar arquivos órfãos.
* **Proteção:** URLs do Blob permanecem privadas; o PHP as lê por proxy e as entrega somente em rota autenticada.

---

## 22. Relatórios, Consultas e Exportações

### 22.1. Relatórios Nativos da Aplicação

1. **Extrato Financeiro Consolidado:** Listagem detalhada de receitas, despesas e transferências em um período selecionado.
2. **Fluxo de Caixa por Categoria:** Consolidado de entradas e saídas totalizado por categorias de receitas e despesas.
3. **Relatório por Meio de Pagamento:** Demonstrativo de gastos por cartão de crédito, débito, dinheiro, Pix e transferências.
4. **Relatório de Despesas Pendentes / Contas a Pagar:** Listagem focada em obrigações financeiras vincendas no mês.

### 22.2. Filtros de Consulta

* **Obrigatórios:** Período de Análise (Data Inicial e Data Final).
* **Opcionais:** Conta Bancária, Categoria, Meio de Pagamento, Status (Pendente/Pago/Recebido), Tipo (Receita/Despesa).

### 22.3. Exportação para Planilhas (CSV)

* A exportação para CSV gera um arquivo correspondente exatamente aos dados filtrados na tela atual.
* O arquivo CSV é gerado com:
* Delimitador de colunas: Ponto-e-vírgula (`;`);
* Formato numérico: Formatação configurada (ex: `1500,50`);
* Cabeçalho de colunas: `Data;Tipo;Descrição;Categoria;Conta/Cartão;Meio de Pagamento;Status;Valor (R$)`;
* Codificação: `UTF-8` com inclusão do byte de ordem de marcação (`BOM`: `\xEF\xBB\xBF`) garantindo compatibilidade direta com Excel sem desconfigurar acentuação.



---

## 23. APIs e Integrações Externas

### 23.1. Definição do Escopo de Integrações

* O núcleo financeiro é autocontido e não possui Open Finance, gateways de pagamento ou importação bancária.
* A operação usa integrações de infraestrutura: Vercel Blob privado, API GitHub Actions para migrations e Neon PostgreSQL.
* **Autenticação Social e E-mails Transacionais:** OAuth 2.0 com Google (`/auth/google` e `/auth/google/callback`) para login, vínculo de conta existente e autocadastro, além da API REST do Resend para verificação de e-mail por código de 6 dígitos, redefinição de senha e avisos informativos de convites de compartilhamento.

---

## 24. Segurança Funcional

### 24.1. Medidas de Proteção Obrigatórias

1. **Prevenção contra SQL Injection:** Uso exclusivo de PDO com *Prepared Statements* e *Bound Parameters* em todas as operações de banco. Proibida concatenação de variáveis em queries SQL.
2. **Prevenção contra Cross-Site Scripting (XSS):** Aplicação de `htmlspecialchars($dado, ENT_QUOTES, 'UTF-8')` em todas as variáveis renderizadas nas Views.
3. **Prevenção contra Cross-Site Request Forgery (CSRF):** Geração de token criptográfico único por sessão (`CsrfHelper::generateToken()`) e validação mandatória em todas as requisições mutantes (`POST`, `PUT`, `DELETE`). O token é transmitido via formulário (`csrf_token`), meta tag no layout ou cabeçalho HTTP `X-CSRF-TOKEN` em chamadas assíncronas.
4. **Proteção de Dados Sensíveis e Segredos:** As senhas nunca são gravadas ou trafegadas em texto puro, sendo armazenadas sob hash BCRYPT. Segredos e tokens de infraestrutura (`BLOB_READ_WRITE_TOKEN`, `BLOB_PROXY_SECRET`, `GITHUB_ACTIONS_TOKEN`, `DATABASE_URL`) ficam estritamente no ambiente server-side/Vercel/GitHub Secrets, sendo inacessíveis ao navegador.
5. **Prevenção de Enumeração de Usuários:** Respostas de erro na autenticação são sempre genéricas ("E-mail ou senha inválidos").
6. **Proteção contra Injeção de Cabeçalhos e Cliques (Clickjacking):** Envio dos cabeçalhos de segurança HTTP na resposta principal:
* `X-Frame-Options: SAMEORIGIN`
* `X-Content-Type-Options: nosniff`
* `X-XSS-Protection: 1; mode=block`
* `Referrer-Policy: strict-origin-when-cross-origin`
7. **Isolamento e IDOR:** Models e controllers devem validar `usuario_id` e propriedade de entidades relacionadas antes de leitura, alteração ou exclusão. Recursos compartilhados passam por validação explícita de participação ativa, nível de permissão (`visualizar`, `proprios` ou `total`) e janela temporal (`compartilhamento_periodos`) no servidor.
8. **Segredos Serverless:** `BLOB_READ_WRITE_TOKEN`, `BLOB_PROXY_SECRET`, credenciais do Neon e `GITHUB_ACTIONS_TOKEN` ficam apenas no ambiente de execução ou Secrets do GitHub.



---

## 25. Organização Sugerida da Implementação

A implementação da aplicação pela IA codificadora deve seguir uma sequência modular, progressiva e testável:

1. **Etapa 1 a 13 - Fundação Financeira:**
* Criação do `[Diretório do Projeto - Repositório]`;
* Montagem da estrutura de pastas (`app/`, `config/`, `database/`, `storage/`, `public/`);
* Implementação dos arquivos de proteção `.htaccess` nos diretórios internos.


2. **Etapa 2 - Configuração Base e Banco de Dados:**
* Criação de `config/config.php` e fábrica de conexão PDO `config/database.php`;
* Criação do manipulador global de erros e classes auxiliares de log (`LoggerHelper`).


3. **Etapa 3 - Sistema de Migrations e Carga Inicial:**
* Criação da tabela de controle `migrations`;
* Desenvolvimento das migrations estruturais das tabelas (conforme seção 11);
* Desenvolvimento do script CLI `migrate.php`;
* Execução das migrations e seed de dados essenciais (usuário Administrador inicial e categorias padrão).


4. **Etapa 4 - Roteamento Base e Autenticação (Auth & Session):**
* Estruturação do Front Controller (`index.php`) e roteador HTTP;
* Desenvolvimento do `AuthController`, helpers de sessão, CSRF e hashing de senhas;
* Criação das Views de Login e bloqueio de tentativas por brute force.


5. **Etapa 5 - Layout Master e Integração do Design System:**
* Montagem do layout mestre (`main.php`, `navbar.php`, `sidebar.php`) com Bootstrap 5 local e tokens do tema *Symo* (`docs/DESIGN.md`).


6. **Etapa 6 - Gestão de Cadastros Básicos (CRUDs):**
* Implementação de Contas Bancárias (`AccountController`), Categorias (`CategoryController`) e Meios de Pagamento (`PaymentMethodController`);
* Validação de regras de permissão (RBAC) e proteção contra exclusão física de itens em uso.


7. **Etapa 7 - Gestão de Cartões de Crédito e Faturas:**
* Implementação do `CreditCardController` e rotinas de abertura, fechamento e pagamento consolidado de faturas.


8. **Etapa 8 - Módulo Central de Transações Financeiras:**
* Desenvolvimento de lançamentos de receitas e despesas à vista;
* Implementação da rotina de compra parcelada com distribuição automática de parcelas e identificador de grupo;
* Implementação das regras de atualização imediata de saldo em contas e faturas.


9. **Etapa 9 - Módulo de Transferências entre Contas:**
* Desenvolvimento do `TransferController` com execução atômica via transação PDO.


10. **Etapa 10 - Dashboard Interativo e Gráficos:**
* Desenvolvimento do `DashboardController`, agregação de saldos, alertas de contas a vencer e renderização de gráficos com Chart.js local.


11. **Etapa 11 - Relatórios e Exportação CSV:**
* Desenvolvimento de extratos filtrados e gerador de CSV nativo com UTF-8 BOM.


12. **Etapa 12 - Módulos Administrativos (Usuários, Auditoria, Lixeira e Configurações):**
* Desenvolvimento da gestão de usuários e controle de inativação imediata;
* Desenvolvimento da visualização de auditoria com JSON Diff;
* Desenvolvimento da Lixeira (*Soft Delete*) com funções de restauração e expurgo;
* Desenvolvimento do painel de Configurações Globais e rotina segura de upload de logo/avatar.


13. **Etapa 13 - Revisão de Segurança, Testes Finais e Homologação:**
* Verificação de proteção de rotas, injeção de parâmetros, validações CSRF/XSS e contingência de logs.

14. **Etapa 14 - Multiusuário, Operação Serverless e Colaboração:**
* Migrations 012 a 024, isolamento por `usuario_id`, perfil `dev`, autocadastro e preferências individuais implementados;
* OAuth Google 2.0 e verificação de e-mail por código de 6 dígitos / recuperação de senha com tokens via Resend implementados;
* Compartilhamento seletivo de contas bancárias e investimentos (Fase 18), controle multi-período (`compartilhamento_periodos`), central de notificações de convites no menu de perfil e controle individual "Exibir no Dashboard" implementados.



---

## 26. Critérios de Aceitação Técnica e Funcional

Para que o sistema seja considerado homologado e pronto para entrega, os seguintes critérios devem ser integralmente atendidos:

* [ ] **Execução Serverless:** O deploy Vercel atende rotas, assets e headers; `api/index.php` não expõe arquivos internos.
* [ ] **Banco Oficial:** `DATABASE_URL` conecta ao Neon com `pdo_pgsql`, SSL e migrations executadas pelo workflow controlado.
* [ ] **Configuração:** Ausência de segredos versionados; variáveis de ambiente e Secrets do GitHub são suficientes para banco, Blob, `dev` e operação.
* [ ] **Proteção de Pastas Internas:** Arquivos em `config/`, `app/`, `database/` e `storage/logs/` são inacessíveis diretamente via navegador.
* [ ] **Migrations Automatizadas:** Toda a estrutura de banco de dados é criada e atualizada via migrations versionadas com controle anti-duplicação na tabela `migrations`.
* [ ] **Padrão MVC Desacoplado:** Separação estrita entre Models (PDO), Views (HTML/CSS/JS) e Controllers, com roteamento centralizado.
* [ ] **Design System Fiel:** A interface adere rigorosamente aos componentes, cores e tipografia do tema *Symo* definido no `docs/DESIGN.md`.
* [ ] **Autenticação e Segurança de Senhas:** Senhas criptografadas com BCRYPT, proteção de sessão com expiração em 60 minutos, e bloqueio de tentativas de força bruta.
* [ ] **Isolamento, Compartilhamento Seletivo e RBAC:** `admin` e `dev` não leem ou mutam dados financeiros de terceiros sem vínculo ativo de compartilhamento; `dev` é obrigatório em usuários, auditoria e configurações globais; a colaboração respeita os níveis `visualizar`, `proprios` e `total`, o corte temporal por períodos de participação e a trava da conta bancária vinculada em investimentos compartilhados.
* [ ] **Integridade nos Lançamentos e Parcelamentos:** Compras parceladas geram $N$ lançamentos consistentes, com centavos residuais ajustados na primeira parcela.
* [ ] **Atomicidade nas Transferências e Pagamentos:** Transferências entre contas e liquidações de fatura executam sob transações atômicas de banco (`BEGIN ... COMMIT/ROLLBACK`).
* [ ] **Soft Delete e Lixeira Operacional:** Exclusões lógicas alimentam a lixeira; restaurações reprocessam os saldos financeiros corretamente.
* [ ] **Auditoria Completa:** Alterações financeiras e cadastrais geram registros detalhados com snapshots em JSON anterior e posterior.
* [ ] **Logs de Contingência:** Falhas de banco são registradas por `error_log()` na Vercel e possuem fallback local quando aplicável.
* [ ] **Exportação CSV Funcional:** Download de relatórios em CSV compatível com Excel (UTF-8 com BOM e delimitador `;`).
* [ ] **Uploads Seguros:** Avatares e logotipos são validados por tamanho e MIME real, armazenados privadamente no Blob e entregues apenas por rotas autenticadas.
* [ ] **Sem Recursos Fora de Escopo:** Ausência de códigos ou telas para itens confirmados fora de escopo (sem anexos de comprovantes, sem metas, sem APIs bancárias, sem OFX).

---

## 27. Pontos Pendentes e Decisões Futuras

1. **Compatibilidade MySQL:** Manter somente enquanto houver ambientes legados; toda nova funcionalidade deve ser testada primeiro no PostgreSQL/Neon.
2. **Revisão Geral de UX/UI (Fase 21):** Reformulação visual e ergonômica da interface, com suporte a tema Claro/Escuro/Automático, substituição de caixas de diálogo nativas por modais próprios do Symo, sistema de Toasts flutuantes, tabelas mobile em cards empilhados, seletor de mês/ano unificado e gráficos adaptados para telas pequenas.

### 27.1. Critérios Funcionais e Visuais para a Revisão de UX/UI (Fase 21)

1. **Temas:** Suporte formal a três modos de exibição: Claro, Escuro e Automático (sincronizado com a preferência do sistema operacional do usuário). O controle deve ser acessível tanto no menu do usuário (cabeçalho superior direito) quanto nas preferências pessoais em `/configuracoes`, persistido na tabela `configuracoes_usuario`.
2. **Harmonização de Ações:** Botões e gatilhos de ação devem seguir hierarquia estrita: estilo de perigo (vermelho/destaque) para exclusão, cancelamento irreversível e expurgo; estilo secundário/neutro para edição; links ou ícones discretos para visualização e navegação de detalhes.
3. **Identidade e Limpeza de Legado:** O sistema adotará a nova identidade visual e logotipo desenvolvidos no Figma. Ficam removidos definitivamente campos de personalização corporativa ("Nome da Empresa") das configurações, preservando o foco estritamente individual/familiar do Symo.
4. **Layout Mestre:** Sidebar desktop com suporte a recolhimento/colapso para o modo ícones; remoção do sufixo `" — Symo"` nos cabeçalhos internos de página; navegação mobile mantida via offcanvas sem barra inferior.
5. **Componentes de Feedback:**
   * Diálogos de confirmação devem utilizar exclusivamente modais estilizados com o design system do Symo, eliminando `window.confirm()` nativo do navegador;
   * Mensagens informativas e de feedback temporário devem adotar contêiner flutuante de Toasts com auto-dismiss no canto da tela, sem deslocar verticalmente o layout da página;
   * Botões de envio de formulários devem exibir indicador de progresso (*spinner*) e desabilitar cliques repetidos durante a submissão;
   * Todas as listagens sem dados devem apresentar estados vazios (*empty states*) ilustrados e com botão de chamada para ação direta.
6. **Formulários e Entradas:** Validação visual nos campos com destaque e mensagem descritiva logo abaixo do campo em caso de pendência ou erro; campos monetários e de datas com formatação e máscara automática em tempo real.
7. **Listagens e Tabelas:** No desktop, tipografia mais leve e badges visuais modernos sem aparência de ERP contábil; no mobile, eliminação da rolagem horizontal em favor de cards compactos empilhados.
8. **Dashboard e Gráficos:** Seletor de mês e ano unificado à navegação por setas e picker central já adotado em Investimentos; gráfico de evolução de 6 meses no mobile adaptado para visualização legível de 3 meses com navegação/paginação; tooltips customizados no Chart.js.

---

## 28. Conclusão

Este Documento de Especificação Funcional e Técnica consolida regras de negócio, arquitetura, modelo de dados, fluxos, padrões visuais e critérios de qualidade do **Symo Finance** sem confundir o que está entregue com a visão futura.

O documento orienta manutenção e evolução do código atual. Recursos assinalados como planejados exigem especificação complementar e critérios de aceite antes de implementação.

### Documentos Oficiais para a Fase de Codificação:

1. **`docs/FSD.md`** (Este documento de especificação funcional e técnica);
2. **`docs/DESIGN.md`** (Design System e guia de estilos visuais da interface).