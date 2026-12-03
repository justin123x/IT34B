<?php
require_once 'config/config.php';


if(isset($_SESSION['user_id'])){
    header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
    exit;
}

$error=''; 

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if(loginUser($pdo,$login,$password)){
        echo 'Location: ' . BASE_URL . '/app/' .$_SESSION['user_role'] . '/index.php';
        header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
        exit;
    }

$error = 'Invalid login credentials';

 if ($login==='' || $password ===''){
    // Log incomplete login attempt
    logActivity($pdo,null,'$login','failed');

 }else{
    
    if(loginUser($pdo,$login,$password)){
        //Log complete login attempt
        logActivity(
        $pdo,$_SESSION['user_id'],
        $_SESSION['user_email'],
        'login',
        'success');
        echo 'Location: ' . BASE_URL . '/app/' .$_SESSION['user_role'] . '/index.php';
        header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
        exit;
    }

 }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <form method="POST">
        <label>Username or Email</label>
        <input type="text"
               name="login"
               >
        <br>
        <br>
        <label>Password</label>
        <input type="password"
               name="password"
               >
        <br>
        <button type="submit">Sign In</button>
    </form>

    <!-- ADD THIS OUTSIDE THE FORM -->
    <hr>
    <a href="<?= BASE_URL ?>/auth/google-redirect.php"
       style="display:inline-block;padding:10px 16px;background:#4285F4;color:#fff;
              text-decoration:none;border-radius:4px;">
        Sign in with Google
    </a>

    <!-- Show error if Google login failed -->
    <?php if (($_GET['error'] ?? '') === 'oauth'): ?>
        <p style="color:red;">Google sign-in failed. Please try again.</p>
    <?php endif; ?>
</body>
</html>