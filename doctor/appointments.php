<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requireDoctor();

include "../includes/message.php";
include "../includes/header.php";

/* =========================
   GET LOGGED-IN DOCTOR
========================= */
$user_id = (int) $_SESSION['user_id'];

$doc_res = mysqli_query(
    $conn,
    "SELECT id FROM doctors WHERE user_id = $user_id LIMIT 1"
);

$doctor = mysqli_fetch_assoc($doc_res);

if (!$doctor) {
    $_SESSION['warning'] = "Please complete your profile before accessing appointments.";
    header("Location: dashboard.php");
    exit;
}

$doctor_id = (int) $doctor['id'];

/* =========================
   HANDLE APPROVE / REJECT
========================= */
if (isset($_GET['id'], $_GET['action'])) {

    $appointment_id = (int) $_GET['id'];
    $action = $_GET['action'];

    $check = mysqli_query(
        $conn,
        "SELECT id FROM appointments 
         WHERE id = $appointment_id 
         AND doctor_id = $doctor_id 
         LIMIT 1"
    );

    if (mysqli_num_rows($check) !== 1) {
        $_SESSION['error'] = "Appointment not found or not assigned to you.";
        header("Location: appointments.php");
        exit;
    }

    if ($action === 'approve') {
        $status = 'Approved';
    } elseif ($action === 'reject') {
        $status = 'Rejected';
    } else {
        header("Location: appointments.php");
        exit;
    }

    mysqli_query(
        $conn,
        "UPDATE appointments 
         SET status = '$status' 
         WHERE id = $appointment_id 
         AND doctor_id = $doctor_id"
    );

    $_SESSION['success'] = "Appointment $status successfully.";
    header("Location: appointments.php");
    exit;
}

/* =========================
   SEARCH + PAGINATION
========================= */
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page   = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$page   = ($page < 1) ? 1 : $page;

$limit  = 5;
$offset = ($page - 1) * $limit;

/* =========================
   COUNT TOTAL RECORDS
========================= */
$count_sql = "
    SELECT COUNT(DISTINCT a.id) AS total
    FROM appointments a
    INNER JOIN patients p ON a.patient_id = p.id
    INNER JOIN users u ON p.user_id = u.id
    WHERE a.doctor_id = $doctor_id
";

if ($search !== '') {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $count_sql .= " AND (u.name LIKE '%$search_safe%' OR u.email LIKE '%$search_safe%')";
}

$count_res = mysqli_query($conn, $count_sql);
$total_rows = mysqli_fetch_assoc($count_res)['total'];
$total_pages = ceil($total_rows / $limit);

/* =========================
   FETCH APPOINTMENTS
========================= */
$sql = "
    SELECT 
        a.id,
        a.appointment_date,
        a.problem,
        a.status,
        p.id AS patient_id,
        p.profile_image,
        u.name AS patient_name,
        u.email,
        pr.prescription_id
    FROM appointments a
    INNER JOIN patients p ON a.patient_id = p.id
    INNER JOIN users u ON p.user_id = u.id
    LEFT JOIN prescriptions pr
        ON pr.patient_id = p.id
        AND pr.doctor_id = $doctor_id
    WHERE a.doctor_id = $doctor_id
";

if ($search !== '') {
    $sql .= " AND (u.name LIKE '%$search_safe%' OR u.email LIKE '%$search_safe%')";
}

$sql .= "
    GROUP BY a.id
    ORDER BY a.appointment_date ASC
    LIMIT $limit OFFSET $offset
";

$appointments = mysqli_query($conn, $sql);
?>

<section class="section-5 bg-2">
    <div class="container py-5">

        <!-- Breadcrumb -->
        <div class="row mb-3">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3">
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
                <?php include "../doctor/sidebar.php"; ?>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <?php displayMessage(); ?>
                <div class="card border-0 shadow">
                    <div class="card-body p-4">

                        <h3 class="fs-4 mb-4">Patient Appointments</h3>

                        <!-- Search Form -->
                        <form method="get" class="mb-3 d-flex">
                            <input type="text" name="search" class="form-control me-2" placeholder="Search by Name or Email" value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-primary">Search</button>
                        </form>

                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Patient</th>
                                    <th>Email</th>
                                    <th>Appointment Date</th>
                                    <th>Problem</th>
                                    <th>Prescription</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($appointments) > 0): ?>
                                    <?php $i = 1;
                                    while ($row = mysqli_fetch_assoc($appointments)): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td>
                                                <?php
                                                if (!empty($row['profile_image']) && file_exists("../assets/images/patients/" . $row['profile_image'])) {
                                                    $img = "../assets/images/patients/" . $row['profile_image'];
                                                } else {
                                                    $img = "../assets/images/avatar7.png";
                                                }
                                                ?>
                                                <div class="d-flex align-items-center gap-1">
                                                    <img src="<?= $img ?>"
                                                        alt="Patient"
                                                        class="rounded-circle"
                                                        style="width:50px; height:50px;
                                                        object-fit: cover;">
                                                    <span><?= htmlspecialchars($row['patient_name']) ?></span>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($row['email']) ?></td>
                                            <td><?= date('d-m-Y h:i A', strtotime($row['appointment_date'])) ?></td>
                                            <td><?= htmlspecialchars($row['problem']) ?></td>
                                            <td>
                                                <?php if ($row['status'] === 'Approved'): ?>

                                                    <?php if ($row['prescription_id']): ?>
                                                        <a href="view_prescription.php?prescription_id=<?= $row['prescription_id'] ?>"
                                                            class="btn btn-info btn-sm">View</a>
                                                    <?php else: ?>
                                                        <a href="add_prescription.php?appointment_id=<?= $row['id'] ?>"
                                                            class="btn btn-primary btn-sm">Add</a>
                                                    <?php endif; ?>

                                                <?php else: ?>
                                                    <p class="text-muted">Not allowed</p>
                                                <?php endif; ?>
                                            </td>


                                            <td>
                                                <?php if ($row['status'] === 'Pending'): ?>
                                                    <div class="d-flex gap-2">
                                                        <a href="appointments.php?id=<?= $row['id'] ?>&action=approve"
                                                            class="btn btn-success btn-sm">Approve</a>

                                                        <a href="appointments.php?id=<?= $row['id'] ?>&action=reject"
                                                            class="btn btn-danger btn-sm">Reject</a>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="badge bg-info"><?= htmlspecialchars($row['status']) ?></span>
                                                <?php endif; ?>
                                            </td>



                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            No appointments found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <?php if ($total_pages > 1): ?>
                            <nav class="mt-3">
                                <ul class="pagination justify-content-center">

                                    <!-- Previous -->
                                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                        <a class="page-link"
                                            href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">
                                            Previous
                                        </a>
                                    </li>

                                    <!-- Page Numbers -->
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                                            <a class="page-link"
                                                href="?page=<?= $i ?>&search=<?= urlencode($search) ?>">
                                                <?= $i ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <!-- Next -->
                                    <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                                        <a class="page-link"
                                            href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">
                                            Next
                                        </a>
                                    </li>

                                </ul>
                            </nav>
                        <?php endif; ?>


                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<?php include "../includes/footer.php"; ?>