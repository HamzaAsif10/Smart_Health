<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requireDoctor();
include "../includes/message.php";

/* Get logged-in doctor ID */
$user_id = $_SESSION['user_id'];
$doc_res = mysqli_query($conn, "SELECT id FROM doctors WHERE user_id = $user_id LIMIT 1");
if (mysqli_num_rows($doc_res) < 1) die("Doctor profile not found.");
$doctor = mysqli_fetch_assoc($doc_res);
$doctor_id = $doctor['id'];

/* Handle Delete */
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    mysqli_query($conn, "DELETE FROM guest_medical_records WHERE guest_record_id = $delete_id AND doctor_id = $doctor_id");
    $_SESSION['success'] = "Guest record deleted successfully.";
    header("Location: guest_list.php");
    exit;
}

/* Fetch guest patients for this doctor */
$res = mysqli_query($conn, "
    SELECT * FROM guest_medical_records
    WHERE doctor_id = $doctor_id
    ORDER BY created_at DESC
");
?>

<?php include "../includes/header.php"; ?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row mb-3">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active">Guest Patients</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3"><?php include "../doctor/sidebar.php"; ?></div>

            <div class="col-lg-9">
                <?php displayMessage(); ?>

                <div class="card border-0 shadow">
                    <div class="card-body p-4">
                        <h3 class="fs-4 mb-4">Guest Patients List</h3>

                        <?php if (mysqli_num_rows($res) > 0): ?>
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Patient Name</th>
                                        <th>Age</th>
                                        <th>Gender</th>
                                        <th>Duration</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1;
                                    while ($row = mysqli_fetch_assoc($res)): ?>
                                        <tr>
                                            <td><?= $i++ ?></td>
                                            <td><?= htmlspecialchars($row['patient_name']) ?></td>
                                            <td><?= htmlspecialchars($row['age']) ?></td>
                                            <td><?= htmlspecialchars($row['gender']) ?></td>
                                            <td><?= date('d-m-Y', strtotime($row['start_date'])) ?> to <?= date('d-m-Y', strtotime($row['end_date'])) ?></td>
                                            <td>
                                                <a href="view_guest.php?guest_record_id=<?= $row['guest_record_id'] ?>"
                                                    class="btn btn-sm btn-info">
                                                    View
                                                </a>
                                                <a href="guest_list.php?delete_id=<?= $row['guest_record_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this prescription?')">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-center">No guest patients found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>