<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Recuperação de Senha
 */
?>
<div class="auth-header" style="margin-bottom: 1.5rem;">
    <h2 style="font-size: 1.35rem; font-weight: 700; color: var(--symo-on-surface, #1a1c1c); margin: 0 0 0.35rem 0;">
        Recuperação de Senha
    </h2>
    <p style="font-size: 0.9rem; color: var(--symo-outline, #7b7489); margin: 0;">
        Informe seu e-mail para receber um link seguro de redefinição de acesso.
    </p>
</div>

<form action="<?= BASE_URL ?>/esqueci-senha" method="POST" autocomplete="on">
    <?= CsrfHelper::inputField() ?>

    <div style="margin-bottom: 1.5rem;">
        <label for="email" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--symo-on-surface, #1a1c1c); margin-bottom: 0.4rem;">
            E-mail cadastrado
        </label>
        <input
            type="email"
            id="email"
            name="email"
            required
            autofocus
            placeholder="seu.email@exemplo.com.br"
            class="auth-input"
        >
        <p style="font-size: 0.75rem; color: var(--symo-outline, #6b7280); margin: 0.4rem 0 0 0;">
            O link de redefinição será enviado para este e-mail e terá validade de 60 minutos.
        </p>
    </div>

    <button type="submit" class="auth-btn-primary" style="font-size: 0.95rem;">
        Enviar Link de Redefinição
    </button>
</form>

<div class="auth-footer-sep">
    <p style="font-size: 0.85rem; color: var(--symo-outline, #6b7280); margin: 0;">
        Lembrou da sua senha?
        <a href="<?= BASE_URL ?>/login" class="auth-link">
            Voltar para o Login
        </a>
    </p>
</div>
