<section class="admin-content">
    <header class="admin-heading"><h1>BÁO CÁO DOANH THU</h1><p>Theo dõi tổng trưởng và hiệu quả kinh doanh của từng chi nhánh.</p></header>
    <div class="admin-toolbar revenue-toolbar"><input value="01/11 – 20/11/2026"><select><option>Tất cả chi nhánh</option></select><button class="dark">Xuất báo cáo ↓</button></div>
    <div class="admin-stat-grid four">
        <article><span>Tổng doanh thu</span><strong>312.000.000đ</strong><small>+18,2% so với tháng 10</small></article>
        <article><span>Lịch hẹn hoàn tất</span><strong>1.280</strong><small>Trên 1.560 lịch hẹn trong tháng</small></article>
        <article><span>Giá trị trung bình / lịch</span><strong>243.750đ</strong><small>Doanh thu / lịch đã hoàn tất</small></article>
        <article><span>Thu nhập nhân sự</span><strong>68.000.000đ</strong></article>
    </div>
    <div class="overview-grid revenue-grid">
        <section class="admin-panel chart-panel">
            <div class="panel-heading"><h2>DOANH THU THEO THÁNG</h2></div>
            <div class="bar-chart">
                <?php foreach ([198,224,209,248,267,264,312] as $i => $value): ?><div><b><?= $value ?></b><i style="height:<?= $value / 3 ?>px"></i><span>T<?= $i + 5 ?></span></div><?php endforeach; ?>
            </div>
        </section>
        <section class="admin-panel service-share"><h2>CƠ CẤU DỊCH VỤ</h2><?php foreach ([['Cắt tóc nam','120 triệu',78],['Combo Gentleman','96 triệu',64],['Uốn &amp; Nhuộm','72 triệu',48],['Chăm sóc','24 triệu',18]] as $row): ?><div><b><?= $row[0] ?></b><strong><?= $row[1] ?></strong><i><span style="width:<?= $row[2] ?>%"></span></i></div><?php endforeach; ?></section>
    </div>
    <section class="admin-panel branch-results"><h2>HIỆU QUẢ THEO CHI NHÁNH</h2><?php foreach ([['Quận 1','146.000.000đ','46,8%'],['Quận 3','98.000.000đ','31,4%'],['Bình Thạnh','68.000.000đ','21,8%']] as $row): ?><div><span><?= $row[0] ?></span><strong><?= $row[1] ?></strong><b><?= $row[2] ?></b></div><?php endforeach; ?></section>
</section>
