<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requirePatient(); // only Patient allowed
include "../includes/header.php";
include "../includes/message.php";

$user_id = $_SESSION['user_id'];

/* =========================
   CHECK PATIENT PROFILE COMPLETION
========================= */
$profile_check = mysqli_query($conn, "
    SELECT phone, age, gender, date_of_birth
    FROM patients
    WHERE user_id = $user_id
    LIMIT 1
");

$profile = mysqli_fetch_assoc($profile_check);

if (
    !$profile ||
    empty($profile['phone']) ||
    empty($profile['age']) ||
    empty($profile['gender']) ||
    empty($profile['date_of_birth'])
) {
    $_SESSION['warning'] = "Please complete your profile before booking an appointment.";
    header("Location: dashboard.php");
    exit;
}


/* Get patient id */
$patient_res = mysqli_query($conn, "SELECT id FROM patients WHERE user_id = $user_id");
$patient = mysqli_fetch_assoc($patient_res);
$patient_id = $patient['id'];

/* Handle form submit */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = intval($_POST['doctor_id']);
    $appointment_date = $_POST['appointment_date'];
    $problem = mysqli_real_escape_string($conn, trim($_POST['problem']));

    if (empty($doctor_id) || empty($appointment_date) || empty($problem)) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        mysqli_query($conn, "
            INSERT INTO appointments (patient_id, doctor_id, appointment_date, problem)
            VALUES ($patient_id, $doctor_id, '$appointment_date', '$problem')
        ");

        $_SESSION['success'] = "Appointment booked successfully.";
        header("Location: appointments.php");
        exit;
    }
}

/* Fetch doctors */
$doctors = mysqli_query($conn, "
    SELECT d.id, d.specialization, u.name
    FROM doctors d
    INNER JOIN users u ON d.user_id = u.id
");
?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Add Appointment</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3">
                <?php include "../patient/sidebar.php"; ?>
            </div>

            <div class="col-lg-9">
                <?php displayMessage(); ?>

                <div class="card border-0 shadow mb-4">
                    <form method="post">
                        <div class="card-body p-4">
                            <h3 class="fs-4 mb-4">Add Appointment</h3>

                            <div class="mb-4">
                                <label class="mb-2">Select Doctor *</label>
                                <select class="form-select" name="doctor_id" required>
                                    <option value="">-- Select Doctor --</option>
                                    <?php while ($doc = mysqli_fetch_assoc($doctors)): ?>
                                        <option value="<?= $doc['id']; ?>">
                                            <?= htmlspecialchars($doc['name']); ?> (<?= htmlspecialchars($doc['specialization']); ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="mb-2">Appointment Date & Time *</label>
                                <input type="datetime-local" class="form-control" name="appointment_date" required>
                            </div>

                            <div class="mb-4">
                                <label class="mb-2">Problem / Reason *</label>
                                <textarea class="form-control" name="problem" rows="4" required></textarea>
                            </div>
                        </div>

                        <div class="card-footer p-4">
                            <button type="submit" class="btn btn-primary">
                                Book Appointment
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>