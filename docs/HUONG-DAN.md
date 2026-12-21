# Hướng dẫn LaraShop (tiếng Việt)

Tài liệu dành cho bạn: hiểu code, chạy thử, trả lời phỏng vấn. **Hãy đọc kỹ mục 2 và 3 trước khi đưa dự án vào CV**: nhà tuyển dụng sẽ hỏi "vì sao làm vậy".

---

## 1. Chạy thử

Máy hiện tại bị Smart App Control chặn PHP, nên có 3 cách:

- **GitHub Codespaces** (dễ nhất): trên trang repo bấm *Code → Codespaces → Create*. Trong terminal của Codespaces, chạy:
  ```bash
  composer install && cp .env.example .env && php artisan key:generate
  touch database/database.sqlite && php artisan migrate --seed && php artisan serve
  ```
- **Máy khác / WSL / Laragon** (nếu không bị chặn): dùng đúng các lệnh ở trên.
- **Docker**: `docker compose up --build` (xem README).

Tài khoản demo (mật khẩu `password123`):

| Email | Vai trò |
| --- | --- |
| `admin@larashop.test` | quản trị |
| `staff@larashop.test` | nhân viên |
| `customer@larashop.test` | khách hàng |

---

## 2. Đọc code theo thứ tự này

1. **`database/migrations/`**: thiết kế bảng.
   - Tiền lưu bằng **số nguyên VND**, không dùng float, để tránh sai số làm tròn.
   - `order_items` lưu **bản chụp** (snapshot) tên, SKU và giá tại lúc mua: sản phẩm có đổi giá sau này thì đơn cũ vẫn đúng.
   - Index đặt theo đúng các câu truy vấn thực tế, ví dụ `(is_active, category_id)` và `(status, created_at)`.
2. **`app/Enums/OrderStatus.php`**: vòng đời đơn hàng viết dưới dạng máy trạng thái (state machine). Nó quy định trạng thái nào được chuyển sang trạng thái nào, ví dụ đơn đang giao thì không được hủy.
3. **`app/Services/CheckoutService.php`**: **phần quan trọng nhất**.
   - Mọi bước nằm trong `DB::transaction`.
   - `lockForUpdate()` khóa các dòng sản phẩm (`SELECT ... FOR UPDATE`), nên 2 người không thể cùng mua món hàng cuối cùng.
   - Luôn khóa **theo thứ tự id tăng dần** để tránh deadlock.
   - Kiểm tra lại tồn kho và giá ngay lúc thanh toán, vì giỏ hàng có thể đã cũ.
   - Mã giảm giá cũng bị khóa, nên một mã giới hạn 100 lượt không bị dùng tới lượt thứ 101.
   - Gửi email **sau khi commit** thông qua event và listener chạy trong queue, để khách không phải chờ mail server.
4. **`app/Services/OrderService.php`**: đổi trạng thái đơn. Khi hủy đơn thì hoàn kho, trả lại lượt dùng mã giảm giá và ghi nhật ký (audit log).
5. **Phân quyền**:
   - `app/Http/Middleware/EnsureUserHasRole.php`: chặn ở mức route, ví dụ `role:admin,staff`.
   - `app/Policies/*`: quy định chi tiết, ví dụ khách chỉ xem được đơn của mình, nhân viên không được xóa sản phẩm.
   - `User::$fillable` **cố ý không có `role`**: gửi `"role":"admin"` khi đăng ký vẫn chỉ tạo tài khoản khách hàng. Có test riêng cho trường hợp này.
6. **`app/Http/Requests/`**: validate đầu vào. **`app/Http/Resources/`**: quy định định dạng JSON trả về.
7. **`bootstrap/app.php`**: lỗi nghiệp vụ (`BusinessRuleException`) trả về 422 JSON cho API, còn trên web thì hiện thông báo flash.
8. **`app/Providers/AppServiceProvider.php`**:
   - `preventLazyLoading`: khi không chạy production, nếu code bị lỗi N+1 query thì test fail ngay.
   - Rate limit: đăng nhập tối đa 5 lần/phút, checkout tối đa 10 lần/phút.

---

## 3. Câu hỏi phỏng vấn và cách trả lời bằng dự án

**Hai người cùng mua sản phẩm cuối cùng thì sao?**
Checkout chạy trong transaction và khóa dòng sản phẩm bằng `lockForUpdate`. Người đến sau phải chờ người đến trước commit, khi đó tồn kho đã về 0 nên bị từ chối với mã 422. Các dòng được khóa theo thứ tự id để không gây deadlock.

**Vì sao không lưu giá bằng float/decimal?**
VND không có phần thập phân, nên lưu số nguyên là chính xác tuyệt đối và tính toán nhanh hơn.

**Xác thực khác phân quyền thế nào?**
Xác thực trả lời câu hỏi "bạn là ai": dùng token Sanctum cho API và session cho web. Phân quyền trả lời "bạn được làm gì": middleware kiểm tra vai trò, Policy kiểm tra quyền trên từng bản ghi cụ thể.

**Làm sao tránh N+1 query?**
Dùng eager loading (`with()`, `withCount()`), và bật `preventLazyLoading` để test fail ngay khi có N+1. Dashboard tính toán bằng truy vấn tổng hợp (`GROUP BY`, `SUM`) ngay trong SQL, không lặp qua từng dòng bằng PHP.

**Thiết kế REST API thế nào?**
- Có version (`/api/v1`).
- Dùng đúng phương thức HTTP và mã trạng thái: 201 khi tạo mới, 204 khi xóa, 401, 403, 404, 422, 429.
- Validate bằng FormRequest, định dạng dữ liệu trả về bằng Resource.
- Có phân trang và bộ lọc.
- Lỗi trả về theo một cấu trúc JSON thống nhất.

**Bạn test thế nào?**
Có 84 test:
- Feature test gọi API và trang web giống như người dùng thật.
- Unit test cho máy trạng thái đơn hàng, cách tính mã giảm giá và phí vận chuyển.

CI chạy test trên cả SQLite và MySQL, sau đó build Docker image và gọi thử ứng dụng.

**Vì sao tách Service ra khỏi Controller?**
API và giao diện web dùng chung một logic. Controller chỉ nhận request và trả response, quy tắc nghiệp vụ nằm một chỗ, nên dễ test và dễ sửa.

---

## 4. Gợi ý ghi vào CV

```
LaraShop · E-commerce REST API & Storefront (Laravel 13, MySQL)
github.com/long1511/LaraShop
- Designed a versioned REST API (30+ endpoints) with Sanctum token auth,
  role-based authorization (middleware + policies) and rate limiting.
- Implemented checkout in a single DB transaction with row locks
  (SELECT ... FOR UPDATE) to prevent overselling and coupon over-use.
- Modelled orders as a state machine with audit log; cancelling restores
  stock and coupon usage.
- 84 PHPUnit tests run on SQLite and MySQL in GitHub Actions; Docker image.
```

## 5. Việc nên tự làm thêm (để dự án là của bạn)

1. **Upload ảnh sản phẩm**: lưu bằng `Storage`, validate kiểu file và dung lượng. *Dễ.*
2. **Quên mật khẩu**: dùng chức năng password reset có sẵn của Laravel. *Dễ.*
3. **Tài liệu API dạng OpenAPI/Swagger**, ví dụ dùng gói Scribe. *Trung bình.*
4. **Tích hợp thanh toán VNPay hoặc MoMo** ở môi trường sandbox. *Khó*, nhưng rất được nhà tuyển dụng Việt Nam đánh giá cao.
5. **Xuất báo cáo doanh thu ra Excel** bằng `maatwebsite/excel`. *Trung bình.*
