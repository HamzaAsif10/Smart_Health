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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_name = mysqli_real_escape_string($conn, trim($_POST['patient_name']));
    $age          = intval($_POST['age']);
    $gender       = $_POST['gender'];
    $contact      = mysqli_real_escape_string($conn, trim($_POST['contact']));
    $diagnosis    = mysqli_real_escape_string($conn, trim($_POST['diagnosis']));
    $start_date   = $_POST['start_date'];
    $end_date     = $_POST['end_date'];

    $medicines    = $_POST['medicine_name'] ?? [];
    $dosages      = $_POST['dosage'] ?? [];
    $time_slots   = $_POST['time_slot'] ?? [];

    if (!$patient_name || !$age || !$gender || !$contact || !$diagnosis || !$start_date || !$end_date) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        // Prepare medicines array
        $med_array = [];
        foreach ($medicines as $i => $med_name) {
            $med_name = trim($med_name);
            $dosage   = trim($dosages[$i] ?? '');
            $slots    = $time_slots[$i] ?? [];
            if ($med_name && $dosage) {
                $med_array[] = [
                    'medicine' => $med_name,
                    'dosage' => $dosage,
                    'time_slot' => $slots
                ];
            }
        }

        $med_json = mysqli_real_escape_string($conn, json_encode($med_array));

        // Insert into guest_medical_records
        $sql = "INSERT INTO guest_medical_records 
                (doctor_id, patient_name, age, gender, contact, diagnosis, start_date, end_date, medicines, created_at) 
                VALUES 
                ($doctor_id, '$patient_name', $age, '$gender', '$contact', '$diagnosis', '$start_date', '$end_date', '$med_json', NOW())";
        mysqli_query($conn, $sql);

        $_SESSION['success'] = "Guest prescription added successfully.";
        header("Location: guest_list.php");
        exit;
    }
}
?>


<?php include "../includes/header.php"; ?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row mb-3">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Add Guest Prescription</li>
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
                        <div class="card-body p-4">
                            <h3 class="fs-4 mb-4">Guest Prescription Form</h3>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Patient*</label>
                                    <input type="text" class="form-control" name="patient_name" placeholder="Patient name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Age*</label>
                                    <input type="number" class="form-control" name="age" placeholder="Age" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Gender*</label>
                                    <select class="form-select" name="gender" required>
                                        <option value="">-- Select Gender --</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Contact*</label>
                                    <input type="text" class="form-control" name="contact" placeholder="Contact" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label>Diagnosis*</label>
                                <textarea class="form-control" name="diagnosis" rows="3" placeholder="Diagnosis" required></textarea>
                            </div>

                            <div id="medicines-wrapper">
                                <div class="medicine-row row mb-3 align-items-center">
                                    <div class="col-md-4">
                                        <input type="text" name="medicine_name[]" class="form-control" placeholder="Medicine Name" required>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="text" name="dosage[]" class="form-control" placeholder="Dosage" required>
                                    </div>
                                    <div class="col-md-4">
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

                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label>Start Date*</label>
                                    <input type="date" class="form-control" name="start_date" required>
                                </div>
                                <div class="col-md-6">
                                    <label>End Date*</label>
                                    <input type="date" class="form-control" name="end_date" required>
                                </div>
                            </div>

                        </div>

                        <div class="card-footer p-4 text-end">
                            <button type="submit" class="btn btn-primary">Add Prescription</button>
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

    attachRowEvents(document.querySelector('.medicine-row'));
</script>

<?php include "../includes/footer.php"; ?>