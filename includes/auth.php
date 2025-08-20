<?php
function sanitize_input($data) {
    global $conn;
    return htmlspecialchars(stripslashes(trim($conn->real_escape_string($data))));
}

function authorize($required_level) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: ../login.php?error=session_expired");
        exit;
    }
    
    if ($_SESSION['level'] !== $required_level) {
        header("Location: ../unauthorized.php");
        exit;
    }
}
?>