<?php
/**
 * Admin: print packing slips (type=slip) or invoices (type=invoice) for many orders at once.
 * One A4 page per order; the browser's print dialog can also save them as a single PDF.
 */
require_once __DIR__ . '/../../config/config.php';
require_once ROOT_PATH . '/includes/auth.php';
require_admin();

$ids  = array_values(array_unique(array_filter(array_map('intval', (array)($_REQUEST['ids'] ?? [])))));
$type = ($_REQUEST['type'] ?? 'slip') === 'invoice' ? 'invoice' : 'slip';
// One click from the dashboard / palette: every order that still has to be packed or shipped.
if (!$ids && ($_REQUEST['scope'] ?? '') === 'to_ship') {
    $ids = array_map('intval', db()->query("SELECT id FROM orders WHERE order_status IN ('confirmed','processing') ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) { $_SESSION['admin_flash'] = ['ok', 'Nothing to pack right now — every confirmed order has shipped.']; redirect('admin/orders/manage-orders.php'); }
}
if (!$ids) { $_SESSION['admin_flash'] = ['warn', 'Tick at least one order to print.']; redirect('admin/orders/manage-orders.php'); }

$in = implode(',', $ids);
$orders = db()->query(
    "SELECT o.*, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
            a.full_name AS ship_name, a.phone AS ship_phone, a.address_line1, a.address_line2, a.city, a.state, a.pincode,
            (SELECT payment_gateway FROM payments p WHERE p.order_id = o.id ORDER BY p.id DESC LIMIT 1) AS gateway,
            (SELECT courier_name FROM shipments s WHERE s.order_id = o.id ORDER BY s.id DESC LIMIT 1) AS courier,
            (SELECT awb_code FROM shipments s WHERE s.order_id = o.id ORDER BY s.id DESC LIMIT 1) AS awb
       FROM orders o JOIN users u ON u.id = o.user_id LEFT JOIN addresses a ON a.id = o.address_id
      WHERE o.id IN ($in) ORDER BY o.id"
)->fetchAll();
$itemsBy = [];
foreach (db()->query("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id")->fetchAll() as $it) { $itemsBy[$it['order_id']][] = $it; }

$store   = store_name();
$address = trim((string)get_setting('business_address', ''));
$gstin   = trim((string)get_setting('gstin', ''));
$support = get_setting('support_email', '');
log_activity('bulk', 'store', null, 'Printed ' . count($orders) . ' ' . ($type === 'slip' ? 'packing slip' : 'invoice') . (count($orders) === 1 ? '' : 's'), 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="robots" content="noindex">
<title><?= $type === 'slip' ? 'Packing slips' : 'Invoices' ?> (<?= count($orders) ?>) — <?= e($store) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Anek+Latin:wdth,wght@75..125,300..700&family=Rozha+One&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Anek Latin', Arial, sans-serif; color: #0E261F; background: #E0E8E4; font-size: 13px; line-height: 1.5; }
    .bar { position: sticky; top: 0; z-index: 5; display: flex; align-items: center; gap: 12px; padding: 12px 20px; background: #0E261F; color: #F1F6F4; }
    .bar b { flex: 1; font-weight: 500; }
    .bar button, .bar a { padding: 9px 18px; border-radius: 3px; border: 0; background: #C8195F; color: #fff; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
    .bar a { background: transparent; color: #F1F6F4; border: 1px solid rgba(225,236,230,.3); }
    .page { width: 210mm; min-height: 297mm; margin: 18px auto; padding: 16mm 15mm; background: #fff;  page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 14px; border-bottom: 2px solid #0E3B2E; }
    .brand { font-family: 'Rozha One', Georgia, serif; font-size: 30px; color: #0E3B2E; line-height: 1; }
    .brand em { color: #CA326F; }
    .from { font-size: 11px; color: #657E74; margin-top: 6px; max-width: 70mm; white-space: pre-line; }
    .doc { text-align: right; }
    .doc h1 { font-weight: 400; font-family: 'Rozha One', Georgia, serif; font-size: 22px; color: #0E3B2E; }
    .doc .num { font-family: ui-monospace, Consolas, monospace; font-size: 20px; font-weight: 700; margin-top: 4px; }
    .doc small { display: block; color: #657E74; }
    .grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 16px; margin: 18px 0; }
    .box { border: 1px solid #D3DDD8; border-radius: 3px; padding: 12px 14px; }
    .box h4 { font-size: 12px; color: #7D978C; margin-bottom: 6px; }
    .to { font-size: 15px; line-height: 1.55; }
    .to b { font-size: 17px; }
    .cod { margin-top: 10px; padding: 10px 12px; border-radius: 3px; background: #0E261F; color: #fff; font-size: 15px; font-weight: 700; text-align: center; }
    .prepaid { margin-top: 10px; padding: 10px 12px; border-radius: 3px; border: 2px solid #1D7A45; color: #1D7A45; font-weight: 700; text-align: center; }
    table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    th { text-align: left; font-size: 12px; color: #7D978C; padding: 8px 6px; border-bottom: 1px solid #D3DDD8; }
    td { padding: 10px 6px; border-bottom: 1px solid #E4EBE7; vertical-align: top; }
    .r { text-align: right; }
    .tick { width: 18px; height: 18px; border: 1.5px solid #657E74; border-radius: 3px; display: inline-block; }
    .totals { margin-left: auto; width: 75mm; margin-top: 10px; }
    .totals div { display: flex; justify-content: space-between; padding: 4px 6px; }
    .totals .g { border-top: 2px solid #0E3B2E; margin-top: 4px; padding-top: 8px; font-size: 15px; font-weight: 700; color: #0E3B2E; }
    .note { margin-top: 16px; padding: 10px 12px; border-left: 3px solid #CAA65F; background: #F2F7F5; font-size: 12.5px; }
    .foot { margin-top: 26px; padding-top: 12px; border-top: 1px dashed #B2C0BA; font-size: 11px; color: #657E74; display: flex; justify-content: space-between; gap: 12px; }
    @media print {
        body { background: #fff; }
        .bar { display: none; }
        .page { margin: 0; box-shadow: none; width: auto; min-height: auto; padding: 12mm; }
        @page { size: A4; margin: 0; }
    }
</style>
</head>
<body>
<div class="bar"><b><?= count($orders) ?> <?= $type === 'slip' ? 'packing slip' : 'invoice' ?><?= count($orders) === 1 ? '' : 's' ?> ready</b><a href="javascript:window.close()">Close</a><button onclick="window.print()">Print / Save as PDF</button></div>
<?php foreach ($orders as $o):
    $items = $itemsBy[$o['id']] ?? [];
    $isCod = $o['gateway'] === 'cod';
    $qty = array_sum(array_column($items, 'quantity')); ?>
<section class="page">
    <div class="head">
        <div>
            <div class="brand"><?= e($store) ?></div>
            <div class="from"><?= e($address ?: $store) ?><?= $gstin ? "\nGSTIN " . e($gstin) : '' ?><?= $support ? "\n" . e($support) : '' ?></div>
        </div>
        <div class="doc">
            <h1><?= $type === 'slip' ? 'Packing slip' : 'Tax invoice' ?></h1>
            <div class="num"><?= e($o['order_number']) ?></div>
            <small>Ordered <?= e(date('d M Y', strtotime($o['placed_at']))) ?></small>
            <?php if ($o['awb']): ?><small><?= e($o['courier'] ?: 'Courier') ?> · AWB <?= e($o['awb']) ?></small><?php endif; ?>
        </div>
    </div>
    <div class="grid">
        <div class="box">
            <h4>Ship to</h4>
            <div class="to"><b><?= e($o['ship_name'] ?: $o['customer_name']) ?></b><br>
                <?= e(trim(($o['address_line1'] ?? '') . ' ' . ($o['address_line2'] ?? ''))) ?><br>
                <?= e($o['city']) ?>, <?= e($o['state']) ?> — <b><?= e($o['pincode']) ?></b><br>
                Phone: <?= e($o['ship_phone'] ?: $o['customer_phone']) ?></div>
        </div>
        <div class="box">
            <h4>Payment</h4>
            <?php if ($isCod && $o['payment_status'] !== 'paid'): ?>
                <div>Cash on Delivery</div><div class="cod">COLLECT <?= e(money($o['total_amount'])) ?></div>
            <?php else: ?>
                <div><?= $isCod ? 'Cash on Delivery (collected)' : 'Paid online' ?></div><div class="prepaid">PREPAID · DO NOT COLLECT</div>
            <?php endif; ?>
            <div style="margin-top:8px;color:#657E74;"><?= $qty ?> piece<?= $qty === 1 ? '' : 's' ?></div>
        </div>
    </div>

    <table>
        <thead><tr><?php if ($type === 'slip'): ?><th style="width:34px"></th><?php endif; ?><th>Saree</th><th>SKU</th><th class="r">Qty</th><?php if ($type === 'invoice'): ?><th class="r">Price</th><th class="r">Amount</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <?php if ($type === 'slip'): ?><td><span class="tick"></span></td><?php endif; ?>
                <td><?= e($it['product_name']) ?></td>
                <td><?= e($it['product_sku'] ?: '—') ?></td>
                <td class="r"><b><?= (int)$it['quantity'] ?></b></td>
                <?php if ($type === 'invoice'): ?><td class="r"><?= e(money($it['selling_price'])) ?></td><td class="r"><?= e(money($it['total_price'])) ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($type === 'invoice'): ?>
        <div class="totals">
            <div><span>Subtotal</span><span><?= e(money($o['subtotal'])) ?></span></div>
            <?php if ((float)$o['discount_amount'] > 0): ?><div><span>Discount</span><span>− <?= e(money($o['discount_amount'])) ?></span></div><?php endif; ?>
            <div><span>Shipping</span><span><?= (float)$o['shipping_charge'] > 0 ? e(money($o['shipping_charge'])) : 'Free' ?></span></div>
            <div class="g"><span>Total</span><span><?= e(money($o['total_amount'])) ?></span></div>
        </div>
    <?php endif; ?>
    <?php if ($o['customer_note']): ?><div class="note"><b>Customer note:</b> <?= nl2br(e($o['customer_note'])) ?></div><?php endif; ?>
    <div class="foot">
        <span><?= $type === 'slip' ? 'Packed with care by ' . e($store) . ' · Please check every piece before sealing.' : 'Prices include applicable taxes. Thank you for shopping with ' . e($store) . '.' ?></span>
        <span><?= e($o['order_number']) ?></span>
    </div>
</section>
<?php endforeach; ?>
</body>
</html>
