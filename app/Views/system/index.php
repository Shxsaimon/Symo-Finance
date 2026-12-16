<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Gestão do Sistema (system/index.php)
 * Exclusiva do perfil técnico 'dev' (Fase 22).
 */
$csrfToken = CsrfHelper::generateToken();
$shortSha = $currentSha ? substr($currentSha, 0, 7) : null;
$configuredBranch = trim((string) (getenv('GITHUB_MIGRATIONS_BRANCH') ?: 'main'));
$migrationsSortedDesc = array_reverse($migrationsStatus);

$statusBadgeMap = [
    'solicitada'  => ['label' => 'Solicitada',  'class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'],
    'migrando'    => ['label' => 'Migrando',    'class' => 'bg-warning-subtle text-warning border-warning-subtle'],
    'implantando' => ['label' => 'Implantando', 'class' => 'bg-info-subtle text-info border-info-subtle'],
    'concluida'   => ['label' => 'Concluída',   'class' => 'bg-success-subtle text-success border-success-subtle'],
    'falhou'      => ['label' => 'Falhou',      'class' => 'bg-danger-subtle text-danger border-danger-subtle'],
];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h1 class="h3 fw-bold mb-0" style="color: var(--symo-on-surface);">Sistema</h1>
            <span class="badge rounded-pill px-2 py-1" style="background: var(--symo-primary-fixed); color: var(--symo-on-primary-fixed);">
                <?= htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <?php if ($shortSha !== null): ?>
                <span class="badge bg-light text-dark border font-monospace" title="<?= htmlspecialchars((string) $currentSha, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-git me-1"></i><?= htmlspecialchars($shortSha, ENT_QUOTES, 'UTF-8') ?>
                </span>
            <?php endif; ?>
        </div>
        <p class="text-muted mb-0">Gestão de atualizações, migrations, histórico de releases e diagnóstico do ambiente.</p>
    </div>
</div>

<?php if (!empty($maintenanceState['ativo'])): ?>
<div class="alert alert-warning border-warning d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4" role="alert">
    <div>
        <div class="fw-bold"><i class="bi bi-cone-striped me-1"></i>Modo Atualização Ativo</div>
        <div class="small">
            Usuários comuns estão sendo direcionados para a página de manutenção (HTTP 503) até que o novo deploy entre no ar ou você desative manualmente.
            <?php if (!empty($maintenanceState['sha_alvo'])): ?>
                SHA alvo: <code><?= htmlspecialchars(substr((string) $maintenanceState['sha_alvo'], 0, 7), ENT_QUOTES, 'UTF-8') ?></code>.
            <?php endif; ?>
        </div>
    </div>
    <form action="<?= BASE_URL ?>/sistema/modo-atualizacao/desativar" method="POST"
          data-symo-confirm="Deseja desativar manualmente o Modo Atualização agora?"
          data-symo-confirm-title="Desativar Modo Atualização"
          data-symo-confirm-btn="Desativar"
          data-symo-confirm-variant="warning">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
        <button type="submit" class="btn btn-sm btn-outline-dark text-nowrap">
            <i class="bi bi-unlock me-1"></i>Desativar Modo Atualização
        </button>
    </form>
</div>
<?php endif; ?>

<!-- Navegação por Abas -->
<ul class="nav nav-tabs mb-4" id="systemTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link <?= $activeTab === 'atualizacoes' ? 'active fw-semibold' : '' ?>" href="<?= BASE_URL ?>/sistema?tab=atualizacoes">
            <i class="bi bi-cloud-arrow-up me-1"></i>Atualizações e Migrations
            <?php if ($pendingMigrationsCount > 0): ?>
                <span class="badge bg-warning text-dark ms-1"><?= $pendingMigrationsCount ?></span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?= $activeTab === 'historico' ? 'active fw-semibold' : '' ?>" href="<?= BASE_URL ?>/sistema?tab=historico">
            <i class="bi bi-clock-history me-1"></i>Histórico de Atualizações
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link <?= $activeTab === 'diagnostico' ? 'active fw-semibold' : '' ?>" href="<?= BASE_URL ?>/sistema?tab=diagnostico">
            <i class="bi bi-activity me-1"></i>Diagnóstico e Ambiente
        </a>
    </li>
</ul>

<?php if ($activeTab === 'atualizacoes'): ?>
<!-- Painel Principal de Atualizações na Branch Main (carregamento assíncrono) -->
<div class="symo-card shadow-sm border-0 p-4 mb-4"
     id="pending-updates-panel"
     data-pending-url="<?= htmlspecialchars(BASE_URL . '/sistema/pendencias', ENT_QUOTES, 'UTF-8') ?>"
     data-local-pending="<?= (int) $pendingMigrationsCount ?>">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1" style="color: var(--symo-primary-brand);">
                <i class="bi bi-rocket-takeoff me-2"></i>Central de Atualizações (<span id="pending-branch-name"><?= htmlspecialchars($configuredBranch, ENT_QUOTES, 'UTF-8') ?></span>)
            </h5>
            <p class="text-muted small mb-0">
                Migrations são executadas primeiro no Neon sob Modo Atualização; o deploy na Vercel só dispara após 100% de sucesso.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" id="btn-refresh-pending" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i>Verificar agora
            </button>
            <form id="formAuthorizeUpdate" action="<?= BASE_URL ?>/sistema/atualizar" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="target_sha" id="input-target-sha" value="">
                <button type="submit" id="btn-authorize-update" class="btn btn-symo-primary btn-sm" disabled>
                    <i class="bi bi-shield-check me-1"></i>Autorizar e Atualizar Sistema
                </button>
            </form>
        </div>
    </div>

    <div class="row g-3 small mb-3">
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded border bg-light h-100">
                <div class="text-muted mb-1">Versão em Produção</div>
                <div class="fw-bold fs-6"><?= htmlspecialchars($currentVersion, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="font-monospace text-muted" style="font-size: 0.75rem;">
                    <?= $shortSha !== null ? 'SHA: ' . htmlspecialchars($shortSha, ENT_QUOTES, 'UTF-8') : 'SHA não identificado' ?>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded border bg-light h-100">
                <div class="text-muted mb-1">Última na Branch</div>
                <div class="fw-bold fs-6" id="pending-target-version">
                    <span class="spinner-border spinner-border-sm text-secondary me-1" role="status" aria-hidden="true"></span>
                    <span class="text-muted fw-normal small">Consultando...</span>
                </div>
                <div class="font-monospace text-muted" id="pending-latest-sha" style="font-size: 0.75rem;">Aguardando GitHub...</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded border bg-light h-100">
                <div class="text-muted mb-1">Commits Pendentes</div>
                <div class="fw-bold fs-6 tabular-nums" id="pending-commits-count">
                    <span class="spinner-border spinner-border-sm text-secondary me-1" role="status" aria-hidden="true"></span>
                </div>
                <div class="text-muted" id="pending-commits-subtitle" style="font-size: 0.75rem;">Consultando GitHub...</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded border bg-light h-100">
                <div class="text-muted mb-1">Migrations Pendentes</div>
                <div class="fw-bold fs-6 tabular-nums <?= $pendingMigrationsCount > 0 ? 'text-warning' : 'text-success' ?>" id="pending-migrations-count">
                    <?= (int) $pendingMigrationsCount ?>
                </div>
                <div class="text-muted" id="pending-migrations-subtitle" style="font-size: 0.75rem;">
                    <?= $pendingMigrationsCount > 0 ? 'Serão aplicadas antes do deploy' : 'Verificando branch...' ?>
                </div>
            </div>
        </div>
    </div>

    <div id="pending-updates-alert" class="d-none"></div>
    <div id="pending-updates-body">
        <div class="d-flex align-items-center gap-2 text-muted small py-2">
            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
            <span>Consultando commits pendentes e versões do CHANGELOG.md no GitHub...</span>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Coluna Esquerda: Operações Auxiliares e GitHub Actions -->
    <div class="col-lg-6">
        <div class="symo-card shadow-sm border-0 p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                    <i class="bi bi-terminal me-2"></i>Operações Remotas (GitHub Actions)
                </h5>
                <form id="formDatabaseAction" action="<?= BASE_URL ?>/sistema/executar-migracoes" method="POST" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <label for="database_action" class="visually-hidden">Operação do banco</label>
                    <select id="database_action" name="database_action" class="form-select form-select-sm" required>
                        <option value="status">Verificar status</option>
                        <option value="migrate">Executar migrations (manual)</option>
                        <option value="seed">Executar seed inicial</option>
                        <option value="seed_demo">Executar seed Dev (Demonstração)</option>
                    </select>
                    <button type="submit" class="btn btn-outline-success btn-sm text-nowrap">
                        <i class="bi bi-play-circle me-1"></i>Enviar
                    </button>
                </form>
            </div>

            <p class="text-muted small mb-3">
                Operações auxiliares de manutenção e consulta via GitHub Actions. Para novas versões, utilize o botão <strong>Autorizar e Atualizar Sistema</strong> acima.
            </p>

            <div id="github-action-status" class="border rounded p-3 small" data-status-url="<?= htmlspecialchars(BASE_URL . '/sistema/github-actions/status', ENT_QUOTES, 'UTF-8') ?>">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>Última execução no GitHub</strong>
                    <span id="github-run-badge" class="badge bg-secondary">Carregando...</span>
                </div>
                <div id="github-run-details" class="text-muted">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                    Consultando última execução no GitHub Actions...
                </div>
                <div id="github-job-list" class="mt-2"></div>
            </div>
        </div>
    </div>

    <!-- Coluna Direita: Status das Migrations -->
    <div class="col-lg-6">
        <div class="symo-card shadow-sm border-0 p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                    <i class="bi bi-database-check me-2"></i>Status das Migrations
                </h5>
                <span class="text-muted small tabular-nums"><?= count($migrationsStatus) ?> arquivo(s)</span>
            </div>

            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                <table class="table table-sm table-hover align-middle mb-0 symo-table symo-mobile-cards symo-mobile-flush" id="migrations-status-table" style="font-size: 0.85rem;">
                    <thead>
                        <tr class="table-light">
                            <th role="button" tabindex="0" class="user-select-none js-sort-migration" data-sort-key="versao" title="Ordenar por Arquivo / Versão" style="cursor: pointer;">
                                Arquivo / Versão <i class="bi bi-arrow-down small ms-1 js-sort-icon" style="color: var(--symo-primary-brand);"></i>
                            </th>
                            <th role="button" tabindex="0" class="user-select-none js-sort-migration" data-sort-key="status" title="Ordenar por Status" style="cursor: pointer;">
                                Status <i class="bi bi-arrow-down-up small ms-1 text-muted opacity-50 js-sort-icon"></i>
                            </th>
                            <th role="button" tabindex="0" class="user-select-none js-sort-migration" data-sort-key="lote" title="Ordenar por Lote" style="cursor: pointer;">
                                Lote <i class="bi bi-arrow-down-up small ms-1 text-muted opacity-50 js-sort-icon"></i>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($migrationsSortedDesc)): ?>
                            <tr class="symo-empty-row">
                                <td colspan="3" class="p-0">
                                    <div class="symo-empty-state symo-empty-state-sm symo-empty-state-neutral">
                                        <div class="symo-empty-illustration" aria-hidden="true">
                                            <i class="bi bi-database"></i>
                                        </div>
                                        <h4 class="symo-empty-title">Nenhuma migração encontrada</h4>
                                        <p class="symo-empty-text">Não há arquivos de migration registrados no diretório.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($migrationsSortedDesc as $m): ?>
                                <tr data-versao="<?= htmlspecialchars($m['versao'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-status="<?= $m['executada'] ? '1' : '0' ?>"
                                    data-lote="<?= $m['lote'] !== null ? (int) $m['lote'] : -1 ?>">
                                    <td class="symo-m-head">
                                        <div>
                                            <code class="text-dark"><?= htmlspecialchars($m['arquivo'], ENT_QUOTES, 'UTF-8') ?></code>
                                            <?php if ($m['executada'] && !empty($m['executada_em'])): ?>
                                                <small class="text-muted d-block" style="font-size: 0.725rem;"><?= FormatHelper::datetime($m['executada_em']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Status">
                                        <?php if ($m['executada']): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.7rem;">
                                                <i class="bi bi-check-lg"></i>Executada
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 0.7rem;">
                                                <i class="bi bi-clock"></i>Pendente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="tabular-nums text-muted" data-label="Lote">
                                        <?= $m['lote'] !== null ? '#' . $m['lote'] : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($activeTab === 'historico'): ?>
<div class="symo-card shadow-sm border-0 p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
            <i class="bi bi-clock-history me-2"></i>Histórico Consolidado de Atualizações
        </h5>
        <span class="text-muted small tabular-nums"><?= count($updateHistory) ?> registro(s)</span>
    </div>

    <?php if (!$historyTableReady): ?>
        <div class="alert alert-warning mb-0 small">
            <i class="bi bi-exclamation-triangle me-1"></i>
            A tabela <code>atualizacoes_sistema</code> ainda não foi criada no banco conectado. Aplique a <strong>Migration 025</strong> pela aba <em>Atualizações e Migrations</em> ou via CLI (<code>php migrate.php</code>).
        </div>
    <?php elseif (empty($updateHistory)): ?>
        <div class="symo-empty-state symo-empty-state-neutral">
            <div class="symo-empty-illustration" aria-hidden="true">
                <i class="bi bi-clock-history"></i>
            </div>
            <h4 class="symo-empty-title">Nenhuma atualização registrada ainda</h4>
            <p class="symo-empty-text">
                Quando você autorizar e publicar uma nova versão pelo painel, o histórico completo de commits e migrations aparecerá aqui.
            </p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 symo-table symo-mobile-cards symo-mobile-flush" style="font-size: 0.875rem;">
                <thead>
                    <tr class="table-light">
                        <th>Data / Hora</th>
                        <th>Versão</th>
                        <th>SHA Alvo</th>
                        <th>Status</th>
                        <th>Autorizado por</th>
                        <th>Commits / Migrations</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($updateHistory as $item): ?>
                        <?php
                        $st = (string) ($item['status'] ?? 'solicitada');
                        $badge = $statusBadgeMap[$st] ?? ['label' => $st, 'class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'];
                        $commitsCount = is_array($item['commits'] ?? null) ? count($item['commits']) : 0;
                        $migrationsCount = is_array($item['migrations'] ?? null) ? count($item['migrations']) : 0;
                        ?>
                        <tr>
                            <td class="tabular-nums text-nowrap" data-label="Data / Hora">
                                <div>
                                    <?= FormatHelper::datetime((string) $item['iniciado_em']) ?>
                                    <?php if (!empty($item['concluido_em'])): ?>
                                        <small class="text-muted d-block">Fim: <?= FormatHelper::datetime((string) $item['concluido_em']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="symo-m-head">
                                <div>
                                    <span class="fw-semibold" style="color: var(--symo-on-surface);"><?= htmlspecialchars((string) $item['versao_alvo'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!empty($item['versao_anterior'])): ?>
                                        <small class="text-muted d-block">de <?= htmlspecialchars((string) $item['versao_anterior'], ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="font-monospace small" data-label="SHA Alvo">
                                <?= htmlspecialchars(substr((string) $item['sha_alvo'], 0, 7), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td data-label="Status">
                                <div>
                                    <span class="badge border <?= $badge['class'] ?>">
                                        <?= htmlspecialchars($badge['label'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if (!empty($item['mensagem_erro'])): ?>
                                        <small class="text-danger d-block mt-1"><?= htmlspecialchars((string) $item['mensagem_erro'], ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Autorizado por">
                                <?= htmlspecialchars((string) ($item['autor_nome'] ?? 'Sistema'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="small text-muted tabular-nums" data-label="Lote">
                                <?= $commitsCount ?> commit(s) · <?= $migrationsCount ?> migration(s)
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- Aba Diagnóstico e Ambiente (carregamento assíncrono com indicador por card) -->
<div id="diagnostics-panel" data-diagnostics-url="<?= htmlspecialchars(BASE_URL . '/sistema/diagnostico', ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
        <div class="text-muted small" id="diagnostics-checked-at">
            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
            Executando testes de conectividade e ambiente...
        </div>
        <button type="button" id="btn-rerun-diagnostics" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i>Reexecutar Diagnóstico
        </button>
    </div>

    <div class="row g-4">
        <!-- 1. PostgreSQL / Neon -->
        <div class="col-lg-6">
            <div class="symo-card shadow-sm border-0 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                        <i class="bi bi-database me-2"></i>Banco de Dados
                    </h5>
                    <span id="diag-db-badge" class="badge border rounded-pill px-2 py-1 bg-secondary-subtle text-secondary border-secondary-subtle">Testando...</span>
                </div>
                <div id="diag-db-body" class="text-muted small py-2">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                    Testando conexão ativa e latência do PostgreSQL (Neon)...
                </div>
            </div>
        </div>

        <!-- 2. Vercel Blob -->
        <div class="col-lg-6">
            <div class="symo-card shadow-sm border-0 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                        <i class="bi bi-cloud-check me-2"></i>Vercel Blob (Proxy Privado)
                    </h5>
                    <span id="diag-blob-badge" class="badge border rounded-pill px-2 py-1 bg-secondary-subtle text-secondary border-secondary-subtle">Testando...</span>
                </div>
                <div id="diag-blob-body" class="text-muted small py-2">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                    Validando credenciais e proxy autenticado do Vercel Blob...
                </div>
            </div>
        </div>

        <!-- 3. GitHub Actions API -->
        <div class="col-lg-6">
            <div class="symo-card shadow-sm border-0 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                        <i class="bi bi-github me-2"></i>GitHub Actions API
                    </h5>
                    <span id="diag-github-badge" class="badge border rounded-pill px-2 py-1 bg-secondary-subtle text-secondary border-secondary-subtle">Testando...</span>
                </div>
                <div id="diag-github-body" class="text-muted small py-2">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                    Validando token e conectividade com a API do GitHub...
                </div>
            </div>
        </div>

        <!-- 4. Runtime PHP -->
        <div class="col-lg-6">
            <div class="symo-card shadow-sm border-0 p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                        <i class="bi bi-filetype-php me-2"></i>Runtime PHP
                    </h5>
                    <span id="diag-php-badge" class="badge border rounded-pill px-2 py-1 bg-secondary-subtle text-secondary border-secondary-subtle">Testando...</span>
                </div>
                <div id="diag-php-body" class="text-muted small py-2">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                    Verificando versão do PHP, limites e extensões essenciais...
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal de Logs do GitHub Actions -->
<div class="modal fade" id="githubLogModal" tabindex="-1" aria-labelledby="githubLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="githubLogModalLabel">Log do GitHub Actions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div id="github-log-feedback" class="text-muted small mb-2">Carregando log...</div>
                <pre id="github-log-content" class="bg-dark text-light rounded p-3 mb-0" style="max-height: 65vh; overflow: auto; white-space: pre-wrap; tab-size: 4;"></pre>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const formAuthorize = document.getElementById('formAuthorizeUpdate');
    if (formAuthorize) {
        formAuthorize.addEventListener('submit', async (e) => {
            if (formAuthorize.dataset.symoConfirmed === '1') return;
            e.preventDefault();
            const submitter = e.submitter || null;
            const sha = (formAuthorize.querySelector('[name="target_sha"]')?.value || '').slice(0, 7);
            const accepted = await window.SymoConfirm?.({
                title: 'Autorizar atualização do sistema',
                message: 'Autorizar atualização do sistema para o commit ' + sha + '?\n\n'
                    + 'O pipeline ativará o Modo Atualização (503 para usuários comuns), aplicará as migrations pendentes no Neon e só publicará na Vercel se todas tiverem sucesso.',
                confirmText: 'Autorizar e atualizar',
                variant: 'primary',
            });
            if (!accepted) return;
            formAuthorize.dataset.symoConfirmed = '1';
            window.SymoLoading?.activate(formAuthorize, submitter);
            HTMLFormElement.prototype.submit.call(formAuthorize);
        });
    }

    const formDbAction = document.getElementById('formDatabaseAction');
    if (formDbAction) {
        formDbAction.addEventListener('submit', async (e) => {
            if (formDbAction.dataset.symoConfirmed === '1') return;
            e.preventDefault();
            const submitter = e.submitter || null;
            const acao = formDbAction.querySelector('[name="database_action"]')?.value || '';
            const mensagens = {
                status: 'Deseja consultar o status das migrations no GitHub Actions?',
                migrate: 'Deseja executar as migrations pendentes no banco de produção?',
                seed: 'Deseja executar o seed no banco de produção?',
                seed_demo: 'Deseja executar o seed de demonstração (dev)?'
            };
            const accepted = await window.SymoConfirm?.({
                title: 'Confirmar operação remota',
                message: mensagens[acao] || 'Deseja enviar esta operação ao GitHub Actions?',
                confirmText: 'Enviar',
                variant: acao === 'status' ? 'primary' : 'warning',
            });
            if (!accepted) return;
            formDbAction.dataset.symoConfirmed = '1';
            window.SymoLoading?.activate(formDbAction, submitter);
            HTMLFormElement.prototype.submit.call(formDbAction);
        });
    }

    const textoSeguro = (valor) => document.createTextNode(String(valor ?? ''));

    const criarSpinnerTexto = (mensagem) => {
        const wrap = document.createElement('div');
        wrap.className = 'd-flex align-items-center gap-2 text-muted small py-2';
        const sp = document.createElement('span');
        sp.className = 'spinner-border spinner-border-sm';
        sp.setAttribute('role', 'status');
        sp.setAttribute('aria-hidden', 'true');
        const txt = document.createElement('span');
        txt.textContent = mensagem;
        wrap.append(sp, txt);
        return wrap;
    };

    // =========================================================================
    // 1. ABA ATUALIZAÇÕES: Carregamento assíncrono da Central de Atualizações
    // =========================================================================
    const pendingPanel = document.getElementById('pending-updates-panel');
    if (pendingPanel) {
        const pendingUrl = pendingPanel.dataset.pendingUrl;
        const branchEl = document.getElementById('pending-branch-name');
        const targetVerEl = document.getElementById('pending-target-version');
        const latestShaEl = document.getElementById('pending-latest-sha');
        const commitsCountEl = document.getElementById('pending-commits-count');
        const commitsSubEl = document.getElementById('pending-commits-subtitle');
        const migCountEl = document.getElementById('pending-migrations-count');
        const migSubEl = document.getElementById('pending-migrations-subtitle');
        const alertEl = document.getElementById('pending-updates-alert');
        const bodyEl = document.getElementById('pending-updates-body');
        const inputTargetSha = document.getElementById('input-target-sha');
        const btnAuthorize = document.getElementById('btn-authorize-update');
        const btnRefresh = document.getElementById('btn-refresh-pending');

        const setLoadingPending = () => {
            btnRefresh.disabled = true;
            btnAuthorize.disabled = true;
            targetVerEl.replaceChildren(criarSpinnerTexto('Consultando...'));
            latestShaEl.textContent = 'Aguardando GitHub...';
            commitsCountEl.replaceChildren(criarSpinnerTexto(''));
            commitsSubEl.textContent = 'Consultando GitHub...';
            alertEl.className = 'd-none';
            alertEl.replaceChildren();
            bodyEl.replaceChildren(criarSpinnerTexto('Consultando commits pendentes e versões do CHANGELOG.md no GitHub...'));
        };

        const carregarPendencias = () => {
            setLoadingPending();
            fetch(pendingUrl, { credentials: 'same-origin' })
                .then((res) => res.ok ? res.json() : Promise.reject(new Error('Falha ao consultar pendências.')))
                .then((payload) => {
                    if (!payload || !payload.success || !payload.data) {
                        throw new Error('Resposta inválida do servidor.');
                    }
                    const d = payload.data;
                    const commits = Array.isArray(d.commits) ? d.commits : [];
                    const remoteMigs = Array.isArray(d.pending_migrations) ? d.pending_migrations : [];
                    const localMigs = Number(d.local_pending_migrations || 0);
                    const totalMigs = Math.max(localMigs, remoteMigs.length);
                    const hasPendingWork = commits.length > 0 || remoteMigs.length > 0 || localMigs > 0;
                    const canAuthorize = Boolean(d.history_table_ready && d.latest_sha && !d.error && hasPendingWork);

                    branchEl.textContent = d.branch || 'main';
                    targetVerEl.textContent = d.target_version || '—';
                    latestShaEl.textContent = d.latest_sha ? ('SHA: ' + String(d.latest_sha).slice(0, 7)) : 'Indisponível';
                    commitsCountEl.textContent = String(Number(d.ahead_by || 0));
                    commitsSubEl.textContent = d.up_to_date ? 'Ambiente atualizado' : (hasPendingWork ? 'Aguardando autorização' : 'Sem pendências');

                    migCountEl.textContent = String(totalMigs);
                    migCountEl.className = 'fw-bold fs-6 tabular-nums ' + (totalMigs > 0 ? 'text-warning' : 'text-success');
                    migSubEl.textContent = totalMigs > 0 ? 'Serão aplicadas antes do deploy' : 'Banco sincronizado';

                    inputTargetSha.value = d.latest_sha || '';
                    btnAuthorize.disabled = !canAuthorize;

                    if (d.error) {
                        alertEl.className = 'alert alert-warning small mb-0';
                        const icon = document.createElement('i');
                        icon.className = 'bi bi-exclamation-triangle me-1';
                        alertEl.replaceChildren(icon, textoSeguro(d.error));
                        bodyEl.replaceChildren();
                        return;
                    }

                    if (remoteMigs.length > 0) {
                        alertEl.className = 'alert alert-warning small mb-3';
                        const strong = document.createElement('strong');
                        const icon = document.createElement('i');
                        icon.className = 'bi bi-database-exclamation me-1';
                        strong.append(icon, textoSeguro('Migrations pendentes na branch:'));
                        alertEl.replaceChildren(strong);
                        remoteMigs.forEach((pm) => {
                            const code = document.createElement('code');
                            code.className = 'ms-1';
                            code.textContent = pm;
                            alertEl.appendChild(code);
                        });
                    } else {
                        alertEl.className = 'd-none';
                        alertEl.replaceChildren();
                    }

                    if (commits.length === 0) {
                        const msg = document.createElement('div');
                        msg.className = 'text-muted small';
                        const icon = document.createElement('i');
                        icon.className = 'bi bi-check-circle text-success me-1';
                        msg.append(
                            icon,
                            textoSeguro(d.current_sha ? ('Nenhum commit pendente na branch ' + (d.branch || 'main') + '.') : 'SHA do commit atual não identificado no ambiente; compare o status das migrations abaixo.')
                        );
                        bodyEl.replaceChildren(msg);
                        return;
                    }

                    const wrap = document.createElement('div');
                    wrap.className = 'table-responsive';
                    const table = document.createElement('table');
                    table.className = 'table table-sm table-hover align-middle mb-0';
                    table.style.fontSize = '0.85rem';

                    const thead = document.createElement('thead');
                    const headTr = document.createElement('tr');
                    headTr.className = 'table-light';
                    ['Commit', 'Versão', 'Mensagem', 'Autor', 'Data / Hora'].forEach((label) => {
                        const th = document.createElement('th');
                        th.textContent = label;
                        headTr.appendChild(th);
                    });
                    thead.appendChild(headTr);

                    const tbody = document.createElement('tbody');
                    commits.forEach((c) => {
                        const tr = document.createElement('tr');

                        const tdSha = document.createElement('td');
                        tdSha.className = 'font-monospace text-nowrap';
                        if (c.html_url && String(c.html_url).startsWith('https://')) {
                            const a = document.createElement('a');
                            a.href = c.html_url;
                            a.target = '_blank';
                            a.rel = 'noopener';
                            a.textContent = c.short_sha || '';
                            tdSha.appendChild(a);
                        } else {
                            tdSha.textContent = c.short_sha || '';
                        }

                        const tdVer = document.createElement('td');
                        tdVer.className = 'text-nowrap';
                        if (c.version) {
                            const sp = document.createElement('span');
                            sp.className = 'badge bg-light text-dark border';
                            sp.textContent = c.version;
                            tdVer.appendChild(sp);
                        } else {
                            const sp = document.createElement('span');
                            sp.className = 'text-muted';
                            sp.textContent = '—';
                            tdVer.appendChild(sp);
                        }

                        const tdMsg = document.createElement('td');
                        tdMsg.textContent = c.message || '';

                        const tdAuthor = document.createElement('td');
                        tdAuthor.className = 'text-nowrap text-muted';
                        tdAuthor.textContent = c.author || '';

                        const tdDate = document.createElement('td');
                        tdDate.className = 'text-nowrap text-muted tabular-nums';
                        tdDate.textContent = c.date_formatted || '—';

                        tr.append(tdSha, tdVer, tdMsg, tdAuthor, tdDate);
                        tbody.appendChild(tr);
                    });

                    table.append(thead, tbody);
                    wrap.appendChild(table);
                    bodyEl.replaceChildren(wrap);
                })
                .catch((err) => {
                    targetVerEl.textContent = '—';
                    latestShaEl.textContent = 'Erro na consulta';
                    commitsCountEl.textContent = '—';
                    commitsSubEl.textContent = 'Falha ao consultar GitHub';
                    alertEl.className = 'alert alert-danger small mb-0';
                    alertEl.textContent = err.message || 'Não foi possível consultar atualizações pendentes.';
                    bodyEl.replaceChildren();
                })
                .finally(() => {
                    btnRefresh.disabled = false;
                });
        };

        btnRefresh.addEventListener('click', carregarPendencias);
        carregarPendencias();
    }

    // =========================================================================
    // 2. ABA ATUALIZAÇÕES: Polling da última execução do GitHub Actions
    // =========================================================================
    const painelGithub = document.getElementById('github-action-status');
    if (painelGithub) {
        const atualizarGithub = () => fetch(painelGithub.dataset.statusUrl, { credentials: 'same-origin' })
            .then((resposta) => resposta.ok ? resposta.json() : null)
            .then((dados) => {
                const badge = document.getElementById('github-run-badge');
                const detalhes = document.getElementById('github-run-details');
                const jobs = document.getElementById('github-job-list');

                if (!dados || !dados.success) {
                    badge.textContent = 'Indisponível';
                    badge.className = 'badge bg-secondary';
                    detalhes.textContent = (dados && dados.message) ? dados.message : 'Integração com GitHub Actions não configurada.';
                    jobs.replaceChildren();
                    return;
                }
                if (!dados.run) {
                    badge.textContent = 'Ainda não executado';
                    badge.className = 'badge bg-secondary';
                    detalhes.textContent = 'Nenhuma execução encontrada.';
                    jobs.replaceChildren();
                    return;
                }

                const run = dados.run;
                badge.textContent = run.status === 'completed' ? (run.conclusion || 'completed') : run.status;
                badge.className = 'badge ' + (run.status === 'completed' && run.conclusion === 'success' ? 'bg-success' : run.status === 'completed' ? 'bg-danger' : 'bg-warning text-dark');
                detalhes.replaceChildren(textoSeguro('Operação: '));
                const titulo = document.createElement('span');
                titulo.className = 'fw-semibold';
                titulo.appendChild(textoSeguro(run.display_title || 'Workflow manual'));
                detalhes.appendChild(titulo);
                if (run.html_url && String(run.html_url).startsWith('https://')) {
                    const link = document.createElement('a');
                    link.href = run.html_url;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.appendChild(textoSeguro(' Abrir no GitHub'));
                    detalhes.appendChild(link);
                }
                jobs.replaceChildren(...(dados.jobs || []).map((job) => {
                    const linha = document.createElement('div');
                    linha.appendChild(textoSeguro(job.name + ': ' + job.status + (job.conclusion ? ' (' + job.conclusion + ')' : '') + ' '));
                    if (job.id) {
                        const botao = document.createElement('button');
                        botao.type = 'button';
                        botao.className = 'btn btn-link btn-sm p-0 align-baseline js-github-log';
                        botao.dataset.logUrl = painelGithub.dataset.statusUrl.replace('/status', '/logs/' + Number(job.id));
                        botao.appendChild(textoSeguro('Ver log'));
                        linha.appendChild(botao);
                        botao.addEventListener('click', () => window.carregarLogGitHub(botao));
                    }
                    return linha;
                }));
            })
            .catch(() => undefined);

        atualizarGithub();
        window.setInterval(atualizarGithub, 10000);
    }

    // =========================================================================
    // 2.1. ABA ATUALIZAÇÕES: Ordenação interativa da tabela de Migrations
    // =========================================================================
    const migrationsTable = document.getElementById('migrations-status-table');
    if (migrationsTable) {
        const tbody = migrationsTable.querySelector('tbody');
        const headers = migrationsTable.querySelectorAll('.js-sort-migration');
        let currentSortKey = 'versao';
        let currentSortDir = 'desc';

        const ordenarTabela = (key) => {
            if (currentSortKey === key) {
                currentSortDir = currentSortDir === 'desc' ? 'asc' : 'desc';
            } else {
                currentSortKey = key;
                currentSortDir = key === 'status' ? 'asc' : 'desc';
            }

            const rows = Array.from(tbody.querySelectorAll('tr[data-versao]'));
            if (rows.length <= 1) return;

            rows.sort((a, b) => {
                let cmp = 0;
                if (key === 'lote') {
                    cmp = Number(a.dataset.lote) - Number(b.dataset.lote);
                } else if (key === 'status') {
                    cmp = Number(a.dataset.status) - Number(b.dataset.status);
                } else {
                    cmp = String(a.dataset.versao).localeCompare(String(b.dataset.versao));
                }
                if (cmp === 0) {
                    cmp = String(a.dataset.versao).localeCompare(String(b.dataset.versao));
                }
                return currentSortDir === 'asc' ? cmp : -cmp;
            });

            tbody.replaceChildren(...rows);

            headers.forEach((th) => {
                const icon = th.querySelector('.js-sort-icon');
                if (!icon) return;
                if (th.dataset.sortKey === currentSortKey) {
                    icon.className = 'bi ' + (currentSortDir === 'desc' ? 'bi-arrow-down' : 'bi-arrow-up') + ' small ms-1 js-sort-icon';
                    icon.style.color = 'var(--symo-primary-brand)';
                } else {
                    icon.className = 'bi bi-arrow-down-up small ms-1 text-muted opacity-50 js-sort-icon';
                    icon.style.color = '';
                }
            });
        };

        headers.forEach((th) => {
            th.addEventListener('click', () => ordenarTabela(th.dataset.sortKey));
            th.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    ordenarTabela(th.dataset.sortKey);
                }
            });
        });
    }

    // =========================================================================
    // 3. ABA DIAGNÓSTICO: Carregamento assíncrono dos 4 cards
    // =========================================================================
    const diagPanel = document.getElementById('diagnostics-panel');
    if (diagPanel) {
        const diagUrl = diagPanel.dataset.diagnosticsUrl;
        const checkedAtEl = document.getElementById('diagnostics-checked-at');
        const btnRerun = document.getElementById('btn-rerun-diagnostics');

        const badgeClassByStatus = (status) => {
            if (status === 'ok') return 'badge border rounded-pill px-2 py-1 bg-success-subtle text-success border-success-subtle';
            if (status === 'warning') return 'badge border rounded-pill px-2 py-1 bg-warning-subtle text-warning border-warning-subtle';
            return 'badge border rounded-pill px-2 py-1 bg-danger-subtle text-danger border-danger-subtle';
        };

        const criarDl = (rows, dtColClass, ddColClass) => {
            const dl = document.createElement('dl');
            dl.className = 'row small mb-2';
            rows.forEach(([label, value, extraClass]) => {
                const dt = document.createElement('dt');
                dt.className = dtColClass + ' text-muted';
                dt.textContent = label;
                const dd = document.createElement('dd');
                dd.className = ddColClass + ' mb-1 ' + (extraClass || '');
                if (value instanceof Node) {
                    dd.appendChild(value);
                } else {
                    dd.textContent = String(value ?? '—');
                }
                dl.append(dt, dd);
            });
            return dl;
        };

        const setLoadingDiag = () => {
            btnRerun.disabled = true;
            checkedAtEl.replaceChildren(criarSpinnerTexto('Executando testes de conectividade e ambiente...'));
            const cards = [
                ['diag-db-badge', 'diag-db-body', 'Testando conexão ativa e latência do PostgreSQL (Neon)...'],
                ['diag-blob-badge', 'diag-blob-body', 'Validando credenciais e proxy autenticado do Vercel Blob...'],
                ['diag-github-badge', 'diag-github-body', 'Validando token e conectividade com a API do GitHub...'],
                ['diag-php-badge', 'diag-php-body', 'Verificando versão do PHP, limites e extensões essenciais...'],
            ];
            cards.forEach(([badgeId, bodyId, msg]) => {
                const b = document.getElementById(badgeId);
                b.className = 'badge border rounded-pill px-2 py-1 bg-secondary-subtle text-secondary border-secondary-subtle';
                b.textContent = 'Testando...';
                document.getElementById(bodyId).replaceChildren(criarSpinnerTexto(msg));
            });
        };

        const executarDiagnostico = () => {
            setLoadingDiag();
            fetch(diagUrl, { credentials: 'same-origin' })
                .then((res) => res.ok ? res.json() : Promise.reject(new Error('Falha ao executar diagnóstico.')))
                .then((payload) => {
                    if (!payload || !payload.success || !payload.data) {
                        throw new Error('Resposta inválida do diagnóstico.');
                    }
                    const d = payload.data;

                    const checkedStrong = document.createElement('span');
                    checkedStrong.className = 'fw-semibold tabular-nums';
                    checkedStrong.textContent = d.checked_at_formatted || d.checked_at || '—';
                    checkedAtEl.replaceChildren(textoSeguro('Última verificação: '), checkedStrong);

                    // 1. Banco de Dados
                    const db = d.database || {};
                    const dbBadge = document.getElementById('diag-db-badge');
                    dbBadge.className = badgeClassByStatus(db.status);
                    dbBadge.textContent = db.label || 'Indisponível';
                    const dbRows = [
                        ['Driver', db.driver || '—', ''],
                        ['Latência', db.latency_ms != null ? (Number(db.latency_ms) + ' ms') : '—', 'tabular-nums'],
                        ['SSL', db.ssl || '—', ''],
                    ];
                    if (db.version) dbRows.push(['Servidor', db.version, 'text-break']);
                    const dbDetail = document.createElement('p');
                    dbDetail.className = 'small text-muted mb-0';
                    dbDetail.textContent = db.detail || '';
                    document.getElementById('diag-db-body').replaceChildren(criarDl(dbRows, 'col-sm-4', 'col-sm-8'), dbDetail);

                    // 2. Vercel Blob
                    const blob = d.blob || {};
                    const blobBadge = document.getElementById('diag-blob-badge');
                    blobBadge.className = badgeClassByStatus(blob.status);
                    blobBadge.textContent = blob.label || 'Indisponível';
                    const secSpan = document.createElement('span');
                    secSpan.className = blob.proxy_secret ? 'text-success fw-semibold' : 'text-danger';
                    secSpan.textContent = blob.proxy_secret ? 'Configurado' : 'Ausente';
                    const tokSpan = document.createElement('span');
                    tokSpan.className = blob.blob_token ? 'text-success fw-semibold' : 'text-warning';
                    tokSpan.textContent = blob.blob_token ? 'Ativo' : 'Não confirmado';
                    const blobRows = [
                        ['BLOB_PROXY_SECRET', secSpan, ''],
                        ['BLOB_READ_WRITE_TOKEN', tokSpan, ''],
                        ['Latência do Proxy', blob.latency_ms != null ? (Number(blob.latency_ms) + ' ms') : '—', 'tabular-nums'],
                    ];
                    const blobDetail = document.createElement('p');
                    blobDetail.className = 'small text-muted mb-0';
                    blobDetail.textContent = blob.detail || '';
                    document.getElementById('diag-blob-body').replaceChildren(criarDl(blobRows, 'col-sm-5', 'col-sm-7'), blobDetail);

                    // 3. GitHub Actions API
                    const gh = d.github || {};
                    const ghBadge = document.getElementById('diag-github-badge');
                    ghBadge.className = badgeClassByStatus(gh.status);
                    ghBadge.textContent = gh.label || 'Indisponível';
                    const ghRows = [
                        ['Repositório', gh.repository || '—', 'font-monospace'],
                        ['Latência', gh.latency_ms != null ? (Number(gh.latency_ms) + ' ms') : '—', 'tabular-nums'],
                    ];
                    const ghDetail = document.createElement('p');
                    ghDetail.className = 'small text-muted mb-0';
                    ghDetail.textContent = gh.detail || '';
                    document.getElementById('diag-github-body').replaceChildren(criarDl(ghRows, 'col-sm-4', 'col-sm-8'), ghDetail);

                    // 4. Runtime PHP
                    const php = d.php || {};
                    const phpBadge = document.getElementById('diag-php-badge');
                    phpBadge.className = badgeClassByStatus(php.status);
                    phpBadge.textContent = php.label || '—';
                    const phpRows = [
                        ['Versão / SAPI', (php.version || '—') + ' (' + (php.sapi || '—') + ')', 'tabular-nums'],
                        ['Timezone Ativo', php.timezone || '—', ''],
                        ['Memória / Tempo Máx.', (php.memory_limit || '—') + ' / ' + (php.max_execution_time || '—'), 'tabular-nums'],
                        ['Limite de Upload / POST', (php.upload_max_size || '—') + ' / ' + (php.post_max_size || '—'), 'tabular-nums'],
                    ];
                    const extWrap = document.createElement('div');
                    extWrap.className = 'd-flex flex-wrap gap-1 mt-2';
                    Object.entries(php.extensions || {}).forEach(([ext, loaded]) => {
                        const sp = document.createElement('span');
                        sp.className = 'badge border ' + (loaded ? 'bg-success-subtle text-success border-success-subtle' : 'bg-danger-subtle text-danger border-danger-subtle');
                        const ic = document.createElement('i');
                        ic.className = 'bi ' + (loaded ? 'bi-check2' : 'bi-x-lg') + ' me-1';
                        sp.append(ic, textoSeguro(ext));
                        extWrap.appendChild(sp);
                    });
                    document.getElementById('diag-php-body').replaceChildren(criarDl(phpRows, 'col-sm-5', 'col-sm-7'), extWrap);
                })
                .catch((err) => {
                    checkedAtEl.textContent = err.message || 'Erro ao executar diagnóstico.';
                })
                .finally(() => {
                    btnRerun.disabled = false;
                });
        };

        btnRerun.addEventListener('click', executarDiagnostico);
        executarDiagnostico();
    }

    // =========================================================================
    // 4. Modal de Logs do GitHub Actions
    // =========================================================================
    const modalElement = document.getElementById('githubLogModal');
    const feedback = document.getElementById('github-log-feedback');
    const content = document.getElementById('github-log-content');
    if (modalElement && feedback && content && typeof bootstrap !== 'undefined') {
        const modal = new bootstrap.Modal(modalElement);
        window.carregarLogGitHub = (botao) => {
            feedback.textContent = 'Carregando log...';
            content.textContent = '';
            modal.show();

            fetch(botao.dataset.logUrl, { credentials: 'same-origin' })
                .then(async (resposta) => {
                    const dados = await resposta.json();
                    if (!resposta.ok || !dados.success) {
                        throw new Error(dados.message || 'Não foi possível carregar o log.');
                    }
                    return dados;
                })
                .then((dados) => {
                    feedback.textContent = 'Log carregado com sucesso.';
                    content.textContent = dados.log || '(O log está vazio.)';
                })
                .catch((erro) => {
                    feedback.textContent = erro.message;
                    content.textContent = '';
                });
        };
    }
});
</script>
