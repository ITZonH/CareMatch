
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 22/11/2026
// Description: Allows employers to review individual job applications

// starting the session
session_start();

// checking if the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/employer_login.php");
    exit;
}

// checking if the logged-in user is an employer
if (($_SESSION["role"] ?? "") !== "employer") {
    http_response_code(403);
    exit("Access denied.");
}

// connecting to the database
require_once __DIR__ . "/../config/database.php";

// getting the logged-in employer ID
$employerUserId = (int) $_SESSION["user_id"];

// getting the application ID from the URL
$applicationId = filter_input(
    INPUT_GET,
    "application_id",
    FILTER_VALIDATE_INT
);

// checking the application ID
if (!$applicationId || $applicationId < 1) {
    http_response_code(400);
    exit("Invalid application ID.");
}

// checking the employer account is active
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

// getting the application details
// only applications for this employer's jobs are allowed
$sql = "SELECT
            ja.application_id,
            ja.application_status,
            ja.applied_at,
            ja.cover_letter,
            ja.cv_path,
            j.job_title,
            j.location,
            j.employment_type,
            u.email AS applicant_email
        FROM job_applications ja
        INNER JOIN jobs j
            ON ja.job_id = j.job_id
        INNER JOIN users u
            ON ja.worker_user_id = u.user_id
        WHERE ja.application_id = :application_id
        AND j.employer_user_id = :employer_user_id";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":application_id" => $applicationId,
    ":employer_user_id" => $employerUserId
]);

$application = $stmt->fetch(PDO::FETCH_ASSOC);

// checking if the application exists
if (!$application) {
    http_response_code(404);
    exit("Application not found.");
}

// generating a CSRF token for the status form
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// safely displaying database information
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
$pageTitle = "Application Details";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Application Details | CareMatch AI</title>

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

            <!-- displaying the application details content -->
            <main class="cm-layout__content">

                <p class="dashboard-description">
                    Review the applicant's information
                    and update their application status.
                </p>
         

            <section class="job-form-section">

                <?php if (($_GET["updated"] ?? "") === "1"): ?>
                    <p class="success-message" role="status">
                        Application status updated successfully.
                    </p>
                <?php endif; ?>

                <h2>
                    <?php echo escape($application["job_title"]); ?>
                </h2>

                <p>
                    <strong>Applicant:</strong>
                    <?php echo escape($application["applicant_email"]); ?>
                </p>

                <p>
                    <strong>Location:</strong>
                    <?php echo escape($application["location"]); ?>
                </p>

                <p>
                    <strong>Employment Type:</strong>
                    <?php echo escape($application["employment_type"]); ?>
                </p>

                <p>
                    <strong>Applied Date:</strong>
                    <?php echo escape($application["applied_at"]); ?>
                </p>

                <p>
                    <strong>Current Status:</strong>
                    <?php echo escape(
                        ucfirst($application["application_status"])
                    ); ?>
                </p>

                <h3>Cover Letter</h3>

                <p style="white-space: pre-wrap;"><?php
                    echo escape(
                        $application["cover_letter"] ?: "No cover letter provided."
                    ); ?>
                </p>
                
                <!-- displaying the applicant's CV -->
                <h3>Uploaded CV</h3>

                <?php if (!empty($application["cv_path"])): ?>

                    <p>The applicant has submitted a CV.</p>

                    <!-- opening the CV preview in a new tab -->
                    <a
                        href="view_cv.php?application_id=<?php echo (int) $application["application_id"]; ?>"
                        class="post-job-btn"
                        target="_blank"
                        rel="noopener noreferrer">
                        View CV
                    </a>

                    <!-- downloading the original CV -->
                    <a
                        href="view_cv.php?application_id=<?php echo (int) $application["application_id"]; ?>&download=1"
                        class="post-job-btn">
                        Download CV
                    </a>

                <?php else: ?>

                    <p>No CV available.</p>

                <?php endif; ?>
                <h3>Update Application Status</h3>

                <!-- form for changing the application status -->
                <form action="update_application_status.php"
                      method="POST"
                      class="job-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo escape($_SESSION["csrf_token"]); ?>">

                    <input
                        type="hidden"
                        name="application_id"
                        value="<?php echo (int) $application["application_id"]; ?>"
                    >

                    <label for="application_status">
                        Application Status
                    </label>

                    <select
                        id="application_status"
                        name="application_status"
                        required>

                        <?php
                        $statuses = [
                            "pending" => "Pending",
                            "reviewed" => "Reviewed",
                            "shortlisted" => "Shortlisted",
                            "rejected" => "Rejected"
                        ];

                        foreach ($statuses as $value => $label):
                        ?>

                            <option
                                value="<?php echo escape($value); ?>"
                                <?php if ($application["application_status"] === $value) echo "selected"; ?>
                            >
                                <?php echo escape($label); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <button type="submit" class="post-job-btn">
                        Update Status
                    </button>

                </form>

                <p>
                    <a href="manage_applications.php">
                        Back to Applications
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
