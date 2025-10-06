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
    // 講師の予約リクエスト取得
    $pendingAppointments = $db->fetchAll(
        "SELECT a.*, u.name as candidate_name 
         FROM appointments a 
         JOIN users u ON a.candidate_id = u.id 
         WHERE (a.consultant_id = ? OR (a.consultant_id IS NULL AND a.status = 'pending'))
         ORDER BY a.appointment_date ASC, a.appointment_time ASC",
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
                                <a href="appointments.php?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>新しい予約を取る
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>日時</th>
                                            <th>講師</th>
                                            <th>ステータス</th>
                                            <th>会議URL</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentAppointments as $appointment): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo date('n/j', strtotime($appointment['appointment_date'])); ?></strong>
                                                    <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                                                </td>
                                                <td>
                                                    <?php echo $appointment['consultant_name'] ? htmlspecialchars($appointment['consultant_name']) : '未確定'; ?>
                                                </td>
                                                <td>
                                                    <span class="badge status-<?php echo $appointment['status']; ?>">
                                                        <?php 
                                                        $statusText = [
                                                            'pending' => '承認待ち',
                                                            'confirmed' => '確定',
                                                            'completed' => '完了',
                                                            'cancelled' => 'キャンセル'
                                                        ];
                                                        echo $statusText[$appointment['status']];
                                                        ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($appointment['meeting_url'] && in_array($appointment['status'], ['confirmed', 'completed'])): ?>
                                                        <a href="<?php echo htmlspecialchars($appointment['meeting_url']); ?>" 
                                                           target="_blank" class="btn btn-sm btn-success"
                                                           title="講師が設定した会議URL: <?php echo htmlspecialchars($appointment['meeting_url']); ?>">
                                                            <i class="fas fa-video me-1"></i>面談に参加
                                                        </a>
                                                        <br>
                                                        <small class="text-muted">講師設定URL</small>
                                                    <?php elseif ($appointment['status'] === 'pending'): ?>
                                                        <span class="text-warning">
                                                            <i class="fas fa-clock me-1"></i>承認待ち
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-3">
                                <a href="appointments.php" class="btn btn-outline-primary">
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
                        <?php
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
                        ?>
                        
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
                                            評価 <?php echo $feedback['overall_rating']; ?>/5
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

                        <div class="modal-content">
                            <div class="modal-header bg-success text-white">
                                <h5 class="modal-title">
                                    <i class="fas fa-star me-2"></i>
                                    フィードバック詳細 - <?php echo date('Y年n月j日', strtotime($feedback['appointment_date'])); ?>
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <!-- 基本情報 -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <h6 class="text-muted">面談情報</h6>
                                        <p><strong>日時:</strong> <?php echo date('Y年n月j日 H:i', strtotime($feedback['appointment_date'] . ' ' . $feedback['appointment_time'])); ?>-<?php echo date('H:i', strtotime($feedback['appointment_time'] . ' +45 minutes')); ?></p>
                                        <p><strong>講師:</strong> <?php echo htmlspecialchars($feedback['consultant_name']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="text-muted">総合評価</h6>
                                        <div class="d-flex align-items-center">
                                            <span class="fs-3 me-2 text-success"><?php echo $feedback['overall_score']; ?></span>
                                            <div>
                                                <?php for($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $feedback['overall_score'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                <?php endfor; ?>
                                                <div class="small text-muted">5段階評価</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- スキル別評価 -->
                                <div class="row mb-4">
                                    <div class="col-12">
                                        <h6 class="text-muted">スキル別評価</h6>
                                        <div class="row text-center">
                                            <div class="col-3">
                                                <div class="bg-primary text-white rounded p-2">
                                                    <div class="fs-5"><?php echo $feedback['rapport_score']; ?>/5</div>
                                                    <small>ラポール形成</small>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="bg-info text-white rounded p-2">
                                                    <div class="fs-5"><?php echo $feedback['listening_score']; ?>/5</div>
                                                    <small>傾聴スキル</small>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="bg-warning text-white rounded p-2">
                                                    <div class="fs-5"><?php echo $feedback['questioning_score']; ?>/5</div>
                                                    <small>質問技法</small>
                                                </div>
                                            </div>
                                            <div class="col-3">
                                                <div class="bg-success text-white rounded p-2">
                                                    <div class="fs-5"><?php echo $feedback['summary_score']; ?>/5</div>
                                                    <small>まとめ力</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 詳細フィードバック -->
                                <?php if ($feedback['strengths']): ?>
                                    <div class="mb-3">
                                        <h6 class="text-success"><i class="fas fa-thumbs-up me-2"></i>良かった点</h6>
    <?php else: ?>
        <!-- キャリアコンサルタント用ダッシュボード -->
        <div class="row g-4">
            <!-- 予約リクエスト -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-clock me-2"></i>予約リクエスト・今後の予定</h5>
                        <span class="badge bg-warning"><?php echo count(array_filter($pendingAppointments, function($a) { return $a['status'] == 'pending'; })); ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pendingAppointments)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox text-muted" style="font-size: 3rem;"></i>
                                <p class="mt-3 text-muted">新しい予約リクエストはありません</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>日時</th>
                                            <th>受験者</th>
                                            <th>ペルソナ</th>
                                            <th>ステータス</th>
                                            <th>操作</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pendingAppointments as $appointment): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo date('n/j', strtotime($appointment['appointment_date'])); ?></strong>
                                                    <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($appointment['candidate_name']); ?></td>
                                                <td>
                                                    <?php echo $appointment['persona_name'] ? htmlspecialchars($appointment['persona_name']) : '-'; ?>
                                                </td>
                                                <td>
                                                    <span class="badge status-<?php echo $appointment['status']; ?>">
                                                        <?php 
                                                        $statusText = [
                                                            'pending' => '承認待ち',
                                                            'confirmed' => '確定',
                                                            'completed' => '完了',
                                                            'cancelled' => 'キャンセル'
                                                        ];
                                                        echo $statusText[$appointment['status']];
                                                        ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($appointment['status'] === 'pending'): ?>
                                                        <a href="appointments.php?action=approve&id=<?php echo $appointment['id']; ?>" 
                                                           class="btn btn-sm btn-success me-1">承認</a>
                                                    <?php elseif ($appointment['status'] === 'confirmed'): ?>
                                                        <small class="text-success">確定済み</small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-end">
                                <a href="appointments.php" class="btn btn-outline-primary">
                                    <i class="fas fa-list me-2"></i>すべての予約を管理
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- クイックアクション -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt me-2"></i>クイックアクション</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="appointments.php" class="btn btn-primary">
                                <i class="fas fa-calendar-check me-2"></i>予約管理
                            </a>
                            <a href="feedback.php?action=create" class="btn btn-success">
                                <i class="fas fa-edit me-2"></i>フィードバック作成
                            </a>
                            <a href="personas.php" class="btn btn-info">
                                <i class="fas fa-user-friends me-2"></i>ペルソナ確認
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 統計情報 -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar me-2"></i>指導統計</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <h3 class="text-primary"><?php echo $totalAppointments; ?></h3>
                                <small class="text-muted">総指導回数</small>
                            </div>
                            <div class="col-6">
                                <h3 class="text-success"><?php echo $thisMonthAppointments; ?></h3>
                                <small class="text-muted">今月の指導</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 今後の予定 -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-calendar-week me-2"></i>今後の予定</h5>
                    </div>
                    <div class="card-body">
                        <!-- TODO: 実際のスケジュールを表示 -->
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-day text-muted" style="font-size: 3rem;"></i>
                            <p class="mt-3 text-muted">予定されている面談はありません</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>