<?php
session_start();
require "../config/database_connection.php";
require "../includes/auth.php";

redirectIfLoggedIn();

// Handle login
if (isset($_POST['login'])) {

    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $_SESSION['error'] = "Please enter email and password";
    } else {

        // Fetch user
        $query = "SELECT id, name, password, role FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) === 1) {

            $user = mysqli_fetch_assoc($result);

            if (password_verify($password, $user['password'])) {

                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['role']    = $user['role'];

                // Redirect by role
                if ($user['role'] === 'doctor') {
                    header("Location: ../doctor/dashboard.php");
                } else {
                    header("Location: ../patient/dashboard.php");
                }
                exit;
            } else {
                $_SESSION['error'] = "Invalid login credentials";
            }
        } else {
            $_SESSION['error'] = "Invalid login credentials";
        }
    }
}
?>

<?php include "../includes/header.php"; ?>

<section class="section-5">
    <div class="container my-5">
        <div class="py-lg-2">&nbsp;</div>

        <?php
        include "../includes/message.php";
        displayMessage();
        ?>

        <div class="row d-flex justify-content-center">
            <div class="col-md-5">
                <div class="card shadow border-0 p-5">
                    <h1 class="h3">Login</h1>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="" class="mb-2">Email*</label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="example@example.com">
                        </div>
                        <div class="mb-3">
                            <label for="" class="mb-2">Password*</label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Enter Password">
                        </div>
                        <div class="justify-content-between d-flex">
                            <button name="login" class="btn btn-primary mt-2" type="submit">Login</button>
                            <a href="#" class="mt-3">Forgot Password?</a>
                        </div>
                    </form>
                </div>
                <div class="mt-4 text-center">
                    <p>Do not have an account? <a href="register.php">Register</a></p>
                </div>
            </div>
        </div>
        <div class="py-lg-5">&nbsp;</div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>