<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requirePatient();
include "../includes/header.php";
include "../includes/message.php";

$user_id = $_SESSION['user_id'];

/* Get patient id */
$patient_res = mysqli_query($conn, "SELECT id FROM patients WHERE user_id = $user_id");
$patient = mysqli_fetch_assoc($patient_res);
$patient_id = $patient['id'];

/* Pagination setup */
$limit = 5; // records per page
$page  = isset($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

/* Total records */
$total_res = mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM appointments 
    WHERE patient_id = $patient_id
");
$total_row = mysqli_fetch_assoc($total_res);
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $limit);

/* Fetch appointments with pagination */
$appointments = mysqli_query($conn, "
    SELECT a.id, a.appointment_date, a.problem, a.status,
           u.name AS doctor_name, d.specialization
    FROM appointments a
    INNER JOIN doctors d ON a.doctor_id = d.id
    INNER JOIN users u ON d.user_id = u.id
    WHERE a.patient_id = $patient_id
    ORDER BY a.appointment_date DESC
    LIMIT $limit OFFSET $offset
");
?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Appointments</li>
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
                <?php displayMessage(); ?>

                <div class="card shadow">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3>My Appointments</h3>
                            <a href="add_appointment.php" class="btn btn-primary btn-sm">+ Add Appointment</a>
                        </div>

                        <?php if (mysqli_num_rows($appointments) == 0): ?>
                            <p class="text-muted">No appointments found.</p>
                        <?php else: ?>
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Doctor</th>
                                        <th>Specialization</th>
                                        <th>Date & Time</th>
                                        <th>Problem</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($appointments)): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                                            <td><?= htmlspecialchars($row['specialization']) ?></td>
                                            <td><?= date('d-m-Y h:i A', strtotime($row['appointment_date'])) ?></td>
                                            <td><?= htmlspecialchars($row['problem']) ?></td>
                                            <td>
                                                <?php if ($row['status'] === 'Pending'): ?>
                                                    <span class="badge bg-warning text-dark">Pending</span>
                                                <?php elseif ($row['status'] === 'Approved'): ?>
                                                    <span class="badge bg-success">Approved</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Rejected</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($row['status'] === 'Pending'): ?>
                                                    <a href="edit_appointment.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                                    <a href="delete_appointment.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No actions</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <nav>
                                    <ul class="pagination justify-content-center mt-3">
                                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>

                        <?php endif; ?>

                    </div>
                </div>
            </div>

        </div>

</section>

<?php include "../includes/footer.php"; ?>