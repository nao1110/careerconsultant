<?php 
require_once 'includes/auth.php';

$auth = new Auth();
$userType = $_GET['type'] ?? 'candidate';

if (!in_array($userType, ['candidate', 'consultant'])) {
    $userType = 'candidate';
}

// デモアカウントでログイン
$email = $userType === 'consultant' ? 'demo-consultant@example.com' : 'demo-candidate@example.com';
$password = 'demo1234';

$result = $auth->login($email, $password);
if ($result['success']) {
    $_SESSION['success_message'] = 'デモアカウントでログインしました。';
    header('Location: dashboard.php');
    exit;
} else {
    $_SESSION['error_message'] = 'デモログインに失敗しました。';
    header('Location: index.php');
    exit;
}
?>