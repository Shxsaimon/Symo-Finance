<?php
declare(strict_types=1);

defined('APP_RUNNING') or die('Acesso direto proibido.');

/**
 * Symo — View de Autocadastro (Criar Conta)
 */
?>
<div class="auth-header" style="margin-bottom: 1.5rem;">
    <h2 style="font-size: 1.35rem; font-weight: 700; color: var(--symo-on-surface, #1a1c1c); margin: 0 0 0.35rem 0;">
        Criar Conta
    </h2>
    <p style="font-size: 0.9rem; color: var(--symo-outline, #7b7489); margin: 0;">
        Cadastre-se para começar a organizar suas finanças no Symo.
    </p>
</div>

<form action="<?= BASE_URL ?>/registrar" method="POST" autocomplete="on">
    <?= CsrfHelper::inputField() ?>

    <div style="margin-bottom: 1.25rem;">
        <label for="nome" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--symo-on-surface, #1a1c1c); margin-bottom: 0.4rem;">
            Nome completo
        </label>
        <input
            type="text"
            id="nome"
            name="nome"
            value="<?= htmlspecialchars($oldNome ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
            autofocus
            minlength="3"
            autocomplete="name"
            placeholder="Seu nome completo"
            class="auth-input"
        >
    </div>

    <div style="margin-bottom: 1.25rem;">
        <label for="email" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--symo-on-surface, #1a1c1c); margin-bottom: 0.4rem;">
            E-mail
        </label>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= htmlspecialchars($oldEmail ?? '', ENT_QUOTES, 'UTF-8') ?>"
            required
            autocomplete="email"
            placeholder="seu.email@exemplo.com.br"
            class="auth-input"
        >
    </div>

    <div style="margin-bottom: 1.25rem;">
        <label for="senha" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--symo-on-surface, #1a1c1c); margin-bottom: 0.4rem;">
            Senha
        </label>
        <input
            type="password"
            id="senha"
            name="senha"
            required
            minlength="8"
            pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
            autocomplete="new-password"
            title="Mínimo de 8 caracteres, incluindo letras e números"
            data-msg-pattern="A senha deve ter pelo menos 8 caracteres, com letras e números."
            placeholder="Mínimo 8 caracteres, com letras e números"
            class="auth-input"
        >
    </div>

    <div style="margin-bottom: 1.25rem;">
        <label for="senha_confirmacao" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--symo-on-surface, #1a1c1c); margin-bottom: 0.4rem;">
            Confirmar senha
        </label>
        <input
            type="password"
            id="senha_confirmacao"
            name="senha_confirmacao"
            required
            minlength="8"
            autocomplete="new-password"
            data-match="#senha"
            data-msg-match="As senhas digitadas não conferem."
            placeholder="Repita a senha informada"
            class="auth-input"
        >
    </div>

    <button type="submit" class="auth-btn-primary" style="margin-top: 0.5rem;">
        Criar minha conta
    </button>
</form>

<div style="display: flex; align-items: center; margin: 1.25rem 0 1rem 0;">
    <div class="auth-divider-line"></div>
    <span style="padding: 0 0.75rem; color: var(--symo-outline, #6b7280); font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">ou</span>
    <div class="auth-divider-line"></div>
</div>

<a href="<?= BASE_URL ?>/auth/google" class="auth-btn-google">
    <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg">
        <path d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.616z" fill="#4285F4"/>
        <path d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332C2.438 15.983 5.482 18 9 18z" fill="#34A853"/>
        <path d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957C.347 6.173 0 7.547 0 9s.348 2.827.957 4.039l3.007-2.332z" fill="#FBBC05"/>
        <path d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0 5.482 0 2.438 2.017.957 4.961L3.964 7.293C4.672 5.166 6.656 3.58 9 3.58z" fill="#EA4335"/>
    </svg>
    Cadastrar com o Google
</a>

<div style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--symo-outline, #6b7280);">
    Já tem uma conta?
    <a href="<?= BASE_URL ?>/login" class="auth-link">
        Entrar
    </a>
</div>
