<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Helper de Diagnóstico e Ambiente (SystemDiagnosticsHelper)
 *
 * Executa verificações ativas de conectividade e saúde do ambiente sem expor
 * segredos, credenciais, tokens ou URLs privadas.
 */
class SystemDiagnosticsHelper
{
    /**
     * Executa todos os testes de diagnóstico e retorna os resultados estruturados.
     *
     * @return array{
     *   database: array<string, mixed>,
     *   blob: array<string, mixed>,
     *   github: array<string, mixed>,
     *   php: array<string, mixed>,
     *   checked_at: string
     * }
     */
    public static function runAll(): array
    {
        return [
            'database'   => self::checkDatabase(),
            'blob'       => self::checkBlob(),
            'github'     => self::checkGitHub(),
            'php'        => self::checkPhpRuntime(),
            'checked_at' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Testa conectividade ativa do banco (SELECT 1), latência em ms e status SSL.
     *
     * @return array<string, mixed>
     */
    private static function checkDatabase(): array
    {
        $start = microtime(true);
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query('SELECT 1');
            $ok = $stmt !== false && (int) $stmt->fetchColumn() === 1;
            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

            $serverVersion = null;
            try {
                $verStmt = $pdo->query('SELECT version()');
                if ($verStmt !== false) {
                    $rawVersion = (string) $verStmt->fetchColumn();
                    $serverVersion = mb_substr($rawVersion, 0, 80);
                }
            } catch (Throwable $e) {
                $serverVersion = null;
            }

            $sslStatus = 'Não aplicável';
            if ($driver === 'pgsql') {
                $dbUrl = (string) (getenv('DATABASE_URL') ?: '');
                $sslFromUrl = str_contains(strtolower($dbUrl), 'sslmode=require')
                    || str_contains(strtolower($dbUrl), 'sslmode=verify-full')
                    || str_contains(strtolower($dbUrl), 'sslmode=verify-ca');

                try {
                    $sslStmt = $pdo->query('SELECT ssl FROM pg_stat_ssl WHERE pid = pg_backend_pid()');
                    $sslVal = $sslStmt !== false ? $sslStmt->fetchColumn() : false;
                    if ($sslVal !== false) {
                        $sslActive = ($sslVal === true || $sslVal === 't' || $sslVal === 1 || $sslVal === '1');
                        $sslStatus = $sslActive ? 'Ativo (SSL confirmado pelo servidor)' : 'Inativo';
                    } else {
                        $sslStatus = $sslFromUrl ? 'Obrigatório na conexão (sslmode)' : 'Indeterminado';
                    }
                } catch (Throwable $e) {
                    $sslStatus = $sslFromUrl ? 'Obrigatório na conexão (sslmode)' : 'Indeterminado';
                }
            }

            return [
                'status'     => $ok ? 'ok' : 'error',
                'label'      => $ok ? 'Conectado' : 'Falha na consulta',
                'driver'     => $driver === 'pgsql' ? 'PostgreSQL (Neon)' : strtoupper($driver),
                'latency_ms' => $latencyMs,
                'ssl'        => $sslStatus,
                'version'    => $serverVersion,
                'detail'     => $ok ? 'Consulta SELECT 1 respondida com sucesso.' : 'SELECT 1 não retornou o resultado esperado.',
            ];
        } catch (Throwable $e) {
            return [
                'status'     => 'error',
                'label'      => 'Indisponível',
                'driver'     => 'Desconhecido',
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                'ssl'        => 'Indeterminado',
                'version'    => null,
                'detail'     => 'Não foi possível estabelecer conexão ativa com o banco de dados.',
            ];
        }
    }

    /**
     * Valida credenciais e conectividade autenticada do proxy Vercel Blob (api/blob.js).
     *
     * @return array<string, mixed>
     */
    private static function checkBlob(): array
    {
        $secret = trim((string) (getenv('BLOB_PROXY_SECRET') ?: ''));
        $token  = trim((string) (getenv('BLOB_READ_WRITE_TOKEN') ?: ''));
        $proxyUrl = rtrim(trim((string) (getenv('BLOB_PROXY_URL') ?: '')), '/');

        if ($proxyUrl === '' && defined('BASE_URL') && str_starts_with(BASE_URL, 'http')) {
            $proxyUrl = rtrim(BASE_URL, '/') . '/api/blob';
        } elseif ($proxyUrl !== '' && !str_ends_with($proxyUrl, '/api/blob') && !str_ends_with($proxyUrl, '/api/blob.js')) {
            $proxyUrl .= '/api/blob';
        }

        $hasSecret = $secret !== '';
        $hasTokenLocal = $token !== '';

        if (!$hasSecret || $proxyUrl === '' || !filter_var($proxyUrl, FILTER_VALIDATE_URL)) {
            return [
                'status'       => 'warning',
                'label'        => 'Configuração incompleta',
                'latency_ms'   => null,
                'proxy_secret' => $hasSecret,
                'blob_token'   => $hasTokenLocal,
                'detail'       => !$hasSecret
                    ? 'BLOB_PROXY_SECRET não configurado no ambiente.'
                    : 'URL do proxy do Vercel Blob não definida (BLOB_PROXY_URL).',
            ];
        }

        $start = microtime(true);
        $ch = curl_init($proxyUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['action' => 'health']),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'x-symo-blob-secret: ' . $secret,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $latencyMs = (int) round((microtime(true) - $start) * 1000);

        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        $proxyOk = $httpCode === 200 && is_array($decoded) && !empty($decoded['ok']);
        $remoteHasToken = is_array($decoded) && !empty($decoded['hasToken']);

        if ($proxyOk && $remoteHasToken) {
            return [
                'status'       => 'ok',
                'label'        => 'Operacional',
                'latency_ms'   => $latencyMs,
                'proxy_secret' => true,
                'blob_token'   => true,
                'detail'       => 'Proxy autenticado respondeu OK com token do Vercel Blob ativo.',
            ];
        }

        if ($proxyOk && !$remoteHasToken) {
            return [
                'status'       => 'warning',
                'label'        => 'Token ausente no proxy',
                'latency_ms'   => $latencyMs,
                'proxy_secret' => true,
                'blob_token'   => false,
                'detail'       => 'O proxy respondeu, mas BLOB_READ_WRITE_TOKEN não está definido na Function.',
            ];
        }

        $detail = match ($httpCode) {
            403 => 'Segredo rejeitado pelo proxy (HTTP 403). Verifique BLOB_PROXY_SECRET.',
            400 => 'Proxy acessível, mas ainda na versão anterior (sem ação health). Atualize o deploy da Vercel.',
            0   => 'Não foi possível conectar ao endpoint do proxy dentro do tempo limite.',
            default => "Proxy retornou HTTP {$httpCode}.",
        };

        return [
            'status'       => $httpCode === 400 ? 'warning' : 'error',
            'label'        => $httpCode === 400 ? 'Proxy desatualizado' : 'Falha na comunicação',
            'latency_ms'   => $latencyMs,
            'proxy_secret' => $hasSecret,
            'blob_token'   => $hasTokenLocal,
            'detail'       => $detail,
        ];
    }

    /**
     * Valida token e conectividade com a API do GitHub para o repositório configurado.
     *
     * @return array<string, mixed>
     */
    private static function checkGitHub(): array
    {
        $token = trim((string) (getenv('GITHUB_ACTIONS_TOKEN') ?: ''));
        $owner = trim((string) (getenv('GITHUB_REPOSITORY_OWNER') ?: 'Shxsaimon'));
        $repo  = trim((string) (getenv('GITHUB_REPOSITORY_NAME') ?: 'Symo-Finance'));
        $branch = trim((string) (getenv('GITHUB_MIGRATIONS_BRANCH') ?: 'main'));

        if ($token === '') {
            return [
                'status'     => 'warning',
                'label'      => 'Token ausente',
                'latency_ms' => null,
                'repository' => "{$owner}/{$repo} ({$branch})",
                'detail'     => 'Variável GITHUB_ACTIONS_TOKEN não configurada neste ambiente.',
            ];
        }

        $start = microtime(true);
        $ch = curl_init("https://api.github.com/repos/{$owner}/{$repo}");
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => [
                'Accept: application/vnd.github+json',
                'Authorization: Bearer ' . $token,
                'User-Agent: Symo-Application',
                'X-GitHub-Api-Version: 2022-11-28',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $latencyMs = (int) round((microtime(true) - $start) * 1000);

        $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if ($httpCode === 200 && is_array($data)) {
            $defaultBranch = (string) ($data['default_branch'] ?? $branch);
            $isPrivate = !empty($data['private']) ? 'Privado' : 'Público';
            return [
                'status'     => 'ok',
                'label'      => 'Conectado',
                'latency_ms' => $latencyMs,
                'repository' => "{$owner}/{$repo} ({$defaultBranch} · {$isPrivate})",
                'detail'     => 'Token autenticado e acesso ao repositório validado com sucesso.',
            ];
        }

        $detail = match ($httpCode) {
            401 => 'Token inválido ou expirado (HTTP 401).',
            403 => 'Token sem permissão suficiente ou limite de taxa atingido (HTTP 403).',
            404 => 'Repositório não encontrado ou token sem permissão Contents: read (HTTP 404).',
            0   => 'Falha de rede ao contactar api.github.com.',
            default => "GitHub API retornou HTTP {$httpCode}.",
        };

        return [
            'status'     => 'error',
            'label'      => 'Falha de autenticação',
            'latency_ms' => $latencyMs,
            'repository' => "{$owner}/{$repo} ({$branch})",
            'detail'     => $detail,
        ];
    }

    /**
     * Coleta informações do runtime PHP e extensões essenciais.
     *
     * @return array<string, mixed>
     */
    private static function checkPhpRuntime(): array
    {
        $requiredExtensions = ['pdo', 'pdo_pgsql', 'openssl', 'mbstring', 'fileinfo', 'curl', 'json', 'session'];
        $extensions = [];
        $allLoaded = true;
        foreach ($requiredExtensions as $ext) {
            $loaded = extension_loaded($ext);
            $extensions[$ext] = $loaded;
            if (!$loaded) {
                $allLoaded = false;
            }
        }

        $versionOk = version_compare(PHP_VERSION, '8.1.0', '>=');

        return [
            'status'             => ($versionOk && $allLoaded) ? 'ok' : 'warning',
            'label'              => ($versionOk && $allLoaded) ? 'Compatível' : 'Atenção necessária',
            'version'            => PHP_VERSION,
            'sapi'               => PHP_SAPI,
            'timezone'           => date_default_timezone_get(),
            'memory_limit'       => (string) ini_get('memory_limit'),
            'max_execution_time' => (string) ini_get('max_execution_time') . 's',
            'upload_max_size'    => (string) ini_get('upload_max_filesize'),
            'post_max_size'      => (string) ini_get('post_max_size'),
            'extensions'         => $extensions,
        ];
    }
}
