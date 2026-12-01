
<?php
session_start();

header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Please login first"]);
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

echo json_encode([
    "pocket_money" => $pocket_money,
    "monthly_budget" => $monthly_budget,
    "total_expenses" => $total_expenses,
    "previous_savings" => $previous_savings,
    "available_balance" => $available_balance,
    "remaining_monthly_budget" => $remaining_monthly_budget,
    "budget_percentage" => $budget_percentage,
    "progress_width" => $progress_width,
    "budget_status" => $budget_status,
    "alert_class" => $alert_class,
    "progress_color" => $progress_color
]);
?>
