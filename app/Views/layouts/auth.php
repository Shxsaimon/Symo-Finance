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
            color: var(--symo-outline, #6b7280);
        }
        .auth-input {
            width: 100%;
            box-sizing: border-box;
            padding: 0.75rem 0.9rem;
            font-size: 0.95rem;
            font-family: inherit;
            border: 1px solid var(--symo-neutral-300, #ccc3da);
            border-radius: 0.5rem;
            background-color: var(--symo-surface-container-lowest, #ffffff);
            color: var(--symo-on-surface, #1a1c1c);
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        }
        .auth-input::placeholder {
            color: var(--symo-outline, #6b7280);
            opacity: 0.85;
        }
        .auth-input:focus {
            border-color: var(--symo-primary-text, var(--symo-primary-brand, #6f02ff));
            box-shadow: 0 0 0 3px rgba(111, 2, 255, 0.18);
        }
        [data-bs-theme="dark"] .auth-input {
            background-color: var(--symo-surface-container-low, #1f1f24);
            border-color: var(--symo-neutral-300, #35353f);
            color: var(--symo-on-surface, #f4f4f6);
        }
        [data-bs-theme="dark"] .auth-input:focus {
            background-color: var(--symo-surface-container, #26262e);
            border-color: var(--symo-primary-text, #a78bfa);
            box-shadow: 0 0 0 3px rgba(139, 75, 255, 0.24);
        }
        .auth-input-password {
            padding-right: 3.5rem;
        }
        .auth-input-code {
            padding: 0.85rem 0.5rem;
            font-size: 1.85rem;
            font-family: monospace;
            font-weight: 800;
            letter-spacing: 0.65rem;
            text-align: center;
            border-width: 2px;
        }
        .auth-toggle-pass {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--symo-outline, #6b7280);
            font-size: 0.85rem;
            font-weight: 600;
            padding: 4px;
            transition: color 0.15s;
        }
        .auth-toggle-pass:hover {
            color: var(--symo-on-surface, #1a1c1c);
        }
        .auth-btn-primary {
            width: 100%;
            box-sizing: border-box;
            padding: 0.85rem;
            font-size: 1rem;
            font-weight: 700;
            font-family: inherit;
            background-color: var(--symo-primary-brand, #6f02ff);
            color: #ffffff;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: background-color 0.2s, transform 0.1s;
        }
        .auth-btn-primary:hover {
            background-color: var(--symo-primary, #5300c4);
        }
        .auth-btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            width: 100%;
            box-sizing: border-box;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: inherit;
            color: var(--symo-on-surface, #1a1c1c);
            background-color: var(--symo-surface-container-lowest, #ffffff);
            border: 1px solid var(--symo-neutral-300, #ccc3da);
            border-radius: 0.5rem;
            text-decoration: none;
            transition: background-color 0.2s, border-color 0.2s, box-shadow 0.2s;
        }
        .auth-btn-google:hover {
            background-color: var(--symo-surface-container-low, #f4f3f6);
            border-color: var(--symo-outline, #6b7280);
            color: var(--symo-on-surface, #1a1c1c);
        }
        [data-bs-theme="dark"] .auth-btn-google {
            background-color: var(--symo-surface-container-low, #1f1f24);
            border-color: var(--symo-neutral-300, #35353f);
            color: var(--symo-on-surface, #f4f4f6);
        }
        [data-bs-theme="dark"] .auth-btn-google:hover {
            background-color: var(--symo-surface-container, #26262e);
            border-color: var(--symo-outline, #b4b4bd);
            color: #ffffff;
        }
        .auth-link {
            color: var(--symo-primary-text, var(--symo-primary-brand, #6f02ff));
            text-decoration: none;
            font-weight: 600;
        }
        .auth-link:hover {
            text-decoration: underline;
        }
        .auth-divider-line {
            flex: 1;
            border-bottom: 1px solid var(--symo-neutral-200, #e2d9ec);
        }
        .auth-footer-sep {
            margin-top: 1.5rem;
            padding-top: 1.25rem;
            border-top: 1px solid var(--symo-neutral-200, #e3e2e2);
            text-align: center;
        }
        .auth-verify-badge {
            width: 52px;
            height: 52px;
            margin: 0 auto 1rem auto;
            border-radius: 50%;
            background-color: #f5efff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--symo-primary-brand, #6f02ff);
            font-size: 1.6rem;
        }
        [data-bs-theme="dark"] .auth-verify-badge {
            background-color: rgba(139, 75, 255, 0.16);
            color: var(--symo-primary-text, #a78bfa);
        }
        .auth-error-box {
            background-color: #fff4f4;
            border: 1px solid #ffd4d4;
            border-radius: 0.5rem;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        [data-bs-theme="dark"] .auth-error-box {
            background-color: rgba(239, 68, 68, 0.12);
            border-color: rgba(248, 113, 113, 0.35);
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

    <!-- Componentes Globais de Feedback (Toasts + Modal de Confirmação) -->
    <?php require APP_ROOT . '/app/Views/layouts/feedback-components.php'; ?>

    <!-- Scripts Locais -->
    <script src="<?= ASSET_URL ?>/js/bootstrap.bundle.min.js"></script>
    <script src="<?= ASSET_URL ?>/js/app.js?v=<?= $appJsVersion ?>"></script>
</body>
</html>
