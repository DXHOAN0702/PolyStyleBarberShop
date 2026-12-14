<?php
/** @var array{completed_count: int, total_price: int|float|string, commission_amount: int|float|string} $stats */
/** @var string $month */
/** @var array<int, array{day_of_week: int|string, start_time: string, end_time: string, break_start: string|null, break_end: string|null}> $weeklySchedules */
/** @var array<int, array{work_date: string, is_day_off: int|string, start_time: string|null, end_time: string|null, break_start: string|null, break_end: string|null, note: string|null}> $dailySchedules */
/** @var DateTimeImmutable $weekStart */
/** @var DateTimeImmutable $weekEnd */
$dayLabels = ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'];
$weeklyByDay = [];
foreach ($weeklySchedules as $schedule) {
    $weeklyByDay[(int) $schedule['day_of_week']] = $schedule;
}
$dailyByDate = [];
foreach ($dailySchedules as $schedule) {
    $dailyByDate[$schedule['work_date']] = $schedule;
}
?>
<section class="admin-content">
    <header class="admin-heading"><h1>LỊCH LÀM VIỆC &amp; THU NHẬP</h1><p>Thống kê hoàn tất và hoa hồng được tổng hợp từ lịch hẹn.</p></header>
    <form class="admin-toolbar month-toolbar" method="get" action="<?= BASE_URL ?>">
        <input type="hidden" name="act" value="staff-income">
        <label>Tháng thống kê <input type="month" name="month" value="<?= htmlspecialchars($month, ENT_QUOTES, 'UTF-8') ?>"></label>
        <button class="dark" type="submit">Xem thống kê</button>
    </form>
    <div class="admin-stat-grid">
        <article><span>Lịch hoàn tất trong tháng</span><strong><?= number_format($stats['completed_count']) ?></strong></article>
        <article><span>Doanh thu dịch vụ</span><strong><?= number_format((float) $stats['total_price'], 0, ',', '.') ?>đ</strong></article>
        <article><span>Hoa hồng</span><strong><?= number_format((float) $stats['commission_amount'], 0, ',', '.') ?>đ</strong></article>
    </div>
    <section class="admin-panel">
        <div class="panel-heading"><h2>LỊCH TUẦN</h2><span><?= htmlspecialchars($weekStart->format('d/m'), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($weekEnd->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?></span></div>
        <div class="work-week">
            <?php for ($offset = 0; $offset < 7; $offset++): ?>
                <?php
                $date = $weekStart->modify('+' . $offset . ' days');
                $dateKey = $date->format('Y-m-d');
                $weekly = $weeklyByDay[(int) $date->format('w')] ?? null;
                $daily = $dailyByDate[$dateKey] ?? null;
                $isDayOff = $daily !== null
                    ? (int) $daily['is_day_off'] === 1
                    : $weekly === null;
                $schedule = $daily ?? $weekly;
                ?>
                <article class="<?= htmlspecialchars($dateKey === (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d') ? 'today' : '', ENT_QUOTES, 'UTF-8') ?>">
                    <small><?= htmlspecialchars($dayLabels[(int) $date->format('w')] . ' · ' . $date->format('d/m'), ENT_QUOTES, 'UTF-8') ?></small>
                    <strong><?= htmlspecialchars($isDayOff ? 'Chưa xếp ca' : 'CA LÀM', ENT_QUOTES, 'UTF-8') ?></strong>
                    <?php if ($schedule !== null && !$isDayOff): ?>
                        <span><?= htmlspecialchars(substr($schedule['start_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($schedule['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if (!empty($schedule['break_start']) && !empty($schedule['break_end'])): ?>
                            <span>Nghỉ <?= htmlspecialchars(substr($schedule['break_start'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($schedule['break_end'], 0, 5), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    <?php elseif ($daily !== null && !empty($daily['note'])): ?>
                        <span><?= htmlspecialchars($daily['note'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php else: ?>
                        <span>Chưa có lịch áp dụng</span>
                    <?php endif; ?>
                </article>
            <?php endfor; ?>
        </div>
    </section>
    <div class="schedule-editor-grid">
        <section class="admin-panel">
            <h2>CẬP NHẬT LỊCH TUẦN</h2>
            <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=staff-api-save-weekly-schedule" data-method="POST" class="admin-form-grid">
                <?= csrfHiddenInput() ?>
                <label>Ngày trong tuần
                    <select name="day_of_week">
                        <?php foreach ($dayLabels as $day => $label): ?>
                            <option value="<?= (int) $day ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Bắt đầu <input type="time" name="start_time" value="08:30" required></label>
                <label>Kết thúc <input type="time" name="end_time" value="17:30" required></label>
                <label>Nghỉ từ <input type="time" name="break_start"></label>
                <label>Nghỉ đến <input type="time" name="break_end"></label>
                <button class="dark" type="submit">Lưu lịch tuần</button>
                <small data-form-message aria-live="polite"></small>
            </form>
        </section>
        <section class="admin-panel">
            <h2>ĐIỀU CHỈNH NGÀY CỤ THỂ</h2>
            <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=staff-api-save-daily-schedule" data-method="POST" class="admin-form-grid">
                <?= csrfHiddenInput() ?>
                <label>Ngày <input type="date" name="work_date" value="<?= htmlspecialchars((new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required></label>
                <label>Ngày nghỉ?
                    <select name="is_day_off"><option value="0">Không</option><option value="1">Có</option></select>
                </label>
                <label>Bắt đầu <input type="time" name="start_time" value="08:30"></label>
                <label>Kết thúc <input type="time" name="end_time" value="17:30"></label>
                <label>Nghỉ từ <input type="time" name="break_start"></label>
                <label>Nghỉ đến <input type="time" name="break_end"></label>
                <label>Ghi chú <input type="text" name="note" maxlength="255"></label>
                <button class="dark" type="submit">Lưu lịch ngày</button>
                <small data-form-message aria-live="polite"></small>
            </form>
        </section>
    </div>
</section>
