
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

include "includes/db.php";

$user_id = $_SESSION['user_id'];
$month = date('n');
$year = date('Y');

$pocket_money = 0;
$monthly_budget = 0;
$previous_savings = 0;
$total_expenses = 0;

$budget_query = "SELECT pocket_money, monthly_budget, previous_savings
                 FROM budgets
                 WHERE user_id = ? AND month = ? AND year = ?
                 ORDER BY id DESC LIMIT 1";

$stmt = mysqli_prepare($conn, $budget_query);
mysqli_stmt_bind_param($stmt, "iii", $user_id, $month, $year);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if ($budget = mysqli_fetch_assoc($result)) {
    $pocket_money = (float)$budget['pocket_money'];
    $monthly_budget = (float)$budget['monthly_budget'];
    $previous_savings = (float)$budget['previous_savings'];
}

mysqli_stmt_close($stmt);

$expense_query = "SELECT COALESCE(SUM(amount), 0) AS total
                  FROM expenses
                  WHERE user_id = ?
                  AND MONTH(expense_date) = ?
                  AND YEAR(expense_date) = ?";

$stmt = mysqli_prepare($conn, $expense_query);
mysqli_stmt_bind_param($stmt, "iii", $user_id, $month, $year);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

$total_expenses = (float)$row['total'];

mysqli_stmt_close($stmt);

$starting_balance = $pocket_money + $previous_savings;
$available_balance = $starting_balance - $total_expenses;
$remaining_monthly_budget = $monthly_budget - $total_expenses;

$budget_percentage = 0;

if ($monthly_budget > 0) {
    $budget_percentage = ($total_expenses / $monthly_budget) * 100;
}

$progress_width = min($budget_percentage, 100);

if ($monthly_budget <= 0) {
    $budget_status = "No monthly budget set. Please set your budget.";
    $alert_class = "alert-secondary";
    $progress_color = "bg-secondary";
} elseif ($budget_percentage > 100) {
    $budget_status = "You have exceeded your monthly budget!";
    $alert_class = "alert-danger";
    $progress_color = "bg-danger";
} elseif ($budget_percentage >= 80) {
    $budget_status = "Warning! You have used 80% or more of your monthly budget.";
    $alert_class = "alert-warning";
    $progress_color = "bg-warning";
} else {
    $budget_status = "Great! You are within your monthly budget.";
    $alert_class = "alert-success";
    $progress_color = "bg-success";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SpendSmart - Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f3f0fa;
        }

        .navbar {
            background-color: #71619f;
        }

        .navbar-brand {
            font-weight: bold;
            color: white;
        }

        .welcome {
            color: #514477;
        }

        .summary-card {
            border: none;
            border-radius: 12px;
            height: 100%;
        }

        .summary-card .card-body {
            padding: 24px;
        }

        .pocket-card {
            background-color: #eee9fa;
            color: #514477;
        }

        .budget-card {
            background-color: #e7f2ed;
            color: #356b51;
        }

        .expense-card {
            background-color: #fff0df;
            color: #94602c;
        }

        .balance-card {
            background-color: #e5edf8;
            color: #3f5f89;
        }

        .previous-card {
            background-color: #fceee5;
            color: #94602c;
        }

        .remaining-card {
            background-color: #e4f3e8;
            color: #356b51;
        }

        .summary-label {
            font-size: 15px;
            font-weight: 600;
        }

        .summary-amount {
            font-size: 26px;
            font-weight: bold;
            margin-top: 12px;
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

        .logout-btn {
            background-color: white;
            color: #71619f;
        }

        .logout-btn:hover {
            background-color: #eee9fa;
            color: #514477;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">SpendSmart</a>

            <a href="auth/logout.php" class="btn logout-btn btn-sm px-3">
                Logout
            </a>
        </div>
    </nav>

    <div class="container py-5">

        <div class="mb-4">
            <h2 class="welcome fw-bold">
                Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
            </h2>

            <p class="text-muted">
                Here's an overview of your finances this month.
            </p>
        </div>

        <div class="row g-4">

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card summary-card pocket-card shadow-sm">
                    <div class="card-body">
                        <p class="summary-label mb-0">Pocket Money</p>
                        <h3 class="summary-amount" id="pocketMoney">
                            ₹<?php echo number_format($pocket_money, 2); ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card summary-card budget-card shadow-sm">
                    <div class="card-body">
                        <p class="summary-label mb-0">Monthly Budget</p>
                        <h3 class="summary-amount" id="monthlyBudget">
                            ₹<?php echo number_format($monthly_budget, 2); ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card summary-card expense-card shadow-sm">
                    <div class="card-body">
                        <p class="summary-label mb-0">Total Expenses</p>
                        <h3 class="summary-amount" id="totalExpenses">
                            ₹<?php echo number_format($total_expenses, 2); ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card summary-card previous-card shadow-sm">
                    <div class="card-body">
                        <p class="summary-label mb-0">Previous Savings</p>
                        <h3 class="summary-amount" id="previousSavings">
                            ₹<?php echo number_format($previous_savings, 2); ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card summary-card balance-card shadow-sm">
                    <div class="card-body">
                        <p class="summary-label mb-0">Available Balance</p>
                        <h3 class="summary-amount" id="availableBalance">
                            ₹<?php echo number_format($available_balance, 2); ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card summary-card remaining-card shadow-sm">
                    <div class="card-body">
                        <p class="summary-label mb-0">Remaining Monthly Budget</p>
                        <h3 class="summary-amount" id="remainingMonthlyBudget">
                            ₹<?php echo number_format($remaining_monthly_budget, 2); ?>
                        </h3>
                    </div>
                </div>
            </div>

        </div>

        <div class="card border-0 shadow-sm rounded-3 mt-4">
            <div class="card-body p-4">

                <h5 class="fw-bold welcome mb-3">
                    Monthly Budget Status
                </h5>

                <div class="alert <?php echo $alert_class; ?>" id="budgetAlert">
                    <?php echo $budget_status; ?>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span>Budget Used</span>
                    <strong id="budgetPercentage">
                        <?php echo number_format($budget_percentage, 1); ?>%
                    </strong>
                </div>

                <div class="progress" style="height: 18px;">
                    <div class="progress-bar <?php echo $progress_color; ?>"
                         id="budgetProgress"
                         role="progressbar"
                         style="width: <?php echo $progress_width; ?>%;"
                         aria-valuenow="<?php echo $progress_width; ?>"
                         aria-valuemin="0"
                         aria-valuemax="100">
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-2 text-muted">
                    <small id="budgetSpent">
                        Spent: ₹<?php echo number_format($total_expenses, 2); ?>
                    </small>

                    <small id="budgetLimit">
                        Budget: ₹<?php echo number_format($monthly_budget, 2); ?>
                    </small>
                </div>

            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mt-4">
            <div class="card-body p-4">
                <h5 class="fw-bold welcome">Manage Your Budget</h5>

                <p class="text-muted mb-3">
                    Set your monthly budget and add your previous savings.
                </p>

                <a href="expenses/budget.php" class="btn btn-purple px-4 py-2">
                    Set Monthly Budget
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mt-4">
            <div class="card-body p-4">
                <h5 class="fw-bold welcome mb-3">Manage Your Expenses</h5>

                <a href="expenses/add.php" class="btn btn-purple me-2 mb-2">
                    + Add Expense
                </a>

                <a href="expenses/view.php" class="btn btn-outline-primary mb-2">
                    View Expenses
                </a>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
        function formatAmount(amount) {
            return Number(amount).toLocaleString("en-IN", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function updateDashboard() {
            $.ajax({
                url: "get_dashboard_data.php",
                type: "GET",
                dataType: "json",

                success: function(data) {
                    $("#pocketMoney").text("₹" + formatAmount(data.pocket_money));
                    $("#monthlyBudget").text("₹" + formatAmount(data.monthly_budget));
                    $("#totalExpenses").text("₹" + formatAmount(data.total_expenses));
                    $("#previousSavings").text("₹" + formatAmount(data.previous_savings));
                    $("#availableBalance").text("₹" + formatAmount(data.available_balance));

                    $("#remainingMonthlyBudget").text(
                        "₹" + formatAmount(data.remaining_monthly_budget)
                    );

                    $("#budgetPercentage").text(
                        Number(data.budget_percentage).toFixed(1) + "%"
                    );

                    $("#budgetAlert")
                        .removeClass("alert-success alert-danger alert-warning alert-secondary")
                        .addClass(data.alert_class)
                        .text(data.budget_status);

                    $("#budgetProgress")
                        .removeClass("bg-success bg-danger bg-warning bg-secondary")
                        .addClass(data.progress_color)
                        .css("width", data.progress_width + "%")
                        .attr("aria-valuenow", data.progress_width);

                    $("#budgetSpent").text(
                        "Spent: ₹" + formatAmount(data.total_expenses)
                    );

                    $("#budgetLimit").text(
                        "Budget: ₹" + formatAmount(data.monthly_budget)
                    );
                },

                error: function(xhr) {
                    console.log("Unable to update dashboard:", xhr.responseText);
                }
            });
        }

        $(document).ready(function() {
            updateDashboard();
            setInterval(updateDashboard, 5000);
        });
    </script>

</body>
</html>
