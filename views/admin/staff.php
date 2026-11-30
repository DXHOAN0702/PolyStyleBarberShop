<section class="admin-content">
    <header class="admin-heading"><h1>ĐỘI NGŨ POLY STYLE</h1><p>Quản lý nhân sự, chuyên môn và hiệu suất làm việc.</p></header>
    <div class="admin-toolbar"><input placeholder="Tìm theo tên nhân viên hoặc chuyên môn..."><select><option>Tất cả chi nhánh</option></select><button class="dark">+ Thêm nhân viên</button></div>
    <div class="management-filter"><strong>12 nhân viên</strong><span>· 10 đang làm việc</span><span>· 2 nghỉ hằng này</span></div>
    <div class="staff-card-grid">
        <?php foreach ($barbers as $index => $barber): ?>
            <article>
                <img src="https://images.unsplash.com/<?= htmlspecialchars($barber['image'], ENT_QUOTES, 'UTF-8') ?>?auto=format&fit=crop&w=600&q=85" alt="<?= htmlspecialchars($barber['name'], ENT_QUOTES, 'UTF-8') ?>">
                <h2><?= htmlspecialchars($barber['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($barber['title'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($barber['experience'], ENT_QUOTES, 'UTF-8') ?></p>
                <button class="working">Đang làm việc</button>
                <dl><div><dt>Quận 1 · 08:30 – 17:30</dt></div></dl>
                <div class="staff-rating"><strong><?= [156,142,149][$index] ?> lịch / tháng</strong><span>★ <?= [4.9,4.8,4.9][$index] ?></span></div>
                <div class="staff-card-actions"><button>Hồ sơ &amp; Lịch làm việc →</button></div>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="admin-pagination"><span>Hiển thị 3/12 nhân viên</span><div>← 1 2 3 4 →</div></div>
</section>
