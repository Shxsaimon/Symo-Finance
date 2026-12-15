<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Layout Principal Mestre
 *
 * Estrutura visual responsiva para todas as áreas autenticadas do sistema.
 * Carrega exclusivamente assets locais e implementa o grid fluído com max-width de 1440px.
 */
$rawPageTitle = trim((string) ($title ?? 'Painel Financeiro'));
$cleanPageTitle = preg_replace('/\s+[—-]\s+Symo$/u', '', $rawPageTitle) ?? $rawPageTitle;
$browserTitle = stripos($cleanPageTitle, 'Symo') !== false ? $cleanPageTitle : ($cleanPageTitle . ' - Symo');
$faviconVersion = (string) (@filemtime(APP_ROOT . '/public/img/favicon.svg') ?: '1');
$logoWhiteVersion = (string) (@filemtime(APP_ROOT . '/public/img/logo-white.svg') ?: '1');
$customCssVersion = (string) (@filemtime(APP_ROOT . '/public/css/custom.css') ?: '1');
$userTheme = AuthHelper::check() ? (new Setting())->getUserTheme((int) AuthHelper::id()) : 'sistema';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="<?= CsrfHelper::getToken() ?>">
    <meta name="symo-base-url" content="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="symo-authenticated" content="1">
    <script>
    (function () {
        var valid = ['claro', 'escuro', 'sistema'];
        var serverTheme = <?= json_encode($userTheme) ?>;
        var pref = valid.indexOf(serverTheme) !== -1 ? serverTheme : 'sistema';
        try {
            if (localStorage.getItem('symo_theme_pending_sync') === '1') {
                var pending = localStorage.getItem('symo_theme');
                if (pending === 'claro' || pending === 'escuro') {
                    pref = pending;
                }
            } else {
                localStorage.setItem('symo_theme', pref);
            }
        } catch (e) {}
        var isDark = pref === 'escuro' || (pref === 'sistema' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-symo-theme', pref);
        var meta = document.querySelector('meta[name="color-scheme"]');
        if (meta) {
            meta.setAttribute('content', pref === 'escuro' ? 'dark' : (pref === 'claro' ? 'light' : 'light dark'));
        }
        try {
            if (localStorage.getItem('symo_sidebar_collapsed') === '1') {
                document.documentElement.setAttribute('data-symo-sidebar', 'collapsed');
            }
        } catch (e) {}
    })();
    </script>
    <title><?= htmlspecialchars($browserTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Assets Locais Obrigatórios (Sem CDNs externas) -->
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/custom.css?v=<?= $customCssVersion ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= ASSET_URL ?>/img/favicon.svg?v=<?= $faviconVersion ?>">
</head>
<body>
    <div class="app-layout">
        <!-- 1. Sidebar Fixa para Desktop (>= 992px) -->
        <?php require APP_ROOT . '/app/Views/layouts/sidebar.php'; ?>

        <!-- 2. Sidebar Offcanvas para Mobile (< 992px) -->
        <div class="offcanvas offcanvas-start p-0 d-lg-none symo-offcanvas" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
            <div class="offcanvas-header px-3 py-0 border-bottom border-white border-opacity-10" style="height: 70px;">
                <a href="<?= BASE_URL ?>/dashboard" class="d-inline-flex align-items-center text-decoration-none" id="sidebarOffcanvasLabel">
                    <img src="<?= ASSET_URL ?>/img/logo-white.svg?v=<?= $logoWhiteVersion ?>" alt="Symo" height="32">
                </a>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
            </div>
            <div class="offcanvas-body p-0 d-flex flex-column">
                <?php
                // Reutilizamos a sidebar mantendo a consistência dos links
                $isAdmin     = AuthHelper::isAdmin();
                $isDev       = AuthHelper::isDev();
                $currentUri  = Router::getCurrentUri();
                $isMobActive = function (string $path) use ($currentUri): string {
                    return ($currentUri === $path || str_starts_with($currentUri, $path . '/')) ? 'active' : '';
                };
                ?>
                <nav class="sidebar-menu">
                    <a href="<?= BASE_URL ?>/dashboard" class="sidebar-nav-link <?= $isMobActive('/dashboard') ?>">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Dashboard</span>
                    </a>

                    <div class="sidebar-section-title">Movimentações</div>
                    <a href="<?= BASE_URL ?>/transacoes" class="sidebar-nav-link <?= $isMobActive('/transacoes') ?>">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Lançamentos</span>
                    </a>
                    <a href="<?= BASE_URL ?>/transferencias" class="sidebar-nav-link <?= $isMobActive('/transferencias') ?>">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Transferências</span>
                    </a>
                    <a href="<?= BASE_URL ?>/cartoes" class="sidebar-nav-link <?= ($isMobActive('/cartoes') || str_starts_with($currentUri, '/faturas')) ? 'active' : '' ?>">
                        <i class="bi bi-credit-card-2-front-fill"></i>
                        <span>Cartões de Crédito</span>
                    </a>
                    <a href="<?= BASE_URL ?>/investimentos" class="sidebar-nav-link <?= $isMobActive('/investimentos') ?>">
                        <i class="bi bi-piggy-bank-fill"></i>
                        <span>Investimentos</span>
                    </a>

                    <div class="sidebar-section-title">Cadastros</div>
                    <a href="<?= BASE_URL ?>/contas" class="sidebar-nav-link <?= $isMobActive('/contas') ?>">
                        <i class="bi bi-bank"></i>
                        <span>Contas Bancárias</span>
                    </a>
                    <a href="<?= BASE_URL ?>/categorias" class="sidebar-nav-link <?= $isMobActive('/categorias') ?>">
                        <i class="bi bi-tags-fill"></i>
                        <span>Categorias</span>
                    </a>
                    <a href="<?= BASE_URL ?>/meios-pagamento" class="sidebar-nav-link <?= $isMobActive('/meios-pagamento') ?>">
                        <i class="bi bi-wallet2"></i>
                        <span>Meios de Pagamento</span>
                    </a>

                    <div class="sidebar-section-title">Relatórios</div>
                    <a href="<?= BASE_URL ?>/relatorios" class="sidebar-nav-link <?= $isMobActive('/relatorios') ?>">
                        <i class="bi bi-bar-chart-line-fill"></i>
                        <span>Relatórios Analíticos</span>
                    </a>

                    <div class="sidebar-section-title">Administração</div>
                    <?php if ($isDev || $isAdmin): ?>
                        <?php if ($isDev): ?>
                        <a href="<?= BASE_URL ?>/usuarios" class="sidebar-nav-link <?= $isMobActive('/usuarios') ?>">
                            <i class="bi bi-people-fill"></i>
                            <span>Gestão de Usuários</span>
                        </a>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/lixeira" class="sidebar-nav-link <?= $isMobActive('/lixeira') ?>">
                            <i class="bi bi-trash3-fill"></i>
                            <span>Lixeira do Sistema</span>
                        </a>
                        <?php if ($isDev): ?>
                        <a href="<?= BASE_URL ?>/auditoria" class="sidebar-nav-link <?= $isMobActive('/auditoria') ?>">
                            <i class="bi bi-shield-check"></i>
                            <span>Trilha de Auditoria</span>
                        </a>
                        <a href="<?= BASE_URL ?>/feedbacks" class="sidebar-nav-link <?= $isMobActive('/feedbacks') ?>">
                            <i class="bi bi-chat-left-text-fill"></i>
                            <span>Feedbacks Recebidos</span>
                        </a>
                        <a href="<?= BASE_URL ?>/sistema" class="sidebar-nav-link <?= $isMobActive('/sistema') ?>">
                            <i class="bi bi-cpu-fill"></i>
                            <span>Sistema</span>
                        </a>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/configuracoes" class="sidebar-nav-link <?= $isMobActive('/configuracoes') ?>">
                            <i class="bi bi-gear-fill"></i>
                            <span>Configurações</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/perfil" class="sidebar-nav-link <?= $isMobActive('/perfil') ?>">
                        <i class="bi bi-person-circle"></i>
                        <span>Perfil</span>
                    </a>
                </nav>
            </div>
        </div>

        <!-- 3. Wrapper de Conteúdo Principal -->
        <div class="main-wrapper">
            <!-- Navbar Superior -->
            <?php require APP_ROOT . '/app/Views/layouts/navbar.php'; ?>

            <!-- Área de Conteúdo da View -->
            <main class="content-area">
                <!-- Alertas Flash -->
                <?= FlashHelper::render() ?>

                <!-- Conteúdo Específico da Tela -->
                <?= $content ?? '' ?>
            </main>
        </div>
    </div>

    <!-- Componentes Globais de Feedback (Toasts + Modal de Confirmação) -->
    <?php require APP_ROOT . '/app/Views/layouts/feedback-components.php'; ?>

    <!-- Scripts Locais Obrigatórios (Sem CDNs externas) -->
    <script src="<?= ASSET_URL ?>/js/bootstrap.bundle.min.js"></script>
    <script src="<?= ASSET_URL ?>/js/chart.umd.min.js"></script>
    <script src="<?= ASSET_URL ?>/js/app.js?v=<?= @filemtime(APP_ROOT . '/public/js/app.js') ?: '1' ?>"></script>
</body>
</html>
