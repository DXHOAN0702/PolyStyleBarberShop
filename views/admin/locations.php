<?php
/** @var array<int, array{id: int|string, name: string, address: string, phone: string|null, open_time: string, close_time: string, is_active: int|string}> $locations */
?>
<section class="admin-content">
    <header class="admin-heading"><h1>QUẢN LÝ CHI NHÁNH</h1><p>Cập nhật thông tin và giờ hoạt động của các cơ sở.</p></header>
    <details class="admin-panel editor-panel" open>
        <summary>+ Thêm chi nhánh</summary>
        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-locations" data-method="POST" class="admin-form-grid">
            <?= csrfHiddenInput() ?>
            <label>Tên chi nhánh <input name="name" maxlength="100" required></label>
            <label>Số điện thoại <input name="phone" type="tel" required></label>
            <label class="wide-field">Địa chỉ <input name="address" required></label>
            <label>Mở cửa <input name="open_time" type="time" value="08:30" required></label>
            <label>Đóng cửa <input name="close_time" type="time" value="21:00" required></label>
            <label>Trạng thái <select name="is_active"><option value="1">Đang hoạt động</option><option value="0">Ngừng hoạt động</option></select></label>
            <button class="dark" type="submit">Tạo chi nhánh</button>
            <small data-form-message aria-live="polite"></small>
        </form>
    </details>
    <div class="catalog-list">
        <?php if ($locations === []): ?>
            <p class="admin-panel empty-state">Chưa có chi nhánh trong cơ sở dữ liệu.</p>
        <?php else: ?>
            <?php foreach ($locations as $location): ?>
                <article class="admin-panel catalog-item">
                    <div class="catalog-item-heading">
                        <div><h2><?= htmlspecialchars($location['name'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars($location['address'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($location['phone'] ?? 'Chưa có số điện thoại', ENT_QUOTES, 'UTF-8') ?></p></div>
                        <strong><?= htmlspecialchars(substr($location['open_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(substr($location['close_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <span class="state-pill <?= (int) $location['is_active'] === 1 ? 'state-active' : '' ?>"><?= (int) $location['is_active'] === 1 ? 'Đang hoạt động' : 'Ngừng hoạt động' ?></span>
                    <details>
                        <summary>Sửa chi nhánh</summary>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-locations" data-method="PUT" class="admin-form-grid">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="id" value="<?= (int) $location['id'] ?>">
                            <label>Tên chi nhánh <input name="name" maxlength="100" value="<?= htmlspecialchars($location['name'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Số điện thoại <input name="phone" type="tel" value="<?= htmlspecialchars($location['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label class="wide-field">Địa chỉ <input name="address" value="<?= htmlspecialchars($location['address'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Mở cửa <input name="open_time" type="time" value="<?= htmlspecialchars(substr($location['open_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Đóng cửa <input name="close_time" type="time" value="<?= htmlspecialchars(substr($location['close_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Trạng thái <select name="is_active"><option value="1" <?= (int) $location['is_active'] === 1 ? 'selected' : '' ?>>Đang hoạt động</option><option value="0" <?= (int) $location['is_active'] !== 1 ? 'selected' : '' ?>>Ngừng hoạt động</option></select></label>
                            <button class="dark" type="submit">Lưu thay đổi</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-locations" data-method="DELETE" class="delete-form" data-confirm="Xóa chi nhánh này?">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="id" value="<?= (int) $location['id'] ?>">
                            <button type="submit" class="danger-button">Xóa chi nhánh</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                    </details>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
