
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 22/11/2026
// Description: Updates the status of a job application

session_start();

// checking employer login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/employer_login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "employer") {
    http_response_code(403);
    exit("Access denied.");
}

// only accepting POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_applications.php");
    exit;
}

// checking the CSRF token
$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = $_SESSION["csrf_token"] ?? "";

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    $sessionToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    http_response_code(403);
    exit("Invalid form submission.");
}

// getting the application ID
$applicationId = filter_input(
    INPUT_POST,
    "application_id",
    FILTER_VALIDATE_INT
);

if (!$applicationId || $applicationId < 1) {
    http_response_code(400);
    exit("Invalid application ID.");
}

// checking the selected status
$status = $_POST["application_status"] ?? "";

$allowedStatuses = [
    "pending",
    "reviewed",
    "shortlisted",
    "rejected"
];

if (
    !is_string($status) ||
    !in_array($status, $allowedStatuses, true)
) {
    http_response_code(400);
    exit("Invalid application status.");
}

// connecting to the database
require_once __DIR__ . "/../config/database.php";

$employerUserId = (int) $_SESSION["user_id"];

try {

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

    // checking that the application belongs to this employer's job
    $stmt = $pdo->prepare(
        "SELECT ja.application_id
         FROM job_applications ja
         INNER JOIN jobs j
             ON ja.job_id = j.job_id
         WHERE ja.application_id = :application_id
         AND j.employer_user_id = :employer_user_id"
    );

    $stmt->execute([
        ":application_id" => $applicationId,
        ":employer_user_id" => $employerUserId
    ]);

    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        exit("Application not found.");
    }

    // updating the application status
    $stmt = $pdo->prepare(
        "UPDATE job_applications
         SET application_status = :application_status
         WHERE application_id = :application_id
         AND job_id IN (
             SELECT job_id
             FROM jobs
             WHERE employer_user_id = :employer_user_id
         )"
    );

    $stmt->execute([
        ":application_status" => $status,
        ":application_id" => $applicationId,
        ":employer_user_id" => $employerUserId
    ]);

    // returning to the application details page
    header(
        "Location: application_details.php?application_id="
        . $applicationId . "&updated=1"
    );
    exit;

} catch (PDOException $e) {

    error_log(
        "Application status update error: " . $e->getMessage()
    );

    http_response_code(500);
    exit("Unable to update application status.");
}
