
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 05/11/2026
// Description: This page allows employers to view their job postings

// starting the session
session_start();

// checking if the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/employer_login.php");
    exit;
}

// checking if the loggedin user is an employer
if (($_SESSION["role"] ?? "") !== "employer") {
    http_response_code(403);
    exit("Access denied.");
}

// generating a CSRF token for updating job status
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// connecting to the database
require_once __DIR__ . "/../config/database.php";

// getting the logged in employer's user ID
$employerUserId = (int) $_SESSION["user_id"];

// getting all jobs posted by this employer
$sql = "SELECT
            job_id,
            job_title,
            category,
            location,
            employment_type,
            application_deadline,
            status,
            approval_status,
            created_at
        FROM jobs
        WHERE employer_user_id = :employer_user_id
        ORDER BY created_at DESC, job_id DESC";

// preparing the SQL query
$stmt = $pdo->prepare($sql);

// executing the query
$stmt->execute([
    ":employer_user_id" => $employerUserId
]);

// getting the employer's job postings
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
// getting the employer email from the session
$email = $_SESSION["email"] ?? "";

// setting the title for the shared header
$pageTitle = "Manage Jobs";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Jobs | CareMatch AI</title>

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

        <!-- displaying the main page content -->
        <main class="cm-layout__content">

            <!-- describing the job management page -->
            <p class="dashboard-description">
                View and manage your healthcare jobs.
            </p>

            <!-- displaying the button for posting a new job -->
            <a href="post_job.php" class="post-job-btn">
                Post New Job
            </a>

            <!-- displaying the employer jobs posted -->
            <section class="job-form-section">

                <h2>Your Posted Jobs</h2>

                
                <!-- displaying a message after updating a job -->
                <?php if (isset($_GET["updated"]) && $_GET["updated"] === "1"): ?>

                    <p class="success-message" role="status">
                        Job updated successfully!
                    </p>

                <?php endif; ?>

                <!-- displaying a message after changing the job status -->
                <?php if (isset($_GET["status_updated"]) && $_GET["status_updated"] === "1"): ?>

                    <p class="success-message" role="status">
                        Job status updated successfully!
                    </p>

                <?php endif; ?>


                <!-- checking if the employer has posted any jobs -->
                <?php if (empty($jobs)): ?>

                    <p>
                        You have not posted any jobs yet.
                    </p>

                <?php else: ?>

                    <!-- displaying the jobs in a table -->
                    <div class="jobs-table-wrapper">

                        <table class="jobs-table">

                            <thead>
                                <tr>
                                    <th>Job Title</th>
                                    <th>Location</th>
                                    <th>Employment Type</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Approval Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <!-- displaying each job posted by the employer -->
                                <?php foreach ($jobs as $job): ?>

                                    <tr>

                                        <td>
                                            <?php echo htmlspecialchars(
                                                $job["job_title"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>
                                        </td>



                                        <td>
                                            <?php echo htmlspecialchars(
                                                $job["location"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>
                                        </td>

                                        <td>
                                            <?php echo htmlspecialchars(
                                                $job["employment_type"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ); ?>
                                        </td>

                                        <td>
                                            <?php
                                                echo $job["application_deadline"]
                                                    ? htmlspecialchars(
                                                        $job["application_deadline"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    )
                                                    : "Not set";
                                            ?>
                                        </td>

                                        <td>
                                            <span class="job-status <?php echo $job["status"] === "open" ? "status-open" : "status-closed"; ?>">
                                                <?php echo htmlspecialchars(
                                                    ucfirst($job["status"]),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ); ?>
                                            </span>
                                        </td>

                                        <!-- displaying the admin approval status -->
                                        <td>
                                            <span class="job-status">
                                                <?php echo htmlspecialchars(
                                                    ucfirst($job["approval_status"]),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ); ?>
                                            </span>
                                        </td>
                                                                                
                                        <td>

                                            <!-- link for editing an existing job -->
                                            <a href="edit_job.php?job_id=<?php echo (int) $job["job_id"]; ?>"
                                            class="edit-job-btn">
                                                Edit
                                            </a>

                                            <!-- form for closing or reopening a job -->
                                            <form action="update_job_status.php"
                                                method="POST"
                                                class="job-status-form">

                                                <!-- sending the CSRF token -->
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?php echo htmlspecialchars(
                                                        $_SESSION["csrf_token"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    ); ?>"
                                                >

                                                <!-- sending the job ID -->
                                                <input
                                                    type="hidden"
                                                    name="job_id"
                                                    value="<?php echo (int) $job["job_id"]; ?>"
                                                >

                                                <!-- button for changing the job status -->
                                                <button
                                                    type="submit"
                                                    class="status-job-btn <?php echo $job["status"] === "open"
                                                        ? "close-job-btn"
                                                        : "reopen-job-btn"; ?>"
                                                >
                                                    <?php echo $job["status"] === "open"
                                                        ? "Close"
                                                        : "Reopen"; ?>
                                                </button>

                                            </form>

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
