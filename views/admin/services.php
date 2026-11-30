<section class="admin-content">
    <header class="admin-heading"><h1>DỊCH VỤ &amp; BẢNG GIÁ</h1><p>Chuẩn hóa dịch vụ và giá bán tại mọi chi nhánh.</p></header>
    <div class="admin-toolbar"><input placeholder="Tìm kiếm dịch vụ..."><select><option>Tất cả chi nhánh</option></select><button class="dark">+ Thêm dịch vụ</button></div>
    <div class="management-filter"><select><option>Tất cả nhóm dịch vụ</option></select><span>Đã dịch vụ đang kinh doanh</span></div>
    <section class="admin-panel table-panel">
        <div class="admin-table service-table"><div class="thead"><span>TÊN DỊCH VỤ</span><span>NHÓM DỊCH VỤ</span><span>THỜI LƯỢNG</span><span>GIÁ BÁN</span><span>TRẠNG THÁI</span><span></span></div>
        <?php foreach ($services as $service): ?>
            <div><span><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars($service['category'], ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars($service['duration'], ENT_QUOTES, 'UTF-8') ?></span><span><?= htmlspecialchars($service['price'], ENT_QUOTES, 'UTF-8') ?></span><span>Đang áp dụng</span><button>Sửa →</button></div>
        <?php endforeach; ?>
        </div>
        <div class="admin-pagination"><span>Hiển thị 6 kết quả</span><div>← 1 2 3 →</div></div>
    </section>
    <div class="admin-notice">Giá dịch vụ được đồng bộ trên website và áp dụng tại cả 3 chi nhánh.</div>
</section>
