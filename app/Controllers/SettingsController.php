<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Controlador de Preferências Pessoais (SettingsController)
 *
 * Permite a cada usuário autenticado parametrizar suas preferências de exibição
 * (símbolo da moeda, separadores numéricos e paginação) em configuracoes_usuario.
 */
class SettingsController extends Controller
{
    private Setting $settingModel;

    public function __construct()
    {
        $this->settingModel = new Setting();
    }

    /**
     * Exibe o painel de preferências do usuário.
     *
     * @return void
     */
    public function index(): void
    {
        AuthHelper::requireLogin();

        $settings = $this->settingModel->getUserPreferences((int) AuthHelper::id());

        $this->render('settings/index', [
            'title'    => 'Configurações',
            'settings' => $settings,
        ], 'layouts/main');
    }

    /**
     * Atualiza as preferências pessoais de exibição do usuário autenticado.
     *
     * @return void
     */
    public function update(): void
    {
        AuthHelper::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/configuracoes');
        }

        if (!CsrfHelper::validateToken($_POST['csrf_token'] ?? null)) {
            FlashHelper::set('error', 'Token de segurança expirado.');
            $this->redirect('/configuracoes');
        }

        $currentUserId = (int) AuthHelper::id();
        $simboloMoeda = trim((string) ($_POST['simbolo_moeda'] ?? 'R$'));
        $separadorDecimal = trim((string) ($_POST['separador_decimal'] ?? ','));
        $separadorMilhar = trim((string) ($_POST['separador_milhar'] ?? '.'));
        $registrosPorPagina = max(10, min(100, (int) ($_POST['registros_por_pagina'] ?? 25)));

        $this->settingModel->updateUserPreferences([
            'simbolo_moeda'        => $simboloMoeda !== '' ? mb_substr($simboloMoeda, 0, 5, 'UTF-8') : 'R$',
            'separador_decimal'    => in_array($separadorDecimal, [',', '.'], true) ? $separadorDecimal : ',',
            'separador_milhar'     => in_array($separadorMilhar, ['.', ',', ' '], true) ? $separadorMilhar : '.',
            'registros_por_pagina' => $registrosPorPagina,
        ], $currentUserId);

        FlashHelper::set('success', 'Preferências salvas com sucesso.');
        $this->redirect('/configuracoes');
    }
}
