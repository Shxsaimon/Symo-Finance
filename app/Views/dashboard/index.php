<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View do Dashboard Financeiro (Fase 10: KPIs e Gráficos Interativos Chart.js)
 */
$user = AuthHelper::user();
$mesesNomes = [
    1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr',
    5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
    9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'
];
$mesesCompletos = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$mesAnterior = (new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes)))->modify('-1 month');
$mesSeguinte = (new DateTimeImmutable(sprintf('%04d-%02d-01', $ano, $mes)))->modify('+1 month');
$balancoPositivo = ((float)$resumoMes['saldo_periodo'] >= 0);
?>
<!-- Cabeçalho e Seletor de Período -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--symo-on-surface);">
            Olá, <?= htmlspecialchars(explode(' ', $user['nome'] ?? 'Usuário')[0], ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p class="text-muted mb-0" style="font-size: 0.95rem;">
            Visão panorâmica em tempo real da saúde financeira do ambiente <strong>Symo</strong>.
        </p>
    </div>

    <!-- Seletor Unificado de Período (< Mês/Ano > com picker central) + Ação Principal -->
    <div class="symo-dashboard-actions">
        <div class="symo-month-nav symo-month-nav-lg" role="group" aria-label="Navegação de período do Dashboard">
            <a href="<?= BASE_URL ?>/dashboard?mes=<?= $mesAnterior->format('n') ?>&amp;ano=<?= $mesAnterior->format('Y') ?>" aria-label="Mês anterior" title="Mês anterior">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </a>
            <button type="button"
                    class="symo-month-nav-trigger"
                    data-symo-month-picker
                    data-month="<?= (int) $mes ?>"
                    data-year="<?= (int) $ano ?>"
                    data-url-base="<?= BASE_URL ?>/dashboard"
                    data-picker-title="Período do Dashboard"
                    aria-label="Selecionar mês e ano: <?= $mesesCompletos[$mes] ?> de <?= $ano ?>"
                    title="Selecionar mês e ano">
                <span><?= $mesesCompletos[$mes] ?>/<?= $ano ?></span>
                <i class="bi bi-chevron-down symo-month-nav-caret" aria-hidden="true"></i>
            </button>
            <a href="<?= BASE_URL ?>/dashboard?mes=<?= $mesSeguinte->format('n') ?>&amp;ano=<?= $mesSeguinte->format('Y') ?>" aria-label="Próximo mês" title="Próximo mês">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </a>
        </div>

        <button type="button" class="btn-symo-primary d-flex align-items-center justify-content-center gap-2 text-nowrap shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNovoLancamento">
            <i class="bi bi-plus-lg"></i>
            <span>Novo Lançamento</span>
        </button>
    </div>
</div>

<!-- 1. CARDS DE INDICADORES FINANCEIROS (KPIS) -->
<div class="row g-3 mb-4">
    <!-- Card 1: Saldo Atual -->
    <div class="col-12 col-sm-6 col-xl">
        <div class="symo-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="label-caps">Saldo Atual</span>
                <div class="icon-box" style="background-color: var(--symo-primary-fixed); color: var(--symo-on-primary-fixed); width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-wallet2 fs-5"></i>
                </div>
            </div>
            <div class="kpi-value fs-3 fw-bold mb-1 tabular-nums" style="color: var(--symo-primary-brand);">
                <?= FormatHelper::currency((float) $saldoAtual) ?>
            </div>
            <div class="d-flex align-items-center gap-1 text-muted" style="font-size: 0.8rem;">
                <i class="bi bi-bank"></i>
                <span><?= $contasNoSaldoAtual ?> conta(s) ativa(s) incluída(s)</span>
            </div>
        </div>
    </div>

    <!-- Card: Investimentos -->
    <div class="col-12 col-sm-6 col-xl">
        <div class="symo-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="label-caps">Investimentos</span>
                <div class="icon-box" style="background-color: var(--symo-primary-fixed); color: var(--symo-on-primary-fixed); width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-graph-up-arrow fs-5"></i>
                </div>
            </div>
            <div class="kpi-value fs-3 fw-bold mb-1 tabular-nums" style="color: var(--symo-primary-brand);">
                <?= FormatHelper::currency((float) $totalInvestido) ?>
            </div>
            <div class="d-flex align-items-center gap-1 text-muted" style="font-size: 0.8rem;">
                <i class="bi bi-piggy-bank"></i>
                <span>Valor investido</span>
            </div>
        </div>
    </div>
    <!-- Card 2: Receitas do Mês -->
    <div class="col-12 col-sm-6 col-xl">
        <div class="symo-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="label-caps">Receitas de <?= $mesesNomes[$mes] ?></span>
                <div class="icon-box symo-kpi-icon symo-kpi-icon-income">
                    <i class="bi bi-arrow-down-left fs-5"></i>
                </div>
            </div>
            <div class="kpi-value fs-3 fw-bold mb-1 text-success tabular-nums">
                <?= FormatHelper::currency((float) $resumoMes['total_receitas']) ?>
            </div>
            <div class="d-flex flex-wrap column-gap-3 row-gap-1 text-muted" style="font-size: 0.8rem;">
                <span class="text-nowrap text-success"><i class="bi bi-check2"></i> Realizadas: <?= FormatHelper::currency((float) $resumoMes['receitas_recebidas']) ?></span>
                <?php if ((float)$resumoMes['receitas_pendentes'] > 0): ?>
                    <span class="text-nowrap text-secondary"><i class="bi bi-clock"></i> Pendente: <?= FormatHelper::currency((float) $resumoMes['receitas_pendentes']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Card 3: Despesas do Mês -->
    <div class="col-12 col-sm-6 col-xl">
        <div class="symo-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="label-caps">Despesas de <?= $mesesNomes[$mes] ?></span>
                <div class="icon-box symo-kpi-icon symo-kpi-icon-expense">
                    <i class="bi bi-arrow-up-right fs-5"></i>
                </div>
            </div>
            <div class="kpi-value fs-3 fw-bold mb-1 text-danger tabular-nums">
                <?= FormatHelper::currency((float) $resumoMes['total_despesas']) ?>
            </div>
            <div class="d-flex flex-wrap column-gap-3 row-gap-1 text-muted" style="font-size: 0.8rem;">
                <span class="text-nowrap text-danger"><i class="bi bi-check2"></i> Pagas: <?= FormatHelper::currency((float) $resumoMes['despesas_pagas']) ?></span>
                <?php if ((float)$resumoMes['despesas_pendentes'] > 0): ?>
                    <span class="text-nowrap text-secondary"><i class="bi bi-clock"></i> Pendente: <?= FormatHelper::currency((float) $resumoMes['despesas_pendentes']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Card 4: Balanço Líquido -->
    <div class="col-12 col-sm-6 col-xl">
        <div class="symo-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="label-caps">Balanço Líquido</span>
                <div class="icon-box symo-kpi-icon <?= $balancoPositivo ? 'symo-kpi-icon-balance-pos' : 'symo-kpi-icon-balance-neg' ?>">
                    <i class="bi bi-pie-chart fs-5"></i>
                </div>
            </div>
            <div class="kpi-value fs-3 fw-bold mb-1 tabular-nums <?= $balancoPositivo ? 'text-success' : 'text-danger' ?>">
                <?= FormatHelper::currency((float) $resumoMes['saldo_periodo']) ?>
            </div>
            <div class="d-flex align-items-center gap-1 text-muted" style="font-size: 0.8rem;">
                <i class="bi bi-activity"></i>
                <span><?= $balancoPositivo ? 'Superávit financeiro' : 'Déficit no período' ?></span>
            </div>
        </div>
    </div>
</div>

<!-- 2. GRÁFICOS INTERATIVOS COM CHART.JS LOCAL -->
<div class="row g-4 mb-4">
    <!-- Gráfico 1: Evolução Financeira (Últimos 6 Meses) -->
    <div class="col-12 col-lg-8">
        <div class="symo-card h-100">
            <div class="symo-card-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h3 class="symo-card-title fs-6 mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-graph-up-arrow" style="color: var(--symo-primary-brand);"></i>
                    <span>Evolução Financeira (Últimos 6 Meses)</span>
                </h3>
                <div class="d-flex align-items-center gap-3 small text-muted">
                    <span class="d-flex align-items-center gap-1"><span class="symo-chart-dot symo-chart-dot-income"></span> Receitas</span>
                    <span class="d-flex align-items-center gap-1"><span class="symo-chart-dot symo-chart-dot-expense"></span> Despesas</span>
                </div>
            </div>
            <div class="symo-chart-swipe-area" id="chartEvolucaoSwipeArea">
                <canvas id="chartEvolucaoMensal"></canvas>
            </div>
            <div class="symo-chart-pager d-flex d-md-none" id="chartEvolucaoPager" aria-label="Navegação dos 6 meses no gráfico">
                <button type="button" class="symo-chart-pager-btn" id="chartEvolucaoPrevBtn" aria-label="Ver 3 meses anteriores">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <div class="symo-chart-pager-center">
                    <span class="symo-chart-pager-range tabular-nums" id="chartEvolucaoRangeLabel"></span>
                    <div class="symo-chart-pager-dots" role="tablist" aria-label="Páginas do semestre">
                        <button type="button" class="symo-chart-pager-dot" data-chart-page="0" role="tab" aria-label="Primeiros 3 meses" aria-selected="false"></button>
                        <button type="button" class="symo-chart-pager-dot is-active" data-chart-page="1" role="tab" aria-label="Últimos 3 meses" aria-selected="true"></button>
                    </div>
                </div>
                <button type="button" class="symo-chart-pager-btn" id="chartEvolucaoNextBtn" aria-label="Ver 3 meses mais recentes">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Gráfico 2: Despesas por Categoria (Donut) -->
    <div class="col-12 col-lg-4">
        <div class="symo-card h-100">
            <div class="symo-card-header mb-3">
                <h3 class="symo-card-title fs-6 mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-pie-chart-fill" style="color: var(--symo-secondary-brand);"></i>
                    <span>Despesas por Categoria (<?= $mesesNomes[$mes] ?>)</span>
                </h3>
            </div>
            <?php if (empty($despesasCategoria)): ?>
                <div class="symo-empty-state symo-empty-state-sm">
                    <div class="symo-empty-illustration" aria-hidden="true">
                        <i class="bi bi-pie-chart"></i>
                    </div>
                    <h4 class="symo-empty-title">Sem despesas neste mês</h4>
                    <p class="symo-empty-text">
                        Quando você registrar despesas em <?= $mesesNomes[$mes] ?>, a distribuição por categoria aparecerá aqui.
                    </p>
                    <div class="symo-empty-actions">
                        <button type="button" class="btn-symo-primary" data-bs-toggle="modal" data-bs-target="#modalNovoLancamento">
                            <i class="bi bi-plus-lg"></i>
                            <span>Novo Lançamento</span>
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <div style="position: relative; height: 210px;" class="mb-3">
                    <canvas id="chartCategorias"></canvas>
                </div>
                <!-- Lista de Top Categorias -->
                <div class="small" style="max-height: 120px; overflow-y: auto;">
                    <?php foreach (array_slice($despesasCategoria, 0, 4) as $cat): ?>
                        <div class="d-flex justify-content-between align-items-center py-1 symo-top-cat-row">
                            <div class="d-flex align-items-center gap-2 text-truncate">
                                <span style="width: 10px; height: 10px; background-color: <?= htmlspecialchars($cat['cor'], ENT_QUOTES, 'UTF-8') ?>; border-radius: 50%; display: inline-block; flex-shrink: 0;"></span>
                                <span class="fw-semibold text-truncate"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <span class="tabular-nums fw-bold ms-2 text-nowrap"><?= FormatHelper::currency((float)$cat['total_valor']) ?> (<?= $cat['percentual'] ?>%)</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 3. WIDGETS INFERIORES: PRÓXIMOS COMPROMISSOS E CARTÕES DE CRÉDITO -->
<div class="row g-4">
    <!-- Widget 1: Compromissos a Vencer / Vencidos -->
    <div class="col-12 col-lg-7">
        <div class="symo-card h-100">
            <div class="symo-card-header d-flex justify-content-between align-items-center mb-3">
                <h3 class="symo-card-title fs-6 mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-alarm-fill text-warning"></i>
                    <span>Compromissos Pendentes (Próximos 7 Dias & Vencidos)</span>
                </h3>
                <a href="<?= BASE_URL ?>/transacoes?status=pendente" class="btn btn-sm btn-outline-secondary py-0" style="font-size: 0.8rem;">
                    Ver Todos
                </a>
            </div>

            <?php if (empty($proximosVencimentos)): ?>
                <div class="symo-empty-state symo-empty-state-sm symo-empty-state-success">
                    <div class="symo-empty-illustration" aria-hidden="true">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <h4 class="symo-empty-title">Tudo em dia!</h4>
                    <p class="symo-empty-text">
                        Nenhum compromisso pendente ou vencido nos próximos 7 dias.
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 table-sm symo-table symo-table-plain-head symo-mobile-feed symo-mobile-flush" style="font-size: 0.88rem;">
                        <thead>
                            <tr class="label-caps">
                                <th>Vencimento</th>
                                <th>Descrição / Categoria</th>
                                <th>Conta / Cartão</th>
                                <th class="text-end">Valor</th>
                                <th class="text-center">Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($proximosVencimentos as $item): ?>
                                <?php
                                    $dias = (int) $item['dias_para_vencer'];
                                    $isReceita = ($item['tipo'] === 'receita');
                                ?>
                                <tr>
                                    <!-- Vencimento com Badge de Urgência -->
                                    <td class="tabular-nums symo-m-meta" data-label="Vencimento">
                                        <div class="d-flex d-md-block align-items-center gap-2">
                                            <span><?= FormatHelper::date($item['data_vencimento_efetiva'] ?? $item['data_vencimento']) ?></span>
                                            <?php if ($dias < 0): ?>
                                                <span class="badge bg-danger-subtle text-danger d-md-inline-flex mt-md-1" style="font-size: 0.7rem;">Venceu há <?= abs($dias) ?>d</span>
                                            <?php elseif ($dias === 0): ?>
                                                <span class="badge bg-warning-subtle text-warning d-md-inline-flex mt-md-1" style="font-size: 0.7rem;">Vence Hoje</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-light border text-muted d-md-inline-flex mt-md-1" style="font-size: 0.7rem;">Em <?= $dias ?>d</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- Descrição / Categoria -->
                                    <td class="symo-m-title">
                                        <div class="fw-semibold text-truncate" style="max-width: 180px;">
                                            <?= htmlspecialchars(FormatHelper::transactionDescription($item), ENT_QUOTES, 'UTF-8') ?>
                                            <?php if (!empty($item['total_parcelas']) && (int)$item['total_parcelas'] > 1): ?>
                                                <span class="badge text-bg-light border text-muted ms-1" style="font-size: 0.7rem;">
                                                    <?= (int)$item['numero_parcela'] ?>/<?= (int)$item['total_parcelas'] ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted d-flex align-items-center gap-1">
                                            <i class="bi <?= htmlspecialchars($item['categoria_icone'] ?? 'bi-tag', ENT_QUOTES, 'UTF-8') ?>" style="color: <?= htmlspecialchars($item['categoria_cor'] ?? '#6F02FF', ENT_QUOTES, 'UTF-8') ?>;"></i>
                                            <span><?= htmlspecialchars($item['categoria_nome'] ?? 'Sem categoria', ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>

                                    <!-- Conta / Cartão -->
                                    <td class="small text-muted symo-m-meta" data-label="Conta / Cartão">
                                        <span>
                                            <?php if (!empty($item['conta_nome'])): ?>
                                                <i class="bi bi-bank me-1"></i><?= htmlspecialchars($item['conta_nome'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php elseif (!empty($item['cartao_nome'])): ?>
                                                <i class="bi bi-credit-card me-1"></i><?= htmlspecialchars($item['cartao_nome'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </span>
                                    </td>

                                    <!-- Valor -->
                                    <td class="text-end tabular-nums fw-bold symo-m-value <?= $isReceita ? 'text-success' : 'text-danger' ?>">
                                        <?= $isReceita ? '+' : '-' ?> <?= FormatHelper::currency((float) $item['valor']) ?>
                                    </td>

                                    <!-- Ação -->
                                    <td class="text-center symo-m-actions">
                                        <?php if (!empty($item['cartao_credito_id'])): ?>
                                            <a href="<?= BASE_URL ?>/faturas/<?= (int) $item['fatura_id'] ?>" class="symo-action-btn symo-action-primary" title="Ver fatura do cartão">
                                                <i class="bi bi-receipt"></i>
                                                <span>Fatura</span>
                                            </a>
                                        <?php elseif (!isset($item['pode_alterar_status']) || $item['pode_alterar_status']): ?>
                                            <form action="<?= BASE_URL ?>/transacoes/status/<?= $item['id'] ?>" method="POST" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                                                <input type="hidden" name="redirect_to" value="<?= BASE_URL ?>/dashboard">
                                                <button type="submit" class="symo-action-btn symo-action-success" title="<?= $isReceita ? 'Marcar como Recebido' : 'Marcar como Pago' ?>">
                                                    <i class="bi bi-check-lg"></i>
                                                    <span><?= $isReceita ? 'Receber' : 'Pagar' ?></span>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Widget 2: Cartões de Crédito e Faturas -->
    <div class="col-12 col-lg-5">
        <div class="symo-card h-100">
            <div class="symo-card-header d-flex justify-content-between align-items-center mb-3">
                <h3 class="symo-card-title fs-6 mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-credit-card-2-front-fill" style="color: var(--symo-primary-brand);"></i>
                    <span>Cartões de Crédito & Limites</span>
                </h3>
                <a href="<?= BASE_URL ?>/cartoes" class="btn btn-sm btn-outline-secondary py-0" style="font-size: 0.8rem;">
                    Gerenciar
                </a>
            </div>

            <?php if (empty($cartoes)): ?>
                <div class="symo-empty-state symo-empty-state-sm">
                    <div class="symo-empty-illustration" aria-hidden="true">
                        <i class="bi bi-credit-card-2-front"></i>
                    </div>
                    <h4 class="symo-empty-title">Nenhum cartão cadastrado</h4>
                    <p class="symo-empty-text">
                        Cadastre seus cartões para acompanhar limites e faturas diretamente no painel.
                    </p>
                    <div class="symo-empty-actions">
                        <a href="<?= BASE_URL ?>/cartoes" class="btn-symo-primary">
                            <i class="bi bi-plus-lg"></i>
                            <span>Cadastrar Cartão</span>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($cartoes as $card): ?>
                        <div class="p-3 border rounded-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width: 12px; height: 12px; border-radius: 50%; background-color: <?= htmlspecialchars($card['cor'], ENT_QUOTES, 'UTF-8') ?>;"></div>
                                    <span class="fw-bold" style="color: var(--symo-on-surface);"><?= htmlspecialchars($card['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <span class="badge text-bg-light border small">
                                    Fecha dia <?= $card['dia_fechamento'] ?> / Vence dia <?= $card['dia_vencimento'] ?>
                                </span>
                            </div>

                            <!-- Barra de Limite Usado -->
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Usado: <strong class="tabular-nums text-dark"><?= FormatHelper::currency((float)$card['limite_usado']) ?></strong></span>
                                <span>Limite: <strong class="tabular-nums text-dark"><?= FormatHelper::currency((float)$card['limite_credito']) ?></strong></span>
                            </div>
                            <div class="progress mb-2" style="height: 6px;">
                                <div class="progress-bar <?= ($card['porcentagem_usada'] > 80) ? 'bg-danger' : 'bg-primary' ?>" 
                                     role="progressbar" 
                                     style="width: <?= $card['porcentagem_usada'] ?>%;" 
                                     aria-valuenow="<?= $card['porcentagem_usada'] ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center small">
                                <span class="text-success fw-semibold">Disponível: <?= FormatHelper::currency((float)$card['limite_disponivel']) ?></span>
                                <a href="<?= BASE_URL ?>/cartoes/detalhes/<?= $card['id'] ?>" class="text-decoration-none fw-semibold" style="color: var(--symo-primary-brand); font-size: 0.8rem;">
                                    Ver Fatura <i class="bi bi-chevron-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 4. SCRIPTS DE RENDERIZAÇÃO DO CHART.JS LOCAL -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const brlFormatter = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

    const getChartThemePalette = () => {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            isDark,
            gridColor: isDark ? 'rgba(255, 255, 255, 0.07)' : 'rgba(0, 0, 0, 0.06)',
            tickColor: isDark ? '#b4b4bd' : '#6b7280',
            surfaceBg: isDark ? '#18181b' : '#ffffff',
            incomeBg: '#10B981',
            incomeHover: isDark ? '#34D399' : '#059669',
            expenseBg: '#EF4444',
            expenseHover: isDark ? '#F87171' : '#DC2626',
            tooltipBg: isDark ? '#1c1c22' : '#ffffff',
            tooltipBorder: isDark ? '#35353f' : '#e4e4e7',
            tooltipTitle: isDark ? '#f4f4f6' : '#18181b',
            tooltipBody: isDark ? '#d4d4d8' : '#3f3f46',
            tooltipFooter: isDark ? '#c4b5fd' : '#5300c4',
        };
    };

    const parseColorToRgb = (color) => {
        if (typeof color !== 'string') return null;
        const c = color.trim();
        const hex3 = c.match(/^#([0-9a-f]{3})$/i);
        if (hex3) {
            return hex3[1].split('').map(ch => parseInt(ch + ch, 16));
        }
        const hex6 = c.match(/^#([0-9a-f]{6})$/i);
        if (hex6) {
            return [
                parseInt(hex6[1].slice(0, 2), 16),
                parseInt(hex6[1].slice(2, 4), 16),
                parseInt(hex6[1].slice(4, 6), 16),
            ];
        }
        const rgb = c.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
        if (rgb) {
            return [Number(rgb[1]), Number(rgb[2]), Number(rgb[3])];
        }
        return null;
    };

    const relativeLuminance = ([r, g, b]) => {
        const toLinear = (v) => {
            const s = v / 255;
            return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
        };
        return 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b);
    };

    const getContrastRatio = (colorA, colorB) => {
        const rgbA = parseColorToRgb(colorA);
        const rgbB = parseColorToRgb(colorB);
        if (!rgbA || !rgbB) return 4.5;
        const lumA = relativeLuminance(rgbA);
        const lumB = relativeLuminance(rgbB);
        return (Math.max(lumA, lumB) + 0.05) / (Math.min(lumA, lumB) + 0.05);
    };

    const resolveTooltipSwatchColor = (bgColor) => {
        const p = getChartThemePalette();
        const safeBg = (typeof bgColor === 'string' && bgColor.trim() !== '') ? bgColor : '#6F02FF';
        const needsOutline = getContrastRatio(safeBg, p.tooltipBg) < 2.2;
        return {
            backgroundColor: safeBg,
            borderColor: needsOutline
                ? (p.isDark ? 'rgba(244, 244, 246, 0.55)' : 'rgba(24, 24, 27, 0.42)')
                : safeBg,
            borderWidth: needsOutline ? 1 : 0,
        };
    };

    const buildTooltipTheme = (p) => ({
        backgroundColor: p.tooltipBg,
        multiKeyBackground: 'transparent',
        titleColor: p.tooltipTitle,
        bodyColor: p.tooltipBody,
        footerColor: p.tooltipFooter,
        borderColor: p.tooltipBorder,
        borderWidth: 1,
        cornerRadius: 10,
        padding: 12,
        boxWidth: 9,
        boxHeight: 9,
        boxPadding: 6,
        usePointStyle: true,
        titleFont: { family: 'Inter', size: 13, weight: '700' },
        bodyFont: { family: 'Inter', size: 12, weight: '500' },
        footerFont: { family: 'Inter', size: 12, weight: '700' },
        footerMarginTop: 8,
    });

    const formatCompactCurrencyTick = (value, isMobile) => {
        const num = Number(value) || 0;
        if (!isMobile) {
            return 'R$ ' + num.toLocaleString('pt-BR');
        }
        const abs = Math.abs(num);
        if (abs >= 1000000) {
            return 'R$ ' + (num / 1000000).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + 'M';
        }
        if (abs >= 1000) {
            return 'R$ ' + (num / 1000).toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + 'k';
        }
        return 'R$ ' + num.toLocaleString('pt-BR');
    };

    let chartEvolucaoInstance = null;
    let chartCategoriasInstance = null;

    // -------------------------------------------------------------------------
    // GRÁFICO 1: EVOLUÇÃO MENSAL (6 MESES NO DESKTOP / 3 MESES PAGINADOS NO MOBILE)
    // -------------------------------------------------------------------------
    const ctxEvolucao = document.getElementById('chartEvolucaoMensal');
    if (ctxEvolucao) {
        const evolucaoDados = <?= json_encode($evolucaoMensal, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const chartPalette = getChartThemePalette();
        const mobileMedia = window.matchMedia('(max-width: 767.98px)');
        const pagerEl = document.getElementById('chartEvolucaoPager');
        const prevBtn = document.getElementById('chartEvolucaoPrevBtn');
        const nextBtn = document.getElementById('chartEvolucaoNextBtn');
        const rangeLabel = document.getElementById('chartEvolucaoRangeLabel');
        const pagerDots = pagerEl ? Array.from(pagerEl.querySelectorAll('[data-chart-page]')) : [];
        const swipeArea = document.getElementById('chartEvolucaoSwipeArea');

        const PAGE_SIZE = 3;
        const totalPages = Math.max(1, Math.ceil(evolucaoDados.length / PAGE_SIZE));
        let mobilePage = totalPages - 1; // Abre nos 3 meses mais recentes no mobile

        // Teto do eixo Y do semestre para manter proporção justa entre as 2 páginas no mobile
        const maxSemestre = evolucaoDados.reduce((acc, item) => {
            return Math.max(acc, Number(item.total_receitas) || 0, Number(item.total_despesas) || 0);
        }, 0);

        const getVisibleEvolucao = () => {
            if (!mobileMedia.matches || evolucaoDados.length <= PAGE_SIZE) {
                return evolucaoDados;
            }
            const start = mobilePage * PAGE_SIZE;
            return evolucaoDados.slice(start, start + PAGE_SIZE);
        };

        const syncPagerUI = (slice) => {
            if (!pagerEl) return;
            if (evolucaoDados.length <= PAGE_SIZE) {
                pagerEl.classList.add('d-none');
                return;
            }
            if (rangeLabel && slice.length > 0) {
                const first = slice[0].label || '';
                const last = slice[slice.length - 1].label || '';
                rangeLabel.textContent = first === last ? first : `${first} – ${last}`;
            }
            if (prevBtn) prevBtn.disabled = mobilePage <= 0;
            if (nextBtn) nextBtn.disabled = mobilePage >= totalPages - 1;
            pagerDots.forEach((dot) => {
                const idx = Number(dot.getAttribute('data-chart-page'));
                const active = idx === mobilePage;
                dot.classList.toggle('is-active', active);
                dot.setAttribute('aria-selected', active ? 'true' : 'false');
            });
        };

        const initialSlice = getVisibleEvolucao();
        syncPagerUI(initialSlice);

        const isMobileInit = mobileMedia.matches;
        chartEvolucaoInstance = new Chart(ctxEvolucao, {
            type: 'bar',
            data: {
                labels: initialSlice.map(item => item.label),
                datasets: [
                    {
                        label: 'Receitas',
                        data: initialSlice.map(item => Number(item.total_receitas) || 0),
                        backgroundColor: chartPalette.incomeBg,
                        hoverBackgroundColor: chartPalette.incomeHover,
                        borderRadius: isMobileInit ? 4 : 6,
                        borderSkipped: 'bottom',
                        barPercentage: isMobileInit ? 0.74 : 0.65,
                        categoryPercentage: isMobileInit ? 0.76 : 0.72,
                        maxBarThickness: isMobileInit ? 34 : 28
                    },
                    {
                        label: 'Despesas',
                        data: initialSlice.map(item => Number(item.total_despesas) || 0),
                        backgroundColor: chartPalette.expenseBg,
                        hoverBackgroundColor: chartPalette.expenseHover,
                        borderRadius: isMobileInit ? 4 : 6,
                        borderSkipped: 'bottom',
                        barPercentage: isMobileInit ? 0.74 : 0.65,
                        categoryPercentage: isMobileInit ? 0.76 : 0.72,
                        maxBarThickness: isMobileInit ? 34 : 28
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...buildTooltipTheme(chartPalette),
                        callbacks: {
                            labelColor: function(context) {
                                const bg = context.dataset?.backgroundColor;
                                return resolveTooltipSwatchColor(Array.isArray(bg) ? bg[context.dataIndex] : bg);
                            },
                            label: function(context) {
                                const label = context.dataset.label || '';
                                const val = context.parsed.y !== null ? brlFormatter.format(context.parsed.y) : '';
                                return ` ${label}: ${val}`;
                            },
                            footer: function(items) {
                                if (!items || items.length === 0) return '';
                                const rec = Number(items.find(i => i.datasetIndex === 0)?.parsed?.y || 0);
                                const desp = Number(items.find(i => i.datasetIndex === 1)?.parsed?.y || 0);
                                const balanco = rec - desp;
                                const sinal = balanco > 0 ? '+' : '';
                                return `Balanço: ${sinal}${brlFormatter.format(balanco)}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            color: chartPalette.tickColor,
                            font: {
                                family: 'Inter',
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: (isMobileInit && maxSemestre > 0) ? maxSemestre : undefined,
                        border: {
                            display: false
                        },
                        grid: {
                            color: chartPalette.gridColor
                        },
                        ticks: {
                            color: chartPalette.tickColor,
                            maxTicksLimit: isMobileInit ? 5 : 6,
                            font: {
                                family: 'Inter',
                                size: 11
                            },
                            callback: function(value) {
                                return formatCompactCurrencyTick(value, mobileMedia.matches);
                            }
                        }
                    }
                }
            }
        });

        const updateEvolucaoView = (animate = true) => {
            if (!chartEvolucaoInstance) return;
            const isMobile = mobileMedia.matches;
            const slice = getVisibleEvolucao();
            syncPagerUI(slice);

            chartEvolucaoInstance.data.labels = slice.map(item => item.label);
            chartEvolucaoInstance.data.datasets[0].data = slice.map(item => Number(item.total_receitas) || 0);
            chartEvolucaoInstance.data.datasets[1].data = slice.map(item => Number(item.total_despesas) || 0);
            chartEvolucaoInstance.data.datasets.forEach((ds) => {
                ds.borderRadius = isMobile ? 4 : 6;
                ds.barPercentage = isMobile ? 0.74 : 0.65;
                ds.categoryPercentage = isMobile ? 0.76 : 0.72;
                ds.maxBarThickness = isMobile ? 34 : 28;
            });
            chartEvolucaoInstance.options.scales.y.suggestedMax = (isMobile && maxSemestre > 0) ? maxSemestre : undefined;
            chartEvolucaoInstance.options.scales.y.ticks.maxTicksLimit = isMobile ? 5 : 6;
            chartEvolucaoInstance.update(animate ? 'active' : 'none');
        };

        const setMobilePage = (nextPage) => {
            const clamped = Math.max(0, Math.min(totalPages - 1, nextPage));
            if (clamped === mobilePage) return;
            mobilePage = clamped;
            updateEvolucaoView(true);
        };

        prevBtn?.addEventListener('click', () => setMobilePage(mobilePage - 1));
        nextBtn?.addEventListener('click', () => setMobilePage(mobilePage + 1));
        pagerDots.forEach((dot) => {
            dot.addEventListener('click', () => setMobilePage(Number(dot.getAttribute('data-chart-page'))));
        });

        // Suporte a arraste/swipe horizontal no mobile para alternar entre os 3 meses
        if (swipeArea) {
            let touchStartX = 0;
            let touchStartY = 0;
            let touchTracking = false;

            swipeArea.addEventListener('touchstart', (e) => {
                if (!mobileMedia.matches || e.touches.length !== 1) return;
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                touchTracking = true;
            }, { passive: true });

            swipeArea.addEventListener('touchend', (e) => {
                if (!touchTracking || !mobileMedia.matches || e.changedTouches.length !== 1) return;
                touchTracking = false;
                const dx = e.changedTouches[0].clientX - touchStartX;
                const dy = e.changedTouches[0].clientY - touchStartY;
                if (Math.abs(dx) >= 42 && Math.abs(dx) > Math.abs(dy) * 1.25) {
                    if (dx > 0) {
                        setMobilePage(mobilePage - 1);
                    } else {
                        setMobilePage(mobilePage + 1);
                    }
                }
            }, { passive: true });
        }

        if (typeof mobileMedia.addEventListener === 'function') {
            mobileMedia.addEventListener('change', () => updateEvolucaoView(false));
        }
    }

    // -------------------------------------------------------------------------
    // GRÁFICO 2: DESPESAS POR CATEGORIA (DONUT)
    // -------------------------------------------------------------------------
    const ctxCategorias = document.getElementById('chartCategorias');
    if (ctxCategorias) {
        const categoriasDados = <?= json_encode($despesasCategoria, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        if (categoriasDados && categoriasDados.length > 0) {
            const chartPalette = getChartThemePalette();
            const catLabels = categoriasDados.map(item => item.nome);
            const catValues = categoriasDados.map(item => Number(item.total_valor) || 0);
            const catColors = categoriasDados.map(item => item.cor || '#6F02FF');
            const catPercentuais = categoriasDados.map(item => item.percentual);
            const donutBorderWidth = categoriasDados.length > 1 ? 2 : 0;

            chartCategoriasInstance = new Chart(ctxCategorias, {
                type: 'doughnut',
                data: {
                    labels: catLabels,
                    datasets: [{
                        data: catValues,
                        backgroundColor: catColors,
                        borderColor: chartPalette.surfaceBg,
                        borderWidth: donutBorderWidth,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    layout: {
                        padding: 6
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            ...buildTooltipTheme(chartPalette),
                            callbacks: {
                                labelColor: function(context) {
                                    const bg = catColors[context.dataIndex] || '#6F02FF';
                                    return resolveTooltipSwatchColor(bg);
                                },
                                label: function(context) {
                                    const value = Number(context.parsed) || 0;
                                    const pct = catPercentuais[context.dataIndex];
                                    const formatted = brlFormatter.format(value);
                                    return pct !== undefined ? ` ${formatted} (${pct}%)` : ` ${formatted}`;
                                }
                            }
                        }
                    }
                }
            });
        }
    }

    // Atualiza cores de grade, rótulos, bordas e tooltips de ambos os gráficos ao vivo ao trocar de tema
    window.addEventListener('symo:themechange', () => {
        const p = getChartThemePalette();
        const tooltipTheme = buildTooltipTheme(p);

        if (chartEvolucaoInstance) {
            chartEvolucaoInstance.options.scales.x.ticks.color = p.tickColor;
            chartEvolucaoInstance.options.scales.y.ticks.color = p.tickColor;
            chartEvolucaoInstance.options.scales.y.grid.color = p.gridColor;
            chartEvolucaoInstance.data.datasets[0].hoverBackgroundColor = p.incomeHover;
            chartEvolucaoInstance.data.datasets[1].hoverBackgroundColor = p.expenseHover;
            Object.assign(chartEvolucaoInstance.options.plugins.tooltip, tooltipTheme);
            chartEvolucaoInstance.update('none');
        }

        if (chartCategoriasInstance) {
            chartCategoriasInstance.data.datasets[0].borderColor = p.surfaceBg;
            Object.assign(chartCategoriasInstance.options.plugins.tooltip, tooltipTheme);
            chartCategoriasInstance.update('none');
        }
    });

    // -------------------------------------------------------------------------
    // MODAL DE LANÇAMENTOS NO DASHBOARD: COMPORTAMENTO DE DESPESA
    // -------------------------------------------------------------------------
    const selectMeioDash = document.getElementById('dash_desp_meio');
    const wrapContaDash = document.getElementById('dash_wrapper_select_conta');
    const wrapCartaoDash = document.getElementById('dash_wrapper_select_cartao');
    const wrapFaturaDash = document.getElementById('dash_wrapper_select_fatura');
    const wrapStatusDash = document.getElementById('dash_wrapper_status_despesa');
    const selectContaDash = document.getElementById('dash_desp_conta');
    const selectCartaoDash = document.getElementById('dash_desp_cartao');
    const selectFaturaDash = document.getElementById('dash_desp_fatura');
    const dataCompraDash = document.getElementById('dash_desp_data');
    const alertaFallbackDash = document.getElementById('dash_alerta_fatura_fallback');
    const msgFallbackDash = document.getElementById('dash_msg_fatura_fallback');
    const statusDespDash = document.getElementById('dash_desp_status');
    const alertaLimiteDash = document.getElementById('dash_desp_alerta_limite');
    const valorDespDash = document.getElementById('dash_desp_valor');
    const checkParceladoDash = document.getElementById('dash_check_parcelado');
    const wrapParcelasDash = document.getElementById('dash_wrapper_parcelas');
    const selectCatDespDash = document.getElementById('dash_desp_categoria');
    const selectContaRecDash = document.getElementById('dash_rec_conta');
    const selectCatRecDash = document.getElementById('dash_rec_categoria');

    const categoriasPorProprietarioDash = <?= json_encode($categoriasPorProprietario ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const currentLoggedUserIdDash = <?= (int) ($user['id'] ?? 0) ?>;

    function popularCategoriasDash(selectCatEl, ownerId, tipo) {
        if (!selectCatEl) return;
        const ownerData = categoriasPorProprietarioDash[String(ownerId)] || categoriasPorProprietarioDash[String(currentLoggedUserIdDash)] || { receita: [], despesa: [] };
        const lista = tipo === 'receita' ? (ownerData.receita || []) : (ownerData.despesa || []);
        const valAtual = selectCatEl.value;
        selectCatEl.innerHTML = '';
        lista.forEach(cat => {
            const opt = document.createElement('option');
            opt.value = cat.id;
            opt.textContent = cat.nome;
            if (String(cat.id) === String(valAtual)) opt.selected = true;
            selectCatEl.appendChild(opt);
        });
    }

    selectContaDash?.addEventListener('change', () => {
        const ownerId = selectContaDash.selectedOptions[0]?.dataset.ownerId || currentLoggedUserIdDash;
        popularCategoriasDash(selectCatDespDash, ownerId, 'despesa');
    });

    selectContaRecDash?.addEventListener('change', () => {
        const ownerId = selectContaRecDash.selectedOptions[0]?.dataset.ownerId || currentLoggedUserIdDash;
        popularCategoriasDash(selectCatRecDash, ownerId, 'receita');
    });
    if (selectContaRecDash && selectContaRecDash.selectedOptions[0]) {
        popularCategoriasDash(selectCatRecDash, selectContaRecDash.selectedOptions[0].dataset.ownerId || currentLoggedUserIdDash, 'receita');
    }

    async function carregarFaturasDash() {
        if (!selectCartaoDash || !selectCartaoDash.value || !dataCompraDash) return;
        const cardId = selectCartaoDash.value;
        const dataVal = dataCompraDash.value;
        if (!cardId) return;

        try {
            if (selectFaturaDash) {
                selectFaturaDash.innerHTML = '<option value="">Carregando faturas...</option>';
                selectFaturaDash.disabled = true;
            }
            if (alertaFallbackDash) alertaFallbackDash.classList.add('d-none');

            const resp = await fetch('<?= BASE_URL ?>/cartoes/faturas-disponiveis/' + cardId + '?data_transacao=' + encodeURIComponent(dataVal));
            if (!resp.ok) throw new Error('Falha ao carregar faturas');
            const res = await resp.json();

            if (selectFaturaDash) {
                selectFaturaDash.innerHTML = '';
                if (res.faturas && res.faturas.length > 0) {
                    res.faturas.forEach(inv => {
                        const opt = document.createElement('option');
                        opt.value = inv.id;
                        opt.textContent = inv.label;
                        if (inv.paga) {
                            opt.disabled = true;
                        }
                        if (inv.id === res.fatura_sugerida_id) {
                            opt.selected = true;
                        }
                        selectFaturaDash.appendChild(opt);
                    });
                    selectFaturaDash.disabled = false;
                } else {
                    selectFaturaDash.innerHTML = '<option value="" disabled selected>Nenhuma fatura disponível</option>';
                }
            }

            if (res.fallback_usado && alertaFallbackDash && msgFallbackDash) {
                msgFallbackDash.textContent = res.mensagem_fallback;
                alertaFallbackDash.classList.remove('d-none');
            }
        } catch (e) {
            if (selectFaturaDash) {
                selectFaturaDash.innerHTML = '<option value="" disabled selected>Erro ao carregar faturas</option>';
            }
        }
    }

    function toggleDashExpensePayment() {
        if (!selectMeioDash) return;
        const selectedMethod = selectMeioDash.selectedOptions[0];
        const isCredit = selectedMethod?.dataset.ehCredito === '1';

        if (wrapContaDash) wrapContaDash.classList.toggle('d-none', isCredit);
        if (wrapCartaoDash) wrapCartaoDash.classList.toggle('d-none', !isCredit);
        if (wrapFaturaDash) wrapFaturaDash.classList.toggle('d-none', !isCredit);
        if (wrapStatusDash) wrapStatusDash.classList.toggle('d-none', isCredit);

        if (selectContaDash) {
            selectContaDash.disabled = isCredit;
            selectContaDash.required = !isCredit;
            if (isCredit) window.SymoForms?.clearFieldError(selectContaDash);
        }
        if (selectCartaoDash) {
            selectCartaoDash.disabled = !isCredit;
            selectCartaoDash.required = isCredit;
            if (!isCredit) window.SymoForms?.clearFieldError(selectCartaoDash);
        }
        if (selectFaturaDash) {
            selectFaturaDash.disabled = !isCredit;
        }
        if (statusDespDash) {
            statusDespDash.disabled = isCredit;
        }
        if (alertaLimiteDash) {
            alertaLimiteDash.classList.add('d-none');
            if (isCredit && selectCartaoDash?.selectedOptions[0]?.value) {
                const disponivel = Number(selectCartaoDash.selectedOptions[0].dataset.limiteDisponivel || 0);
                const valor = Number(valorDespDash?.value.replace(/\./g, '').replace(',', '.').replace(/[^\d.-]/g, '')) || 0;
                if (valor > disponivel) {
                    alertaLimiteDash.classList.remove('d-none');
                }
            }
        }

        if (isCredit && selectCartaoDash?.value) {
            popularCategoriasDash(selectCatDespDash, currentLoggedUserIdDash, 'despesa');
            carregarFaturasDash();
        } else {
            const ownerId = selectContaDash?.selectedOptions[0]?.dataset.ownerId || currentLoggedUserIdDash;
            popularCategoriasDash(selectCatDespDash, ownerId, 'despesa');
            if (alertaFallbackDash) {
                alertaFallbackDash.classList.add('d-none');
            }
        }
    }

    selectMeioDash?.addEventListener('change', toggleDashExpensePayment);
    selectCartaoDash?.addEventListener('change', () => {
        toggleDashExpensePayment();
        carregarFaturasDash();
    });
    dataCompraDash?.addEventListener('change', carregarFaturasDash);
    valorDespDash?.addEventListener('input', toggleDashExpensePayment);
    toggleDashExpensePayment();

    if (checkParceladoDash && wrapParcelasDash) {
        checkParceladoDash.addEventListener('change', () => {
            if (checkParceladoDash.checked) {
                wrapParcelasDash.classList.remove('d-none');
            } else {
                wrapParcelasDash.classList.add('d-none');
                window.SymoForms?.clearFieldError(document.getElementById('dash_desp_total_parcelas'));
            }
        });
    }
});
</script>

<!-- Modal Único de Lançamento no Dashboard (Abas Despesa e Receita) -->
<div class="modal fade" id="modalNovoLancamento" tabindex="-1" aria-labelledby="modalNovoLancamentoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content symo-modal-content">
            <div class="modal-header border-bottom" style="background-color: var(--symo-primary-brand); color: white;">
                <h5 class="modal-title fw-bold mb-0" id="modalNovoLancamentoLabel">
                    <i class="bi bi-plus-circle me-1"></i> Novo Lançamento
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Seletor de Abas: Despesa / Receita -->
                <ul class="nav nav-pills nav-pills-symo nav-fill mb-4" id="tabNovoLancamento" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active tab-despesa-active d-flex align-items-center justify-content-center gap-2" id="pill-despesa-tab" data-bs-toggle="pill" data-bs-target="#pane-modal-despesa" type="button" role="tab" aria-controls="pane-modal-despesa" aria-selected="true">
                            <i class="bi bi-arrow-up-circle"></i>
                            <span>Despesa</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link tab-receita-active d-flex align-items-center justify-content-center gap-2" id="pill-receita-tab" data-bs-toggle="pill" data-bs-target="#pane-modal-receita" type="button" role="tab" aria-controls="pane-modal-receita" aria-selected="false">
                            <i class="bi bi-arrow-down-circle"></i>
                            <span>Receita</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="tabNovoLancamentoContent">
                    <!-- ABA 1: NOVA DESPESA -->
                    <div class="tab-pane fade show active" id="pane-modal-despesa" role="tabpanel" aria-labelledby="pill-despesa-tab">
                        <form action="<?= BASE_URL ?>/transacoes/salvar" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                            <input type="hidden" name="tipo" value="despesa">
                            <input type="hidden" name="redirect_to" value="/dashboard?mes=<?= $mes ?>&ano=<?= $ano ?>">

                            <div class="mb-3">
                                <label for="dash_desp_descricao" class="form-label fw-semibold">Descrição</label>
                                <input type="text" class="form-control" id="dash_desp_descricao" name="descricao" placeholder="Ex: Supermercado, Aluguel, Farmácia" required>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="dash_desp_valor" class="form-label fw-semibold">Valor (R$)</label>
                                    <input type="text" class="form-control money-mask tabular-nums text-end fw-bold text-danger" id="dash_desp_valor" name="valor" placeholder="R$ 0,00" required>
                                </div>
                                <div class="col-6">
                                    <label for="dash_desp_data" class="form-label fw-semibold">Data da Compra</label>
                                    <input type="date" class="form-control" id="dash_desp_data" name="data_transacao" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="dash_desp_categoria" class="form-label fw-semibold">Categoria</label>
                                    <select class="form-select" id="dash_desp_categoria" name="categoria_id" required>
                                        <?php foreach ($categoriasDespesa as $cat): ?>
                                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label for="dash_desp_meio" class="form-label fw-semibold">Forma de Pagamento</label>
                                    <select class="form-select" id="dash_desp_meio" name="meio_pagamento_id" required>
                                        <option value="" selected disabled>Selecione</option>
                                        <?php foreach ($meiosPagamento as $mp): ?>
                                            <option value="<?= $mp['id'] ?>" data-eh-credito="<?= in_array($mp['eh_credito'], [true, 1, '1', 't', 'true'], true) ? '1' : '0' ?>">
                                                <?= htmlspecialchars($mp['nome'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3" id="dash_wrapper_select_conta">
                                <label for="dash_desp_conta" class="form-label fw-semibold">Conta Bancária</label>
                                <select class="form-select" id="dash_desp_conta" name="conta_id">
                                    <option value="" selected disabled>Selecione uma conta</option>
                                    <?php foreach ($contas as $acc): ?>
                                        <option value="<?= $acc['id'] ?>" data-owner-id="<?= (int) $acc['usuario_id'] ?>">
                                            <?= htmlspecialchars($acc['nome'], ENT_QUOTES, 'UTF-8') ?><?= ((int) ($acc['eh_proprietario'] ?? 1) === 0) ? ' (' . htmlspecialchars((string) ($acc['proprietario_nome'] ?? 'Compartilhada'), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Select Condicional: Cartão de Crédito -->
                            <div class="mb-3 d-none" id="dash_wrapper_select_cartao">
                                <label for="dash_desp_cartao" class="form-label fw-semibold">Cartão de Crédito</label>
                                <select class="form-select" id="dash_desp_cartao" name="cartao_credito_id" disabled>
                                    <option value="" selected disabled>Selecione um cartão</option>
                                    <?php foreach ($cartoes as $c): ?>
                                        <?php if ($c['status'] === 'ativo'): ?>
                                            <option value="<?= $c['id'] ?>" data-limite-disponivel="<?= htmlspecialchars((string) $c['limite_disponivel'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8') ?> (Disp.: <?= FormatHelper::currency((float) $c['limite_disponivel']) ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Select Condicional: Fatura de Destino do Cartão -->
                            <div class="mb-3 d-none" id="dash_wrapper_select_fatura">
                                <label for="dash_desp_fatura" class="form-label fw-semibold d-flex justify-content-between align-items-center mb-1">
                                    <span>Fatura de Destino</span>
                                    <span class="badge bg-light text-muted border fw-normal" style="font-size: 0.75rem;">Calculada pela data da compra</span>
                                </label>
                                <select class="form-select" id="dash_desp_fatura" name="fatura_id" disabled>
                                    <option value="" selected disabled>Selecione um cartão para carregar as faturas</option>
                                </select>
                                <div class="alert alert-info py-2 px-3 mt-2 small d-none" id="dash_alerta_fatura_fallback" role="alert">
                                    <i class="bi bi-info-circle me-1"></i> <span id="dash_msg_fatura_fallback"></span>
                                </div>
                            </div>
                            <div class="alert alert-warning py-2 d-none" id="dash_desp_alerta_limite" role="status">
                                A compra ultrapassa o limite disponível do cartão. O lançamento será permitido, mas confira o limite com a instituição.
                            </div>

                            <!-- Opção de Parcelamento -->
                            <div class="p-3 bg-light border rounded mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="dash_check_parcelado" name="parcelado" value="1">
                                    <label class="form-check-label fw-semibold" for="dash_check_parcelado">Compra Parcelada</label>
                                </div>
                                <div class="d-none" id="dash_wrapper_parcelas">
                                    <label for="dash_desp_total_parcelas" class="form-label small fw-semibold">Quantidade de Parcelas (2 a 72x)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" class="form-control text-center tabular-nums" id="dash_desp_total_parcelas" name="total_parcelas" min="2" max="72" value="2">
                                        <span class="input-group-text">parcelas mensais</span>
                                    </div>
                                    <small class="text-muted d-block mt-1">O sistema gerará um lançamento por parcela e exibirá a numeração separadamente ao lado da descrição.</small>
                                </div>
                            </div>

                            <div class="row g-2 mb-3" id="dash_wrapper_status_despesa">
                                <div class="col-12">
                                    <label for="dash_desp_status" class="form-label fw-semibold">Status Inicial</label>
                                    <select class="form-select" id="dash_desp_status" name="status">
                                        <option value="pago" selected>Pago (Já liquidado)</option>
                                        <option value="pendente">Pendente (A Pagar)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="dash_desp_obs" class="form-label small text-muted">Observações</label>
                                <textarea class="form-control" id="dash_desp_obs" name="observacoes" rows="2" placeholder="Notas adicionais (opcional)"></textarea>
                            </div>

                            <div class="d-flex justify-content-end gap-2 border-top pt-3">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn-symo-primary">Salvar Despesa</button>
                            </div>
                        </form>
                    </div>

                    <!-- ABA 2: NOVA RECEITA -->
                    <div class="tab-pane fade" id="pane-modal-receita" role="tabpanel" aria-labelledby="pill-receita-tab">
                        <form action="<?= BASE_URL ?>/transacoes/salvar" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                            <input type="hidden" name="tipo" value="receita">
                            <input type="hidden" name="redirect_to" value="/dashboard?mes=<?= $mes ?>&ano=<?= $ano ?>">

                            <div class="mb-3">
                                <label for="dash_rec_descricao" class="form-label fw-semibold">Descrição</label>
                                <input type="text" class="form-control" id="dash_rec_descricao" name="descricao" placeholder="Ex: Salário Mensal, Freelance, Rendimentos" required>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="dash_rec_valor" class="form-label fw-semibold">Valor (R$)</label>
                                    <input type="text" class="form-control money-mask tabular-nums text-end fw-bold text-success" id="dash_rec_valor" name="valor" placeholder="R$ 0,00" required>
                                </div>
                                <div class="col-6">
                                    <label for="dash_rec_data" class="form-label fw-semibold">Data de Recebimento</label>
                                    <input type="date" class="form-control" id="dash_rec_data" name="data_transacao" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="dash_rec_categoria" class="form-label fw-semibold">Categoria</label>
                                    <select class="form-select" id="dash_rec_categoria" name="categoria_id" required>
                                        <?php foreach ($categoriasReceita as $cat): ?>
                                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label for="dash_rec_conta" class="form-label fw-semibold">Conta de Destino</label>
                                    <select class="form-select" id="dash_rec_conta" name="conta_id" required>
                                        <?php foreach ($contas as $acc): ?>
                                            <option value="<?= $acc['id'] ?>" data-owner-id="<?= (int) $acc['usuario_id'] ?>">
                                                <?= htmlspecialchars($acc['nome'], ENT_QUOTES, 'UTF-8') ?><?= ((int) ($acc['eh_proprietario'] ?? 1) === 0) ? ' (' . htmlspecialchars((string) ($acc['proprietario_nome'] ?? 'Compartilhada'), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="dash_rec_meio" class="form-label fw-semibold">Meio de Pagamento</label>
                                    <select class="form-select" id="dash_rec_meio" name="meio_pagamento_id" required>
                                        <?php foreach ($meiosPagamento as $mp): ?>
                                            <option value="<?= $mp['id'] ?>"><?= htmlspecialchars($mp['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label for="dash_rec_status" class="form-label fw-semibold">Status Inicial</label>
                                    <select class="form-select" id="dash_rec_status" name="status">
                                        <option value="recebido" selected>Recebido (Efetivado)</option>
                                        <option value="pendente">Pendente (A Receber)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="dash_rec_obs" class="form-label small text-muted">Observações</label>
                                <textarea class="form-control" id="dash_rec_obs" name="observacoes" rows="2" placeholder="Notas adicionais (opcional)"></textarea>
                            </div>

                            <div class="d-flex justify-content-end gap-2 border-top pt-3">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn-symo-revenue">Salvar Receita</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
