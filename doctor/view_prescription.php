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

$user_id = (int) $_SESSION['user_id'];

/* =========================
   GET DOCTOR ID
========================= */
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
   CHECK PRESCRIPTION ID
========================= */
if (!isset($_GET['prescription_id']) || empty($_GET['prescription_id'])) {
    $_SESSION['error'] = "Prescription ID missing.";
    header("Location: prescription_list.php");
    exit;
}

$prescription_id = (int) $_GET['prescription_id'];

/* =========================
   FETCH PRESCRIPTION
========================= */
$pres_res = mysqli_query(
    $conn,
    "SELECT p.*, u.name AS patient_name
     FROM prescriptions p
     INNER JOIN patients pt ON p.patient_id = pt.id
     INNER JOIN users u ON pt.user_id = u.id
     WHERE p.prescription_id = $prescription_id
     AND p.doctor_id = $doctor_id
     LIMIT 1"
);

if (mysqli_num_rows($pres_res) !== 1) {
    $_SESSION['error'] = "Prescription not found or access denied.";
    header("Location: prescription_list.php");
    exit;
}

$prescription = mysqli_fetch_assoc($pres_res);

/* =========================
   FETCH MEDICINES
========================= */
$medicines = [];

$medicines_res = mysqli_query(
    $conn,
    "SELECT * FROM prescription_medicines
     WHERE prescription_id = $prescription_id"
);

while ($row = mysqli_fetch_assoc($medicines_res)) {
    $row['time_slots'] = explode(",", $row['time_slots']);
    $medicines[] = $row;
}
?>


<!-- PRINT CSS -->
<style>
    /* PRINT MODE */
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

        /* Hide buttons inside print-area */
        .print-area .btn {
            display: none !important;
        }
    }
</style>


<?php include "../includes/header.php"; ?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item"><a href="view_prescriptions.php">Prescriptions</a></li>
                        <li class="breadcrumb-item active">View Prescription</li>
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
                            <h3 class="fs-4 mb-4">Prescription Details</h3>

                            <table class="table table-bordered">
                                <tr>
                                    <th>Patient Name</th>
                                    <td><?= htmlspecialchars($prescription['patient_name']) ?></td>
                                </tr>
                                <tr>
                                    <th>Start Date</th>
                                    <td><?= date('d-m-Y', strtotime($prescription['start_date'])) ?></td>
                                </tr>
                                <tr>
                                    <th>End Date</th>
                                    <td><?= date('d-m-Y', strtotime($prescription['end_date'])) ?></td>
                                </tr>
                                <tr>
                                    <th>Created At</th>
                                    <td><?= date('d-m-Y H:i:s', strtotime($prescription['created_at'])) ?></td>
                                </tr>
                            </table>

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
                                    <?php foreach ($medicines as $i => $med): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><?= htmlspecialchars($med['medicine_name']) ?></td>
                                            <td><?= htmlspecialchars($med['dosage']) ?></td>
                                            <td><?= htmlspecialchars(implode(", ", $med['time_slots'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($medicines)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center">No medicines found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>

                            <div class="text-end mt-3">
                                <a href="edit_prescription.php?id=<?= $prescription['prescription_id'] ?>" class="btn btn-warning">Edit Prescription</a>
                                <!-- PDF Button -->
                                <a onclick="window.print()" class="btn btn-danger btn-sm">Download PDF</a>
                                <a href="appointments.php" class="btn btn-secondary">Back to List</a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>