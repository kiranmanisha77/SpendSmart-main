
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

include "../includes/db.php";

$user_id = $_SESSION['user_id'];

$query = "SELECT * FROM expenses
          WHERE user_id = ?
          ORDER BY expense_date DESC, id DESC";

$stmt = mysqli_prepare($conn, $query);

mysqli_stmt_bind_param($stmt, "i", $user_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Expenses - SpendSmart</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f3f0fa;
        }

        h2 {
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

        .card {
            border: none;
            border-radius: 12px;
        }

        .table th {
            background-color: #71619f;
            color: white;
        }
    </style>
</head>

<body>

<div class="container mt-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Expenses</h2>

        <a href="add.php" class="btn btn-purple">
            + Add Expense
        </a>
    </div>

    <div class="card shadow">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                        ?>

                        <tr>
                            <td><?php echo $row['id']; ?></td>

                            <td><?php echo htmlspecialchars($row['category']); ?></td>

                            <td>₹<?php echo number_format($row['amount'], 2); ?></td>

                            <td><?php echo htmlspecialchars($row['description']); ?></td>

                            <td><?php echo $row['expense_date']; ?></td>

                            <td>
                                <a href="edit.php?id=<?php echo $row['id']; ?>"
                                   class="btn btn-warning btn-sm">
                                    Edit
                                </a>

                                <form action="delete.php" method="POST" class="d-inline"
                                      onsubmit="return confirm('Are you sure you want to delete this expense?');">

                                    <input type="hidden" name="id"
                                           value="<?php echo $row['id']; ?>">

                                    <button type="submit" name="delete_expense"
                                            class="btn btn-danger btn-sm">
                                        Delete
                                    </button>

                                </form>
                            </td>
                        </tr>

                        <?php
                            }
                        } else {
                        ?>

                        <tr>
                            <td colspan="6" class="text-center">
                                No expenses found.
                            </td>
                        </tr>

                        <?php
                        }
                        ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>

    <div class="mt-3">
        <a href="../dashboard.php" class="btn btn-secondary">
            Back to Dashboard
        </a>

        <a href="add.php" class="btn btn-purple">
            Add New Expense
        </a>
    </div>

</div>

</body>
</html>
