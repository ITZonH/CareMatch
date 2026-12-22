
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 30/10/2026
// Description: This is the employer dashboard for CareMatch AI

// starting the session to check the logged-in employer
session_start();

// checking if the user is logged in
if (!isset($_SESSION["user_id"])) {

    // sending users who are not logged in to the login page
    header("Location: ../auth/employer_login.php");
    exit;
}

// checking if the logged-in user is an employer
if (($_SESSION["role"] ?? "") !== "employer") {

    // stopping workers and admins from accessing this dashboard
    http_response_code(403);
    exit("Access denied.");
}

// setting the title for the shared header
$pageTitle = "Employer Dashboard";
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Employer Dashboard | CareMatch AI</title>

    <!-- connecting the employer dashboard CSS file -->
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

        <!-- displaying the main dashboard content -->
        <main class="cm-layout__content">

            <!-- displaying the employer dashboard cards -->
            <div class="dashboard-cards">

               
            <!-- card for managing job postings -->
            <section class="dashboard-card" id="job-postings">

                <h3>Job Postings</h3>

                <p>
                    Create and manage healthcare job
                    opportunities for your organisation.
                </p>

                <!-- button for creating a new job posting -->
                <a href="post_job.php" class="post-job-btn">
                    Post New Job
                </a>

                <!-- link to manage existing job postings -->
                <a href="manage_jobs.php" class="post-job-btn">
                    Manage Jobs
                </a>

            </section>


               <!-- card for viewing job applications -->
                <section class="dashboard-card" id="applications">

                    <h3>Applications</h3>

                    <p>
                        View and manage applications from healthcare
                        professionals interested in your jobs.
                    </p>

                    <!-- button for viewing received applications -->
                    <a href="manage_applications.php" class="post-job-btn">
                        View Applications
                    </a>

                </section>

                <!-- card for managing organisation details -->
                <section class="dashboard-card" id="organisation">

                    <h3>Organisation Profile</h3>

                    <p>
                        View and update your organisation's
                        information and contact details.
                    </p>

                </section>

            </div>

        </main>
        <!-- displaying the shared footer -->
        <?php require __DIR__ . "/../includes/footer.php"; ?>

    </div>

</div>
    

</body>
</html>

