<?php 
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireAuth();

$currentUser = $auth->getCurrentUser();
$pageTitle = '面談予約 - キャリトレ';

// データベース接続
$db = Database::getInstance();

// POST処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    
    try {
        if ($action === 'create' && $currentUser['user_type'] === 'candidate') {
            // 受験生の予約作成
            $appointmentDate = $_POST['appointment_date'];
            $appointmentTime = '09:00:00'; // 固定で9:00
            
            $db->execute(
                "INSERT INTO appointments (candidate_id, appointment_date, appointment_time, status, created_at) 
                 VALUES (?, ?, ?, 'pending', NOW())",
                [$currentUser['id'], $appointmentDate, $appointmentTime]
            );
            
            header('Location: dashboard.php?message=予約を作成しました。講師の承認をお待ちください。');
            exit;
            
        } elseif ($action === 'approve' && $currentUser['user_type'] === 'consultant') {
            // キャリアコンサルタントの承認
            $appointmentId = $_POST['appointment_id'];
            $meetingUrl = $_POST['meeting_url'];
            
            $db->execute(
                "UPDATE appointments SET consultant_id = ?, status = 'confirmed', meeting_url = ?, updated_at = NOW() 
                 WHERE id = ? AND status = 'pending'",
                [$currentUser['id'], $meetingUrl, $appointmentId]
            );
            
            header('Location: dashboard.php?message=予約を承認しました。');
            exit;
            
        } elseif ($action === 'reject' && $currentUser['user_type'] === 'consultant') {
            // キャリアコンサルタントの拒否
            $appointmentId = $_POST['appointment_id'];
            
            $db->execute(
                "UPDATE appointments SET status = 'cancelled', updated_at = NOW() 
                 WHERE id = ? AND status = 'pending'",
                [$appointmentId]
            );
            
            header('Location: dashboard.php?message=予約を拒否しました。面談不可として設定されました。');
            exit;
        }
    } catch (Exception $e) {
        $error = 'エラーが発生しました: ' . $e->getMessage();
    }
}

// 10月・11月の土日日程を生成
function getWeekendOptions() {
    $weekends = [];
    $start = new DateTime('2025-10-06'); // 今日から
    $end = new DateTime('2025-11-30');
    
    while ($start <= $end) {
        $dayOfWeek = $start->format('w');
        if ($dayOfWeek == 0 || $dayOfWeek == 6) { // 日曜日(0)または土曜日(6)
            if ($start >= new DateTime('today')) { // 今日以降
                $weekends[] = $start->format('Y-m-d');
            }
        }
        $start->add(new DateInterval('P1D'));
    }
    
    return $weekends;
}

// データ取得
if ($currentUser['user_type'] === 'candidate') {
    // 受験生: 自分の予約一覧（全履歴表示）
    $appointments = $db->fetchAll(
        "SELECT a.*, u.name as consultant_name 
         FROM appointments a 
         LEFT JOIN users u ON a.consultant_id = u.id 
         WHERE a.candidate_id = ? 
         ORDER BY 
            CASE WHEN a.status = 'pending' THEN 1 
                 WHEN a.status = 'confirmed' THEN 2 
                 WHEN a.status = 'completed' THEN 3 
                 ELSE 4 END,
            a.appointment_date DESC, a.appointment_time DESC",
        [$currentUser['id']]
    );
    $weekendOptions = getWeekendOptions();
} else {
    // キャリアコンサルタント: 全ての予約一覧（承認待ち優先表示、履歴保持）
    $appointments = $db->fetchAll(
        "SELECT a.*, c.name as candidate_name 
         FROM appointments a 
         JOIN users c ON a.candidate_id = c.id 
         WHERE (a.status = 'pending' OR a.consultant_id = ? OR a.status IN ('cancelled', 'confirmed', 'completed'))
         ORDER BY 
            CASE WHEN a.status = 'pending' THEN 1 
                 WHEN a.status = 'confirmed' THEN 2 
                 WHEN a.status = 'completed' THEN 3 
                 ELSE 4 END,
            a.appointment_date ASC, a.appointment_time ASC",
        [$currentUser['id']]
    );
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-alt me-2"></i>面談予約</h2>
                <?php if ($currentUser['user_type'] === 'candidate'): ?>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                        <i class="fas fa-plus me-2"></i>新しい予約
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- 予約一覧 -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>
                        <?php echo $currentUser['user_type'] === 'candidate' ? 'あなたの予約一覧' : '面談予約管理'; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($appointments)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <p class="text-muted">
                                <?php echo $currentUser['user_type'] === 'candidate' ? '予約がありません' : '承認待ちの予約はありません'; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>日時</th>
                                        <th>
                                            <?php echo $currentUser['user_type'] === 'candidate' ? '講師' : '受験生'; ?>
                                        </th>
                                        <th>ステータス</th>
                                        <th>会議URL</th>
                                        <th>操作</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $appointment): ?>
                                        <tr>
                                            <td>
                                                <?php echo date('Y年n月j日(D) H:i', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?>
                                                - <?php echo date('H:i', strtotime($appointment['appointment_time'] . ' +45 minutes')); ?>
                                            </td>
                                            <td>
                                                <?php 
                                                if ($currentUser['user_type'] === 'candidate') {
                                                    echo $appointment['consultant_name'] ?: '未定';
                                                } else {
                                                    echo htmlspecialchars($appointment['candidate_name']);
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'pending' => 'warning',
                                                    'confirmed' => 'success',
                                                    'cancelled' => 'danger',
                                                    'completed' => 'primary'
                                                ];
                                                $statusText = [
                                                    'pending' => '承認待ち',
                                                    'confirmed' => '承認済み',
                                                    'cancelled' => '面談不可',
                                                    'completed' => '完了'
                                                ];
                                                ?>
                                                <span class="badge bg-<?php echo $statusClass[$appointment['status']] ?? 'secondary'; ?>">
                                                    <?php echo $statusText[$appointment['status']] ?? $appointment['status']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($appointment['meeting_url']): ?>
                                                    <a href="<?php echo htmlspecialchars($appointment['meeting_url']); ?>" 
                                                       target="_blank" class="btn btn-sm btn-success"
                                                       title="会議に参加">
                                                        <i class="fas fa-video me-1"></i>参加
                                                    </a>
                                                    <br><small class="text-muted">講師設定URL</small>
                                                <?php else: ?>
                                                    <small class="text-muted">-</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($appointment['status'] === 'pending' && $currentUser['user_type'] === 'consultant'): ?>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#approveModal<?php echo $appointment['id']; ?>">
                                                            <i class="fas fa-check me-1"></i>承認
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#rejectModal<?php echo $appointment['id']; ?>">
                                                            <i class="fas fa-times me-1"></i>拒否
                                                        </button>
                                                    </div>

                                                    <!-- モーダルはテーブル外に移動 -->
                                                <?php elseif ($appointment['status'] === 'confirmed'): ?>
                                                    <div class="d-flex flex-column gap-2">
                                                        <span class="badge bg-success">承認済み</span>
                                                        <?php if ($appointment['meeting_url']): ?>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <small class="text-muted">会議URL:</small>
                                                                <a href="<?php echo htmlspecialchars($appointment['meeting_url']); ?>" 
                                                                   target="_blank" 
                                                                   class="btn btn-sm btn-primary"
                                                                   title="<?php echo htmlspecialchars($appointment['meeting_url']); ?>">
                                                                    <i class="fas fa-video me-1"></i>参加
                                                                </a>
                                                            </div>
                                                            <small class="text-muted text-truncate" style="max-width: 200px;">
                                                                <?php echo htmlspecialchars($appointment['meeting_url']); ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php elseif ($appointment['status'] === 'cancelled'): ?>
                                                    <div class="text-center">
                                                        <span class="badge bg-danger mb-2">面談不可</span>
                                                        <br><small class="text-muted">講師により拒否</small>
                                                    </div>
                                                <?php else: ?>
                                                    <small class="text-muted">-</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($currentUser['user_type'] === 'candidate'): ?>
<!-- 新規予約モーダル (受験生のみ) -->
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary">新しい面談予約</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="?action=create">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle me-1"></i>面談について</h6>
                        <ul class="mb-0">
                            <li>時間: 45分間 (9:00-9:45)</li>
                            <li>対象: 10月・11月の土日</li>
                            <li>内容: キャリアコンサルタント面接練習</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label for="appointment_date" class="form-label">
                            <i class="fas fa-calendar me-1"></i>希望日程 <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" name="appointment_date" required>
                            <option value="">日程を選択してください</option>
                            <?php foreach ($weekendOptions as $date): ?>
                                <option value="<?php echo $date; ?>">
                                    <?php echo date('Y年n月j日(D)', strtotime($date)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">土日の朝9:00開始、45分間の面談です</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-calendar-plus me-1"></i>予約を作成
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($currentUser['user_type'] === 'consultant'): ?>
<!-- 承認モーダル (講師のみ) -->
<?php foreach ($appointments as $appointment): ?>
    <?php if ($appointment['status'] === 'pending'): ?>
    <div class="modal fade" id="approveModal<?php echo $appointment['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-success">予約承認</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="?action=approve">
                    <div class="modal-body">
                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                        
                        <div class="alert alert-info">
                            <strong>予約詳細:</strong><br>
                            日時: <?php echo date('Y年n月j日(D) H:i', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?><br>
                            受験生: <?php echo htmlspecialchars($appointment['candidate_name']); ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="meeting_url_<?php echo $appointment['id']; ?>" class="form-label">
                                <i class="fas fa-video me-1"></i>オンライン会議URL <span class="text-danger">*</span>
                            </label>
                            <input type="url" class="form-control" 
                                   id="meeting_url_<?php echo $appointment['id']; ?>" 
                                   name="meeting_url" 
                                   placeholder="https://meet.google.com/xxx-xxxx-xxx" 
                                   required>
                            <div class="form-text">
                                Google Meet、Zoom、Teams等のURLを入力してください
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                        <button type="submit" class="btn btn-success">承認する</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- 拒否確認モーダル -->
    <div class="modal fade" id="rejectModal<?php echo $appointment['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">予約拒否</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <i class="fas fa-exclamation-triangle text-danger fa-3x mb-3"></i>
                    <p><strong>この予約を拒否しますか？</strong></p>
                    <p class="text-muted small">拒否後は取り消しできません</p>
                    
                    <div class="alert alert-info text-start">
                        <strong>予約詳細:</strong><br>
                        日時: <?php echo date('Y年n月j日(D) H:i', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?><br>
                        受験生: <?php echo htmlspecialchars($appointment['candidate_name']); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">キャンセル</button>
                    <form method="POST" action="?action=reject" style="display: inline;">
                        <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times me-1"></i>拒否する
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endforeach; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>