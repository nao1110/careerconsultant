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

// フィードバック作成処理（講師のみ）
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST' && $currentUser['user_type'] === 'consultant') {
    $appointmentId = $_POST['appointment_id'] ?? 0;
    $overallScore = $_POST['overall_score'] ?? 0;
    $rapportScore = $_POST['rapport_score'] ?? 0;
    $listeningScore = $_POST['listening_score'] ?? 0;
    $questioningScore = $_POST['questioning_score'] ?? 0;
    $summaryScore = $_POST['summary_score'] ?? 0;
    $strengths = trim($_POST['strengths'] ?? '');
    $improvements = trim($_POST['improvements'] ?? '');
    $additionalComments = trim($_POST['additional_comments'] ?? '');
    
    // 予約の確認
    $appointment = $db->fetchOne(
        "SELECT * FROM appointments WHERE id = ? AND consultant_id = ? AND status = 'completed'",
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
            $feedbackId = $db->insert('feedback', [
                'appointment_id' => $appointmentId,
                'consultant_id' => $currentUser['id'],
                'candidate_id' => $appointment['candidate_id'],
                'overall_score' => $overallScore,
                'rapport_score' => $rapportScore,
                'listening_score' => $listeningScore,
                'questioning_score' => $questioningScore,
                'summary_score' => $summaryScore,
                'strengths' => $strengths,
                'improvements' => $improvements,
                'additional_comments' => $additionalComments,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($feedbackId) {
                $_SESSION['success_message'] = 'フィードバックを作成しました。';
                header('Location: feedback.php');
                exit;
            } else {
                $error = 'フィードバックの作成に失敗しました。';
            }
        }
    }
}

// データ取得
$feedbacks = [];
$appointments = [];
$selectedFeedback = null;
$selectedAppointment = null;

if ($currentUser['user_type'] === 'candidate') {
    // 受験者：自分のフィードバック一覧
    $feedbacks = $db->fetchAll(
        "SELECT f.*, a.appointment_date, a.appointment_time, u.name as consultant_name, p.name as persona_name
         FROM feedback f 
         JOIN appointments a ON f.appointment_id = a.id 
         JOIN users u ON f.consultant_id = u.id 
         LEFT JOIN personas p ON a.persona_id = p.id
         WHERE f.candidate_id = ? 
         ORDER BY f.created_at DESC",
        [$currentUser['id']]
    );
} else {
    // 講師：自分が作成したフィードバック一覧
    $feedbacks = $db->fetchAll(
        "SELECT f.*, a.appointment_date, a.appointment_time, u.name as candidate_name, p.name as persona_name
         FROM feedback f 
         JOIN appointments a ON f.appointment_id = a.id 
         JOIN users u ON f.candidate_id = u.id 
         LEFT JOIN personas p ON a.persona_id = p.id
         WHERE f.consultant_id = ? 
         ORDER BY f.created_at DESC",
        [$currentUser['id']]
    );
    
    // フィードバック未作成の完了予約取得
    $appointments = $db->fetchAll(
        "SELECT a.*, u.name as candidate_name, p.name as persona_name
         FROM appointments a 
         JOIN users u ON a.candidate_id = u.id 
         LEFT JOIN personas p ON a.persona_id = p.id
         LEFT JOIN feedback f ON a.id = f.appointment_id
         WHERE a.consultant_id = ? AND a.status = 'completed' AND f.id IS NULL
         ORDER BY a.appointment_date DESC",
        [$currentUser['id']]
    );
}

// 特定のフィードバック詳細
if ($feedbackId) {
    $whereClause = $currentUser['user_type'] === 'candidate' ? 
        "f.id = ? AND f.candidate_id = ?" : 
        "f.id = ? AND f.consultant_id = ?";
    
    $selectedFeedback = $db->fetchOne(
        "SELECT f.*, a.appointment_date, a.appointment_time, 
                u1.name as consultant_name, u2.name as candidate_name, p.name as persona_name
         FROM feedback f 
         JOIN appointments a ON f.appointment_id = a.id 
         JOIN users u1 ON f.consultant_id = u1.id 
         JOIN users u2 ON f.candidate_id = u2.id
         LEFT JOIN personas p ON a.persona_id = p.id
         WHERE " . $whereClause,
        [$feedbackId, $currentUser['id']]
    );
}

// 特定の予約情報（フィードバック作成用）
if ($appointmentId && $currentUser['user_type'] === 'consultant') {
    $selectedAppointment = $db->fetchOne(
        "SELECT a.*, u.name as candidate_name, p.name as persona_name
         FROM appointments a 
         JOIN users u ON a.candidate_id = u.id 
         LEFT JOIN personas p ON a.persona_id = p.id
         WHERE a.id = ? AND a.consultant_id = ? AND a.status = 'completed'",
        [$appointmentId, $currentUser['id']]
    );
}

$pageTitle = 'フィードバック - キャリトレ';
include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>
                    <i class="fas fa-comments me-2"></i>
                    フィードバック
                </h2>
                <a href="dashboard.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>ダッシュボードに戻る
                </a>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($selectedFeedback): ?>
        <!-- フィードバック詳細表示 -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-star me-2"></i>
                            面談フィードバック詳細
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- 基本情報 -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6><i class="fas fa-info-circle text-primary me-2"></i>面談情報</h6>
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td class="text-muted">日時：</td>
                                        <td>
                                            <?php echo date('Y年n月j日', strtotime($selectedFeedback['appointment_date'])); ?>
                                            <?php echo date('H:i', strtotime($selectedFeedback['appointment_time'])); ?>-
                                            <?php echo date('H:i', strtotime($selectedFeedback['appointment_time'] . ' +45 minutes')); ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">ペルソナ：</td>
                                        <td><?php echo $selectedFeedback['persona_name'] ? htmlspecialchars($selectedFeedback['persona_name']) : '指定なし'; ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">講師：</td>
                                        <td><?php echo htmlspecialchars($selectedFeedback['consultant_name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted">受験者：</td>
                                        <td><?php echo htmlspecialchars($selectedFeedback['candidate_name']); ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6><i class="fas fa-chart-bar text-success me-2"></i>評価スコア</h6>
                                <div class="mb-2">
                                    <small class="text-muted">総合評価</small>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-primary" style="width: <?php echo ($selectedFeedback['overall_score'] * 20); ?>%">
                                            <?php echo $selectedFeedback['overall_score']; ?>/5
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">ラポール</small><br>
                                        <span class="badge bg-info"><?php echo $selectedFeedback['rapport_score']; ?>/5</span>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">傾聴</small><br>
                                        <span class="badge bg-success"><?php echo $selectedFeedback['listening_score']; ?>/5</span>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">質問技法</small><br>
                                        <span class="badge bg-warning"><?php echo $selectedFeedback['questioning_score']; ?>/5</span>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">まとめ</small><br>
                                        <span class="badge bg-secondary"><?php echo $selectedFeedback['summary_score']; ?>/5</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 詳細フィードバック -->
                        <div class="mb-3">
                            <h6><i class="fas fa-thumbs-up text-success me-2"></i>良かった点</h6>
                            <div class="bg-light p-3 rounded">
                                <?php echo nl2br(htmlspecialchars($selectedFeedback['strengths'])); ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <h6><i class="fas fa-arrow-up text-warning me-2"></i>改善点</h6>
                            <div class="bg-light p-3 rounded">
                                <?php echo nl2br(htmlspecialchars($selectedFeedback['improvements'])); ?>
                            </div>
                        </div>

                        <?php if ($selectedFeedback['additional_comments']): ?>
                            <div class="mb-3">
                                <h6><i class="fas fa-comment text-info me-2"></i>その他のコメント</h6>
                                <div class="bg-light p-3 rounded">
                                    <?php echo nl2br(htmlspecialchars($selectedFeedback['additional_comments'])); ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="text-muted small">
                            フィードバック作成日：<?php echo date('Y年n月j日 H:i', strtotime($selectedFeedback['created_at'])); ?>
                        </div>

                        <div class="mt-3">
                            <a href="feedback.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>一覧に戻る
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <!-- スコア解説 -->
                <div class="card">
                    <div class="card-header">
                        <h6><i class="fas fa-info-circle me-2"></i>評価基準</h6>
                    </div>
                    <div class="card-body small">
                        <div class="mb-3">
                            <strong>5点：</strong>非常に良い<br>
                            <strong>4点：</strong>良い<br>
                            <strong>3点：</strong>普通<br>
                            <strong>2点：</strong>改善が必要<br>
                            <strong>1点：</strong>大幅な改善が必要
                        </div>
                        <div class="mb-3">
                            <strong>ラポール：</strong>信頼関係の構築<br>
                            <strong>傾聴：</strong>相手の話を聞く技術<br>
                            <strong>質問技法：</strong>効果的な質問<br>
                            <strong>まとめ：</strong>面談内容の整理
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($action === 'create' && $currentUser['user_type'] === 'consultant'): ?>
        <?php if (!$selectedAppointment && empty($appointments)): ?>
            <!-- 完了した面談がない場合 -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-calendar-times text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3">フィードバック対象の面談がありません</h4>
                            <p class="text-muted">完了した面談がないか、すべてにフィードバックが作成済みです。</p>
                            <a href="appointments.php" class="btn btn-primary">
                                <i class="fas fa-calendar-check me-2"></i>予約管理に行く
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif (!$selectedAppointment): ?>
            <!-- 面談選択画面 -->
            <div class="row">
                <div class="col-lg-10 mx-auto">
                    <div class="card">
                        <div class="card-header text-center">
                            <h4><i class="fas fa-clipboard-list me-2"></i>フィードバック対象の面談を選択</h4>
                            <p class="mb-0 text-muted">完了した面談の中から、フィードバックを作成する面談を選んでください</p>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <?php foreach ($appointments as $appointment): ?>
                                    <div class="col-md-6">
                                        <div class="card border">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <div>
                                                        <h6 class="card-title mb-1">
                                                            <i class="fas fa-user text-primary me-2"></i>
                                                            <?php echo htmlspecialchars($appointment['candidate_name']); ?>
                                                        </h6>
                                                        <p class="card-text text-muted mb-0">
                                                            <i class="fas fa-calendar me-1"></i>
                                                            <?php echo date('n月j日 H:i', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?>-
                                                            <?php echo date('H:i', strtotime($appointment['appointment_time'] . ' +45 minutes')); ?>
                                                        </p>
                                                        <?php if ($appointment['persona_name']): ?>
                                                            <p class="card-text text-muted mb-0">
                                                                <i class="fas fa-user-tie me-1"></i>
                                                                ペルソナ: <?php echo htmlspecialchars($appointment['persona_name']); ?>
                                                            </p>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="badge bg-success">完了</span>
                                                </div>
                                                <div class="text-center">
                                                    <a href="feedback.php?action=create&appointment=<?php echo $appointment['id']; ?>" 
                                                       class="btn btn-primary btn-sm">
                                                        <i class="fas fa-edit me-1"></i>フィードバック作成
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
        <!-- フィードバック作成フォーム -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-edit me-2"></i>フィードバック作成</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($selectedAppointment): ?>
                            <div class="alert alert-info mb-4">
                                <h6>面談情報</h6>
                                <p class="mb-0">
                                    <strong>受験者：</strong><?php echo htmlspecialchars($selectedAppointment['candidate_name']); ?><br>
                                    <strong>日時：</strong><?php echo date('Y年n月j日 H:i', strtotime($selectedAppointment['appointment_date'] . ' ' . $selectedAppointment['appointment_time'])); ?>-<?php echo date('H:i', strtotime($selectedAppointment['appointment_time'] . ' +45 minutes')); ?><br>
                                    <strong>ペルソナ：</strong><?php echo $selectedAppointment['persona_name'] ? htmlspecialchars($selectedAppointment['persona_name']) : '指定なし'; ?>
                                </p>
                            </div>

                            <form method="POST" action="feedback.php?action=create">
                                <input type="hidden" name="appointment_id" value="<?php echo $selectedAppointment['id']; ?>">

                                <!-- 評価スコア -->
                                <div class="mb-4">
                                    <h6><i class="fas fa-star me-2"></i>評価スコア（1-5点）</h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="overall_score" class="form-label">総合評価</label>
                                            <select class="form-select" id="overall_score" name="overall_score" required>
                                                <option value="">選択してください</option>
                                                <option value="5">5点（非常に良い）</option>
                                                <option value="4">4点（良い）</option>
                                                <option value="3">3点（普通）</option>
                                                <option value="2">2点（改善が必要）</option>
                                                <option value="1">1点（大幅な改善が必要）</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="rapport_score" class="form-label">ラポール形成</label>
                                            <select class="form-select" id="rapport_score" name="rapport_score" required>
                                                <option value="">選択してください</option>
                                                <option value="5">5点</option>
                                                <option value="4">4点</option>
                                                <option value="3">3点</option>
                                                <option value="2">2点</option>
                                                <option value="1">1点</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="listening_score" class="form-label">傾聴スキル</label>
                                            <select class="form-select" id="listening_score" name="listening_score" required>
                                                <option value="">選択してください</option>
                                                <option value="5">5点</option>
                                                <option value="4">4点</option>
                                                <option value="3">3点</option>
                                                <option value="2">2点</option>
                                                <option value="1">1点</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="questioning_score" class="form-label">質問技法</label>
                                            <select class="form-select" id="questioning_score" name="questioning_score" required>
                                                <option value="">選択してください</option>
                                                <option value="5">5点</option>
                                                <option value="4">4点</option>
                                                <option value="3">3点</option>
                                                <option value="2">2点</option>
                                                <option value="1">1点</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="summary_score" class="form-label">まとめ・整理</label>
                                            <select class="form-select" id="summary_score" name="summary_score" required>
                                                <option value="">選択してください</option>
                                                <option value="5">5点</option>
                                                <option value="4">4点</option>
                                                <option value="3">3点</option>
                                                <option value="2">2点</option>
                                                <option value="1">1点</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- 詳細フィードバック -->
                                <div class="mb-3">
                                    <label for="strengths" class="form-label">良かった点 <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="strengths" name="strengths" rows="4" 
                                              placeholder="受験者の良かった点や優れていた面談スキルを具体的に記入してください" required></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="improvements" class="form-label">改善点・アドバイス <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="improvements" name="improvements" rows="4" 
                                              placeholder="今後改善すべき点や具体的なアドバイスを記入してください" required></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="additional_comments" class="form-label">その他のコメント</label>
                                    <textarea class="form-control" id="additional_comments" name="additional_comments" rows="3" 
                                              placeholder="その他、受験者に伝えたいことがあれば記入してください"></textarea>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-success" data-loading>
                                        <i class="fas fa-save me-2"></i>フィードバック作成
                                    </button>
                                    <a href="feedback.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-2"></i>キャンセル
                                    </a>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                指定された予約が見つからないか、フィードバック作成権限がありません。
                            </div>
                            <a href="feedback.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>戻る
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- フィードバック一覧表示 -->
        <?php if ($currentUser['user_type'] === 'consultant' && !empty($appointments)): ?>
            <!-- 未作成フィードバック -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-warning">
                        <div class="card-header bg-warning text-dark">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>フィードバック未作成</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>日時</th>
                                            <th>受験者</th>
                                            <th>ペルソナ</th>
                                            <th>操作</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($appointments as $appointment): ?>
                                            <tr>
                                                <td>
                                                    <?php echo date('n/j', strtotime($appointment['appointment_date'])); ?>
                                                    <?php echo date('H:i', strtotime($appointment['appointment_time'])); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($appointment['candidate_name']); ?></td>
                                                <td><?php echo $appointment['persona_name'] ? htmlspecialchars($appointment['persona_name']) : '-'; ?></td>
                                                <td>
                                                    <a href="feedback.php?action=create&appointment=<?php echo $appointment['id']; ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="fas fa-edit me-1"></i>フィードバック作成
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php endif; ?>

    <?php else: ?>
        <!-- フィードバック一覧 -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-list me-2"></i>
                            <?php echo $currentUser['user_type'] === 'candidate' ? '受け取ったフィードバック' : '作成したフィードバック'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($feedbacks)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-comments text-muted" style="font-size: 3rem;"></i>
                                <p class="mt-3 text-muted">
                                    <?php echo $currentUser['user_type'] === 'candidate' ? 
                                        'まだフィードバックがありません' : 
                                        'まだフィードバックを作成していません'; ?>
                                </p>
                                <?php if ($currentUser['user_type'] === 'candidate'): ?>
                                    <a href="appointments.php?action=create" class="btn btn-primary">
                                        <i class="fas fa-calendar-plus me-2"></i>面談予約をする
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($feedbacks as $feedback): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="card-title mb-0">
                                                        <?php echo date('n月j日', strtotime($feedback['appointment_date'])); ?>の面談
                                                    </h6>
                                                    <span class="badge bg-primary">
                                                        <?php echo $feedback['overall_score']; ?>/5
                                                    </span>
                                                </div>
                                                
                                                <p class="text-muted small mb-2">
                                                    <?php if ($currentUser['user_type'] === 'candidate'): ?>
                                                        講師: <?php echo htmlspecialchars($feedback['consultant_name']); ?>
                                                    <?php else: ?>
                                                        受験者: <?php echo htmlspecialchars($feedback['candidate_name']); ?>
                                                    <?php endif; ?>
                                                </p>
                                                
                                                <?php if ($feedback['persona_name']): ?>
                                                    <p class="text-muted small mb-2">
                                                        ペルソナ: <?php echo htmlspecialchars($feedback['persona_name']); ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="row text-center mb-2">
                                                    <div class="col-3">
                                                        <small class="text-muted">ラポール</small><br>
                                                        <span class="badge bg-info"><?php echo $feedback['rapport_score']; ?></span>
                                                    </div>
                                                    <div class="col-3">
                                                        <small class="text-muted">傾聴</small><br>
                                                        <span class="badge bg-success"><?php echo $feedback['listening_score']; ?></span>
                                                    </div>
                                                    <div class="col-3">
                                                        <small class="text-muted">質問</small><br>
                                                        <span class="badge bg-warning"><?php echo $feedback['questioning_score']; ?></span>
                                                    </div>
                                                    <div class="col-3">
                                                        <small class="text-muted">まとめ</small><br>
                                                        <span class="badge bg-secondary"><?php echo $feedback['summary_score']; ?></span>
                                                    </div>
                                                </div>
                                                
                                                <a href="feedback.php?id=<?php echo $feedback['id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm w-100">
                                                    <i class="fas fa-eye me-1"></i>詳細を見る
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>