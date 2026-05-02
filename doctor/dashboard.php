<?php
require "../includes/auth.php";
require "../config/database_connection.php";
requireDoctor();

include "../includes/header.php";
include "../includes/message.php";

/* Logged-in user */
$user_id = $_SESSION['user_id'];

/* =========================
   HANDLE UPDATE FORM
========================= */

if (isset($_POST['update_profile'])) {

    $name = trim($_POST['name']);
    $specialization = trim($_POST['specialization']);
    $phone = trim($_POST['phone']);

    /* Update user name */
    $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
    $stmt->bind_param("si", $name, $user_id);
    $stmt->execute();
    $stmt->close();

    /* Check if doctor row exists */
    $check = $conn->prepare("SELECT id FROM doctors WHERE user_id = ?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $doctor_row = $check->get_result()->fetch_assoc();
    $check->close();

    if ($doctor_row) {
        /* Update doctor profile */
        $stmt = $conn->prepare("
            UPDATE doctors 
            SET specialization = ?, phone = ?
            WHERE user_id = ?
        ");
        $stmt->bind_param("ssi", $specialization, $phone, $user_id);
        $stmt->execute();
        $stmt->close();
    } else {
        /* Insert doctor profile */
        $stmt = $conn->prepare("
            INSERT INTO doctors (user_id, specialization, phone)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $user_id, $specialization, $phone);
        $stmt->execute();
        $stmt->close();
    }

    $_SESSION['success'] = "Profile updated successfully.";
    header("Location: dashboard.php");
    exit;
}

/* =========================
   FETCH PROFILE DATA
========================= */
$stmt = $conn->prepare("
    SELECT 
        u.name,
        u.email,
        d.specialization,
        d.phone
    FROM users u
    LEFT JOIN doctors d ON d.user_id = u.id
    WHERE u.id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* Safe defaults (prevents warnings) */
$doctor = $doctor ?: [];
$doctor['name'] = $doctor['name'] ?? '';
$doctor['email'] = $doctor['email'] ?? '';
$doctor['specialization'] = $doctor['specialization'] ?? '';
$doctor['phone'] = $doctor['phone'] ?? '';
?>

<section class="section-5 bg-2">
    <div class="container py-5">
         <div class="row">
            <div class="col">
                <nav aria-label="breadcrumb" class="rounded-3 p-3 mb-4">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">profile</li>
                    </ol>
                </nav>
            </div>
        </div>
        <div class="row">

            <!-- Sidebar -->
            <div class="col-lg-3">
                <?php include "../doctor/sidebar.php"; ?>
            </div>

            <!-- Content -->
            <div class="col-lg-9">
                <?php displayMessage(); ?>

                <div class="card border-0 shadow">
                    <form method="post">
                        <div class="card-body p-4">

                            <h3 class="mb-4">My Profile</h3>

                            <div class="mb-3">
                                <label>Name *</label>
                                <input type="text"
                                    name="name"
                                    class="form-control"
                                    value="<?= htmlspecialchars($doctor['name']) ?>"
                                    required>
                            </div>

                            <div class="mb-3">
                                <label>Email</label>
                                <input type="email"
                                    class="form-control"
                                    value="<?= htmlspecialchars($doctor['email']) ?>"
                                    readonly>
                            </div>

                            <div class="mb-3">
                                <label>Specialization</label>
                                <input type="text"
                                    name="specialization"
                                    class="form-control"
                                    value="<?= htmlspecialchars($doctor['specialization']) ?>">
                            </div>

                            <div class="mb-3">
                                <label>Phone</label>
                                <input type="text"
                                    name="phone"
                                    class="form-control"
                                    value="<?= htmlspecialchars($doctor['phone']) ?>">
                            </div>

                        </div>

                        <div class="card-footer p-3 text-end">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                Update Profile
                            </button>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>