# 　勤怠登録管理アプリ（模擬案件）

##　　環境構築
　docker起動　docker compose up -d　(OSによってはdocker-compose.ymlの修正が必要)
　コンテナ内に入る　docker compose exec php bash
　composerインストール  composer install
 .env.exampleから.envを作成。環境変数を変更
　アプリケーションキーを生成　php artisan key:generate
　マイグレーション　php artisan migrate
　ダミーデータをシーディング　php artisan db:seed

## 使用技術
　バックエンド: PHP8.1 / Laravel 8
　データベース: MySQL 8
　メール確認: MailHog
　テスト: PHPUnit 9

## ER図
　[ER図.drawio](ER図.drawio)

## URL
　会員登録画面　http://localhost/register
　ログイン画面　http://localhost/login
　管理者ログイン画面　http://localhost/admin/login
　phpMyAdmin　http://localhost:8080/