<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requirePatient();
include "../includes/header.php";
include "../includes/message.php";

$user_id = $_SESSION['user_id'];
$appointment_id = $_GET['id'];

/* Get patient id */
$patient_res = mysqli_query($conn, "SELECT id FROM patients WHERE user_id = $user_id");
$patient = mysqli_fetch_assoc($patient_res);
$patient_id = $patient['id'];

/* Fetch appointment */
$appointment_res = mysqli_query($conn, "
    SELECT * FROM appointments 
    WHERE id = $appointment_id AND patient_id = $patient_id
");
$appointment = mysqli_fetch_assoc($appointment_res);

if (!$appointment) {
    die("Invalid appointment");
}

/* Fetch doctors */
$doctors = mysqli_query($conn, "
    SELECT d.id, u.name, d.specialization
    FROM doctors d
    INNER JOIN users u ON d.user_id = u.id
");

/* Update appointment */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = $_POST['doctor_id'];
    $date = $_POST['appointment_date'];
    $problem = mysqli_real_escape_string($conn, $_POST['problem']);

    mysqli_query($conn, "
        UPDATE appointments SET
            doctor_id = $doctor_id,
            appointment_date = '$date',
            problem = '$problem'
        WHERE id = $appointment_id AND patient_id = $patient_id
    ");

    $_SESSION['success'] = "Appointment updated successfully.";
    header("Location: appointments.php");
    exit;
}
?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Edit Appointment</li>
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
                <div class="card shadow">
                    <div class="card-body">

                        <h3>Edit Appointment</h3>

                        <form method="post">

                            <div class="mb-3">
                                <label>Doctor*</label>
                                <select name="doctor_id" class="form-select" required>
                                    <?php while ($doc = mysqli_fetch_assoc($doctors)): ?>
                                        <option value="<?= $doc['id'] ?>"
                                            <?= $doc['id'] == $appointment['doctor_id'] ? 'selected' : '' ?>>
                                            <?= $doc['name'] ?> (<?= $doc['specialization'] ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label>Date & Time*</label>
                                <input type="datetime-local"
                                    name="appointment_date"
                                    class="form-control"
                                    value="<?= date('Y-m-d\TH:i', strtotime($appointment['appointment_date'])) ?>"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label>Problem*</label>
                                <textarea name="problem" class="form-control" required><?= htmlspecialchars($appointment['problem']) ?></textarea>
                            </div>

                            <button class="btn btn-primary">Update Appointment</button>
                            <a href="appointments.php" class="btn btn-secondary">Back</a>

                        </form>

                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>