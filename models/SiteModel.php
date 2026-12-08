<?php

require_once __DIR__ . '/LocationModel.php';
require_once __DIR__ . '/ServiceModel.php';
require_once __DIR__ . '/StaffModel.php';

class SiteModel
{
    private ?PDO $pdo;
    private ?LocationModel $locationModel = null;
    private ?ServiceModel $serviceModel = null;
    private ?StaffModel $staffModel = null;
    private ?array $locationsCache = null;
    private ?array $servicesCache = null;

    /**
     * Dùng chung kết nối cơ sở dữ liệu cho dữ liệu công khai.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo;
    }

    /**
     * Lấy các dịch vụ đang được quản trị viên bật.
     */
    public function services(): array
    {
        return $this->servicesCache ??= $this->serviceModel()->getActiveServices();
    }

    /**
     * Lấy thợ đang hoạt động, có thể giới hạn theo chi nhánh hoặc dịch vụ.
     */
    public function barbers(?int $locationId = null, ?int $serviceId = null): array
    {
        return $this->staffModel()->getActiveStaff($locationId, $serviceId);
    }

    /**
     * Lấy chi nhánh đang hoạt động từ danh mục quản trị.
     */
    public function branches(): array
    {
        return $this->locationsCache ??= $this->locationModel()->getActiveLocations();
    }

    /**
     * Lấy mã khuyến mãi hiện còn hiệu lực và lượt sử dụng.
     */
    public function activePromotions(): array
    {
        $statement = $this->connection()->query(
            'SELECT code, description, discount_type, discount_value, max_discount, min_order_value, end_date
             FROM promotions
             WHERE is_active = 1
                AND NOW() BETWEEN start_date AND end_date
                AND used_count < usage_limit
             ORDER BY end_date ASC, id ASC'
        );

        return $statement->fetchAll();
    }

    /**
     * Danh sách mẫu tóc biên tập riêng, không thuộc danh mục quản trị hiện tại.
     */
    public function styles(): array
    {
        return [
            ['category' => 'Tóc ngắn', 'name' => 'Textured crop', 'detail' => 'Gọn gàng · Cá tính · Dễ chăm sóc', 'image' => 'photo-1621605815971-fbc98d665033'],
            ['category' => 'Classic', 'name' => 'Modern pompadour', 'detail' => 'Lịch lãm · Bồng bềnh · Hiện đại', 'image' => 'photo-1508243529287-e21914733111'],
            ['category' => 'Classic', 'name' => 'Side part 7/3', 'detail' => 'Tinh tế · Thanh lịch · Chuẩn quý ông', 'image' => 'photo-1622296089863-eb7fc530daa8'],
            ['category' => 'Uốn & Texture', 'name' => 'Natural wave', 'detail' => 'Tự nhiên · Bồng nhẹ · Dễ tạo kiểu', 'image' => 'photo-1599351431202-1e0f0137899a'],
            ['category' => 'Tóc ngắn', 'name' => 'Low taper', 'detail' => 'Sạch sẽ · Hiện đại · Linh hoạt', 'image' => 'photo-1599351431202-1e0f0137899a'],
            ['category' => 'Uốn & Texture', 'name' => 'Messy texture', 'detail' => 'Phóng khoáng · Tạo độ phồng', 'image' => 'photo-1622296089863-eb7fc530daa8'],
        ];
    }

    /**
     * Lấy hoặc tạo kết nối dùng chung khi một danh mục cần truy vấn.
     */
    private function connection(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = require __DIR__ . '/../config/database.php';
        }

        return $this->pdo;
    }

    /**
     * Khởi tạo model chi nhánh khi được sử dụng.
     */
    private function locationModel(): LocationModel
    {
        return $this->locationModel ??= new LocationModel($this->connection());
    }

    /**
     * Khởi tạo model dịch vụ khi được sử dụng.
     */
    private function serviceModel(): ServiceModel
    {
        return $this->serviceModel ??= new ServiceModel($this->connection());
    }

    /**
     * Khởi tạo model nhân viên khi được sử dụng.
     */
    private function staffModel(): StaffModel
    {
        return $this->staffModel ??= new StaffModel($this->connection());
    }
}
