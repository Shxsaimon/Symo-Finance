<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — Componentes Globais de Feedback e Confirmação
 *
 * Renderiza o contêiner de Toasts flutuantes (topo centralizado, Top Layer)
 * e o modal nativo de confirmação (<dialog>) compartilhados por todas as telas.
 */
?>
<!-- Região Global de Toasts Flutuantes (Topo Centralizado) -->
<div id="symoToastRegion" class="symo-toast-region" popover="manual" role="region" aria-label="Notificações"></div>
<p class="visually-hidden">Anúncios de notificações</p>
<div id="symoLiveRegion" class="visually-hidden" aria-live="polite" aria-atomic="true"></div>

<!-- Modal Nativo Global de Confirmação do Symo (<dialog>) -->
<dialog id="symoConfirmDialog" class="symo-confirm-dialog" closedby="any" aria-labelledby="symoConfirmTitle" aria-describedby="symoConfirmMessage">
    <form method="dialog" class="symo-confirm-card">
        <div class="symo-confirm-body">
            <div class="symo-confirm-icon symo-confirm-icon-danger" id="symoConfirmIconWrap" aria-hidden="true">
                <i class="bi bi-exclamation-triangle-fill" id="symoConfirmIcon"></i>
            </div>
            <div class="symo-confirm-copy">
                <h1 class="symo-confirm-title" id="symoConfirmTitle">Confirmar ação</h1>
                <p class="symo-confirm-message" id="symoConfirmMessage"></p>
            </div>
        </div>
        <div class="symo-confirm-actions">
            <button type="submit" value="cancel" class="symo-confirm-btn-cancel" id="symoConfirmCancelBtn" autofocus>
                Cancelar
            </button>
            <button type="submit" value="confirm" class="symo-confirm-btn-ok symo-confirm-btn-danger" id="symoConfirmOkBtn">
                Confirmar
            </button>
        </div>
    </form>
</dialog>

<!-- Modal Nativo Global de Seleção de Mês/Ano do Symo (<dialog>) -->
<dialog id="symoMonthPickerDialog" class="symo-confirm-dialog symo-month-picker-dialog" closedby="any" aria-labelledby="symoMonthPickerTitle">
    <div class="symo-confirm-card symo-month-picker-card">
        <div class="symo-month-picker-header">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="symo-month-picker-icon" aria-hidden="true">
                    <i class="bi bi-calendar3"></i>
                </span>
                <h1 class="symo-month-picker-title mb-0" id="symoMonthPickerTitle">Selecionar período</h1>
            </div>
            <button type="button" class="symo-month-picker-close" id="symoMonthPickerCloseBtn" aria-label="Fechar seletor de período">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <div class="symo-month-picker-body">
            <div class="symo-month-picker-year-bar">
                <button type="button" class="symo-month-picker-year-btn" id="symoMonthPickerPrevYear" aria-label="Ano anterior">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <span class="symo-month-picker-year-label tabular-nums" id="symoMonthPickerYearLabel" aria-live="polite"></span>
                <button type="button" class="symo-month-picker-year-btn" id="symoMonthPickerNextYear" aria-label="Próximo ano">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
            <div class="symo-month-picker-grid" id="symoMonthPickerGrid" role="group" aria-label="Meses do ano">
                <?php
                    $symoPickerMeses = [
                        1 => ['Jan', 'Janeiro'], 2 => ['Fev', 'Fevereiro'], 3 => ['Mar', 'Março'],
                        4 => ['Abr', 'Abril'],   5 => ['Mai', 'Maio'],      6 => ['Jun', 'Junho'],
                        7 => ['Jul', 'Julho'],   8 => ['Ago', 'Agosto'],    9 => ['Set', 'Setembro'],
                        10 => ['Out', 'Outubro'], 11 => ['Nov', 'Novembro'], 12 => ['Dez', 'Dezembro'],
                    ];
                    foreach ($symoPickerMeses as $numMes => [$siglaMes, $nomeMes]):
                ?>
                    <button type="button" class="symo-month-picker-cell" data-picker-month="<?= $numMes ?>" aria-label="<?= $nomeMes ?>">
                        <span><?= $siglaMes ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="symo-month-picker-footer">
            <button type="button" class="symo-month-picker-today-btn" id="symoMonthPickerTodayBtn">
                <i class="bi bi-calendar-check" aria-hidden="true"></i>
                <span>Mês atual</span>
            </button>
            <button type="button" class="symo-confirm-btn-cancel" id="symoMonthPickerCancelBtn">
                Cancelar
            </button>
        </div>
    </div>
</dialog>
