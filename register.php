<?php 
require_once 'includes/auth.php';

$auth = new Auth();

// 既にログイン済みの場合はダッシュボードにリダイレクト
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$userType = $_GET['type'] ?? 'candidate';
if (!in_array($userType, ['candidate', 'consultant'])) {
    $userType = 'candidate';
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $userType = $_POST['user_type'] ?? 'candidate';
    
    // バリデーション
    if (empty($name) || empty($email) || empty($password)) {
        $error = '全ての必須項目を入力してください。';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = '有効なメールアドレスを入力してください。';
    } elseif (strlen($password) < 8) {
        $error = 'パスワードは8文字以上で入力してください。';
    } elseif ($password !== $passwordConfirm) {
        $error = 'パスワードが確認用と一致しません。';
    } else {
        $result = $auth->register($name, $email, $password, $userType);
        if ($result['success']) {
            // 自動ログイン
            $loginResult = $auth->login($email, $password);
            if ($loginResult['success']) {
                $_SESSION['success_message'] = $result['message'];
                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = $result['message'];
        }
    }
}

$pageTitle = '新規登録 - キャリトレ';
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header text-center">
                    <h4>
                        <i class="fas fa-user-plus me-2"></i>
                        新規登録
                        <?php if($userType === 'candidate'): ?>
                            <span class="badge bg-primary ms-2">受験者</span>
                        <?php else: ?>
                            <span class="badge bg-success ms-2">キャリアコンサルタント</span>
                        <?php endif; ?>
                    </h4>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <input type="hidden" name="user_type" value="<?php echo htmlspecialchars($userType); ?>">
                        
                        <!-- お名前 -->
                        <div class="mb-3">
                            <label for="name" class="form-label">お名前 <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control" 
                                   id="name" 
                                   name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                   required 
                                   autofocus>
                        </div>

                        <!-- メールアドレス -->
                        <div class="mb-3">
                            <label for="email" class="form-label">メールアドレス <span class="text-danger">*</span></label>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                                   required>
                        </div>

                        <!-- パスワード -->
                        <div class="mb-3">
                            <label for="password" class="form-label">パスワード <span class="text-danger">*</span></label>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   required>
                            <div class="form-text">8文字以上で入力してください</div>
                        </div>

                        <!-- パスワード確認 -->
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label">パスワード確認 <span class="text-danger">*</span></label>
                            <input type="password" 
                                   class="form-control" 
                                   id="password_confirm" 
                                   name="password_confirm" 
                                   required>
                        </div>

                        <!-- 登録ボタン -->
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-<?php echo $userType === 'candidate' ? 'primary' : 'success'; ?> btn-lg">
                                <i class="fas fa-user-plus me-2"></i>
                                <?php if($userType === 'candidate'): ?>
                                    受験者として登録
                                <?php else: ?>
                                    キャリアコンサルタントとして登録
                                <?php endif; ?>
                            </button>
                        </div>

                        <!-- ログインリンク -->
                        <div class="text-center">
                            <p class="mb-0">
                                すでにアカウントをお持ちの方は
                                <a href="login.php" class="text-decoration-none">ログイン</a>
                            </p>
                        </div>

                        <hr class="my-4">

                        <!-- ユーザータイプ変更 -->
                        <div class="text-center">
                            <p class="text-muted mb-2">別のユーザータイプで登録</p>
                            <?php if($userType === 'candidate'): ?>
                                <a href="register.php?type=consultant" class="btn btn-outline-success">
                                    <i class="fas fa-user-tie me-1"></i>
                                    キャリアコンサルタントとして登録
                                </a>
                            <?php else: ?>
                                <a href="register.php?type=candidate" class="btn btn-outline-primary">
                                    <i class="fas fa-user-graduate me-1"></i>
                                    受験者として登録
                                </a>
                            <?php endif; ?>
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

<!-- ユーザータイプの説明 -->
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="alert alert-info">
                <h6><i class="fas fa-info-circle me-2"></i>ユーザータイプについて</h6>
                <div class="row">
                    <div class="col-md-6">
                        <strong>受験者：</strong>
                        <ul class="mb-0">
                            <li>キャリアコンサルタント試験の実技練習をしたい方</li>
                            <li>面談練習の予約ができます</li>
                            <li>フィードバックを受け取れます</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <strong>キャリアコンサルタント：</strong>
                        <ul class="mb-0">
                            <li>キャリアコンサルタント資格をお持ちの方</li>
                            <li>面談練習をサポートします</li>
                            <li>フィードバックを提供します</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>