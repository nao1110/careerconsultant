<?php 
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireAuth();

$currentUser = $auth->getCurrentUser();

// 受験生はペルソナページにアクセスできません
if ($currentUser['user_type'] === 'candidate') {
    $_SESSION['error_message'] = 'ペルソナページは講師専用です。';
    header('Location: dashboard.php');
    exit;
}

$db = Database::getInstance();

$action = $_GET['action'] ?? 'index';
$personaId = $_GET['id'                            <div class="text-center">
                                <a href="personas.php?id=<?php echo $persona['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye me-1"></i>詳細を見る
                                </a>
                            </div>/ ペルソナ詳細表示
$selectedPersona = null;
if ($personaId) {
    $selectedPersona = $db->fetchOne(
        "SELECT * FROM personas WHERE id = ? AND is_active = 1", 
        [$personaId]
    );
}

// ペルソナ一覧取得
$personas = $db->fetchAll(
    "SELECT * FROM personas WHERE is_active = 1 ORDER BY name"
);

$pageTitle = 'ペルソナ一覧 - キャリトレ';
include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>
                    <i class="fas fa-user-friends me-2"></i>
                    練習用ペルソナ
                </h2>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>ダッシュボードに戻る
                </a>
            </div>
        </div>
    </div>

    <?php if ($selectedPersona): ?>
        <!-- ペルソナ詳細表示 -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($selectedPersona['name']); ?>さんのプロフィール
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6><i class="fas fa-info-circle text-primary me-2"></i>基本情報</h6>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td class="text-muted">年齢：</td>
                                        <td><?php echo $selectedPersona['age']; ?>歳</td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">性別：</td>
                                        <td>
                                            <?php 
                                            $genderMap = ['male' => '男性', 'female' => '女性', 'other' => 'その他'];
                                            echo $genderMap[$selectedPersona['gender']] ?? '-';
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">職業：</td>
                                        <td><?php echo htmlspecialchars($selectedPersona['occupation']); ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-user-circle text-success me-2"></i>性格・特徴</h6>
                                <p class="small">
                                    <?php echo nl2br(htmlspecialchars($selectedPersona['personality'])); ?>
                                </p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h6><i class="fas fa-history text-info me-2"></i>経歴・背景</h6>
                            <p><?php echo nl2br(htmlspecialchars($selectedPersona['background'])); ?></p>
                        </div>

                        <div class="mb-3">
                            <h6><i class="fas fa-exclamation-triangle text-warning me-2"></i>悩み・課題</h6>
                            <p><?php echo nl2br(htmlspecialchars($selectedPersona['concerns'])); ?></p>
                        </div>

                        <div class="mb-3">
                            <h6><i class="fas fa-bullseye text-success me-2"></i>目標・希望</h6>
                            <p><?php echo nl2br(htmlspecialchars($selectedPersona['goals'])); ?></p>
                        </div>

                        <div class="alert alert-info">
                            <h6><i class="fas fa-lightbulb me-2"></i>面談のポイント</h6>
                            <ul class="mb-0 small">
                                <li>まずは<strong>ラポール形成</strong>を心がけましょう</li>
                                <li>相談者の<strong>感情</strong>に注意を払いましょう</li>
                                <li><strong>オープンクエスチョン</strong>を効果的に使いましょう</li>
                                <li>最後に<strong>具体的な次のステップ</strong>を一緒に考えましょう</li>
                            </ul>
                        </div>

                        <div class="text-center">
                            <a href="personas.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>ペルソナ一覧に戻る
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <!-- 面談練習のヒント -->
                <div class="card">
                    <div class="card-header">
                        <h6><i class="fas fa-graduation-cap me-2"></i>練習のヒント</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6 class="small"><i class="fas fa-comments text-primary me-1"></i>導入・ラポール形成</h6>
                            <ul class="small mb-2">
                                <li>相談者の気持ちを受け止める</li>
                                <li>安心できる雰囲気作り</li>
                            </ul>
                        </div>
                        <div class="mb-3">
                            <h6 class="small"><i class="fas fa-search text-info me-1"></i>問題の把握</h6>
                            <ul class="small mb-2">
                                <li>具体的な状況を聞く</li>
                                <li>感情面にも配慮</li>
                            </ul>
                        </div>
                        <div class="mb-3">
                            <h6 class="small"><i class="fas fa-lightbulb text-warning me-1"></i>目標設定</h6>
                            <ul class="small mb-2">
                                <li>実現可能な目標</li>
                                <li>具体的な行動計画</li>
                            </ul>
                        </div>
                        <div class="mb-0">
                            <h6 class="small"><i class="fas fa-handshake text-success me-1"></i>終結</h6>
                            <ul class="small mb-0">
                                <li>面談内容のまとめ</li>
                                <li>次回までの宿題</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- ペルソナ一覧表示 -->
        <div class="row">
            <div class="col-12 mb-3">
                <div class="alert alert-info">
                    <h6><i class="fas fa-info-circle me-2"></i>ペルソナとは？</h6>
                    <p class="mb-0">
                        実技試験で想定される典型的な相談者のプロフィールです。
                        事前にペルソナを選んで練習することで、より実践的な面談練習ができます。
                    </p>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($personas as $persona): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                     style="width: 50px; height: 50px;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div>
                                    <h5 class="card-title mb-1">
                                        <?php echo htmlspecialchars($persona['name']); ?>さん
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        <?php echo $persona['age']; ?>歳・<?php echo htmlspecialchars($persona['occupation']); ?>
                                    </p>
                                </div>
                            </div>

                            <div class="mb-3">
                                <h6 class="small text-muted mb-2">
                                    <i class="fas fa-exclamation-triangle me-1"></i>主な悩み
                                </h6>
                                <p class="small">
                                    <?php 
                                    $concerns = htmlspecialchars($persona['concerns']);
                                    echo mb_strlen($concerns) > 80 ? mb_substr($concerns, 0, 80) . '...' : $concerns;
                                    ?>
                                </p>
                            </div>

                            <div class="mb-3">
                                <h6 class="small text-muted mb-2">
                                    <i class="fas fa-bullseye me-1"></i>目標
                                </h6>
                                <p class="small">
                                    <?php 
                                    $goals = htmlspecialchars($persona['goals']);
                                    echo mb_strlen($goals) > 60 ? mb_substr($goals, 0, 60) . '...' : $goals;
                                    ?>
                                </p>
                            </div>

                            <div class="d-flex gap-2 mt-auto">
                                <a href="personas.php?id=<?php echo $persona['id']; ?>" 
                                   class="btn btn-outline-primary btn-sm flex-fill">
                                    <i class="fas fa-eye me-1"></i>詳細を見る
                                </a>
                                <a href="appointments.php?action=create&persona=<?php echo $persona['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-calendar-plus me-1"></i>予約
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($personas)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-user-friends text-muted" style="font-size: 4rem;"></i>
                        <h4 class="mt-3 text-muted">ペルソナが登録されていません</h4>
                        <p class="text-muted">管理者にお問い合わせください。</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>