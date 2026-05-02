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
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Prescription ID not specified.";
    header("Location: prescription_list.php");
    exit;
}

$prescription_id = (int) $_GET['id'];

/* =========================
   HANDLE UPDATE
========================= */
if (isset($_POST['update_prescription'])) {

    $patient_id     = (int) $_POST['patient_id'];
    $start_date     = $_POST['start_date'];
    $end_date       = $_POST['end_date'];
    $medicine_names = $_POST['medicine_name'] ?? [];
    $dosages        = $_POST['dosage'] ?? [];
    $time_slots     = $_POST['time_slot'] ?? [];

    if (empty($patient_id) || empty($start_date) || empty($end_date) || empty($medicine_names)) {
        $_SESSION['error'] = "Please fill all required fields.";
    } else {

        $all_success = true;

        /* Update prescription */
        $res_pres = mysqli_query(
            $conn,
            "UPDATE prescriptions
             SET patient_id = $patient_id,
                 start_date = '$start_date',
                 end_date   = '$end_date'
             WHERE prescription_id = $prescription_id
             AND doctor_id = $doctor_id"
        );

        if ($res_pres) {

            /* Remove old medicines */
            mysqli_query(
                $conn,
                "DELETE FROM prescription_medicines
                 WHERE prescription_id = $prescription_id"
            );

            /* Insert updated medicines */
            foreach ($medicine_names as $index => $medicine) {

                $medicine = trim($medicine);
                $dosage   = trim($dosages[$index] ?? '');
                $slots    = $time_slots[$index] ?? [];

                if ($medicine === '' || $dosage === '' || empty($slots)) {
                    $all_success = false;
                    continue;
                }

                $slots_str = implode(",", $slots);

                $res_med = mysqli_query(
                    $conn,
                    "INSERT INTO prescription_medicines
                     (prescription_id, medicine_name, dosage, time_slots)
                     VALUES
                     ($prescription_id, '$medicine', '$dosage', '$slots_str')"
                );

                if (!$res_med) {
                    $all_success = false;
                }
            }

            $_SESSION[$all_success ? 'success' : 'error'] =
                $all_success
                ? "Prescription updated successfully."
                : "Some medicines were incomplete or failed to save.";
        } else {
            $_SESSION['error'] = "Failed to update prescription.";
        }

        header("Location: view_prescription.php?prescription_id=$prescription_id");
        exit;
    }
}

/* =========================
   FETCH PRESCRIPTION
========================= */
$pres_res = mysqli_query(
    $conn,
    "SELECT *
     FROM prescriptions
     WHERE prescription_id = $prescription_id
     AND doctor_id = $doctor_id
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
    "SELECT *
     FROM prescription_medicines
     WHERE prescription_id = $prescription_id"
);

while ($row = mysqli_fetch_assoc($medicines_res)) {
    $row['time_slots'] = explode(",", $row['time_slots']);
    $medicines[] = $row;
}

/* =========================
   FETCH PATIENTS
========================= */
$patients_result = mysqli_query(
    $conn,
    "SELECT p.id, u.name
     FROM patients p
     INNER JOIN users u ON p.user_id = u.id
     ORDER BY u.name ASC"
);
?>


<?php include "../includes/header.php"; ?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Edit Prescription</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3">
                <?php include "../doctor/sidebar.php"; ?>
            </div>

            <div class="col-lg-9">
                <?php displayMessage(); ?>

                <form method="post">
                    <div class="card border-0 shadow mb-4">
                        <div class="card-body p-4">
                            <h3 class="fs-4 mb-4">Edit Prescription</h3>

                            <!-- Patient -->
                            <div class="mb-4">
                                <label class="form-label">Select Patient*</label>
                                <select name="patient_id" class="form-select" required>
                                    <option value="">-- Select Patient --</option>
                                    <?php while ($row = mysqli_fetch_assoc($patients_result)): ?>
                                        <option value="<?= $row['id'] ?>" <?= ($row['id'] == $prescription['patient_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($row['name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <!-- Medicines -->
                            <div id="medicines-wrapper">
                                <?php foreach ($medicines as $i => $med): ?>
                                    <div class="medicine-row row mb-3 align-items-center">
                                        <div class="col-md-4 mb-2 mb-md-0">
                                            <input type="text" name="medicine_name[]" class="form-control" value="<?= htmlspecialchars($med['medicine_name']) ?>" required>
                                        </div>
                                        <div class="col-md-3 mb-2 mb-md-0">
                                            <input type="text" name="dosage[]" class="form-control" value="<?= htmlspecialchars($med['dosage']) ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-2 mb-md-0">
                                            <?php foreach (['Morning', 'Afternoon', 'Evening'] as $slot): ?>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" name="time_slot[<?= $i ?>][]" value="<?= $slot ?>"
                                                        <?= in_array($slot, $med['time_slots']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label"><?= $slot ?></label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="col-md-1 d-flex justify-content-center">
                                            <button type="button" class="btn btn-success btn-sm add-medicine me-1">+</button>
                                            <button type="button" class="btn btn-danger btn-sm remove-medicine <?= $i == 0 ? 'd-none' : '' ?>">×</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Dates -->
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Start Date*</label>
                                    <input type="date" name="start_date" class="form-control" value="<?= $prescription['start_date'] ?>" required>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">End Date*</label>
                                    <input type="date" name="end_date" class="form-control" value="<?= $prescription['end_date'] ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer p-4 text-end">
                            <a href="appointments.php" class="btn btn-secondary">Back</a>
                            <button type="submit" name="update_prescription" class="btn btn-primary">Update Prescription</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
    let medicineIndex = <?= count($medicines) ?>;

    function attachRowEvents(row) {
        const addBtn = row.querySelector('.add-medicine');
        const removeBtn = row.querySelector('.remove-medicine');

        addBtn.addEventListener('click', function() {
            const wrapper = document.getElementById('medicines-wrapper');
            const newRow = row.cloneNode(true);

            newRow.querySelectorAll('input').forEach(input => {
                if (input.type === 'text') input.value = '';
                if (input.type === 'checkbox') input.checked = false;
            });

            newRow.querySelectorAll('input[type=checkbox]').forEach(cb => {
                cb.name = `time_slot[${medicineIndex}][]`;
            });

            newRow.querySelector('.remove-medicine').classList.remove('d-none');

            attachRowEvents(newRow);
            wrapper.appendChild(newRow);
            medicineIndex++;
        });

        removeBtn.addEventListener('click', function() {
            const wrapper = document.getElementById('medicines-wrapper');
            if (wrapper.querySelectorAll('.medicine-row').length > 1) row.remove();
        });
    }

    document.querySelectorAll('.medicine-row').forEach(row => attachRowEvents(row));
</script>

<?php include "../includes/footer.php"; ?>