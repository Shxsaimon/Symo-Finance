<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Helper de Mensagens Flash
 *
 * Gerencia mensagens temporárias de feedback para o usuário armazenadas na sessão,
 * que são automaticamente consumidas e destruídas na próxima exibição de tela.
 */
class FlashHelper
{
    private const SESSION_KEY = 'flash_messages';

    /**
     * Define uma nova mensagem flash para a sessão.
     *
     * @param string $type 'success', 'error', 'warning', 'info'
     * @param string $message Conteúdo do alerta
     * @return void
     */
    public static function set(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (!isset($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }

        $_SESSION[self::SESSION_KEY][$type][] = $message;
    }

    /**
     * Retorna a primeira mensagem do tipo especificado e a remove da sessão.
     *
     * @param string $type
     * @return string|null
     */
    public static function get(string $type): ?string
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        if (!empty($_SESSION[self::SESSION_KEY][$type])) {
            $message = array_shift($_SESSION[self::SESSION_KEY][$type]);
            if (empty($_SESSION[self::SESSION_KEY][$type])) {
                unset($_SESSION[self::SESSION_KEY][$type]);
            }
            return $message;
        }

        return null;
    }

    /**
     * Verifica se há mensagens cadastradas para um tipo específico.
     *
     * @param string $type
     * @return bool
     */
    public static function has(string $type): bool
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        return !empty($_SESSION[self::SESSION_KEY][$type]);
    }

    /**
     * Retorna todas as mensagens flash e limpa a sessão.
     *
     * @return array<string, array<int, string>>
     */
    public static function all(): array
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $messages = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);

        return $messages;
    }

    /**
     * Renderiza o payload estruturado para o sistema global de Toasts flutuantes,
     * mantendo fallback acessível em <noscript> caso JavaScript esteja desabilitado.
     *
     * @return string
     */
    public static function render(): string
    {
        $messages = self::all();
        if (empty($messages)) {
            return '';
        }

        $payload = [];
        $iconMap = [
            'success' => 'bi-check-circle-fill',
            'error'   => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            'info'    => 'bi-info-circle-fill',
        ];

        $classMap = [
            'success' => 'alert-success',
            'error'   => 'alert-danger',
            'warning' => 'alert-warning',
            'info'    => 'alert-info',
        ];

        $noscriptHtml = '<noscript><div class="flash-messages-container mb-4">';

        foreach ($messages as $type => $list) {
            $normalizedType = isset($iconMap[$type]) ? $type : 'info';
            $alertClass = $classMap[$normalizedType] ?? 'alert-secondary';
            $icon = $iconMap[$normalizedType] ?? 'bi-bell-fill';

            foreach ($list as $msg) {
                $payload[] = [
                    'type'    => $normalizedType,
                    'message' => (string) $msg,
                ];

                $safeMsg = htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8');
                $noscriptHtml .= "<div class=\"alert {$alertClass} d-flex align-items-center\" role=\"alert\">";
                $noscriptHtml .= "    <i class=\"bi {$icon} me-2 fs-5\"></i>";
                $noscriptHtml .= "    <div>{$safeMsg}</div>";
                $noscriptHtml .= '</div>';
            }
        }

        $noscriptHtml .= '</div></noscript>';

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $safeJson = htmlspecialchars($json !== false ? $json : '[]', ENT_QUOTES, 'UTF-8');

        return "<div class=\"symo-flash-data d-none\" data-symo-flashes=\"{$safeJson}\" aria-hidden=\"true\"></div>\n" . $noscriptHtml;
    }
}
