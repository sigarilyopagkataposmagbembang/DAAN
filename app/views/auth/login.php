<section class="daan-auth-shell px-4 sm:px-6">
    <div class="daan-auth-card daan-card w-full max-w-md">
        <p class="text-sm font-semibold uppercase tracking-wide text-daan-blue">Welcome back</p>
        <h1 class="mt-2 text-2xl font-semibold text-daan-ink">Sign in to DAAN</h1>
        <p class="mt-2 text-sm text-slate-600">Access your learning workspace.</p>
        <form class="daan-form-stack mt-7" action="/login" method="post">
            <?= csrf_field() ?>
            <div>
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
            </div>
            <div>
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button class="daan-button daan-button-primary w-full" type="submit">Sign in</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-600">New to DAAN? <a class="font-semibold text-daan-blue" href="/register">Create an account</a></p>
        <?php
        $environment = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production';
        ?>
        <?php if ($environment === 'development'): ?>
            <details class="mt-5 border-top pt-4">
                <summary class="cursor-pointer text-sm font-semibold text-daan-ink">Development demo accounts</summary>
                <div class="mt-3 grid gap-2 text-xs text-slate-600">
                    <div><strong>Learner:</strong> student@daan.local</div>
                    <div><strong>Administrator:</strong> admin@daan.local</div>
                    <div><strong>Course manager:</strong> course@daan.local</div>
                    <div><strong>Driving instructor:</strong> drive@daan.local</div>
                    <div><strong>Mentor:</strong> mentor@daan.local</div>
                    <div class="mt-1"><strong>Password for all:</strong> DAAN2026!</div>
                </div>
            </details>
        <?php endif; ?>
    </div>
</section>
