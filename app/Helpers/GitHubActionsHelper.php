<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

class GitHubActionsHelper
{
    private const API_BASE = 'https://api.github.com';

    /** @return array{success: bool, message: string, run?: array<string, mixed>} */
    public static function dispatch(string $action): array
    {
        if (!in_array($action, ['status', 'migrate', 'seed', 'seed_demo', 'seed_dev'], true)) {
            return ['success' => false, 'message' => 'Operação de banco inválida.'];
        }


        $config = self::configuration();
        if ($config === null) {
            return ['success' => false, 'message' => 'A integração com o GitHub Actions ainda não foi configurada.'];
        }

        $before = gmdate('Y-m-d\TH:i:s\Z');
        $response = self::request(
            'POST',
            "/repos/{$config['owner']}/{$config['repository']}/actions/workflows/{$config['workflow']}/dispatches",
            $config,
            ['ref' => $config['branch'], 'inputs' => ['action' => $action]]
        );

        if (!$response['success']) {
            return ['success' => false, 'message' => 'Não foi possível iniciar o workflow do GitHub.'];
        }

        return [
            'success' => true,
            'message' => "Operação '{$action}' enviada ao GitHub Actions.",
            'run' => [
                'action' => $action,
                'requested_at' => $before,
            ],
        ];
    }

    /** @return array{success: bool, message: string, run?: array<string, mixed>} */
    public static function dispatchSystemUpdate(string $targetSha, int $updateId): array
    {
        if (!preg_match('/^[0-9a-f]{7,40}$/i', $targetSha) || $updateId <= 0) {
            return ['success' => false, 'message' => 'Parâmetros de atualização inválidos.'];
        }

        $config = self::configuration();
        if ($config === null) {
            return ['success' => false, 'message' => 'A integração com o GitHub Actions ainda não foi configurada.'];
        }

        $updateWorkflow = trim((string) (getenv('GITHUB_SYSTEM_UPDATE_WORKFLOW') ?: 'system-update.yml'));
        $before = gmdate('Y-m-d\TH:i:s\Z');
        $response = self::request(
            'POST',
            "/repos/{$config['owner']}/{$config['repository']}/actions/workflows/{$updateWorkflow}/dispatches",
            $config,
            [
                'ref'    => $config['branch'],
                'inputs' => [
                    'target_sha' => $targetSha,
                    'update_id'  => (string) $updateId,
                ],
            ]
        );

        if (!$response['success']) {
            return ['success' => false, 'message' => 'Não foi possível disparar o workflow de atualização no GitHub Actions.'];
        }

        return [
            'success' => true,
            'message' => 'Atualização autorizada e enviada ao GitHub Actions.',
            'run'     => [
                'workflow'     => $updateWorkflow,
                'target_sha'   => $targetSha,
                'update_id'    => $updateId,
                'requested_at' => $before,
            ],
        ];
    }

    /**
     * Consulta a branch principal no GitHub para listar commits pendentes,
     * a versão correspondente no CHANGELOG.md de cada commit e as migrations
     * presentes na main que ainda não foram aplicadas no banco.
     *
     * @param string|null $currentSha
     * @param array<int, string> $executedMigrations
     * @return array<string, mixed>
     */
    public static function getPendingUpdates(?string $currentSha, array $executedMigrations = []): array
    {
        $config = self::configuration();
        if ($config === null) {
            return [
                'configured'          => false,
                'error'               => 'GITHUB_ACTIONS_TOKEN não configurado neste ambiente.',
                'branch'              => 'main',
                'latest_sha'          => null,
                'target_version'      => null,
                'commits'             => [],
                'ahead_by'            => 0,
                'pending_migrations'  => [],
                'up_to_date'          => false,
            ];
        }

        $branch = $config['branch'];
        $headResp = self::request('GET', "/repos/{$config['owner']}/{$config['repository']}/commits/{$branch}", $config);
        if (!$headResp['success'] || empty($headResp['data']['sha'])) {
            return [
                'configured'          => true,
                'error'               => 'Não foi possível consultar o último commit da branch ' . $branch . ' no GitHub.',
                'branch'              => $branch,
                'latest_sha'          => null,
                'target_version'      => null,
                'commits'             => [],
                'ahead_by'            => 0,
                'pending_migrations'  => [],
                'up_to_date'          => false,
            ];
        }

        $latestSha = (string) $headResp['data']['sha'];
        $commits = [];
        $aheadBy = 0;

        if ($currentSha !== null && $currentSha !== '' && strcasecmp($currentSha, $latestSha) !== 0) {
            $compareResp = self::request(
                'GET',
                "/repos/{$config['owner']}/{$config['repository']}/compare/" . rawurlencode($currentSha) . '...' . rawurlencode($branch),
                $config
            );

            if ($compareResp['success'] && is_array($compareResp['data']['commits'] ?? null)) {
                $aheadBy = (int) ($compareResp['data']['ahead_by'] ?? count($compareResp['data']['commits']));
                // Ordem mais recente primeiro, limitado a 25 commits
                $rawCommits = array_reverse($compareResp['data']['commits']);
                $rawCommits = array_slice($rawCommits, 0, 25);

                $shasToFetch = [];
                foreach ($rawCommits as $c) {
                    $sha = (string) ($c['sha'] ?? '');
                    if ($sha === '') {
                        continue;
                    }
                    $shasToFetch[] = $sha;
                    $fullMsg = (string) ($c['commit']['message'] ?? '');
                    $firstLine = trim(strtok($fullMsg, "\r\n") ?: $fullMsg);
                    $commits[] = [
                        'sha'       => $sha,
                        'short_sha' => substr($sha, 0, 7),
                        'message'   => $firstLine,
                        'author'    => (string) ($c['commit']['author']['name'] ?? ($c['author']['login'] ?? 'Desconhecido')),
                        'date'      => (string) ($c['commit']['author']['date'] ?? ''),
                        'html_url'  => (string) ($c['html_url'] ?? ''),
                        'version'   => null,
                    ];
                }

                // Busca versão do CHANGELOG.md para cada commit em paralelo (curl_multi)
                if (!empty($shasToFetch)) {
                    $versionsBySha = self::fetchChangelogVersionsBatch($shasToFetch, $config);
                    foreach ($commits as &$commitItem) {
                        $commitItem['version'] = $versionsBySha[$commitItem['sha']] ?? null;
                    }
                    unset($commitItem);
                }
            }
        }

        // Versão alvo na main
        $targetVersion = !empty($commits[0]['version'])
            ? (string) $commits[0]['version']
            : self::fetchChangelogVersionAtRef($latestSha, $config);

        // Migrations existentes na main vs executadas no banco
        $pendingMigrations = [];
        $migResp = self::request(
            'GET',
            "/repos/{$config['owner']}/{$config['repository']}/contents/database/migrations?ref=" . rawurlencode($latestSha),
            $config
        );
        if ($migResp['success'] && is_array($migResp['data'])) {
            $executedMap = array_flip($executedMigrations);
            foreach ($migResp['data'] as $entry) {
                $fileName = (string) ($entry['name'] ?? '');
                if (!str_ends_with($fileName, '.php')) {
                    continue;
                }
                $migName = basename($fileName, '.php');
                if (!isset($executedMap[$migName])) {
                    $pendingMigrations[] = $migName;
                }
            }
            sort($pendingMigrations);
        }

        $upToDate = ($currentSha !== null && strcasecmp($currentSha, $latestSha) === 0 && empty($pendingMigrations));

        return [
            'configured'          => true,
            'error'               => null,
            'branch'              => $branch,
            'latest_sha'          => $latestSha,
            'target_version'      => $targetVersion,
            'commits'             => $commits,
            'ahead_by'            => $aheadBy,
            'pending_migrations'  => $pendingMigrations,
            'up_to_date'          => $upToDate,
        ];
    }

    /** @return array{success: bool, run?: array<string, mixed>, jobs?: array<int, array<string, mixed>>, message?: string} */
    public static function latestRun(?string $requestedAt = null, ?string $workflowFile = null): array
    {
        $config = self::configuration();
        if ($config === null) {
            return ['success' => false, 'message' => 'A integração com o GitHub Actions ainda não foi configurada.'];
        }

        $workflow = $workflowFile !== null && trim($workflowFile) !== '' ? trim($workflowFile) : $config['workflow'];

        $response = self::request(
            'GET',
            "/repos/{$config['owner']}/{$config['repository']}/actions/workflows/{$workflow}/runs?event=workflow_dispatch&per_page=10",
            $config
        );
        if (!$response['success'] || !is_array($response['data']['workflow_runs'] ?? null)) {
            return ['success' => false, 'message' => 'Não foi possível consultar as execuções do GitHub.'];
        }

        $run = null;
        foreach ($response['data']['workflow_runs'] as $candidate) {
            if ($requestedAt === null || (string) ($candidate['created_at'] ?? '') >= $requestedAt) {
                $run = $candidate;
                break;
            }
        }

        if ($run === null) {
            return ['success' => true, 'run' => null, 'jobs' => []];
        }

        $jobsResponse = self::request('GET', (string) parse_url((string) ($run['jobs_url'] ?? ''), PHP_URL_PATH), $config);
        $jobs = is_array($jobsResponse['data']['jobs'] ?? null) ? $jobsResponse['data']['jobs'] : [];

        return ['success' => true, 'run' => $run, 'jobs' => $jobs];
    }

    public static function jobLog(int $jobId): ?string
    {
        $config = self::configuration();
        if ($config === null || $jobId <= 0) {
            return null;
        }

        $curl = curl_init(self::API_BASE . "/repos/{$config['owner']}/{$config['repository']}/actions/jobs/{$jobId}/logs");
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => [
                'Accept: application/vnd.github+json',
                'Authorization: Bearer ' . $config['token'],
                'User-Agent: Symo-Application',
                'X-GitHub-Api-Version: 2022-11-28',
            ],
            CURLOPT_HEADER => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        curl_close($curl);

        if (!is_string($response) || $status !== 302) {
            return null;
        }

        $headers = substr($response, 0, $headerSize);
        if (!is_string($headers) || !preg_match('/^Location:\s*(.+)$/mi', $headers, $matches)) {
            return null;
        }

        $downloadUrl = trim($matches[1]);
        if (!filter_var($downloadUrl, FILTER_VALIDATE_URL)) {
            return null;
        }

        $download = curl_init($downloadUrl);
        curl_setopt_array($download, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
        ]);
        $log = curl_exec($download);
        $downloadStatus = (int) curl_getinfo($download, CURLINFO_HTTP_CODE);
        curl_close($download);

        return is_string($log) && $downloadStatus >= 200 && $downloadStatus < 300 ? $log : null;
    }

    /** @return array{owner: string, repository: string, workflow: string, branch: string, token: string}|null */
    private static function configuration(): ?array
    {
        $token = trim((string) getenv('GITHUB_ACTIONS_TOKEN'));
        $owner = trim((string) (getenv('GITHUB_REPOSITORY_OWNER') ?: 'Shxsaimon'));
        $repository = trim((string) (getenv('GITHUB_REPOSITORY_NAME') ?: 'Symo-Finance'));
        $workflow = trim((string) (getenv('GITHUB_MIGRATIONS_WORKFLOW') ?: 'database-migrations.yml'));
        $branch = trim((string) (getenv('GITHUB_MIGRATIONS_BRANCH') ?: 'main'));

        if ($token === '' || $owner === '' || $repository === '' || $workflow === '' || $branch === '') {
            return null;
        }

        return compact('owner', 'repository', 'workflow', 'branch', 'token');
    }

    /** @param array<string, string> $config @param array<string, mixed>|null $body @return array{success: bool, data: array<string, mixed>} */
    private static function request(string $method, string $path, array $config, ?array $body = null): array
    {
        if (!str_starts_with($path, '/')) {
            return ['success' => false, 'data' => []];
        }

        $curl = curl_init(self::API_BASE . $path);
        $headers = [
            'Accept: application/vnd.github+json',
            'Authorization: Bearer ' . $config['token'],
            'User-Agent: Symo-Application',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ];

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
        }

        curl_setopt_array($curl, $options);
        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        return [
            'success' => $status >= 200 && $status < 300,
            'data' => is_array($data) ? $data : [],
        ];
    }

    /**
     * Busca a versão do CHANGELOG.md em um único ref/SHA.
     *
     * @param array<string, string> $config
     */
    private static function fetchChangelogVersionAtRef(string $ref, array $config): ?string
    {
        $map = self::fetchChangelogVersionsBatch([$ref], $config);
        return $map[$ref] ?? null;
    }

    /**
     * Busca em paralelo (curl_multi) a versão do CHANGELOG.md para múltiplos SHAs.
     *
     * @param array<int, string> $refs
     * @param array<string, string> $config
     * @return array<string, ?string>
     */
    private static function fetchChangelogVersionsBatch(array $refs, array $config): array
    {
        $results = [];
        if (empty($refs)) {
            return $results;
        }

        $mh = curl_multi_init();
        $handles = [];
        $headers = [
            'Accept: application/vnd.github.raw+json',
            'Authorization: Bearer ' . $config['token'],
            'User-Agent: Symo-Application',
            'X-GitHub-Api-Version: 2022-11-28',
        ];

        foreach ($refs as $ref) {
            $url = self::API_BASE . "/repos/{$config['owner']}/{$config['repository']}/contents/CHANGELOG.md?ref=" . rawurlencode($ref);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 4,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$ref] = $ch;
        }

        do {
            $status = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.5);
            }
        } while ($active && $status === CURLM_OK);

        foreach ($handles as $ref => $ch) {
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $body = curl_multi_getcontent($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            if ($httpCode === 200 && is_string($body)) {
                $results[$ref] = self::parseFirstVersionFromChangelog($body);
            } else {
                $results[$ref] = null;
            }
        }

        curl_multi_close($mh);
        return $results;
    }

    /**
     * Extrai a primeira versão SemVer de um conteúdo de CHANGELOG.md.
     */
    private static function parseFirstVersionFromChangelog(string $content): ?string
    {
        if (preg_match('/^##\s+\[(\d+\.\d+\.\d+[^\]]*)\]/m', $content, $matches)) {
            return 'v' . ltrim($matches[1], 'vV');
        }
        return null;
    }
}
