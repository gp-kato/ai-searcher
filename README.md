# AI FINDER API

AIツール一覧はLaravel APIから取得します。APIはJSONを返します。

## エンドポイント

### `GET /api/tools`

AIツールをページネーション付きで取得します。指定できる検索条件は次のとおりです。

| パラメーター | 説明 |
| --- | --- |
| `q` | ツール名、説明、カテゴリ、タグ、機能名のキーワード検索 |
| `category` | カテゴリのslugまたは名前 |
| `pricing` | `all`（すべて）、`free`（無料または無料プランあり）、`paid`（有料のみ） |
| `sort` | `naming`（名前順）、`newest`（登録日の新しい順）、`popularity`（お気に入り登録数の多い順） |
| `page` | ページ番号（1以上） |
| `per_page` | 1ページあたりの件数（1〜50、既定値9） |

`category` はslugまたはカテゴリ名で指定できます。同じ値がslugと別カテゴリの名前の両方に存在する場合は、slugを優先します。

例: `/api/tools?q=文章&category=writing&pricing=free&per_page=9`

レスポンスには `data`（AIツール一覧）と `meta`（件数、ページ情報）が含まれます。ツール項目にはカテゴリ、タグ、機能が含まれます。無効な検索条件は `422 Unprocessable Entity` とバリデーションエラーを返します。

### `GET /api/categories`

カテゴリ一覧を件数（`tools_count`）とともに返します。

### 管理者によるツール登録

管理者はBreezeログイン後、`/admin/categories`でカテゴリを登録し、`/admin/tools`からツールを登録します。カテゴリ追加時はカテゴリ名と、API検索にも使用するslug（英小文字・数字・ハイフン）を指定します。一般ユーザーには公開登録画面を表示しません。

一般的なユーザー登録画面は提供しません。Seederは開発用と本番用に分かれています。

### 開発環境

動作確認用に、Factoryを使って管理者と非管理者を作成します。環境変数 `ADMIN_EMAIL`、`ADMIN_PASSWORD` は不要です。

```sh
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan migrate"
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan db:seed --class=DevelopmentSeeder"
```

ログイン情報は `admin@example.com` / `test@example.com` ともにパスワード `password` です。このSeederは開発環境専用です。

### 本番環境

デプロイ環境のシークレットなどで `ADMIN_EMAIL` と `ADMIN_PASSWORD`（任意で `ADMIN_NAME`）を設定し、以下を実行します。本番用の `DatabaseSeeder` はFactoryやFakerを使わずに管理者を作成し、必須環境変数が不足している場合はエラーになります。再実行すると設定したパスワードで管理者情報を更新します。

```sh
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan db:seed --force"
```

お気に入り、参考評価、確認済みフラグの仕様は[ツール表示項目・お気に入り仕様](./docs/tool-metadata-and-favorites.md)を参照してください。

## 開発用サンプルデータ

マイグレーション適用後、以下のコマンドでカテゴリ・AIツール・タグ・対応機能のサンプルデータを投入できます。Seederは専用の固定キーで既存レコードを更新するため、繰り返し実行しても重複しません。

```sh
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan migrate"
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan db:seed --class=SampleDataSeeder"
```

サンプルデータは4カテゴリ・12ツールで、`Free`・`Freemium`・`Paid`を含みます。画面は`http://localhost/`で確認できます。検索欄で「文章アシスタント」（ツール名）、「業務効率化」（カテゴリ）、「議事録」（タグ）、「文字起こし」（対応機能）を検索したり、カテゴリ・料金区分・新着順を切り替えたりしてください。「もっと見る」では2ページ目の3件が追加表示されます。APIで確認する場合は、`/api/tools?q=議事録`、`/api/tools?category=sample-writing&pricing=free`、`/api/tools?sort=newest&per_page=9&page=2`を開いてください。
