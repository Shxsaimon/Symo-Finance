<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Componente de Sidebar de Navegação
 *
 * Exibe a árvore de módulos com marcação de rota ativa e restrição RBAC
 * para as funcionalidades administrativas exclusivas do Administrador.
 */
$isAdmin     = AuthHelper::isAdmin();
$isDev       = AuthHelper::isDev();
$currentUri  = Router::getCurrentUri();

// Helper local para marcar item ativo
$isActive = function (string $path) use ($currentUri): string {
    return ($currentUri === $path || str_starts_with($currentUri, $path . '/')) ? 'active' : '';
};
$logoWhiteVersion = (string) (@filemtime(APP_ROOT . '/public/img/logo-white.svg') ?: '1');
$iconWhiteVersion = (string) (@filemtime(APP_ROOT . '/public/img/icon-white.svg') ?: '1');
?>
<aside class="sidebar-symo" id="sidebarDesktop" aria-label="Navegação principal">
    <!-- Cabeçalho da Sidebar: Logotipo + Botão Recolher/Expandir -->
    <div class="sidebar-header">
        <a href="<?= BASE_URL ?>/dashboard" class="sidebar-brand" title="Ir para o Dashboard">
            <img src="<?= ASSET_URL ?>/img/logo-white.svg?v=<?= $logoWhiteVersion ?>" alt="Symo" class="sidebar-logo-full">
            <img src="<?= ASSET_URL ?>/img/icon-white.svg?v=<?= $iconWhiteVersion ?>" alt="Symo" class="sidebar-logo-icon">
        </a>
        <button
            type="button"
            class="sidebar-collapse-btn"
            id="btnSidebarToggle"
            aria-label="Recolher menu lateral"
            aria-expanded="true"
            title="Recolher menu lateral"
        >
            <svg class="sidebar-collapse-icon" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M10 3.5L5.5 8L10 12.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>

    <nav class="sidebar-menu">
        <a href="<?= BASE_URL ?>/dashboard" class="sidebar-nav-link <?= $isActive('/dashboard') ?>" data-sidebar-tooltip="Dashboard">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <!-- 2. Movimentações Financeiras -->
        <div class="sidebar-section-title">Movimentações</div>
        <a href="<?= BASE_URL ?>/transacoes" class="sidebar-nav-link <?= $isActive('/transacoes') ?>" data-sidebar-tooltip="Lançamentos">
            <i class="bi bi-arrow-left-right"></i>
            <span>Lançamentos</span>
        </a>
        <a href="<?= BASE_URL ?>/transferencias" class="sidebar-nav-link <?= $isActive('/transferencias') ?>" data-sidebar-tooltip="Transferências">
            <i class="bi bi-arrow-repeat"></i>
            <span>Transferências</span>
        </a>
        <a href="<?= BASE_URL ?>/cartoes" class="sidebar-nav-link <?= ($isActive('/cartoes') || str_starts_with($currentUri, '/faturas')) ? 'active' : '' ?>" data-sidebar-tooltip="Cartões de Crédito">
            <i class="bi bi-credit-card-2-front-fill"></i>
            <span>Cartões de Crédito</span>
        </a>
        <a href="<?= BASE_URL ?>/investimentos" class="sidebar-nav-link <?= $isActive('/investimentos') ?>" data-sidebar-tooltip="Investimentos">
            <i class="bi bi-piggy-bank-fill"></i>
            <span>Investimentos</span>
        </a>

        <!-- 3. Cadastros Básicos -->
        <div class="sidebar-section-title">Cadastros</div>
        <a href="<?= BASE_URL ?>/contas" class="sidebar-nav-link <?= $isActive('/contas') ?>" data-sidebar-tooltip="Contas Bancárias">
            <i class="bi bi-bank"></i>
            <span>Contas Bancárias</span>
        </a>
        <a href="<?= BASE_URL ?>/categorias" class="sidebar-nav-link <?= $isActive('/categorias') ?>" data-sidebar-tooltip="Categorias">
            <i class="bi bi-tags-fill"></i>
            <span>Categorias</span>
        </a>
        <a href="<?= BASE_URL ?>/meios-pagamento" class="sidebar-nav-link <?= $isActive('/meios-pagamento') ?>" data-sidebar-tooltip="Meios de Pagamento">
            <i class="bi bi-wallet2"></i>
            <span>Meios de Pagamento</span>
        </a>

        <!-- 4. Relatórios -->
        <div class="sidebar-section-title">Relatórios</div>
        <a href="<?= BASE_URL ?>/relatorios" class="sidebar-nav-link <?= $isActive('/relatorios') ?>" data-sidebar-tooltip="Relatórios Analíticos">
            <i class="bi bi-bar-chart-line-fill"></i>
            <span>Relatórios Analíticos</span>
        </a>

        <!-- 5. Administração -->
        <div class="sidebar-section-title">Administração</div>
        <?php if ($isDev || $isAdmin): ?>
            <?php if ($isDev): ?>
            <a href="<?= BASE_URL ?>/usuarios" class="sidebar-nav-link <?= $isActive('/usuarios') ?>" data-sidebar-tooltip="Gestão de Usuários">
                <i class="bi bi-people-fill"></i>
                <span>Gestão de Usuários</span>
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/lixeira" class="sidebar-nav-link <?= $isActive('/lixeira') ?>" data-sidebar-tooltip="Lixeira do Sistema">
                <i class="bi bi-trash3-fill"></i>
                <span>Lixeira do Sistema</span>
            </a>
            <?php if ($isDev): ?>
            <a href="<?= BASE_URL ?>/auditoria" class="sidebar-nav-link <?= $isActive('/auditoria') ?>" data-sidebar-tooltip="Trilha de Auditoria">
                <i class="bi bi-shield-check"></i>
                <span>Trilha de Auditoria</span>
            </a>
            <a href="<?= BASE_URL ?>/feedbacks" class="sidebar-nav-link <?= $isActive('/feedbacks') ?>" data-sidebar-tooltip="Feedbacks Recebidos">
                <i class="bi bi-chat-left-text-fill"></i>
                <span>Feedbacks Recebidos</span>
            </a>
            <a href="<?= BASE_URL ?>/sistema" class="sidebar-nav-link <?= $isActive('/sistema') ?>" data-sidebar-tooltip="Sistema">
                <i class="bi bi-cpu-fill"></i>
                <span>Sistema</span>
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/configuracoes" class="sidebar-nav-link <?= $isActive('/configuracoes') ?>" data-sidebar-tooltip="Configurações">
                <i class="bi bi-gear-fill"></i>
                <span>Configurações</span>
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/perfil" class="sidebar-nav-link <?= $isActive('/perfil') ?>" data-sidebar-tooltip="Perfil">
            <i class="bi bi-person-circle"></i>
            <span>Perfil</span>
        </a>
    </nav>
</aside>
