# Mầm Xanh — WordPress seed catalogue

Custom theme và plugin theo đặc tả `chseeds-wordpress.md`. Website giới thiệu doanh nghiệp, danh mục và tìm kiếm hạt giống; hỏi giá qua điện thoại/Zalo/email đã cấu hình. Không dùng WooCommerce.

## Source

- WordPress core 7.2 ở thư mục gốc, gồm `wp-admin/`, `wp-includes/` và `wp-config-sample.php`.
- `wp-content/themes/mam-xanh/`: theme, template, CSS/JS cục bộ.
- `wp-content/plugins/mam-xanh-catalog/`: loại nội dung hạt giống và banner, nhóm hạt giống, cài đặt, trường ACF, Media Library và công cụ nhập demo từ admin hoặc WP-CLI.
- `wp-content/plugins/advanced-custom-fields/` và `wp-content/plugins/classic-editor/`: ACF bản miễn phí và Classic Editor từ WordPress.org.
- `data/demo-products.json` trong plugin: 6 nhóm, 55 sản phẩm với slug xác định.
- `data/images/`: 65 ảnh demo tự tạo. Mỗi ảnh sản phẩm ghi rõ DEMO, chỉ minh họa **nhóm cây**, không mô tả chính xác từng giống hoặc bao bì thật.
- `scripts/create-demo-images.py`: tái tạo bộ ảnh (Python 3 + Pillow; chỉ cần khi muốn tái tạo, website không cần Python).
- `tests/`: kiểm thử WordPress và Chrome; xem [TESTING.md](TESTING.md).

`wp-config.php`, database, ảnh upload và cấu hình riêng của hosting được quản lý theo từng môi trường. Môi trường đã kiểm tra gồm **PHP 8.3.6, WordPress 7.2, MySQL 8.0.46**. Theme/plugin khai báo PHP >=8.0, WP >=6.6.

## Cài mới từ repo

Trỏ document root của website vào thư mục chứa `index.php` của dự án và tạo một database MySQL/MariaDB riêng. Mở `/wp-admin/install.php` để nhập cấu hình và tạo tài khoản admin. Nếu dùng WP-CLI, chạy các lệnh sau từ thư mục gốc và thay các giá trị ví dụ cho đúng môi trường. WP-CLI sẽ hỏi mật khẩu database và mật khẩu admin.

```bash
wp config create --dbname=mam_xanh --dbuser=mam_xanh --dbhost=localhost --prompt=dbpass
wp core install --url=https://example.test --title='Mầm Xanh' \
  --admin_user=mamxanh-admin --admin_email=admin@example.test --prompt=admin_password
wp plugin activate mam-xanh-catalog advanced-custom-fields classic-editor
wp theme activate mam-xanh
wp rewrite structure '/%postname%/'
```

Trên bản local/staging, vào **Hạt giống → Nhập dữ liệu mẫu** để tạo trang, menu và nội dung mẫu. Nếu đã có site WordPress với dữ liệu cần giữ, cài riêng theme và plugin theo hướng dẫn bên dưới.

## Cài vào WordPress có sẵn

1. Backup trước khi thay đổi site đang có dữ liệu. Kiểm tra PHP, MySQL/MariaDB, HTTPS, thư viện GD và permalink.
2. Copy hai thư mục `mam-xanh` và `mam-xanh-catalog` đến đúng `wp-content/themes/` và `wp-content/plugins/`. Không ghi đè theme/plugin khác.
3. Bật **Mầm Xanh Catalogue**, **Advanced Custom Fields** và **Classic Editor**, sau đó bật theme **Mầm Xanh**. Có thể cài ACF và Classic Editor từ danh mục plugin WordPress nếu đang chuyển riêng theme và plugin catalogue.
4. Vào **Cài đặt → Đường dẫn tĩnh**, chọn dạng tên bài và lưu. Nếu dùng WP-CLI:

```bash
wp plugin activate mam-xanh-catalog advanced-custom-fields classic-editor
wp theme activate mam-xanh
wp rewrite structure '/%postname%/'
wp rewrite flush
```

Bật plugin sẽ flush rewrite một lần. Không flush mỗi request. Plugin bị tắt thì theme vẫn render trang tĩnh và thông báo nhắc admin.

## Demo — chỉ local/staging

Trên bản cài **mới, riêng để thử**, xác nhận môi trường là local/staging. Không thay `WP_ENVIRONMENT_TYPE` của production chỉ để vượt qua khóa importer.

Mở **Hạt giống → Nhập dữ liệu mẫu** bằng tài khoản quản trị. Chọn **Xem trước** để đếm mục thiếu, rồi chọn **Nhập bộ mẫu** để lưu. Nếu dùng dòng lệnh, có thể thực hiện cùng thao tác bằng WP-CLI.

```bash
# Chỉ trên bản local mới tạo:
wp config set WP_ENVIRONMENT_TYPE local
wp seed-catalog import-demo --dry-run
wp seed-catalog import-demo --yes
```

Importer:

- Tạo 6 nhóm, 55 sản phẩm, 3 slide và 3 trang, gắn marker `_mxc_demo=v1`.
- Nhập ảnh vào Media Library, gắn ảnh từng sản phẩm và danh mục.
- Tạo menu WordPress chính/footer nếu vị trí chưa được gán; không sửa menu đã có.
- Chỉ chọn static front page nếu site chưa có trang chủ và trang demo vừa được tạo.
- Chỉ thêm bộ thiết lập nếu option chưa tồn tại.
- Giữ nguyên mọi bản ghi có slug tương ứng, kể cả đã sửa hoặc ở trạng thái draft/trash; chạy lại không nhân bản hoặc ghi đè.
- `--dry-run` không ghi dữ liệu, báo số bản ghi thiếu/đã có; không tính ảnh, options và menu vào số đó.
- Khóa import nếu môi trường là `production`. Không triển khai lệnh xóa demo.

Nếu slug demo đã thuộc về một trang/sản phẩm khác, importer giữ bản ghi đó. Vì vậy chỉ bảo đảm fixture đủ đúng số lượng trên site mới/riêng, cần kiểm tra kết quả khi nhập vào staging đã có nội dung. Import không chạy tự động khi kích hoạt plugin.

Giá/đơn tối thiểu/cung ứng mặc định “Liên hệ”; không có địa chỉ, số điện thoại, email, mã số thuế hoặc cam kết chất lượng giả. Không phát sinh link liên hệ nếu chưa cấu hình.

## Quản trị nội dung

**Trang → Trang chủ → Chỉnh sửa** là nơi nhập nội dung trang chủ. Nhấn **Cập nhật** một lần để lưu các khối, banner và thông tin chung.

**Trang chủ · Thương hiệu, liên hệ, chân trang và dịch vụ**:

- Thương hiệu, tagline, giới thiệu footer, liên hệ, người phụ trách, địa chỉ, giờ làm việc, pháp lý và bản quyền.
- Ảnh/nội dung giới thiệu và banner ngang nằm trong **Trang chủ · Nội dung các khối**, tại tab tương ứng. Dùng công tắc ẩn để tắt từng khối.
- Số sản phẩm/trang (mặc định 12), số sản phẩm mỗi section (1–8), thứ tự và bật/tắt section. Nhóm trống tự ẩn.
- Bốn giá trị dịch vụ và icon preset; phải xác thực nội dung trước khi công bố.
- Bật/tắt nút gọi, Zalo, email. Nhập Zalo bằng URL đầy đủ, ví dụ URL chính thức do doanh nghiệp cung cấp.
- URL bản đồ Google Maps; embed chỉ chấp nhận HTTPS trên `www.google.com`, `maps.google.com`, `www.google.com.vn`, đường dẫn `/maps/embed...`. Không nhận HTML iframe/script tự do.

**Giao diện → Tùy biến**: logo và favicon qua nhận diện website. **Giao diện → Menu**: gán menu vào “Menu chính” và “Menu chân trang”; có dropdown danh mục.

**Hạt giống → Thêm mới**: nhập tên và nội dung bằng Classic Editor, chọn **Nhóm hạt giống** và **Ảnh đại diện**, rồi điền giá, đơn tối thiểu, cung ứng, giao hàng, thanh toán, quy cách và thông tin phụ trách trong khung **Thông tin hạt giống** của ACF. Thêm ảnh phụ bằng **Thư viện ảnh sản phẩm** và bấm **Đăng**. Khi ACF tắt, các trường trở về khung mặc định của catalogue và dùng cùng dữ liệu đã lưu.

**Hạt giống → Nhóm hạt giống**: sửa tên/mô tả, ảnh và thứ tự. Có thể tạo danh mục con; sidebar dùng accordion cho nhóm con.

**Trang → Trang chủ → Banner đầu trang**: thêm/xóa banner, chọn ảnh desktop và ảnh mobile tùy chọn. Banner chỉ hiển thị ảnh, không có chữ hoặc nút bấm. Dùng nút Lên/Xuống để đổi thứ tự, bỏ chọn Hiển thị để ẩn, rồi nhấn Cập nhật trang. Các banner cũ được đọc nguyên trạng cho đến lần lưu Trang chủ đầu tiên; sau đó dùng danh sách banner lưu trên trang, kể cả khi xóa hết. Bản ghi banner cũ vẫn được giữ lại; menu quản trị banner riêng đã ẩn. Slider tối đa 10 slide; demo có 3. Chỉ một slide thì không có controls/autoplay; không có ảnh banner hợp lệ thì ẩn khối banner. Slider đổi khoảng 5,5 giây, hỗ trợ trước/sau, dots, pause, swipe, hover/focus pause và reduced motion.

**Trang**: chỉnh Giới thiệu và Liên hệ trong WordPress Admin. Nếu tạo thủ công, chọn template tương ứng trong thuộc tính trang và đưa vào menu. Trang chủ quản lý banner, các khối nội dung, thông tin chung và thiết lập section trực tiếp trên màn hình sửa Trang chủ. Dữ liệu sản phẩm và nhóm vẫn nhập riêng ở mục Hạt giống. Logo/favicon vẫn đặt ở Giao diện → Tùy biến.

## Đa ngôn ngữ

Tiếng Việt hoạt động độc lập. Đã chuẩn bị text domains `mam-xanh`/`mam-xanh-catalog`, hooks CPT/taxonomy cho Polylang, đăng ký strings trong settings và switcher chỉ hiện các bản dịch có thật.

Chưa cài Polylang trong bản kiểm thử; **chưa có nội dung tiếng Anh, chưa xác nhận end-to-end VI/EN**. Để hoàn thiện: cài Polylang theo lựa chọn của chủ site, cấu hình tiếng Việt/Anh, dịch sản phẩm/danh mục/banner/trang, tạo menu từng ngôn ngữ, dịch strings settings và UI bằng file `.po/.mo` trong `languages/`. Thông tin kỹ thuật chuyên ngành cần bản dịch được duyệt. Không có Polylang thì ẩn switcher; không tạo `/en/` giả. Hiện theme không triển khai adapter riêng cho WPML.

## SEO và tài sản

Theme dùng title-tag, heading, permalink và ảnh/srcset của WP. XML sitemap và canonical theo WordPress; **meta description theo trang cần cấu hình bằng plugin SEO do chủ site lựa chọn**. Không tự tạo schema Product/giá 0/rating hay bản canonical trùng với plugin SEO.

Tất cả ảnh demo tự vẽ bằng code trong repo, không tải hoặc sao chép tài sản từ chseeds.vn. Thay bằng ảnh sản phẩm, giống cây và bao bì có quyền sử dụng trước production. Font runtime dùng system sans, không gọi CDN. Chỉ PHP/WP + JS thuần, không cần build Node hoặc framework frontend.

## DirectAdmin

Chưa có deployment production trong tác vụ này. Trên staging đã được duyệt:

1. Backup database và files; ghi lại theme/plugin đang active để rollback.
2. Kiểm tra phiên bản PHP/extensions, database và rewrite của Apache/LiteSpeed/Nginx theo hosting. Không tự thay PHP server.
3. Upload đúng hai thư mục source; có thể tự tạo ZIP riêng chứa thư mục `mam-xanh` và `mam-xanh-catalog` rồi cài từ wp-admin.
4. Activate plugin, activate theme; tạo nội dung thật, trang chủ, menu, nhận diện và settings. Chỉ nhập demo trên site mới/local/staging đã xác nhận.
5. Lưu permalink, bật HTTPS đúng domain, tắt hiển thị debug ngoài production; cấu hình plugin SEO/backup theo hệ thống.
6. Kiểm tra URL, tìm kiếm tiếng Việt, pagination, mobile, liên hệ và bản đồ. Thử cả khi chưa cấu hình liên hệ.
7. Rollback bằng revision/source theme/plugin cũ và bản backup đã chuẩn bị, không xóa dữ liệu catalogue tùy tiện.

Trước production cần: thương hiệu/logo thật, ảnh và thông số sản phẩm được xác thực, nội dung giới thiệu/pháp lý, hotline/Zalo/email/địa chỉ/map và nội dung tiếng Anh. Cần kiểm tra thực tế DirectAdmin, cache/CDN, SMTP nếu sau này thêm form, Lighthouse và quy trình biên tập VI/EN.
