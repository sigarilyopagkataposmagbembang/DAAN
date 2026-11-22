<section class="daan-auth-shell px-4 sm:px-6">
    <div class="daan-auth-card daan-card w-full max-w-md">
        <p class="text-sm font-semibold uppercase tracking-wide text-daan-blue">Join DAAN</p>
        <h1 class="mt-2 text-2xl font-semibold text-daan-ink">Create your account</h1>
        <p class="mt-2 text-sm text-slate-600">A registered account unlocks personalized learning features as they become available.</p>
        <form class="daan-form-stack mt-7" action="/register" method="post">
            <?= csrf_field() ?>
            <div>
                <label class="form-label" for="name">Full name</label>
                <input class="form-control" id="name" name="name" type="text" autocomplete="name" maxlength="120" required>
            </div>
            <div>
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="254" required>
            </div>
            <div>
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="10" aria-describedby="password-help" required>
                <p id="password-help" class="daan-field-help mt-2">Use at least 10 characters.</p>
            </div>
            <button class="daan-button daan-button-primary w-full" type="submit">Create account</button>
        </form>
        <p class="mt-6 text-center text-sm text-slate-600">Already registered? <a class="font-semibold text-daan-blue" href="/login">Sign in</a></p>
    </div>
</section>
