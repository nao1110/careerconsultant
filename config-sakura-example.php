<?php
// さくらインターネット用 データベース設定
// 本番環境ではこちらの設定に変更してください

// データベース設定（さくらインターネット用）
define('DB_HOST', 'mysql000.db.sakura.ne.jp'); // あなたのMySQLサーバー名に変更
define('DB_NAME', 'your-database-name');        // あなたのデータベース名に変更
define('DB_USER', 'your-db-username');          // あなたのDBユーザー名に変更
define('DB_PASS', 'your-db-password');          // あなたのDBパスワードに変更

// アプリケーション設定
define('APP_NAME', 'キャリトレ');
define('APP_URL', 'https://your-domain.sakura.ne.jp'); // あなたのドメインに変更

// セッション設定
ini_set('session.cookie_lifetime', 86400); // 24時間
session_start();

// 本番環境用エラー設定（エラーを非表示）
error_reporting(0);
ini_set('display_errors', 0);

// ログファイルの設定（オプション）
ini_set('log_errors', 1);
ini_set('error_log', '/home/your-account/www/error.log'); // パスを調整

// タイムゾーン設定
date_default_timezone_set('Asia/Tokyo');

/*
設定変更手順：
1. 上記の設定をあなたの環境に合わせて変更
2. このファイルを config.php にリネーム
3. 元の config.php と入れ替える

さくらインターネットでの確認事項：
- コントロールパネルでデータベース情報を確認
- FTPアカウント情報を確認
- ドメイン設定を確認
*/
?>