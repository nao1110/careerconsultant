<?php 
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireAuth();

$currentUser = $auth->getCurrentUser();
$pageTitle = '面談予約 - キャリトレ';
include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-alt me-2"></i>面談予約</h2>
            </div>
        </div>
    </div>

    <!-- 簡単なテスト表示 -->
    <div class="row">
        <div class="col-12">
            <div class="alert alert-info">
                <h4>面談予約システム（MVP版）</h4>
                <p>現在システムを簡略化中です。しばらくお待ちください。</p>
                <p>ユーザー: <?php echo htmlspecialchars($currentUser['name']); ?></p>
                <p>タイプ: <?php echo $currentUser['user_type'] === 'candidate' ? '受験者' : 'キャリアコンサルタント'; ?></p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>