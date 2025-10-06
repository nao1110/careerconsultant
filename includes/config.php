<?php
// データベース設定
define('DB_HOST', 'localhost');
define('DB_NAME', 'career_consultant');
define('DB_USER', 'root');
define('DB_PASS', '');

// アプリケーション設定
define('APP_NAME', 'キャリトレ');
define('APP_URL', 'http://localhost/gs_code/careerconsultant/career-consultant-simple');

// セッション設定
ini_set('session.cookie_lifetime', 86400); // 24時間
session_start();

// エラー表示（開発用）
error_reporting(E_ALL);
ini_set('display_errors', 1);

// タイムゾーン設定
date_default_timezone_set('Asia/Tokyo');
?>