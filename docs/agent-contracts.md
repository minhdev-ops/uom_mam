# Shared contracts — Uom (đọc trước khi code)

## 1. Môi trường
```bash
cd /home/wanmin/1.Work/03.Project/2026/uom_mam
php8.4 artisan ...            # KHÔNG dùng `php` (8.2 thiếu pgsql)
php8.4 artisan test           # DB test uom_test (Postgres 5433)
php8.4 artisan migrate:fresh --seed
php8.4 artisan serve --host=127.0.0.1 --port=8000
```
DB dev: Postgres 127.0.0.1:5433 / uom / uom / <mật khẩu trong .env local>.
DB test tự động dùng `RefreshDatabase`, không được truncate DB dev.

## 2. Tài khoản seed
| Vai trò | Email | Mật khẩu |
|---|---|---|
| Admin | admin@uom.test | password |
| Moderator | mod@uom.test | password |
| Member | member@uom.test | password |
| Member 2 | member2@uom.test | password |
Tags seed: công nghệ, giáo dục, sức khoẻ, môi trường, nông nghiệp, tài chính, giải trí, tiện ích.
Seed có 4 ý tưởng published + 1 Fork.

## 3. Quyền — dùng Policy, không tự chế
- `IdeaPolicy`: view, create, update, delete, publish, fork, vote, comment, moderate, markDuplicate, lockComments
- `CommentPolicy`: view, create, update, delete, resolve, moderate
- `UserPolicy`: viewAny, view, update, ban, manageTags, assignRole, changeRole
- `ReportPolicy`: create, viewAny, handle, view
- `User::isStaff()` = moderator|admin; `User::canWrite()` = verified & not banned
- BR-A2: staff không sửa nội dung người khác — chỉ ẩn/khôi phục.
- BR-A3: user bị ban vẫn xem được, ghi nhận 403.

## 4. Enums (`app/Enums/`)
- `IdeaState` draft|published|hidden|deleted — `label()`, `color()`
- `ProgressStatus` seeking_feedback|claimed|shipped — `label()`, `emoji()`, `color()`, `canMoveTo($target, $isStaff)`, `allowedTargets($isStaff)`
- `VoteCriterion` need|feasible|pay — `label()`, `question()`, `emoji()`, `counterColumn()`
- `CommentType` suggestion|flaw — `label()`, `emoji()`
- `UserRole` member|moderator|admin — `label()`, `isStaff()`

## 5. Model (đã viết, KHÔNG sửa — báo người điều phối nếu thấy thiếu)
`User`, `Idea`, `IdeaRevision`, `IdeaFork`, `Tag`, `Vote`, `Comment`, `Report`, `ModerationLog`.
Quan hệ chính:
- `Idea`: author, tags, revisions, votes, comments, rootComments, fork (hasOne child), children (hasMany parent_idea_id), forks (hasMany root_idea_id), duplicateOf; scopes `published()`, `visibleInFeed()`; `url()`, `excerpt()`, `voteCounts()`.
- `IdeaFork`: child, parent, root, sourceRevision, forker; primary key `child_idea_id` (không auto-increment).
- `Comment`: idea, user, parent, replies; scope `visible()`.
- `Vote`: primary key tổng hợp (idea_id, user_id, criterion) — dùng DB::table/upsert khi ghi.

## 6. Cấu hình (`config/uom.php`)
`similarity_threshold` 0.35, `fork_similarity_max` 0.9, `max_fork_depth` 10, `max_drafts` 20,
`feed_per_page` 20, `hot_window_hours` 72, `pay_tab_days` 30, `max_tree_nodes` 200,
`require_phone_otp` false, `notify_on_comment` true.

## 7. Route web (chốt — SRS mục 2 "Route chính")
| Method + path | Tên route | Controller | Quyền |
|---|---|---|---|
| GET `/` | feed | FeedController@index | mọi người |
| GET `/i/{public_id}-{slug}` | ideas.show | IdeaController@show | mọi người (nháp 404) |
| GET `/i/{public_id}/tree` | ideas.tree | IdeaController@tree | mọi người |
| GET `/ideas/create` | ideas.create | IdeaController@create | auth verified |
| POST `/ideas` | ideas.store | IdeaController@store | chủ bài |
| GET `/ideas/{idea}/edit` | ideas.edit | IdeaController@edit | chủ bài |
| PATCH `/ideas/{idea}` | ideas.update | IdeaController@update | chủ bài |
| POST `/ideas/{idea}/publish` | ideas.publish | IdeaController@publish | chủ bài |
| PATCH `/ideas/{idea}/progress` | ideas.progress | IdeaController@progress | chủ bài |
| DELETE `/ideas/{idea}` | ideas.destroy | IdeaController@destroy | chủ bài |
| POST `/ideas/{idea}/forks` | ideas.forks.store | ForkController@store | Member (khác chủ) |
| GET `/forks/{idea}/edit` | forks.edit | ForkController@edit | người tạo nháp Fork |
| PATCH `/forks/{idea}` | forks.update | ForkController@update | người tạo nháp Fork |
| POST `/forks/{idea}/publish` | forks.publish | ForkController@publish | người tạo nháp Fork |
| PUT `/ideas/{idea}/votes/{criterion}` | votes.store | VoteController@store | Member khác chủ |
| DELETE `/ideas/{idea}/votes/{criterion}` | votes.destroy | VoteController@destroy | Member khác chủ |
| POST `/ideas/{idea}/comments` | comments.store | CommentController@store | Member |
| PATCH `/comments/{comment}` | comments.update | CommentController@update | tác giả bình luận |
| DELETE `/comments/{comment}` | comments.destroy | CommentController@destroy | tác giả bình luận |
| POST `/comments/{comment}/resolve` | comments.resolve | CommentController@resolve | chủ bài |
| POST `/reports` | reports.store | ReportController@store | Member |
| GET `/mod` | mod.index | ModController@index | moderator, admin |
| POST `/mod/ideas/{idea}/hide` | mod.ideas.hide | ModController@hideIdea | staff |
| POST `/mod/ideas/{idea}/restore` | mod.ideas.restore | ModController@restoreIdea | staff |
| POST `/mod/ideas/{idea}/duplicate` | mod.ideas.duplicate | ModController@markDuplicate | staff |
| POST `/mod/ideas/{idea}/lock` | mod.ideas.lock | ModController@toggleLock | staff |
| POST `/mod/comments/{comment}/hide` | mod.comments.hide | ModController@hideComment | staff |
| POST `/mod/users/{user}/ban` | mod.users.ban | ModController@banUser | staff |
| POST `/mod/users/{user}/unban` | mod.users.unban | ModController@unbanUser | staff |
| POST `/mod/reports/{report}/resolve` | mod.reports.resolve | ModController@resolveReport | staff |
| GET `/health` | health | Closure | công khai |

Auth route: `routes/auth.php` — dùng Laravel Breeze-style (đăng ký, đăng nhập, xác minh email, quên mật khẩu). Ai sở hữu: agent FE+Web.
Admin route: Filament tự lo `/admin/*` — agent Admin.

## 8. Thành phần Livewire dùng chung — tên chốt
- `App\Livewire\IdeaComposer` (form đăng/sửa ý tưởng, autosave 10s, lock_version, client_token)
- `App\Livewire\VoteButtons` (vote optimistic, PUT/DELETE)
- `App\Livewire\CommentThread` (đăng bình luận gốc type suggestion|flaw, trả lời cấp 2, tab lọc theo type)
- `App\Livewire\ProgressSwitcher` (đổi progress_status)
- `App\Livewire\ForkForm` (sửa bản Fork + change_summary + publish)
- `App\Livewire\ReportDialog` (báo cáo bài/bình luận)

## 9. Component Blade dùng chung — tên chốt (design system)
`<x-ui.button variant="primary|secondary|ghost|danger" size="sm|md">`, `<x-ui.card>`, `<x-ui.badge color="...">`, `<x-ui.avatar name="..." />`, `<x-ui.tag-pill>`, `<x-ui.idea-card :idea="$idea" />`, `<x-ui.alert>`, `<x-ui.input>`, `<x-ui.textarea>`, `<x-ui.empty-state>`, `<x-ui.skeleton>`.

## 10. Phân vùng file — mỗi agent chỉ ghi trong vùng mình
- **A (admin)**: `app/Filament/**`, `tests/Feature/Admin/**`
- **B (domain)**: `app/Services/**`, `app/Actions/**`, `app/Http/Controllers/**`, `app/Http/Requests/**`, `tests/Feature/Domain/**`
- **C (feed+ideas UI)**: `app/Livewire/IdeaComposer.php`, `app/Livewire/ProgressSwitcher.php`, `app/Livewire/ReportDialog.php`, `resources/views/ideas/**`, `resources/views/feed/**`, `resources/views/layouts/app.blade.php`, `resources/views/layouts/partials/**`, `resources/css/app.css`, `resources/js/**`, `tailwind.config.js`, `public/**` (ngoài asset Filament), `tests/Feature/Web/Idea*.php`
- **D (social UI)**: `app/Livewire/VoteButtons.php`, `app/Livewire/CommentThread.php`, `app/Livewire/ForkForm.php`, `resources/views/ideas/partials/vote*.blade.php`, `resources/views/ideas/partials/comment*.blade.php`, `resources/views/ideas/partials/fork*.blade.php`, `resources/views/ideas/tree.blade.php`, `tests/Feature/Web/Vote*.php`, `tests/Feature/Web/Comment*.php`, `tests/Feature/Web/Fork*.php`
- **E (auth+mod)**: `routes/auth.php`, `app/Http/Controllers/Auth/**`, `resources/views/auth/**`, `app/Livewire/Moderation*.php`, `resources/views/mod/**`, `tests/Feature/Auth/**`, `tests/Feature/Web/Moderation*.php`, `app/Services/Moderation/**`? → KHÔNG: moderation service thuộc B. E gọi service của B.

**KHÔNG ai sửa**: `routes/web.php`, `app/Models/**`, `app/Enums/**`, `app/Policies/**`, `config/**`, `database/**`, `composer.json`, `package.json`, `vite.config.js`, `bootstrap/app.php`, `app/Providers/**` (trừ khi được phân công; chủ dự án sẽ tích hợp routes).
Ghi chú: agent B/C/D/E nếu cần thêm route → báo chủ dự án điền `routes/web.php` ở bước tích hợp; có thể tạo file `routes/<vùng>.php` riêng và chủ dự án include.

## 11. Quy ước giao diện (C, D, E)
- Mobile-first, tiếng Việt, phong cách xinh/cute: nền pastel nhẹ, bo góc lớn, emoji nhẹ nhàng, font hỗ trợ tiếng Việt (Be Vietnam Pro / Quicksand qua Google Fonts hoặc system fallback).
- Token CSS trong `resources/css/app.css` (`:root`), không viết mã màu trực tiếp trong Blade.
- 390px không tràn ngang; ô nhập ≥16px; nút ≥40px trên cảm ứng.
- Mọi vùng dữ liệu có 6 trạng thái: loading, rỗng, lỗi, có dữ liệu, không quyền (ẩn nút), dữ liệu dài (… + title).
- Thông báo lỗi tiếng Việt nói việc phải làm, không lộ lỗi tiếng Anh.

## 12. Báo cáo
Mỗi agent kết thúc bằng: Đã làm / Bằng chứng (lệnh + đầu ra) / Chưa kiểm được / Rủi ro / Bước tiếp.
