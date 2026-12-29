# Kiểm thử — 29/12/2026

Đã chạy trên WordPress **7.2**, PHP **8.3.6**, MySQL **8.0.46**, Chrome headless. Lượt kiểm thử trình duyệt ban đầu chạy trên bản riêng trong `/tmp/mam-xanh-tools`. Repo hiện có cả WordPress core. Cấu hình, tài khoản và database được tạo riêng cho từng bản cài.

## Kết quả

- PHP lint: toàn bộ 31 file PHP theme/plugin/test đạt; JavaScript theme/admin/browser-test qua `node --check`. JSON fixture và theme JSON đọc được.
- Import: lần đầu 67 bản ghi nội dung gồm 6 term + 55 sản phẩm + 3 trang + 3 slide; lần hai tạo **0**, bỏ qua **67**. Có 65 ảnh riêng được nhập Media Library.
- Thử chỉnh metadata của một sản phẩm, chạy lại import: giữ nguyên chỉnh sửa. Dry-run sau đó không tạo dữ liệu và báo 0 bản ghi thiếu.
- **78 integration assertions**: đủ 55 sản phẩm publish, đúng số theo 6 term, có ảnh/giá mặc định, ba slide, menu, static home; map allowlist; sanitize settings; gallery nhận image attachments; chặn thiếu nonce/sai nonce/không đăng nhập; cho phép quyền hợp lệ và sanitize; featured trước; related không chứa sản phẩm hiện tại.
- Browser: xem [kết quả đầy đủ](docs/browser-test-results.txt). Homepage và các trang archive/taxonomy/detail/about/contact/search kiểm tra tại **1440/1024/768/390/320px**, không tràn ngang; một H1 mỗi trang.
- Browser: next/prev slider, search focus/Escape, menu và submenu mobile, filter mobile/Escape, gallery dialog; archive 12/trang và trang 2, taxonomy chỉ đúng 6 rau mầm, empty search, tìm Unicode, search XSS không thực thi, related loại sản phẩm hiện tại. Không có JS exceptions hoặc request HTTP >=400 trong các trang hợp lệ đã duyệt.
- HTTP: home/archive/page 2/taxonomy/detail/about/contact/search/XML sitemap trả 200. Đường dẫn không tồn tại trả **HTTP 404 thật**.
- Tắt plugin catalogue: trang chủ vẫn HTTP 200, một H1, không fatal. Bật lại sau khi thử.
- Tắt cả ba slide: hero fallback có một H1, không có slider. Bật lại sau khi thử.
- `WP_DEBUG` và log bật trên local: không sinh PHP warning/fatal log trong lượt thử.

Xem [ảnh desktop](docs/screenshots/home-desktop.png), [ảnh mobile](docs/screenshots/home-mobile.png) và [kết quả WordPress](docs/wordpress-test-results.txt).

## Chạy lại

Chỉ chạy trên bản demo local/staging **riêng**, vì integration test tạo/xóa một sản phẩm draft tạm. Không chạy trên production hoặc site staging chứa nội dung cần giữ nguyên cho công việc khác.

```bash
find wp-content -name '*.php' -print0 | xargs -0 -n1 php -l
php -l tests/wordpress-integration.php
node --check wp-content/themes/mam-xanh/assets/js/main.js
node --check wp-content/plugins/mam-xanh-catalog/assets/admin.js
node --check tests/browser-check.mjs
wp seed-catalog import-demo --dry-run
wp seed-catalog import-demo --yes
wp seed-catalog import-demo --yes
wp eval-file /absolute/path/to/repo/tests/wordpress-integration.php
```

Browser test cần Node 22+, Chrome chạy riêng với DevTools trên localhost và WordPress local đã có demo:

```bash
google-chrome --headless=new --no-sandbox --disable-gpu \
  --remote-debugging-port=9224 --remote-debugging-address=127.0.0.1 \
  --user-data-dir=/tmp/mam-xanh-chrome about:blank
MX_BASE_URL=http://127.0.0.1:8094 node tests/browser-check.mjs
```

`--no-sandbox` ở đây chỉ dành cho trình duyệt headless test trong môi trường cô lập; không dùng profile trình duyệt cá nhân. Có thể đổi `MX_DEBUG_URL` và `MX_SCREENSHOT_DIR`. Dừng Chrome sau kiểm tra, không để cổng DevTools mở.

## Giới hạn còn lại

- Chưa cài Polylang và chưa có bản dịch Anh: chưa xác minh end-to-end VI/EN hoặc `/en/`. Switcher đang ẩn đúng khi thiếu plugin/bản dịch.
- Chưa kiểm thử mọi tổ hợp WP >=6.6/PHP >=8.0, Safari/iOS thật, assistive technology hoặc keyboard navigation đầy đủ với screen reader.
- Chưa chạy Lighthouse/Core Web Vitals trên mạng thật, kiểm toán accessibility/bảo mật độc lập hoặc thử tải lớn. Kiểm tra hiện tại là functional/browser smoke tests, không phải chứng nhận bảo mật hay WCAG đầy đủ.
- Chưa có hosting DirectAdmin, domain, SSL hoặc cấu hình cache production để kiểm tra deploy/rollback thực tế.
- Contact/map chưa có thông tin thật: đã thử validation và trạng thái chưa cấu hình; cần kiểm tra gọi/Zalo/email/Google Maps thực tế sau khi khách cung cấp dữ liệu.
- Chưa có plugin SEO để quản trị meta description từng trang. Không có form liên hệ/SMTP vì nằm ngoài phạm vi hiện tại.
- Demo sử dụng hình vẽ nhóm cây; không thay thế bộ ảnh giống/bao bì chính xác. Cần dữ liệu sản phẩm và pháp lý được duyệt trước production.
