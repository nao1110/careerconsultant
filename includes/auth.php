<?php
require_once 'database.php';

class Auth {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function register($name, $email, $password, $user_type) {
        // メールアドレスの重複チェック
        $existing = $this->db->fetchOne(
            "SELECT id FROM users WHERE email = ?", 
            [$email]
        );

        if ($existing) {
            return ['success' => false, 'message' => 'このメールアドレスは既に登録されています。'];
        }

        // パスワードのハッシュ化
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // ユーザー作成
        $userId = $this->db->insert('users', [
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'user_type' => $user_type,
            'created_at' => date('Y-m-d H:i:s'),
            'is_active' => 1
        ]);

        if ($userId) {
            return ['success' => true, 'message' => '登録が完了しました。', 'user_id' => $userId];
        } else {
            return ['success' => false, 'message' => '登録に失敗しました。'];
        }
    }

    public function login($email, $password) {
        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE email = ? AND is_active = 1", 
            [$email]
        );

        if ($user && password_verify($password, $user['password'])) {
            // セッションにユーザー情報を保存
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['logged_in'] = true;

            return ['success' => true, 'message' => 'ログインしました。', 'user' => $user];
        } else {
            return ['success' => false, 'message' => 'メールアドレスまたはパスワードが正しくありません。'];
        }
    }

    public function logout() {
        session_unset();
        session_destroy();
        return ['success' => true, 'message' => 'ログアウトしました。'];
    }

    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'user_type' => $_SESSION['user_type']
            ];
        }
        return null;
    }

    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    public function requireUserType($requiredType) {
        $this->requireAuth();
        if ($_SESSION['user_type'] !== $requiredType) {
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>