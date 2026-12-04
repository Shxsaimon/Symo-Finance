<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Guardião de Contingência e Modo Atualização (SystemGatekeeperHelper)
 *
 * Executado no bootstrap (index.php) após a inicialização de sessão e autoload:
 *  1. Desativa automaticamente o Modo Atualização quando o código novo (SHA alvo)
 *     entra no ar na Vercel, marcando a atualização como 'concluida'.
 *  2. Verifica se o Modo Atualização está ativo ou se existem migrations no código
 *     ainda não aplicadas ao banco de dados.
 *  3. Redireciona usuários comuns para a tela amigável HTTP 503, mantendo acesso
 *     liberado para o perfil 'dev' e rotas essenciais de autenticação/saúde.
 */
class SystemGatekeeperHelper
{
    /**
     * Rotas exatas que nunca são bloqueadas pelo gatekeeper.
     */
    private const EXEMPT_EXACT_PATHS = [
        '/login',
        '/logout',
        '/esqueci-senha',
        '/redefinir-senha',
        '/auth/google',
        '/auth/google/callback',
        '/api/health',
    ];

    /**
     * Prefixos de rotas liberados para contingência.
     */
    private const EXEMPT_PREFIXES = [
        '/sistema',
    ];

    public static function check(): void
    {
        $uri = Router::getCurrentUri();
        $isExemptRoute = self::isExempt($uri);

        $maintenanceActive = false;
        $hasPendingMigrations = false;

        try {
            $pdo = Database::getConnection();
            $currentSha = SystemUpdate::getCurrentCommitSha();

            // 1. Verifica Modo Atualização
            $maintenance = self::readMaintenanceState($pdo);
            if ($maintenance['ativo']) {
                // Se o código em execução já é o SHA alvo, conclui automaticamente a atualização
                if ($currentSha !== null && $maintenance['sha_alvo'] !== null && strcasecmp($currentSha, $maintenance['sha_alvo']) === 0) {
                    self::completeUpdateAndDisableMaintenance($pdo, $maintenance['update_id']);
                    $maintenanceActive = false;
                } else {
                    $maintenanceActive = true;
                }
            }

            // 2. Verifica descompasso de migrations (código à frente do banco)
            if (!$maintenanceActive && !$isExemptRoute) {
                $hasPendingMigrations = self::hasPendingMigrations($pdo);
            }
        } catch (Throwable $e) {
            // Não impede o fluxo normal caso o banco não esteja acessível aqui;
            // o tratador global de exceções ou /api/health cuidará do erro.
            return;
        }

        if (!$maintenanceActive && !$hasPendingMigrations) {
            return;
        }

        // Perfil dev e rotas essenciais continuam com acesso liberado
        if ($isExemptRoute || AuthHelper::isDev()) {
            return;
        }

        self::renderMaintenance503();
    }

    private static function isExempt(string $uri): bool
    {
        if (in_array($uri, self::EXEMPT_EXACT_PATHS, true)) {
            return true;
        }
        foreach (self::EXEMPT_PREFIXES as $prefix) {
            if ($uri === $prefix || str_starts_with($uri, $prefix . '/')) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array{ativo: bool, sha_alvo: ?string, update_id: ?int}
     */
    private static function readMaintenanceState(PDO $pdo): array
    {
        $stmt = $pdo->prepare(
            "SELECT chave, valor FROM configuracoes
             WHERE chave IN (
                'sistema_modo_atualizacao',
                'sistema_atualizacao_sha_alvo',
                'sistema_atualizacao_id',
                'sistema_atualizacao_expira_em'
             )"
        );
        $stmt->execute();

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(string) $row['chave']] = $row['valor'];
        }

        $rawActive = $map['sistema_modo_atualizacao'] ?? '0';
        $active = ($rawActive === '1' || strtolower((string) $rawActive) === 'true');

        if ($active && !empty($map['sistema_atualizacao_expira_em'])) {
            $expTs = strtotime((string) $map['sistema_atualizacao_expira_em']);
            if ($expTs !== false && $expTs <= time()) {
                // Expiração de segurança atingida: não mantém o site travado indefinidamente
                $active = false;
            }
        }

        return [
            'ativo'     => $active,
            'sha_alvo'  => !empty($map['sistema_atualizacao_sha_alvo']) ? (string) $map['sistema_atualizacao_sha_alvo'] : null,
            'update_id' => !empty($map['sistema_atualizacao_id']) ? (int) $map['sistema_atualizacao_id'] : null,
        ];
    }

    private static function completeUpdateAndDisableMaintenance(PDO $pdo, ?int $updateId): void
    {
        try {
            $clearKeys = [
                'sistema_modo_atualizacao'      => '0',
                'sistema_atualizacao_sha_alvo'  => '',
                'sistema_atualizacao_id'        => '',
                'sistema_atualizacao_expira_em' => '',
            ];
            $stmt = $pdo->prepare("UPDATE configuracoes SET valor = :valor, atualizado_em = CURRENT_TIMESTAMP WHERE chave = :chave");
            foreach ($clearKeys as $key => $val) {
                $stmt->execute([':valor' => $val, ':chave' => $key]);
            }

            if ($updateId !== null && $updateId > 0) {
                $upd = $pdo->prepare(
                    "UPDATE atualizacoes_sistema
                     SET status = 'concluida', concluido_em = CURRENT_TIMESTAMP, atualizado_em = CURRENT_TIMESTAMP
                     WHERE id = :id AND status IN ('solicitada', 'migrando', 'implantando')"
                );
                $upd->bindValue(':id', $updateId, PDO::PARAM_INT);
                $upd->execute();
            }
        } catch (Throwable $e) {
            error_log('Falha ao concluir automaticamente o Modo Atualização: ' . $e->getMessage());
        }
    }

    /**
     * Compara os arquivos de migration presentes no código com a tabela migracoes.
     */
    private static function hasPendingMigrations(PDO $pdo): bool
    {
        $migrationsDir = APP_ROOT . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
        $files = glob($migrationsDir . DIRECTORY_SEPARATOR . '*.php');
        if ($files === false || empty($files)) {
            return false;
        }

        $codeCount = count($files);
        $countStmt = $pdo->query('SELECT COUNT(*) FROM migracoes');
        if ($countStmt === false) {
            return false;
        }

        $dbCount = (int) $countStmt->fetchColumn();
        if ($dbCount < $codeCount) {
            return true;
        }

        // Verificação rápida da última migration do código (maior prefixo numérico)
        sort($files);
        $latestCodeMigration = basename((string) end($files), '.php');
        $checkStmt = $pdo->prepare('SELECT 1 FROM migracoes WHERE migracao = :migracao LIMIT 1');
        $checkStmt->execute([':migracao' => $latestCodeMigration]);

        return $checkStmt->fetchColumn() === false;
    }

    private static function renderMaintenance503(): void
    {
        http_response_code(503);
        header('Retry-After: 30');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $view503 = APP_ROOT . '/app/Views/errors/503.php';
        if (file_exists($view503)) {
            require $view503;
        } else {
            echo '<h1>503 — O Symo está sendo atualizado</h1>';
            echo '<p>Voltamos em alguns instantes.</p>';
        }
        exit;
    }
}
