<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect logged-in users away from login/register page
function redirectIfLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        if ($_SESSION['role'] === 'doctor') {
            header("Location: ../doctor/dashboard.php");
            exit;
        } else {
            header("Location: ../patient/dashboard.php");
            exit;
        }
    }
}

// Redirect guests away from dashboard pages
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please login first.";
        header("Location: ../auth/login.php");
        exit;
    }
}

/* doctor only */
function requireDoctor() {
    requireLogin();
    if ($_SESSION['role'] !== 'doctor') {
        $_SESSION['error'] = "Unauthorized Access";
        header("Location: ../auth/login.php");
        exit;
    }
}

/* patient only */
function requirePatient() {
    requireLogin();
    if ($_SESSION['role'] !== 'patient') {
        $_SESSION['error'] = "Unauthorized Access";
        header("Location: ../auth/login.php");
        exit;
    }
}