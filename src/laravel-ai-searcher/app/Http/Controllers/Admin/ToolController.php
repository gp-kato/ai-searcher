<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Tool;
use App\Models\ToolFunction;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ToolController extends Controller
{
    public function index(): View
    {
        return $this->toolManagementView();
    }

    public function edit(Tool $tool): View
    {
        return $this->toolManagementView($tool);
    }

    private function toolManagementView(?Tool $tool = null): View
    {
        return view('admin.tools', [
            'tool' => $tool?->load(['tags:id', 'functions:id']),
            'tools' => Tool::query()->with('category:id,name')->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'tags' => Tag::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'functions' => ToolFunction::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url:http,https', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'pricing_system' => ['required', 'in:Free,Freemium,Paid'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'function_ids' => ['nullable', 'array'],
            'function_ids.*' => ['integer', 'exists:functions,id'],
        ]);

        $thumbnailPath = $this->storeThumbnail($request);

        try {
            $tool = DB::transaction(function () use ($validated, $thumbnailPath): Tool {
                $tool = Tool::create([
                    'name' => $validated['name'],
                    'url' => $validated['url'],
                    'description' => $validated['description'],
                    'pricing_system' => $validated['pricing_system'],
                    'category_id' => $validated['category_id'],
                    'thumbnail' => $thumbnailPath,
                    'is_verified' => false,
                ]);
                $tool->tags()->sync($validated['tag_ids'] ?? []);
                $tool->functions()->sync($validated['function_ids'] ?? []);

                return $tool;
            });
        } catch (\Throwable $exception) {
            if ($thumbnailPath) {
                Storage::disk('public')->delete($thumbnailPath);
            }

            throw $exception;
        }

        $tool->load(['category:id,name,slug', 'tags:id,name,slug', 'functions:id,name,slug']);

        if (! $request->expectsJson()) {
            return redirect()->route('admin.tools')->with('status', 'ツールを追加しました。');
        }

        return response()->json([
            'data' => [
                'id' => $tool->id,
                'name' => $tool->name,
                'url' => $tool->url,
                'description' => $tool->description,
                'pricing_system' => $tool->pricing_system,
                'thumbnail' => $this->thumbnailUrl($tool),
                'is_verified' => $tool->is_verified,
                'category' => $tool->category,
                'tags' => $tool->tags,
                'functions' => $tool->functions,
                'average_rating' => null,
                'rating_count' => 0,
            ],
        ], 201);
    }

    public function update(Request $request, Tool $tool): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url:http,https', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'pricing_system' => ['required', 'in:Free,Freemium,Paid'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'thumbnail_remove' => ['nullable', 'boolean'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'function_ids' => ['nullable', 'array'],
            'function_ids.*' => ['integer', 'exists:functions,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        $oldThumbnailPath = $tool->thumbnail;
        $newThumbnailPath = $this->storeThumbnail($request);
        $removeThumbnail = ! $request->hasFile('thumbnail') && ($validated['thumbnail_remove'] ?? false);

        try {
            DB::transaction(function () use ($validated, $tool, $newThumbnailPath, $removeThumbnail): void {
                $tool->update([
                    'name' => $validated['name'],
                    'url' => $validated['url'],
                    'description' => $validated['description'],
                    'pricing_system' => $validated['pricing_system'],
                    'category_id' => $validated['category_id'],
                    'is_active' => $validated['is_active'],
                    'thumbnail' => $newThumbnailPath ?: ($removeThumbnail ? null : $tool->thumbnail),
                ]);
                $tool->tags()->sync($validated['tag_ids'] ?? []);
                $tool->functions()->sync($validated['function_ids'] ?? []);
            });
        } catch (\Throwable $exception) {
            if ($newThumbnailPath) {
                Storage::disk('public')->delete($newThumbnailPath);
            }

            throw $exception;
        }

        if ($oldThumbnailPath && $oldThumbnailPath !== $tool->thumbnail) {
            $this->deleteThumbnail($oldThumbnailPath);
        }

        return redirect()
            ->route('admin.tools.edit', $tool)
            ->with('status', 'ツール情報を更新しました。');
    }

    private function thumbnailUrl(Tool $tool): ?string
    {
        if (! $tool->thumbnail) {
            return null;
        }

        if (str_starts_with($tool->thumbnail, 'http://') || str_starts_with($tool->thumbnail, 'https://')) {
            return $tool->thumbnail;
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk->url($tool->thumbnail);
    }

    private function storeThumbnail(Request $request): ?string
    {
        if (! $request->hasFile('thumbnail')) {
            return null;
        }

        $path = $request->file('thumbnail')->store('tool-thumbnails', 'public');

        if ($path === false) {
            throw ValidationException::withMessages([
                'thumbnail' => '画像の保存に失敗しました。もう一度お試しください。',
            ]);
        }

        return $path;
    }

    private function deleteThumbnail(string $thumbnailPath): void
    {
        if (str_starts_with($thumbnailPath, 'http://') || str_starts_with($thumbnailPath, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($thumbnailPath);
    }
}
