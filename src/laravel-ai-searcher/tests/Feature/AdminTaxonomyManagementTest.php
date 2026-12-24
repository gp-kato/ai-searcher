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
                'category_update' => [
                    $category->id => [
                        'name' => 'Text tools',
                        'slug' => 'text-tools',
                    ],
                ],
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
            ->post(route('admin.tags.store'), ['tag_create' => ['name' => 'Drafting', 'slug' => 'drafting']])
            ->assertRedirect(route('admin.categories'));

        $tag = Tag::query()->where('slug', 'drafting')->firstOrFail();
        $tool->tags()->attach($tag);

        $this->put(route('admin.tags.update', $tag), [
            'tag_update' => [$tag->id => ['name' => 'Writing', 'slug' => 'writing-tag']],
        ])
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'Writing',
            'slug' => 'writing-tag',
        ]);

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
            ->post(route('admin.functions.store'), ['function_create' => ['name' => 'Summarization', 'slug' => 'summarization']])
            ->assertRedirect(route('admin.categories'));

        $function = ToolFunction::query()->where('slug', 'summarization')->firstOrFail();
        $tool->functions()->attach($function);

        $this->put(route('admin.functions.update', $function), [
            'function_update' => [$function->id => ['name' => 'Text summary', 'slug' => 'text-summary']],
        ])
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseHas('functions', [
            'id' => $function->id,
            'name' => 'Text summary',
            'slug' => 'text-summary',
        ]);

        $this->delete(route('admin.functions.destroy', $function))
            ->assertRedirect(route('admin.categories'));

        $this->assertDatabaseMissing('functions', ['id' => $function->id]);
        $this->assertDatabaseMissing('tool_function', ['function_id' => $function->id, 'tool_id' => $tool->id]);
    }

    public function test_non_admin_cannot_manage_tags_or_functions(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->post(route('admin.tags.store'), ['tag_create' => ['name' => 'Drafting', 'slug' => 'drafting']])
            ->assertForbidden();

        $this->post(route('admin.functions.store'), ['function_create' => ['name' => 'Summarization', 'slug' => 'summarization']])
            ->assertForbidden();

        $this->assertDatabaseCount('tags', 0);
        $this->assertDatabaseCount('functions', 0);
    }

    public function test_non_admin_cannot_update_or_delete_taxonomies(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $category = Category::query()->create(['name' => 'Writing', 'slug' => 'writing']);
        $tag = Tag::query()->create(['name' => 'Drafting', 'slug' => 'drafting']);
        $function = ToolFunction::query()->create(['name' => 'Summarization', 'slug' => 'summarization']);
        $tool = Tool::query()->create([
            'category_id' => $category->id,
            'name' => 'Example tool',
            'url' => 'https://example.com',
            'description' => 'Example description',
            'pricing_system' => 'Free',
        ]);
        $tool->tags()->attach($tag);
        $tool->functions()->attach($function);

        $this->actingAs($user);
        $this->put(route('admin.categories.update', $category), [
            'category_update' => [$category->id => ['name' => 'Changed category', 'slug' => 'changed-category']],
        ])->assertForbidden();
        $this->delete(route('admin.categories.destroy', $category))->assertForbidden();

        $this->put(route('admin.tags.update', $tag), [
            'tag_update' => [$tag->id => ['name' => 'Changed tag', 'slug' => 'changed-tag']],
        ])->assertForbidden();
        $this->delete(route('admin.tags.destroy', $tag))->assertForbidden();

        $this->put(route('admin.functions.update', $function), [
            'function_update' => [$function->id => ['name' => 'Changed function', 'slug' => 'changed-function']],
        ])->assertForbidden();
        $this->delete(route('admin.functions.destroy', $function))->assertForbidden();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Writing',
            'slug' => 'writing',
        ]);
        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'Drafting',
            'slug' => 'drafting',
        ]);
        $this->assertDatabaseHas('functions', [
            'id' => $function->id,
            'name' => 'Summarization',
            'slug' => 'summarization',
        ]);
        $this->assertDatabaseHas('tools', ['id' => $tool->id, 'category_id' => $category->id]);
        $this->assertDatabaseHas('tag_tool', ['tag_id' => $tag->id, 'tool_id' => $tool->id]);
        $this->assertDatabaseHas('tool_function', ['function_id' => $function->id, 'tool_id' => $tool->id]);
    }

    public function test_failed_tag_submission_restores_values_only_in_the_tag_form(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::query()->create(['name' => 'Writing', 'slug' => 'writing']);
        $tag = Tag::query()->create(['name' => 'Existing tag', 'slug' => 'existing-tag']);
        $function = ToolFunction::query()->create(['name' => 'Existing function', 'slug' => 'existing-function']);

        $this->actingAs($admin)
            ->from(route('admin.categories'))
            ->post(route('admin.tags.store'), [
                'tag_create' => ['name' => 'Tag draft', 'slug' => 'invalid slug'],
            ])
            ->assertRedirect(route('admin.categories'))
            ->assertSessionHasErrors('tag_create.slug')
            ->assertSessionHas('_old_input.tag_create.name', 'Tag draft')
            ->assertSessionMissing('_old_input.category_create.name')
            ->assertSessionMissing('_old_input.tag_update.'.$tag->id.'.name')
            ->assertSessionMissing('_old_input.function_create.name')
            ->assertSessionMissing('_old_input.function_update.'.$function->id.'.name');

        $response = $this->get(route('admin.categories'))->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'value="Tag draft"'));
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
