<section class="admin-content">
    <header class="admin-heading"><h1>QUẢN LÝ KHÁCH HÀNG</h1><p>Hiểu khách hàng hơn, chăm sóc tốt hơn mỗi ngày.</p></header>
    <div class="admin-toolbar"><input placeholder="Tìm tên, số điện thoại hoặc email..."><select><option>Tất cả chi nhánh</option></select><button class="dark">+ Thêm khách hàng</button></div>
    <div class="admin-stat-grid three-small">
        <article><span>Tổng khách hàng</span><strong>2.480</strong></article>
        <article><span>Khách mới tháng này</span><strong>186</strong></article>
        <article><span>Tỷ lệ quay lại</span><strong>68%</strong></article>
    </div>
    <section class="admin-panel table-panel">
        <div class="admin-table customer-table"><div class="thead"><span>KHÁCH HÀNG</span><span>SỐ ĐIỆN THOẠI</span><span>LẦN GHÉ GẦN NHẤT</span><span>LƯỢT ĐẶT</span><span>TỔNG CHI TIÊU</span><span></span></div>
        <?php foreach ([['Nguyễn Minh Tuấn','0901 234 567','07/11/2026','08','1.560.000đ'],['Trần Hoàng Long','0902 345 678','12/11/2026','12','2.480.000đ'],['Nguyễn Quốc Bảo','0903 456 789','05/11/2026','05','920.000đ'],['Lê Đức Huy','0904 567 890','15/11/2026','06','1.120.000đ'],['Phạm Anh Quân','0905 678 901','20/11/2026','15','3.200.000đ']] as $row): ?>
            <div><span><?= $row[0] ?></span><span><?= $row[1] ?></span><span><?= $row[2] ?></span><span><?= $row[3] ?></span><span><?= $row[4] ?></span><button>Hồ sơ →</button></div>
        <?php endforeach; ?>
        </div>
        <div class="admin-pagination"><span>Hiển thị 5 khách hàng</span><div>← 1 2 3 →</div></div>
    </section>
</section>
