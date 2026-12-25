
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 05/11/2026
// Description: Handles updates to employer job postings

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
    exit("Invalid form submission. Please try again.");
}

// connecting to the database
require_once __DIR__ . "/../config/database.php";

// getting the logged-in employer's user ID
$employerUserId = (int) $_SESSION["user_id"];

// getting the job ID from the form
$jobId = filter_input(INPUT_POST, "job_id", FILTER_VALIDATE_INT);

// checking if the job ID is valid
if (!$jobId || $jobId < 1) {
    http_response_code(400);
    exit("Invalid job ID.");
}

// getting the updated job details
$jobTitle = trim($_POST["job_title"] ?? "");
$category = trim($_POST["category"] ?? "");
$location = trim($_POST["location"] ?? "");
$employmentType = trim($_POST["employment_type"] ?? "");
$salary = trim($_POST["salary"] ?? "");
$jobDescription = trim($_POST["job_description"] ?? "");
$requirements = trim($_POST["requirements"] ?? "");
$applicationDeadline = trim($_POST["application_deadline"] ?? "");

// checking required fields
if (
    $jobTitle === "" ||
    $category === "" ||
    $location === "" ||
    $employmentType === "" ||
    $jobDescription === ""
) {
    exit("Please complete all required fields.");
}

// checking maximum field lengths
if (
    mb_strlen($jobTitle) > 150 ||
    mb_strlen($category) > 100 ||
    mb_strlen($location) > 150 ||
    mb_strlen($employmentType) > 50 ||
    mb_strlen($salary) > 100
) {
    exit("One or more fields are too long.");
}

// checking the healthcare category
$allowedCategories = [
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

if (!in_array($category, $allowedCategories, true)) {
    exit("Invalid healthcare category.");
}


// checking the selected county
$allowedLocations = [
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

// checking that the location is a valid county
if (!in_array($location, $allowedLocations, true)) {
    exit("Invalid county selected.");
}

// checking the employment type
$allowedTypes = [
    "Full-time",
    "Part-time",
    "Contract",
    "Temporary",
    "Permanent",
    "Agency",
    "Casual",
    "Internship"
];

if (!in_array($employmentType, $allowedTypes, true)) {
    exit("Invalid employment type.");
}

// checking the application deadline
if ($applicationDeadline !== "") {

    $date = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $applicationDeadline
    );

    if (
        !$date ||
        $date->format("Y-m-d") !== $applicationDeadline
    ) {
        exit("Invalid application deadline.");
    }

    if ($applicationDeadline < date("Y-m-d")) {
        exit("The application deadline cannot be in the past.");
    }
}

// converting empty optional fields to NULL
$salary = $salary !== "" ? $salary : null;
$requirements = $requirements !== "" ? $requirements : null;
$applicationDeadline = $applicationDeadline !== ""
    ? $applicationDeadline
    : null;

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

    $accountStatus = $stmt->fetchColumn();

    if ($accountStatus !== "active") {
        http_response_code(403);
        exit("Your employer account must be active to update jobs.");
    }

    // checking if the job belongs to the logged-in employer
    $stmt = $pdo->prepare(
        "SELECT job_id
         FROM jobs
         WHERE job_id = :job_id
         AND employer_user_id = :employer_user_id"
    );

    $stmt->execute([
        ":job_id" => $jobId,
        ":employer_user_id" => $employerUserId
    ]);

    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        exit("Job not found.");
    }

    // preparing the SQL query to update the job
    $sql = "UPDATE jobs
            SET
                job_title = :job_title,
                category = :category,
                location = :location,
                employment_type = :employment_type,
                salary = :salary,
                job_description = :job_description,
                requirements = :requirements,
                application_deadline = :application_deadline,
                approval_status = 'pending'
            WHERE job_id = :job_id
            AND employer_user_id = :employer_user_id";

    $stmt = $pdo->prepare($sql);

    // saving the updated job details
    $stmt->execute([
        ":job_title" => $jobTitle,
        ":category" => $category,
        ":location" => $location,
        ":employment_type" => $employmentType,
        ":salary" => $salary,
        ":job_description" => $jobDescription,
        ":requirements" => $requirements,
        ":application_deadline" => $applicationDeadline,
        ":job_id" => $jobId,
        ":employer_user_id" => $employerUserId
    ]);

    // returning to the job management page
    header("Location: manage_jobs.php?updated=1");
    exit;

} catch (PDOException $e) {

    // recording database errors
    error_log("Job update error: " . $e->getMessage());

    http_response_code(500);
    exit("Unable to update the job. Please try again.");
}
