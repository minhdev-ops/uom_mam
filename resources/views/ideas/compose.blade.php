@extends('layouts.app')

@php
    /** @var \App\Models\Idea $idea */
    $selectedTags = old('tag_ids', $idea->exists ? $idea->tags->pluck('id')->all() : []);
    $selectedTags = array_map('intval', $selectedTags);
@endphp

@section('title', $isNew ? 'Đăng ý tưởng mới — Ươm' : 'Sửa ý tưởng — Ươm')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <div class="mx-auto max-w-3xl">
        <header class="mb-5">
            <h1 class="text-2xl font-bold text-ink">{{ $isNew ? '💡 Gieo ý tưởng mới' : '✏️ Sửa ý tưởng' }}</h1>
            <p class="mt-1 text-sm leading-relaxed text-ink-soft">
                @if ($isNew)
                    Viết thô cũng được — bạn có thể lưu nháp và quay lại bất cứ lúc nào. Nháp chỉ mình bạn nhìn thấy.
                @else
                    Bài tự lưu sau 10 giây ngừng gõ. Xuất bản khi các trường đã đủ chiều dài yêu cầu.
                @endif
            </p>
        </header>

        @if (! $isNew && ! empty($rejectReason))
            <x-ui.alert variant="warning" class="mb-4">
                📝 Bài được trả về để sửa: {{ \Illuminate\Support\Str::finish($rejectReason, '.') }} Sửa xong bấm “Gửi duyệt” lại nhé.
            </x-ui.alert>
        @endif

        @if ($isNew)
            {{-- Chưa lưu vào DB: bước đầu chỉ tạo nháp với client_token chống đúp --}}
            <form method="POST" action="{{ route('ideas.store') }}" class="space-y-4 rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
                @csrf
                <input type="hidden" name="client_token" value="{{ $idea->client_token }}">

                <div class="rounded-2xl border border-dashed border-coral-200 bg-paper-2 p-4 text-sm text-ink-soft">
                    <p class="font-semibold text-ink">🌱 Bước 1: đặt tên hạt giống</p>
                    <p class="mt-1 text-xs leading-relaxed">Bấm “Bắt đầu viết” để tạo bản nháp. Trang sau sẽ có đầy đủ ô Vấn đề, Giải pháp, Đối tượng, Tag và tự động lưu.</p>
                    <div class="mt-3">
                        <x-ui.field label="Tiêu đề tạm" name="title" help="Bạn có thể sửa lại sau. Tối đa 100 ký tự.">
                            <x-ui.input id="title" name="title" type="text" :value="old('title')" maxlength="100" placeholder="Ví dụ: Sổ tay dinh dưỡng cho sinh viên đi thuê trọ" />
                        </x-ui.field>
                    </div>
                </div>

                <x-ui.button type="submit" variant="primary" size="lg" class="w-full">Bắt đầu viết →</x-ui.button>
            </form>
        @else
            @php
                $payload = [
                    'title' => $idea->title,
                    'problem' => $idea->problem,
                    'solution' => $idea->solution,
                    'audience' => $idea->audience,
                    'tag_ids' => $idea->tags->pluck('id')->all(),
                    'product_url' => $idea->product_url,
                ];
            @endphp

            @php $lockedForReview = $idea->state === \App\Enums\IdeaState::Pending; @endphp

            <div data-composer>
                <form id="composerForm" method="POST" action="{{ route('ideas.update', $idea) }}" @unless ($lockedForReview) data-autosave @endunless class="space-y-4 rounded-3xl border border-line bg-white p-5 shadow-soft sm:p-6">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="lock_version" value="{{ $idea->lock_version }}">
                    <input type="hidden" name="tag_ids[]" value="" disabled>

                    <fieldset class="space-y-4" @disabled($lockedForReview)>

                    <div>
                        <span class="mb-1.5 flex items-center justify-between text-sm font-semibold text-ink">
                            <label for="title">Tiêu đề <span class="text-coral-500">*</span></label>
                            <span data-counter="title" data-min="10" data-max="100" class="text-xs font-normal text-ink-faint">0/100</span>
                        </span>
                        <x-ui.input id="title" name="title" type="text" :value="old('title', $payload['title'])" maxlength="120" placeholder="10–100 ký tự" />
                        <p data-counter-warning="title" class="mt-1 text-xs font-medium text-coral-700" role="status" aria-live="polite"></p>
                    </div>

                    <div>
                        <span class="mb-1.5 flex items-center justify-between text-sm font-semibold text-ink">
                            <label for="problem">Vấn đề <span class="text-coral-500">*</span></label>
                            <span data-counter="problem" data-min="50" data-max="1000" class="text-xs font-normal text-ink-faint">0/1000</span>
                        </span>
                        <x-ui.textarea id="problem" name="problem" rows="4" maxlength="1100" placeholder="Ai đang gặp vấn đề gì, hiện tại họ làm thế nào…">{{ old('problem', $payload['problem']) }}</x-ui.textarea>
                        <p data-counter-warning="problem" class="mt-1 text-xs font-medium text-coral-700" role="status" aria-live="polite"></p>
                    </div>

                    <div>
                        <span class="mb-1.5 flex items-center justify-between text-sm font-semibold text-ink">
                            <label for="solution">Giải pháp <span class="text-coral-500">*</span></label>
                            <span data-counter="solution" data-min="50" data-max="2000" class="text-xs font-normal text-ink-faint">0/2000</span>
                        </span>
                        <x-ui.textarea id="solution" name="solution" rows="5" maxlength="2100" placeholder="Bạn muốn làm gì để giải quyết vấn đề đó…">{{ old('solution', $payload['solution']) }}</x-ui.textarea>
                        <p data-counter-warning="solution" class="mt-1 text-xs font-medium text-coral-700" role="status" aria-live="polite"></p>
                    </div>

                    <div>
                        <span class="mb-1.5 flex items-center justify-between text-sm font-semibold text-ink">
                            <label for="audience">Đối tượng hưởng lợi <span class="text-coral-500">*</span></label>
                            <span data-counter="audience" data-min="20" data-max="500" class="text-xs font-normal text-ink-faint">0/500</span>
                        </span>
                        <x-ui.textarea id="audience" name="audience" rows="2" maxlength="600" placeholder="Ai sẽ dùng hoặc được lợi từ ý tưởng này…">{{ old('audience', $payload['audience']) }}</x-ui.textarea>
                        <p data-counter-warning="audience" class="mt-1 text-xs font-medium text-coral-700" role="status" aria-live="polite"></p>
                    </div>

                    <div>
                        <span class="mb-1.5 block text-sm font-semibold text-ink">Lĩnh vực <span class="text-coral-500">*</span> <span class="text-xs font-normal text-ink-faint">(chọn 1–3 tag)</span></span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($tags as $tag)
                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-full border border-line bg-paper-2 px-3 py-1.5 text-sm hover:border-coral-200">
                                    <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" class="h-4 w-4 rounded text-sprout-500 focus:ring-sprout-200" @checked(in_array($tag->id, $selectedTags, true))>
                                    <span>{{ $tag->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="product_url" class="mb-1.5 block text-sm font-semibold text-ink">Link sản phẩm <span class="text-xs font-normal text-ink-faint">(không bắt buộc, cần khi “Đã ra sản phẩm”)</span></label>
                        <x-ui.input id="product_url" name="product_url" type="url" :value="old('product_url', $payload['product_url'])" placeholder="https://…" maxlength="500" />
                    </div>

                    <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-2xl border border-dashed border-berry-100 bg-berry-50/50 p-4">
                        <input type="hidden" name="is_anonymous" value="0">
                        <input type="checkbox" name="is_anonymous" value="1" class="mt-1 h-4 w-4 rounded text-berry-500 focus:ring-berry-200" @checked(old('is_anonymous', $idea->is_anonymous))>
                        <span>
                            <span class="block text-sm font-semibold text-ink">🕶️ Đăng ẩn danh</span>
                            <span class="block text-xs leading-relaxed text-ink-soft">Tên và username của bạn sẽ không hiện trên bài và cây Fork — mọi người chỉ thấy “Ẩn danh”. Kiểm duyệt viên vẫn thấy tác giả thật để xử lý báo cáo.</span>
                        </span>
                    </label>

                    <div data-conflict hidden class="rounded-2xl border border-butter-100 bg-butter-50 px-4 py-3 text-sm text-butter-700">
                        ⚠️ Nội dung đã bị thay đổi ở nơi khác (có thể ở tab khác). Bạn muốn:
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button type="button" class="rounded-xl bg-white px-3 py-1.5 text-xs font-semibold shadow-soft" onclick="location.reload()">Tải bản mới</button>
                            <button type="button" data-save-now class="rounded-xl bg-white px-3 py-1.5 text-xs font-semibold shadow-soft">Ghi đè bằng nội dung của tôi</button>
                        </div>
                    </div>
                     </fieldset>
                </form>

                @if ($lockedForReview)
                    <div class="mt-4 rounded-3xl border border-butter-100 bg-butter-50 p-4 text-sm text-butter-700 shadow-soft">
                        ⏳ <strong>Đang chờ kiểm duyệt viên duyệt.</strong> Bài chưa hiện trên Ươm và bạn chưa sửa được trong lúc chờ. Nếu bị trả lại, bài sẽ về nháp kèm lý do.
                    </div>
                @else
                <div class="mt-4 flex flex-wrap items-center gap-3 rounded-3xl border border-line bg-white p-4 shadow-soft">
                    <span data-save-status class="text-xs text-ink-faint" aria-live="polite">Nháp tự lưu sau 10 giây ngừng gõ.</span>
                    <div class="ml-auto flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('ideas.destroy', $idea) }}" onsubmit="return confirm('Xoá bản nháp này? Không hoàn tác được.')">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="ghost" size="sm" class="text-coral-700">Xoá nháp</x-ui.button>
                        </form>

                        <form method="POST" action="{{ route('ideas.publish', $idea) }}" data-flush-form="composerForm" onsubmit="return confirm('Gửi bài cho kiểm duyệt viên duyệt đăng lên Ươm? Khi đang chờ duyệt bạn chưa sửa được.')">
                            @csrf
                            <x-ui.button type="submit" variant="primary" size="md">📨 Gửi duyệt</x-ui.button>
                        </form>
                    </div>
                </div>

                @endif

                <p class="mt-3 px-1 text-xs leading-relaxed text-ink-faint">
                    Bài mới được kiểm duyệt viên duyệt trước khi hiện trên Ươm (thường trong vài giờ). Bằng việc gửi duyệt, bạn đồng ý để người khác được Fork bài của mình kèm ghi nguồn.
                </p>
            </div>
        @endif
    </div>
@endsection
