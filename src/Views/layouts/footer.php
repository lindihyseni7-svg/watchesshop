<?php // Shared footer, support links, newsletter form and global toast target. ?>
</main>

<?php if (str_starts_with(request_path(), '/admin')): ?>
<div class="toast" data-toast role="status" aria-live="polite"></div>
</body>
</html>
<?php return; ?>
<?php endif; ?>

<footer class="store-footer">
    <div class="footer-main">
        <div class="footer-intro">
            <a class="wordmark footer-wordmark" href="<?= e(url()); ?>">
                <span class="wordmark-symbol">W</span>
                <span>WATCHES <small>PRISHTINA</small></span>
            </a>
            <p>Koha e mire nuk matet vetem. Ajo zgjidhet me kujdes.</p>
        </div>

        <div class="footer-column">
            <h3>Koleksioni</h3>
            <a href="<?= e(url('shop?sort=newest')); ?>">Te rejat</a>
            <a href="<?= e(url('shop?sort=popular')); ?>">Me te kerkuarat</a>
            <a href="<?= e(url('shop?discount=1&sort=discount_desc')); ?>">Me zbritje</a>
            <a href="<?= e(url('favorites')); ?>">Lista e deshirave</a>
        </div>

        <div class="footer-column">
            <h3>Watches Prishtina</h3>
            <a href="<?= e(url('about')); ?>">Rreth nesh</a>
            <a href="<?= e(url('contact')); ?>">Na kontakto</a>
            <a href="<?= e(url('faq')); ?>">Pyetje te shpeshta</a>
            <a href="<?= e(url('blog')); ?>">Blog</a>
            <a href="<?= e(url('sell-watch')); ?>">Shit oren tende</a>
            <a href="<?= e(url(is_authenticated() ? 'account/orders' : 'login')); ?>"><?= is_authenticated() ? 'Porosite e mia' : 'Llogaria ime'; ?></a>
        </div>

        <div class="footer-column newsletter">
            <h3>Koha per lajme te mira</h3>
            <p>Koleksione te reja dhe oferta private, direkt ne email.</p>
            <form class="newsletter-form" method="post" action="<?= e(url('newsletter')); ?>" data-newsletter-form>
                <input type="hidden" name="_token" value="<?= e(csrf_token()); ?>">
                <input class="hp-field" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                <label class="sr-only" for="newsletter-email">Email</label>
                <input id="newsletter-email" name="email" type="email" placeholder="Email adresa" required>
                <button class="icon-button" type="submit" aria-label="Regjistrohu"><i data-lucide="arrow-right"></i></button>
            </form>
        </div>
    </div>

    <div class="footer-bottom">
        <span>&copy; <?= date('Y'); ?> Watches Prishtina</span>
        <span>Prishtine, Kosove</span>
        <span class="developer-credit">Zhvilluar nga <strong>Arlind Hyseni</strong> <a href="https://www.arlindhyseni.online" target="_blank" rel="noopener">www.arlindhyseni.online</a></span>
        <span>Pagesa ne dorezim</span>
    </div>

    <a class="back-to-top" href="#top" data-back-to-top aria-label="Kthehu ne fillim te faqes">
        <span>Lart</span>
        <i data-lucide="arrow-up"></i>
    </a>
</footer>

<div class="toast" data-toast role="status" aria-live="polite"></div>
</body>
</html>
