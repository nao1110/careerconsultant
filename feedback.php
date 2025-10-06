<?php 
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireAuth();

$currentUser = $auth->getCurrentUser();
$db = Database::getInstance();

$action = $_GET['action'] ?? 'index';
$appointmentId = $_GET['appointment'] ?? 0;
$feedbackId = $_GET['id'] ?? 0;

$error = '';
$success = '';
$pageTitle = 'フィードバック - キャリトレ';

// フィードバック作成処理（講師のみ）
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST' && $currentUser['user_type'] === 'consultant') {
    try {
        $appointmentId = $_POST['appointment_id'] ?? 0;
        
        // 予約の確認
        $appointment = $db->fetchOne(
            "SELECT a.*, c.name as candidate_name FROM appointments a 
             JOIN users c ON a.candidate_id = c.id 
             WHERE a.id = ? AND a.consultant_id = ? AND a.status IN ('confirmed', 'completed')",
            [$appointmentId, $currentUser['id']]
        );
        
        if (!$appointment) {
            $error = '対象の予約が見つからないか、フィードバック作成権限がありません。';
        } else {
            // 既存フィードバックをチェック
            $existingFeedback = $db->fetchOne(
                "SELECT id FROM feedback WHERE appointment_id = ?",
                [$appointmentId]
            );
            
            if ($existingFeedback) {
                $error = '既にフィードバックが作成されています。';
            } else {
                // フィードバック作成
                $db->execute(
                    "INSERT INTO feedback (appointment_id, consultant_id, candidate_id, 
                     overall_score, rapport_score, listening_score, questioning_score, summary_score,
                     strengths, improvements, additional_comments, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())",
                    [
                        $appointmentId,
                        $currentUser['id'],
                        $appointment['candidate_id'],
                        $_POST['overall_score'] ?? 3,
                        $_POST['rapport_score'] ?? 3,
                        $_POST['listening_score'] ?? 3,
                        $_POST['questioning_score'] ?? 3,
                        $_POST['summary_score'] ?? 3,
                        trim($_POST['strengths'] ?? ''),
                        trim($_POST['improvements'] ?? ''),
                        trim($_POST['additional_comments'] ?? '')
                    ]
                );
                
                // 予約ステータスを完了に更新
                $db->execute(
                    "UPDATE appointments SET status = 'completed' WHERE id = ?",
                    [$appointmentId]
                );
                
                $success = 'フィードバックを作成しました。受験者がレポートを確認できるようになります。';
                $action = 'index'; // 作成後は一覧に戻る
            }
        }
    } catch (Exception $e) {
        $error = 'フィードバックの作成でエラーが発生しました: ' . $e->getMessage();
    }
}

// データ取得
if ($action === 'index') {
    // フィードバック一覧
    if ($currentUser['user_type'] === 'candidate') {
        // 受験者: 自分宛のフィードバック
        $feedbacks = $db->fetchAll(
            "SELECT f.*, a.appointment_date, a.appointment_time, u.name as consultant_name
             FROM feedback f 
             JOIN appointments a ON f.appointment_id = a.id 
             JOIN users u ON f.consultant_id = u.id 
             WHERE f.candidate_id = ? 
             ORDER BY f.created_at DESC",
            [$currentUser['id']]
        );
    } else {
        // 講師: 自分が作成したフィードバック + 作成待ちの完了予約
        $feedbacks = $db->fetchAll(
            "SELECT f.*, a.appointment_date, a.appointment_time, u.name as candidate_name
             FROM feedback f 
             JOIN appointments a ON f.appointment_id = a.id 
             JOIN users u ON f.candidate_id = u.id 
             WHERE f.consultant_id = ? 
             ORDER BY f.created_at DESC",
            [$currentUser['id']]
        );
        
        // フィードバック未作成の完了予約
        $pendingFeedbacks = $db->fetchAll(
            "SELECT a.*, u.name as candidate_name
             FROM appointments a 
             JOIN users u ON a.candidate_id = u.id 
             LEFT JOIN feedback f ON a.id = f.appointment_id 
             WHERE a.consultant_id = ? AND a.status IN ('confirmed', 'completed') AND f.id IS NULL
             ORDER BY a.appointment_date DESC",
            [$currentUser['id']]
        );
    }
} elseif ($action === 'create' && $appointmentId && $currentUser['user_type'] === 'consultant') {
    // フィードバック作成フォーム用の予約情報取得
    $appointment = $db->fetchOne(
        "SELECT a.*, u.name as candidate_name FROM appointments a 
         JOIN users u ON a.candidate_id = u.id 
         WHERE a.id = ? AND a.consultant_id = ?",
        [$appointmentId, $currentUser['id']]
    );
    
    if (!$appointment) {
        $error = '対象の予約が見つかりません。';
        $action = 'index';
    }
} elseif ($action === 'show' && $feedbackId) {
    // フィードバック詳細表示
    $feedback = $db->fetchOne(
        "SELECT f.*, a.appointment_date, a.appointment_time, 
                c.name as candidate_name, con.name as consultant_name
         FROM feedback f 
         JOIN appointments a ON f.appointment_id = a.id 
         JOIN users c ON f.candidate_id = c.id 
         JOIN users con ON f.consultant_id = con.id 
         WHERE f.id = ? AND (f.candidate_id = ? OR f.consultant_id = ?)",
        [$feedbackId, $currentUser['id'], $currentUser['id']]
    );
    
    if (!$feedback) {
        $error = 'フィードバックが見つかりません。';
        $action = 'index';
    }
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'index'): ?>
        <!-- フィードバック一覧 -->
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>
                        <i class="fas fa-star me-2"></i>
                        <?php echo $currentUser['user_type'] === 'candidate' ? 'あなたのフィードバック' : 'フィードバック管理'; ?>
                    </h2>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>ダッシュボードに戻る
                    </a>
                </div>

                <?php if ($currentUser['user_type'] === 'consultant' && !empty($pendingFeedbacks)): ?>
                    <!-- 講師用: フィードバック作成待ち -->
                    <div class="card border-warning mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0">
                                <i class="fas fa-clock me-2"></i>フィードバック作成待ち
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($pendingFeedbacks as $pending): ?>
                                    <div class="col-md-6 col-lg-4 mb-3">
                                        <div class="card border-primary">
                                            <div class="card-body">
                                                <h6 class="card-title">
                                                    <?php echo date('n月j日(D) H:i', strtotime($pending['appointment_date'] . ' ' . $pending['appointment_time'])); ?>
                                                </h6>
                                                <p class="card-text">
                                                    <strong>受験者:</strong> <?php echo htmlspecialchars($pending['candidate_name']); ?>
                                                </p>
                                                <a href="?action=create&appointment=<?php echo $pending['id']; ?>" 
                                                   class="btn btn-primary btn-sm w-100">
                                                    <i class="fas fa-edit me-1"></i>フィードバック作成
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($feedbacks)): ?>
                    <!-- フィードバックなし -->
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-star fa-3x text-muted mb-4"></i>
                            <h5 class="text-muted">フィードバックがありません</h5>
                            <p class="text-muted">
                                <?php echo $currentUser['user_type'] === 'candidate' 
                                    ? '面談完了後、講師からのフィードバックがここに表示されます。' 
                                    : '完了した面談に対してフィードバックを作成してください。'; ?>
                            </p>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- フィードバック一覧 -->
                    <div class="row">
                        <?php foreach ($feedbacks as $feedback): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100 border-success">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <span class="fw-bold">
                                            <?php echo date('Y年n月j日(D)', strtotime($feedback['appointment_date'])); ?>
                                        </span>
                                        <span class="badge bg-<?php 
                                            if ($feedback['overall_score'] >= 4) echo 'success';
                                            elseif ($feedback['overall_score'] >= 3) echo 'warning';
                                            else echo 'danger';
                                        ?>">
                                            評価 <?php echo $feedback['overall_score']; ?>/5
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <p>
                                            <strong>
                                                <?php if ($currentUser['user_type'] === 'candidate'): ?>
                                                    <i class="fas fa-user-tie me-1"></i>講師: <?php echo htmlspecialchars($feedback['consultant_name']); ?>
                                                <?php else: ?>
                                                    <i class="fas fa-user-graduate me-1"></i>受験者: <?php echo htmlspecialchars($feedback['candidate_name']); ?>
                                                <?php endif; ?>
                                            </strong>
                                        </p>
                                        
                                        <?php if ($feedback['strengths']): ?>
                                            <div class="mb-2">
                                                <small class="text-success">
                                                    <i class="fas fa-thumbs-up me-1"></i>良かった点:
                                                </small>
                                                <p class="small text-muted mb-1">
                                                    <?php echo nl2br(htmlspecialchars(mb_substr($feedback['strengths'], 0, 100))); ?>
                                                    <?php if (mb_strlen($feedback['strengths']) > 100) echo '...'; ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="text-center mt-3">
                                            <a href="?action=show&id=<?php echo $feedback['id']; ?>" 
                                               class="btn btn-outline-success">
                                                <i class="fas fa-eye me-1"></i>詳細を見る
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($action === 'create' && $appointment): ?>
        <!-- フィードバック作成フォーム -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2"></i>フィードバック作成
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- 予約情報 -->
                        <div class="alert alert-info mb-4">
                            <h6><i class="fas fa-info-circle me-2"></i>面談情報</h6>
                            <p class="mb-1">
                                <strong>日時:</strong> <?php echo date('Y年n月j日(D) H:i', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?>-<?php echo date('H:i', strtotime($appointment['appointment_time'] . ' +45 minutes')); ?>
                            </p>
                            <p class="mb-0">
                                <strong>受験者:</strong> <?php echo htmlspecialchars($appointment['candidate_name']); ?>
                            </p>
                        </div>

                        <form method="POST" action="?action=create">
                            <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">

                            <!-- 評価項目 -->
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="border-bottom pb-2 mb-3">評価項目（5段階）</h6>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-star text-warning me-1"></i>総合評価 <span class="text-danger">*</span>
                                        </label>
                                        <div class="rating-buttons" data-name="overall_score">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <button type="button" class="btn btn-outline-warning rating-btn" data-value="<?php echo $i; ?>">
                                                    <?php echo $i; ?>
                                                </button>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="overall_score" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-handshake text-success me-1"></i>ラポール形成
                                        </label>
                                        <div class="rating-buttons" data-name="rapport_score">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <button type="button" class="btn btn-outline-success rating-btn" data-value="<?php echo $i; ?>">
                                                    <?php echo $i; ?>
                                                </button>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="rapport_score">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-ear-listen text-info me-1"></i>傾聴スキル
                                        </label>
                                        <div class="rating-buttons" data-name="listening_score">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <button type="button" class="btn btn-outline-info rating-btn" data-value="<?php echo $i; ?>">
                                                    <?php echo $i; ?>
                                                </button>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="listening_score">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-question-circle text-primary me-1"></i>質問スキル
                                        </label>
                                        <div class="rating-buttons" data-name="questioning_score">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <button type="button" class="btn btn-outline-primary rating-btn" data-value="<?php echo $i; ?>">
                                                    <?php echo $i; ?>
                                                </button>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="questioning_score">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-clipboard-list text-secondary me-1"></i>まとめ・提案力
                                        </label>
                                        <div class="rating-buttons" data-name="summary_score">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <button type="button" class="btn btn-outline-secondary rating-btn" data-value="<?php echo $i; ?>">
                                                    <?php echo $i; ?>
                                                </button>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="summary_score">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <h6 class="border-bottom pb-2 mb-3">フィードバック内容</h6>

                                    <div class="mb-3">
                                        <label for="strengths" class="form-label">
                                            <i class="fas fa-thumbs-up text-success me-1"></i>良かった点・強み
                                        </label>
                                        <textarea class="form-control" id="strengths" name="strengths" rows="4" 
                                                  placeholder="面談で良かった点、強みを具体的に記入してください"></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label for="improvements" class="form-label">
                                            <i class="fas fa-arrow-up text-warning me-1"></i>改善点・アドバイス
                                        </label>
                                        <textarea class="form-control" id="improvements" name="improvements" rows="4" 
                                                  placeholder="改善できる点や具体的なアドバイスを記入してください"></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label for="additional_comments" class="form-label">
                                            <i class="fas fa-comment text-info me-1"></i>その他コメント
                                        </label>
                                        <textarea class="form-control" id="additional_comments" name="additional_comments" rows="3" 
                                                  placeholder="試験対策や今後の学習についてのアドバイスなど"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <a href="?action=index" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-1"></i>戻る
                                    </a>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save me-2"></i>フィードバックを作成
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($action === 'show' && $feedback): ?>
        <!-- フィードバック詳細表示 -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-star me-2"></i>フィードバック詳細
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- 面談情報 -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6 class="text-muted">面談情報</h6>
                                <p><strong>日時:</strong> <?php echo date('Y年n月j日(D) H:i', strtotime($feedback['appointment_date'] . ' ' . $feedback['appointment_time'])); ?></p>
                                <p><strong>受験者:</strong> <?php echo htmlspecialchars($feedback['candidate_name']); ?></p>
                                <p><strong>講師:</strong> <?php echo htmlspecialchars($feedback['consultant_name']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted">総合評価</h6>
                                <div class="d-flex align-items-center mb-2">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $feedback['overall_score'] ? 'text-warning' : 'text-muted'; ?> me-1"></i>
                                    <?php endfor; ?>
                                    <span class="ms-2 fw-bold"><?php echo $feedback['overall_score']; ?>/5</span>
                                </div>
                            </div>
                        </div>

                        <!-- 詳細評価 -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="text-muted">詳細評価</h6>
                                <div class="row">
                                    <?php 
                                    $skillLabels = [
                                        'rapport_score' => 'ラポール形成',
                                        'listening_score' => '傾聴スキル', 
                                        'questioning_score' => '質問スキル',
                                        'summary_score' => 'まとめ・提案力'
                                    ];
                                    ?>
                                    <?php foreach ($skillLabels as $field => $label): ?>
                                        <?php if ($feedback[$field]): ?>
                                            <div class="col-6 col-md-3 mb-3">
                                                <div class="text-center">
                                                    <div class="fw-bold text-<?php 
                                                        echo $feedback[$field] >= 4 ? 'success' : 
                                                            ($feedback[$field] >= 3 ? 'warning' : 'danger'); 
                                                    ?>"><?php echo $feedback[$field]; ?>/5</div>
                                                    <small class="text-muted"><?php echo $label; ?></small>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- フィードバック内容 -->
                        <?php if ($feedback['strengths']): ?>
                            <div class="mb-4">
                                <h6 class="text-success">
                                    <i class="fas fa-thumbs-up me-2"></i>良かった点・強み
                                </h6>
                                <div class="bg-light p-3 rounded">
                                    <?php echo nl2br(htmlspecialchars($feedback['strengths'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($feedback['improvements']): ?>
                            <div class="mb-4">
                                <h6 class="text-warning">
                                    <i class="fas fa-arrow-up me-2"></i>改善点・アドバイス
                                </h6>
                                <div class="bg-light p-3 rounded">
                                    <?php echo nl2br(htmlspecialchars($feedback['improvements'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($feedback['additional_comments']): ?>
                            <div class="mb-4">
                                <h6 class="text-info">
                                    <i class="fas fa-comment me-2"></i>その他コメント
                                </h6>
                                <div class="bg-light p-3 rounded">
                                    <?php echo nl2br(htmlspecialchars($feedback['additional_comments'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- 作成日時 -->
                        <div class="text-muted small mb-3">
                            <i class="fas fa-clock me-1"></i>
                            フィードバック作成日時: <?php echo date('Y年n月j日 H:i', strtotime($feedback['created_at'])); ?>
                        </div>

                        <div class="text-center">
                            <a href="?action=index" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>一覧に戻る
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- 評価ボタン用CSS -->
<style>
.rating-buttons {
    display: flex;
    gap: 5px;
    margin-bottom: 10px;
}

.rating-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    font-weight: bold;
}

.rating-btn.active {
    background-color: var(--bs-primary);
    color: white;
    border-color: var(--bs-primary);
}
</style>

<!-- 評価ボタン用JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 評価ボタンの初期化
    document.querySelectorAll('.rating-buttons').forEach(ratingGroup => {
        const buttons = ratingGroup.querySelectorAll('.rating-btn');
        const hiddenInput = ratingGroup.parentElement.querySelector('input[type="hidden"]');
        
        buttons.forEach(button => {
            button.addEventListener('click', function() {
                const value = this.dataset.value;
                
                // 全ボタンの active クラスを削除
                buttons.forEach(btn => btn.classList.remove('active'));
                
                // クリックされたボタンまでを active にする
                for (let i = 0; i < value; i++) {
                    buttons[i].classList.add('active');
                }
                
                // hidden input に値を設定
                hiddenInput.value = value;
            });
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>