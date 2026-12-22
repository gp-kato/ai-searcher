# AI FINDER

AI FINDERは、名前を知らないAIツールでも「やりたいこと」や用途から探し、料金や対応機能を比較できるAIツールディレクトリです。Laravel APIとWeb画面で構成し、カテゴリ・タグ・機能を手がかりにツールを検索できます。

## プロジェクトの作成目的

数多くのAIツールの中から、自分の用途や予算に合った最適なツールを迷わず見つけられるようにするために作成しました。

## 画面

![AI FINDERの検索画面。カテゴリ・料金で絞り込み、ツールカードを一覧表示](docs/ai-finder-directory.png)

画面例には`SampleDataSeeder`で登録した開発用サンプルデータを使用しています。掲載名やリンクは動作確認用です。

### 検索操作の例

「議事録」で検索し、「サンプル文章生成」カテゴリで絞り込むと、該当するツールを一覧できます。

![「議事録」で検索し、カテゴリで絞り込んだ画面](docs/ai-finder-search-in-use.png)

## 主な機能

- ツール名・説明・カテゴリ・タグ・対応機能を横断するキーワード検索
- カテゴリ、料金区分での絞り込みと、名前・新着・人気順での並べ替え
- ページネーションによる追加表示
- ブラウザー単位のお気に入りと5段階の参考評価
- 管理者によるカテゴリ・タグ・対応機能の登録、編集、削除
- 管理者によるツールの登録、編集、掲載停止

## 設計・実装で意識したこと

- **名前ではなく目的から見つけられること。** ツール名だけでなく、説明・カテゴリ・タグ・対応機能も検索対象にし、利用者が具体的な製品名を知らなくても探し始められるようにしています。
- **比較に必要な情報を整理すること。** カテゴリ、タグ、対応機能を分けて管理し、料金や確認状態と合わせてカードに表示します。検索・絞り込みはAPI側で行い、件数が増えてもページ単位で取得できます。
- **お気に入り・評価を使いやすく、意味を誤解させないこと。** ログインなしで使えるようブラウザー識別子単位で保存します。これは本人確認ではなく、別端末との同期や重複投票防止を保証しません。評価は参考情報に限定し、検索順位や掲載可否には使いません。確認済み表示も運営による掲載内容の確認を示すもので、品質保証や評価ではありません。詳しくは[表示項目・お気に入り仕様](./docs/tool-metadata-and-favorites.md)を参照してください。
- **掲載内容を管理しやすくすること。** 登録・編集は管理者に限定し、一般利用者向けの投稿・登録画面は設けていません。掲載停止したツールは検索結果から除外します。
- **開発データを安全に扱うこと。** 繰り返し実行できるサンプルデータSeederと、開発用・本番用の管理者Seederを分けています。本番Seederは必須の管理者情報を環境変数から受け取り、開発用データを本番へ混ぜません。

## 技術構成

- Laravel 12 / PHP 8.4（Docker。アプリケーションの要件はPHP `^8.2`）
- MySQL
- Blade、JavaScript、Vite
- Docker Compose（PHP-FPM、Nginx、MySQLなど）

Docker ComposeとPHPのDockerfileでは、Dockerイメージに固定バージョンタグを指定しています。MySQL 9.7.4とNode.js 26.15.0はLTS、Nginx 1.30.9はStable系列を採用しています。バージョンを更新する場合は各定義を明示的に変更してください。

## ローカル環境で試す

### 必要な環境

- Git
- Docker Desktop、または Docker Engine と Docker Compose v2
- DockerイメージやComposer/npmパッケージを取得できるインターネット接続

PHP・Composer・Node.js・MySQLはDockerコンテナで動かすため、ホストOSへの個別インストールは不要です。Docker Composeが使用するホスト側ポート（`80`、`3306`、`5173`、`8080`、`8025`、`1025`）が空いていることを確認してください。

このDocker Compose構成はローカル開発用です。データベースの初期ユーザー名・パスワードを含め、本番環境では使用しないでください。
Node.js依存パッケージはLinux側の名前付きボリュームに保存するため、Windowsの共有フォルダー上でも`npm ci`が`.bin`のシンボリックリンク作成で失敗しません。
既存の名前付きDBボリュームを異なるMySQLメジャーバージョンへ更新する場合は、起動前に必要なデータをバックアップしてください。

### クローンから起動まで

```sh
git clone https://github.com/gp-kato/ai-searcher.git
cd ai-searcher
docker compose up -d --build
```

初回のみ、Laravelの環境設定・PHP依存パッケージ・フロントエンドのビルドを行います。

```sh
docker compose exec php sh -c "cd laravel-ai-searcher && test -f .env || cp .env.example .env && composer install && php artisan key:generate"
docker compose exec node sh -c "cd laravel-ai-searcher && npm ci && npm run build"
```

アップロード画像はDocker構成のNginxが`storage/app/public`から直接配信します。Windows/Docker環境でシンボリックリンクを作成できなくても表示できます。

MySQLコンテナが起動するまで少し待ち、`docker compose ps`でサービスの状態を確認してから、テーブルと開発用データを作成します。DB接続エラーになる場合は、起動を待ってからマイグレーションを再実行してください。

```sh
docker compose ps
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan migrate"
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan db:seed --class=SampleDataSeeder"
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan db:seed --class=DevelopmentSeeder"
```

ブラウザーで <http://localhost/> を開くと検索画面を試せます。サンプルデータは4カテゴリ・12ツールで、`Free`・`Freemium`・`Paid`を含みます。Seederは既存データを名前やツールURLで照合するため、繰り返し実行しても重複しません。カテゴリ・タグ・対応機能の名前を変更した場合は別データとして追加されます。slugを変更した場合は、再実行時にSeeder定義のslugへ戻ります。サンプルのツール名と`example.com`のリンクは動作確認用です。

### 検索画面の使い方

1. 検索欄にツール名ややりたいことを入力します。ツール名・説明・カテゴリ・タグ・対応機能が検索対象です。候補のキーワードをクリックして検索することもできます。
2. カテゴリと料金プラン（すべて／無料プランあり／有料プランのみ）で絞り込みます。
3. 名前順・新着順・人気順を選びます。お気に入りボタンで保存し、星を選ぶと1〜5の参考評価を登録できます。登録した評価は「取り消す」で削除できます。
4. 初期表示は9件です。残りの結果は「もっと見る」で追加できます。サンプルデータでは次のページに3件表示されます。
5. 「サイトを見る」から各ツールのURLを新しいタブで開きます。

お気に入りと評価はブラウザー単位で保存され、別の端末やブラウザープロファイルとは同期しません。評価は参考情報であり、人気順はお気に入り数を基準にしています。詳しくは[表示項目・お気に入り仕様](./docs/tool-metadata-and-favorites.md)を参照してください。

### 管理画面の使い方

`DevelopmentSeeder`で作成される開発用管理者でログインします。

| ログイン画面 | メールアドレス | パスワード | 権限 |
| --- | --- | --- | --- |
| <http://localhost/login> | `admin@example.com` | `password` | 管理者 |
| <http://localhost/login> | `test@example.com` | `password` | 一般ユーザー |

1. 管理者でログインし、`http://localhost/admin/categories`でカテゴリ・タグ・対応機能を登録・編集します。slugには英小文字・数字・ハイフンを使います。使用中のカテゴリは削除できません。タグや対応機能を削除すると、関連ツールからもその項目が解除されます。
2. `http://localhost/admin/tools`でツール名、URL、説明、カテゴリ、料金区分を入力し、必要に応じてタグと対応機能を選んで登録します。
3. 登録済みツールの「編集」から内容を更新できます。「掲載中」のチェックを外して保存すると、検索画面への掲載を停止します。
4. 操作後はナビゲーションからログアウトします。

一般ユーザーには管理画面やツール登録機能はありません。ここに記載したアカウントとパスワードは開発環境専用です。

### 停止と再起動

```sh
docker compose stop
docker compose start
```

コンテナを削除して起動し直す場合は `docker compose down` と `docker compose up -d` を使います。データベースの名前付きボリュームは保持されます。

## API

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

## Seederについて

`SampleDataSeeder`は開発用のサンプルカテゴリ・AIツール・タグ・対応機能を登録します。`DevelopmentSeeder`は動作確認用の管理者・一般ユーザーを作成します。どちらもローカル開発専用で、本番環境には実行しないでください。

本番環境で管理者を作成する場合は、デプロイ環境のシークレットなどで `ADMIN_EMAIL` と `ADMIN_PASSWORD`（任意で `ADMIN_NAME`）を設定してから、以下を実行します。本番用の`DatabaseSeeder`はFactoryやFakerを使わずに管理者を作成し、必須環境変数が不足している場合はエラーになります。再実行すると設定したパスワードで管理者情報を更新します。

```sh
php artisan db:seed --force
```

お気に入り、参考評価、確認済みフラグの仕様は[ツール表示項目・お気に入り仕様](./docs/tool-metadata-and-favorites.md)を参照してください。

### サンプルデータでの検索例

「文章アシスタント」（ツール名）、「業務効率化」（カテゴリ）、「議事録」（タグ）、「文字起こし」（対応機能）で検索できます。APIでは `/api/tools?q=議事録`、`/api/tools?category=sample-writing&pricing=free`、`/api/tools?sort=newest&per_page=9&page=2` で確認できます。

## テスト

Laravelのテストは、DockerのPHPコンテナから以下のコマンドで実行できます。

```sh
docker compose exec php sh -c "cd laravel-ai-searcher && php artisan test"
```

テスト結果には、各テストの成功・失敗とアサーション数が表示されます。
