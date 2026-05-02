<?php

$profile_img = "../assets/images/avatar7.png"; // default

// Fetch profile image safely
$img_res = mysqli_query(
    $conn,
    "SELECT profile_image FROM doctors WHERE user_id = $user_id LIMIT 1"
);

if ($img_res && mysqli_num_rows($img_res) === 1) {
    $img_row = mysqli_fetch_assoc($img_res);
    if (!empty($img_row['profile_image'])) {
        $profile_img = "../assets/images/doctors/" . $img_row['profile_image'];
    }
}

// Handle upload
if (isset($_POST['upload_profile']) && isset($_FILES['profile_image'])) {

    $file = $_FILES['profile_image'];

    if ($file['error'] === 0) {

        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_ext)) {

            $upload_dir = "../assets/images/doctors/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Get old image
            $old_res = mysqli_query($conn, "
                SELECT profile_image 
                FROM doctors 
                WHERE user_id = $user_id
                LIMIT 1
            ");
            $old = mysqli_fetch_assoc($old_res);

            if (!empty($old['profile_image'])) {
                $old_path = $upload_dir . $old['profile_image'];
                if (file_exists($old_path)) {
                    unlink($old_path);
                }
            }

            // New filename
            $new_name = "doctor_" . $user_id . "_" . time() . "." . $ext;
            $destination = $upload_dir . $new_name;

            if (move_uploaded_file($file['tmp_name'], $destination)) {

                mysqli_query($conn, "
                    UPDATE doctors 
                    SET profile_image = '$new_name'
                    WHERE user_id = $user_id
                ");

                $_SESSION['success'] = "Profile picture updated successfully.";
            } else {
                $_SESSION['error'] = "Image upload failed.";
            }
        } else {
            $_SESSION['error'] = "Only JPG, JPEG, PNG, WEBP images allowed.";
        }
    } else {
        $_SESSION['error'] = "Invalid image file.";
    }

    header("Location: dashboard.php");
    exit;
}
?>


<div class="card border-0 shadow mb-4 p-3">
    <div class="s-body text-center mt-3">

        <img src="<?= htmlspecialchars($profile_img); ?>"
            class="rounded-circle"
            style="width:150px; height:150px; object-fit:cover; object-position: top;">


        <h5 class="mt-3 pb-0">Dr. <?php echo $_SESSION['name']; ?></h5>
        <p class="text-muted mb-1 fs-6"><?php echo $_SESSION['role']; ?></p>
        <div class="d-flex justify-content-center mb-2">
            <button data-bs-toggle="modal" data-bs-target="#exampleModal" type="button" class="btn btn-primary">Change Profile Picture</button>
        </div>
        <!-- Modal -->
        <div class="modal fade" id="exampleModal" tabindex="-1">
            <div class="modal-dialog">
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-content">

                        <div class="modal-header">
                            <h5 class="modal-title">Change Profile Picture</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">
                            <input
                                type="file"
                                name="profile_image"
                                class="form-control"
                                accept="image/*"
                                required>
                        </div>

                        <div class="modal-footer">
                            <button
                                type="submit"
                                name="upload_profile"
                                class="btn btn-primary">
                                Upload
                            </button>
                        </div>

                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<div class="card account-nav border-0 shadow mb-4 mb-lg-0">
    <div class="card-body p-0">
        <ul class="list-group list-group-flush ">
            <li class="list-group-item d-flex justify-content-between p-3">
                <a class="{{ Request::is('account/profile') ? 'light-green' : '' }}" href="dashboard.php">Account Settings</a>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                <a class="{{ Request::is('account/my-jobs') ? 'light-green' : '' }}" href="appointments.php">View Appointments</a>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                <a class="{{ Request::is('account/create-job') ? 'light-green' : '' }}" href="add_guest_prescription.php">Add guest Prescription</a>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                <a class="{{ Request::is('account/create-job') ? 'light-green' : '' }}" href="guest_list.php">Guest Prescriptions</a>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                <a href="../auth/logout.php">Logout</a>
            </li>
        </ul>
    </div>
</div>