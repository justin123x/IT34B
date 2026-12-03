<?php
require_once __DIR__ . '/../config/config.php';

// Debug
error_log("google-callback: session_id=" . session_id() . ", state=" . ($_SESSION['oauth_state'] ?? 'not set') . ", get_state=" . ($_GET['state'] ?? 'not set'));

// 1. Verify the state to prevent CSRF
$sessionState = $_SESSION['oauth_state'] ?? null;
$getState = $_GET['state'] ?? null;

if (!is_string($getState) || $getState === '' ||
    !is_string($sessionState) || $sessionState === '' ||
    !hash_equals($sessionState, $getState)) {
    unset($_SESSION['oauth_state']);
    header('Location: ' . BASE_URL . '/index.php?error=oauth');
    exit;
}
unset($_SESSION['oauth_state']);

if (empty($_GET['code'])) {
    header('Location: ' . BASE_URL . '/index.php?error=oauth');
    exit;
}

try {
    // 2. Exchange the code for a token

    $client = new Google_Client();
    $client->setClientId(GOOGLE_CLIENT_ID);
    $client->setClientSecret(GOOGLE_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_REDIRECT_URI);

    $client->authenticate($_GET['code']);
    $oauth2 = new Google_Service_Oauth2($client);
    $profile = $oauth2->userinfo->get();

    $googleId = $profile->getId();
    $email = $profile->getEmail();
    $name = $profile->getName() ?? 'google_user';
    $avatar = $profile->getPicture();
    $verified = $profile->getVerifiedEmail();

    if (empty($googleId) || empty($email) || !$verified) {
        throw new Exception('Google account email could not be verified');
    }

    $pdo->beginTransaction();

    // 4. Find existing user or link local account

    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_google_id = ? LIMIT 1');
    $stmt->execute([$googleId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $pdo->prepare('UPDATE users SET user_google_id = ?, user_auth_provider = ?, user_avatar_url = ? WHERE user_id = ?')
                ->execute([$googleId, 'google', $avatar, $user['user_id']]);
        }
    }

    // 5. Create a new user if they don't exist

    if (!$user) {
        $base = preg_replace('/[^a-z0-9_]/', '', strtolower($name)) ?: 'guser';
        $base = substr($base, 0, 14);
        $username = $base;
        for ($i = 1; ; $i++) {
            $chk = $pdo->prepare('SELECT 1 FROM users WHERE user_username = ? LIMIT 1');
            $chk->execute([$username]);
            if (!$chk->fetchColumn()) break;
            $username = $base . $i;
        }

        $pdo->prepare(
            'INSERT INTO users (user_email, user_username, user_google_id, user_auth_provider, user_avatar_url, user_role)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$email, $username, $googleId, 'google', $avatar, 'user']);

        $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
        $stmt->execute([$pdo->lastInsertId()]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$user) {
        throw new Exception('Failed to create or link user');
    }

    $pdo->commit();

    // 6. Log the user in

    $_SESSION['user_id']       = (int)$user['user_id'];
    $_SESSION['user_email']    = $user['user_email'];
    $_SESSION['user_username'] = $user['user_username'];
    $_SESSION['user_role']     = $user['user_role'];
    $_SESSION['session_id'] = startUserSession($pdo);
    session_regenerate_id(true);

    logActivity($pdo, $_SESSION['user_id'], $_SESSION['user_email'], 'login_success_google', 'success');

    // 7. Redirect to the dashboard

    header('Location: ' . BASE_URL . '/app/' . $_SESSION['user_role'] . '/index.php');
    exit;

} catch (Throwable $e) {
    error_log('Google OAuth error: ' . $e->getMessage());
    header('Location: ' . BASE_URL . '/index.php?error=oauth');
    exit;
}
