<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requirePatient();

$user_id = $_SESSION['user_id'];
$appointment_id = $_GET['id'];

/* Get patient id */
$patient_res = mysqli_query($conn, "SELECT id FROM patients WHERE user_id = $user_id");
$patient = mysqli_fetch_assoc($patient_res);
$patient_id = $patient['id'];

/* Delete only patient's own appointment */
mysqli_query($conn, "
    DELETE FROM appointments 
    WHERE id = $appointment_id AND patient_id = $patient_id
");

$_SESSION['success'] = "Appointment cancelled successfully.";
header("Location: appointments.php");
exit;
