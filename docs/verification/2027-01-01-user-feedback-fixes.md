# Sửa lỗi theo phản hồi người dùng — 01/01/2027

4 subagent nhập vai (khách lần đầu, contributor, moderator, thành viên cộng đồng) chạy song song trên bản local, tổng hợp lỗi rồi sửa.

## Lỗi chặn đã sửa
- **Không tìm lại được nháp/Fork nháp/bài chờ duyệt**: thêm trang `/toi/ideas` (Ý tưởng của tôi) liệt kê nháp, chờ duyệt, đã xuất bản, đang ẩn kèm lý do trả bài và nút viết tiếp; link trong menu tài khoản, trang hồ sơ và footer.
- **"Gửi duyệt" bỏ qua nội dung chưa tự lưu → mất nội dung**: form gửi duyệt/Fork giờ tự gọi lưu (autosave) trước rồi mới submit; nếu lưu lỗi thì dừng và hiện thông báo, không reload mất nội dung.
- **Fork bỏ qua kiểm tra độ giống**: `DuplicateDetector` tự chuẩn hoá nội dung khi `search_text` trống; seeder điền `search_text`/`content_hash` và tính `hot_score` (tab "Đang sôi nổi" có dữ liệu). Fork copy y hệt bị chặn (100%).
- **Fork đi đường vòng qua trang soạn thường**: sửa/lưu/gửi duyệt một bài Fork luôn quay về trang Fork (bắt buộc "Tôi thay đổi gì" + kiểm độ giống).
- **Cây Fork trống**: sửa lỗi ưu tiên toán tử trong `tree.blade.php` — cây render đủ nút gốc + nhánh.

## Gây khó chịu đã sửa
- Checkbox (ẩn danh, tag) giờ cũng tự lưu; giới hạn chọn tối đa 3 tag ngay trên form.
- Trang bài đang chờ duyệt (chủ bài xem) có banner "Chờ duyệt", ẩn nút Sửa/đổi tiến độ/ngày đăng.
- Trang Fork: nội dung tự lưu + kiểm độ giống trước khi gửi duyệt.
- Đếm bình luận thống nhất giữa card feed và trang bài (dùng `comment_count`).
- Báo cáo từng bình luận + trả lời (UI mới); chặn tự báo cáo bài/bình luận/sản phẩm của mình.
- Link "Trưng bày" hiện trên thanh điều hướng mobile cho cả khách; footer có link Khám phá/Trưng bày/Đăng nhập.
- Khách chưa xác minh email: banner nhắc xác minh, nút vote bị vô hiệu kèm hướng dẫn, thông báo lỗi tiếng Việt (`EnsureEmailIsVerifiedVi`).
- Tìm kiếm trên feed (`?q=`) theo tiêu đề/vấn đề/giải pháp.
- Sửa/xoá trả lời cấp 2 của chính mình.
- Nút "Trưng bày sản phẩm" với khách dẫn tới đăng nhập trước.
- Nhãn ô lý do trả bài ở `/mod` rõ ràng; Filament lọc Ý tưởng đổi nhãn "Trạng thái".

## Bằng chứng
- `php8.4 artisan test`: **78 passed (268 assertions)**, thêm `UserFeedbackFixesTest` (7 ca).
- Playwright: cây Fork render 2 nút; khách mobile thấy link Trưng bày (header + footer), không tràn ngang; menu có Ý tưởng của tôi; gửi duyệt ngay sau khi gõ → vào chờ duyệt (không mất nội dung); Fork copy y hệt → "giống bài gốc tới 100%" bị chặn; tìm kiếm "dinh" ra 2 kết quả.
- Ảnh: `docs/verification/screens/my-ideas.png`, `feed-mobile-after-fixes.png`.
