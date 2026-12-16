<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Lançamentos Financeiros (Receitas, Despesas e Parcelamento)
 */
$mesesNomes = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$anoAtual = (int) date('Y');
?>
<!-- Cabeçalho e Ações Principais -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--symo-on-surface);">Lançamentos</h1>
        <p class="text-muted mb-0" style="font-size: 0.95rem;">
            Gerencie todas as receitas, despesas à vista e compras parceladas do orçamento.
        </p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn-symo-primary d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNovaDespesa">
            <i class="bi bi-arrow-up-circle"></i>
            <span>Nova Despesa</span>
        </button>
        <button type="button" class="btn-symo-revenue d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNovaReceita">
            <i class="bi bi-arrow-down-circle"></i>
            <span>Nova Receita</span>
        </button>
    </div>
</div>

<!-- Cards Resumo Financeiro do Período -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="symo-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="label-caps text-success"><i class="bi bi-arrow-down-left me-1"></i> Receitas do Período</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    <?= FormatHelper::currency((float) $resumo['receitas_recebidas']) ?> recebido
                </span>
            </div>
            <div class="kpi-value fs-2 fw-bold tabular-nums text-success">
                <?= FormatHelper::currency((float) $resumo['total_receitas']) ?>
            </div>
            <div class="text-muted small">
                Pendente: <strong class="tabular-nums"><?= FormatHelper::currency((float) $resumo['receitas_pendentes']) ?></strong>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="symo-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="label-caps text-danger"><i class="bi bi-arrow-up-right me-1"></i> Despesas do Período</span>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                    <?= FormatHelper::currency((float) $resumo['despesas_pagas']) ?> pago
                </span>
            </div>
            <div class="kpi-value fs-2 fw-bold tabular-nums text-danger">
                <?= FormatHelper::currency((float) $resumo['total_despesas']) ?>
            </div>
            <div class="text-muted small">
                Pendente: <strong class="tabular-nums"><?= FormatHelper::currency((float) $resumo['despesas_pendentes']) ?></strong>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="symo-card">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="label-caps" style="color: var(--symo-primary-brand);"><i class="bi bi-wallet2 me-1"></i> Balanço do Período</span>
            </div>
            <div class="kpi-value fs-2 fw-bold tabular-nums <?= $resumo['saldo_periodo'] >= 0 ? 'text-primary' : 'text-danger' ?>">
                <?= FormatHelper::currency((float) $resumo['saldo_periodo']) ?>
            </div>
            <div class="text-muted small">
                Resultado líquido de competência
            </div>
        </div>
    </div>
</div>

<!-- Filtros Avançados -->
<div class="symo-card mb-4 p-3 bg-light border">
    <form method="GET" action="<?= BASE_URL ?>/transacoes" class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label for="filter_mes" class="form-label small fw-semibold mb-1">Mês</label>
            <select class="form-select form-select-sm" id="filter_mes" name="mes">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= (int)$filters['mes'] === $m ? 'selected' : '' ?>>
                        <?= $mesesNomes[$m] ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter_ano" class="form-label small fw-semibold mb-1">Ano</label>
            <select class="form-select form-select-sm" id="filter_ano" name="ano">
                <?php for ($a = $anoAtual - 2; $a <= $anoAtual + 2; $a++): ?>
                    <option value="<?= $a ?>" <?= (int)$filters['ano'] === $a ? 'selected' : '' ?>>
                        <?= $a ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter_tipo" class="form-label small fw-semibold mb-1">Tipo</label>
            <select class="form-select form-select-sm" id="filter_tipo" name="tipo">
                <option value="">Todos os tipos</option>
                <option value="receita" <?= $filters['tipo'] === 'receita' ? 'selected' : '' ?>>Receitas</option>
                <option value="despesa" <?= $filters['tipo'] === 'despesa' ? 'selected' : '' ?>>Despesas</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter_status" class="form-label small fw-semibold mb-1">Status</label>
            <select class="form-select form-select-sm" id="filter_status" name="status">
                <option value="">Todos os status</option>
                <option value="pendente" <?= $filters['status'] === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                <option value="pago" <?= $filters['status'] === 'pago' ? 'selected' : '' ?>>Pago</option>
                <option value="recebido" <?= $filters['status'] === 'recebido' ? 'selected' : '' ?>>Recebido</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter_conta" class="form-label small fw-semibold mb-1">Conta Bancária</label>
            <select class="form-select form-select-sm" id="filter_conta" name="conta_id">
                <option value="">Todas as contas</option>
                <?php foreach ($contas as $acc): ?>
                    <option value="<?= $acc['id'] ?>" <?= (int)$filters['conta_id'] === (int)$acc['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($acc['nome'], ENT_QUOTES, 'UTF-8') ?><?= ((int) ($acc['eh_proprietario'] ?? 1) === 0) ? ' (' . htmlspecialchars((string) ($acc['proprietario_nome'] ?? 'Compartilhada'), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter_categoria" class="form-label small fw-semibold mb-1">Categoria</label>
            <select class="form-select form-select-sm" id="filter_categoria" name="categoria_id">
                <option value="">Todas as categorias</option>
                <?php foreach (($categoriasFiltro ?? []) as $catF): ?>
                    <option value="<?= (int) $catF['id'] ?>" <?= (int) ($filters['categoria_id'] ?? 0) === (int) $catF['id'] ? 'selected' : '' ?>>
                        <?= ucfirst((string) $catF['tipo']) ?>: <?= htmlspecialchars($catF['nome'], ENT_QUOTES, 'UTF-8') ?><?= ((int) ($catF['eh_propria'] ?? 1) === 0) ? ' (' . htmlspecialchars((string) ($catF['proprietario_nome'] ?? ''), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-symo-primary w-100 fw-semibold">
                <i class="bi bi-funnel me-1"></i> Filtrar
            </button>
            <a href="<?= BASE_URL ?>/transacoes" class="btn btn-sm btn-outline-secondary" title="Limpar Filtros">
                <i class="bi bi-x-lg"></i>
            </a>
        </div>
    </form>
</div>

<!-- Tabela de Lançamentos -->
<div class="symo-card p-0 overflow-hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
        <h5 class="mb-0 fw-bold fs-6" style="color: var(--symo-on-surface);">
            <i class="bi bi-receipt-cutoff me-2 text-muted"></i>Extrato de Lançamentos
        </h5>
        <span class="badge text-bg-secondary rounded-pill"><?= count($transacoes) ?> lançamentos</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-finance symo-mobile-feed">
            <thead class="table-light">
                <tr class="label-caps">
                    <th scope="col" style="padding-left: 1.5rem;">Data</th>
                    <th scope="col">Categoria</th>
                    <th scope="col">Descrição</th>
                    <th scope="col">Origem / Destino</th>
                    <th scope="col" class="text-center">Status</th>
                    <th scope="col" class="text-end">Valor</th>
                    <th scope="col" class="text-end" style="padding-right: 1.5rem;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transacoes)): ?>
                    <?php
                        $temFiltroTransacao = !empty($filters['tipo'])
                            || !empty($filters['status'])
                            || !empty($filters['conta_id'])
                            || !empty($filters['categoria_id'])
                            || (int) ($filters['mes'] ?? 0) !== (int) date('n')
                            || (int) ($filters['ano'] ?? 0) !== (int) date('Y');
                    ?>
                    <tr class="symo-empty-row">
                        <td colspan="7" class="p-0">
                            <div class="symo-empty-state">
                                <div class="symo-empty-illustration" aria-hidden="true">
                                    <i class="bi bi-receipt-cutoff"></i>
                                </div>
                                <h4 class="symo-empty-title">Nenhum lançamento encontrado</h4>
                                <p class="symo-empty-text">
                                    <?= $temFiltroTransacao
                                        ? 'Não encontramos movimentações para o período ou filtros aplicados. Tente ajustar os filtros ou registre um novo lançamento.'
                                        : 'Você ainda não registrou receitas ou despesas neste mês. Comece lançando sua primeira movimentação.' ?>
                                </p>
                                <div class="symo-empty-actions">
                                    <button type="button" class="btn-symo-primary" data-bs-toggle="modal" data-bs-target="#modalNovaDespesa">
                                        <i class="bi bi-dash-circle"></i>
                                        <span>Nova Despesa</span>
                                    </button>
                                    <button type="button" class="btn-symo-revenue" data-bs-toggle="modal" data-bs-target="#modalNovaReceita">
                                        <i class="bi bi-plus-circle"></i>
                                        <span>Nova Receita</span>
                                    </button>
                                    <?php if ($temFiltroTransacao): ?>
                                        <a href="<?= BASE_URL ?>/transacoes" class="btn btn-symo-secondary">
                                            <i class="bi bi-x-lg"></i>
                                            <span>Limpar filtros</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transacoes as $t): ?>
                        <?php
                            $isReceita = $t['tipo'] === 'receita';
                            $podeEditar = isset($t['pode_editar'])
                                ? (bool) $t['pode_editar']
                                : ((int)$t['usuario_id'] === $currentUserId);
                            $catCor = !empty($t['categoria_cor']) ? htmlspecialchars($t['categoria_cor'], ENT_QUOTES, 'UTF-8') : '#793CFE';
                            $catIcone = !empty($t['categoria_icone']) ? htmlspecialchars($t['categoria_icone'], ENT_QUOTES, 'UTF-8') : 'bi-tag';
                        ?>
                        <tr>
                            <!-- Data da Transação / Compra -->
                            <td style="padding-left: 1.5rem;" class="tabular-nums text-muted small symo-m-meta" data-label="Data">
                                <div>
                                    <span class="fw-semibold" style="color: var(--symo-on-surface);"><?= FormatHelper::date($t['data_transacao']) ?></span>
                                    <?php if (!empty($t['cartao_credito_id']) && !empty($t['fatura_id']) && !empty($t['data_vencimento']) && $t['data_vencimento'] !== $t['data_transacao']): ?>
                                        <div class="text-muted" style="font-size: 0.72rem;">Venc: <?= FormatHelper::date($t['data_vencimento']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- Categoria -->
                            <td class="symo-m-meta" data-label="Categoria">
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width: 26px; height: 26px; border-radius: 6px; background-color: <?= $catCor ?>20; color: <?= $catCor ?>; display: flex; align-items: center; justify-content: center; font-size: 0.85rem; flex-shrink: 0;">
                                        <i class="bi <?= $catIcone ?>"></i>
                                    </div>
                                    <span class="small fw-semibold" style="color: var(--symo-on-surface);">
                                        <?= htmlspecialchars($t['categoria_nome'] ?? 'Geral', ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </td>

                            <!-- Descrição -->
                            <td class="symo-m-title">
                                <div class="fw-semibold" style="color: var(--symo-on-surface);">
                                    <?= htmlspecialchars(FormatHelper::transactionDescription($t), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($t['total_parcelas']) && (int)$t['total_parcelas'] > 1): ?>
                                        <span class="badge text-bg-light border text-muted ms-1" style="font-size: 0.72rem;">
                                            <?= $t['numero_parcela'] ?>/<?= $t['total_parcelas'] ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small">
                                    Por: <?= htmlspecialchars($t['usuario_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?>
                                    <?= !empty($t['meio_pagamento_nome']) ? ' • ' . htmlspecialchars($t['meio_pagamento_nome'], ENT_QUOTES, 'UTF-8') : '' ?>
                                </div>
                            </td>

                            <!-- Origem / Destino (Conta ou Cartão) -->
                            <td class="symo-m-meta" data-label="Conta / Cartão">
                                <?php if (!empty($t['cartao_nome'])): ?>
                                    <span class="badge text-bg-info-subtle text-info border border-info-subtle">
                                        <i class="bi bi-credit-card-2-front"></i>
                                        <?= htmlspecialchars($t['cartao_nome'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php elseif (!empty($t['conta_nome'])): ?>
                                    <span class="badge text-bg-light border text-dark">
                                        <i class="bi bi-bank text-muted"></i>
                                        <?= htmlspecialchars($t['conta_nome'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">Sem conta vinculada</span>
                                <?php endif; ?>
                            </td>

                            <!-- Status -->
                            <td class="text-center symo-m-meta" data-label="Status">
                                <?php if ($t['status'] === 'recebido' || $t['status'] === 'pago'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle"></i> <?= $isReceita ? 'Recebido' : 'Pago' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                        <i class="bi bi-clock"></i> Pendente
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- Valor -->
                            <td class="text-end tabular-nums fw-bold fs-6 symo-m-value <?= $isReceita ? 'text-success' : 'text-danger' ?>">
                                <?= $isReceita ? '+ ' : '- ' ?><?= FormatHelper::currency((float) $t['valor']) ?>
                            </td>

                            <!-- Ações -->
                            <td class="text-end symo-m-actions" style="padding-right: 1.5rem;">
                                <div class="symo-action-group">
                                    <?php if ($podeEditar && empty($t['fatura_id'])): ?>
                                        <!-- Alternar Status Rápido -->
                                        <form action="<?= BASE_URL ?>/transacoes/status/<?= $t['id'] ?>" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                                            <input type="hidden" name="redirect_to" value="<?= BASE_URL ?>/transacoes?mes=<?= $filters['mes'] ?>&ano=<?= $filters['ano'] ?>">
                                            <button type="submit" class="symo-action-btn symo-action-icon <?= ($t['status'] === 'pendente') ? 'symo-action-success' : 'symo-action-neutral' ?>" title="<?= ($t['status'] === 'pendente') ? 'Marcar como Efetivado' : 'Marcar como Pendente' ?>" aria-label="<?= ($t['status'] === 'pendente') ? 'Marcar como Efetivado' : 'Marcar como Pendente' ?>">
                                                <i class="bi <?= ($t['status'] === 'pendente') ? 'bi-check-lg' : 'bi-arrow-counterclockwise' ?>"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($podeEditar): ?>
                                        <!-- Botão Editar Modal -->
                                        <button type="button" class="symo-action-btn symo-action-icon symo-action-edit btn-edit-transaction" data-id="<?= $t['id'] ?>" title="Editar Lançamento" aria-label="Editar Lançamento">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        <!-- Botão Excluir -->
                                        <form action="<?= BASE_URL ?>/transacoes/excluir/<?= $t['id'] ?>" method="POST" class="d-inline"
                                              data-symo-confirm="Deseja realmente excluir este lançamento?"
                                              data-symo-confirm-title="Excluir lançamento"
                                              data-symo-confirm-btn="Excluir"
                                              data-symo-confirm-variant="danger">
                                            <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                                            <input type="hidden" name="redirect_to" value="<?= BASE_URL ?>/transacoes?mes=<?= $filters['mes'] ?>&ano=<?= $filters['ano'] ?>">
                                            <button type="submit" class="symo-action-btn symo-action-icon symo-action-danger" title="Excluir" aria-label="Excluir Lançamento">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Nova Receita -->
<div class="modal fade" id="modalNovaReceita" tabindex="-1" aria-labelledby="modalNovaReceitaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content symo-modal-content">
            <form action="<?= BASE_URL ?>/transacoes/salvar" method="POST">
                <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                <input type="hidden" name="tipo" value="receita">
                <div class="modal-header border-bottom" style="background-color: var(--symo-secondary, #600de6); color: white;">
                    <h5 class="modal-title fw-bold" id="modalNovaReceitaLabel">
                        <i class="bi bi-arrow-down-circle me-1"></i> Nova Receita
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="rec_descricao" class="form-label fw-semibold">Descrição</label>
                        <input type="text" class="form-control" id="rec_descricao" name="descricao" placeholder="Ex: Salário Mensal, Freelance, Rendimentos" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="rec_valor" class="form-label fw-semibold">Valor (R$)</label>
                            <input type="text" class="form-control money-mask tabular-nums text-end fw-bold text-success" id="rec_valor" name="valor" placeholder="R$ 0,00" required>
                        </div>
                        <div class="col-6">
                            <label for="rec_data" class="form-label fw-semibold">Data de Recebimento</label>
                            <input type="date" class="form-control" id="rec_data" name="data_transacao" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="rec_categoria" class="form-label fw-semibold">Categoria</label>
                            <select class="form-select" id="rec_categoria" name="categoria_id" required>
                                <?php foreach ($categoriasReceita as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="rec_conta" class="form-label fw-semibold">Conta de Destino</label>
                            <select class="form-select" id="rec_conta" name="conta_id" required>
                                <?php foreach (($contasLancamento ?? $contas) as $acc): ?>
                                    <option value="<?= $acc['id'] ?>" data-owner-id="<?= (int) $acc['usuario_id'] ?>">
                                        <?= htmlspecialchars($acc['nome'], ENT_QUOTES, 'UTF-8') ?><?= ((int) ($acc['eh_proprietario'] ?? 1) === 0) ? ' (' . htmlspecialchars((string) ($acc['proprietario_nome'] ?? 'Compartilhada'), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="rec_meio" class="form-label fw-semibold">Meio de Pagamento</label>
                            <select class="form-select" id="rec_meio" name="meio_pagamento_id" required>
                                <?php foreach ($meiosPagamento as $mp): ?>
                                    <option value="<?= $mp['id'] ?>"><?= htmlspecialchars($mp['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="rec_status" class="form-label fw-semibold">Status Inicial</label>
                            <select class="form-select" id="rec_status" name="status">
                                <option value="recebido" selected>Recebido (Efetivado)</option>
                                <option value="pendente">Pendente (A Receber)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="rec_obs" class="form-label small text-muted">Observações</label>
                        <textarea class="form-control" id="rec_obs" name="observacoes" rows="2" placeholder="Notas adicionais (opcional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-symo-revenue">Salvar Receita</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Nova Despesa (À Vista ou Parcelada) -->
<div class="modal fade" id="modalNovaDespesa" tabindex="-1" aria-labelledby="modalNovaDespesaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content symo-modal-content">
            <form action="<?= BASE_URL ?>/transacoes/salvar" method="POST">
                <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                <input type="hidden" name="tipo" value="despesa">

                <div class="modal-header border-bottom" style="background-color: var(--symo-primary-brand); color: white;">
                    <h5 class="modal-title fw-bold" id="modalNovaDespesaLabel">
                        <i class="bi bi-arrow-up-circle me-1"></i> Nova Despesa
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="desp_descricao" class="form-label fw-semibold">Descrição</label>
                        <input type="text" class="form-control" id="desp_descricao" name="descricao" placeholder="Ex: Supermercado, Aluguel, Farmácia" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="desp_valor" class="form-label fw-semibold">Valor (R$)</label>
                            <input type="text" class="form-control money-mask tabular-nums text-end fw-bold text-danger" id="desp_valor" name="valor" placeholder="R$ 0,00" required>
                        </div>
                        <div class="col-6">
                            <label for="desp_data" class="form-label fw-semibold">Data da Compra</label>
                            <input type="date" class="form-control" id="desp_data" name="data_transacao" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="desp_categoria" class="form-label fw-semibold">Categoria</label>
                            <select class="form-select" id="desp_categoria" name="categoria_id" required>
                                <?php foreach ($categoriasDespesa as $cat): ?>
                                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="desp_meio" class="form-label fw-semibold">Forma de Pagamento</label>
                            <select class="form-select" id="desp_meio" name="meio_pagamento_id" required>
                                <option value="" selected disabled>Selecione</option>
                                <?php foreach ($meiosPagamento as $mp): ?>
                                    <option value="<?= $mp['id'] ?>" data-eh-credito="<?= in_array($mp['eh_credito'], [true, 1, '1', 't', 'true'], true) ? '1' : '0' ?>">
                                        <?= htmlspecialchars($mp['nome'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3" id="wrapper_select_conta">
                        <label for="desp_conta" class="form-label fw-semibold">Conta Bancária</label>
                        <select class="form-select" id="desp_conta" name="conta_id">
                            <option value="" selected disabled>Selecione uma conta</option>
                            <?php foreach (($contasLancamento ?? $contas) as $acc): ?>
                                <option value="<?= $acc['id'] ?>" data-owner-id="<?= (int) $acc['usuario_id'] ?>">
                                    <?= htmlspecialchars($acc['nome'], ENT_QUOTES, 'UTF-8') ?><?= ((int) ($acc['eh_proprietario'] ?? 1) === 0) ? ' (' . htmlspecialchars((string) ($acc['proprietario_nome'] ?? 'Compartilhada'), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Select Condicional: Cartão de Crédito -->
                    <div class="mb-3 d-none" id="wrapper_select_cartao">
                        <label for="desp_cartao" class="form-label fw-semibold">Cartão de Crédito</label>
                        <select class="form-select" id="desp_cartao" name="cartao_credito_id" disabled>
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
                    <div class="mb-3 d-none" id="wrapper_select_fatura">
                        <label for="desp_fatura" class="form-label fw-semibold d-flex justify-content-between align-items-center mb-1">
                            <span>Fatura de Destino</span>
                            <span class="badge bg-light text-muted border fw-normal" style="font-size: 0.75rem;">Calculada pela data da compra</span>
                        </label>
                        <select class="form-select" id="desp_fatura" name="fatura_id" disabled>
                            <option value="" selected disabled>Selecione um cartão para carregar as faturas</option>
                        </select>
                        <div class="alert alert-info py-2 px-3 mt-2 small d-none" id="alerta_fatura_fallback" role="alert">
                            <i class="bi bi-info-circle me-1"></i> <span id="msg_fatura_fallback"></span>
                        </div>
                    </div>
                    <div class="alert alert-warning py-2 d-none" id="desp_alerta_limite" role="status">
                        A compra ultrapassa o limite disponível do cartão. O lançamento será permitido, mas confira o limite com a instituição.
                    </div>

                    <!-- Opção de Parcelamento -->
                    <div class="p-3 bg-light border rounded mb-3">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="check_parcelado" name="parcelado" value="1">
                            <label class="form-check-label fw-semibold" for="check_parcelado">Compra Parcelada</label>
                        </div>
                        <div class="d-none" id="wrapper_parcelas">
                            <label for="desp_total_parcelas" class="form-label small fw-semibold">Quantidade de Parcelas (2 a 72x)</label>
                            <div class="input-group input-group-sm">
                                <input type="number" class="form-control text-center tabular-nums" id="desp_total_parcelas" name="total_parcelas" min="2" max="72" value="2">
                                <span class="input-group-text">parcelas mensais</span>
                            </div>
                            <small class="text-muted d-block mt-1">O sistema gerará um lançamento por parcela e exibirá a numeração separadamente ao lado da descrição.</small>
                        </div>
                    </div>

                    <div class="row g-2 mb-3" id="wrapper_status_despesa">
                        <div class="col-12">
                            <label for="desp_status" class="form-label fw-semibold">Status Inicial</label>
                            <select class="form-select" id="desp_status" name="status">
                                <option value="pago" selected>Pago (Já liquidado)</option>
                                <option value="pendente">Pendente (A Pagar)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="desp_obs" class="form-label small text-muted">Observações</label>
                        <textarea class="form-control" id="desp_obs" name="observacoes" rows="2" placeholder="Notas adicionais (opcional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-symo-primary">Salvar Despesa</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Editar Lançamento -->
<div class="modal fade" id="modalEditarTransacao" tabindex="-1" aria-labelledby="modalEditarTransacaoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content symo-modal-content">
            <form id="formEditarTransacao" action="" method="POST">
                <input type="hidden" name="csrf_token" value="<?= CsrfHelper::getToken() ?>">
                
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="modalEditarTransacaoLabel">Editar Lançamento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_descricao" class="form-label fw-semibold">Descrição</label>
                        <input type="text" class="form-control" id="edit_descricao" name="descricao" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="edit_valor" class="form-label fw-semibold">Valor (R$)</label>
                            <input type="text" class="form-control money-mask tabular-nums text-end fw-bold" id="edit_valor" name="valor" required>
                        </div>
                        <div class="col-6" id="edit_wrapper_data">
                            <label for="edit_data_vencimento" class="form-label fw-semibold" id="edit_label_data">Data da Compra</label>
                            <input type="date" class="form-control" id="edit_data_vencimento" name="data_transacao" required>
                        </div>
                        <div class="col-6 d-none" id="edit_wrapper_fatura">
                            <label for="edit_fatura_referencia" class="form-label fw-semibold">Fatura correta</label>
                            <input type="month" class="form-control" id="edit_fatura_referencia" name="fatura_referencia">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="edit_categoria_id" class="form-label fw-semibold">Categoria</label>
                            <select class="form-select" id="edit_categoria_id" name="categoria_id" required>
                                <optgroup label="Despesas">
                                    <?php foreach ($categoriasDespesa as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" data-tipo="despesa"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Receitas">
                                    <?php foreach ($categoriasReceita as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" data-tipo="receita"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-6" id="edit_wrapper_meio">
                            <label for="edit_meio_pagamento_id" class="form-label fw-semibold">Meio de Pagamento</label>
                            <select class="form-select" id="edit_meio_pagamento_id" name="meio_pagamento_id">
                                <?php foreach ($meiosPagamento as $mp): ?>
                                    <option value="<?= $mp['id'] ?>" data-eh-credito="<?= in_array($mp['eh_credito'], [true, 1, '1', 't', 'true'], true) ? '1' : '0' ?>">
                                        <?= htmlspecialchars($mp['nome'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6" id="edit_wrapper_conta">
                            <label for="edit_conta_id" class="form-label fw-semibold">Conta Bancária</label>
                            <select class="form-select" id="edit_conta_id" name="conta_id">
                                <option value="" data-owner-id="<?= (int) $currentUserId ?>">Nenhuma / Cartão</option>
                                <?php foreach (($contasLancamento ?? $contas) as $acc): ?>
                                    <option value="<?= $acc['id'] ?>" data-owner-id="<?= (int) $acc['usuario_id'] ?>">
                                        <?= htmlspecialchars($acc['nome'], ENT_QUOTES, 'UTF-8') ?><?= ((int) ($acc['eh_proprietario'] ?? 1) === 0) ? ' (' . htmlspecialchars((string) ($acc['proprietario_nome'] ?? 'Compartilhada'), ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6" id="edit_wrapper_status">
                            <label for="edit_status" class="form-label fw-semibold">Status</label>
                            <select class="form-select" id="edit_status" name="status">
                                <option value="pendente">Pendente</option>
                                <option value="pago">Pago</option>
                                <option value="recebido">Recebido</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="edit_observacoes" class="form-label small text-muted">Observações</label>
                        <textarea class="form-control" id="edit_observacoes" name="observacoes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-symo-primary">Atualizar Lançamento</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // A modalidade do meio de pagamento define se a despesa usa conta ou cartão.
        const selectMeioDespesa = document.getElementById('desp_meio');
        const wrapConta = document.getElementById('wrapper_select_conta');
        const wrapCartao = document.getElementById('wrapper_select_cartao');
        const wrapFatura = document.getElementById('wrapper_select_fatura');
        const wrapStatus = document.getElementById('wrapper_status_despesa');
        const selectContaDespesa = document.getElementById('desp_conta');
        const selectCartaoDespesa = document.getElementById('desp_cartao');
        const selectFaturaDespesa = document.getElementById('desp_fatura');
        const dataCompraDespesa = document.getElementById('desp_data');
        const alertaFallback = document.getElementById('alerta_fatura_fallback');
        const msgFallback = document.getElementById('msg_fatura_fallback');
        const statusDespesa = document.getElementById('desp_status');
        const alertaLimite = document.getElementById('desp_alerta_limite');
        const valorDespesa = document.getElementById('desp_valor');
        const checkParcelado = document.getElementById('check_parcelado');
        const wrapParcelas = document.getElementById('wrapper_parcelas');

        // Mapa de categorias ativas por proprietário (para contas próprias e compartilhadas)
        const categoriasPorProprietario = <?= json_encode($categoriasPorProprietario ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const currentLoggedUserId = <?= (int) $currentUserId ?>;

        function popularCategoriasPorProprietario(selectCatEl, ownerId, tipo, selectedCatId = null) {
            if (!selectCatEl) return;
            const ownerData = categoriasPorProprietario[String(ownerId)] || categoriasPorProprietario[String(currentLoggedUserId)] || { receita: [], despesa: [] };

            if (tipo === 'ambos') {
                selectCatEl.innerHTML = '';
                const grpDesp = document.createElement('optgroup');
                grpDesp.label = 'Despesas';
                (ownerData.despesa || []).forEach(cat => {
                    const opt = document.createElement('option');
                    opt.value = cat.id;
                    opt.textContent = cat.nome;
                    opt.dataset.tipo = 'despesa';
                    if (selectedCatId !== null && Number(cat.id) === Number(selectedCatId)) opt.selected = true;
                    grpDesp.appendChild(opt);
                });
                const grpRec = document.createElement('optgroup');
                grpRec.label = 'Receitas';
                (ownerData.receita || []).forEach(cat => {
                    const opt = document.createElement('option');
                    opt.value = cat.id;
                    opt.textContent = cat.nome;
                    opt.dataset.tipo = 'receita';
                    if (selectedCatId !== null && Number(cat.id) === Number(selectedCatId)) opt.selected = true;
                    grpRec.appendChild(opt);
                });
                selectCatEl.appendChild(grpDesp);
                selectCatEl.appendChild(grpRec);
                return;
            }

            const lista = tipo === 'receita' ? (ownerData.receita || []) : (ownerData.despesa || []);
            const valorAtual = selectedCatId !== null ? String(selectedCatId) : selectCatEl.value;
            selectCatEl.innerHTML = '';
            lista.forEach(cat => {
                const opt = document.createElement('option');
                opt.value = cat.id;
                opt.textContent = cat.nome;
                if (String(cat.id) === String(valorAtual)) {
                    opt.selected = true;
                }
                selectCatEl.appendChild(opt);
            });
        }

        const selectContaReceita = document.getElementById('rec_conta');
        const selectCatReceita = document.getElementById('rec_categoria');
        selectContaReceita?.addEventListener('change', () => {
            const ownerId = selectContaReceita.selectedOptions[0]?.dataset.ownerId || currentLoggedUserId;
            popularCategoriasPorProprietario(selectCatReceita, ownerId, 'receita');
        });
        if (selectContaReceita && selectContaReceita.selectedOptions[0]) {
            popularCategoriasPorProprietario(selectCatReceita, selectContaReceita.selectedOptions[0].dataset.ownerId || currentLoggedUserId, 'receita');
        }

        const selectCatDespesa = document.getElementById('desp_categoria');
        selectContaDespesa?.addEventListener('change', () => {
            const ownerId = selectContaDespesa.selectedOptions[0]?.dataset.ownerId || currentLoggedUserId;
            popularCategoriasPorProprietario(selectCatDespesa, ownerId, 'despesa');
        });

        const selectContaEdit = document.getElementById('edit_conta_id');
        const selectCatEdit = document.getElementById('edit_categoria_id');
        selectContaEdit?.addEventListener('change', () => {
            const ownerId = selectContaEdit.selectedOptions[0]?.dataset.ownerId || currentLoggedUserId;
            popularCategoriasPorProprietario(selectCatEdit, ownerId, 'ambos');
        });

        async function carregarFaturasTransacoes() {
            if (!selectCartaoDespesa || !selectCartaoDespesa.value || !dataCompraDespesa) return;
            const cardId = selectCartaoDespesa.value;
            const dataVal = dataCompraDespesa.value;
            if (!cardId) return;

            try {
                if (selectFaturaDespesa) {
                    selectFaturaDespesa.innerHTML = '<option value="">Carregando faturas...</option>';
                    selectFaturaDespesa.disabled = true;
                }
                if (alertaFallback) alertaFallback.classList.add('d-none');

                const resp = await fetch('<?= BASE_URL ?>/cartoes/faturas-disponiveis/' + cardId + '?data_transacao=' + encodeURIComponent(dataVal));
                if (!resp.ok) throw new Error('Falha ao carregar faturas');
                const res = await resp.json();

                if (selectFaturaDespesa) {
                    selectFaturaDespesa.innerHTML = '';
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
                            selectFaturaDespesa.appendChild(opt);
                        });
                        selectFaturaDespesa.disabled = false;
                    } else {
                        selectFaturaDespesa.innerHTML = '<option value="" disabled selected>Nenhuma fatura disponível</option>';
                    }
                }

                if (res.fallback_usado && alertaFallback && msgFallback) {
                    msgFallback.textContent = res.mensagem_fallback;
                    alertaFallback.classList.remove('d-none');
                }
            } catch (e) {
                if (selectFaturaDespesa) {
                    selectFaturaDespesa.innerHTML = '<option value="" disabled selected>Erro ao carregar faturas</option>';
                }
            }
        }

        function toggleExpensePayment() {
            const selectedMethod = selectMeioDespesa?.selectedOptions[0];
            const isCredit = selectedMethod?.dataset.ehCredito === '1';
            wrapConta.classList.toggle('d-none', isCredit);
            wrapCartao.classList.toggle('d-none', !isCredit);
            if (wrapFatura) wrapFatura.classList.toggle('d-none', !isCredit);
            wrapStatus.classList.toggle('d-none', isCredit);
            selectContaDespesa.disabled = isCredit;
            selectContaDespesa.required = !isCredit;
            selectCartaoDespesa.disabled = !isCredit;
            selectCartaoDespesa.required = isCredit;
            if (window.SymoForms) {
                if (isCredit) {
                    window.SymoForms.clearFieldError(selectContaDespesa);
                } else {
                    window.SymoForms.clearFieldError(selectCartaoDespesa);
                }
            }
            if (selectFaturaDespesa) {
                selectFaturaDespesa.disabled = !isCredit;
            }
            statusDespesa.disabled = isCredit;
            alertaLimite.classList.add('d-none');

            if (isCredit && selectCartaoDespesa.selectedOptions[0]?.value) {
                const disponivel = Number(selectCartaoDespesa.selectedOptions[0].dataset.limiteDisponivel || 0);
                const valor = Number(valorDespesa.value.replace(/\./g, '').replace(',', '.').replace(/[^\d.-]/g, '')) || 0;
                if (valor > disponivel) {
                    alertaLimite.classList.remove('d-none');
                }
            }

            if (isCredit && selectCartaoDespesa?.value) {
                popularCategoriasPorProprietario(selectCatDespesa, currentLoggedUserId, 'despesa');
                carregarFaturasTransacoes();
            } else {
                const ownerId = selectContaDespesa?.selectedOptions[0]?.dataset.ownerId || currentLoggedUserId;
                popularCategoriasPorProprietario(selectCatDespesa, ownerId, 'despesa');
                if (alertaFallback) {
                    alertaFallback.classList.add('d-none');
                }
            }
        }

        selectMeioDespesa?.addEventListener('change', toggleExpensePayment);
        selectCartaoDespesa?.addEventListener('change', () => {
            toggleExpensePayment();
            carregarFaturasTransacoes();
        });
        dataCompraDespesa?.addEventListener('change', carregarFaturasTransacoes);
        valorDespesa?.addEventListener('input', toggleExpensePayment);
        toggleExpensePayment();

        // 2. Controle do Toggle de Parcelamento
        if (checkParcelado && wrapParcelas) {
            checkParcelado.addEventListener('change', () => {
                if (checkParcelado.checked) {
                    wrapParcelas.classList.remove('d-none');
                } else {
                    wrapParcelas.classList.add('d-none');
                    window.SymoForms?.clearFieldError(document.getElementById('desp_total_parcelas'));
                }
            });
        }

        // 3. Edição Dinâmica de Lançamento
        const editButtons = document.querySelectorAll('.btn-edit-transaction');
        const modalEditEl = document.getElementById('modalEditarTransacao');
        const modalEdit = new bootstrap.Modal(modalEditEl);
        const formEdit = document.getElementById('formEditarTransacao');

        editButtons.forEach(btn => {
            btn.addEventListener('click', async () => {
                const id = btn.getAttribute('data-id');
                try {
                    const response = await fetch('<?= BASE_URL ?>/transacoes/obter/' + id);
                    if (!response.ok) {
                        window.SymoToast?.error('Erro ao carregar dados da transação.');
                        return;
                    }
                    const data = await response.json();

                    formEdit.action = '<?= BASE_URL ?>/transacoes/atualizar/' + data.id;
                    document.getElementById('edit_descricao').value = data.descricao;
                    document.getElementById('edit_valor').value = data.valor;
                    document.getElementById('edit_data_vencimento').value = data.data_transacao || data.data_vencimento;

                    const selectCategoria = document.getElementById('edit_categoria_id');
                    const ownerForEdit = data.conta_proprietario_id || currentLoggedUserId;
                    popularCategoriasPorProprietario(selectCategoria, ownerForEdit, 'ambos', data.categoria_id);
                    selectCategoria.value = data.categoria_id;
                    const labelData = document.getElementById('edit_label_data');
                    function updateEditDateLabel(tipo) {
                        if (labelData) {
                            labelData.textContent = tipo === 'receita' ? 'Data de Recebimento' : 'Data da Compra';
                        }
                    }
                    let currentTipo = data.tipo;
                    const selectedCatOption = selectCategoria.querySelector(`option[value="${data.categoria_id}"]`);
                    if (selectedCatOption && selectedCatOption.dataset.tipo) {
                        currentTipo = selectedCatOption.dataset.tipo;
                    }
                    updateEditDateLabel(currentTipo);
                    selectCategoria.onchange = () => {
                        const opt = selectCategoria.selectedOptions[0];
                        if (opt && opt.dataset.tipo) {
                            updateEditDateLabel(opt.dataset.tipo);
                        }
                    };
                    const selectMeioPagamento = document.getElementById('edit_meio_pagamento_id');
                    selectMeioPagamento.querySelectorAll('option[data-historico="true"]').forEach(option => option.remove());
                    const meioAtualDisponivel = Array.from(selectMeioPagamento.options)
                        .some(option => option.value === String(data.meio_pagamento_id));
                    if (!meioAtualDisponivel) {
                        const optionHistorica = new Option(`${data.meio_pagamento_nome} (Histórico)`, data.meio_pagamento_id, true, true);
                        optionHistorica.dataset.historico = 'true';
                        optionHistorica.dataset.ehCredito = data.meio_pagamento_eh_credito ? '1' : '0';
                        selectMeioPagamento.add(optionHistorica);
                    }
                    selectMeioPagamento.value = data.meio_pagamento_id;
                    document.getElementById('edit_conta_id').value = data.conta_id || '';
                    document.getElementById('edit_status').value = data.status;
                    document.getElementById('edit_observacoes').value = data.observacoes || '';
                    const isCreditCharge = Boolean(data.fatura_id);
                    const isPaidCreditInvoice = isCreditCharge && data.fatura_paga === true;
                    selectCategoria.querySelectorAll('option[data-tipo="receita"]').forEach(option => {
                        option.disabled = isCreditCharge;
                    });
                    selectMeioPagamento.querySelectorAll('option[data-eh-credito="1"]').forEach(option => {
                        option.disabled = !isCreditCharge && option.value !== String(data.meio_pagamento_id);
                    });
                    const referenceWrapper = document.getElementById('edit_wrapper_fatura');
                    if (referenceWrapper) {
                        referenceWrapper.classList.add('d-none');
                    }
                    const referenceInput = document.getElementById('edit_fatura_referencia');
                    if (referenceInput) {
                        referenceInput.value = '';
                        referenceInput.disabled = true;
                    }
                    document.getElementById('edit_wrapper_data').classList.remove('d-none');
                    document.getElementById('edit_data_vencimento').disabled = isPaidCreditInvoice;
                    document.getElementById('edit_wrapper_meio').classList.toggle('d-none', isCreditCharge);
                    document.getElementById('edit_wrapper_conta').classList.toggle('d-none', isCreditCharge);
                    document.getElementById('edit_wrapper_status').classList.toggle('d-none', isCreditCharge);
                    selectMeioPagamento.disabled = isCreditCharge;
                    document.getElementById('edit_conta_id').disabled = isCreditCharge;
                    document.getElementById('edit_status').disabled = isCreditCharge;

                    window.SymoForms?.clearFormErrors(formEdit);
                    modalEdit.show();
                } catch (e) {
                    window.SymoToast?.error('Erro na requisição dos dados.');
                }
            });
        });
    });
</script>
