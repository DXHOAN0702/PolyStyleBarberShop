<section class="admin-content">
    <header class="admin-heading"><h1>TỔNG QUAN KINH DOANH</h1><p>Mọi hoạt động của salon, trong một góc nhìn.</p></header>
    <div class="admin-stat-grid four">
        <article><span>Doanh thu tháng 11</span><strong>312.000.000đ</strong><small>+18,2% so với tháng 10</small></article>
        <article><span>Lịch hẹn hôm nay</span><strong>48</strong><small>32 lịch đã hoàn tất</small></article>
        <article><span>Khách hàng mới</span><strong>186</strong><small>24 khách trong tháng này</small></article>
        <article><span>Tỷ lệ quay lại</span><strong>68%</strong><small>+6 điểm trong tháng</small></article>
    </div>
    <div class="overview-grid">
        <section class="admin-panel chart-panel">
            <div class="panel-heading"><h2>DOANH THU THEO THÁNG</h2></div>
            <div class="bar-chart">
                <?php foreach ([198,224,209,248,267,264,312] as $i => $value): ?><div><b><?= $value ?></b><i style="height:<?= $value / 3 ?>px"></i><span>T<?= $i + 5 ?></span></div><?php endforeach; ?>
            </div>
        </section>
        <section class="admin-panel status-panel"><h2>LỊCH HẸN HÔM NAY</h2><?php foreach ([['Hoàn tất','32','48'],['Đã xác nhận','8','48'],['Chờ xác nhận','6','48'],['Đã hủy','2','48']] as $row): ?><div><b><?= $row[0] ?></b><strong><?= $row[1] ?> / <?= $row[2] ?></strong><i><span style="width:<?= (int)$row[1] / 48 * 100 ?>%"></span></i></div><?php endforeach; ?></section>
    </div>
    <section class="admin-panel upcoming-panel">
        <div class="panel-heading"><h2>LỊCH HẸN SẮP TỚI</h2><a href="<?= BASE_URL ?>?act=admin-appointments">Xem tất cả →</a></div>
        <div class="admin-table"><div class="thead"><span>GIỜ</span><span>KHÁCH HÀNG</span><span>DỊCH VỤ</span><span>BARBER</span><span>CHI NHÁNH</span></div>
        <div><span>15:00</span><span>Trần Hoàng Long</span><span>Combo Gentleman</span><span>Minh Khang</span><span>Quận 1</span></div>
        <div><span>15:30</span><span>Nguyễn Quốc Bảo</span><span>Cắt tóc nam</span><span>Hoàng Nam</span><span>Quận 1</span></div>
        <div><span>16:00</span><span>Phạm Anh Duy</span><span>Uốn tạo kiểu</span><span>Đức Anh</span><span>Quận 1</span></div>
        </div>
    </section>
</section>
