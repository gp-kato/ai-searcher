<x-app-layout>
    <x-slot name="title">ツール管理 | AI FINDER</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            ツール管理
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    @if(session('status'))
                        <div class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-700 dark:bg-green-950 dark:text-green-300">
                            {{ session('status') }}
                        </div>
                    @endif

                    <h3 class="mb-5 text-lg font-medium">{{ $tool ? 'ツール情報を編集' : 'ツールを追加' }}</h3>
                    <form method="POST" enctype="multipart/form-data" action="{{ $tool ? route('admin.tools.update', $tool) : route('admin.tools.store') }}" class="grid gap-5 sm:grid-cols-2">
                        @csrf
                        @if($tool)
                            @method('PUT')
                            <input type="hidden" name="is_active" value="0">
                        @endif

                        <div>
                            <x-input-label for="name" value="ツール名" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $tool?->name)" required maxlength="255" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="url" value="URL" />
                            <x-text-input id="url" name="url" type="url" class="mt-1 block w-full" :value="old('url', $tool?->url)" placeholder="https://example.com" required maxlength="255" />
                            <x-input-error :messages="$errors->get('url')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="thumbnail" value="サムネイル画像" />
                            @if($tool?->thumbnail)
                                @php
                                    $thumbnailUrl = str_starts_with($tool->thumbnail, 'http://') || str_starts_with($tool->thumbnail, 'https://')
                                        ? $tool->thumbnail
                                        : Illuminate\Support\Facades\Storage::disk('public')->url($tool->thumbnail);
                                @endphp
                                <img src="{{ $thumbnailUrl }}" alt="{{ $tool->name }}のサムネイル" class="mb-3 mt-2 h-32 w-48 rounded border border-gray-200 object-cover dark:border-gray-700">
                                <label class="mb-3 inline-flex items-center gap-2">
                                    <input type="checkbox" name="thumbnail_remove" value="1" @checked(old('thumbnail_remove')) class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                    <span class="text-sm text-gray-700 dark:text-gray-300">現在の画像を削除</span>
                                </label>
                            @endif
                            <input id="thumbnail" name="thumbnail" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-gray-300">
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">JPEG、PNG、WebP（最大2MB）</p>
                            <x-input-error :messages="$errors->get('thumbnail')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="description" value="説明" />
                            <textarea id="description" name="description" rows="4" maxlength="5000" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ old('description', $tool?->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="category_id" value="カテゴリ" />
                            <select id="category_id" name="category_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                <option value="">選択してください</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $tool?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                            <a class="mt-2 inline-block text-sm text-indigo-600 underline hover:text-indigo-900 dark:text-indigo-400" href="{{ route('admin.categories') }}">カテゴリを追加</a>
                        </div>

                        <div>
                            <x-input-label for="pricing_system" value="料金区分" />
                            <select id="pricing_system" name="pricing_system" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                                <option value="">選択してください</option>
                                @foreach(['Free' => '無料', 'Freemium' => '無料プランあり', 'Paid' => '有料'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('pricing_system', $tool?->pricing_system) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('pricing_system')" class="mt-2" />
                        </div>

                        <fieldset class="sm:col-span-2">
                            <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">タグ</legend>
                            <div class="mt-2 flex flex-wrap gap-3">
                                @foreach($tags as $tag)
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked(in_array($tag->id, old('tag_ids', $tool?->tags->modelKeys() ?? []))) class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                        {{ $tag->name }}
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('tag_ids')" class="mt-2" />
                        </fieldset>

                        <fieldset class="sm:col-span-2">
                            <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">対応機能</legend>
                            <div class="mt-2 flex flex-wrap gap-3">
                                @foreach($functions as $function)
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" name="function_ids[]" value="{{ $function->id }}" @checked(in_array($function->id, old('function_ids', $tool?->functions->modelKeys() ?? []))) class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                        {{ $function->name }}
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('function_ids')" class="mt-2" />
                        </fieldset>

                        @if($tool)
                            <div class="sm:col-span-2">
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tool->is_active)) class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                    <span>掲載中（チェックを外すと掲載停止）</span>
                                </label>
                                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                            </div>
                        @endif

                        <div class="sm:col-span-2 flex items-center justify-between">
                            @if($tool)
                                <a class="text-sm text-indigo-600 underline hover:text-indigo-900 dark:text-indigo-400" href="{{ route('admin.tools') }}">編集をやめる</a>
                            @else
                                <span></span>
                            @endif
                            <x-primary-button>{{ $tool ? '変更を保存' : 'ツールを追加' }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <h3 class="mb-4 text-lg font-medium">登録済みツール</h3>
                    @if($tools->isEmpty())
                        <p class="text-sm text-gray-600 dark:text-gray-400">登録済みのツールはありません。</p>
                    @else
                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($tools as $registeredTool)
                                <li class="flex flex-col gap-2 py-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p class="font-medium">{{ $registeredTool->name }}</p>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ $registeredTool->category->name }} ・
                                            {{ $registeredTool->is_active ? '掲載中' : '掲載停止中' }}
                                        </p>
                                    </div>
                                    <a class="text-sm text-indigo-600 underline hover:text-indigo-900 dark:text-indigo-400" href="{{ route('admin.tools.edit', $registeredTool) }}">編集</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
