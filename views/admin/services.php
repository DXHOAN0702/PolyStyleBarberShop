<?php
/** @var array<int, array{id: int|string, name: string, description: string|null, price: int|float|string, duration_minutes: int|string, image_url: string|null, is_active: int|string}> $services */
?>
<section class="admin-content">
    <header class="admin-heading"><h1>DỊCH VỤ &amp; BẢNG GIÁ</h1><p>Quản lý dịch vụ đang hiển thị và giá đặt lịch.</p></header>
    <details class="admin-panel editor-panel">
        <summary>+ Thêm dịch vụ</summary>
        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-services" data-method="POST" class="admin-form-grid">
            <?= csrfHiddenInput() ?>
            <label>Tên dịch vụ <input name="name" maxlength="100" required></label>
            <label>Giá (đ) <input name="price" type="number" min="0" step="1" required></label>
            <label>Thời lượng (phút) <input name="duration_minutes" type="number" min="1" step="1" required></label>
            <div class="admin-image-control" data-image-control>
                <img data-image-preview data-original-src="" alt="Ảnh xem trước" hidden>
                <label>Ảnh tải lên <input data-image-upload name="service_image" type="file" accept="image/jpeg,image/png,image/webp"></label>
                <small>JPG, PNG hoặc WebP · tối đa 5 MB</small>
            </div>
            <label>Ảnh URL <input name="image_url" maxlength="255"></label>
            <label class="wide-field">Mô tả <textarea name="description"></textarea></label>
            <label>Trạng thái <select name="is_active"><option value="1">Đang hoạt động</option><option value="0">Ngừng hoạt động</option></select></label>
            <button class="dark" type="submit">Tạo dịch vụ</button>
            <small data-form-message aria-live="polite"></small>
        </form>
    </details>
    <div class="catalog-list">
        <?php if ($services === []): ?>
            <p class="admin-panel empty-state">Chưa có dịch vụ trong cơ sở dữ liệu.</p>
        <?php else: ?>
            <?php foreach ($services as $service): ?>
                <article class="admin-panel catalog-item">
                    <div class="catalog-item-heading">
                        <div>
                            <h2><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p><?= htmlspecialchars($service['description'] ?? 'Chưa có mô tả', ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <strong><?= number_format((float) $service['price'], 0, ',', '.') ?>đ · <?= (int) $service['duration_minutes'] ?> phút</strong>
                    </div>
                    <span class="state-pill <?= (int) $service['is_active'] === 1 ? 'state-active' : '' ?>"><?= (int) $service['is_active'] === 1 ? 'Đang hoạt động' : 'Ngừng hoạt động' ?></span>
                    <details>
                        <summary>Sửa dịch vụ</summary>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-services" data-method="PUT" class="admin-form-grid">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">
                            <label>Tên dịch vụ <input name="name" maxlength="100" value="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Giá (đ) <input name="price" type="number" min="0" step="1" value="<?= (int) $service['price'] ?>" required></label>
                            <label>Thời lượng (phút) <input name="duration_minutes" type="number" min="1" step="1" value="<?= (int) $service['duration_minutes'] ?>" required></label>
                            <?php $serviceImageUrl = publicMediaUrl($service['image_url'] ?? null); ?>
                            <div class="admin-image-control" data-image-control>
                                <img data-image-preview data-original-src="<?= htmlspecialchars($serviceImageUrl ?? '', ENT_QUOTES, 'UTF-8') ?>" <?php if ($serviceImageUrl !== null): ?>src="<?= htmlspecialchars($serviceImageUrl, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?> alt="Ảnh <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>" <?= htmlspecialchars($serviceImageUrl === null ? 'hidden' : '', ENT_QUOTES, 'UTF-8') ?>>
                                <label>Ảnh tải lên <input data-image-upload name="service_image" type="file" accept="image/jpeg,image/png,image/webp"></label>
                                <small>JPG, PNG hoặc WebP · tối đa 5 MB</small>
                            </div>
                            <label>Ảnh URL <input name="image_url" maxlength="255" value="<?= htmlspecialchars($service['image_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
                            <label><input name="remove_image" type="checkbox" value="1"> Xóa ảnh hiện tại</label>
                            <label class="wide-field">Mô tả <textarea name="description"><?= htmlspecialchars($service['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></label>
                            <label>Trạng thái <select name="is_active"><option value="1" <?= (int) $service['is_active'] === 1 ? 'selected' : '' ?>>Đang hoạt động</option><option value="0" <?= (int) $service['is_active'] !== 1 ? 'selected' : '' ?>>Ngừng hoạt động</option></select></label>
                            <button class="dark" type="submit">Lưu thay đổi</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-services" data-method="DELETE" class="delete-form" data-confirm="Xóa dịch vụ này?">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">
                            <button type="submit" class="danger-button">Xóa dịch vụ</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                    </details>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
