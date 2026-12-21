
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 22/11/2026
// Description: Allows employers to view applications for their jobs

// starting the session
session_start();

// checking if the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/employer_login.php");
    exit;
}

// checking if the logged in user is an employer
if (($_SESSION["role"] ?? "") !== "employer") {
    http_response_code(403);
    exit("Access denied.");
}

// connecting to the database
require_once __DIR__ . "/../config/database.php";

// getting the logged-in employer's ID
$employerUserId = (int) $_SESSION["user_id"];

// checking if the employer account is active
$stmt = $pdo->prepare(
    "SELECT account_status
     FROM users
     WHERE user_id = :user_id
     AND role = 'employer'"
);

$stmt->execute([
    ":user_id" => $employerUserId
]);

if ($stmt->fetchColumn() !== "active") {
    http_response_code(403);
    exit("Your employer account must be active.");
}

// getting applications only for jobs posted by this employer
$sql = "SELECT
            ja.application_id,
            ja.application_status,
            ja.applied_at,
            j.job_title,
            u.email AS applicant_email
        FROM job_applications ja
        INNER JOIN jobs j
            ON ja.job_id = j.job_id
        INNER JOIN users u
            ON ja.worker_user_id = u.user_id
        WHERE j.employer_user_id = :employer_user_id
        ORDER BY ja.applied_at DESC, ja.application_id DESC";

// preparing and executing the query
$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":employer_user_id" => $employerUserId
]);

// getting all applications
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// function for safely displaying information
function escape($value) {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// getting the employer email from the session
$email = $_SESSION["email"] ?? "";

// setting the title for the shared header
$pageTitle = "Manage Applications";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Applications | CareMatch AI</title>

    <!-- connecting the employer dashboard CSS -->
    <link rel="stylesheet" href="../assets/css/employer_dashboard.css">

    <!-- connecting the shared CSS files -->
    <link rel="stylesheet" href="../assets/css/shared/layout.css">
    <link rel="stylesheet" href="../assets/css/shared/header.css">
    <link rel="stylesheet" href="../assets/css/shared/sidebar.css">
    <link rel="stylesheet" href="../assets/css/shared/footer.css">
</head>

<body>

    <!-- displaying the shared employer layout -->
    <div class="cm-layout cm-layout--employer">

        <!-- displaying the shared sidebar -->
        <?php require __DIR__ . "/../includes/sidebar.php"; ?>

        <!-- holding the main employer content -->
        <div class="cm-layout__main">

            <!-- displaying the shared header -->
            <?php require __DIR__ . "/../includes/header.php"; ?>

            <!-- displaying the application management content -->
            <main class="cm-layout__content">

                <!-- describing the application management page -->
                <p class="dashboard-description">
                    Review applications submitted
                    for your healthcare job vacancies.
                </p>

            <section class="job-form-section">

                <h2>Received Applications</h2>

                <?php if (empty($applications)): ?>

                    <p>
                        No applications have been received yet.
                    </p>

                <?php else: ?>

                    <div class="jobs-table-wrapper">

                        <table class="jobs-table">

                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Job Title</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($applications as $application): ?>

                                    <tr>

                                        <td>
                                            <?php echo escape(
                                                $application["applicant_email"]
                                            ); ?>
                                        </td>

                                        <td>
                                            <?php echo escape(
                                                $application["job_title"]
                                            ); ?>
                                        </td>

                                        <td>
                                            <?php echo escape(
                                                $application["applied_at"]
                                            ); ?>
                                        </td>

                                        <td>
                                            <span class="job-status">
                                                <?php echo escape(
                                                    ucfirst(
                                                        $application["application_status"]
                                                    )
                                                ); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <a
                                                href="application_details.php?application_id=<?php echo (int) $application["application_id"]; ?>"
                                                class="edit-job-btn">
                                                View Application
                                            </a>
                                        </td>

                                    </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>


            </section>

        </main>

            <!-- displaying the shared footer -->
            <?php require __DIR__ . "/../includes/footer.php"; ?>

        </div>

    </div>
</body>
</html>
