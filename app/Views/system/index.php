<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Gestão do Sistema (system/index.php)
 * Exclusiva do perfil técnico 'dev' (Fase 22).
 */
$csrfToken = CsrfHelper::generateToken();
$githubRun = $githubExecution['run'] ?? null;
$githubJobs = $githubExecution['jobs'] ?? [];
$githubStatus = $githubRun['status'] ?? 'never';
$githubConclusion = $githubRun['conclusion'] ?? null;
$shortSha = $currentSha ? substr($currentSha, 0, 7) : null;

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
            Usuários comuns estão sendo direcionados para a página de manutenção (HTTP 503).
            <?php if (!empty($maintenanceState['sha_alvo'])): ?>
                SHA alvo: <code><?= htmlspecialchars(substr((string) $maintenanceState['sha_alvo'], 0, 7), ENT_QUOTES, 'UTF-8') ?></code>.
            <?php endif; ?>
            <?php if (!empty($maintenanceState['expira_em'])): ?>
                Expiração automática: <?= htmlspecialchars(FormatHelper::datetime((string) $maintenanceState['expira_em']), ENT_QUOTES, 'UTF-8') ?>.
            <?php endif; ?>
        </div>
    </div>
    <form action="<?= BASE_URL ?>/sistema/modo-atualizacao/desativar" method="POST" onsubmit="return window.confirm('Deseja desativar manualmente o Modo Atualização agora?');">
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
<?php
$pending = is_array($pendingUpdates ?? null) ? $pendingUpdates : [];
$latestSha = !empty($pending['latest_sha']) ? (string) $pending['latest_sha'] : null;
$shortLatestSha = $latestSha ? substr($latestSha, 0, 7) : null;
$targetVersion = !empty($pending['target_version']) ? (string) $pending['target_version'] : null;
$pendingCommits = is_array($pending['commits'] ?? null) ? $pending['commits'] : [];
$remotePendingMigrations = is_array($pending['pending_migrations'] ?? null) ? $pending['pending_migrations'] : [];
$hasPendingWork = !empty($pendingCommits) || !empty($remotePendingMigrations) || $pendingMigrationsCount > 0;
$canAuthorize = $historyTableReady && $latestSha !== null && empty($pending['error']) && $hasPendingWork;
?>
<!-- Painel Principal de Atualizações na Branch Main -->
<div class="symo-card shadow-sm border-0 p-4 mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1" style="color: var(--symo-primary-brand);">
                <i class="bi bi-rocket-takeoff me-2"></i>Central de Atualizações (<?= htmlspecialchars((string) ($pending['branch'] ?? 'main'), ENT_QUOTES, 'UTF-8') ?>)
            </h5>
            <p class="text-muted small mb-0">
                Migrations são executadas primeiro no Neon sob Modo Atualização; o deploy na Vercel só dispara após 100% de sucesso.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="<?= BASE_URL ?>/sistema?tab=atualizacoes" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i>Verificar agora
            </a>
            <form action="<?= BASE_URL ?>/sistema/atualizar" method="POST" onsubmit="return confirmarAtualizacaoSistema(this);">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="target_sha" value="<?= htmlspecialchars((string) $latestSha, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-symo-primary btn-sm" <?= $canAuthorize ? '' : 'disabled' ?>>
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
                <div class="fw-bold fs-6"><?= htmlspecialchars($targetVersion ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                <div class="font-monospace text-muted" style="font-size: 0.75rem;">
                    <?= $shortLatestSha !== null ? 'SHA: ' . htmlspecialchars($shortLatestSha, ENT_QUOTES, 'UTF-8') : 'Indisponível' ?>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded border bg-light h-100">
                <div class="text-muted mb-1">Commits Pendentes</div>
                <div class="fw-bold fs-6 tabular-nums"><?= (int) ($pending['ahead_by'] ?? 0) ?></div>
                <div class="text-muted" style="font-size: 0.75rem;">
                    <?= !empty($pending['up_to_date']) ? 'Ambiente atualizado' : ($hasPendingWork ? 'Aguardando autorização' : 'Sem pendências') ?>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="p-3 rounded border bg-light h-100">
                <div class="text-muted mb-1">Migrations Pendentes</div>
                <div class="fw-bold fs-6 tabular-nums <?= (!empty($remotePendingMigrations) || $pendingMigrationsCount > 0) ? 'text-warning' : 'text-success' ?>">
                    <?= max($pendingMigrationsCount, count($remotePendingMigrations)) ?>
                </div>
                <div class="text-muted" style="font-size: 0.75rem;">
                    <?= (!empty($remotePendingMigrations) || $pendingMigrationsCount > 0) ? 'Serão aplicadas antes do deploy' : 'Banco sincronizado' ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($pending['error'])): ?>
        <div class="alert alert-warning small mb-0">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <?= htmlspecialchars((string) $pending['error'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php elseif (!empty($remotePendingMigrations)): ?>
        <div class="alert alert-warning small mb-3">
            <strong><i class="bi bi-database-exclamation me-1"></i>Migrations pendentes na branch:</strong>
            <?php foreach ($remotePendingMigrations as $pm): ?>
                <code class="ms-1"><?= htmlspecialchars((string) $pm, ENT_QUOTES, 'UTF-8') ?></code>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($pendingCommits)): ?>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                <thead>
                    <tr class="table-light">
                        <th>Commit</th>
                        <th>Versão</th>
                        <th>Mensagem</th>
                        <th>Autor</th>
                        <th>Data / Hora</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingCommits as $c): ?>
                        <tr>
                            <td class="font-monospace text-nowrap">
                                <?php if (!empty($c['html_url'])): ?>
                                    <a href="<?= htmlspecialchars((string) $c['html_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><?= htmlspecialchars((string) $c['short_sha'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string) $c['short_sha'], ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if (!empty($c['version'])): ?>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars((string) $c['version'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string) $c['message'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap text-muted"><?= htmlspecialchars((string) $c['author'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap text-muted tabular-nums">
                                <?= !empty($c['date']) ? FormatHelper::datetime(date('Y-m-d H:i:s', strtotime((string) $c['date']))) : '—' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif (empty($pending['error'])): ?>
        <div class="text-muted small">
            <i class="bi bi-check-circle text-success me-1"></i>
            <?= $currentSha === null ? 'SHA do commit atual não identificado no ambiente; compare o status das migrations abaixo.' : 'Nenhum commit pendente na branch ' . htmlspecialchars((string) ($pending['branch'] ?? 'main'), ENT_QUOTES, 'UTF-8') . '.' ?>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <!-- Coluna Esquerda: Operações Auxiliares e GitHub Actions -->
    <div class="col-lg-6">
        <div class="symo-card shadow-sm border-0 p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                    <i class="bi bi-terminal me-2"></i>Operações Remotas (GitHub Actions)
                </h5>
                <form action="<?= BASE_URL ?>/sistema/executar-migracoes" method="POST" class="d-flex align-items-center gap-2" onsubmit="return confirmarAcaoBanco(this);">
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
                    <span id="github-run-badge" class="badge <?= $githubStatus === 'completed' && $githubConclusion === 'success' ? 'bg-success' : ($githubStatus === 'never' ? 'bg-secondary' : 'bg-warning text-dark') ?>">
                        <?= htmlspecialchars($githubStatus === 'never' ? 'Ainda não executado' : (string) $githubStatus, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <div id="github-run-details" class="text-muted">
                    <?php if ($githubRun): ?>
                        Operação: <span class="fw-semibold"><?= htmlspecialchars((string) ($githubRun['display_title'] ?? 'Workflow manual'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (!empty($githubRun['html_url'])): ?>
                            <a href="<?= htmlspecialchars((string) $githubRun['html_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Abrir no GitHub</a>
                        <?php endif; ?>
                    <?php else: ?>
                        Nenhuma execução encontrada.
                    <?php endif; ?>
                </div>
                <div id="github-job-list" class="mt-2">
                    <?php foreach ($githubJobs as $job): ?>
                        <div>
                            <?= htmlspecialchars((string) ($job['name'] ?? 'Job'), ENT_QUOTES, 'UTF-8') ?>:
                            <?= htmlspecialchars((string) ($job['status'] ?? 'desconhecido'), ENT_QUOTES, 'UTF-8') ?><?= isset($job['conclusion']) && $job['conclusion'] ? ' (' . htmlspecialchars((string) $job['conclusion'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                            <?php if (!empty($job['id'])): ?>
                                <button type="button" class="btn btn-link btn-sm p-0 align-baseline js-github-log" data-log-url="<?= htmlspecialchars(BASE_URL . '/sistema/github-actions/logs/' . (int) $job['id'], ENT_QUOTES, 'UTF-8') ?>">Ver log</button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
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
                <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead>
                        <tr class="table-light">
                            <th>Arquivo / Versão</th>
                            <th>Status</th>
                            <th>Lote</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($migrationsStatus)): ?>
                            <tr>
                                <td colspan="3" class="text-center py-3 text-muted">Nenhuma migração encontrada.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($migrationsStatus as $m): ?>
                                <tr>
                                    <td>
                                        <code class="text-dark"><?= htmlspecialchars($m['arquivo'], ENT_QUOTES, 'UTF-8') ?></code>
                                        <?php if ($m['executada'] && !empty($m['executada_em'])): ?>
                                            <small class="text-muted d-block" style="font-size: 0.725rem;"><?= FormatHelper::datetime($m['executada_em']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($m['executada']): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill" style="font-size: 0.7rem;">
                                                <i class="bi bi-check-lg me-1"></i>Executada
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 rounded-pill" style="font-size: 0.7rem;">
                                                <i class="bi bi-clock me-1"></i>Pendente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="tabular-nums text-muted">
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
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            Nenhuma atualização registrada pelo painel até o momento.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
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
                            <td class="tabular-nums text-nowrap">
                                <?= FormatHelper::datetime((string) $item['iniciado_em']) ?>
                                <?php if (!empty($item['concluido_em'])): ?>
                                    <small class="text-muted d-block">Fim: <?= FormatHelper::datetime((string) $item['concluido_em']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-semibold"><?= htmlspecialchars((string) $item['versao_alvo'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($item['versao_anterior'])): ?>
                                    <small class="text-muted d-block">de <?= htmlspecialchars((string) $item['versao_anterior'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="font-monospace small">
                                <?= htmlspecialchars(substr((string) $item['sha_alvo'], 0, 7), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <span class="badge border px-2 py-1 rounded-pill <?= $badge['class'] ?>">
                                    <?= htmlspecialchars($badge['label'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <?php if (!empty($item['mensagem_erro'])): ?>
                                    <small class="text-danger d-block mt-1"><?= htmlspecialchars((string) $item['mensagem_erro'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string) ($item['autor_nome'] ?? 'Sistema'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="small text-muted tabular-nums">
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
<?php
$diag = is_array($diagnostics ?? null) ? $diagnostics : [];
$diagBadge = static function (string $status): string {
    return match ($status) {
        'ok'      => 'bg-success-subtle text-success border-success-subtle',
        'warning' => 'bg-warning-subtle text-warning border-warning-subtle',
        default   => 'bg-danger-subtle text-danger border-danger-subtle',
    };
};
$dbDiag     = $diag['database'] ?? [];
$blobDiag   = $diag['blob'] ?? [];
$githubDiag = $diag['github'] ?? [];
$phpDiag    = $diag['php'] ?? [];
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
    <div class="text-muted small">
        <?php if (!empty($diag['checked_at'])): ?>
            Última verificação: <span class="fw-semibold tabular-nums"><?= htmlspecialchars(FormatHelper::datetime((string) $diag['checked_at']), ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
    </div>
    <a href="<?= BASE_URL ?>/sistema?tab=diagnostico" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-arrow-clockwise me-1"></i>Reexecutar Diagnóstico
    </a>
</div>

<div class="row g-4">
    <!-- 1. PostgreSQL / Neon -->
    <div class="col-lg-6">
        <div class="symo-card shadow-sm border-0 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                    <i class="bi bi-database me-2"></i>Banco de Dados
                </h5>
                <span class="badge border rounded-pill px-2 py-1 <?= $diagBadge((string) ($dbDiag['status'] ?? 'error')) ?>">
                    <?= htmlspecialchars((string) ($dbDiag['label'] ?? 'Indisponível'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <dl class="row small mb-2">
                <dt class="col-sm-4 text-muted">Driver</dt>
                <dd class="col-sm-8 mb-1"><?= htmlspecialchars((string) ($dbDiag['driver'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4 text-muted">Latência</dt>
                <dd class="col-sm-8 mb-1 tabular-nums"><?= isset($dbDiag['latency_ms']) ? (int) $dbDiag['latency_ms'] . ' ms' : '—' ?></dd>
                <dt class="col-sm-4 text-muted">SSL</dt>
                <dd class="col-sm-8 mb-1"><?= htmlspecialchars((string) ($dbDiag['ssl'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                <?php if (!empty($dbDiag['version'])): ?>
                <dt class="col-sm-4 text-muted">Servidor</dt>
                <dd class="col-sm-8 mb-1 text-break"><?= htmlspecialchars((string) $dbDiag['version'], ENT_QUOTES, 'UTF-8') ?></dd>
                <?php endif; ?>
            </dl>
            <p class="small text-muted mb-0"><?= htmlspecialchars((string) ($dbDiag['detail'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <!-- 2. Vercel Blob -->
    <div class="col-lg-6">
        <div class="symo-card shadow-sm border-0 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                    <i class="bi bi-cloud-check me-2"></i>Vercel Blob (Proxy Privado)
                </h5>
                <span class="badge border rounded-pill px-2 py-1 <?= $diagBadge((string) ($blobDiag['status'] ?? 'error')) ?>">
                    <?= htmlspecialchars((string) ($blobDiag['label'] ?? 'Indisponível'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <dl class="row small mb-2">
                <dt class="col-sm-5 text-muted">BLOB_PROXY_SECRET</dt>
                <dd class="col-sm-7 mb-1"><?= !empty($blobDiag['proxy_secret']) ? '<span class="text-success fw-semibold">Configurado</span>' : '<span class="text-danger">Ausente</span>' ?></dd>
                <dt class="col-sm-5 text-muted">BLOB_READ_WRITE_TOKEN</dt>
                <dd class="col-sm-7 mb-1"><?= !empty($blobDiag['blob_token']) ? '<span class="text-success fw-semibold">Ativo</span>' : '<span class="text-warning">Não confirmado</span>' ?></dd>
                <dt class="col-sm-5 text-muted">Latência do Proxy</dt>
                <dd class="col-sm-7 mb-1 tabular-nums"><?= isset($blobDiag['latency_ms']) && $blobDiag['latency_ms'] !== null ? (int) $blobDiag['latency_ms'] . ' ms' : '—' ?></dd>
            </dl>
            <p class="small text-muted mb-0"><?= htmlspecialchars((string) ($blobDiag['detail'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <!-- 3. GitHub Actions API -->
    <div class="col-lg-6">
        <div class="symo-card shadow-sm border-0 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                    <i class="bi bi-github me-2"></i>GitHub Actions API
                </h5>
                <span class="badge border rounded-pill px-2 py-1 <?= $diagBadge((string) ($githubDiag['status'] ?? 'error')) ?>">
                    <?= htmlspecialchars((string) ($githubDiag['label'] ?? 'Indisponível'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <dl class="row small mb-2">
                <dt class="col-sm-4 text-muted">Repositório</dt>
                <dd class="col-sm-8 mb-1 font-monospace"><?= htmlspecialchars((string) ($githubDiag['repository'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-4 text-muted">Latência</dt>
                <dd class="col-sm-8 mb-1 tabular-nums"><?= isset($githubDiag['latency_ms']) && $githubDiag['latency_ms'] !== null ? (int) $githubDiag['latency_ms'] . ' ms' : '—' ?></dd>
            </dl>
            <p class="small text-muted mb-0"><?= htmlspecialchars((string) ($githubDiag['detail'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    <!-- 4. Runtime PHP -->
    <div class="col-lg-6">
        <div class="symo-card shadow-sm border-0 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--symo-primary-brand);">
                    <i class="bi bi-filetype-php me-2"></i>Runtime PHP
                </h5>
                <span class="badge border rounded-pill px-2 py-1 <?= $diagBadge((string) ($phpDiag['status'] ?? 'warning')) ?>">
                    <?= htmlspecialchars((string) ($phpDiag['label'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <dl class="row small mb-3">
                <dt class="col-sm-5 text-muted">Versão / SAPI</dt>
                <dd class="col-sm-7 mb-1 tabular-nums"><?= htmlspecialchars((string) ($phpDiag['version'] ?? '—'), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) ($phpDiag['sapi'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>)</dd>
                <dt class="col-sm-5 text-muted">Timezone Ativo</dt>
                <dd class="col-sm-7 mb-1"><?= htmlspecialchars((string) ($phpDiag['timezone'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-5 text-muted">Memória / Tempo Máx.</dt>
                <dd class="col-sm-7 mb-1 tabular-nums"><?= htmlspecialchars((string) ($phpDiag['memory_limit'] ?? '—'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) ($phpDiag['max_execution_time'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt class="col-sm-5 text-muted">Limite de Upload / POST</dt>
                <dd class="col-sm-7 mb-1 tabular-nums"><?= htmlspecialchars((string) ($phpDiag['upload_max_size'] ?? '—'), ENT_QUOTES, 'UTF-8') ?> / <?= htmlspecialchars((string) ($phpDiag['post_max_size'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>
            <div class="d-flex flex-wrap gap-1">
                <?php foreach (($phpDiag['extensions'] ?? []) as $ext => $loaded): ?>
                    <span class="badge border <?= $loaded ? 'bg-success-subtle text-success border-success-subtle' : 'bg-danger-subtle text-danger border-danger-subtle' ?>">
                        <i class="bi <?= $loaded ? 'bi-check2' : 'bi-x-lg' ?> me-1"></i><?= htmlspecialchars((string) $ext, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endforeach; ?>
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
function confirmarAtualizacaoSistema(formulario) {
    const sha = (formulario.querySelector('[name="target_sha"]')?.value || '').slice(0, 7);
    return window.confirm(
        'Autorizar atualização do sistema para o commit ' + sha + '?\n\n' +
        'O pipeline ativará o Modo Atualização (503 para usuários comuns), aplicará as migrations pendentes no Neon e só publicará na Vercel se todas tiverem sucesso.'
    );
}

function confirmarAcaoBanco(formulario) {
    const acao = formulario.querySelector('[name="database_action"]').value;
    const mensagens = {
        status: 'Deseja consultar o status das migrations no GitHub Actions?',
        migrate: 'Deseja executar as migrations pendentes no banco de produção?',
        seed: 'Deseja executar o seed no banco de produção?',
        seed_demo: 'Deseja executar o seed de demonstração (dev)?'
    };
    return window.confirm(mensagens[acao] || 'Deseja enviar esta operação ao GitHub Actions?');
}

document.addEventListener('DOMContentLoaded', () => {
    const painel = document.getElementById('github-action-status');
    if (!painel) return;

    const textoSeguro = (valor) => document.createTextNode(String(valor ?? ''));

    const atualizar = () => fetch(painel.dataset.statusUrl, { credentials: 'same-origin' })
        .then((resposta) => resposta.ok ? resposta.json() : null)
        .then((dados) => {
            if (!dados || !dados.run) return;
            const run = dados.run;
            const badge = document.getElementById('github-run-badge');
            const detalhes = document.getElementById('github-run-details');
            const jobs = document.getElementById('github-job-list');
            badge.textContent = run.status === 'completed' ? (run.conclusion || 'completed') : run.status;
            badge.className = 'badge ' + (run.status === 'completed' && run.conclusion === 'success' ? 'bg-success' : run.status === 'completed' ? 'bg-danger' : 'bg-warning text-dark');
            detalhes.replaceChildren(textoSeguro('Operação: '));
            const titulo = document.createElement('span');
            titulo.className = 'fw-semibold';
            titulo.appendChild(textoSeguro(run.display_title || 'Workflow manual'));
            detalhes.appendChild(titulo);
            if (run.html_url) {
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
                    botao.dataset.logUrl = painel.dataset.statusUrl.replace('/status', '/logs/' + Number(job.id));
                    botao.appendChild(textoSeguro('Ver log'));
                    linha.appendChild(botao);
                    botao.addEventListener('click', () => window.carregarLogGitHub(botao));
                }
                return linha;
            }));
        })
        .catch(() => undefined);

    atualizar();
    window.setInterval(atualizar, 10000);
});

document.addEventListener('DOMContentLoaded', () => {
    const modalElement = document.getElementById('githubLogModal');
    const feedback = document.getElementById('github-log-feedback');
    const content = document.getElementById('github-log-content');
    if (!modalElement || !feedback || !content || typeof bootstrap === 'undefined') return;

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

    document.querySelectorAll('.js-github-log').forEach((botao) => {
        botao.addEventListener('click', () => window.carregarLogGitHub(botao));
    });
});
</script>
