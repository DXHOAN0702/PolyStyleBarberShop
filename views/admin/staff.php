<?php
/** @var array<int, array{staff_id: int|string, full_name: string, phone: string, email: string|null, avatar_url: string|null, status: string, location_id: int|string, title: string, bio: string|null, experience_years: int|string, commission_rate: int|float|string, is_active: int|string, service_ids: array<int, int>}> $staffProfiles */
/** @var array<int, array{id: int|string, name: string, is_active: int|string}> $locations */
/** @var array<int, array{id: int|string, name: string, is_active: int|string}> $services */
$activeStaffCount = count(array_filter(
    $staffProfiles,
    static fn(array $staff): bool => (int) $staff['is_active'] === 1 && $staff['status'] === 'active'
));
?>
<section class="admin-content">
    <header class="admin-heading"><h1>ĐỘI NGŨ POLY STYLE</h1><p>Quản lý tài khoản, chuyên môn và phân công chi nhánh.</p></header>
    <details class="admin-panel editor-panel">
        <summary>+ Thêm nhân viên</summary>
        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-staff" data-method="POST" class="admin-form-grid">
            <?= csrfHiddenInput() ?>
            <label>Họ tên <input name="full_name" maxlength="100" required></label>
            <label>Số điện thoại <input name="phone" type="tel" required></label>
            <label>Email <input name="email" type="email"></label>
            <input type="hidden" name="avatar_url" value="">
            <div class="admin-image-control" data-image-control>
                <img data-image-preview data-original-src="" alt="Ảnh xem trước" hidden>
                <label>Ảnh đại diện <input data-image-upload name="staff_avatar" type="file" accept="image/jpeg,image/png,image/webp"></label>
                <small>JPG, PNG hoặc WebP · tối đa 5 MB</small>
            </div>
            <label>Mật khẩu <input name="password" type="password" minlength="6" required></label>
            <label>Chi nhánh
                <select name="location_id" required>
                    <?php foreach ($locations as $location): ?>
                        <?php if ((int) $location['is_active'] === 1): ?><option value="<?= (int) $location['id'] ?>"><?= htmlspecialchars($location['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Chức danh <input name="title" maxlength="50" required></label>
            <label>Số năm kinh nghiệm <input name="experience_years" type="number" min="0" step="1" value="0" required></label>
            <label>Hoa hồng (%) <input name="commission_rate" type="number" min="0" max="100" step="0.01" value="0" required></label>
            <label>Tài khoản <select name="status"><option value="active">Hoạt động</option><option value="banned">Khóa</option></select></label>
            <label>Hồ sơ <select name="is_active"><option value="1">Hoạt động</option><option value="0">Ngừng hoạt động</option></select></label>
            <label class="wide-field">Dịch vụ được phân công
                <select name="service_ids" multiple size="4">
                    <?php foreach ($services as $service): ?>
                        <?php if ((int) $service['is_active'] === 1): ?><option value="<?= (int) $service['id'] ?>"><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <small>Giữ Ctrl hoặc Command để chọn nhiều dịch vụ.</small>
            </label>
            <input type="hidden" name="service_ids_present" value="1">
            <label class="wide-field">Giới thiệu <textarea name="bio"></textarea></label>
            <button class="dark" type="submit">Tạo nhân viên</button>
            <small data-form-message aria-live="polite"></small>
        </form>
    </details>
    <div class="management-filter"><strong><?= number_format(count($staffProfiles)) ?> nhân viên</strong><span><?= number_format($activeStaffCount) ?> đang hoạt động</span></div>
    <div class="staff-card-grid">
        <?php if ($staffProfiles === []): ?>
            <p class="admin-panel empty-state">Chưa có hồ sơ nhân viên trong cơ sở dữ liệu.</p>
        <?php else: ?>
            <?php foreach ($staffProfiles as $staff): ?>
                <?php
                $isActive = (int) $staff['is_active'] === 1 && $staff['status'] === 'active';
                $staffLocation = null;
                foreach ($locations as $location) {
                    if ((int) $location['id'] === (int) $staff['location_id']) {
                        $staffLocation = $location;
                        break;
                    }
                }
                ?>
                <article class="admin-panel staff-profile-card">
                    <?php $staffAvatarUrl = publicMediaUrl($staff['avatar_url'] ?? null); ?>
                    <?php if ($staffAvatarUrl !== null): ?>
                        <img class="staff-profile-avatar" src="<?= htmlspecialchars($staffAvatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <span class="state-pill <?= htmlspecialchars($isActive ? 'state-active' : '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($isActive ? 'Đang hoạt động' : 'Ngừng hoạt động', ENT_QUOTES, 'UTF-8') ?></span>
                    <h2><?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($staff['title'], ENT_QUOTES, 'UTF-8') ?> · <?= (int) $staff['experience_years'] ?> năm kinh nghiệm</p>
                    <p><?= htmlspecialchars($staffLocation['name'] ?? 'Chi nhánh không xác định', ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($staff['phone'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p><?= htmlspecialchars($staff['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                    <div class="staff-rating"><strong>Hoa hồng <?= htmlspecialchars((string) $staff['commission_rate'], ENT_QUOTES, 'UTF-8') ?>%</strong><span>Tài khoản: <?= htmlspecialchars($staff['status'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <details>
                        <summary>Sửa hồ sơ</summary>
                        <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-staff" data-method="PUT" class="admin-form-grid">
                            <?= csrfHiddenInput() ?>
                            <input type="hidden" name="staff_id" value="<?= (int) $staff['staff_id'] ?>">
                            <label>Họ tên <input name="full_name" maxlength="100" value="<?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Số điện thoại <input name="phone" type="tel" value="<?= htmlspecialchars($staff['phone'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Email <input name="email" type="email" value="<?= htmlspecialchars($staff['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label>
                            <input type="hidden" name="avatar_url" value="<?= htmlspecialchars($staff['avatar_url'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <div class="admin-image-control" data-image-control>
                                <img data-image-preview data-original-src="<?= htmlspecialchars($staffAvatarUrl ?? '', ENT_QUOTES, 'UTF-8') ?>" <?php if ($staffAvatarUrl !== null): ?>src="<?= htmlspecialchars($staffAvatarUrl, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?> alt="Ảnh <?= htmlspecialchars($staff['full_name'], ENT_QUOTES, 'UTF-8') ?>" <?= htmlspecialchars($staffAvatarUrl === null ? 'hidden' : '', ENT_QUOTES, 'UTF-8') ?>>
                                <label>Ảnh đại diện <input data-image-upload name="staff_avatar" type="file" accept="image/jpeg,image/png,image/webp"></label>
                                <small>JPG, PNG hoặc WebP · tối đa 5 MB</small>
                            </div>
                            <label><input name="remove_image" type="checkbox" value="1"> Xóa ảnh đại diện hiện tại</label>
                            <label>Mật khẩu mới <input name="password" type="password" minlength="6" autocomplete="new-password"></label>
                            <label>Chi nhánh
                                <select name="location_id" required>
                                    <?php foreach ($locations as $location): ?>
                                        <?php if ((int) $location['is_active'] === 1 || (int) $location['id'] === (int) $staff['location_id']): ?>
                                            <option value="<?= (int) $location['id'] ?>" <?= (int) $location['id'] === (int) $staff['location_id'] ? 'selected' : '' ?>><?= htmlspecialchars($location['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Chức danh <input name="title" maxlength="50" value="<?= htmlspecialchars($staff['title'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Số năm kinh nghiệm <input name="experience_years" type="number" min="0" step="1" value="<?= (int) $staff['experience_years'] ?>" required></label>
                            <label>Hoa hồng (%) <input name="commission_rate" type="number" min="0" max="100" step="0.01" value="<?= htmlspecialchars((string) $staff['commission_rate'], ENT_QUOTES, 'UTF-8') ?>" required></label>
                            <label>Tài khoản <select name="status"><option value="active" <?= htmlspecialchars($staff['status'] === 'active' ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>>Hoạt động</option><option value="banned" <?= htmlspecialchars($staff['status'] === 'banned' ? 'selected' : '', ENT_QUOTES, 'UTF-8') ?>>Khóa</option></select></label>
                            <label>Hồ sơ <select name="is_active"><option value="1" <?= (int) $staff['is_active'] === 1 ? 'selected' : '' ?>>Hoạt động</option><option value="0" <?= (int) $staff['is_active'] !== 1 ? 'selected' : '' ?>>Ngừng hoạt động</option></select></label>
                            <label class="wide-field">Dịch vụ được phân công
                                <select name="service_ids" multiple size="4">
                                    <?php foreach ($services as $service): ?>
                                        <?php if ((int) $service['is_active'] === 1): ?>
                                            <option value="<?= (int) $service['id'] ?>" <?= in_array((int) $service['id'], $staff['service_ids'], true) ? 'selected' : '' ?>><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <small>Giữ Ctrl hoặc Command để chọn nhiều dịch vụ.</small>
                            </label>
                            <input type="hidden" name="service_ids_present" value="1">
                            <label class="wide-field">Giới thiệu <textarea name="bio"><?= htmlspecialchars($staff['bio'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></label>
                            <button class="dark" type="submit">Lưu hồ sơ</button>
                            <small data-form-message aria-live="polite"></small>
                        </form>
                        <?php if ($isActive): ?>
                            <form data-api-form data-endpoint="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>?act=admin-api-staff" data-method="DELETE" class="delete-form" data-confirm="Ngừng hoạt động nhân viên này?">
                                <?= csrfHiddenInput() ?>
                                <input type="hidden" name="staff_id" value="<?= (int) $staff['staff_id'] ?>">
                                <button type="submit" class="danger-button">Ngừng hoạt động</button>
                                <small data-form-message aria-live="polite"></small>
                            </form>
                        <?php endif; ?>
                    </details>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
