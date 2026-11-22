</main>
<?php if (!is_array($_SESSION['user'] ?? null)): ?>
<footer class="daan-footer daan-footer-public">
    <div class="daan-footer-inner daan-footer-columns">
        <div class="daan-footer-brand">
            <a href="/" class="daan-brand">
                <span class="daan-brand-mark" aria-hidden="true"><i data-lucide="route"></i></span>
                <span>DAAN</span>
            </a>
            <p>An independent companion for driver information and education in the Philippines.</p>
        </div>
        <nav class="daan-footer-group" aria-label="Explore DAAN">
            <h2>Explore</h2>
            <a href="/about">About DAAN</a>
            <a href="/#features">What DAAN offers</a>
            <a href="/#faq">Frequently asked questions</a>
        </nav>
        <nav class="daan-footer-group" aria-label="Driver resources">
            <h2>Driver resources</h2>
            <a href="/information">Driving information</a>
            <a href="/licensing">Licensing guidance</a>
            <a href="/#learning-resources">Learning resources</a>
        </nav>
        <nav class="daan-footer-group" aria-label="Your account">
            <h2>Your account</h2>
            <a href="/login">Sign in</a>
            <a href="/register">Create an account</a>
            <p>Privacy and terms information is being prepared.</p>
        </nav>
    </div>
    <div class="daan-footer-bottom">
        <div class="daan-footer-bottom-inner">
            <p>&copy; <?= date('Y') ?> DAAN. Driver information and education for safer journeys.</p>
            <p>DAAN is independent and is not an official government website or replacement for official LTO services.</p>
        </div>
    </div>
</footer>
<?php else: ?>
<footer class="daan-footer daan-footer-account">
    <div class="daan-footer-inner mx-auto max-w-7xl px-4 text-sm text-slate-500 sm:px-6 lg:px-8">
        <p>&copy; <?= date('Y') ?> DAAN. Driver information and education for safer journeys.</p>
        <p>DAAN is independent and is not an official LTMS service.</p>
    </div>
</footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js" defer></script>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
