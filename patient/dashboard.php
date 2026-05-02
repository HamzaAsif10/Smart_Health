<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requirePatient(); // only Patient allowed
include "../includes/header.php";
include "../includes/message.php";

$user_id = $_SESSION['user_id'];

// Handle form submission
if (isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $age = mysqli_real_escape_string($conn, trim($_POST['age']));
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $date_of_birth = mysqli_real_escape_string($conn, $_POST['date_of_birth']);

    if (empty($name) || empty($phone) || empty($age) || empty($gender) || empty($date_of_birth)) {
        $_SESSION['error'] = "All fields are required.";
    } else {
        // Check if patient row exists
        $check = mysqli_query($conn, "SELECT id FROM patients WHERE user_id = $user_id");
        if (mysqli_num_rows($check) > 0) {
            // Update existing patient
            $update = mysqli_query($conn, "
                UPDATE patients SET 
                    phone='$phone',
                    age='$age',
                    gender='$gender',
                    date_of_birth='$date_of_birth'
                WHERE user_id=$user_id
            ");
            $_SESSION['success'] = "Profile updated successfully.";
        } else {
            // Insert new patient
            $insert = mysqli_query($conn, "
                INSERT INTO patients (user_id, phone, age, gender, date_of_birth)
                VALUES ($user_id, '$phone', '$age', '$gender', '$date_of_birth')
            ");
            $_SESSION['success'] = "Profile created successfully.";
        }

        // Update user name
        mysqli_query($conn, "UPDATE users SET name='$name' WHERE id=$user_id");

        header("Location: dashboard.php");
        exit;
    }
}


// Fetch patient info
$sql = "
    SELECT 
        users.name,
        users.email,
        patients.phone,
        patients.age,
        patients.gender,
        patients.date_of_birth
    FROM users
    LEFT JOIN patients ON patients.user_id = users.id
    WHERE users.id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patient = $result->fetch_assoc();
$stmt->close();

// Default values if patient row does not exist
if (!$patient) {
    $patient = [
        'name' => '',
        'email' => '',
        'phone' => '',
        'age' => '',
        'gender' => '',
        'date_of_birth' => ''
    ];
}
?>

<section class="section-5 bg-2">
    <div class="container py-5">
        <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">My Profile</li>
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
                    <form action="" method="post">
                        <div class="card-body p-4">
                            <h3 class="fs-4 mb-3">My Profile</h3>

                            <div class="mb-4">
                                <label class="mb-2">Name*</label>
                                <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($patient['name']); ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="mb-2">Email*</label>
                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($patient['email']); ?>" readonly>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="mb-2">Phone*</label>
                                    <input type="number" class="form-control" name="phone" value="<?= htmlspecialchars($patient['phone']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="mb-2">Age*</label>
                                    <input type="number" class="form-control" name="age" value="<?= htmlspecialchars($patient['age']); ?>" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="mb-2">Date of Birth*</label>
                                <input type="date" class="form-control" name="date_of_birth" value="<?= htmlspecialchars($patient['date_of_birth']); ?>" required>
                            </div>

                            <div class="mb-4">
                                <label class="mb-2">Gender*</label>
                                <select class="form-select" name="gender" required>
                                    <option value="">-- Select Gender --</option>
                                    <option value="Male" <?= $patient['gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= $patient['gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                                </select>
                            </div>
                        </div>

                        <div class="card-footer p-4">
                            <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>