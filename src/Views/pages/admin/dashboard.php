<?php
// Administrator overview with counts from all managed modules.
$modules = [
    ['key' => 'products', 'label' => 'Produkte', 'icon' => 'watch', 'route' => 'products'],
    ['key' => 'users', 'label' => 'Perdorues', 'icon' => 'users', 'route' => 'users'],
    ['key' => 'brands', 'label' => 'Brende', 'icon' => 'badge', 'route' => 'brands'],
    ['key' => 'categories', 'label' => 'Kategori', 'icon' => 'layers-3', 'route' => 'categories'],
    ['key' => 'offers', 'label' => 'Oferta', 'icon' => 'badge-percent', 'route' => 'offers'],
    ['key' => 'messages', 'label' => 'Mesazhe', 'icon' => 'mail', 'route' => 'messages'],
    ['key' => 'newsletter', 'label' => 'Newsletter', 'icon' => 'send', 'route' => 'newsletter'],
    ['key' => 'watch_sale_requests', 'label' => 'Shitje orash', 'icon' => 'hand-coins', 'route' => 'watch-sale-requests'],
];
?>
<section class="admin-shell">
    <?php require VIEW_PATH . '/components/admin-nav.php'; ?>
    <div class="admin-workspace">
        <header class="admin-page-header">
            <div><span class="kicker dark">Watches Prishtina</span><h1>Dashboard</h1><p>Porosite, stoku dhe kerkesat e klienteve.</p></div>
            <?php if (can_mutate_admin()): ?>
                <a class="button button-dark" href="<?= e(url('admin/products/create')); ?>"><i data-lucide="plus"></i> Shto produkt</a>
            <?php else: ?>
                <button class="button button-dark" type="button" data-demo-disabled><i data-lucide="lock"></i> Vetem shikim</button>
            <?php endif; ?>
        </header>
        <?php if (is_demo_admin()): ?>
            <div class="admin-demo-banner">
                <i data-lucide="shield-alert"></i>
                <div>
                    <strong>Llogari demo</strong>
                    <span>Kjo llogari eshte vetem per te shikuar panelin. Ndryshimet jane te bllokuara per te mbrojtur te dhenat e projektit.</span>
                </div>
            </div>
        <?php endif; ?>
        <div class="admin-kpis">
            <div><span>Te ardhurat</span><strong>$<?= money($sales['revenue']); ?></strong><small>pa porosite e anuluara</small></div>
            <div><span>Porosi</span><strong><?= (int) $sales['orders']; ?></strong><small>gjithsej</small></div>
            <div class="<?= $sales['pending'] ? 'attention' : ''; ?>"><span>Ne pritje</span><strong><?= (int) $sales['pending']; ?></strong><small>presin konfirmim</small></div>
            <div class="<?= $lowStock ? 'attention' : ''; ?>"><span>Stok i ulet</span><strong><?= count($lowStock); ?></strong><small>3 cope ose me pak</small></div>
        </div>

        <div class="admin-dashboard-columns">
            <section class="admin-panel">
                <header><h2>Porosite e fundit</h2><a href="<?= e(url('admin/orders')); ?>">Te gjitha</a></header>
                <?php if ($recentOrders): ?>
                    <table class="admin-table compact">
                        <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><a class="admin-link" href="<?= e(url('admin/orders/' . $order['id'])); ?>"><?= e($order['order_number']); ?></a></td>
                                <td><?= e($order['customer_name']); ?></td>
                                <td>$<?= money($order['grand_total']); ?></td>
                                <td><span class="status-pill status-<?= e($order['status']); ?>"><?= e((App\Repositories\OrderRepository::STATUSES + ['paid' => 'E paguar'])[$order['status']] ?? $order['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="admin-empty">Ende nuk ka porosi.</p>
                <?php endif; ?>
            </section>
            <section class="admin-panel">
                <header><h2>Stok i ulet</h2><a href="<?= e(url('admin/products')); ?>">Produktet</a></header>
                <?php if ($lowStock): ?>
                    <ul class="admin-stock-list">
                        <?php foreach ($lowStock as $item): ?>
                            <li>
                                <a href="<?= e(url('admin/products/' . $item['id'] . '/edit')); ?>"><?= e($item['emri']); ?> <small><?= e($item['modeli']); ?></small></a>
                                <strong class="<?= (int) $item['stock'] === 0 ? 'out' : ''; ?>"><?= (int) $item['stock']; ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="admin-empty">Te gjitha produktet kane stok.</p>
                <?php endif; ?>
            </section>
        </div>

        <div class="admin-metric-grid">
            <?php foreach ($modules as $module): ?>
                <article>
                    <i data-lucide="<?= e($module['icon']); ?>"></i>
                    <span><?= e($module['label']); ?></span>
                    <strong><?= (int) ($counts[$module['key']] ?? 0); ?></strong>
                    <?php if ($module['route']): ?><a href="<?= e(url('admin/' . $module['route'])); ?>">Menaxho <i data-lucide="arrow-up-right"></i></a><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
