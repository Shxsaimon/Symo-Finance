<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Layout de Telas de Autenticação
 *
 * Estrutura visual centralizada, minimalista e focada em conversão e segurança,
 * utilizando exclusivamente assets locais do Design System Symo.
 */
$rawPageTitle = trim((string) ($title ?? 'Autenticação'));
$cleanPageTitle = preg_replace('/\s+[—-]\s+Symo$/u', '', $rawPageTitle) ?? $rawPageTitle;
$browserTitle = stripos($cleanPageTitle, 'Symo') !== false ? $cleanPageTitle : ($cleanPageTitle . ' - Symo');
$faviconVersion = (string) (@filemtime(APP_ROOT . '/public/img/favicon.svg') ?: '1');
$logoVersion = (string) (@filemtime(APP_ROOT . '/public/img/logo.svg') ?: '1');
$logoDarkVersion = (string) (@filemtime(APP_ROOT . '/public/img/logo-dark.svg') ?: '1');
$customCssVersion = (string) (@filemtime(APP_ROOT . '/public/css/custom.css') ?: '1');
$appJsVersion = (string) (@filemtime(APP_ROOT . '/public/js/app.js') ?: '1');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="<?= CsrfHelper::getToken() ?>">
    <script>
    (function () {
        var valid = ['claro', 'escuro', 'sistema'];
        var pref = 'sistema';
        try {
            var stored = localStorage.getItem('symo_theme');
            if (valid.indexOf(stored) !== -1) pref = stored;
        } catch (e) {}
        var isDark = pref === 'escuro' || (pref === 'sistema' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-symo-theme', pref);
        var meta = document.querySelector('meta[name="color-scheme"]');
        if (meta) {
            meta.setAttribute('content', pref === 'escuro' ? 'dark' : (pref === 'claro' ? 'light' : 'light dark'));
        }
    })();
    </script>
    <title><?= htmlspecialchars($browserTitle, ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- Assets Locais -->
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/custom.css?v=<?= $customCssVersion ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= ASSET_URL ?>/img/favicon.svg?v=<?= $faviconVersion ?>">

    <style>
        body {
            background-color: var(--symo-surface, #faf9f9);
            color: var(--symo-on-surface, #1a1c1c);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 1.5rem;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
        }
        .auth-wrapper {
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
        }
        .auth-brand {
            text-align: center;
            margin-bottom: 2rem;
        }
        .auth-brand img {
            height: 44px;
            width: auto;
            display: block;
            margin: 0 auto;
        }
        .auth-card {
            background: var(--symo-surface-container-lowest, #ffffff);
            border: 1px solid var(--symo-neutral-200, #e3e2e2);
            border-radius: 1rem;
            box-shadow: var(--symo-shadow-deep, 0 10px 30px rgba(111, 2, 255, 0.05), 0 2px 8px rgba(0, 0, 0, 0.04));
            padding: 2.25rem 2rem;
            box-sizing: border-box;
        }
        .auth-footer {
            text-align: center;
            margin-top: 1.75rem;
            font-size: 0.85rem;
            color: var(--symo-outline, #7b7489);
        }
    </style>
</head>
<body>
    <button type="button" class="symo-auth-theme-btn" id="btnAuthThemeToggle" aria-label="Alternar tema" title="Alternar tema">
        <i class="bi bi-moon-stars-fill"></i>
    </button>

    <div class="auth-wrapper">
        <div class="auth-brand">
            <a href="<?= BASE_URL ?>/login" class="d-inline-block text-decoration-none">
                <img src="<?= ASSET_URL ?>/img/logo.svg?v=<?= $logoVersion ?>" alt="Symo" class="symo-logo-light">
                <img src="<?= ASSET_URL ?>/img/logo-dark.svg?v=<?= $logoDarkVersion ?>" alt="Symo" class="symo-logo-dark">
            </a>
            <p style="color: var(--symo-outline); margin: 0.75rem 0 0 0; font-size: 0.9rem;">
                Gestão Financeira Pessoal e Compartilhada
            </p>
        </div>

        <div class="auth-card">
            <?= FlashHelper::render() ?>
            <?= $content ?? '' ?>
        </div>

        <div class="auth-footer">
            &copy; <?= date('Y') ?> Symo. Ambiente Seguro e Criptografado.
        </div>
    </div>

    <!-- Scripts Locais -->
    <script src="<?= ASSET_URL ?>/js/bootstrap.bundle.min.js"></script>
    <script src="<?= ASSET_URL ?>/js/app.js?v=<?= $appJsVersion ?>"></script>
</body>
</html>
