
<?php
include __DIR__ . "/../includes/db.php";

session_start();

$message = "";
$success_message = "";

if (isset($_GET['registered']) && $_GET['registered'] == 'success') {
    $success_message = "Registration successful! You can now login.";
}

if (isset($_POST['login'])) {

    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 1) {

        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            header("Location: ../dashboard.php");
            exit();

        } else {
            $message = "Invalid email or password!";
        }

    } else {
        $message = "Invalid email or password!";
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>SpendSmart - Login</title>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f3f0fa;
        }

        .brand {
            color: #71619f;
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

        .register-link {
            color: #71619f;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="container min-vh-100 d-flex justify-content-center align-items-center py-4">

        <div class="card shadow-sm border-0 rounded-3 p-4 p-md-5 w-100" style="max-width: 450px;">

            <div class="text-center mb-4">
                <h2 class="brand fw-bold">SpendSmart</h2>
                <p class="text-muted">Login to manage your daily expenses</p>
            </div>

            <?php if ($success_message != "") { ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php } ?>

            <?php if ($message != "") { ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Address</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="Enter your email" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" name="login" class="btn btn-purple w-100 py-2">
                    Login
                </button>

            </form>

            <p class="text-center text-muted mt-4 mb-0">
                Don't have an account?
                <a href="register.php" class="register-link fw-semibold">Register here</a>
            </p>

        </div>

    </div>

</body>
</html>
