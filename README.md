# 　勤怠登録管理アプリ（模擬案件）

##　　環境構築
　gitをクローン　git clone git@github.com:mevius-lavita/test_kk.git
　フォルダに移動　cd test_kk
　.env.exampleから.envを作成。　cp src/.env.example src/.env
 環境変数を変更（以下の通り）
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=laravel_db
   DB_USERNAME=root
   DB_PASSWORD=root
 .envのmailhogの設定変更（以下の通り）
　　MAIL_MAILER=smtp
　　MAIL_HOST=mailhog
　　MAIL_PORT=1025
　　MAIL_ENCRYPTION=null
　　MAIL_FROM_ADDRESS=noreply@example.com
　テスト用の .env.testing ファイルの設定（必要に応じて）　cp src/.env.testing.example src/.env.testing 2>/dev/null || true
　docker起動　docker compose up -d　(OSによってはdocker-compose.ymlの修正が必要)
　コンテナ内に入る　docker compose exec php bash
　composerインストール  composer install

　アプリケーションキーを生成　php artisan key:generate
　マイグレーション　php artisan migrate
　ダミーデータをシーディング　php artisan db:seed
　テストコマンド　php artisan test --testsuite=Feature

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

## ログイン情報
　管理者アドレス：
   test@test.com
   パスワード：password
　一般スタッフアドレス：
   taro.y@coachtech.com
   issei.m@coachtech.com
   keikichi.y@coachtech.com
   tomomi.a@coachtech.com
   norio.n@coachtech.com
   reina.n@coachtech.com
   パスワード：password（一律）