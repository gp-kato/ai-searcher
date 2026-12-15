<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use App\Models\Tool;
use App\Models\ToolFavorite;
use App\Models\ToolFunction;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ToolApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tools_api_returns_tools_with_related_category_and_tags(): void
    {
        $category = $this->createCategory('Writing', 'writing');
        $tool = $this->createTool($category, 'Text Helper', 'Freemium');
        $tool->update(['is_verified' => true]);
        $tag = Tag::create(['name' => 'Text generation', 'slug' => 'text-generation']);
        $tool->tags()->attach($tag);

        $this->getJson('/api/tools')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Text Helper')
            ->assertJsonPath('data.0.category.slug', 'writing')
            ->assertJsonPath('data.0.is_verified', true)
            ->assertJsonPath('data.0.average_rating', null)
            ->assertJsonPath('data.0.rating_count', 0)
            ->assertJsonPath('data.0.tags.0.name', 'Text generation');
    }

    public function test_tool_thumbnail_url_supports_missing_external_and_public_disk_images(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('tool-thumbnails/example.png', 'image');

        $this->assertNull((new Tool)->thumbnail_url);
        $this->assertSame(
            'https://example.com/image.png',
            (new Tool(['thumbnail' => 'https://example.com/image.png']))->thumbnail_url,
        );
        $this->assertSame(
            Storage::disk('public')->url('tool-thumbnails/example.png'),
            (new Tool(['thumbnail' => 'tool-thumbnails/example.png']))->thumbnail_url,
        );
    }

    public function test_tools_api_excludes_withdrawn_tools_and_category_counts_only_active_tools(): void
    {
        $category = $this->createCategory('Writing', 'writing');
        $this->createTool($category, 'Published Tool');
        $withdrawnTool = $this->createTool($category, 'Withdrawn Tool');
        $withdrawnTool->update(['is_active' => false]);

        $this->getJson('/api/tools')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Published Tool');

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('data.0.tools_count', 1);
    }

    public function test_tools_api_filters_by_keyword_category_and_pricing(): void
    {
        $writing = $this->createCategory('Writing', 'writing');
        $images = $this->createCategory('Images', 'images');
        $freeTool = $this->createTool($writing, 'Article Assistant', 'Freemium');
        $paidTool = $this->createTool($writing, 'Paid Writer', 'Paid');
        $this->createTool($images, 'Article Image Maker', 'Free');
        $tag = Tag::create(['name' => 'Long-form writing', 'slug' => 'long-form-writing']);
        $freeTool->tags()->attach($tag);
        $function = ToolFunction::create(['name' => 'Drafting', 'slug' => 'drafting']);
        $freeTool->functions()->attach($function);

        $this->getJson('/api/tools?q=long-form&category=writing&pricing=free')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Article Assistant')
            ->assertJsonPath('data.0.is_verified', false);

        $this->getJson('/api/tools?category=writing&pricing=paid')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Paid Writer');

        $this->getJson('/api/tools?q=drafting')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Article Assistant');
    }

    public function test_tools_api_prefers_category_slug_when_it_matches_another_category_name(): void
    {
        $this->createCategory('動画', 'video');
        $videoTools = $this->createCategory('video', 'video-tools');
        $this->createTool($videoTools, 'Caption Tool');

        $this->getJson('/api/tools?category=video')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/tools?category=video-tools')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Caption Tool');
    }

    public function test_tools_api_sorts_by_favorite_count_when_popularity_is_requested(): void
    {
        $category = $this->createCategory('Writing', 'writing');
        $popularTool = $this->createTool($category, 'Popular Tool');
        $lessPopularTool = $this->createTool($category, 'Less Popular Tool');
        $unfavoritedTool = $this->createTool($category, 'Unfavorited Tool');

        foreach ([
            ['browser_id' => 'b44b8c1e-c7b3-458f-a017-09ce7312d55e', 'tool_id' => $popularTool->id],
            ['browser_id' => '7a1dfe05-6884-4e77-94fd-126b0d03daac', 'tool_id' => $popularTool->id],
            ['browser_id' => '871312a2-e4dc-456a-afcb-439084ca0254', 'tool_id' => $lessPopularTool->id],
        ] as $favorite) {
            ToolFavorite::create($favorite);
        }

        $this->getJson('/api/tools?sort=popularity')
            ->assertOk()
            ->assertJsonPath('data.0.id', $popularTool->id)
            ->assertJsonPath('data.1.id', $lessPopularTool->id)
            ->assertJsonPath('data.2.id', $unfavoritedTool->id);
    }

    public function test_categories_api_returns_tool_counts(): void
    {
        $category = $this->createCategory('Writing', 'writing');
        $this->createTool($category, 'Article Assistant');

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'writing')
            ->assertJsonPath('data.0.tools_count', 1);
    }

    public function test_tools_api_validates_filter_parameters(): void
    {
        $this->getJson('/api/tools?pricing=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pricing');

        $this->getJson('/api/tools?per_page=1000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_tool_can_be_created_with_category_tags_and_functions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory('Writing', 'writing');
        $tag = Tag::create(['name' => 'Text', 'slug' => 'text']);
        $function = ToolFunction::create(['name' => 'Drafting', 'slug' => 'drafting']);

        $this->actingAs($admin)->post('/admin/tools', [
            'name' => 'New Article Tool',
            'url' => 'https://example.com/article-tool',
            'description' => '文章作成を支援します。',
            'pricing_system' => 'Freemium',
            'category_id' => $category->id,
            'tag_ids' => [$tag->id],
            'function_ids' => [$function->id],
        ])
            ->assertRedirect('/admin/tools')
            ->assertSessionHas('status', 'ツールを追加しました。');

        $this->assertDatabaseHas('tools', [
            'name' => 'New Article Tool',
            'pricing_system' => 'Freemium',
            'is_verified' => false,
        ]);
        $this->assertDatabaseHas('tag_tool', ['tag_id' => $tag->id]);
        $this->assertDatabaseHas('tool_function', ['function_id' => $function->id]);
    }

    public function test_admin_can_edit_tool_details_and_withdraw_or_republish_it(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory('Writing', 'writing');
        $newCategory = $this->createCategory('Images', 'images');
        $oldTag = Tag::create(['name' => 'Old tag', 'slug' => 'old-tag']);
        $newTag = Tag::create(['name' => 'New tag', 'slug' => 'new-tag']);
        $oldFunction = ToolFunction::create(['name' => 'Old function', 'slug' => 'old-function']);
        $newFunction = ToolFunction::create(['name' => 'New function', 'slug' => 'new-function']);
        $tool = $this->createTool($category, 'Original Tool', 'Free');
        $tool->tags()->attach($oldTag);
        $tool->functions()->attach($oldFunction);

        $this->actingAs($admin)
            ->get(route('admin.tools.edit', $tool))
            ->assertOk()
            ->assertSee('Original Tool')
            ->assertSee('登録済みツール');

        $this->actingAs($admin)
            ->put(route('admin.tools.update', $tool), [
                'name' => 'Updated Tool',
                'url' => 'https://updated.example.com',
                'description' => 'Updated description.',
                'pricing_system' => 'Paid',
                'category_id' => $newCategory->id,
                'tag_ids' => [$newTag->id],
                'function_ids' => [$newFunction->id],
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.tools.edit', $tool))
            ->assertSessionHas('status', 'ツール情報を更新しました。');

        $this->assertDatabaseHas('tools', [
            'id' => $tool->id,
            'name' => 'Updated Tool',
            'url' => 'https://updated.example.com',
            'pricing_system' => 'Paid',
            'category_id' => $newCategory->id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('tag_tool', ['tool_id' => $tool->id, 'tag_id' => $newTag->id]);
        $this->assertDatabaseMissing('tag_tool', ['tool_id' => $tool->id, 'tag_id' => $oldTag->id]);
        $this->assertDatabaseHas('tool_function', ['tool_id' => $tool->id, 'function_id' => $newFunction->id]);
        $this->assertDatabaseMissing('tool_function', ['tool_id' => $tool->id, 'function_id' => $oldFunction->id]);

        $this->actingAs($admin)
            ->put(route('admin.tools.update', $tool), [
                'name' => 'Updated Tool',
                'url' => 'https://updated.example.com',
                'description' => 'Updated description.',
                'pricing_system' => 'Paid',
                'category_id' => $newCategory->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.tools.edit', $tool));

        $this->assertDatabaseHas('tools', ['id' => $tool->id, 'is_active' => true]);
        $this->getJson('/api/tools')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Updated Tool');
    }

    public function test_tool_creation_validates_required_fields(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post('/admin/tools', [])
            ->assertSessionHasErrors([
                'name',
                'url',
                'description',
                'pricing_system',
                'category_id',
            ]);
    }

    public function test_admin_can_upload_tool_thumbnail(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory('Writing', 'writing');
        $thumbnail = $this->fakePng('thumbnail.png');

        $this->actingAs($admin)->post('/admin/tools', [
            'name' => 'Thumbnail Tool',
            'url' => 'https://example.com/thumbnail-tool',
            'description' => 'ツールサムネイルの登録テスト。',
            'pricing_system' => 'Free',
            'category_id' => $category->id,
            'thumbnail' => $thumbnail,
        ])
            ->assertRedirect('/admin/tools')
            ->assertSessionHas('status', 'ツールを追加しました。');

        $tool = Tool::where('name', 'Thumbnail Tool')->firstOrFail();
        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');
        $publicDisk->assertExists($tool->thumbnail);

        $this->getJson('/api/tools')
            ->assertOk()
            ->assertJsonPath('data.0.thumbnail', $publicDisk->url($tool->thumbnail));
    }

    public function test_tool_creation_does_not_succeed_when_thumbnail_storage_fails(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory('Writing', 'writing');
        $filesystem = \Mockery::mock(FilesystemAdapter::class);
        $filesystem->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($filesystem);

        $this->actingAs($admin)->post('/admin/tools', [
            'name' => 'Storage Failure Tool',
            'url' => 'https://example.com/storage-failure-tool',
            'description' => '画像保存失敗のテスト。',
            'pricing_system' => 'Free',
            'category_id' => $category->id,
            'thumbnail' => $this->fakePng('failed.png'),
        ])
            ->assertSessionHasErrors('thumbnail');

        $this->assertDatabaseMissing('tools', ['name' => 'Storage Failure Tool']);
    }

    public function test_admin_can_replace_and_remove_tool_thumbnail(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory('Writing', 'writing');
        $tool = $this->createTool($category, 'Thumbnail Tool');
        $oldPath = $this->fakePng('old.png')->store('tool-thumbnails', 'public');
        $tool->update(['thumbnail' => $oldPath]);

        $newPath = $this->fakePng('new.png');
        $this->actingAs($admin)->put(route('admin.tools.update', $tool), [
            'name' => 'Thumbnail Tool',
            'url' => 'https://example.com/thumbnail-tool',
            'description' => 'サムネイル差し替えテスト。',
            'pricing_system' => 'Free',
            'category_id' => $category->id,
            'is_active' => '1',
            'thumbnail' => $newPath,
        ])
            ->assertRedirect(route('admin.tools.edit', $tool));

        $tool->refresh();
        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');
        $publicDisk->assertMissing($oldPath);
        $publicDisk->assertExists($tool->thumbnail);
        $replacementPath = $tool->thumbnail;

        $this->actingAs($admin)->put(route('admin.tools.update', $tool), [
            'name' => 'Thumbnail Tool',
            'url' => 'https://example.com/thumbnail-tool',
            'description' => 'サムネイル削除テスト。',
            'pricing_system' => 'Free',
            'category_id' => $category->id,
            'is_active' => '1',
            'thumbnail_remove' => '1',
        ])
            ->assertRedirect(route('admin.tools.edit', $tool));

        $tool->refresh();
        $this->assertNull($tool->thumbnail);
        $publicDisk->assertMissing($replacementPath);
    }

    public function test_tool_update_does_not_succeed_when_thumbnail_storage_fails(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory('Writing', 'writing');
        $tool = $this->createTool($category, 'Existing Thumbnail Tool');
        $oldPath = $this->fakePng('existing.png')->store('tool-thumbnails', 'public');
        $tool->update(['thumbnail' => $oldPath]);
        $filesystem = \Mockery::mock(FilesystemAdapter::class);
        $filesystem->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($filesystem);

        $this->actingAs($admin)->put(route('admin.tools.update', $tool), [
            'name' => 'Should Not Update',
            'url' => 'https://example.com/should-not-update',
            'description' => '画像保存失敗時に更新しないテスト。',
            'pricing_system' => 'Paid',
            'category_id' => $category->id,
            'is_active' => '1',
            'thumbnail' => $this->fakePng('failed.png'),
        ])
            ->assertSessionHasErrors('thumbnail');

        $this->assertDatabaseHas('tools', [
            'id' => $tool->id,
            'name' => 'Existing Thumbnail Tool',
            'thumbnail' => $oldPath,
        ]);
    }

    public function test_tool_thumbnail_validation_rejects_invalid_files(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $category = $this->createCategory('Writing', 'writing');

        $this->actingAs($admin)->post('/admin/tools', [
            'name' => 'Invalid Thumbnail',
            'url' => 'https://example.com/invalid-thumbnail',
            'description' => '不正なサムネイルのテスト。',
            'pricing_system' => 'Free',
            'category_id' => $category->id,
            'thumbnail' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ])
            ->assertSessionHasErrors('thumbnail');

        $this->assertDatabaseMissing('tools', ['name' => 'Invalid Thumbnail']);

        $this->actingAs($admin)->post('/admin/tools', [
            'name' => 'Oversized Thumbnail',
            'url' => 'https://example.com/oversized-thumbnail',
            'description' => 'サイズ超過サムネイルのテスト。',
            'pricing_system' => 'Free',
            'category_id' => $category->id,
            'thumbnail' => UploadedFile::fake()->create('large.png', 2049, 'image/png'),
        ])
            ->assertSessionHasErrors('thumbnail');

        $this->assertDatabaseMissing('tools', ['name' => 'Oversized Thumbnail']);
    }

    public function test_tool_admin_page_rejects_non_admin_users(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/admin/tools')
            ->assertForbidden();

        $tool = $this->createTool($this->createCategory('Writing', 'writing'), 'Protected Tool');
        $this->actingAs($user)
            ->get(route('admin.tools.edit', $tool))
            ->assertForbidden();
    }

    public function test_favorites_are_saved_and_restored_per_browser(): void
    {
        $tool = $this->createTool($this->createCategory('Writing', 'writing'), 'Text Helper');
        $browserId = 'b44b8c1e-c7b3-458f-a017-09ce7312d55e';
        $otherBrowserId = '7a1dfe05-6884-4e77-94fd-126b0d03daac';

        $this->getJson('/api/favorites', ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->putJson("/api/favorites/{$tool->id}", [], ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data.is_favorite', true);

        $this->putJson("/api/favorites/{$tool->id}", [], ['X-Browser-Id' => $browserId])
            ->assertOk();

        $this->getJson('/api/favorites', ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data', [$tool->id]);

        $this->getJson('/api/favorites', ['X-Browser-Id' => $otherBrowserId])
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->deleteJson("/api/favorites/{$tool->id}", [], ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data.is_favorite', false);

        $this->getJson('/api/favorites', ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_favorites_require_a_valid_browser_id(): void
    {
        $this->getJson('/api/favorites')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('browser_id');

        $this->getJson('/api/favorites', ['X-Browser-Id' => 'not-a-uuid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('browser_id');
    }

    public function test_ratings_are_saved_once_per_browser_and_aggregated(): void
    {
        $tool = $this->createTool($this->createCategory('Writing', 'writing'), 'Text Helper');
        $browserId = 'b44b8c1e-c7b3-458f-a017-09ce7312d55e';
        $otherBrowserId = '7a1dfe05-6884-4e77-94fd-126b0d03daac';

        $this->getJson('/api/ratings', ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->putJson("/api/ratings/{$tool->id}", ['rating' => 4], ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.average_rating', 4)
            ->assertJsonPath('data.rating_count', 1);

        $this->putJson("/api/ratings/{$tool->id}", ['rating' => 2], ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data.average_rating', 2)
            ->assertJsonPath('data.rating_count', 1);

        $this->putJson("/api/ratings/{$tool->id}", ['rating' => 4], ['X-Browser-Id' => $otherBrowserId])
            ->assertOk()
            ->assertJsonPath('data.average_rating', 3)
            ->assertJsonPath('data.rating_count', 2);

        $this->getJson('/api/ratings', ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data.0.tool_id', $tool->id)
            ->assertJsonPath('data.0.rating', 2);

        $this->getJson('/api/tools')
            ->assertOk()
            ->assertJsonPath('data.0.average_rating', 3)
            ->assertJsonPath('data.0.rating_count', 2);

        $this->deleteJson("/api/ratings/{$tool->id}", [], ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data.rating', null)
            ->assertJsonPath('data.average_rating', 4)
            ->assertJsonPath('data.rating_count', 1);

        $this->getJson('/api/ratings', ['X-Browser-Id' => $browserId])
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_ratings_validate_browser_id_and_score(): void
    {
        $tool = $this->createTool($this->createCategory('Writing', 'writing'), 'Text Helper');
        $browserId = 'b44b8c1e-c7b3-458f-a017-09ce7312d55e';

        $this->getJson('/api/ratings')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('browser_id');

        $this->getJson('/api/ratings', ['X-Browser-Id' => 'not-a-uuid'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('browser_id');

        $this->putJson("/api/ratings/{$tool->id}", ['rating' => 0], ['X-Browser-Id' => $browserId])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rating');

        $this->putJson("/api/ratings/{$tool->id}", ['rating' => 6], ['X-Browser-Id' => $browserId])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rating');
    }

    private function fakePng(string $name): UploadedFile
    {
        $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M/wHwAF/gJ/AOUYAe8AAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function createCategory(string $name, string $slug): Category
    {
        return Category::create(['name' => $name, 'slug' => $slug]);
    }

    private function createTool(Category $category, string $name, string $pricing = 'Free'): Tool
    {
        return Tool::create([
            'category_id' => $category->id,
            'name' => $name,
            'url' => 'https://example.com',
            'description' => 'An example AI tool.',
            'pricing_system' => $pricing,
        ]);
    }
}
