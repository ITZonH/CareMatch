
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 06/11/2026
// Description: Allows employers to close or reopen their job postings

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

// only allowing POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: manage_jobs.php");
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

// getting the job ID
$jobId = filter_input(INPUT_POST, "job_id", FILTER_VALIDATE_INT);

// checking if the job ID is valid
if (!$jobId || $jobId < 1) {
    http_response_code(400);
    exit("Invalid job ID.");
}

// connecting to the database
require_once __DIR__ . "/../config/database.php";

// getting the logged in employer's user ID
$employerUserId = (int) $_SESSION["user_id"];

try {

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

    // changing the job status only if it belongs to this employer
    $sql = "UPDATE jobs
            SET status = CASE
                WHEN status = 'open' THEN 'closed'
                ELSE 'open'
            END
            WHERE job_id = :job_id
            AND employer_user_id = :employer_user_id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":job_id" => $jobId,
        ":employer_user_id" => $employerUserId
    ]);

    // checking if the job was found
    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        exit("Job not found.");
    }

    // returning to the job management page
    header("Location: manage_jobs.php?status_updated=1");
    exit;

} catch (PDOException $e) {

    // recording database errors
    error_log("Job status update error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to update the job status.");
}
