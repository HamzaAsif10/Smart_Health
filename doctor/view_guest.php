<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requireDoctor();
include "../includes/message.php";

/* =========================
   CHECK LOGIN
========================= */
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please login to continue.";
    header("Location: ../auth/login.php");
    exit;
}

/* =========================
   GET DOCTOR ID
========================= */
$user_id = (int) $_SESSION['user_id'];

$doctor_res = mysqli_query(
    $conn,
    "SELECT id FROM doctors WHERE user_id = $user_id LIMIT 1"
);

if (mysqli_num_rows($doctor_res) !== 1) {
    $_SESSION['error'] = "Doctor profile not found.";
    header("Location: dashboard.php");
    exit;
}

$doctor = mysqli_fetch_assoc($doctor_res);
$doctor_id = (int) $doctor['id'];

/* =========================
   CHECK GUEST RECORD ID
========================= */
if (!isset($_GET['guest_record_id']) || empty($_GET['guest_record_id'])) {
    $_SESSION['error'] = "Guest record not specified.";
    header("Location: guest_list.php");
    exit;
}

$guest_record_id = (int) $_GET['guest_record_id'];

/* =========================
   FETCH GUEST RECORD
========================= */
$guest_res = mysqli_query(
    $conn,
    "SELECT *
     FROM guest_medical_records
     WHERE guest_record_id = $guest_record_id
     AND doctor_id = $doctor_id
     LIMIT 1"
);

if (mysqli_num_rows($guest_res) !== 1) {
    $_SESSION['error'] = "Guest record not found or access denied.";
    header("Location: guest_list.php");
    exit;
}

$guest = mysqli_fetch_assoc($guest_res);

/* =========================
   DECODE MEDICINES JSON
========================= */
$medicines = [];

if (!empty($guest['medicines'])) {
    $decoded = json_decode($guest['medicines'], true);
    if (is_array($decoded)) {
        $medicines = $decoded;
    }
}
?>


<!-- PRINT CSS -->
<style>
@media print {
    body * {
        visibility: hidden;
    }
    .print-area,
    .print-area * {
        visibility: visible;
    }
    .print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .print-area .btn {
        display: none !important;
    }
}
</style>

<?php include "../includes/header.php"; ?>

<section class="section-5 bg-2">
    <div class="container py-5">

        <!-- Breadcrumb -->
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item"><a href="guest_list.php">Guest Patients</a></li>
                        <li class="breadcrumb-item active">View Guest Record</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3">
                <?php include "../doctor/sidebar.php"; ?>
            </div>

            <div class="col-lg-9">
                <div class="print-area">
                <?php displayMessage(); ?>

                <div class="card border-0 shadow mb-4">
                    <div class="card-body p-4">
                        <h3 class="fs-4 mb-4">Guest Patient Prescription</h3>

                        <!-- Guest Details -->
                        <table class="table table-bordered">
                            <tr>
                                <th>Patient Name</th>
                                <td><?= htmlspecialchars($guest['patient_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Age</th>
                                <td><?= (int)$guest['age'] ?></td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?= htmlspecialchars($guest['gender']) ?></td>
                            </tr>
                            <tr>
                                <th>Contact</th>
                                <td><?= htmlspecialchars($guest['contact']) ?></td>
                            </tr>
                            <tr>
                                <th>Diagnosis</th>
                                <td><?= htmlspecialchars($guest['diagnosis']) ?></td>
                            </tr>
                            <tr>
                                <th>Start Date</th>
                                <td><?= date('d-m-Y', strtotime($guest['start_date'])) ?></td>
                            </tr>
                            <tr>
                                <th>End Date</th>
                                <td><?= date('d-m-Y', strtotime($guest['end_date'])) ?></td>
                            </tr>
                            <tr>
                                <th>Created At</th>
                                <td><?= date('d-m-Y H:i:s', strtotime($guest['created_at'])) ?></td>
                            </tr>
                        </table>

                        <!-- Medicines -->
                        <h4 class="mt-4">Medicines</h4>
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Medicine Name</th>
                                    <th>Dosage</th>
                                    <th>Time Slots</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($medicines)): ?>
                                    <?php foreach ($medicines as $i => $med): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><?= htmlspecialchars($med['medicine'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($med['dosage'] ?? '') ?></td>
                                            <td><?= htmlspecialchars(implode(", ", $med['time_slot'] ?? [])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No medicines found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <!-- Actions -->
                        <div class="text-end mt-3">
                            <a href="edit_guest.php?guest_record_id=<?= $guest['guest_record_id'] ?>" class="btn btn-warning">
                                Edit
                            </a>
                            <a onclick="window.print()" class="btn btn-danger btn-sm">
                                Download PDF
                            </a>
                            <a href="guest_list.php" class="btn btn-secondary">
                                Back to List
                            </a>
                        </div>

                    </div>
                </div>

                </div>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>
