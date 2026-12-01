
<?php
include __DIR__ . "/../includes/db.php";

$message = "";
$message_type = "";

if (isset($_POST['register'])) {

    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password != $confirm_password) {

        $message = "Passwords do not match!";
        $message_type = "danger";

    } else {

        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {

            $message = "Email already registered!";
            $message_type = "warning";

        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (name, email, password)
                    VALUES (?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $name,
                $email,
                $hashed_password
            );

          if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);
    mysqli_stmt_close($check);

    header("Location: login.php?registered=success");
    exit();

}  else {

                $message = "Registration failed!";
                $message_type = "danger";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>SpendSmart - Register</title>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f3f0fa;
            min-height: 100vh;
        }

        .register-card {
            max-width: 450px;
            width: 100%;
            border: none;
            border-radius: 12px;
        }

        .brand {
            color: #71619f;
            font-weight: bold;
        }

        .btn-purple {
            background-color: #71619f;
            color: white;
        }

        .btn-purple:hover {
            background-color: #594981;
            color: white;
        }

        .form-control:focus {
            border-color: #8170b5;
            box-shadow: 0 0 0 0.2rem rgba(113, 97, 159, 0.15);
        }

        .login-link {
            color: #71619f;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="container min-vh-100 d-flex justify-content-center align-items-center py-4">

        <div class="card register-card shadow-sm p-4 p-md-5">

            <div class="text-center mb-4">

                <h2 class="brand">SpendSmart</h2>

                <p class="text-muted">
                    Create your account to manage your expenses
                </p>

            </div>

            <?php if ($message != "") { ?>

                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php } ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control"
                           placeholder="Enter your full name" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="Enter your email" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Create a password" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control"
                           placeholder="Confirm your password" required>
                </div>

                <button type="submit" name="register"
                        class="btn btn-purple w-100 py-2">
                    Create Account
                </button>

            </form>

            <p class="text-center text-muted mt-4 mb-0">
                Already have an account?
                <a href="login.php" class="login-link">Login here</a>
            </p>

        </div>

    </div>

</body>
</html>
