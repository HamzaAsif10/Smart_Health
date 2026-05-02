<?php
session_start();

/* Logged in user */
if (isset($_SESSION['user_id'], $_SESSION['role'])) {

    if ($_SESSION['role'] === 'doctor') {
        header("Location: doctor/dashboard.php");
        exit;
    }

    if ($_SESSION['role'] === 'patient') {
        header("Location: patient/dashboard.php");
        exit;
    }
}

/* Not logged in */
header("Location: auth/login.php");
exit;
