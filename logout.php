<?php
// 1. Access the current session
session_start();

// 2. Clear all session variables (name, email, etc.)
$_SESSION = array();

// 3. If it's desired to kill the session, also delete the session cookie.
if (ini_get("session_use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Destroy the session on the server
session_destroy();

// 5. Redirect the user to the homepage or login page
header("Location: index.php");
exit();
?>