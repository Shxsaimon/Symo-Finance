<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Preferências do Usuário (settings/index.php)
 */
$csrfToken = CsrfHelper::generateToken();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--symo-on-surface);">Configurações</h1>
        <p class="text-muted mb-0">Preferências pessoais de exibição, formatação numérica e paginação.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-12">
        <!-- Preferências Pessoais de Exibição -->
        <div class="symo-card shadow-sm border-0 p-4">
            <h5 class="fw-bold mb-3" style="color: var(--symo-primary-brand);">
                <i class="bi bi-sliders me-2"></i>Preferências de Exibição
            </h5>

            <form action="<?= BASE_URL ?>/configuracoes/salvar" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="simbolo_moeda" class="form-label fw-semibold">Símbolo da Moeda</label>
                        <input type="text" class="form-control" id="simbolo_moeda" name="simbolo_moeda" value="<?= htmlspecialchars((string)($settings['simbolo_moeda'] ?? 'R$'), ENT_QUOTES, 'UTF-8') ?>" required maxlength="5">
                    </div>
                    <div class="col-md-4">
                        <label for="separador_decimal" class="form-label fw-semibold">Separador Decimal</label>
                        <select class="form-select" id="separador_decimal" name="separador_decimal">
                            <option value="," <?= (($settings['separador_decimal'] ?? ',') === ',') ? 'selected' : '' ?>>Vírgula (,)</option>
                            <option value="." <?= (($settings['separador_decimal'] ?? ',') === '.') ? 'selected' : '' ?>>Ponto (.)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="separador_milhar" class="form-label fw-semibold">Separador de Milhar</label>
                        <select class="form-select" id="separador_milhar" name="separador_milhar">
                            <option value="." <?= (($settings['separador_milhar'] ?? '.') === '.') ? 'selected' : '' ?>>Ponto (.)</option>
                            <option value="," <?= (($settings['separador_milhar'] ?? '.') === ',') ? 'selected' : '' ?>>Vírgula (,)</option>
                            <option value=" " <?= (($settings['separador_milhar'] ?? '.') === ' ') ? 'selected' : '' ?>>Espaço ( )</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="registros_por_pagina" class="form-label fw-semibold">Registros por Página (Paginação)</label>
                    <select class="form-select" id="registros_por_pagina" name="registros_por_pagina">
                        <option value="15" <?= (((int)($settings['registros_por_pagina'] ?? 25)) === 15) ? 'selected' : '' ?>>15 itens</option>
                        <option value="25" <?= (((int)($settings['registros_por_pagina'] ?? 25)) === 25) ? 'selected' : '' ?>>25 itens</option>
                        <option value="50" <?= (((int)($settings['registros_por_pagina'] ?? 25)) === 50) ? 'selected' : '' ?>>50 itens</option>
                        <option value="100" <?= (((int)($settings['registros_por_pagina'] ?? 25)) === 100) ? 'selected' : '' ?>>100 itens</option>
                    </select>
                </div>

                <?php $temaAtual = (string) ($settings['tema'] ?? 'sistema'); ?>
                <div class="mb-4">
                    <label class="form-label fw-semibold d-block mb-2">Tema da Interface</label>
                    <div class="row g-3" role="radiogroup" aria-label="Tema da Interface">
                        <div class="col-md-4">
                            <input class="visually-hidden symo-theme-option-input" type="radio" name="tema" id="temaClaro" value="claro" <?= $temaAtual === 'claro' ? 'checked' : '' ?>>
                            <label class="symo-theme-option-card" for="temaClaro">
                                <span class="symo-theme-option-icon"><i class="bi bi-sun-fill"></i></span>
                                <span>
                                    <span class="d-block fw-semibold">Claro</span>
                                    <small class="text-muted">Superfícies claras de alto brilho</small>
                                </span>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <input class="visually-hidden symo-theme-option-input" type="radio" name="tema" id="temaEscuro" value="escuro" <?= $temaAtual === 'escuro' ? 'checked' : '' ?>>
                            <label class="symo-theme-option-card" for="temaEscuro">
                                <span class="symo-theme-option-icon"><i class="bi bi-moon-stars-fill"></i></span>
                                <span>
                                    <span class="d-block fw-semibold">Escuro</span>
                                    <small class="text-muted">Grafite confortável para baixa luz</small>
                                </span>
                            </label>
                        </div>
                        <div class="col-md-4">
                            <input class="visually-hidden symo-theme-option-input" type="radio" name="tema" id="temaSistema" value="sistema" <?= $temaAtual === 'sistema' ? 'checked' : '' ?>>
                            <label class="symo-theme-option-card" for="temaSistema">
                                <span class="symo-theme-option-icon"><i class="bi bi-circle-half"></i></span>
                                <span>
                                    <span class="d-block fw-semibold">Automático</span>
                                    <small class="text-muted">Segue o sistema (<span id="symoAutoThemeState">Sistema</span>)</small>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-symo-primary">
                        <i class="bi bi-check2-circle me-1"></i>Salvar Preferências
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

