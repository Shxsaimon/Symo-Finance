<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Model de Atualizações do Sistema (SystemUpdate)
 *
 * Gerencia o histórico consolidado de releases/atualizações e o estado do
 * Modo Atualização (flag de manutenção controlada pelo pipeline da Fase 22).
 */
class SystemUpdate extends Model
{
    protected string $tabela = 'atualizacoes_sistema';

    private const VALID_STATUSES = ['solicitada', 'migrando', 'implantando', 'concluida', 'falhou'];

    public const KEY_MAINTENANCE_ACTIVE = 'sistema_modo_atualizacao';
    public const KEY_MAINTENANCE_SHA    = 'sistema_atualizacao_sha_alvo';
    public const KEY_MAINTENANCE_ID     = 'sistema_atualizacao_id';
    public const KEY_MAINTENANCE_EXPIRES = 'sistema_atualizacao_expira_em';

    /**
     * Verifica se a tabela atualizacoes_sistema já existe no banco.
     */
    public function tableExists(): bool
    {
        try {
            $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'pgsql') {
                $stmt = $this->db->prepare("SELECT to_regclass('public.atualizacoes_sistema')");
                $stmt->execute();
                $regclass = $stmt->fetchColumn();
                return $regclass !== null && $regclass !== false;
            }

            $stmt = $this->db->prepare("SHOW TABLES LIKE 'atualizacoes_sistema'");
            $stmt->execute();
            return $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Lista o histórico consolidado de atualizações do sistema.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listRecent(int $limit = 30): array
    {
        if (!$this->tableExists()) {
            return [];
        }

        $limit = max(1, min(100, $limit));
        $sql = "SELECT a.*, u.nome AS autor_nome, u.email AS autor_email
                FROM {$this->tabela} a
                LEFT JOIN usuarios u ON u.id = a.autorizado_por
                ORDER BY a.criado_em DESC, a.id DESC
                LIMIT :limite";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['commits'] = $this->decodeJsonList($row['commits_json'] ?? null);
            $row['migrations'] = $this->decodeJsonList($row['migrations_json'] ?? null);
        }
        unset($row);

        return $rows;
    }

    /**
     * Busca uma atualização pelo ID.
     */
    public function findById(int $id): ?array
    {
        if (!$this->tableExists() || $id <= 0) {
            return null;
        }

        $sql = "SELECT a.*, u.nome AS autor_nome, u.email AS autor_email
                FROM {$this->tabela} a
                LEFT JOIN usuarios u ON u.id = a.autorizado_por
                WHERE a.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $row['commits'] = $this->decodeJsonList($row['commits_json'] ?? null);
        $row['migrations'] = $this->decodeJsonList($row['migrations_json'] ?? null);

        return $row;
    }

    /**
     * Retorna a atualização em andamento mais recente, se houver.
     */
    public function findActive(): ?array
    {
        if (!$this->tableExists()) {
            return null;
        }

        $sql = "SELECT * FROM {$this->tabela}
                WHERE status IN ('solicitada', 'migrando', 'implantando')
                ORDER BY id DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Registra uma nova solicitação de atualização autorizada pelo dev.
     *
     * @param array{
     *   versao_anterior?: ?string,
     *   versao_alvo: string,
     *   sha_anterior?: ?string,
     *   sha_alvo: string,
     *   commits?: array<int, mixed>,
     *   migrations?: array<int, string>,
     *   autorizado_por: int
     * } $data
     */
    public function createRequest(array $data): int
    {
        $commitsJson = isset($data['commits'])
            ? json_encode($data['commits'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;
        $migrationsJson = isset($data['migrations'])
            ? json_encode($data['migrations'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        $sql = "INSERT INTO {$this->tabela}
                (versao_anterior, versao_alvo, sha_anterior, sha_alvo, status, commits_json, migrations_json, autorizado_por)
                VALUES
                (:versao_anterior, :versao_alvo, :sha_anterior, :sha_alvo, 'solicitada', :commits_json, :migrations_json, :autorizado_por)";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':versao_anterior', $data['versao_anterior'] ?? null, $data['versao_anterior'] !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':versao_alvo', $data['versao_alvo'], PDO::PARAM_STR);
        $stmt->bindValue(':sha_anterior', $data['sha_anterior'] ?? null, ($data['sha_anterior'] ?? null) !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':sha_alvo', $data['sha_alvo'], PDO::PARAM_STR);
        $stmt->bindValue(':commits_json', $commitsJson !== false ? $commitsJson : null, $commitsJson !== false && $commitsJson !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':migrations_json', $migrationsJson !== false ? $migrationsJson : null, $migrationsJson !== false && $migrationsJson !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':autorizado_por', $data['autorizado_por'], PDO::PARAM_INT);
        $stmt->execute();

        $id = (int) $this->db->lastInsertId();

        $this->logAudit('INSERT', $id, null, [
            'versao_anterior' => $data['versao_anterior'] ?? null,
            'versao_alvo'     => $data['versao_alvo'],
            'sha_alvo'        => $data['sha_alvo'],
            'status'          => 'solicitada',
        ], $data['autorizado_por']);

        return $id;
    }

    /**
     * Atualiza o status e metadados de uma atualização.
     *
     * @param array{github_run_id?: ?int, migrations?: array<int, string>, mensagem_erro?: ?string, concluir?: bool} $extra
     */
    public function updateStatus(int $id, string $status, array $extra = []): bool
    {
        if (!in_array($status, self::VALID_STATUSES, true) || $id <= 0) {
            return false;
        }

        $sets = ['status = :status', 'atualizado_em = CURRENT_TIMESTAMP'];
        $params = [':status' => $status, ':id' => $id];

        if (array_key_exists('github_run_id', $extra)) {
            $sets[] = 'github_run_id = :github_run_id';
            $params[':github_run_id'] = $extra['github_run_id'];
        }

        if (array_key_exists('migrations', $extra)) {
            $encoded = json_encode($extra['migrations'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $sets[] = 'migrations_json = :migrations_json';
            $params[':migrations_json'] = $encoded !== false ? $encoded : null;
        }

        if (array_key_exists('mensagem_erro', $extra)) {
            $sets[] = 'mensagem_erro = :mensagem_erro';
            $params[':mensagem_erro'] = $extra['mensagem_erro'];
        }

        if (!empty($extra['concluir']) || in_array($status, ['concluida', 'falhou'], true)) {
            $sets[] = 'concluido_em = CURRENT_TIMESTAMP';
        }

        $sql = "UPDATE {$this->tabela} SET " . implode(', ', $sets) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            if ($value === null) {
                $stmt->bindValue($key, null, PDO::PARAM_NULL);
            } elseif (is_int($value)) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, (string) $value, PDO::PARAM_STR);
            }
        }

        return $stmt->execute();
    }

    /**
     * Lê o estado atual do Modo Atualização armazenado na tabela configuracoes.
     *
     * @return array{ativo: bool, sha_alvo: ?string, update_id: ?int, expira_em: ?string, expirado: bool}
     */
    public function getMaintenanceState(): array
    {
        $state = [
            'ativo'     => false,
            'sha_alvo'  => null,
            'update_id' => null,
            'expira_em' => null,
            'expirado'  => false,
        ];

        try {
            $sql = "SELECT chave, valor FROM configuracoes
                    WHERE chave IN (:k1, :k2, :k3, :k4)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':k1' => self::KEY_MAINTENANCE_ACTIVE,
                ':k2' => self::KEY_MAINTENANCE_SHA,
                ':k3' => self::KEY_MAINTENANCE_ID,
                ':k4' => self::KEY_MAINTENANCE_EXPIRES,
            ]);

            $map = [];
            foreach ($stmt->fetchAll() as $row) {
                $map[(string) $row['chave']] = $row['valor'];
            }

            $rawActive = $map[self::KEY_MAINTENANCE_ACTIVE] ?? '0';
            $isActive = ($rawActive === '1' || strtolower((string) $rawActive) === 'true');
            $expiresAt = !empty($map[self::KEY_MAINTENANCE_EXPIRES]) ? (string) $map[self::KEY_MAINTENANCE_EXPIRES] : null;
            $isExpired = false;

            if ($isActive && $expiresAt !== null) {
                $expiresTs = strtotime($expiresAt);
                if ($expiresTs !== false && $expiresTs <= time()) {
                    $isExpired = true;
                    $isActive = false;
                }
            }

            $state['ativo']     = $isActive;
            $state['sha_alvo']  = !empty($map[self::KEY_MAINTENANCE_SHA]) ? (string) $map[self::KEY_MAINTENANCE_SHA] : null;
            $state['update_id'] = !empty($map[self::KEY_MAINTENANCE_ID]) ? (int) $map[self::KEY_MAINTENANCE_ID] : null;
            $state['expira_em'] = $expiresAt;
            $state['expirado']  = $isExpired;
        } catch (Throwable $e) {
            return $state;
        }

        return $state;
    }

    /**
     * Desativa manualmente o Modo Atualização (contingência do dev).
     */
    public function disableMaintenanceMode(int $userId): bool
    {
        $settingModel = new Setting();
        $ok = true;
        $ok = $settingModel->set(self::KEY_MAINTENANCE_ACTIVE, '0', 'boolean', 'Flag de Modo Atualização do sistema', $userId) && $ok;
        $ok = $settingModel->set(self::KEY_MAINTENANCE_SHA, '', 'string', 'SHA alvo do Modo Atualização', $userId) && $ok;
        $ok = $settingModel->set(self::KEY_MAINTENANCE_ID, '', 'string', 'ID da atualização em andamento', $userId) && $ok;
        $ok = $settingModel->set(self::KEY_MAINTENANCE_EXPIRES, '', 'string', 'Expiração de segurança do Modo Atualização', $userId) && $ok;
        return $ok;
    }

    /**
     * Lê a versão atual do sistema a partir da primeira entrada do CHANGELOG.md.
     */
    public static function getCurrentVersion(): string
    {
        $changelogPath = APP_ROOT . DIRECTORY_SEPARATOR . 'CHANGELOG.md';
        if (!is_readable($changelogPath)) {
            return 'indefinida';
        }

        $handle = @fopen($changelogPath, 'r');
        if ($handle === false) {
            return 'indefinida';
        }

        $version = 'indefinida';
        $linesRead = 0;
        while (($line = fgets($handle)) !== false && $linesRead < 120) {
            $linesRead++;
            if (preg_match('/^##\s+\[(\d+\.\d+\.\d+[^\]]*)\]/', trim($line), $matches)) {
                $version = 'v' . ltrim($matches[1], 'vV');
                break;
            }
        }
        fclose($handle);

        return $version;
    }

    /**
     * Retorna o SHA do commit em execução (Vercel ou Git local).
     */
    public static function getCurrentCommitSha(): ?string
    {
        $vercelSha = trim((string) (getenv('VERCEL_GIT_COMMIT_SHA') ?: ''));
        if ($vercelSha !== '') {
            return $vercelSha;
        }

        $headFile = APP_ROOT . DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR . 'HEAD';
        if (is_readable($headFile)) {
            $head = trim((string) @file_get_contents($headFile));
            if (str_starts_with($head, 'ref: ')) {
                $refPath = APP_ROOT . DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($head, 5));
                if (is_readable($refPath)) {
                    $refSha = trim((string) @file_get_contents($refPath));
                    if ($refSha !== '') {
                        return $refSha;
                    }
                }
            } elseif (preg_match('/^[0-9a-f]{40}$/i', $head)) {
                return $head;
            }
        }

        return null;
    }

    /**
     * @return array<int, mixed>
     */
    private function decodeJsonList(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }
}
