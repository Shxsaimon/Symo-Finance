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
