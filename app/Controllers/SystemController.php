<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Controlador de Gestão do Sistema (SystemController)
 *
 * Módulo exclusivo do perfil técnico 'dev' (Fase 22).
 * Centraliza atualizações, migrations, histórico consolidado de releases e diagnóstico do ambiente.
 */
class SystemController extends Controller
{
    private Setting $settingModel;
    private SystemUpdate $systemUpdateModel;

    public function __construct()
    {
        $this->settingModel = new Setting();
        $this->systemUpdateModel = new SystemUpdate();
    }

    /**
     * Exibe o painel de Gestão do Sistema (/sistema).
     * Carrega apenas os dados locais necessários para a aba ativa; consultas
     * externas (GitHub API e Diagnóstico ativo) são carregadas de forma
     * assíncrona via AJAX para manter a abertura e a troca de abas instantâneas.
     */
    public function index(): void
    {
        AuthHelper::requireDev();

        $activeTab = (string) ($_GET['tab'] ?? 'atualizacoes');
        if (!in_array($activeTab, ['atualizacoes', 'historico', 'diagnostico'], true)) {
            $activeTab = 'atualizacoes';
        }

        $currentVersion = SystemUpdate::getCurrentVersion();
        $currentSha = SystemUpdate::getCurrentCommitSha();
        $maintenanceState = $this->systemUpdateModel->getMaintenanceState();

        // Carrega migrations apenas quando necessário (aba Atualizações e badge da aba)
        $migrationsStatus = $this->settingModel->checkMigrationsStatus();
        $pendingMigrationsCount = count(array_filter($migrationsStatus, static fn(array $m): bool => !$m['executada']));

        $historyTableReady = false;
        $updateHistory = [];
        if ($activeTab === 'atualizacoes') {
            $historyTableReady = $this->systemUpdateModel->tableExists();
        } elseif ($activeTab === 'historico') {
            $historyTableReady = $this->systemUpdateModel->tableExists();
            $updateHistory = $historyTableReady ? $this->systemUpdateModel->listRecent(30) : [];
        }

        $this->render('system/index', [
            'title'                  => 'Sistema — Symo',
            'activeTab'              => $activeTab,
            'currentVersion'         => $currentVersion,
            'currentSha'             => $currentSha,
            'migrationsStatus'       => $activeTab === 'atualizacoes' ? $migrationsStatus : [],
            'pendingMigrationsCount' => $pendingMigrationsCount,
            'historyTableReady'      => $historyTableReady,
            'updateHistory'          => $updateHistory,
            'maintenanceState'       => $maintenanceState,
        ], 'layouts/main');
    }

    /**
     * Retorna em JSON o comparativo de commits pendentes e migrations da branch main.
     */
    public function pendingUpdatesJson(): void
    {
        AuthHelper::requireDev();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');

        $currentSha = SystemUpdate::getCurrentCommitSha();
        $migrationsStatus = $this->settingModel->checkMigrationsStatus();
        $executedMigrations = array_values(array_map(
            static fn(array $m): string => (string) $m['versao'],
            array_filter($migrationsStatus, static fn(array $m): bool => !empty($m['executada']))
        ));
        $localPendingCount = count(array_filter($migrationsStatus, static fn(array $m): bool => !$m['executada']));

        $pending = GitHubActionsHelper::getPendingUpdates($currentSha, $executedMigrations);
        if (!empty($pending['commits']) && is_array($pending['commits'])) {
            foreach ($pending['commits'] as &$commit) {
                $rawDate = (string) ($commit['date'] ?? '');
                $commit['date_formatted'] = $rawDate !== '' && strtotime($rawDate) !== false
                    ? FormatHelper::datetime(date('Y-m-d H:i:s', strtotime($rawDate)))
                    : '—';
            }
            unset($commit);
        }

        $pending['local_pending_migrations'] = $localPendingCount;
        $pending['history_table_ready'] = $this->systemUpdateModel->tableExists();
        $pending['current_sha'] = $currentSha;

        echo json_encode(['success' => true, 'data' => $pending], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Executa os testes ativos de Diagnóstico e Ambiente e retorna em JSON.
     */
    public function diagnosticsJson(): void
    {
        AuthHelper::requireDev();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');

        $diagnostics = SystemDiagnosticsHelper::runAll();
        $diagnostics['checked_at_formatted'] = FormatHelper::datetime((string) $diagnostics['checked_at']);

        echo json_encode(['success' => true, 'data' => $diagnostics], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Dispara operação de banco de dados via GitHub Actions (migrado de SettingsController).
     */
    public function runMigrations(): void
    {
        AuthHelper::requireDev();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/sistema');
        }

        if (!CsrfHelper::validateToken($_POST['csrf_token'] ?? null)) {
            FlashHelper::set('error', 'Token de segurança expirado.');
            $this->redirect('/sistema');
        }

        $action = (string) ($_POST['database_action'] ?? 'status');
        $result = GitHubActionsHelper::dispatch($action);
        if ($result['success']) {
            FlashHelper::set('success', $result['message']);
        } else {
            FlashHelper::set('error', $result['message']);
        }

        $this->redirect('/sistema');
    }

    /**
     * Autoriza e dispara o pipeline seguro de atualização (system-update.yml).
     */
    public function authorizeUpdate(): void
    {
        AuthHelper::requireDev();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/sistema');
        }

        if (!CsrfHelper::validateToken($_POST['csrf_token'] ?? null)) {
            FlashHelper::set('error', 'Token de segurança expirado.');
            $this->redirect('/sistema');
        }

        if (!$this->systemUpdateModel->tableExists()) {
            FlashHelper::set('error', 'Aplique a Migration 025 antes de usar o fluxo unificado de atualização.');
            $this->redirect('/sistema');
        }

        $targetSha = trim((string) ($_POST['target_sha'] ?? ''));
        if (!preg_match('/^[0-9a-f]{7,40}$/i', $targetSha)) {
            FlashHelper::set('error', 'Commit alvo inválido para atualização.');
            $this->redirect('/sistema');
        }

        $currentVersion = SystemUpdate::getCurrentVersion();
        $currentSha = SystemUpdate::getCurrentCommitSha();
        $migrationsStatus = $this->settingModel->checkMigrationsStatus();
        $executedMigrations = array_values(array_map(
            static fn(array $m): string => (string) $m['versao'],
            array_filter($migrationsStatus, static fn(array $m): bool => !empty($m['executada']))
        ));

        $pending = GitHubActionsHelper::getPendingUpdates($currentSha, $executedMigrations);
        if (!empty($pending['error']) || empty($pending['latest_sha'])) {
            FlashHelper::set('error', (string) ($pending['error'] ?? 'Não foi possível validar o estado da branch main no GitHub.'));
            $this->redirect('/sistema');
        }

        if (strcasecmp((string) $pending['latest_sha'], $targetSha) !== 0) {
            FlashHelper::set('warning', 'A branch main recebeu novos commits desde que você abriu a tela. Revise a lista atualizada antes de autorizar.');
            $this->redirect('/sistema');
        }

        $updateId = $this->systemUpdateModel->createRequest([
            'versao_anterior' => $currentVersion,
            'versao_alvo'     => (string) ($pending['target_version'] ?: $currentVersion),
            'sha_anterior'    => $currentSha,
            'sha_alvo'        => $targetSha,
            'commits'         => $pending['commits'] ?? [],
            'migrations'      => $pending['pending_migrations'] ?? [],
            'autorizado_por'  => (int) AuthHelper::id(),
        ]);

        $dispatch = GitHubActionsHelper::dispatchSystemUpdate($targetSha, $updateId);
        if (!$dispatch['success']) {
            $this->systemUpdateModel->updateStatus($updateId, 'falhou', [
                'mensagem_erro' => $dispatch['message'],
                'concluir'      => true,
            ]);
            FlashHelper::set('error', $dispatch['message']);
            $this->redirect('/sistema');
        }

        FlashHelper::set('success', 'Atualização #' . $updateId . ' autorizada! O GitHub Actions iniciará as migrations e, após sucesso, o deploy na Vercel.');
        $this->redirect('/sistema');
    }

    /**
     * Retorna o status da última execução do workflow do GitHub Actions em JSON.
     */
    public function githubActionStatus(): void
    {
        AuthHelper::requireDev();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');

        $workflowParam = (string) ($_GET['workflow'] ?? 'update');
        $updateWorkflow = trim((string) (getenv('GITHUB_SYSTEM_UPDATE_WORKFLOW') ?: 'system-update.yml'));
        $result = $workflowParam === 'migrations'
            ? GitHubActionsHelper::latestRun()
            : GitHubActionsHelper::latestRun(null, $updateWorkflow);

        if ($workflowParam !== 'migrations' && empty($result['run'])) {
            $result = GitHubActionsHelper::latestRun();
        }

        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Retorna o log de um job do GitHub Actions em JSON.
     */
    public function githubActionLog(int|string $id): void
    {
        AuthHelper::requireDev();
        $log = GitHubActionsHelper::jobLog((int) $id);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');

        if ($log === null) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'O log ainda não está disponível ou não pôde ser baixado do GitHub.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'success' => true,
            'log'     => $log,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Desativa manualmente o Modo Atualização (contingência exclusiva do dev).
     */
    public function disableMaintenance(): void
    {
        AuthHelper::requireDev();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/sistema');
        }

        if (!CsrfHelper::validateToken($_POST['csrf_token'] ?? null)) {
            FlashHelper::set('error', 'Token de segurança expirado.');
            $this->redirect('/sistema');
        }

        $this->systemUpdateModel->disableMaintenanceMode((int) AuthHelper::id());
        FlashHelper::set('success', 'Modo Atualização desativado manualmente.');
        $this->redirect('/sistema');
    }
}
