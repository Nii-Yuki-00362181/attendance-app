# coachtech 勤怠管理アプリ

一般ユーザーの打刻・勤怠確認・修正申請と、管理者による勤怠管理・申請承認を行う勤怠管理アプリです。

## 使用技術

- PHP 8.2
- Laravel 10.x
- MySQL 8.4
- Laravel Sail（Docker）
- Laravel Fortify（認証・メール認証）
- Laravel Sanctum（API 認証）
- Mailpit（開発用メールサーバー）
- phpMyAdmin
- Vite

## 環境構築

Docker が使える環境で、次の手順を順に実行してください。

1. リポジトリをクローンする

   ```bash
   git clone https://github.com/Nii-Yuki-00362181/attendance-app.git
   cd attendance-app
   ```

2. Composer の依存パッケージをインストールする（`vendor/` が無いため Docker で実行します）

   ```bash
   docker run --rm \
     -u "$(id -u):$(id -g)" \
     -v "$(pwd):/var/www/html" -w /var/www/html \
     -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
     laravelsail/php82-composer:latest \
     composer install
   ```

3. `.env` を作成する

   ```bash
   cp .env.example .env
   ```

   `.env.example` には、次のデータベースとメールの設定が入っています。

   ```
   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=laravel
   DB_USERNAME=sail
   DB_PASSWORD=password

   MAIL_MAILER=smtp
   MAIL_HOST=mailpit
   MAIL_PORT=1025
   ```

4. コンテナを起動し、アプリを初期化する

   ```bash
   ./vendor/bin/sail up -d
   ./vendor/bin/sail artisan key:generate
   ./vendor/bin/sail artisan migrate --seed
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run dev
   ```

   Apple Silicon（M1〜M4 など）の Mac では、`compose.yaml` の `mysql` サービスに `platform: 'linux/amd64'` を追記してから起動してください。

## ER 図

![ER図](er.png)

## URL

### 開発環境

| 名称 | URL |
|---|---|
| アプリ | http://localhost |
| phpMyAdmin | http://localhost:8080 |
| Mailpit | http://localhost:8025 |

### 一般ユーザー

| 画面 | パス |
|---|---|
| 会員登録 | /register |
| ログイン | /login |
| メール認証誘導 | /email/verify |
| 勤怠登録（打刻） | /attendance |
| 勤怠一覧 | /attendance/list |
| 勤怠詳細 | /attendance/detail/{id}（/attendance/{id} でも表示） |
| 申請一覧 | /stamp_correction_request/list |
| マイ勤怠レポート | /attendance/report |

### 管理者

| 画面 | パス |
|---|---|
| ログイン | /admin/login |
| 勤怠一覧（日次） | /admin/attendance/list |
| 勤怠詳細 | /admin/attendance/{id} |
| スタッフ一覧 | /admin/staff/list |
| スタッフ別勤怠一覧（CSV 出力あり） | /admin/attendance/staff/{id} |
| 申請一覧 | /stamp_correction_request/list |
| 修正申請承認 | /stamp_correction_request/approve/{attendance_correct_request_id} |

### 公開 API（プレフィックス `/api/v1`）

| メソッド | パス | 認証 | 内容 |
|---|---|---|---|
| GET | /api/v1/attendance-records | 不要 | 勤怠一覧（`user_id`・`date`・`month`・`per_page` で絞り込み） |
| GET | /api/v1/attendance-records/{id} | 不要 | 勤怠詳細 |
| POST | /api/v1/attendance-records | Bearer トークン | 勤怠登録 |
| PUT / PATCH | /api/v1/attendance-records/{id} | Bearer トークン | 勤怠更新（本人または管理者） |
| DELETE | /api/v1/attendance-records/{id} | Bearer トークン | 勤怠削除（本人または管理者） |

## ログイン情報

シーダー（`migrate --seed`）で次のユーザーが作成されます。全員メール認証済みです。

| 種別 | メールアドレス | パスワード | ログイン画面 |
|---|---|---|---|
| 管理者 | user3@example.com | password | /admin/login |
| 一般ユーザー | user1@example.com | password | /login |
| 一般ユーザー | user2@example.com | password | /login |

- 一般ユーザーは `/login`、管理者は `/admin/login` からのみログインできます。
- user1 には、マイ勤怠レポートの確認用の勤怠データが入っています。
- user2 には、申請一覧・承認画面の確認用の修正申請が入っています。

## テストの実行

テストはテスト用データベース `testing` で実行されます。このデータベースは MySQL コンテナの初回起動時に自動で作成されます。

```bash
./vendor/bin/sail artisan test
```

テスト内容を日本語の一覧で確認したい場合は、次のコマンドを使います。

```bash
./vendor/bin/sail exec laravel.test vendor/bin/phpunit --testdox
```

## API トークンの発行

POST・PUT・PATCH・DELETE の API には Sanctum のトークンが必要です。tinker で発行します。

```bash
./vendor/bin/sail artisan tinker
```

```php
\App\Models\User::where('email', 'user1@example.com')->first()->createToken('api')->plainTextToken;
```

表示された文字列をトークンとして、`Authorization` ヘッダーに付けてリクエストします。

```bash
curl -X POST http://localhost/api/v1/attendance-records \
  -H "Accept: application/json" \
  -H "Authorization: Bearer {発行したトークン}" \
  -H "Content-Type: application/json" \
  -d '{"date": "2025-01-05", "clock_in": "09:00:00", "clock_out": "18:00:00"}'
```
