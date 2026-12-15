<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Confirmação de E-mail (Código de 6 dígitos)
 */
?>
<div class="auth-header" style="margin-bottom: 1.5rem; text-align: center;">
    <div class="auth-verify-badge">
        ✉️
    </div>
    <h2 style="font-size: 1.35rem; font-weight: 700; color: var(--symo-on-surface, #1a1c1c); margin: 0 0 0.35rem 0;">
        Verifique seu E-mail
    </h2>
    <p style="font-size: 0.9rem; color: var(--symo-outline, #6b7280); margin: 0; line-height: 1.4;">
        Enviamos um código de 6 dígitos para:<br>
        <strong style="color: var(--symo-on-surface, #1a1c1c);"><?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
    </p>
</div>

<form action="<?= BASE_URL ?>/verificar-email" method="POST" autocomplete="off">
    <?= CsrfHelper::inputField() ?>

    <div style="margin-bottom: 1.5rem;">
        <label for="codigo" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--symo-on-surface, #1a1c1c); margin-bottom: 0.5rem; text-align: center;">
            Digite o código de 6 dígitos
        </label>
        <input 
            type="text" 
            id="codigo" 
            name="codigo" 
            maxlength="6" 
            inputmode="numeric" 
            pattern="[0-9]{6}" 
            required 
            autofocus 
            autocomplete="one-time-code"
            data-msg-pattern="Digite os 6 dígitos numéricos enviados para o seu e-mail."
            placeholder="000000"
            class="auth-input auth-input-code"
            oninput="this.value = this.value.replace(/[^0-9]/g, '');"
        >
        <p style="font-size: 0.75rem; color: var(--symo-outline, #6b7280); text-align: center; margin: 0.4rem 0 0 0;">
            O código é válido por 15 minutos.
        </p>
    </div>

    <button type="submit" class="auth-btn-primary" style="font-size: 0.95rem;">
        Confirmar Código
    </button>
</form>

<div class="auth-footer-sep">
    <p style="font-size: 0.85rem; color: var(--symo-outline, #6b7280); margin: 0 0 0.5rem 0;">
        Não recebeu o e-mail ou o código expirou?
    </p>
    <form action="<?= BASE_URL ?>/verificar-email/reenviar" method="POST" style="margin: 0; display: inline-block;">
        <?= CsrfHelper::inputField() ?>
        <button 
            type="submit" 
            class="auth-link"
            style="background: none; border: none; padding: 0; font-size: 0.85rem; font-weight: 700; cursor: pointer; text-decoration: underline;"
        >
            Reenviar novo código
        </button>
    </form>
</div>

<div style="margin-top: 1.25rem; text-align: center;">
    <a href="<?= BASE_URL ?>/login" style="font-size: 0.85rem; color: var(--symo-outline, #6b7280); text-decoration: none;">
        ← Voltar para o Login
    </a>
</div>
