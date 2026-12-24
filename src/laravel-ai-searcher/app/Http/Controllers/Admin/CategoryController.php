<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tag;
use App\Models\ToolFunction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories', [
            'categories' => $this->orderedWithToolCounts(Category::query()),
            'tags' => $this->orderedWithToolCounts(Tag::query()),
            'functions' => $this->orderedWithToolCounts(ToolFunction::query()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_create.name' => ['required', 'string', 'max:255', 'unique:categories,name'],
            'category_create.slug' => ['required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'unique:categories,slug'],
        ]);

        Category::query()->create($validated['category_create']);

        return redirect()->route('admin.categories')->with('status', 'カテゴリを追加しました。');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $inputKey = "category_update.{$category->id}";
        $validated = $request->validate([
            "{$inputKey}.name" => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category)],
            "{$inputKey}.slug" => ['required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', Rule::unique('categories', 'slug')->ignore($category)],
        ]);

        $category->update($validated['category_update'][$category->id]);

        return redirect()->route('admin.categories')->with('status', 'カテゴリを更新しました。');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->tools()->exists()) {
            return redirect()
                ->route('admin.categories')
                ->withErrors(['category' => 'ツールが登録されているカテゴリは削除できません。先に各ツールのカテゴリを変更してください。']);
        }

        $category->delete();

        return redirect()->route('admin.categories')->with('status', 'カテゴリを削除しました。');
    }

    private function orderedWithToolCounts(Builder $query): Collection
    {
        return $query->withCount('tools')->orderBy('name')->get();
    }
}
