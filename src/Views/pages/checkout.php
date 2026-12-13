<?php
// Checkout form: delivery details and cash-on-delivery order placement.
$errors = $errors ?? [];
$old = $old ?? [];
$field = static fn (string $name): string => e($old[$name] ?? '');
$error = static fn (string $name): string => isset($errors[$name]) ? '<small class="field-error">' . e($errors[$name]) . '</small>' : '';
?>
<section class="page-hero compact light-hero">
    <span class="kicker dark">Porosia</span>
    <h1>Te dhenat per dergese</h1>
    <p>Pagesa behet ne dorezim. Te telefonojme para se ta nisim porosine.</p>
</section>

<section class="cart-layout checkout-layout">
    <form class="contact-form checkout-form" method="post" action="<?= e(url('checkout')); ?>" novalidate>
        <input type="hidden" name="_token" value="<?= e(csrf_token()); ?>">
        <?php if (isset($errors['general'])): ?><div class="form-alert error"><?= e($errors['general']); ?></div><?php endif; ?>
        <?php if (!is_authenticated()): ?>
            <p class="checkout-account-hint">Ke llogari? <a href="<?= e(url('login')); ?>">Kycu</a> per t'i pare porosite me vone.</p>
        <?php endif; ?>
        <div class="form-row">
            <label>Emri dhe mbiemri<input type="text" name="name" value="<?= $field('name'); ?>" autocomplete="name" required maxlength="160"><?= $error('name'); ?></label>
            <label>Telefoni<input type="tel" name="phone" value="<?= $field('phone'); ?>" autocomplete="tel" placeholder="+383 44 123 456" required><?= $error('phone'); ?></label>
        </div>
        <label>Email<input type="email" name="email" value="<?= $field('email'); ?>" autocomplete="email" required><?= $error('email'); ?></label>
        <div class="form-row">
            <label>Adresa<input type="text" name="address" value="<?= $field('address'); ?>" autocomplete="street-address" required maxlength="255"><?= $error('address'); ?></label>
            <label>Qyteti<input type="text" name="city" value="<?= $field('city'); ?>" autocomplete="address-level2" required maxlength="120"><?= $error('city'); ?></label>
        </div>
        <label>Shenim per dergesen (opsional)<textarea name="notes" rows="3" maxlength="1000"><?= $field('notes'); ?></textarea><?= $error('notes'); ?></label>
        <fieldset class="payment-option">
            <legend>Pagesa</legend>
            <label><input type="radio" name="payment_method" value="cash_on_delivery" checked> Para ne dore ne dorezim</label>
        </fieldset>
        <button class="button button-dark" type="submit">Konfirmo porosine <i data-lucide="check"></i></button>
    </form>

    <aside class="order-summary">
        <h2>Permbledhja</h2>
        <ul class="summary-items">
            <?php foreach ($cart['items'] as $item): ?>
                <li>
                    <span><?= e($item['product']['emri']); ?> <em>&times; <?= (int) $item['quantity']; ?></em></span>
                    <strong>$<?= money($item['subtotal']); ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <div><span>Nentotali</span><strong>$<?= money($cart['total']); ?></strong></div>
        <div><span>Transporti</span><strong><?= $cart['shipping'] > 0 ? '$' . money($cart['shipping']) : 'Falas'; ?></strong></div>
        <div class="summary-total"><span>Totali</span><strong>$<?= money($cart['grand_total']); ?></strong></div>
        <a class="text-link" href="<?= e(url('cart')); ?>"><i data-lucide="arrow-left"></i> Ndrysho shporten</a>
    </aside>
</section>
