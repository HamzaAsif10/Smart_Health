<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requireDoctor();
include "../includes/message.php";

$user_id = $_SESSION['user_id'];

// Get logged-in doctor's ID
$doc_res = mysqli_query($conn, "SELECT id FROM doctors WHERE user_id = $user_id LIMIT 1");
if (mysqli_num_rows($doc_res) < 1) {
    $_SESSION['error'] = "Doctor profile not found.";
    header("Location: guest_list.php");
    exit;
}
$doctor = mysqli_fetch_assoc($doc_res);
$doctor_id = $doctor['id'];

// Check if guest_record_id is provided
if (!isset($_GET['guest_record_id'])) {
    $_SESSION['error'] = "Guest record not found.";
    header("Location: guest_list.php");
    exit;
}

$guest_id = intval($_GET['guest_record_id']);

// Fetch guest record
$check = mysqli_query($conn, "SELECT * FROM guest_medical_records WHERE guest_record_id = $guest_id AND doctor_id = $doctor_id LIMIT 1");
if (mysqli_num_rows($check) < 1) {
    $_SESSION['error'] = "Guest record not found or not authorized.";
    header("Location: guest_list.php");
    exit;
}

$guest = mysqli_fetch_assoc($check);

// Decode medicines JSON
$medicines = [];
if (!empty($guest['medicines'])) {
    $decoded = json_decode($guest['medicines'], true);
    if (is_array($decoded)) $medicines = $decoded;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_name = mysqli_real_escape_string($conn, trim($_POST['patient_name']));
    $age          = intval($_POST['age']);
    $gender       = $_POST['gender'];
    $contact      = mysqli_real_escape_string($conn, trim($_POST['contact']));
    $diagnosis    = mysqli_real_escape_string($conn, trim($_POST['diagnosis']));
    $start_date   = $_POST['start_date'];
    $end_date     = $_POST['end_date'];

    $med_names   = $_POST['medicine'] ?? [];
    $dosages     = $_POST['dosage'] ?? [];
    $time_slots  = $_POST['time_slot'] ?? [];

    if (!$patient_name || !$age || !$gender || !$contact || !$diagnosis || !$start_date || !$end_date) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        // Build medicines array
        $med_array = [];
        foreach ($med_names as $i => $med_name) {
            $med_array[] = [
                'medicine' => $med_name,
                'dosage'       => $dosages[$i] ?? '',
                'time_slot'    => $time_slots[$i] ?? []
            ];
        }
        $med_json = json_encode($med_array);

        // Update guest record
        $update_sql = "
            UPDATE guest_medical_records
            SET patient_name='$patient_name',
                age=$age,
                gender='$gender',
                contact='$contact',
                diagnosis='$diagnosis',
                start_date='$start_date',
                end_date='$end_date',
                medicines='$med_json'
            WHERE guest_record_id=$guest_id
            AND doctor_id=$doctor_id
        ";
        mysqli_query($conn, $update_sql);

        $_SESSION['success'] = "Guest record updated successfully.";
        header("Location: guest_list.php");
        exit;
    }
}

include "../includes/header.php";
?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Edit Guest Prescription</li>
                    </ol>
                </nav>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3"><?php include "../doctor/sidebar.php"; ?></div>

            <div class="col-lg-9">
                <?php displayMessage(); ?>

                <form method="post">
                    <div class="card border-0 shadow mb-4">
                        <div class="card-body card-form p-4">
                            <h3 class="fs-4 mb-4">Edit Guest Prescription</h3>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Patient*</label>
                                    <input type="text" class="form-control" name="patient_name" value="<?= htmlspecialchars($guest['patient_name']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Age*</label>
                                    <input type="number" class="form-control" name="age" value="<?= htmlspecialchars($guest['age']) ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Gender*</label>
                                    <select class="form-select" name="gender" required>
                                        <option value="">-- Select Gender --</option>
                                        <option value="Male" <?= $guest['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                        <option value="Female" <?= $guest['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Contact*</label>
                                    <input type="text" class="form-control" name="contact" value="<?= htmlspecialchars($guest['contact']) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label>Diagnosis*</label>
                                <textarea class="form-control" name="diagnosis" rows="3" required><?= htmlspecialchars($guest['diagnosis']) ?></textarea>
                            </div>

                            <div id="medicines-wrapper">
                                <?php if (!empty($medicines)): ?>
                                    <?php foreach ($medicines as $i => $med): ?>
                                        <div class="medicine-row row mb-3 align-items-center">
                                            <div class="col-md-4 mb-2 mb-md-0">
                                                <input type="text" name="medicine[]" class="form-control" placeholder="Medicine Name" value="<?= htmlspecialchars($med['medicine']) ?>" required>
                                            </div>
                                            <div class="col-md-3 mb-2 mb-md-0">
                                                <input type="text" name="dosage[]" class="form-control" placeholder="Dosage" value="<?= htmlspecialchars($med['dosage']) ?>" required>
                                            </div>
                                            <div class="col-md-4 mb-2 mb-md-0">
                                                <?php foreach (['Morning','Afternoon','Evening'] as $slot): ?>
                                                    <div class="form-check form-check-inline">
                                                        <input class="form-check-input" type="checkbox" name="time_slot[<?= $i ?>][]" value="<?= $slot ?>" <?= in_array($slot, $med['time_slot'] ?? []) ? 'checked' : '' ?>>
                                                        <label class="form-check-label"><?= $slot ?></label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="col-md-1 d-flex justify-content-center">
                                                <button type="button" class="btn btn-success btn-sm add-medicine me-1">+</button>
                                                <button type="button" class="btn btn-danger btn-sm remove-medicine <?= $i === 0 ? 'd-none' : '' ?>">×</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="medicine-row row mb-3 align-items-center">
                                        <div class="col-md-4 mb-2 mb-md-0">
                                            <input type="text" name="medicine[]" class="form-control" placeholder="Medicine Name" required>
                                        </div>
                                        <div class="col-md-3 mb-2 mb-md-0">
                                            <input type="text" name="dosage[]" class="form-control" placeholder="Dosage" required>
                                        </div>
                                        <div class="col-md-4 mb-2 mb-md-0">
                                            <?php foreach (['Morning','Afternoon','Evening'] as $slot): ?>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" name="time_slot[0][]" value="<?= $slot ?>">
                                                    <label class="form-check-label"><?= $slot ?></label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="col-md-1 d-flex justify-content-center">
                                            <button type="button" class="btn btn-success btn-sm add-medicine me-1">+</button>
                                            <button type="button" class="btn btn-danger btn-sm remove-medicine d-none">×</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label>Start Date*</label>
                                    <input type="date" name="start_date" class="form-control" value="<?= $guest['start_date'] ?>" required>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label>End Date*</label>
                                    <input type="date" name="end_date" class="form-control" value="<?= $guest['end_date'] ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer p-4 text-end">
                            <a href="guest_list.php" class="btn btn-secondary">Back</a>
                            <button type="submit" class="btn btn-primary">Update Prescription</button>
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
            if(input.type === 'text') input.value = '';
            if(input.type === 'checkbox') input.checked = false;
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
        if(wrapper.querySelectorAll('.medicine-row').length > 1) row.remove();
    });
}

document.querySelectorAll('.medicine-row').forEach(row => attachRowEvents(row));
</script>

<?php include "../includes/footer.php"; ?>
