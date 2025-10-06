<?php 
require_once 'includes/auth.php';

$auth = new Auth();

// 既にログイン済みの場合はダッシュボードにリダイレクト
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'メールアドレスとパスワードを入力してください。';
    } else {
        $result = $auth->login($email, $password);
        if ($result['success']) {
            $_SESSION['success_message'] = $result['message'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = 'ログイン - キャリトレ';
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header text-center">
                    <h4><i class="fas fa-sign-in-alt me-2"></i>ログイン</h4>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <!-- メールアドレス -->
                        <div class="mb-3">
                            <label for="email" class="form-label">メールアドレス</label>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                   required 
                                   autofocus>
                        </div>

                        <!-- パスワード -->
                        <div class="mb-3">
                            <label for="password" class="form-label">パスワード</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   required>
                        </div>

                        <!-- ログインボタン -->
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                ログイン
                            </button>
                        </div>

                        <!-- 新規登録リンク -->
                        <div class="text-center">
                            <p class="mb-2">まだアカウントをお持ちでない方</p>
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="register.php?type=candidate" class="btn btn-outline-primary w-100">
                                        受験者で登録
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="register.php?type=consultant" class="btn btn-outline-success w-100">
                                        講師で登録
                                    </a>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <!-- デモログイン -->
                        <div class="text-center">
                            <p class="text-muted mb-2">デモアカウントで体験</p>
                            <div class="row g-2">
                                <div class="col-6">
                                    <a href="demo_login.php?type=candidate" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-user-graduate me-1"></i>
                                        受験者デモ
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="demo_login.php?type=consultant" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-user-tie me-1"></i>
                                        講師デモ
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- トップページへ戻る -->
            <div class="text-center mt-3">
                <a href="index.php" class="text-decoration-none">
                    <i class="fas fa-home me-1"></i>
                    トップページへ戻る
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>