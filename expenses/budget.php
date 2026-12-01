
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include "../includes/db.php";

$user_id = $_SESSION['user_id'];
$message = "";

$pocket_money = "";
$monthly_budget = "";
$previous_savings = "";

$month = date('n');
$year = date('Y');

if (isset($_POST['save_budget'])) {

    $pocket_money = (float)$_POST['pocket_money'];
    $monthly_budget = (float)$_POST['monthly_budget'];
    $previous_savings = isset($_POST['previous_savings']) && $_POST['previous_savings'] !== ""
        ? (float)$_POST['previous_savings']
        : 0;

    $month = (int)$_POST['month'];
    $year = (int)$_POST['year'];

    $check_query = "SELECT id FROM budgets
                    WHERE user_id = ? AND month = ? AND year = ?";

    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "iii", $user_id, $month, $year);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $exists = mysqli_num_rows($result) > 0;

    mysqli_stmt_close($stmt);

    if ($exists) {

        $update_query = "UPDATE budgets
                         SET pocket_money = ?,
                             monthly_budget = ?,
                             previous_savings = ?
                         WHERE user_id = ? AND month = ? AND year = ?";

        $stmt = mysqli_prepare($conn, $update_query);

        mysqli_stmt_bind_param(
            $stmt,
            "dddiii",
            $pocket_money,
            $monthly_budget,
            $previous_savings,
            $user_id,
            $month,
            $year
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } else {

        $insert_query = "INSERT INTO budgets
                         (user_id, pocket_money, monthly_budget, previous_savings, month, year)
                         VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $insert_query);

        mysqli_stmt_bind_param(
            $stmt,
            "idddii",
            $user_id,
            $pocket_money,
            $monthly_budget,
            $previous_savings,
            $month,
            $year
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    $message = "Budget saved successfully!";

} else {

    if (isset($_GET['month']) && isset($_GET['year'])) {
        $month = (int)$_GET['month'];
        $year = (int)$_GET['year'];
    }

    $fetch_query = "SELECT pocket_money, monthly_budget, previous_savings
                    FROM budgets
                    WHERE user_id = ? AND month = ? AND year = ?
                    ORDER BY id DESC LIMIT 1";

    $stmt = mysqli_prepare($conn, $fetch_query);
    mysqli_stmt_bind_param($stmt, "iii", $user_id, $month, $year);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($budget = mysqli_fetch_assoc($result)) {
        $pocket_money = $budget['pocket_money'];
        $monthly_budget = $budget['monthly_budget'];
        $previous_savings = $budget['previous_savings'];
    }

    mysqli_stmt_close($stmt);
}

$months = [
    1 => "January",
    2 => "February",
    3 => "March",
    4 => "April",
    5 => "May",
    6 => "June",
    7 => "July",
    8 => "August",
    9 => "September",
    10 => "October",
    11 => "November",
    12 => "December"
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Budget - SpendSmart</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f3f0fa;
        }

        .brand {
            color: #71619f;
            font-weight: bold;
        }

        .budget-card {
            max-width: 480px;
            width: 100%;
            border: none;
            border-radius: 12px;
        }

        .btn-purple {
            background-color: #71619f;
            color: white;
            border: none;
        }

        .btn-purple:hover {
            background-color: #594981;
            color: white;
        }

        .btn-outline-purple {
            color: #71619f;
            border: 1px solid #71619f;
        }

        .btn-outline-purple:hover {
            background-color: #71619f;
            color: white;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #8170b5;
            box-shadow: 0 0 0 0.2rem rgba(113, 97, 159, 0.15);
        }

        .back-link {
            color: #71619f;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="container min-vh-100 d-flex justify-content-center align-items-center py-4">

        <div class="card budget-card shadow-sm p-4 p-md-5">

            <div class="text-center mb-4">
                <h2 class="brand">SpendSmart</h2>
                <h5 class="fw-semibold mt-3">Set Monthly Budget</h5>
                <p class="text-muted">
                    Plan your money and manage your expenses wisely.
                </p>
            </div>

            <?php if ($message != "") { ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <form method="POST">

                <div class="row mb-3">

                    <div class="col-6">
                        <label class="form-label fw-semibold">Month</label>

                        <select name="month"
                                class="form-select"
                                onchange="loadBudget()"
                                id="month"
                                required>

                            <?php foreach ($months as $number => $name) { ?>
                                <option value="<?php echo $number; ?>"
                                    <?php if ($month == $number) echo "selected"; ?>>
                                    <?php echo $name; ?>
                                </option>
                            <?php } ?>

                        </select>
                    </div>

                    <div class="col-6">
                        <label class="form-label fw-semibold">Year</label>

                        <select name="year"
                                class="form-select"
                                onchange="loadBudget()"
                                id="year"
                                required>

                            <?php
                            $current_year = date('Y');

                            for ($y = $current_year - 2; $y <= $current_year + 2; $y++) {
                            ?>
                                <option value="<?php echo $y; ?>"
                                    <?php if ($year == $y) echo "selected"; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php } ?>

                        </select>
                    </div>

                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Pocket Money (₹)
                    </label>

                    <input type="number"
                           name="pocket_money"
                           class="form-control"
                           placeholder="Enter your pocket money"
                           min="0"
                           step="0.01"
                           value="<?php echo htmlspecialchars((string)$pocket_money); ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">
                        Monthly Budget (₹)
                    </label>

                    <input type="number"
                           name="monthly_budget"
                           class="form-control"
                           placeholder="Enter your monthly budget"
                           min="0.01"
                           step="0.01"
                           value="<?php echo htmlspecialchars((string)$monthly_budget); ?>"
                           required>
                </div>

                <div class="mb-3">

                    <button type="button"
                            class="btn btn-outline-purple w-100"
                            id="savingsButton"
                            onclick="toggleSavings()">
                        + Add Previous Month Savings
                    </button>

                </div>

                <div class="mb-4"
                     id="savingsField"
                     style="<?php echo ((float)$previous_savings > 0) ? 'display:block;' : 'display:none;'; ?>">

                    <label class="form-label fw-semibold">
                        Previous Month Savings (₹)
                    </label>

                    <input type="number"
                           name="previous_savings"
                           id="previousSavings"
                           class="form-control"
                           placeholder="Enter actual savings from previous months"
                           min="0"
                           step="0.01"
                           value="<?php echo htmlspecialchars((string)$previous_savings); ?>">

                    <small class="text-muted">
                        Enter only the money you actually saved. Leave it empty if you have no previous savings.
                    </small>

                </div>

                <button type="submit"
                        name="save_budget"
                        class="btn btn-purple w-100 py-2">
                    Save Budget
                </button>

            </form>

            <div class="text-center mt-4">
                <a href="../dashboard.php" class="back-link fw-semibold">
                    Back to Dashboard
                </a>
            </div>

        </div>

    </div>

    <script>
        function loadBudget() {
            const month = document.getElementById("month").value;
            const year = document.getElementById("year").value;

            window.location.href =
                "budget.php?month=" + month + "&year=" + year;
        }

        function toggleSavings() {
            const field = document.getElementById("savingsField");
            const button = document.getElementById("savingsButton");

            if (field.style.display === "none") {
                field.style.display = "block";
                button.innerText = "− Remove Previous Month Savings";
            } else {
                field.style.display = "none";
                document.getElementById("previousSavings").value = "";
                button.innerText = "+ Add Previous Month Savings";
            }
        }

        if (parseFloat(document.getElementById("previousSavings").value) > 0) {
            document.getElementById("savingsButton").innerText =
                "− Remove Previous Month Savings";
        }
    </script>

</body>
</html>
