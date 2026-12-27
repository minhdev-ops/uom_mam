<?php

namespace App\Http\Controllers;

use App\Models\Showcase;
use App\Models\ShowcaseScreenshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ShowcaseController extends Controller
{
    private const MAX_SCREENSHOTS = 4;

    private const MAX_IMAGE_KB = 2048;

    public function index(Request $request): View
    {
        $platform = $request->string('platform')->toString();
        if (! array_key_exists($platform, Showcase::PLATFORMS)) {
            $platform = '';
        }

        $showcases = Showcase::query()
            ->visible()
            ->with(['author', 'screenshots'])
            ->when($platform !== '', fn ($q) => $q->where('platform', $platform))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->cursorPaginate(12)
            ->withQueryString();

        return view('showcases.index', [
            'showcases' => $showcases,
            'platform' => $platform,
            'platforms' => Showcase::PLATFORMS,
        ]);
    }

    public function show(Request $request, string $idSlug): View
    {
        $id = (int) strtok($idSlug, '-');
        $showcase = Showcase::with(['author', 'screenshots'])->findOrFail($id);

        abort_unless(Gate::allows('view', $showcase), 404);

        $slug = str_contains($idSlug, '-') ? substr($idSlug, strpos($idSlug, '-') + 1) : '';
        if (! $showcase->isHidden() && $slug !== $showcase->slug) {
            return redirect()->to($showcase->pageUrl(), 301);
        }

        return view('showcases.show', ['showcase' => $showcase]);
    }

    public function create(Request $request): View
    {
        abort_unless(Gate::allows('create', Showcase::class), 403);

        return view('showcases.form', [
            'showcase' => new Showcase(['platform' => 'web']),
            'platforms' => Showcase::PLATFORMS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Gate::allows('create', Showcase::class), 403);

        $data = $this->validated($request);

        $showcase = DB::transaction(function () use ($data, $request) {
            $showcase = Showcase::create([
                'author_id' => $request->user()->id,
                'title' => $data['title'],
                'slug' => $this->uniqueSlug($data['title']),
                'description' => $data['description'],
                'platform' => $data['platform'],
                'url' => $data['url'],
                'state' => 'published',
                'published_at' => now(),
            ]);

            $this->storeScreenshots($showcase, $request->file('screenshots', []), 0);

            return $showcase;
        });

        return redirect()->to($showcase->pageUrl())->with('status', '🎉 Đã trưng bày sản phẩm lên Ươm!');
    }

    public function edit(Request $request, Showcase $showcase): View
    {
        abort_unless(Gate::allows('update', $showcase), 403);

        return view('showcases.form', [
            'showcase' => $showcase->load('screenshots'),
            'platforms' => Showcase::PLATFORMS,
        ]);
    }

    public function update(Request $request, Showcase $showcase): RedirectResponse
    {
        abort_unless(Gate::allows('update', $showcase), 403);

        $data = $this->validated($request);
        $request->validate([
            'remove_screenshots' => ['nullable', 'array', 'max:4'],
            'remove_screenshots.*' => ['integer'],
        ]);

        $removeIds = array_map('intval', $request->input('remove_screenshots', []));
        $remaining = $showcase->screenshots()->count() - $showcase->screenshots()->whereIn('id', $removeIds)->count();
        $newCount = count($request->file('screenshots', []));

        if ($remaining + $newCount > self::MAX_SCREENSHOTS) {
            return back()->withInput()->withErrors([
                'screenshots' => 'Tổng số ảnh sau khi sửa không được vượt quá '.self::MAX_SCREENSHOTS.' ảnh — bỏ bớt ảnh cũ hoặc chọn ít ảnh mới hơn.',
            ]);
        }

        DB::transaction(function () use ($showcase, $data, $removeIds, $request) {
            $showcase->update([
                'title' => $data['title'],
                'slug' => $this->uniqueSlug($data['title'], $showcase->id),
                'description' => $data['description'],
                'platform' => $data['platform'],
                'url' => $data['url'],
            ]);

            if ($removeIds !== []) {
                $toDelete = $showcase->screenshots()->whereIn('id', $removeIds)->get();
                foreach ($toDelete as $shot) {
                    Storage::disk('public')->delete($shot->path);
                    $shot->delete();
                }
            }

            $nextOrder = (int) $showcase->screenshots()->max('sort_order') + 1;
            $this->storeScreenshots($showcase, $request->file('screenshots', []), $nextOrder);
        });

        return redirect()->to($showcase->pageUrl())->with('status', 'Đã cập nhật sản phẩm trưng bày.');
    }

    public function destroy(Request $request, Showcase $showcase): RedirectResponse
    {
        abort_unless(Gate::allows('delete', $showcase), 403);

        foreach ($showcase->screenshots as $shot) {
            Storage::disk('public')->delete($shot->path);
        }

        $showcase->delete();

        return redirect()->route('showcases.index')->with('status', 'Đã gỡ sản phẩm khỏi trang trưng bày.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:100'],
            'description' => ['required', 'string', 'min:50', 'max:1000'],
            'platform' => ['required', 'string', 'in:'.implode(',', array_keys(Showcase::PLATFORMS))],
            'url' => ['required', 'url:https', 'max:500', 'starts_with:https://'],
            'screenshots' => ['nullable', 'array', 'max:'.self::MAX_SCREENSHOTS],
            'screenshots.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_IMAGE_KB],
        ], [
            'title.min' => 'Tiêu đề sản phẩm phải từ 10 ký tự trở lên.',
            'description.min' => 'Mô tả phải từ 50 ký tự trở lên để cộng đồng hiểu sản phẩm làm gì.',
            'url.url' => 'Link sản phẩm phải là URL hợp lệ bắt đầu bằng https://.',
            'url.starts_with' => 'Link sản phẩm phải bắt đầu bằng https://.',
            'screenshots.max' => 'Tối đa '.self::MAX_SCREENSHOTS.' ảnh chụp màn hình.',
            'screenshots.*.image' => 'File tải lên phải là ảnh (jpg, png hoặc webp).',
            'screenshots.*.mimes' => 'Ảnh chỉ chấp nhận jpg, png hoặc webp.',
            'screenshots.*.max' => 'Mỗi ảnh tối đa 2MB. Nén lại hoặc chọn ảnh nhỏ hơn nhé.',
        ]);
    }

    private function storeScreenshots(Showcase $showcase, array $files, int $startOrder): void
    {
        $order = $startOrder;
        foreach ($files as $file) {
            $path = $file->store('showcases', 'public');
            ShowcaseScreenshot::create([
                'showcase_id' => $showcase->id,
                'path' => $path,
                'sort_order' => $order++,
            ]);
        }
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug($title), 110, '') ?: 'san-pham';
        $slug = $base;
        $i = 2;

        while (Showcase::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
