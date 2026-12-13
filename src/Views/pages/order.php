<?php
// Order confirmation / detail page for the customer who placed it.
$statusLabels = App\Repositories\OrderRepository::STATUSES + ['paid' => 'E paguar'];
?>
<section class="page-hero compact light-hero">
    <span class="kicker dark">Porosia <?= e($order['order_number']); ?></span>
    <h1><?= $justPlaced ? 'Faleminderit, porosia u pranua.' : 'Detajet e porosise'; ?></h1>
    <p><?= $justPlaced
        ? 'Do te te telefonojme ne ' . e($order['customer_phone']) . ' per ta konfirmuar dergesen.'
        : 'Bere me ' . e(date('d.m.Y', strtotime($order['created_at']))) . '.'; ?></p>
</section>

<section class="cart-layout order-layout">
    <div>
        <div class="order-status-row">
            <span class="status-pill status-<?= e($order['status']); ?>"><?= e($statusLabels[$order['status']] ?? $order['status']); ?></span>
            <span>Pagesa ne dorezim</span>
        </div>
        <table class="order-table">
            <thead><tr><th>Produkti</th><th>Sasia</th><th>Cmimi</th><th>Totali</th></tr></thead>
            <tbody>
            <?php foreach ($order['items'] as $item): ?>
                <tr>
                    <td>
                        <?php if ($item['slug']): ?><a href="<?= e(url('product/' . $item['slug'])); ?>"><?= e($item['product_name']); ?></a><?php else: ?><?= e($item['product_name']); ?><?php endif; ?>
                        <small><?= e($item['model']); ?></small>
                    </td>
                    <td><?= (int) $item['quantity']; ?></td>
                    <td>$<?= money($item['unit_price']); ?></td>
                    <td>$<?= money($item['line_total']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <dl class="order-address">
            <div><dt>Dergesa</dt><dd><?= e($order['customer_name']); ?><br><?= e($order['shipping_address']); ?><br><?= e($order['city'] ?? ''); ?></dd></div>
            <div><dt>Kontakti</dt><dd><?= e($order['customer_email']); ?><br><?= e($order['customer_phone']); ?></dd></div>
            <?php if (!empty($order['notes'])): ?><div><dt>Shenimi</dt><dd><?= e($order['notes']); ?></dd></div><?php endif; ?>
        </dl>
    </div>
    <aside class="order-summary">
        <h2>Totali</h2>
        <div><span>Nentotali</span><strong>$<?= money($order['subtotal']); ?></strong></div>
        <div><span>Transporti</span><strong><?= (float) $order['shipping_total'] > 0 ? '$' . money($order['shipping_total']) : 'Falas'; ?></strong></div>
        <div class="summary-total"><span>Per t'u paguar</span><strong>$<?= money($order['grand_total']); ?></strong></div>
        <?php if (is_authenticated()): ?>
            <a class="button button-dark full" href="<?= e(url('account/orders')); ?>">Porosite e mia</a>
        <?php else: ?>
            <a class="button button-dark full" href="<?= e(url('shop')); ?>">Vazhdo te koleksioni</a>
        <?php endif; ?>
    </aside>
</section>
