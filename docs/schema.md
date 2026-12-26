# Sơ đồ dữ liệu — Ươm

- Phiên bản: 1.0 · Ngày: 26/12/2026 · Nguồn: SRS Ươm MVP Giai đoạn 1, mục 3

## 1. Quan hệ

```
users ──< ideas ──< idea_revisions
  │          ├──< idea_forks (parent_idea_id / child_idea_id / root_idea_id)
  │          ├──< votes
  │          ├──< comments ──< comments (1 tầng con)
  │          ├──< idea_tags >── tags
  │          └──< reports (idea_id | comment_id, đúng 1 đích)
  └──< reports, moderation_logs, notifications
```

## 2. Bảng

### users — mở rộng bảng Laravel mặc định
| Cột | Kiểu | Ràng buộc | Ý nghĩa |
|---|---|---|---|
| id | bigint identity | PK | |
| name | varchar(60) | NOT NULL | tên hiển thị |
| username | varchar(30) | UNIQUE, NOT NULL | không phân biệt hoa thường (citext hoặc unique index lower) |
| email | varchar(255) | UNIQUE, NOT NULL | |
| password | varchar | nullable | null khi chỉ đăng nhập Google |
| google_id | varchar | nullable, UNIQUE | |
| role | varchar(10) | NOT NULL DEFAULT 'member' | member, moderator, admin |
| email_verified_at | timestamptz | nullable | |
| phone_verified_at | timestamptz | nullable | dùng cho cờ REQUIRE_PHONE_OTP |
| banned_at | timestamptz | nullable | BR-A3: vẫn đăng nhập xem, không ghi |
| terms_accepted_at | timestamptz | nullable | BR-3.7 |
| created_at, updated_at | timestamptz | | |

### ideas
| Cột | Kiểu | Ràng buộc | Ý nghĩa |
|---|---|---|---|
| id | bigint identity | PK | |
| public_id | char(10) | UNIQUE, NOT NULL | URL /i/{public_id}-{slug} |
| author_id | bigint | FK users ON DELETE RESTRICT | |
| client_token | uuid | UNIQUE(author_id, client_token) | BR-1.4 chống đúp |
| title | varchar(100) | nullable | 10–100 khi publish |
| slug | varchar(120) | | |
| problem | text | nullable | 50–1000 |
| solution | text | nullable | 50–2000 |
| audience | text | nullable | 20–500 |
| state | varchar(10) | NOT NULL DEFAULT 'draft' | draft, published, hidden, deleted |
| progress_status | varchar(20) | NOT NULL DEFAULT 'seeking_feedback' | seeking_feedback, claimed, shipped |
| product_url | varchar(500) | nullable | bắt buộc nếu shipped |
| content_version | int | NOT NULL DEFAULT 0 | BR-1.7 |
| lock_version | int | NOT NULL DEFAULT 0 | BR-1.3 autosave 409 |
| content_hash | char(64) | | SHA-256 tiêu đề+vấn đề+giải pháp đã chuẩn hóa |
| search_text | text | | chữ thường, bỏ dấu, dùng cho pg_trgm |
| need_count, feasible_count, pay_count, comment_count, fork_count | int | NOT NULL DEFAULT 0 | bộ đếm phi chuẩn hóa |
| hot_score | int | NOT NULL DEFAULT 0 | job cập nhật mỗi 10 phút |
| duplicate_of_id | bigint | nullable FK ideas | moderator gắn trùng |
| comments_locked | boolean | NOT NULL DEFAULT false | moderator |
| published_at, deleted_at, created_at, updated_at | timestamptz | | deleted_at = xoá mềm |

### idea_revisions
id PK · idea_id FK · version int · title varchar(100) · problem text · solution text · audience text · created_at timestamptz · UNIQUE(idea_id, version)

### idea_forks
child_idea_id PK FK ideas · parent_idea_id FK ideas · root_idea_id FK ideas · source_revision_id FK idea_revisions · forked_by FK users · depth smallint (1–10) · change_summary varchar(300) · published_at timestamptz nullable (null khi còn nháp) · created_at timestamptz

### tags
id PK · name varchar(50) · slug UNIQUE · is_active boolean DEFAULT true

### idea_tags
PK(idea_id, tag_id) · FK cả hai ON DELETE CASCADE

### votes
PK(idea_id, user_id, criterion) · criterion varchar(10) CHECK IN ('need','feasible','pay') · content_version int · created_at timestamptz

### comments
id PK · idea_id FK · user_id FK · parent_id nullable FK comments · type varchar(10) nullable CHECK ('suggestion','flaw') — gốc bắt buộc, trả lời null · body text · client_token uuid · resolved_at, edited_at, hidden_at, deleted_at timestamptz nullable · created_at · UNIQUE(user_id, client_token)

### reports
id PK · reporter_id FK users · idea_id nullable FK · comment_id nullable FK · CHECK (đúng 1 trong 2 đích không null) · reason varchar(50) · note text nullable · status varchar(10) DEFAULT 'open' CHECK ('open','resolved','dismissed') · handled_by nullable FK users · created_at · UNIQUE(reporter_id, idea_id) WHERE idea_id IS NOT NULL · UNIQUE(reporter_id, comment_id) WHERE comment_id IS NOT NULL

### moderation_logs
id PK · actor_id nullable FK users (null = hệ thống) · action varchar(50) · target_type varchar(20) · target_id bigint · reason text · created_at · chỉ ghi thêm, không sửa/xoá

## 3. Index và ràng buộc bắt buộc (SRS 3.3)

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

Dùng `pg_trgm` cho so khớp mờ: `similarity(search_text, ?) >= config('uom.similarity_threshold')` (mặc định 0.35) và so sánh Fork `< 0.9` (`config('uom.fork_similarity_max')`).

## 4. Từ điển trạng thái

### ideas.state
| Giá trị | Nghĩa | Chuyển được sang |
|---|---|---|
| draft | nháp (chỉ tác giả) | published |
| published | đã xuất bản | hidden (moderator), deleted (chủ bài) |
| hidden | bị ẩn (kiểm duyệt) | published (khôi phục) |
| deleted | xoá mềm | — |

### ideas.progress_status
| Giá trị | Nghĩa | Chuyển được sang |
|---|---|---|
| seeking_feedback | Đang xin góp ý | claimed, shipped |
| claimed | Đã có người nhận làm | shipped, seeking_feedback |
| shipped | Đã ra sản phẩm | claimed (chỉ Moderator) |

### users.role
member → moderator / admin (chỉ Admin bổ nhiệm). Một tài khoản đúng một role.

## 5. Seed
- tối thiểu: tags mặc định (công nghệ, giáo dục, sức khoẻ, môi trường, nông nghiệp, tài chính, giải trí, tiện ích), tài khoản admin dev.
- demo: vài ý tưởng mẫu, vote, bình luận, một nhánh Fork (chạy dev/staging).
Lệnh: `php8.4 artisan db:seed` — idempotent.
