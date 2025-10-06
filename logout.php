<?php 
require_once 'includes/auth.php';

$auth = new Auth();
$result = $auth->logout();

$_SESSION['success_message'] = $result['message'];
header('Location: index.php');
exit;
?>