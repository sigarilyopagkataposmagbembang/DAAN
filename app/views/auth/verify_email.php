<?php $hasValidToken = preg_match('/\A[a-f0-9]{64}\z/', $verificationToken) === 1; ?>
<section class="daan-auth-shell px-4 sm:px-6">
    <div class="daan-card daan-auth-card w-full max-w-md">
        <p class="daan-eyebrow">Email verification</p>
        <?php if ($hasValidToken): ?>
            <h1 class="mt-2 text-2xl font-semibold text-daan-ink">Confirm your new email</h1>
            <p class="mt-3 text-sm text-daan-text-secondary">Confirm the email change requested for your DAAN account. This link can be used once and expires after one hour.</p>
            <form class="mt-6" action="/verify-email" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($verificationToken) ?>">
                <button class="daan-button daan-button-primary w-full" type="submit">Confirm email address</button>
            </form>
        <?php else: ?>
            <h1 class="mt-2 text-2xl font-semibold text-daan-ink">Invalid verification link</h1>
            <p class="mt-3 text-sm text-daan-text-secondary">This link is incomplete or invalid. Sign in to your account and request a new email change link.</p>
            <a class="daan-button daan-button-secondary mt-6" href="/login">Go to sign in</a>
        <?php endif; ?>
    </div>
</section>
