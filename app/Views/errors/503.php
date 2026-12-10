<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Manutenção / Atualização em Andamento (HTTP 503)
 */
http_response_code(503);
$faviconVersion = (string) (@filemtime(APP_ROOT . '/public/img/favicon.svg') ?: '1');
$logoVersion = (string) (@filemtime(APP_ROOT . '/public/img/logo.svg') ?: '1');
$logoDarkVersion = (string) (@filemtime(APP_ROOT . '/public/img/logo-dark.svg') ?: '1');
$customCssVersion = (string) (@filemtime(APP_ROOT . '/public/css/custom.css') ?: '1');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta http-equiv="refresh" content="20">
    <script>
    (function () {
        var pref = 'sistema';
        try { var s = localStorage.getItem('symo_theme'); if (s === 'claro' || s === 'escuro' || s === 'sistema') pref = s; } catch (e) {}
        var isDark = pref === 'escuro' || (pref === 'sistema' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
    })();
    </script>
    <title>Atualizando o Symo - Voltamos em instantes</title>
    <link rel="icon" type="image/svg+xml" href="<?= ASSET_URL ?>/img/favicon.svg?v=<?= $faviconVersion ?>">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/custom.css?v=<?= $customCssVersion ?>">
    <style>
        body {
            background-color: var(--symo-surface, #faf9f9);
            color: var(--symo-on-surface, #1a1c1c);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 1.5rem;
            box-sizing: border-box;
        }
        .maintenance-card {
            background: var(--symo-surface-container-lowest, #ffffff);
            border: 1px solid var(--symo-neutral-200, #e3e2e2);
            border-radius: 1rem;
            box-shadow: var(--symo-shadow-deep, 0 4px 20px rgba(0, 0, 0, 0.05));
            max-width: 540px;
            width: 100%;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .maintenance-logo {
            height: 36px;
            width: auto;
            display: block;
            margin: 0 auto 1.5rem auto;
        }
        .maintenance-badge {
            display: inline-block;
            background: var(--symo-primary-fixed, #efe5ff);
            color: var(--symo-primary-text, #6f02ff);
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            margin-bottom: 1rem;
        }
        .maintenance-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--symo-on-surface, #1a1c1c);
            margin: 0 0 0.75rem 0;
        }
        .maintenance-description {
            font-size: 0.95rem;
            color: var(--symo-outline, #7b7489);
            line-height: 1.6;
            margin: 0 0 1.75rem 0;
        }
        .btn-retry {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--symo-primary-brand, #6f02ff);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            padding: 0.75rem 1.75rem;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: opacity 0.2s ease;
        }
        .btn-retry:hover {
            opacity: 0.9;
        }
        .maintenance-note {
            margin-top: 1.25rem;
            font-size: 0.8rem;
            color: #9a94a6;
        }
    </style>
</head>
<body>
    <main class="maintenance-card">
        <img src="<?= ASSET_URL ?>/img/logo.svg?v=<?= $logoVersion ?>" alt="Symo" class="maintenance-logo symo-logo-light">
        <img src="<?= ASSET_URL ?>/img/logo-dark.svg?v=<?= $logoDarkVersion ?>" alt="Symo" class="maintenance-logo symo-logo-dark">
        <div><span class="maintenance-badge">Atualização em andamento</span></div>
        <h1 class="maintenance-title">O Symo está sendo atualizado.</h1>
        <p class="maintenance-description">
            Estamos aplicando melhorias e sincronizando o banco de dados com segurança.
            Voltamos em alguns instantes — seus dados permanecem protegidos.
        </p>
        <button type="button" class="btn-retry" onclick="window.location.reload();">
            Tentar novamente
        </button>
        <p class="maintenance-note">Esta página será atualizada automaticamente a cada 20 segundos.</p>
    </main>
</body>
</html>
