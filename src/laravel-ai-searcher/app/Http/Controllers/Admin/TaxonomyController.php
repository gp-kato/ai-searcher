<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Models\ToolFunction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TaxonomyController extends Controller
{
    public function storeTag(Request $request): RedirectResponse
    {
        return $this->storeTaxonomy($request, Tag::class, 'tags', 'タグ', 'tag_create');
    }

    public function updateTag(Request $request, Tag $tag): RedirectResponse
    {
        return $this->updateTaxonomy($request, $tag, 'tags', 'タグ', "tag_update.{$tag->id}");
    }

    public function destroyTag(Tag $tag): RedirectResponse
    {
        return $this->destroyTaxonomy($tag, 'タグ');
    }

    public function storeFunction(Request $request): RedirectResponse
    {
        return $this->storeTaxonomy($request, ToolFunction::class, 'functions', '対応機能', 'function_create');
    }

    public function updateFunction(Request $request, ToolFunction $function): RedirectResponse
    {
        return $this->updateTaxonomy($request, $function, 'functions', '対応機能', "function_update.{$function->id}");
    }

    public function destroyFunction(ToolFunction $function): RedirectResponse
    {
        return $this->destroyTaxonomy($function, '対応機能');
    }

    /**
     * @param  class-string<Tag|ToolFunction>  $modelClass
     */
    private function storeTaxonomy(Request $request, string $modelClass, string $table, string $label, string $inputKey): RedirectResponse
    {
        $modelClass::query()->create($this->validatedAttributes($request, $table, $inputKey));

        return $this->redirectWithStatus("{$label}を追加しました。");
    }

    private function updateTaxonomy(Request $request, Tag|ToolFunction $model, string $table, string $label, string $inputKey): RedirectResponse
    {
        $model->update($this->validatedAttributes($request, $table, $inputKey, $model));

        return $this->redirectWithStatus("{$label}を更新しました。");
    }

    private function destroyTaxonomy(Tag|ToolFunction $model, string $label): RedirectResponse
    {
        DB::transaction(function () use ($model): void {
            $model->tools()->detach();
            $model->delete();
        });

        return $this->redirectWithStatus("{$label}を削除しました。関連ツールからも{$label}を解除しました。");
    }

    /**
     * @return array{name: string, slug: string}
     */
    private function validatedAttributes(Request $request, string $table, string $inputKey, ?Model $model = null): array
    {
        $uniqueName = Rule::unique($table, 'name');
        $uniqueSlug = Rule::unique($table, 'slug');

        if ($model) {
            $uniqueName->ignore($model);
            $uniqueSlug->ignore($model);
        }

        $validated = $request->validate([
            "{$inputKey}.name" => ['required', 'string', 'max:255', $uniqueName],
            "{$inputKey}.slug" => ['required', 'string', 'max:255', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $uniqueSlug],
        ]);

        return data_get($validated, $inputKey);
    }

    private function redirectWithStatus(string $status): RedirectResponse
    {
        return redirect()->route('admin.categories')->with('status', $status);
    }
}
