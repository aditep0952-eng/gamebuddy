<?php
$page_title = 'จัดการออเดอร์ — Admin';
require_once __DIR__ . '/includes/header.php';

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT o.*, u.username, u.email as user_email, oi.game_id_value, oi.price as item_price, 
           p.name as product_name, c.name as category_name, c.icon as category_icon, p.image as product_image,
           c.image as category_image
    FROM orders o
    JOIN users u ON u.id = o.user_id
    JOIN order_items oi ON oi.order_id = o.id
    JOIN products p ON p.id = oi.product_id
    JOIN categories c ON c.id = p.category_id
    WHERE 1=1
";
$params = [];

if ($search) {
    $sql .= " AND (u.username LIKE ? OR p.name LIKE ? OR oi.game_id_value LIKE ? OR o.id = ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = $search;
}

$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();
?>

<div class="admin-header">
    <h1>📦 Orders Management</h1>
    <div style="display:flex;gap:12px;align-items:center;">
        <form method="GET" style="display:flex;gap:4px;">
            <input type="text" name="search" class="form-control" placeholder="Search Buyer, Product, Game ID..." value="<?= e($search) ?>" style="width:250px;height:36px;font-size:0.85rem;padding:0 12px;">
            <button type="submit" class="btn btn-secondary btn-sm">🔍 Search</button>
        </form>
        <span class="badge badge-info"><?= count($orders) ?> Orders</span>
    </div>
</div>

<?php if (empty($orders)): ?>
<div class="card"><div class="card-body text-center" style="padding:40px;color:var(--text-muted);">📭 ยังไม่มีออเดอร์</div></div>
<?php else: ?>
<div class="table-wrapper animate-in">
    <table>
        <thead>
            <tr>
                <th>Order #</th>
                <th>Buyer</th>
                <th>Product</th>
                <th>Game ID</th>
                <th>Price</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
            <tr>
                <td style="font-weight:700;">#<?= $order['id'] ?></td>
                <td>
                    <span style="font-weight:600;"><?= e($order['username']) ?></span>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span><?= $order['category_icon'] ?></span>
                        <div>
                            <div style="font-weight:500;"><?= e($order['product_name']) ?></div>
                            <div style="font-size:0.8rem;color:var(--text-muted);"><?= e($order['category_name']) ?></div>
                        </div>
                    </div>
                </td>
                <td>
                    <code style="font-size:0.85rem; cursor:pointer;" onclick='viewOrder(<?= json_encode($order) ?>)'>
                        <?= e($order['game_id_value']) ?>
                    </code>
                </td>
                <td style="font-weight:700;color:var(--accent-gold);"><?= formatMoney($order['total']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                <td>
                    <button class="btn btn-secondary btn-sm" onclick='viewOrder(<?= json_encode($order) ?>)'>👁️ View Detail</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Order Detail Modal -->
<div class="modal-overlay" id="orderModal">
    <div class="modal" style="max-width: 550px;">
        <div style="text-align:center; margin-bottom:20px;">
            <div style="font-size:3rem; margin-bottom:10px;">📄</div>
            <h2>รายละเอียดออเดอร์ <span id="m_order_id"></span></h2>
        </div>

        <div style="background:var(--bg-secondary); padding:20px; border-radius:var(--radius-lg); border:1px solid var(--border-color); margin-bottom:20px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                <span style="color:var(--text-muted);">ผู้ซื้อ:</span>
                <span style="font-weight:600;"><span id="m_username"></span> (<span id="m_email"></span>)</span>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                <span style="color:var(--text-muted);">วันที่สั่งสินค้า:</span>
                <span id="m_date" style="font-weight:600;"></span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span style="color:var(--text-muted);">ยอดชำระทั่งหมด:</span>
                <span style="font-weight:700; color:var(--accent-gold); font-size:1.1rem;"><span id="m_total"></span> ฿</span>
            </div>
        </div>

        <div style="display:flex; gap:15px; align-items:center; margin-bottom:20px;">
            <div id="m_product_img" style="width:70px; height:70px; border-radius:12px; overflow:hidden; background:var(--gradient-card); display:flex; align-items:center; justify-content:center; font-size:2rem;"></div>
            <div>
                <div style="font-weight:700; font-size:1.1rem;" id="m_product_name"></div>
                <div style="color:var(--text-muted); font-size:0.9rem;" id="m_category_name"></div>
            </div>
        </div>

        <div style="margin-top:20px;">
            <label style="display:block; color:var(--text-muted); font-size:0.85rem; margin-bottom:8px;">รหัสสินค้า (Game ID / Code):</label>
            <div style="background:var(--gradient-main); padding:15px; border-radius:var(--radius-md); text-align:center; position:relative;">
                <code id="m_game_id" style="font-size:1.4rem; font-weight:900; color:white; letter-spacing:1px;"></code>
            </div>
        </div>

        <div style="margin-top:24px; text-align:center;">
            <button type="button" class="btn btn-primary" style="width:100%;" onclick="document.getElementById('orderModal').classList.remove('active')">ปิดหน้าต่าง</button>
        </div>
    </div>
</div>

<script>
function viewOrder(o) {
    document.getElementById('m_order_id').textContent = '#' + o.id;
    document.getElementById('m_username').textContent = o.username;
    document.getElementById('m_email').textContent = o.user_email;
    document.getElementById('m_date').textContent = new Date(o.created_at).toLocaleString('th-TH');
    document.getElementById('m_total').textContent = parseFloat(o.total).toLocaleString();
    document.getElementById('m_product_name').textContent = o.product_name;
    document.getElementById('m_category_name').textContent = o.category_icon + ' ' + o.category_name;
    document.getElementById('m_game_id').textContent = o.game_id_value;

    let imgDiv = document.getElementById('m_product_img');
    if (o.product_image) {
        imgDiv.innerHTML = '<img src="/uploads/products/' + o.product_image + '" style="width:100%; height:100%; object-fit:cover;">';
    } else if (o.category_image) {
        imgDiv.innerHTML = '<img src="/uploads/categories/' + o.category_image + '" style="width:100%; height:100%; object-fit:cover;">';
    } else {
        imgDiv.innerHTML = '<span>' + o.category_icon + '</span>';
    }

    document.getElementById('orderModal').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
