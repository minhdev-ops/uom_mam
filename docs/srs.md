# SRS Ươm – MVP Giai đoạn 1

Dec 26, 2026 · @Minh

## 1. Tổng quan và phân quyền

Ươm (tên tạm, chưa kiểm tra tên miền và nhãn hiệu) là nơi đăng ý tưởng thô, bỏ phiếu theo nhu cầu thật, phản biện và Fork thành phiên bản tốt hơn. Phase 1 chứng minh một vòng: **đăng → được đánh giá → được Fork**.

### 1.1 Stack chốt

| Lớp | Lựa chọn | Lý do |
| --- | --- | --- |
| Ứng dụng | Laravel 13, PHP 8.3+, một monolith ([release notes](https://laravel.com/php/docs/13.x/releases.md)) | Một repo, một lần deploy |
| Giao diện | Blade render phía server, Livewire cho form và vote, Tailwind CSS | SEO sẵn, không cần API riêng hay SPA |
| Database | PostgreSQL tự vận hành cùng VPS, extension `pg_trgm` | Đủ cho chống trùng, chưa cần search engine |
| Auth | Laravel: email + mật khẩu, Google OAuth | Không tách danh tính sang Supabase Auth |
| Hàng đợi, cache | Driver `database`; scheduler chạy bằng cron | Chưa cần Redis |
| Hạ tầng | 1 VPS (2 vCPU, 4 GB), Cloudflare, Turnstile, dịch vụ gửi email giao dịch | Chi phí cố định, dễ dự đoán |

Nếu muốn database được quản lý, dùng Supabase chỉ làm Postgres. Gói Free giới hạn 500 MB và [tạm dừng project sau 1 tuần ít hoạt động](https://supabase.com/docs/guides/platform/free-project-pausing.md), nên production cần gói Pro từ [25 USD/tháng](https://supabase.com/pricing.md).

### 1.2 Vai trò

| Hành động | Guest | Member | Moderator | Admin |
| --- | --- | --- | --- | --- |
| Đọc feed, ý tưởng, bình luận, cây Fork | Có | Có | Có | Có |
| Đăng ý tưởng, vote, bình luận, Fork, báo cáo | Không | Có | Có | Có |
| Sửa, xóa, đổi trạng thái tiến độ | Không | Bài của mình | Bài của mình | Bài của mình |
| Ẩn, khôi phục nội dung; khóa bình luận; đánh dấu trùng | Không | Không | Có | Có |
| Khóa tài khoản Member | Không | Không | Có | Có |
| Quản lý tag, bổ nhiệm Moderator | Không | Không | Không | Có |

**Business rules**

- BR-A1: Member phải xác minh email trước mọi thao tác ghi. Một tài khoản có đúng một `role`: `member`, `moderator`, `admin`.
- BR-A2: Moderator và Admin không sửa nội dung của người khác, chỉ ẩn hoặc khôi phục. Mọi thao tác quản trị ghi vào `moderation_logs` kèm lý do.
- BR-A3: Tài khoản bị khóa vẫn đăng nhập xem được, không ghi được.
- BR-A4: Xóa tài khoản thì ẩn danh hóa (tên hiển thị “Người dùng đã xóa”), giữ nguyên nội dung và cây Fork.

**Acceptance criteria**

- AC-A1: Guest bấm vote, bình luận hoặc Fork được đưa tới đăng nhập, sau đó quay lại đúng bài đó.
- AC-A2: Member chưa xác minh email gửi request ghi nhận HTTP 403 và nút gửi lại email xác minh.
- AC-A3: Member gọi trực tiếp route quản trị nhận HTTP 403; quyền được kiểm tra bằng Policy ở server.

## 2. Yêu cầu chức năng cốt lõi

Có 4 module; thứ tự build đề xuất: Auth → Module 1 → 2 → 3 → 4 → kiểm duyệt (mục 4).

### Module 1: Đăng và quản lý ý tưởng

| Trường | Bắt buộc khi xuất bản | Giới hạn (ký tự) |
| --- | --- | --- |
| Tiêu đề | Có | 10–100 |
| Vấn đề | Có | 50–1.000 |
| Giải pháp | Có | 50–2.000 |
| Đối tượng hưởng lợi | Có | 20–500 |
| Tag lĩnh vực | Có | 1–3 tag từ danh sách của Admin |
| Link sản phẩm | Khi chuyển sang “Đã ra sản phẩm” | URL `https`, tối đa 500 |

Mỗi bài có hai trường độc lập:

- `state` (hiển thị): `draft`, `published`, `hidden`, `deleted`.
- `progress_status` (tiến độ): `seeking_feedback` = Đang xin góp ý, `claimed` = Đã có người nhận làm, `shipped` = Đã ra sản phẩm.

**Business rules**

- BR-1.1: Nội dung là văn bản thuần, giữ xuống dòng; không HTML, không ảnh. Link tự nhận diện, gắn `rel="ugc nofollow"`.
- BR-1.2: Nháp được lưu khi còn thiếu trường, tối đa 20 nháp mỗi người, chỉ tác giả xem được.
- BR-1.3: Autosave sau 10 giây ngừng gõ. Request gửi kèm `lock_version`; lệch thì trả 409 và cho chọn “Tải bản mới” hoặc “Ghi đè”.
- BR-1.4: Form mới sinh `client_token` (UUID). Unique `(author_id, client_token)` chặn tạo hai bài khi bấm đúp hoặc mạng gửi lại.
- BR-1.5: Chỉ chủ bài đổi tiến độ. `claimed` nghĩa là chủ của **phiên bản này** đang làm. Người khác muốn làm thì Fork, nên không có tranh chấp nhận bài.
- BR-1.6: Chuyển tiến độ tự do theo chiều tiến (`seeking_feedback` → `claimed` → `shipped`, được bỏ bước). Được lùi `claimed` → `seeking_feedback`. Lùi từ `shipped` cần Moderator.
- BR-1.7: Mỗi lần sửa nội dung đã xuất bản tăng `content_version` và lưu snapshot vào `idea_revisions`. Nếu Vấn đề hoặc Giải pháp đổi, trang ghi “N phiếu được bỏ trước lần sửa gần nhất”.
- BR-1.8: Xóa là xóa mềm. Bài có Fork để lại trang thay thế “Tác giả đã gỡ bài”, cây vẫn nguyên.

**Acceptance criteria**

- AC-1.1: Đóng tab sau khi autosave, mở lại thấy đúng nội dung đã lưu.
- AC-1.2: Xuất bản thiếu hoặc sai độ dài: lỗi hiện dưới đúng trường, dữ liệu đã nhập không mất.
- AC-1.3: Gửi request xuất bản 2 lần liên tiếp chỉ tạo 1 bài.
- AC-1.4: Chọn `shipped` mà không có link hợp lệ thì không lưu được.

#### Chống trùng ý tưởng

| Tình huống | Cách phát hiện | Xử lý |
| --- | --- | --- |
| Cùng người đăng lại y hệt | `content_hash` = SHA-256 của tiêu đề, vấn đề, giải pháp đã chuẩn hóa | Unique index chặn, dẫn tới bài cũ |
| Gần giống bài của người khác | `pg_trgm` trên `search_text` (chữ thường, bỏ dấu) | Hiện tối đa 5 bài; chọn “Fork bài này” hoặc “Vẫn đăng” |
| Hai người đăng ý giống nhau cùng lúc | Không khóa | Cho cả hai; Moderator gắn `duplicate_of_id` sau |

Ngưỡng tương đồng khởi điểm 0,35, đặt trong config và chỉnh theo dữ liệu thật. Không tự động chặn bài của người khác vì so khớp mờ có thể nhận nhầm. Bài bị gắn trùng hiện banner dẫn tới bài gốc và đặt `noindex`; phiếu, bình luận, Fork giữ nguyên, không gộp.

### Module 2: Đánh giá và phản biện

| Tiêu chí | Mã | Câu hỏi hiển thị |
| --- | --- | --- |
| Nhu cầu cao | `need` | Bạn hoặc người quen đang gặp vấn đề này? |
| Khả thi | `feasible` | Làm được với nguồn lực hợp lý? |
| Sẵn sàng trả tiền | `pay` | Bạn sẽ trả tiền nếu có sản phẩm? |

**Business rules: vote**

- BR-2.1: Mỗi người bật/tắt độc lập từng tiêu chí, tối đa 1 phiếu mỗi tiêu chí mỗi bài. Không có downvote; phản đối thì viết “Lỗ hổng”.
- BR-2.2: Không vote bài của mình. Chỉ vote bài `published`.
- BR-2.3: API đặt trạng thái, không đảo trạng thái: `PUT` để vote, `DELETE` để bỏ. Gửi lặp không đổi kết quả.
- BR-2.4: Trong một transaction: `INSERT ... ON CONFLICT DO NOTHING`, chỉ tăng bộ đếm khi thật sự thêm dòng. Job hằng đêm đếm lại từ `votes`.
- BR-2.5: Phiếu không được chép sang bản Fork.

**Business rules: bình luận**

- BR-2.6: Bình luận gốc bắt buộc chọn loại: `suggestion` (Góp ý tính năng) hoặc `flaw` (Chỉ ra lỗ hổng). Trang có tab lọc theo loại.
- BR-2.7: Tối đa 2 cấp. Trả lời một câu trả lời vẫn nằm ở cấp 2, có `@tên`. Dài 10–2.000 ký tự.
- BR-2.8: Chủ bài đánh dấu lỗ hổng là “Đã xử lý”; bình luận vẫn hiển thị.
- BR-2.9: Sửa thì hiện “đã sửa”. Xóa bình luận có trả lời thì để lại “Bình luận đã xóa”.

**Acceptance criteria**

- AC-2.1: Nút vote đổi ngay khi bấm; server lỗi thì trả về trạng thái cũ và hiện thông báo.
- AC-2.2: Gửi 10 request `PUT` song song cho cùng một phiếu chỉ tăng bộ đếm 1.
- AC-2.3: Không gửi được bình luận gốc khi chưa chọn loại.
- AC-2.4: Lọc “Lỗ hổng” chỉ hiện luồng gốc loại `flaw` cùng các trả lời của chúng.

### Module 3: Fork / Phát triển tiếp

Bản Fork là một ý tưởng đầy đủ (vote, bình luận, trạng thái riêng), liên kết cố định với đúng một bài cha và đúng phiên bản đã chép.

![Diagram: Luồng Fork: kiểm tra bài gốc hai lần trước khi xuất bản (Luồng tạo và xuất bản một bản Fork)](images/chart-359e1861c4307d46.png)

+ Member bấm “Phát triển tiếp”
+ Bài gốc published, không phải của mình?
+ Từ chối 403, hiện lý do
+ Tạo nháp Fork, chép sẵn nội dung · ghim source\_revision\_id của bài gốc
+ Sửa nội dung và viết “Tôi thay đổi gì”
+ Khóa dòng bài gốc: có bị ẩn không?
+ Bị ẩn: chặn, giữ nguyên nháp
+ Khác bản nguồn đủ nhiều?
+ Giống từ 90%: yêu cầu sửa thêm
+ Xuất bản trong một transaction (highlighted) · tăng fork\_count bài cha, ghi published\_at · sau commit: email cho tác giả bài cha
+ Member bấm “Phát triển tiếp” → Bài gốc published, không phải của mình?
+ Bài gốc published, không phải của mình? → Tạo nháp Fork, chép sẵn nội dung
+ Tạo nháp Fork, chép sẵn nội dung → Sửa nội dung và viết “Tôi thay đổi gì”
+ Sửa nội dung và viết “Tôi thay đổi gì” → Khóa dòng bài gốc: có bị ẩn không?
+ Khóa dòng bài gốc: có bị ẩn không? → Khác bản nguồn đủ nhiều?
+ Khác bản nguồn đủ nhiều? → Xuất bản trong một transaction
+ Bài gốc published, không phải của mình? → Từ chối 403, hiện lý do
+ Khóa dòng bài gốc: có bị ẩn không? → Bị ẩn: chặn, giữ nguyên nháp
+ Khác bản nguồn đủ nhiều? → Giống từ 90%: yêu cầu sửa thêm

**Business rules**

- BR-3.1: Fork = 1 dòng `ideas` + 1 dòng `idea_forks`. `parent_idea_id` chỉ ghi lúc tạo và không sửa được, nên cây không thể có vòng lặp.
- BR-3.2: Chỉ Fork bài `published` của người khác. Độ sâu tối đa 10 cấp.
- BR-3.3: Mỗi người chỉ có 1 nháp Fork chưa xuất bản trên một bài cha; bấm lại thì mở nháp đó.
- BR-3.4: Chép tiêu đề, vấn đề, giải pháp, đối tượng, tag. Không chép phiếu, bình luận, tiến độ, link sản phẩm.
- BR-3.5: Bắt buộc “Tôi thay đổi gì” (30–300 ký tự). Độ giống của vấn đề + giải pháp + đối tượng so với bản nguồn phải dưới 0,9 (`pg_trgm`, chỉnh được).
- BR-3.6: Trang Fork luôn hiện “Phát triển từ *bài cha* của @tác giả, bản n” và chuỗi tổ tiên tới bài gốc. Hệ thống sinh, không ai sửa hay ẩn được.
- BR-3.7: Trước lần xuất bản đầu tiên, Member đồng ý điều khoản: người khác được Fork bài của mình kèm ghi nguồn.
- BR-3.8: `fork_count` chỉ đếm Fork trực tiếp đang `published`; cập nhật khi xuất bản, ẩn, khôi phục, xóa.

**Xử lý xung đột**

| Tình huống | Xử lý |
| --- | --- |
| Bài cha được sửa sau khi Fork | Fork giữ snapshot; hiện “Bài cha đã cập nhật” kèm link so sánh, không tự merge |
| Tác giả xóa bài cha | Chặn Fork mới. Nháp đã có vẫn xuất bản được; ghi nguồn trỏ tới trang “đã gỡ” |
| Moderator ẩn bài cha vì vi phạm | Chặn Fork mới và xuất bản nháp. Fork đã công khai được giữ, Moderator xét riêng |
| Ẩn bài đúng lúc đang xuất bản Fork | Xuất bản dùng `SELECT ... FOR SHARE` trên bài cha; thao tác ẩn phải chờ hoặc đi trước |
| Bấm “Xuất bản” 2 lần | `UPDATE ... WHERE state = 'draft'`; 0 dòng thì trả kết quả cũ, không tăng đếm |
| Hai người cùng Fork một bài | Hợp lệ, thành hai nhánh anh em |
| Nút giữa cây bị ẩn hoặc xóa | Giữ vị trí trong cây bằng trang thay thế, không nối lại cha con |

**Hiển thị cây:** breadcrumb tổ tiên, danh sách Fork trực tiếp (10 bài/trang), trang “Toàn bộ cây” truy vấn theo `root_idea_id` (tối đa 200 nút). Bài gốc hiện thêm số nhánh đang làm và đã ra sản phẩm.

**Acceptance criteria**

- AC-3.1: Fork A → B → C: trang C hiện đủ B, A; trang A thấy B trong Fork trực tiếp và C trong toàn bộ cây.
- AC-3.2: Sửa hoặc xóa A không làm đổi nội dung của B.
- AC-3.3: Xuất bản B không sửa gì bị từ chối kèm thông báo.
- AC-3.4: Nháp Fork không xuất hiện ở feed, cây hay bộ đếm.
- AC-3.5: Xuất bản thành công gửi đúng 1 email cho tác giả bài cha, nếu người đó chưa tắt thông báo.

### Module 4: Feed và khám phá

| Tab | Sắp xếp | Ghi chú |
| --- | --- | --- |
| Mới nhất (mặc định) | `published_at DESC` | Sửa bài không đẩy bài lên |
| Nhiều người muốn trả tiền | `pay_count DESC, published_at DESC` | Mặc định bài đăng trong 30 ngày, có nút “Mọi lúc” |
| Đang sôi nổi | `hot_score DESC, published_at DESC` | Tính lại mỗi 10 phút |

```latex
hot\_score = 3 \times C_{72h} + 1 \times V_{72h} + 4 \times F_{72h}
```

C là số người bình luận, V là số người vote, F là số Fork xuất bản, đều trong 72 giờ gần nhất. Mỗi người tính một lần mỗi loại; không tính tác giả bài.

**Business rules**

- BR-4.1: Feed chỉ gồm bài `published`, chưa bị gắn trùng. Fork xuất hiện như bài thường, có nhãn “Fork từ …”.
- BR-4.2: Lọc tag (tối đa 3, điều kiện OR) AND một trạng thái tiến độ. Bộ lọc nằm trên URL để chia sẻ được.
- BR-4.3: 20 bài/trang, phân trang bằng cursor, là link thật để bot đọc được.
- BR-4.4: Thẻ bài hiện tiêu đề, 160 ký tự đầu của Vấn đề, tag, trạng thái, 3 bộ đếm vote, số bình luận, số Fork.
- BR-4.5: Tab “Đang sôi nổi” ẩn bài điểm 0; dưới 20 bài thì bổ sung bằng bài mới nhất.

**Acceptance criteria**

- AC-4.1: Mở URL có tab và bộ lọc ở trình duyệt khác cho cùng cách lọc.
- AC-4.2: Không có kết quả thì hiện nút xóa bộ lọc và nút đăng ý tưởng.
- AC-4.3: Tải thêm ở “Mới nhất” không lặp bài khi vừa có bài mới được đăng.

### Route chính

| Method và path | Chức năng | Quyền |
| --- | --- | --- |
| `GET /` | Feed, tham số `sort`, `tags`, `status`, `cursor` | Mọi người |
| `GET /i/{public_id}-{slug}` | Chi tiết; slug sai trả 301 về slug đúng | Mọi người |
| `GET /i/{public_id}/tree` | Cây Fork | Mọi người |
| `POST /ideas`, `PATCH /ideas/{id}` | Tạo nháp, lưu, sửa | Chủ bài |
| `POST /ideas/{id}/publish` | Xuất bản | Chủ bài |
| `PATCH /ideas/{id}/progress` | Đổi tiến độ | Chủ bài |
| `POST /ideas/{id}/forks` | Tạo nháp Fork | Member |
| `PUT`, `DELETE /ideas/{id}/votes/{criterion}` | Vote, bỏ vote | Member |
| `POST /ideas/{id}/comments` | Bình luận | Member |
| `POST /reports` | Báo cáo bài hoặc bình luận | Member |
| `/mod/*` | Hàng đợi kiểm duyệt | Moderator, Admin |

Các thao tác ghi có thể chạy qua action của Livewire; quy tắc quyền, giới hạn và validate giữ nguyên như bảng trên.

## 3. Cơ sở dữ liệu

PostgreSQL; khóa chính `bigint identity`, thời gian `timestamptz`, enum lưu bằng `varchar` + `CHECK`. URL dùng `public_id` để không lộ số thứ tự.

### 3.1 Bảng

**users**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | bigint | PK |
| name, username | varchar(60), varchar(30) | `username` UNIQUE, không phân biệt hoa thường |
| email | varchar(255) | UNIQUE |
| password, google\_id | varchar, nullable | `google_id` UNIQUE |
| role | varchar(10) | `member`, `moderator`, `admin` |
| email\_verified\_at, phone\_verified\_at, banned\_at, terms\_accepted\_at | timestamptz, nullable | Xem mục 4 về số điện thoại |
| created\_at, updated\_at | timestamptz |  |

**ideas**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id, public\_id | bigint, char(10) | PK; `public_id` UNIQUE |
| author\_id | bigint | FK users |
| client\_token | uuid | UNIQUE cùng `author_id` |
| title, slug | varchar(100), varchar(120) | Nullable khi nháp |
| problem, solution, audience | text | Nullable khi nháp |
| state | varchar(10) | `draft`, `published`, `hidden`, `deleted` |
| progress\_status | varchar(20) | Mặc định `seeking_feedback` |
| product\_url | varchar(500) | Bắt buộc nếu `shipped` |
| content\_version, lock\_version | int | Bản nội dung; khóa lạc quan |
| content\_hash, search\_text | char(64), text | Chống trùng |
| need\_count, feasible\_count, pay\_count, comment\_count, fork\_count | int, default 0 | Bộ đếm phi chuẩn hóa |
| hot\_score | int, default 0 | Job cập nhật |
| duplicate\_of\_id | bigint, nullable | FK ideas |
| comments\_locked | boolean | Moderator |
| published\_at, deleted\_at, created\_at, updated\_at | timestamptz |  |

**idea\_revisions**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| id | bigint | PK |
| idea\_id, version | bigint, int | FK ideas; UNIQUE cặp |
| title, problem, solution, audience | varchar, text | Snapshot bất biến |
| created\_at | timestamptz |  |

**idea\_forks**

| Trường | Kiểu | Ghi chú |
| --- | --- | --- |
| child\_idea\_id | bigint | PK, FK ideas: mỗi bài tối đa 1 cha |
| parent\_idea\_id, root\_idea\_id | bigint | FK ideas |
| source\_revision\_id | bigint | FK idea\_revisions |
| forked\_by | bigint | FK users |
| depth | smallint | 1–10 |
| change\_summary | varchar(300) | Bắt buộc khi xuất bản |
| published\_at, created\_at | timestamptz | `published_at` null khi còn nháp |

**Các bảng còn lại**

| Bảng | Trường | Ràng buộc |
| --- | --- | --- |
| tags | id, name varchar(50), slug, is\_active | `slug` UNIQUE; tag cũ chỉ tắt, không xóa |
| idea\_tags | idea\_id, tag\_id | PK cặp |
| votes | idea\_id, user\_id, criterion varchar(10), content\_version int, created\_at | PK (idea\_id, user\_id, criterion) |
| comments | id, idea\_id, user\_id, parent\_id null, type null, body text, client\_token, resolved\_at, edited\_at, hidden\_at, deleted\_at, created\_at | Gốc có `type`, trả lời không có; UNIQUE (user\_id, client\_token) |
| reports | id, reporter\_id, idea\_id null, comment\_id null, reason, note, status, handled\_by, created\_at | Đúng 1 trong 2 đích; mỗi người 1 report mỗi đích |
| moderation\_logs | id, actor\_id null, action, target\_type, target\_id, reason, created\_at | Chỉ thêm; `actor_id` null = hệ thống |

Bảng `notifications`, `sessions`, `jobs` dùng mặc định của Laravel.

### 3.2 Quan hệ

- users 1–N ideas, comments, votes, reports.
- ideas 1–N idea\_revisions, comments, votes; N–N tags qua idea\_tags.
- ideas 1–N idea\_forks theo `parent_idea_id`; 1–0..1 theo `child_idea_id`.
- comments 1–N comments theo `parent_id`, tối đa 1 tầng con.

### 3.3 Index và ràng buộc bắt buộc

```sql
CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE INDEX ideas_new ON ideas (published_at DESC, id DESC) WHERE state = 'published';
CREATE INDEX ideas_pay ON ideas (pay_count DESC, published_at DESC, id DESC) WHERE state = 'published';
CREATE INDEX ideas_hot ON ideas (hot_score DESC, published_at DESC, id DESC) WHERE state = 'published';
CREATE INDEX ideas_trgm ON ideas USING gin (search_text gin_trgm_ops);
CREATE UNIQUE INDEX ideas_no_repost ON ideas (author_id, content_hash) WHERE state = 'published';
CREATE UNIQUE INDEX ideas_client ON ideas (author_id, client_token);
CREATE UNIQUE INDEX one_fork_draft ON idea_forks (parent_idea_id, forked_by) WHERE published_at IS NULL;
CREATE INDEX forks_root ON idea_forks (root_idea_id);
CREATE INDEX comments_thread ON comments (idea_id, parent_id, created_at);

ALTER TABLE ideas ADD CONSTRAINT published_complete CHECK (
  state <> 'published' OR (title IS NOT NULL AND problem IS NOT NULL
  AND solution IS NOT NULL AND audience IS NOT NULL AND published_at IS NOT NULL));
ALTER TABLE ideas ADD CONSTRAINT shipped_has_url CHECK (
  progress_status <> 'shipped' OR product_url IS NOT NULL);
```

Xóa nháp Fork thì xóa cứng cả dòng `ideas` và `idea_forks`. Bài đã xuất bản chỉ xóa mềm; mọi FK tới `ideas` dùng `ON DELETE RESTRICT`, trừ dữ liệu con của nháp.

## 4. Yêu cầu phi chức năng

### 4.1 Chống spam và kiểm duyệt

| Hành động | Tài khoản dưới 24 giờ | Tài khoản thường |
| --- | --- | --- |
| Xuất bản ý tưởng (gồm Fork) | 2/ngày | 5/ngày |
| Tạo nháp Fork | 5/ngày | 10/ngày |
| Bình luận | 10/giờ | 30/giờ |
| Vote và bỏ vote | 30/phút | 60/phút |
| Báo cáo | 3/ngày | 10/ngày |

- BR-5.1: Đăng ký tối đa 3 tài khoản/giờ/IP. Có Turnstile, honeypot và chặn email dùng một lần.
- BR-5.2: Tài khoản dưới 24 giờ được tối đa 1 link trong mỗi bài hoặc bình luận.
- BR-5.3: 3 báo cáo từ 3 tài khoản trên 7 ngày tuổi thì tự ẩn và vào hàng đợi. Moderator khôi phục thì không tự ẩn lại.
- BR-5.4: Khi khóa tài khoản spam, Moderator được chọn “hủy phiếu”; hệ thống xóa phiếu và đếm lại.
- AC-5.1: Vượt giới hạn nhận HTTP 429 kèm thời gian thử lại; nội dung đang soạn không mất.
- AC-5.2: Bài bị ẩn biến mất khỏi feed, sitemap và cache trong 60 giây.

### 4.2 SEO và chia sẻ

- Trang chi tiết trả đủ nội dung trong HTML đầu tiên, đọc được khi tắt JavaScript.
- Mỗi trang có `title`, `meta description` (155 ký tự đầu của Vấn đề), canonical, `og:title`, `og:description`, `og:url`, `og:image`, `twitter:card`.
- `og:image` Phase 1 là một ảnh mặc định 1200×630.
- `sitemap.xml` cập nhật hằng ngày, chỉ gồm bài công khai. JSON-LD kiểu `DiscussionForumPosting`.
- Nháp và bài ẩn trả 404; bài đã xóa không có Fork trả 410; trang thay thế và bài trùng đặt `noindex`.

### 4.3 Hiệu năng

Đo với 10.000 ý tưởng, 100.000 bình luận, 100 người dùng đồng thời.

| Chỉ số | Ngưỡng |
| --- | --- |
| TTFB feed và chi tiết (p95) | ≤ 500 ms |
| LCP trên mobile 4G (p75) | ≤ 2,5 giây |
| Phản hồi server khi vote (p95) | ≤ 300 ms |
| JavaScript tải lần đầu, nén gzip | ≤ 150 KB |
| Truy vấn database cho một trang feed | ≤ 8, không N+1 |

Bình luận tải 20 luồng mỗi lần. Asset tĩnh cache qua Cloudflare; Phase 1 không cache HTML của người đã đăng nhập.

### 4.4 Bảo mật và vận hành

- CSRF, escape đầu ra, Policy cho mọi thao tác ghi, giới hạn đăng nhập sai 5 lần/phút.
- `pg_dump` mã hóa hằng ngày ra nơi lưu ngoài VPS, giữ 14 ngày; thử khôi phục trước khi mở công khai.
- Ghi lỗi tập trung; cảnh báo khi tỷ lệ HTTP 5xx vượt 1% trong 5 phút.
- Ghi sự kiện `signup`, `idea_published`, `vote_added`, `comment_created`, `fork_published` để đo vòng đăng → đánh giá → Fork.

### 4.5 Pháp lý: cần chốt trước khi code Auth

Nếu vận hành tại Việt Nam, [Nghị định 147/2024/NĐ-CP](https://luatvietnam.vn/tin-van-ban-moi/tu-25-12-2024-tai-khoan-mang-xa-hoi-da-xac-thuc-bang-so-dien-thoai-moi-duoc-dang-bai-186-99855-article.html) có thể áp dụng cho Ươm như một mạng xã hội:

- Tài khoản phải [xác thực bằng số điện thoại di động Việt Nam](https://hatinh.gov.vn/vi/bai-viet/xac-thuc-tai-khoan-mang-xa-hoi-bang-so-dien-thoai-di-dong) (hoặc số định danh) mới được đăng và bình luận.
- Mạng xã hội trong nước cần [giấy phép hoặc giấy xác nhận thông báo](https://kpmg.com/vn/vi/home/phan-tich-chuyen-sau/2025/02/understanding-vietnam-new-internet-regulations.html), tùy lượng truy cập.
- Dữ liệu cá nhân còn chịu quy định bảo vệ dữ liệu cá nhân hiện hành.

Hỏi luật sư về bản hiện hành và nghĩa vụ cụ thể. Schema đã có `phone_verified_at`; code đặt cờ `REQUIRE_PHONE_OTP` để bật xác thực OTP trước thao tác ghi. Chi phí SMS và hồ sơ cấp phép cần tính vào kế hoạch ra mắt.

## 5. Ngoài phạm vi Phase 1

Dev không build các mục sau, kể cả “làm sẵn khung”:

- Chat, tin nhắn riêng, cập nhật realtime qua WebSocket.
- Gamification: điểm, huy hiệu, bảng xếp hạng.
- AI sinh nội dung, AI chấm điểm, tìm trùng bằng embedding.
- Merge ngược Fork về bài gốc, đồng tác giả, diff nhiều phiên bản (chỉ có so sánh bản nguồn với bản hiện tại).
- Đội nhóm, tuyển cộng sự, quy trình nhận việc hoặc duyệt người làm.
- Thanh toán, gây quỹ, đặt cọc, khảo sát mức giá sẵn sàng trả.
- Upload ảnh, file, video; trình soạn thảo rich text; ảnh OG sinh động theo bài.
- Tìm kiếm toàn văn, gợi ý cá nhân hóa, theo dõi người dùng.
- Ứng dụng mobile, API công khai, đa ngôn ngữ.
- Downvote, reaction cho bình luận, thông báo đẩy. Phase 1 chỉ gửi email khi có bình luận hoặc Fork, tắt được.
