<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View da Lixeira do Sistema (trash/index.php)
 */
$csrfToken = CsrfHelper::generateToken();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--symo-on-surface);">Lixeira do Sistema</h1>
        <p class="text-muted mb-0">Restauração e expurgo definitivo de itens excluídos logicamente (Soft Delete).</p>
    </div>
</div>

<!-- Abas de Navegação -->
<div class="symo-card shadow-sm border-0 p-0 overflow-hidden mb-4">
    <div class="border-bottom bg-light px-4 pt-3">
        <ul class="nav nav-tabs border-0" id="trashTab" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= ($activeTab === 'transacoes') ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/lixeira?aba=transacoes">
                    <i class="bi bi-arrow-left-right me-1"></i>Transações Excluídas
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1"><?= $counts['transacoes'] ?></span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= ($activeTab === 'contas') ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/lixeira?aba=contas">
                    <i class="bi bi-bank me-1"></i>Contas Bancárias
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1"><?= $counts['contas'] ?></span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= ($activeTab === 'categorias') ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/lixeira?aba=categorias">
                    <i class="bi bi-tags me-1"></i>Categorias
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1"><?= $counts['categorias'] ?></span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link <?= ($activeTab === 'investimentos') ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/lixeira?aba=investimentos">
                    <i class="bi bi-piggy-bank me-1"></i>Investimentos
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1"><?= ($counts['investimentos'] ?? 0) + ($counts['movimentos_investimento'] ?? 0) ?></span>
                </a>
            </li>
        </ul>
    </div>

    <div class="p-0">
        <!-- 1. ABA DE TRANSAÇÕES -->
        <?php if ($activeTab === 'transacoes'): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 symo-table symo-mobile-cards">
                    <thead>
                        <tr>
                            <th style="width: 100px;">Data Orig.</th>
                            <th>Descrição</th>
                            <th>Categoria / Origem</th>
                            <th>Tipo</th>
                            <th class="text-end">Valor (R$)</th>
                            <th>Excluído por / Em</th>
                            <th class="text-end" style="width: 170px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transacoes)): ?>
                            <tr class="symo-empty-row">
                                <td colspan="7" class="p-0">
                                    <div class="symo-empty-state symo-empty-state-neutral">
                                        <div class="symo-empty-illustration" aria-hidden="true">
                                            <i class="bi bi-trash3"></i>
                                        </div>
                                        <h4 class="symo-empty-title">Lixeira de transações vazia</h4>
                                        <p class="symo-empty-text">
                                            Lançamentos excluídos aparecem aqui para que você possa restaurá-los com recálculo automático de saldo.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transacoes as $t): ?>
                                <tr>
                                    <td class="tabular-nums text-muted" style="font-size: 0.85rem;" data-label="Data Orig.">
                                        <?= FormatHelper::date($t['data_transacao']) ?>
                                    </td>
                                    <td class="symo-m-head">
                                        <div>
                                            <div class="fw-semibold" style="color: var(--symo-on-surface);">
                                                <?= htmlspecialchars($t['descricao'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <small class="text-muted">Por: <?= htmlspecialchars((string) ($t['usuario_nome'] ?? 'Sistema'), ENT_QUOTES, 'UTF-8') ?></small>
                                        </div>
                                    </td>
                                    <td data-label="Categoria / Origem">
                                        <div style="font-size: 0.85rem;">
                                            <span class="fw-semibold"><?= htmlspecialchars($t['categoria_nome'] ?? 'Sem categoria', ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-muted d-block"><?= htmlspecialchars($t['conta_nome'] ?? ($t['cartao_nome'] ? 'Cartão: ' . $t['cartao_nome'] : '—'), ENT_QUOTES, 'UTF-8') ?></small>
                                        </div>
                                    </td>
                                    <td data-label="Tipo">
                                        <span class="badge <?= $t['tipo'] === 'receita' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' ?>">
                                            <?= ucfirst($t['tipo']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end tabular-nums fw-bold <?= $t['tipo'] === 'receita' ? 'text-success' : 'text-danger' ?>" data-label="Valor">
                                        <?= ($t['tipo'] === 'receita' ? '+ ' : '- ') . FormatHelper::currency((float)$t['valor']) ?>
                                    </td>
                                    <td data-label="Excluído por / Em">
                                        <div style="font-size: 0.8rem;">
                                            <span class="fw-semibold"><?= htmlspecialchars($t['excluido_por_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-muted d-block"><?= FormatHelper::datetime($t['excluido_em']) ?></small>
                                        </div>
                                    </td>
                                    <td class="text-end symo-m-actions">
                                        <?php if (!isset($t['pode_operar']) || $t['pode_operar']): ?>
                                            <div class="symo-action-group">
                                                <!-- Restaurar Transação -->
                                                <form action="<?= BASE_URL ?>/lixeira/restaurar" method="POST" class="d-inline"
                                                      data-symo-confirm="Deseja restaurar esta transação? O saldo da conta será recalculado."
                                                      data-symo-confirm-title="Restaurar lançamento"
                                                      data-symo-confirm-btn="Restaurar"
                                                      data-symo-confirm-variant="primary">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                    <input type="hidden" name="entidade" value="transacoes">
                                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                    <button type="submit" class="symo-action-btn symo-action-success" title="Restaurar Transação">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                        <span>Restaurar</span>
                                                    </button>
                                                </form>

                                                <!-- Excluir Definitivo -->
                                                <form action="<?= BASE_URL ?>/lixeira/expurgar" method="POST" class="d-inline"
                                                      data-symo-confirm="ATENÇÃO: A exclusão definitiva não pode ser desfeita. Deseja expurgar este lançamento permanentemente?"
                                                      data-symo-confirm-title="Expurgar definitivamente"
                                                      data-symo-confirm-btn="Expurgar"
                                                      data-symo-confirm-variant="danger">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                    <input type="hidden" name="entidade" value="transacoes">
                                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                    <button type="submit" class="symo-action-btn symo-action-icon symo-action-danger" title="Expurgar Definitivamente" aria-label="Expurgar Definitivamente">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small" title="Sem permissão para restaurar ou expurgar este lançamento">Somente leitura</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- 2. ABA DE CONTAS BANCÁRIAS -->
        <?php elseif ($activeTab === 'contas'): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 symo-table symo-mobile-cards">
                    <thead>
                        <tr>
                            <th>Nome da Conta</th>
                            <th>Saldo na Exclusão</th>
                            <th>Excluído por / Em</th>
                            <th class="text-end" style="width: 170px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($contas)): ?>
                            <tr class="symo-empty-row">
                                <td colspan="4" class="p-0">
                                    <div class="symo-empty-state symo-empty-state-neutral">
                                        <div class="symo-empty-illustration" aria-hidden="true">
                                            <i class="bi bi-bank"></i>
                                        </div>
                                        <h4 class="symo-empty-title">Nenhuma conta bancária na lixeira</h4>
                                        <p class="symo-empty-text">
                                            Contas excluídas logicamente ficarão disponíveis aqui caso você precise restaurá-las.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($contas as $c): ?>
                                <tr>
                                    <td class="symo-m-head">
                                        <div class="d-flex align-items-center gap-2">
                                            <div style="width: 12px; height: 12px; border-radius: 50%; background-color: <?= htmlspecialchars($c['cor'] ?? '#6F02FF', ENT_QUOTES, 'UTF-8') ?>; flex-shrink: 0;"></div>
                                            <span class="fw-semibold" style="color: var(--symo-on-surface);"><?= htmlspecialchars($c['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>
                                    <td class="tabular-nums fw-bold" data-label="Saldo na Exclusão">
                                        <?= FormatHelper::currency((float)$c['saldo_atual']) ?>
                                    </td>
                                    <td data-label="Excluído por / Em">
                                        <div style="font-size: 0.8rem;">
                                            <span class="fw-semibold"><?= htmlspecialchars($c['excluido_por_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-muted d-block"><?= FormatHelper::datetime($c['excluido_em']) ?></small>
                                        </div>
                                    </td>
                                    <td class="text-end symo-m-actions">
                                        <div class="symo-action-group">
                                            <!-- Restaurar Conta -->
                                            <form action="<?= BASE_URL ?>/lixeira/restaurar" method="POST" class="d-inline"
                                                  data-symo-confirm="Deseja restaurar esta conta bancária?"
                                                  data-symo-confirm-title="Restaurar conta bancária"
                                                  data-symo-confirm-btn="Restaurar"
                                                  data-symo-confirm-variant="primary">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="entidade" value="contas">
                                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                                <button type="submit" class="symo-action-btn symo-action-success" title="Restaurar Conta">
                                                    <i class="bi bi-arrow-counterclockwise"></i>
                                                    <span>Restaurar</span>
                                                </button>
                                            </form>

                                            <!-- Excluir Definitivo -->
                                            <form action="<?= BASE_URL ?>/lixeira/expurgar" method="POST" class="d-inline"
                                                  data-symo-confirm="ATENÇÃO: A exclusão definitiva não pode ser desfeita. Deseja expurgar esta conta permanentemente?"
                                                  data-symo-confirm-title="Expurgar definitivamente"
                                                  data-symo-confirm-btn="Expurgar"
                                                  data-symo-confirm-variant="danger">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="entidade" value="contas">
                                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                                <button type="submit" class="symo-action-btn symo-action-icon symo-action-danger" title="Expurgar Definitivamente" aria-label="Expurgar Definitivamente">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- 3. ABA DE CATEGORIAS -->
        <?php elseif ($activeTab === 'categorias'): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 symo-table symo-mobile-cards">
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th>Tipo</th>
                            <th>Excluído por / Em</th>
                            <th class="text-end" style="width: 170px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categorias)): ?>
                            <tr class="symo-empty-row">
                                <td colspan="4" class="p-0">
                                    <div class="symo-empty-state symo-empty-state-neutral">
                                        <div class="symo-empty-illustration" aria-hidden="true">
                                            <i class="bi bi-tags"></i>
                                        </div>
                                        <h4 class="symo-empty-title">Nenhuma categoria na lixeira</h4>
                                        <p class="symo-empty-text">
                                            Categorias removidas aparecerão aqui para restauração ou expurgo definitivo.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categorias as $cat): ?>
                                <tr>
                                    <td class="symo-m-head">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge p-2 rounded-circle" style="background-color: <?= htmlspecialchars($cat['cor'] ?? '#793CFE', ENT_QUOTES, 'UTF-8') ?>; color: white;">
                                                <i class="bi <?= htmlspecialchars($cat['icone'] ?? 'bi-tag', ENT_QUOTES, 'UTF-8') ?>"></i>
                                            </span>
                                            <span class="fw-semibold" style="color: var(--symo-on-surface);"><?= htmlspecialchars($cat['nome'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </td>
                                    <td data-label="Tipo">
                                        <span class="badge <?= $cat['tipo'] === 'receita' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' ?>">
                                            <?= ucfirst($cat['tipo']) ?>
                                        </span>
                                    </td>
                                    <td data-label="Excluído por / Em">
                                        <div style="font-size: 0.8rem;">
                                            <span class="fw-semibold"><?= htmlspecialchars($cat['excluido_por_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-muted d-block"><?= FormatHelper::datetime($cat['excluido_em']) ?></small>
                                        </div>
                                    </td>
                                    <td class="text-end symo-m-actions">
                                        <div class="symo-action-group">
                                            <!-- Restaurar Categoria -->
                                            <form action="<?= BASE_URL ?>/lixeira/restaurar" method="POST" class="d-inline"
                                                  data-symo-confirm="Deseja restaurar esta categoria?"
                                                  data-symo-confirm-title="Restaurar categoria"
                                                  data-symo-confirm-btn="Restaurar"
                                                  data-symo-confirm-variant="primary">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="entidade" value="categorias">
                                                <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                                <button type="submit" class="symo-action-btn symo-action-success" title="Restaurar Categoria">
                                                    <i class="bi bi-arrow-counterclockwise"></i>
                                                    <span>Restaurar</span>
                                                </button>
                                            </form>

                                            <!-- Excluir Definitivo -->
                                            <form action="<?= BASE_URL ?>/lixeira/expurgar" method="POST" class="d-inline"
                                                  data-symo-confirm="ATENÇÃO: A exclusão definitiva não pode ser desfeita. Deseja expurgar esta categoria permanentemente?"
                                                  data-symo-confirm-title="Expurgar definitivamente"
                                                  data-symo-confirm-btn="Expurgar"
                                                  data-symo-confirm-variant="danger">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="entidade" value="categorias">
                                                <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                                <button type="submit" class="symo-action-btn symo-action-icon symo-action-danger" title="Expurgar Definitivamente" aria-label="Expurgar Definitivamente">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- 4. ABA DE INVESTIMENTOS -->
        <?php if ($activeTab === 'investimentos'): ?>
            <!-- Seção 1: Posições de Investimento Excluídas -->
            <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold fs-6"><i class="bi bi-piggy-bank me-2 text-muted"></i>Posições de Investimento Excluídas</span>
                <span class="badge text-bg-secondary rounded-pill"><?= count($investimentos) ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 symo-table symo-mobile-cards">
                    <thead>
                        <tr>
                            <th>Investimento</th>
                            <th>Conta Vinculada</th>
                            <th>Classe</th>
                            <th>Movimentações</th>
                            <th>Excluído por / Em</th>
                            <th class="text-end" style="width: 170px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($investimentos)): ?>
                            <tr class="symo-empty-row">
                                <td colspan="6" class="p-0">
                                    <div class="symo-empty-state symo-empty-state-sm symo-empty-state-neutral">
                                        <div class="symo-empty-illustration" aria-hidden="true">
                                            <i class="bi bi-piggy-bank"></i>
                                        </div>
                                        <h4 class="symo-empty-title">Nenhuma posição na lixeira</h4>
                                        <p class="symo-empty-text">
                                            Posições de investimento excluídas aparecerão aqui para recuperação.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($investimentos as $inv): ?>
                                <tr>
                                    <td class="symo-m-head">
                                        <div>
                                            <div class="fw-semibold" style="color: var(--symo-on-surface);">
                                                <?= htmlspecialchars($inv['nome'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <?php if (!empty($inv['custodiante']) || !empty($inv['finalidade'])): ?>
                                                <small class="text-muted">
                                                    <?= htmlspecialchars(implode(' · ', array_filter([$inv['custodiante'] ?? '', $inv['finalidade'] ?? ''])), ENT_QUOTES, 'UTF-8') ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Conta Vinculada">
                                        <span class="badge bg-light text-dark border">
                                            <?= htmlspecialchars($inv['conta_nome'] ?? 'Conta indisponível', ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td data-label="Classe">
                                        <span class="text-muted small">
                                            <?= htmlspecialchars(Investment::CLASSES[$inv['classe']] ?? $inv['classe'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td data-label="Movimentações">
                                        <span class="badge bg-secondary-subtle text-secondary">
                                            <?= (int) $inv['total_movimentos'] ?> vinculada(s)
                                        </span>
                                    </td>
                                    <td data-label="Excluído por / Em">
                                        <div style="font-size: 0.8rem;">
                                            <span class="fw-semibold"><?= htmlspecialchars($inv['excluido_por_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-muted d-block"><?= FormatHelper::datetime($inv['excluido_em']) ?></small>
                                        </div>
                                    </td>
                                    <td class="text-end symo-m-actions">
                                        <div class="symo-action-group">
                                            <!-- Restaurar Investimento -->
                                            <form action="<?= BASE_URL ?>/lixeira/restaurar" method="POST" class="d-inline"
                                                  data-symo-confirm="Deseja restaurar este investimento e reativar suas movimentações vinculadas?"
                                                  data-symo-confirm-title="Restaurar investimento"
                                                  data-symo-confirm-btn="Restaurar"
                                                  data-symo-confirm-variant="primary">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="entidade" value="investimentos">
                                                <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                                                <button type="submit" class="symo-action-btn symo-action-success" title="Restaurar Investimento">
                                                    <i class="bi bi-arrow-counterclockwise"></i>
                                                    <span>Restaurar</span>
                                                </button>
                                            </form>

                                            <!-- Expurgar Definitivo -->
                                            <form action="<?= BASE_URL ?>/lixeira/expurgar" method="POST" class="d-inline"
                                                  data-symo-confirm="ATENÇÃO: A exclusão definitiva apagará o investimento e todas as suas movimentações de forma irreversível. Continuar?"
                                                  data-symo-confirm-title="Expurgar investimento"
                                                  data-symo-confirm-btn="Expurgar"
                                                  data-symo-confirm-variant="danger">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="entidade" value="investimentos">
                                                <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                                                <button type="submit" class="symo-action-btn symo-action-icon symo-action-danger" title="Expurgar Definitivamente" aria-label="Expurgar Definitivamente">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Seção 2: Movimentações Excluídas -->
            <div class="p-3 bg-light border-bottom border-top d-flex justify-content-between align-items-center">
                <span class="fw-bold fs-6"><i class="bi bi-list-check me-2 text-muted"></i>Movimentações de Investimento Excluídas</span>
                <span class="badge text-bg-secondary rounded-pill"><?= count($movimentosInvestimento) ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 symo-table symo-mobile-cards">
                    <thead>
                        <tr>
                            <th style="width: 100px;">Data Orig.</th>
                            <th>Investimento / Conta</th>
                            <th>Tipo</th>
                            <th class="text-end">Valor (R$)</th>
                            <th>Excluído por / Em</th>
                            <th class="text-end" style="width: 170px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($movimentosInvestimento)): ?>
                            <tr class="symo-empty-row">
                                <td colspan="6" class="p-0">
                                    <div class="symo-empty-state symo-empty-state-sm symo-empty-state-neutral">
                                        <div class="symo-empty-illustration" aria-hidden="true">
                                            <i class="bi bi-list-check"></i>
                                        </div>
                                        <h4 class="symo-empty-title">Nenhuma movimentação na lixeira</h4>
                                        <p class="symo-empty-text">
                                            Aportes, resgates ou rendimentos excluídos ficarão disponíveis aqui para restauração.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($movimentosInvestimento as $m): ?>
                                <tr>
                                    <td class="tabular-nums text-muted" style="font-size: 0.85rem;" data-label="Data Orig.">
                                        <?= FormatHelper::date($m['data_movimento']) ?>
                                    </td>
                                    <td class="symo-m-head">
                                        <div>
                                            <div class="fw-semibold" style="color: var(--symo-on-surface);">
                                                <?= htmlspecialchars($m['investimento_nome'], ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <?php if (!empty($m['conta_nome'])): ?>
                                                <small class="text-muted d-block">Conta: <?= htmlspecialchars($m['conta_nome'], ENT_QUOTES, 'UTF-8') ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Tipo">
                                        <?php
                                            $tipoBadge = match ($m['tipo']) {
                                                'aporte'     => 'bg-primary-subtle text-primary border border-primary-subtle',
                                                'resgate'    => 'bg-success-subtle text-success border border-success-subtle',
                                                'rendimento' => 'bg-info-subtle text-info border border-info-subtle',
                                                default      => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                                            };
                                        ?>
                                        <span class="badge <?= $tipoBadge ?>">
                                            <?= htmlspecialchars(Investment::TIPOS_MOVIMENTO[$m['tipo']] ?? ucfirst($m['tipo']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-end tabular-nums fw-bold" data-label="Valor">
                                        <?= FormatHelper::currency((float) $m['valor']) ?>
                                    </td>
                                    <td data-label="Excluído por / Em">
                                        <div style="font-size: 0.8rem;">
                                            <span class="fw-semibold"><?= htmlspecialchars($m['excluido_por_nome'] ?? 'Sistema', ENT_QUOTES, 'UTF-8') ?></span>
                                            <small class="text-muted d-block"><?= FormatHelper::datetime($m['excluido_em']) ?></small>
                                        </div>
                                    </td>
                                    <td class="text-end symo-m-actions">
                                        <?php if (!isset($m['pode_operar']) || $m['pode_operar']): ?>
                                            <div class="symo-action-group">
                                                <!-- Restaurar Movimento -->
                                                <form action="<?= BASE_URL ?>/lixeira/restaurar" method="POST" class="d-inline"
                                                      data-symo-confirm="Deseja restaurar esta movimentação? Os saldos serão recalculados."
                                                      data-symo-confirm-title="Restaurar movimentação"
                                                      data-symo-confirm-btn="Restaurar"
                                                      data-symo-confirm-variant="primary">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                    <input type="hidden" name="entidade" value="investimento_movimentos">
                                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                                    <button type="submit" class="symo-action-btn symo-action-success" title="Restaurar Movimento">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                        <span>Restaurar</span>
                                                    </button>
                                                </form>

                                                <!-- Expurgar Definitivo -->
                                                <form action="<?= BASE_URL ?>/lixeira/expurgar" method="POST" class="d-inline"
                                                      data-symo-confirm="ATENÇÃO: A exclusão definitiva não pode ser desfeita. Deseja expurgar esta movimentação permanentemente?"
                                                      data-symo-confirm-title="Expurgar definitivamente"
                                                      data-symo-confirm-btn="Expurgar"
                                                      data-symo-confirm-variant="danger">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                    <input type="hidden" name="entidade" value="investimento_movimentos">
                                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                                    <button type="submit" class="symo-action-btn symo-action-icon symo-action-danger" title="Expurgar Definitivamente" aria-label="Expurgar Definitivamente">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small" title="Sem permissão para restaurar ou expurgar esta movimentação">Somente leitura</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

