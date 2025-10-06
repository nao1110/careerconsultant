# Career Consultant System / キャリアコンサルタントシステム

面談予約とフィードバック管理を行うキャリアコンサルタント向けMVPシステムです。

## 🚀 主要機能

### 👨‍🎓 受験者機能
- **面談予約**: 土日の時間枠（9:00-9:45）で予約可能
- **予約状況確認**: 承認待ち・確定・完了状況の管理
- **フィードバック確認**: 受けた評価とレポートの閲覧

### 👩‍🏫 キャリアコンサルタント機能
- **予約管理**: 面談リクエストの承認・拒否
- **会議URL設定**: Google Meet、Zoom、Teams対応
- **フィードバック作成**: 5段階評価システムでの詳細評価
- **指導履歴管理**: 完了した面談の履歴と評価確認

## 🛠️ 技術仕様

- **言語**: PHP 8.2.4
- **データベース**: MySQL (PDO接続)
- **フロントエンド**: Bootstrap 5 + Font Awesome
- **認証**: セッションベース認証
- **開発環境**: XAMPP

## さくらインターネット デプロイ手順

### 1. 事前準備
- さくらインターネットのレンタルサーバー契約
- FileZilla のインストール
- データベース作成権限の確認

### 2. データベース設定

#### 2-1. phpMyAdmin にログイン
1. さくらインターネットのコントロールパネルにログイン
2. 「データベース」→「phpMyAdmin」を開く

#### 2-2. データベース作成
1. 新しいデータベースを作成
2. `database.sql` の内容をすべて実行
   - テーブル作成
   - サンプルデータ挿入
   - デモユーザー作成

#### 2-3. データベース接続情報の確認
- ホスト名（通常は `mysql[番号].db.sakura.ne.jp`）
- データベース名
- ユーザー名
- パスワード

### 3. ファイル設定

#### 3-1. 設定ファイル編集
`includes/config.php` を編集：
```php
// さくらインターネットの情報に変更
define('DB_HOST', 'mysql[番号].db.sakura.ne.jp');
define('DB_NAME', 'あなたのDB名');
define('DB_USER', 'あなたのDBユーザー名');
define('DB_PASS', 'あなたのDBパスワード');

// 本番URLに変更
define('APP_URL', 'https://あなたのドメイン.sakura.ne.jp');

// エラー表示を無効化（本番環境）
error_reporting(0);
ini_set('display_errors', 0);
```

### 4. ファイルアップロード

#### 4-1. FileZilla 設定
1. FileZilla を起動
2. 接続情報を入力：
   - ホスト: `あなたのサーバー名.sakura.ne.jp`
   - ユーザ名: さくらIDまたはFTPアカウント
   - パスワード: さくらパスワード
   - ポート: 21

#### 4-2. ファイルアップロード
1. ローカル側：プロジェクトフォルダを選択
2. リモート側：`/home/アカウント名/www/` を開く
3. 以下のファイル・フォルダをアップロード：
   ```
   career-consultant-simple/
   ├── index.php
   ├── login.php
   ├── register.php
   ├── dashboard.php
   ├── logout.php
   ├── demo_login.php
   ├── includes/
   │   ├── config.php
   │   ├── database.php
   │   ├── auth.php
   │   ├── header.php
   │   └── footer.php
   └── assets/
       ├── css/
       │   └── style.css
       └── js/
           └── main.js
   ```

### 5. 動作確認

#### 5-1. 基本動作
1. `https://あなたのドメイン.sakura.ne.jp` にアクセス
2. トップページが表示されることを確認

#### 5-2. デモログイン確認
1. 「受験者デモ」ボタンをクリック
2. ダッシュボードが表示されることを確認
3. ログアウト後、「講師デモ」でも同様に確認

#### 5-3. 新規登録確認
1. 「受験者で新規登録」をクリック
2. フォームに入力してアカウント作成
3. 自動ログインされることを確認

### 6. トラブルシューティング

#### よくあるエラーと解決方法

**エラー: データベース接続エラー**
- 解決: `config.php` の DB 設定を確認
- さくらインターネットの DB 接続情報を再確認

**エラー: 500 Internal Server Error**
- 解決: エラーログを確認（コントロールパネル → ログファイル）
- ファイルの権限設定を確認（通常は 644）

**エラー: セッションが働かない**
- 解決: セッションファイルの保存先を確認
- 一時的に `session_save_path()` を設定

### 7. セキュリティ設定（推奨）

#### 7-1. .htaccess 作成
```apache
# セキュリティヘッダー
<IfModule mod_headers.c>
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"
    Header always set X-Content-Type-Options "nosniff"
</IfModule>

# includes フォルダへの直接アクセス禁止
<Files "config.php">
    Order Allow,Deny
    Deny from all
</Files>

<Files "database.php">
    Order Allow,Deny
    Deny from all
</Files>

<Files "auth.php">
    Order Allow,Deny
    Deny from all
</Files>
```

### 8. デモアカウント情報

#### 受験者デモ
- メール: demo-candidate@example.com
- パスワード: demo1234

#### 講師デモ  
- メール: demo-consultant@example.com
- パスワード: demo1234

## 今後の追加予定機能

1. 予約機能の詳細実装
2. ペルソナ管理機能
3. フィードバック機能
4. 会議URL管理機能
5. メール通知機能

## サポート

質問や不具合があれば、開発者にお問い合わせください。