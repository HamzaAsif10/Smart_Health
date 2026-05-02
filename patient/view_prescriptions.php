<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requirePatient();
include "../includes/header.php";
include "../includes/message.php";

$user_id = $_SESSION['user_id'];

/* Get patient_id */
$patient_q = mysqli_query($conn, "SELECT id FROM patients WHERE user_id = $user_id");
$patient = mysqli_fetch_assoc($patient_q);
$patient_id = $patient['id'];

/* Fetch prescriptions */
$sql = "
    SELECT 
        p.prescription_id,
        p.start_date,
        p.end_date,
        p.created_at,
        u.name AS doctor_name
    FROM prescriptions p
    INNER JOIN doctors d ON p.doctor_id = d.id
    INNER JOIN users u ON d.user_id = u.id
    WHERE p.patient_id = $patient_id
    ORDER BY p.prescription_id DESC
";

$result = mysqli_query($conn, $sql);
?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Prescriptions</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-3">
                <?php include "../patient/sidebar.php"; ?>
            </div>

            <div class="col-lg-9">
                <div class="card shadow">
                    <div class="card-body">
                        <h3 class="mb-4">My Prescriptions</h3>

                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Doctor</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <?php $i = 1;
                                    while ($row = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                                            <td><?= date('d-m-Y', strtotime($row['start_date'])) ?></td>
                                            <td><?= date('d-m-Y', strtotime($row['end_date'])) ?></td>
                                            <td>
                                                <a href="view_prescription_detail.php?id=<?= $row['prescription_id'] ?>"
                                                    class="btn btn-info btn-sm">View</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">No prescriptions found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>