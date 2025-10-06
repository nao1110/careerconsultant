<?php 
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireAuth();

$currentUser = $auth->getCurrentUser();
$pageTitle = 'ダッシュボード - キャリトレ';

// データベース接続
$db = Database::getInstance();

if ($currentUser['user_type'] === 'candidate') {
    // 受験者の予約取得
    $recentAppointments = $db->fetchAll(
        "SELECT a.*, u.name as consultant_name 
         FROM appointments a 
         LEFT JOIN users u ON a.consultant_id = u.id 
         WHERE a.candidate_id = ? 
         ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 5",
        [$currentUser['id']]
    );
    
    // 最新のフィードバック取得
    $recentFeedbacks = $db->fetchAll(
        "SELECT f.*, a.appointment_date, a.appointment_time, u.name as consultant_name
         FROM feedback f 
         JOIN appointments a ON f.appointment_id = a.id 
         JOIN users u ON f.consultant_id = u.id 
         WHERE f.candidate_id = ? 
         ORDER BY f.created_at DESC LIMIT 3",
        [$currentUser['id']]
    );
} else {
    // 講師の予約リクエスト取得（承認待ち優先）
    $pendingAppointments = $db->fetchAll(
        "SELECT a.*, u.name as candidate_name 
         FROM appointments a 
         JOIN users u ON a.candidate_id = u.id 
         WHERE (a.consultant_id = ? OR (a.consultant_id IS NULL AND a.status = 'pending'))
         ORDER BY 
            CASE WHEN a.status = 'pending' THEN 1 
                 WHEN a.status = 'confirmed' THEN 2 
                 ELSE 3 END,
            a.appointment_date ASC, a.appointment_time ASC
         LIMIT 5",
        [$currentUser['id']]
    );

    // フィードバック作成待ちの予約
    $feedbackPendingAppointments = $db->fetchAll(
        "SELECT a.*, u.name as candidate_name
         FROM appointments a 
         JOIN users u ON a.candidate_id = u.id 
         LEFT JOIN feedback f ON a.id = f.appointment_id 
         WHERE a.consultant_id = ? AND a.status IN ('confirmed', 'completed') AND f.id IS NULL
         ORDER BY a.appointment_date DESC LIMIT 5",
        [$currentUser['id']]
    );
    
    // 完了した指導履歴
    $completedAppointments = $db->fetchAll(
        "SELECT a.*, u.name as candidate_name, f.id as feedback_id, f.overall_score
         FROM appointments a 
         JOIN users u ON a.candidate_id = u.id 
         LEFT JOIN feedback f ON a.id = f.appointment_id 
         WHERE a.consultant_id = ? AND a.status = 'completed'
         ORDER BY a.appointment_date DESC LIMIT 6",
        [$currentUser['id']]
    );
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <!-- ユーザー情報ヘッダー -->
    <div class="row">
        <div class="col-12">
            <div class="bg-<?php echo $currentUser['user_type'] === 'candidate' ? 'primary' : 'success'; ?> text-white rounded p-4 mb-4">
                <h2>
                    <i class="fas fa-<?php echo $currentUser['user_type'] === 'candidate' ? 'user-graduate' : 'user-tie'; ?> me-2"></i>
                    <?php echo htmlspecialchars($currentUser['name']); ?>さんのダッシュボード
                </h2>
                <p class="mb-0">
                    <?php echo $currentUser['user_type'] === 'candidate' ? '受験者' : 'キャリアコンサルタント'; ?>として登録されています
                </p>
            </div>
        </div>
    </div>

    <?php if ($currentUser['user_type'] === 'candidate'): ?>
        <!-- 受験者用ダッシュボード - 3つの機能 -->
        <div class="row g-4">
            <!-- 1. 予約システム -->
            <div class="col-lg-4">
                <div class="card border-primary h-100">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>面談予約</h5>
                    </div>
                    <div class="card-body text-center">
                        <i class="fas fa-video fa-3x text-primary mb-3"></i>
                        <h6>キャリアコンサルタント面接練習</h6>
                        <p class="text-muted small">
                            土日朝9:00開始<br>
                            45分間のマンツーマン指導
                        </p>
                        <a href="appointments.php" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-plus me-2"></i>新しい予約
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. 予約確認 -->
            <div class="col-lg-4">
                <div class="card border-success h-100">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>予約確認</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentAppointments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-2x text-muted mb-3"></i>
                                <p class="text-muted small">予約がありません</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentAppointments as $appointment): ?>
                                <div class="border-start border-3 border-success ps-3 mb-3">
                                    <h6 class="mb-1">
                                        <?php echo date('n/j', strtotime($appointment['appointment_date'])); ?> 
                                        <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                                    </h6>
                                    <small class="text-muted d-block">
                                        講師: <?php echo $appointment['consultant_name'] ?: '未確定'; ?>
                                    </small>
                                    <div class="mt-2">
                                        <span class="badge bg-<?php echo $appointment['status'] === 'confirmed' ? 'success' : ($appointment['status'] === 'pending' ? 'warning' : 'secondary'); ?>">
                                            <?php 
                                            $statusText = ['pending' => '承認待ち', 'confirmed' => '確定', 'completed' => '完了'];
                                            echo $statusText[$appointment['status']] ?? $appointment['status'];
                                            ?>
                                        </span>
                                        <?php if ($appointment['meeting_url'] && in_array($appointment['status'], ['confirmed', 'completed'])): ?>
                                            <a href="<?php echo htmlspecialchars($appointment['meeting_url']); ?>" 
                                               target="_blank" class="btn btn-sm btn-success ms-2">
                                                <i class="fas fa-video me-1"></i>参加
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="appointments.php" class="btn btn-outline-success">
                                    <i class="fas fa-list me-1"></i>全ての予約を見る
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 3. レポート確認 -->
            <div class="col-lg-4">
                <div class="card border-info h-100">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>レポート確認</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentFeedbacks)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clipboard-list fa-2x text-muted mb-3"></i>
                                <p class="text-muted small">まだレポートがありません</p>
                                <small class="text-muted">面談完了後にレポートが届きます</small>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentFeedbacks as $feedback): ?>
                                <div class="border-start border-3 border-info ps-3 mb-3">
                                    <h6 class="mb-1">
                                        <?php echo date('n/j', strtotime($feedback['appointment_date'])); ?> の面談
                                    </h6>
                                    <small class="text-muted d-block">
                                        講師: <?php echo htmlspecialchars($feedback['consultant_name']); ?>
                                    </small>
                                    <div class="mt-2">
                                        <span class="badge bg-warning">
                                            <i class="fas fa-star me-1"></i>
                                            評価 <?php echo $feedback['overall_score']; ?>/5
                                        </span>
                                    </div>
                                    <?php if ($feedback['strengths']): ?>
                                        <small class="text-success d-block mt-1">
                                            <i class="fas fa-thumbs-up me-1"></i>
                                            <?php echo mb_substr(htmlspecialchars($feedback['strengths']), 0, 50); ?>...
                                        </small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="feedback.php" class="btn btn-outline-info">
                                    <i class="fas fa-eye me-1"></i>全てのレポートを見る
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- キャリアコンサルタント用ダッシュボード - 3つの機能 -->
        <div class="row g-4">
            <!-- 1. 予約管理 -->
            <div class="col-lg-4">
                <div class="card border-primary h-100">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>予約管理</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pendingAppointments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                                <p class="text-muted small">新しい予約リクエストはありません</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pendingAppointments as $appointment): ?>
                                <div class="border-start border-3 border-<?php echo $appointment['status'] === 'pending' ? 'warning' : 'success'; ?> ps-3 mb-3">
                                    <h6 class="mb-1">
                                        <?php echo date('n/j', strtotime($appointment['appointment_date'])); ?> 
                                        <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                                    </h6>
                                    <small class="text-muted d-block">
                                        受験者: <?php echo htmlspecialchars($appointment['candidate_name']); ?>
                                    </small>
                                    <div class="mt-2">
                                        <span class="badge bg-<?php echo $appointment['status'] === 'confirmed' ? 'success' : ($appointment['status'] === 'pending' ? 'warning' : 'secondary'); ?>">
                                            <?php 
                                            $statusText = ['pending' => '承認待ち', 'confirmed' => '確定', 'completed' => '完了'];
                                            echo $statusText[$appointment['status']] ?? $appointment['status'];
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="appointments.php" class="btn btn-outline-primary">
                                    <i class="fas fa-cogs me-1"></i>予約管理画面
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 2. フィードバック作成 -->
            <div class="col-lg-4">
                <div class="card border-warning h-100">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-edit me-2"></i>フィードバック作成</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($feedbackPendingAppointments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-clipboard-check fa-2x text-muted mb-3"></i>
                                <p class="text-muted small">フィードバック作成待ちの面談はありません</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($feedbackPendingAppointments as $appointment): ?>
                                <div class="border-start border-3 border-warning ps-3 mb-3">
                                    <h6 class="mb-1">
                                        <?php echo date('n/j', strtotime($appointment['appointment_date'])); ?> の面談
                                    </h6>
                                    <small class="text-muted d-block">
                                        受験者: <?php echo htmlspecialchars($appointment['candidate_name']); ?>
                                    </small>
                                    <div class="mt-2">
                                        <a href="feedback.php?action=create&appointment=<?php echo $appointment['id']; ?>" 
                                           class="btn btn-sm btn-warning">
                                            <i class="fas fa-star me-1"></i>評価入力
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="feedback.php" class="btn btn-outline-warning">
                                    <i class="fas fa-list me-1"></i>フィードバック管理
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 3. 指導履歴 -->
            <div class="col-lg-4">
                <div class="card border-success h-100">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>指導履歴</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($completedAppointments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-graduation-cap fa-2x text-muted mb-3"></i>
                                <p class="text-muted small">完了した指導履歴はありません</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($completedAppointments as $appointment): ?>
                                <div class="border-start border-3 border-success ps-3 mb-3">
                                    <h6 class="mb-1">
                                        <?php echo date('n/j', strtotime($appointment['appointment_date'])); ?> の指導
                                    </h6>
                                    <small class="text-muted d-block">
                                        受験者: <?php echo htmlspecialchars($appointment['candidate_name']); ?>
                                    </small>
                                    <div class="mt-2">
                                        <?php if ($appointment['feedback_id']): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-star me-1"></i>評価: <?php echo $appointment['overall_score']; ?>/5
                                            </span>
                                            <a href="feedback.php?action=show&id=<?php echo $appointment['feedback_id']; ?>" 
                                               class="btn btn-sm btn-outline-success ms-2">
                                                <i class="fas fa-eye me-1"></i>確認
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">評価未完了</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="feedback.php" class="btn btn-outline-success">
                                    <i class="fas fa-clipboard-list me-1"></i>全ての履歴
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>