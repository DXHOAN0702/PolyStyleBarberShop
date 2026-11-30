<section class="admin-content">
    <header class="admin-heading"><h1>QUẢN LÝ LỊCH HẸN</h1><p>Theo dõi, xác nhận và sắp xếp lịch hẹn trên toàn hệ thống.</p></header>
    <div class="admin-toolbar"><input placeholder="Tìm tên, số điện thoại hoặc mã lịch hẹn..."><select><option>Tất cả chi nhánh</option><option>Quận 1</option><option>Quận 3</option></select><button class="dark">+ Tạo lịch hẹn</button></div>
    <div class="admin-tabs management-tabs"><button class="active">Tất cả (48)</button><button>Chờ xác nhận (6)</button><button>Đã xác nhận (9)</button><button>Hoàn tất (32)</button><button>Đã hủy (2)</button></div>
    <section class="admin-panel table-panel">
        <div class="admin-table appointment-table"><div class="thead"><span>GIỜ HẸN</span><span>KHÁCH HÀNG</span><span>DỊCH VỤ</span><span>BARBER</span><span>TRẠNG THÁI</span><span></span></div>
        <?php foreach ([['15:00','Trần Hoàng Long','Combo Gentleman','Minh Khang','Đã xác nhận'],['15:30','Nguyễn Quốc Bảo','Cắt tóc nam','Hoàng Nam','Đã xác nhận'],['16:00','Phạm Anh Duy','Uốn tạo kiểu','Đức Anh','Chờ xác nhận'],['16:30','Lê Đức Huy','Cắt tóc nam','Minh Khang','Chờ xác nhận'],['13:30','Phạm Anh Quân','Cắt tóc nam','Hoàng Hải','Hoàn tất'],['11:00','Võ Thành Đạt','Uốn tạo kiểu','Minh Khang','Hoàn tất']] as $row): ?>
            <div><span><?= $row[0] ?></span><span><?= $row[1] ?></span><span><?= $row[2] ?></span><span><?= $row[3] ?></span><span><?= $row[4] ?></span><button>Xem →</button></div>
        <?php endforeach; ?>
        </div>
        <div class="admin-pagination"><span>Hiển thị 6 kết quả</span><div>← 1 2 3 →</div></div>
    </section>
    <div class="admin-notice">20/11/2026 · Hôm nay có 6 lịch đang chờ xác nhận. Xử lý sớm để khách hàng không chờ.</div>
</section>
