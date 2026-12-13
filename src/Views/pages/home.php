<?php
// Homepage: hero, best sellers, brands, live offers, sell-your-watch service and new arrivals.
?>
<section class="home-hero image-hero" style="background-image: url('<?= e(asset('images/hero-watches.webp')); ?>');">
    <div class="hero-overlay"></div>
    <div class="hero-copy">
        <span class="kicker">Watches Prishtina</span>
        <h1>Ora origjinale, te kontrolluara nje nga nje.</h1>
        <p>Rolex, Seiko, Bulova dhe brende te tjera, me garanci autenticiteti dhe dergese ne gjithe Kosoven.</p>
        <div class="hero-actions">
            <a class="button button-light" href="<?= e(url('shop')); ?>">Shfleto koleksionin <i data-lucide="arrow-up-right"></i></a>
            <a class="text-link light" href="<?= e(url('shop?discount=1&sort=discount_desc')); ?>">Shiko ofertat <i data-lucide="arrow-right"></i></a>
        </div>
    </div>
</section>

<section class="content-section">
    <div class="section-title-row">
        <div>
            <span class="kicker dark">Te zgjedhurat</span>
            <h2>Me te kerkuarat</h2>
        </div>
        <a class="text-link" href="<?= e(url('shop?sort=popular')); ?>">Shiko te gjitha <i data-lucide="arrow-right"></i></a>
    </div>
    <div class="product-grid">
        <?php foreach ($featured as $product) require VIEW_PATH . '/components/product-card.php'; ?>
    </div>
</section>

<section class="brand-index" aria-label="Brendet">
    <div class="brand-index-head">
        <span class="kicker dark">Brendet</span>
        <p><?= (int) $stats['products']; ?> modele nga <?= (int) $stats['brands']; ?> brende</p>
    </div>
    <ul>
        <?php foreach ($brands as $brand): ?>
            <li>
                <a href="<?= e(url('shop?brand=' . rawurlencode($brand['brand']))); ?>">
                    <span><?= e($brand['brand']); ?></span>
                    <small><?= (int) $brand['total']; ?></small>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<?php if ($offers): ?>
<section class="content-section offers-section">
    <div class="section-title-row">
        <div>
            <span class="kicker dark">Ofertat</span>
            <h2>Zbritje aktive</h2>
        </div>
        <a class="text-link" href="<?= e(url('shop?discount=1&sort=discount_desc')); ?>">Te gjitha ofertat <i data-lucide="arrow-right"></i></a>
    </div>
    <div class="product-grid">
        <?php foreach ($offers as $product) require VIEW_PATH . '/components/product-card.php'; ?>
    </div>
</section>
<?php endif; ?>

<section class="editorial-band">
    <div class="editorial-image">
        <img src="<?= e(safe_image('img/pikat.jpg')); ?>" alt="Ore e kontrolluar ne dyqan" loading="lazy">
    </div>
    <div class="editorial-copy">
        <span class="kicker">Si punojme</span>
        <h2>Cdo ore kontrollohet para se te dale ne shitje.</h2>
        <p>Verifikojme numrin serik, mekanizmin dhe gjendjen e kases. Cdo porosi vjen me dokumentet e ores dhe 14 dite kohe per kthim.</p>
        <a class="button button-outline-light" href="<?= e(url('about')); ?>">Rreth dyqanit <i data-lucide="arrow-right"></i></a>
    </div>
</section>

<section class="sell-band">
    <div class="sell-band-watch">
        <img src="<?= e(safe_image('img/release-watch-cutout.webp')); ?>" alt="Ore automatike me dial blu" loading="lazy">
    </div>
    <div class="sell-band-copy">
        <span class="kicker">Shit oren tende</span>
        <h2>Ke nje ore qe nuk e mban me?</h2>
        <p>Dergo brendin, referencen dhe disa foto. Te kthejme nje vleresim brenda nje dite pune, pa asnje detyrim.</p>
        <a class="button button-light" href="<?= e(url('sell-watch')); ?>">Kerko vleresim <i data-lucide="arrow-right"></i></a>
    </div>
</section>

<section class="content-section">
    <div class="section-title-row">
        <div>
            <span class="kicker dark">Sapo arriten</span>
            <h2>Te rejat</h2>
        </div>
        <a class="text-link" href="<?= e(url('shop?sort=newest')); ?>">Shiko koleksionin <i data-lucide="arrow-right"></i></a>
    </div>
    <div class="product-grid">
        <?php foreach ($newest as $product) require VIEW_PATH . '/components/product-card.php'; ?>
    </div>
</section>

<section class="service-strip">
    <article><i data-lucide="shield-check"></i><div><strong>Autenticitet i garantuar</strong><span>Kontroll i numrit serik dhe mekanizmit</span></div></article>
    <article><i data-lucide="truck"></i><div><strong>Transport falas mbi $300</strong><span>Dergese e siguruar ne gjithe Kosoven</span></div></article>
    <article><i data-lucide="rotate-ccw"></i><div><strong>14 dite kthim</strong><span>Ora kthehet ne gjendjen qe u dergua</span></div></article>
    <article><i data-lucide="headphones"></i><div><strong>Keshillim personal</strong><span>Na shkruaj per modelin qe po kerkon</span></div></article>
</section>
