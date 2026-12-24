<x-app-layout>
    <x-slot name="title">カテゴリ・タグ管理 | AI FINDER</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            カテゴリ・タグ・対応機能管理
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if(session('status'))
                <div class="rounded border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-700 dark:bg-green-950 dark:text-green-300">
                    {{ session('status') }}
                </div>
            @endif
            @if($errors->any())
                <div class="rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-700 dark:bg-red-950 dark:text-red-300">
                    <ul class="list-inside list-disc">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                <div class="space-y-6 p-6 text-gray-900 dark:text-gray-100">
                    <div>
                        <h3 class="mb-4 text-lg font-medium">カテゴリを追加</h3>
                        <form method="POST" action="{{ route('admin.categories.store') }}" class="grid gap-4 sm:grid-cols-2">
                            @csrf
                            <div>
                                <x-input-label for="category-name" value="カテゴリ名" />
                                <x-text-input id="category-name" name="category_create[name]" type="text" class="mt-1 block w-full" :value="old('category_create.name')" required maxlength="255" />
                            </div>
                            <div>
                                <x-input-label for="category-slug" value="slug（英小文字・数字・ハイフン）" />
                                <x-text-input id="category-slug" name="category_create[slug]" type="text" class="mt-1 block w-full" :value="old('category_create.slug')" required maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" />
                            </div>
                            <div class="sm:col-span-2 flex items-center justify-between">
                                <a class="text-sm text-indigo-600 underline hover:text-indigo-900 dark:text-indigo-400" href="{{ route('admin.tools') }}">ツール管理へ戻る</a>
                                <x-primary-button>カテゴリを追加</x-primary-button>
                            </div>
                        </form>
                    </div>

                    <div class="border-t border-gray-200 pt-5 dark:border-gray-700">
                        <h3 class="mb-3 text-lg font-medium">登録済みカテゴリ</h3>
                        @forelse($categories as $category)
                            <div class="border-b border-gray-200 py-4 last:border-0 dark:border-gray-700">
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                    @csrf
                                    @method('PUT')
                                    <x-text-input aria-label="カテゴリ名" name="category_update[{{ $category->id }}][name]" type="text" class="block w-full" :value="old('category_update.' . $category->id . '.name', $category->name)" required maxlength="255" />
                                    <x-text-input aria-label="カテゴリslug" name="category_update[{{ $category->id }}][slug]" type="text" class="block w-full" :value="old('category_update.' . $category->id . '.slug', $category->slug)" required maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" />
                                    <x-primary-button>変更を保存</x-primary-button>
                                </form>
                                <div class="mt-2 flex items-center justify-between text-sm text-gray-500 dark:text-gray-400">
                                    <span>{{ $category->tools_count }}件のツール</span>
                                    @if($category->tools_count === 0)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('このカテゴリを削除しますか？')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 underline hover:text-red-800 dark:text-red-400">削除</button>
                                        </form>
                                    @else
                                        <span>使用中のカテゴリは削除できません</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-600 dark:text-gray-400">カテゴリはまだありません。</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                <div class="space-y-6 p-6 text-gray-900 dark:text-gray-100">
                    <div>
                        <h3 class="mb-4 text-lg font-medium">タグを追加</h3>
                        <form method="POST" action="{{ route('admin.tags.store') }}" class="grid gap-4 sm:grid-cols-2">
                            @csrf
                            <div>
                                <x-input-label for="tag-name" value="タグ名" />
                                <x-text-input id="tag-name" name="tag_create[name]" type="text" class="mt-1 block w-full" :value="old('tag_create.name')" required maxlength="255" />
                            </div>
                            <div>
                                <x-input-label for="tag-slug" value="slug（英小文字・数字・ハイフン）" />
                                <x-text-input id="tag-slug" name="tag_create[slug]" type="text" class="mt-1 block w-full" :value="old('tag_create.slug')" required maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" />
                            </div>
                            <div class="sm:col-span-2 flex justify-end"><x-primary-button>タグを追加</x-primary-button></div>
                        </form>
                    </div>

                    <div class="border-t border-gray-200 pt-5 dark:border-gray-700">
                        <h3 class="mb-3 text-lg font-medium">登録済みタグ</h3>
                        @forelse($tags as $tag)
                            <div class="border-b border-gray-200 py-4 last:border-0 dark:border-gray-700">
                                <form method="POST" action="{{ route('admin.tags.update', $tag) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                    @csrf
                                    @method('PUT')
                                    <x-text-input aria-label="タグ名" name="tag_update[{{ $tag->id }}][name]" type="text" class="block w-full" :value="old('tag_update.' . $tag->id . '.name', $tag->name)" required maxlength="255" />
                                    <x-text-input aria-label="タグslug" name="tag_update[{{ $tag->id }}][slug]" type="text" class="block w-full" :value="old('tag_update.' . $tag->id . '.slug', $tag->slug)" required maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" />
                                    <x-primary-button>変更を保存</x-primary-button>
                                </form>
                                <div class="mt-2 flex items-center justify-between text-sm text-gray-500 dark:text-gray-400">
                                    <span>{{ $tag->tools_count }}件のツール</span>
                                    <form method="POST" action="{{ route('admin.tags.destroy', $tag) }}" onsubmit="return confirm('このタグを削除しますか？関連する{{ $tag->tools_count }}件のツールからもタグが解除されます。')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 underline hover:text-red-800 dark:text-red-400">削除</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-600 dark:text-gray-400">タグはまだありません。</p>
                        @endforelse
                    </div>
                </div>
            </section>

            <section class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                <div class="space-y-6 p-6 text-gray-900 dark:text-gray-100">
                    <div>
                        <h3 class="mb-4 text-lg font-medium">対応機能を追加</h3>
                        <form method="POST" action="{{ route('admin.functions.store') }}" class="grid gap-4 sm:grid-cols-2">
                            @csrf
                            <div>
                                <x-input-label for="function-name" value="対応機能名" />
                                <x-text-input id="function-name" name="function_create[name]" type="text" class="mt-1 block w-full" :value="old('function_create.name')" required maxlength="255" />
                            </div>
                            <div>
                                <x-input-label for="function-slug" value="slug（英小文字・数字・ハイフン）" />
                                <x-text-input id="function-slug" name="function_create[slug]" type="text" class="mt-1 block w-full" :value="old('function_create.slug')" required maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" />
                            </div>
                            <div class="sm:col-span-2 flex justify-end"><x-primary-button>対応機能を追加</x-primary-button></div>
                        </form>
                    </div>

                    <div class="border-t border-gray-200 pt-5 dark:border-gray-700">
                        <h3 class="mb-3 text-lg font-medium">登録済み対応機能</h3>
                        @forelse($functions as $function)
                            <div class="border-b border-gray-200 py-4 last:border-0 dark:border-gray-700">
                                <form method="POST" action="{{ route('admin.functions.update', $function) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                    @csrf
                                    @method('PUT')
                                    <x-text-input aria-label="対応機能名" name="function_update[{{ $function->id }}][name]" type="text" class="block w-full" :value="old('function_update.' . $function->id . '.name', $function->name)" required maxlength="255" />
                                    <x-text-input aria-label="対応機能slug" name="function_update[{{ $function->id }}][slug]" type="text" class="block w-full" :value="old('function_update.' . $function->id . '.slug', $function->slug)" required maxlength="255" pattern="[a-z0-9]+(-[a-z0-9]+)*" />
                                    <x-primary-button>変更を保存</x-primary-button>
                                </form>
                                <div class="mt-2 flex items-center justify-between text-sm text-gray-500 dark:text-gray-400">
                                    <span>{{ $function->tools_count }}件のツール</span>
                                    <form method="POST" action="{{ route('admin.functions.destroy', $function) }}" onsubmit="return confirm('この対応機能を削除しますか？関連する{{ $function->tools_count }}件のツールからも対応機能が解除されます。')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 underline hover:text-red-800 dark:text-red-400">削除</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-600 dark:text-gray-400">対応機能はまだありません。</p>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
