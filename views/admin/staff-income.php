<section class="admin-content">
    <header class="admin-heading"><h1>LỊCH LÀM VIỆC &amp; THU NHẬP</h1><p>Theo dõi ca làm và thành quả mỗi ngày của bạn.</p></header>
    <div class="admin-stat-grid">
        <article><span>Thu nhập tháng 11</span><strong>12.480.000đ</strong><small>+15% so với tháng trước</small></article>
        <article><span>Lịch hẹn hoàn tất</span><strong>156</strong><small>Trung bình 7 khách/ngày</small></article>
        <article><span>Đánh giá trung bình</span><strong>4,9 / 5</strong><small>Từ 128 đánh giá của khách</small></article>
    </div>
    <section class="admin-panel">
        <div class="panel-heading"><h2>LỊCH TUẦN NÀY</h2><div class="week-nav">16 – 22/11/2026 <span>← →</span></div></div>
        <div class="work-week">
            <?php foreach ([['T2 · 16','CA NGÀY','08:30','17:30'],['T3 · 17','CA NGÀY','08:30','17:30'],['T4 · 18','NGHỈ','Nghỉ cố định',''],['T5 · 19','CA NGÀY','08:30','17:30'],['T6 · 20','CA NGÀY','08:30','17:30'],['T7 · 21','CA NGÀY','08:30','17:30'],['CN · 22','CA NGÀY','08:30','17:30']] as $day): ?>
                <article class="<?= $day[0] === 'T6 · 20' ? 'today' : '' ?>"><small><?= $day[0] ?></small><strong><?= $day[1] ?></strong><span><?= $day[2] ?></span><?php if ($day[3]): ?><span><?= $day[3] ?></span><?php endif; ?><em>6 lịch hẹn</em></article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="admin-panel income-panel">
        <h2>THU NHẬP THÁNG 11</h2>
        <dl><div><dt>Lương cơ bản</dt><dd>7.000.000đ</dd></div><div><dt>Hoa hồng dịch vụ</dt><dd>4.680.000đ</dd></div><div><dt>Tiền tip</dt><dd>800.000đ</dd></div></dl>
        <small>Thu nhập được đối soát và chi trả vào ngày 05 hàng tháng.</small>
    </section>
</section>
