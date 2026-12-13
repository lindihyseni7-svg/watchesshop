<?php
// Admin order detail: items, customer, and the allowed status transitions.
$statusLabels = App\Repositories\OrderRepository::STATUSES + ['paid' => 'E paguar'];
$actionLabels = [
    'processing' => 'Konfirmo dhe pergatit',
    'shipped' => 'Shenoje si te derguar',
    'completed' => 'Shenoje si te dorezuar',
    'cancelled' => 'Anulo porosine',
];
?>
<section class="admin-shell">
    <?php require VIEW_PATH . '/components/admin-nav.php'; ?>
    <div class="admin-workspace">
        <header class="admin-page-header">
            <div>
                <span class="kicker dark"><a href="<?= e(url('admin/orders')); ?>">Porosite</a></span>
                <h1><?= e($order['order_number']); ?></h1>
                <p><?= e(date('d.m.Y H:i', strtotime($order['created_at']))); ?> &middot; <span class="status-pill status-<?= e($order['status']); ?>"><?= e($statusLabels[$order['status']] ?? $order['status']); ?></span></p>
            </div>
            <?php if ($nextStatuses): ?>
                <form method="post" action="<?= e(url('admin/orders/' . $order['id'] . '/status')); ?>" class="status-form" <?= is_demo_admin() ? 'data-demo-operation' : ''; ?>>
                    <input type="hidden" name="_token" value="<?= e(csrf_token()); ?>">
                    <?php foreach ($nextStatuses as $status): ?>
                        <button class="button <?= $status === 'cancelled' ? 'button-outline-danger' : 'button-dark'; ?>" type="submit" name="status" value="<?= e($status); ?>"
                            <?= $status === 'cancelled' ? 'data-confirm="Anulo porosine? Stoku kthehet ne katalog."' : ''; ?>>
                            <?= e($actionLabels[$status] ?? $statusLabels[$status]); ?>
                        </button>
                    <?php endforeach; ?>
                </form>
            <?php endif; ?>
        </header>

        <div class="admin-order-grid">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Produkti</th><th>Modeli</th><th>Cmimi</th><th>Sasia</th><th>Totali</th></tr></thead>
                    <tbody>
                    <?php foreach ($order['items'] as $item): ?>
                        <tr>
                            <td><?= e($item['product_name']); ?></td>
                            <td><?= e($item['model']); ?></td>
                            <td>$<?= money($item['unit_price']); ?></td>
                            <td><?= (int) $item['quantity']; ?></td>
                            <td>$<?= money($item['line_total']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4">Nentotali</td><td>$<?= money($order['subtotal']); ?></td></tr>
                        <tr><td colspan="4">Transporti</td><td>$<?= money($order['shipping_total']); ?></td></tr>
                        <tr><th colspan="4">Totali</th><th>$<?= money($order['grand_total']); ?></th></tr>
                    </tfoot>
                </table>
            </div>
            <dl class="admin-order-customer">
                <div><dt>Klienti</dt><dd><?= e($order['customer_name']); ?><?= $order['user_id'] ? ' <small>(llogari #' . (int) $order['user_id'] . ')</small>' : ' <small>(mysafir)</small>'; ?></dd></div>
                <div><dt>Kontakti</dt><dd><a href="mailto:<?= e($order['customer_email']); ?>"><?= e($order['customer_email']); ?></a><br><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $order['customer_phone'])); ?>"><?= e($order['customer_phone']); ?></a></dd></div>
                <div><dt>Adresa</dt><dd><?= e($order['shipping_address']); ?><br><?= e($order['city'] ?? ''); ?></dd></div>
                <div><dt>Pagesa</dt><dd>Ne dorezim</dd></div>
                <?php if (!empty($order['notes'])): ?><div><dt>Shenimi</dt><dd><?= nl2br(e($order['notes'])); ?></dd></div><?php endif; ?>
            </dl>
        </div>
    </div>
</section>
