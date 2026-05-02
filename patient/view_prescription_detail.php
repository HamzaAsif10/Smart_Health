<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requirePatient();
include "../includes/header.php";

$prescription_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

/* Verify prescription belongs to patient */
$sql = "
    SELECT p.start_date, p.end_date, u.name AS doctor_name
    FROM prescriptions p
    INNER JOIN doctors d ON p.doctor_id = d.id
    INNER JOIN users u ON d.user_id = u.id
    INNER JOIN patients pt ON p.patient_id = pt.id
    WHERE p.prescription_id = $prescription_id
    AND pt.user_id = $user_id
";
$res = mysqli_query($conn, $sql);
$prescription = mysqli_fetch_assoc($res);

if (!$prescription) {
    die("Invalid Prescription");
}

/* Medicines */
$med_sql = "
    SELECT medicine_name, dosage, time_slots
    FROM prescription_medicines
    WHERE prescription_id = $prescription_id
";
$medicines = mysqli_query($conn, $med_sql);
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

<section class="section-5 bg-2">
    <div class="container py-5">
         <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">View Prescription</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">

            <!-- Sidebar -->
            <div class="col-lg-3">
                <?php include "../patient/sidebar.php"; ?>
            </div>

            <!-- Content -->
            <div class="col-lg-9">
                <div class="print-area">
                    <div class="card shadow">
                        <div class="card-body">

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h3>Prescription Details</h3>

                                <!-- PDF Button -->
                                <button onclick="window.print()" class="btn btn-danger btn-sm">
                                    Download PDF
                                </button>
                            </div>

                            <p><strong>Doctor:</strong> <?= htmlspecialchars($prescription['doctor_name']) ?></p>
                            <p><strong>Duration:</strong>
                                <?= date('d-m-Y', strtotime($prescription['start_date'])) ?> →
                                <?= date('d-m-Y', strtotime($prescription['end_date'])) ?>
                            </p>

                            <hr>

                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Medicine</th>
                                        <th>Dosage</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($medicines)): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['medicine_name']) ?></td>
                                            <td><?= htmlspecialchars($row['dosage']) ?></td>
                                            <td><?= htmlspecialchars($row['time_slots']) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>

                            <a href="view_prescriptions.php" class="btn btn-secondary mt-3">Back</a>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>