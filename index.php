<?php 
$pageTitle = 'キャリトレ - キャリアコンサルタント実技練習';
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 text-center">
            <!-- メインタイトル -->
            <h1 class="display-5 fw-bold text-primary mb-4">
                <i class="fas fa-graduation-cap text-warning me-2"></i>
                キャリトレ
            </h1>
            
            <p class="lead mb-4">
                キャリアコンサルタント実技試験1ヶ月前の土日限定<br>
                午前9:00からの面接練習サービス<br>
                <span class="text-primary fw-bold">「実践経験」</span>で効率的に練習しましょう
            </p>

            <?php if (!$currentUser): ?>
                <!-- ロール選択 -->
                <div class="mb-5">
                    <h3 class="mb-4">どちらで利用しますか？</h3>
                    <div class="row g-3 justify-content-center">
                        <!-- 実技練習（受験者） -->
                        <div class="col-md-5">
                            <div class="card border-primary h-100">
                                <div class="card-body text-center p-4">
                                    <i class="fas fa-user-graduate text-primary mb-3" style="font-size: 3rem;"></i>
                                    <h5 class="card-title">実技（面談練習）</h5>
                                    <p class="text-muted small mb-3">
                                        キャリアコンサルタント試験の実技練習をしたい方
                                    </p>
                                    <!-- 登録ボタン -->
                                    <a href="register.php?type=candidate" class="btn btn-primary btn-lg w-100 mb-2">
                                        <i class="fas fa-user-plus me-2"></i>
                                        受験者で新規登録
                                    </a>
                                    <!-- ログインボタン -->
                                    <a href="login.php" class="btn btn-outline-primary w-100 mb-2">
                                        <i class="fas fa-sign-in-alt me-2"></i>
                                        ログイン
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <!-- キャリアコンサルタント -->
                        <div class="col-md-5">
                            <div class="card border-success h-100">
                                <div class="card-body text-center p-4">
                                    <i class="fas fa-user-tie text-success mb-3" style="font-size: 3rem;"></i>
                                    <h5 class="card-title">キャリアコンサルタント</h5>
                                    <p class="text-muted small mb-3">
                                        面談練習をサポートしてくださる講師の方
                                    </p>
                                    <!-- 登録ボタン -->
                                    <a href="register.php?type=consultant" class="btn btn-success btn-lg w-100 mb-2">
                                        <i class="fas fa-user-plus me-2"></i>
                                        講師で新規登録
                                    </a>
                                    <!-- ログインボタン -->
                                    <a href="login.php" class="btn btn-outline-success w-100 mb-2">
                                        <i class="fas fa-sign-in-alt me-2"></i>
                                        ログイン
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- デモログイン -->
                    <div class="alert alert-info mt-4">
                        <i class="fas fa-info-circle me-2"></i>
                        まずはデモアカウントで体験してみませんか？
                        <div class="mt-2">
                            <a href="demo_login.php?type=candidate" class="btn btn-outline-primary btn-sm me-2">
                                <i class="fas fa-user-graduate me-1"></i>受験者デモ
                            </a>
                            <a href="demo_login.php?type=consultant" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-user-tie me-1"></i>講師デモ
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- ログイン済みユーザー向け表示 -->
                <div class="mb-5">
                    <div class="alert alert-success">
                        <h5><i class="fas fa-check-circle me-2"></i>ログイン済み</h5>
                        <p class="mb-2">ようこそ、<?php echo htmlspecialchars($currentUser['name']); ?>さん 
                        (<?php echo $currentUser['user_type'] === 'candidate' ? '受験者' : 'キャリアコンサルタント'; ?>)</p>
                    </div>
                    
                    <a href="dashboard.php" class="btn btn-success btn-lg px-4 py-3 me-3">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        ダッシュボードへ
                    </a>
                    
                    <a href="logout.php" class="btn btn-outline-secondary">
                        <i class="fas fa-sign-out-alt me-2"></i>
                        ログアウト
                    </a>
                </div>
            <?php endif; ?>

            <!-- 特徴説明 -->
            <div class="row g-4 mb-5">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-clock text-primary mb-3" style="font-size: 2.5rem;"></i>
                            <h5>練習日限定</h5>
                            <p class="text-muted small">朝9時〜の集中練習</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-users text-success mb-3" style="font-size: 2.5rem;"></i>
                            <h5>マッチング</h5>
                            <p class="text-muted small">経験豊富なコンサルタント</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="fas fa-star text-warning mb-3" style="font-size: 2.5rem;"></i>
                            <h5>フィードバック</h5>
                            <p class="text-muted small">詳細な評価とアドバイス</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 利用フロー -->
            <div class="row justify-content-center mb-5">
                <div class="col-lg-10">
                    <h3 class="mb-4">利用の流れ</h3>
                    <div class="row g-3">
                        <div class="col-6 col-md-3 text-center">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                <span class="fw-bold">1</span>
                            </div>
                            <h6>登録</h6>
                            <small class="text-muted">メール認証</small>
                        </div>
                        <div class="col-6 col-md-3 text-center">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                <span class="fw-bold">2</span>
                            </div>
                            <h6>設定</h6>
                            <small class="text-muted">プロフィール</small>
                        </div>
                        <div class="col-6 col-md-3 text-center">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                <span class="fw-bold">3</span>
                            </div>
                            <h6>予約</h6>
                            <small class="text-muted">日時選択</small>
                        </div>
                        <div class="col-6 col-md-3 text-center">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                <span class="fw-bold">4</span>
                            </div>
                            <h6>練習</h6>
                            <small class="text-muted">オンライン実技</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>