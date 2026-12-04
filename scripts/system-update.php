<?php
declare(strict_types=1);

/**
 * Symo — CLI Auxiliar do Pipeline de Atualização Segura (Fase 22)
 *
 * Executado exclusivamente via CLI (GitHub Actions / terminal) para:
 *  - Ativar/desativar o Modo Atualização na tabela configuracoes
 *  - Atualizar o status e metadados da tabela atualizacoes_sistema
 *  - Listar migrations já aplicadas para cálculo de delta do lote
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die("Este script só pode ser executado via linha de comando (CLI).\n");
}

define('APP_RUNNING', true);
define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/config/database.php';

$options = getopt('', [
    'action:',
    'update-id::',
    'target-sha::',
    'run-id::',
    'applied-migrations::',
    'keep-maintenance::',
    'message::',
]);

$action = trim((string) ($options['action'] ?? ''));
$updateId = isset($options['update-id']) ? (int) $options['update-id'] : 0;
$targetSha = trim((string) ($options['target-sha'] ?? ''));
$runId = isset($options['run-id']) && (string) $options['run-id'] !== '' ? (int) $options['run-id'] : null;
$appliedRaw = trim((string) ($options['applied-migrations'] ?? ''));
$keepMaintenance = in_array(strtolower(trim((string) ($options['keep-maintenance'] ?? '0'))), ['1', 'true', 'yes'], true);
$message = trim((string) ($options['message'] ?? ''));

try {
    $pdo = Database::getConnection();
} catch (Throwable $e) {
    fwrite(STDERR, "[ERRO] Falha ao conectar ao banco: " . $e->getMessage() . "\n");
    exit(1);
}

$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

/**
 * Grava ou atualiza uma chave na tabela configuracoes.
 */
$upsertSetting = static function (PDO $pdo, string $driver, string $chave, string $valor, string $tipo, string $descricao): void {
    $check = $pdo->prepare("SELECT id FROM configuracoes WHERE chave = :chave LIMIT 1");
    $check->execute([':chave' => $chave]);
    $exists = $check->fetchColumn() !== false;

    if ($exists) {
        $stmt = $pdo->prepare("UPDATE configuracoes SET valor = :valor, tipo = :tipo, atualizado_em = CURRENT_TIMESTAMP WHERE chave = :chave");
        $stmt->execute([':valor' => $valor, ':tipo' => $tipo, ':chave' => $chave]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO configuracoes (chave, valor, tipo, descricao) VALUES (:chave, :valor, :tipo, :descricao)");
        $stmt->execute([
            ':chave'     => $chave,
            ':valor'     => $valor,
            ':tipo'      => $tipo,
            ':descricao' => $descricao,
        ]);
    }
};

$updatesTableExists = static function (PDO $pdo, string $driver): bool {
    try {
        if ($driver === 'pgsql') {
            $stmt = $pdo->prepare("SELECT to_regclass('public.atualizacoes_sistema')");
            $stmt->execute();
            $res = $stmt->fetchColumn();
            return $res !== null && $res !== false;
        }
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'atualizacoes_sistema'");
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    } catch (Throwable $e) {
        return false;
    }
};

$setMaintenance = static function (bool $active, string $sha, int $id, ?string $expiresAt) use ($pdo, $driver, $upsertSetting): void {
    $upsertSetting($pdo, $driver, 'sistema_modo_atualizacao', $active ? '1' : '0', 'boolean', 'Flag de Modo Atualização do sistema');
    $upsertSetting($pdo, $driver, 'sistema_atualizacao_sha_alvo', $active ? $sha : '', 'string', 'SHA alvo do Modo Atualização');
    $upsertSetting($pdo, $driver, 'sistema_atualizacao_id', $active && $id > 0 ? (string) $id : '', 'string', 'ID da atualização em andamento');
    $upsertSetting($pdo, $driver, 'sistema_atualizacao_expira_em', $active && $expiresAt !== null ? $expiresAt : '', 'string', 'Expiração de segurança do Modo Atualização');
};

switch ($action) {
    case 'snapshot-migrations':
        try {
            $stmt = $pdo->query("SELECT migracao FROM migracoes ORDER BY migracao ASC");
            if ($stmt !== false) {
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $mig) {
                    echo (string) $mig . "\n";
                }
            }
        } catch (Throwable $e) {
            // Tabela migracoes ainda não existe
        }
        exit(0);

    case 'start':
        $setMaintenance(true, $targetSha, $updateId, null);
        echo "[OK] Modo Atualização ativado (permanece ativo até o novo SHA entrar no ar ou desativação manual pelo dev).\n";

        if ($updateId > 0 && $updatesTableExists($pdo, $driver)) {
            $stmt = $pdo->prepare(
                "UPDATE atualizacoes_sistema
                 SET status = 'migrando', github_run_id = :run_id, atualizado_em = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $stmt->bindValue(':run_id', $runId, $runId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':id', $updateId, PDO::PARAM_INT);
            $stmt->execute();
            echo "[OK] Atualização #{$updateId} marcada como 'migrando'.\n";
        }
        exit(0);

    case 'mark-deploying':
        $appliedList = $appliedRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $appliedRaw)), static fn(string $v): bool => $v !== ''))
            : [];

        if ($updateId > 0 && $updatesTableExists($pdo, $driver)) {
            $json = json_encode($appliedList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $stmt = $pdo->prepare(
                "UPDATE atualizacoes_sistema
                 SET status = 'implantando', migrations_json = :migrations_json, atualizado_em = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $stmt->bindValue(':migrations_json', $json !== false ? $json : '[]', PDO::PARAM_STR);
            $stmt->bindValue(':id', $updateId, PDO::PARAM_INT);
            $stmt->execute();
            echo "[OK] Atualização #{$updateId} marcada como 'implantando' (" . count($appliedList) . " migration(s) aplicada(s)).\n";
        }
        exit(0);

    case 'fail':
        if ($keepMaintenance) {
            echo "[!] Modo Atualização MANTIDO ATIVO porque migrations já foram aplicadas neste lote. Desative manualmente em /sistema após corrigir o deploy.\n";
        } else {
            $setMaintenance(false, '', 0, null);
            echo "[OK] Modo Atualização desativado após falha (nenhuma migration aplicada).\n";
        }

        if ($updateId > 0 && $updatesTableExists($pdo, $driver)) {
            $errMsg = $message !== '' ? mb_substr($message, 0, 500) : 'Falha durante o pipeline de atualização.';
            $stmt = $pdo->prepare(
                "UPDATE atualizacoes_sistema
                 SET status = 'falhou', mensagem_erro = :msg, concluido_em = CURRENT_TIMESTAMP, atualizado_em = CURRENT_TIMESTAMP
                 WHERE id = :id"
            );
            $stmt->bindValue(':msg', $errMsg, PDO::PARAM_STR);
            $stmt->bindValue(':id', $updateId, PDO::PARAM_INT);
            $stmt->execute();
            echo "[OK] Atualização #{$updateId} marcada como 'falhou'.\n";
        }
        exit(0);

    default:
        fwrite(STDERR, "[ERRO] Ação inválida: '{$action}'. Use snapshot-migrations, start, mark-deploying ou fail.\n");
        exit(1);
}
