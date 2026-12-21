<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use App\Models\Tool;
use App\Models\ToolFunction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTaxonomyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_taxonomy_management(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.categories'))
            ->assertOk()
            ->assertSee('カテゴリ・タグ・対応機能管理')
            ->assertSee('登録済みタグ')
            ->assertSee('登録済み対応機能');
    }

    public function test_admin_can_update_and_delete_categories_when_unused(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create(['name' => 'Writing', 'slug' => 'writing']);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Text tools',
                'slug' => 'text-tools',
            ])
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Text tools',
            'slug' => 'text-tools',
        ]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories'))
            ->assertSessionHas('status', 'カテゴリを削除しました。');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create(['name' => 'Writing', 'slug' => 'writing']);
        Tool::query()->create([
            'category_id' => $category->id,
            'name' => 'Example tool',
            'url' => 'https://example.com',
            'description' => 'Example description',
            'pricing_system' => 'Free',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories'))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_can_manage_tags_and_deleting_a_tag_unlinks_tools(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create(['name' => 'Writing', 'slug' => 'writing']);
        $tool = Tool::query()->create([
            'category_id' => $category->id,
            'name' => 'Example tool',
            'url' => 'https://example.com',
            'description' => 'Example description',
            'pricing_system' => 'Free',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tags.store'), ['name' => 'Drafting', 'slug' => 'drafting'])
            ->assertRedirect(route('admin.categories'));

        $tag = Tag::query()->where('slug', 'drafting')->firstOrFail();
        $tool->tags()->attach($tag);

        $this->put(route('admin.tags.update', $tag), ['name' => 'Writing', 'slug' => 'writing-tag'])
            ->assertRedirect(route('admin.categories'));

        $this->delete(route('admin.tags.destroy', $tag))
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('tag_tool', ['tag_id' => $tag->id, 'tool_id' => $tool->id]);
    }

    public function test_admin_can_manage_functions_and_deleting_a_function_unlinks_tools(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create(['name' => 'Writing', 'slug' => 'writing']);
        $tool = Tool::query()->create([
            'category_id' => $category->id,
            'name' => 'Example tool',
            'url' => 'https://example.com',
            'description' => 'Example description',
            'pricing_system' => 'Free',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.functions.store'), ['name' => 'Summarization', 'slug' => 'summarization'])
            ->assertRedirect(route('admin.categories'));

        $function = ToolFunction::query()->where('slug', 'summarization')->firstOrFail();
        $tool->functions()->attach($function);

        $this->put(route('admin.functions.update', $function), ['name' => 'Text summary', 'slug' => 'text-summary'])
            ->assertRedirect(route('admin.categories'));

        $this->delete(route('admin.functions.destroy', $function))
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseMissing('functions', ['id' => $function->id]);
        $this->assertDatabaseMissing('tool_function', ['function_id' => $function->id, 'tool_id' => $tool->id]);
    }

    public function test_non_admin_cannot_manage_tags_or_functions(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->post(route('admin.tags.store'), ['name' => 'Drafting', 'slug' => 'drafting'])
            ->assertForbidden();

        $this->post(route('admin.functions.store'), ['name' => 'Summarization', 'slug' => 'summarization'])
            ->assertForbidden();

        $this->assertDatabaseCount('tags', 0);
        $this->assertDatabaseCount('functions', 0);
    }
}
