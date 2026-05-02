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

/* Get appointment ID from URL */
$appointment_id = isset($_GET['appointment_id']) ? intval($_GET['appointment_id']) : 0;
if ($appointment_id <= 0) die("Appointment not specified.");

/* Fetch appointment with patient info */
$appointment_res = mysqli_query($conn, "
    SELECT a.*, p.id AS patient_id, u.name, u.email
    FROM appointments a
    INNER JOIN patients p ON a.patient_id = p.id
    INNER JOIN users u ON p.user_id = u.id
    WHERE a.id = $appointment_id AND a.doctor_id = $doctor_id
");

if (mysqli_num_rows($appointment_res) !== 1) die("Appointment not found.");
$appointment = mysqli_fetch_assoc($appointment_res);

/* Handle form submission */
if (isset($_POST['add_prescription'])) {

    $start_date = $_POST['start_date'];
    $end_date   = $_POST['end_date'];
    $medicine_names = $_POST['medicine_name'];
    $dosages       = $_POST['dosage'];
    $time_slots    = $_POST['time_slot'];

    if (empty($start_date) || empty($end_date) || empty($medicine_names)) {
        $_SESSION['error'] = "Please fill all required fields.";
    } else {
        $all_success = true;
        $patient_id = $appointment['patient_id'];

        // Insert prescription
        $sql_pres = "INSERT INTO prescriptions (patient_id, doctor_id, start_date, end_date) 
                     VALUES ('$patient_id', '$doctor_id', '$start_date', '$end_date')";
        $res_pres = mysqli_query($conn, $sql_pres);

        if ($res_pres) {
            $prescription_id = mysqli_insert_id($conn);

            foreach ($medicine_names as $index => $medicine) {
                $medicine = trim($medicine);
                $dosage   = trim($dosages[$index]);
                $slots    = isset($time_slots[$index]) ? $time_slots[$index] : [];

                if (empty($medicine) || empty($dosage) || empty($slots)) {
                    $all_success = false;
                    continue;
                }

                $slots_str = implode(",", $slots);

                $sql_med = "INSERT INTO prescription_medicines (prescription_id, medicine_name, dosage, time_slots) 
                            VALUES ('$prescription_id', '$medicine', '$dosage', '$slots_str')";
                if (!mysqli_query($conn, $sql_med)) $all_success = false;
            }

            $_SESSION['success'] = $all_success ? "Prescription added successfully." : "Some medicines were incomplete or failed to save.";
        } else {
            $_SESSION['error'] = "Failed to create prescription.";
        }

        header("Location: appointments.php");
        exit;
    }
}
?>

<?php include "../includes/header.php"; ?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Add Prescription</li>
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
                            <h3 class="fs-4 mb-4">Prescription Details</h3>

                            <input type="hidden" name="patient_id" value="<?= $appointment['patient_id'] ?>">

                            <div class="mb-3">
                                <label>Patient</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($appointment['name']) ?> (<?= htmlspecialchars($appointment['email']) ?>)" readonly>
                            </div>

                            <div id="medicines-wrapper">
                                <div class="medicine-row row mb-3 align-items-center">
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <input type="text" name="medicine_name[]" class="form-control" placeholder="Medicine Name" required>
                                    </div>
                                    <div class="col-md-3 mb-2 mb-md-0">
                                        <input type="text" name="dosage[]" class="form-control" placeholder="Dosage" required>
                                    </div>
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="checkbox" name="time_slot[0][]" value="Morning">
                                            <label class="form-check-label">Morning</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="checkbox" name="time_slot[0][]" value="Afternoon">
                                            <label class="form-check-label">Afternoon</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="checkbox" name="time_slot[0][]" value="Evening">
                                            <label class="form-check-label">Evening</label>
                                        </div>
                                    </div>
                                    <div class="col-md-1 d-flex justify-content-center">
                                        <button type="button" class="btn btn-success btn-sm add-medicine me-1">+</button>
                                        <button type="button" class="btn btn-danger btn-sm remove-medicine d-none">×</button>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Start Date*</label>
                                    <input type="date" name="start_date" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">End Date*</label>
                                    <input type="date" name="end_date" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer p-4 text-end">
                            <button type="submit" name="add_prescription" class="btn btn-primary">Add Prescription</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
let medicineIndex = 1;

function attachRowEvents(row) {
    const addBtn = row.querySelector('.add-medicine');
    const removeBtn = row.querySelector('.remove-medicine');

    addBtn.addEventListener('click', function() {
        const wrapper = document.getElementById('medicines-wrapper');
        const newRow = row.cloneNode(true);

        newRow.querySelectorAll('input').forEach(input => {
            if(input.type==='text') input.value='';
            if(input.type==='checkbox') input.checked=false;
        });

        newRow.querySelectorAll('input[type=checkbox]').forEach(cb=>{
            cb.name=`time_slot[${medicineIndex}][]`;
        });

        newRow.querySelector('.remove-medicine').classList.remove('d-none');
        attachRowEvents(newRow);
        wrapper.appendChild(newRow);
        medicineIndex++;
    });

    removeBtn.addEventListener('click', function() {
        const wrapper = document.getElementById('medicines-wrapper');
        if(wrapper.querySelectorAll('.medicine-row').length>1) row.remove();
    });
}

attachRowEvents(document.querySelector('.medicine-row'));
</script>

<?php include "../includes/footer.php"; ?>
