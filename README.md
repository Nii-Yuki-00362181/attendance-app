# coachtech 勤怠管理アプリ

一般ユーザーの打刻・勤怠確認・修正申請と、管理者による勤怠管理・申請承認を行う勤怠管理アプリです。

## 環境構築

Docker が使える環境で、次の手順を順に実行してください。

### 事前に用意するもの

- **Docker Desktop**
- **Git**

### Dockerビルド

1. リポジトリをクローンして、フォルダに移動します。

    ```bash
    git clone https://github.com/Nii-Yuki-00362181/attendance-app.git
    cd attendance-app
    ```

2. Laravel に必要なパッケージをインストールします。PHP をパソコンに入れなくても、Docker の中で実行できます（数分かかります）。

    ```bash
    docker run --rm \
      -u "$(id -u):$(id -g)" \
      -v "$(pwd):/var/www/html" -w /var/www/html \
      -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
      laravelsail/php82-composer:latest \
     composer install
    ```

    最後に `Generating optimized autoload files` などが表示されれば成功です。

3. 設定ファイル `.env` を作ります。データベースとメールの設定は記入済みなので、書き換える必要はありません。

    ```bash
    cp .env.example .env
    ```

4. コンテナ（アプリ・データベース・メール確認ツール・phpMyAdmin）を起動します。初回はイメージの作成で数分かかります。

    ```bash
    sail up -d
    ```

    4つのコンテナが `Started` と表示されれば成功です。

### Laravel環境構築

1. アプリの暗号化キーを作ります。

    ```bash
    sail artisan key:generate
    ```

2. データベースにテーブルを作ります。

    ```bash
    sail artisan migrate
    ```

3. ログイン用のユーザーと、勤怠のダミーデータを入れます。

    ```bash
    sail artisan db:seed
    ```

4. 画面の表示（CSS・JavaScript）に必要なパッケージをインストールします。

    ```bash
    sail npm install
    ```

5. 画面の表示に必要なサーバーを起動します。

    ```bash
    sail npm run dev
    ```

    `VITE ... ready` と表示されれば成功です。このコマンドは動かしたままにして、ほかの作業は別のターミナルで行ってください。

ブラウザで http://localhost/login を開き、下の「ログイン情報」のユーザーでログインしてみてください。

### 止めるとき・再開するとき

- 止めるとき：`npm run dev` を動かしているターミナルで Ctrl+C を押してから、`sail stop` を実行します。
- 再開するとき：Docker Desktop を起動してから、`sail up -d` と `sail npm run dev` を実行します。データはそのまま残っています。

## 使用技術(実行環境)

- PHP 8.2
- Laravel 10.x
- MySQL 8.4
- Laravel Sail（Docker で開発環境を動かすツール）
- Laravel Fortify（会員登録・ログイン・メール認証）
- Laravel Sanctum（API の認証）
- Mailpit（開発用のメール受信ツール）
- phpMyAdmin（データベースをブラウザで見るツール）

## ER図

![ER図](er.png)

## URL

- 開発環境：http://localhost/
- phpMyAdmin：http://localhost:8080/
- Mailpit：http://localhost:8025/（会員登録したときの認証メールはここに届きます）

**一般ユーザー**

| 画面             | パス                           |
| ---------------- | ------------------------------ |
| 会員登録         | /register                      |
| ログイン         | /login                         |
| メール認証誘導   | /email/verify                  |
| 勤怠登録（打刻） | /attendance                    |
| 勤怠一覧         | /attendance/list               |
| 勤怠詳細         | /attendance/detail/{id}        |
| 申請一覧         | /stamp_correction_request/list |
| マイ勤怠レポート | /attendance/report             |

**管理者**

| 画面                               | パス                                                              |
| ---------------------------------- | ----------------------------------------------------------------- |
| ログイン                           | /admin/login                                                      |
| 勤怠一覧                           | /admin/attendance/list                                            |
| 勤怠詳細                           | /admin/attendance/{id}                                            |
| スタッフ一覧                       | /admin/staff/list                                                 |
| スタッフ別勤怠一覧（CSV 出力あり） | /admin/attendance/staff/{id}                                      |
| 申請一覧                           | /stamp_correction_request/list                                    |
| 修正申請承認                       | /stamp_correction_request/approve/{attendance_correct_request_id} |

**公開 API**

| メソッド    | パス                            | 認証                                 |
| ----------- | ------------------------------- | ------------------------------------ |
| GET         | /api/v1/attendance-records      | 不要                                 |
| GET         | /api/v1/attendance-records/{id} | 不要                                 |
| POST        | /api/v1/attendance-records      | Sanctum トークン                     |
| PUT / PATCH | /api/v1/attendance-records/{id} | Sanctum トークン（本人または管理者） |
| DELETE      | /api/v1/attendance-records/{id} | Sanctum トークン（本人または管理者） |

API のトークンは、`./vendor/bin/sail artisan tinker` を実行してから、次のコードを入力すると発行できます。

```php
\App\Models\User::where('email', 'user1@example.com')->first()->createToken('api')->plainTextToken;
```

## ログイン情報

「Laravel環境構築」の手順 3（`db:seed`）で、次のユーザーが作成されます。全員メール認証済みなので、すぐにログインできます。

| 種別           | メールアドレス    | パスワード | ログイン画面                 |
| -------------- | ----------------- | ---------- | ---------------------------- |
| 管理者ユーザー | user3@example.com | password   | http://localhost/admin/login |
| 一般ユーザー   | user1@example.com | password   | http://localhost/login       |
| 一般ユーザー   | user2@example.com | password   | http://localhost/login       |

- 一般ユーザーは `/login`、管理者ユーザーは `/admin/login` からログインしてください（逆の画面からはログインできません）。
- user1 では、マイ勤怠レポート（/attendance/report）で集計結果を確認できます。
- user2 には、申請一覧で確認できる修正申請が入っています。

## テスト

次のコマンドで、すべてのテストを実行できます。

```bash
sail artisan test
```

## 作成者

鈴木 幸成
