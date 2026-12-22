<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 05/11/2026
// Description: This page allows employers to edit their job postings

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

// getting the logged in employer's user ID
$employerUserId = (int) $_SESSION["user_id"];

// getting the job ID from the URL
$jobId = filter_input(INPUT_GET, "job_id", FILTER_VALIDATE_INT);

// checking if the job ID is valid
if (!$jobId || $jobId < 1) {
    http_response_code(400);
    exit("Invalid job ID.");
}

// getting the selected job from the database
$sql = "SELECT *
        FROM jobs
        WHERE job_id = :job_id
        AND employer_user_id = :employer_user_id";

// preparing the SQL query
$stmt = $pdo->prepare($sql);

// executing the query
$stmt->execute([
    ":job_id" => $jobId,
    ":employer_user_id" => $employerUserId
]);

// getting the job details
$job = $stmt->fetch(PDO::FETCH_ASSOC);

// checking if the job belongs to this employer
if (!$job) {
    http_response_code(404);
    exit("Job not found.");
}

// generating a CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// function for displaying job details safely
function escape($value) {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
// setting the title for the shared header
$pageTitle = "Edit Job";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Job | CareMatch AI</title>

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

        <!-- displaying the main edit job content -->
        <main class="cm-layout__content">

            <!-- describing the edit job page -->
            <p class="dashboard-description">
                Update your healthcare job vacancy.
            </p>
            <section class="job-form-section">

                <h2>Job Details</h2>

                <!-- displaying the existing job details -->
                <form action="update_job_handler.php"
                      method="POST"
                      class="job-form">

                    <!-- sending the CSRF token -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo escape($_SESSION["csrf_token"]); ?>"
                    >

                    <!-- sending the job ID -->
                    <input
                        type="hidden"
                        name="job_id"
                        value="<?php echo (int) $job["job_id"]; ?>"
                    >

                    <!-- editing the job title -->
                    <label for="job_title">
                        Job Title
                    </label>

                    <input
                        type="text"
                        id="job_title"
                        name="job_title"
                        maxlength="150"
                        value="<?php echo escape($job["job_title"]); ?>"
                        required>

                     <!-- editing the healthcare category -->
                    <label for="category">
                        Healthcare Category
                    </label>

                    <select id="category" name="category" required>

                        <option value="">Select category</option>

                        <?php
                        // listing the available healthcare categories
                        $categories = [
                            "Nursing",
                            "Healthcare Assistant",
                            "Home Care",
                            "Social Care",
                            "Allied Health",
                            "Medical and Clinical",
                            "Mental Health",
                            "Disability Support",
                            "Elderly Care",
                            "Childcare",
                            "Healthcare Administration",
                            "Healthcare Management",
                            "Pharmacy",
                            "Other"
                        ];

                        foreach ($categories as $category):
                        ?>

                            <option
                                value="<?php echo escape($category); ?>"
                                <?php if ($job["category"] === $category) echo "selected"; ?>
                            >
                                <?php echo escape($category); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <!-- editing the county where the job is located -->
                    <label for="location">
                        County
                    </label>

                    <select id="location" name="location" required>

                        <option value="">Select county</option>

                        <?php
                        // listing the counties in Ireland
                        $counties = [
                            "Carlow",
                            "Cavan",
                            "Clare",
                            "Cork",
                            "Donegal",
                            "Dublin",
                            "Galway",
                            "Kerry",
                            "Kildare",
                            "Kilkenny",
                            "Laois",
                            "Leitrim",
                            "Limerick",
                            "Longford",
                            "Louth",
                            "Mayo",
                            "Meath",
                            "Monaghan",
                            "Offaly",
                            "Roscommon",
                            "Sligo",
                            "Tipperary",
                            "Waterford",
                            "Westmeath",
                            "Wexford",
                            "Wicklow"
                        ];

                        foreach ($counties as $county):
                        ?>

                            <option
                                value="<?php echo escape($county); ?>"
                                <?php if ($job["location"] === $county) echo "selected"; ?>
                            >
                                <?php echo escape($county); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                                        
                    <!-- editing the employment type -->
                    <label for="employment_type">
                        Employment Type
                    </label>

                    <select id="employment_type" name="employment_type" required>

                        <option value="">Select employment type</option>

                        <?php
                        // listing the available employment types
                        $employmentTypes = [
                            "Full-time",
                            "Part-time",
                            "Contract",
                            "Temporary",
                            "Permanent",
                            "Agency",
                            "Casual",
                            "Internship"
                        ];

                        foreach ($employmentTypes as $type):
                        ?>

                            <option
                                value="<?php echo escape($type); ?>"
                                <?php if ($job["employment_type"] === $type) echo "selected"; ?>>
                                <?php echo escape($type); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>


                    <!-- editing the salary -->
                    <label for="salary">
                        Salary (Optional)
                    </label>

                    <input
                        type="text"
                        id="salary"
                        name="salary"
                        maxlength="100"
                        value="<?php echo escape($job["salary"]); ?>">

                    <!-- editing the job description -->
                    <label for="job_description">
                        Job Description
                    </label>

                    <textarea
                        id="job_description"
                        name="job_description"
                        rows="6"
                        required><?php echo escape($job["job_description"]); ?></textarea>

                    <!-- editing the job requirements -->
                    <label for="requirements">
                        Job Requirements
                    </label>

                    <textarea
                        id="requirements"
                        name="requirements"
                        rows="5"><?php echo escape($job["requirements"]); ?></textarea>

                    <!-- editing the application deadline -->
                    <label for="application_deadline">
                        Application Deadline (Optional)
                    </label>

                    <input
                        type="date"
                        id="application_deadline"
                        name="application_deadline"
                        value="<?php echo escape($job["application_deadline"]); ?>">

                    <!-- saving the changes -->
                    <button type="submit" class="post-job-btn">
                        Save Changes for Approval
                    </button>

                </form>

                <!-- returning to job management -->
                <p>
                    <a href="manage_jobs.php">
                        Back to Manage Jobs
                    </a>
                </p>

            </section>

        </main>
         <!-- displaying the shared footer -->
            <?php require __DIR__ . "/../includes/footer.php"; ?>

        </div>

    </div>
</body>
</html>
