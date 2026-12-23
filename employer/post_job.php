
<?php
// Name: Hamed Zon
// Id: C00259228
// Date: 04/11/2026
// Description: This page allows employers to enter new job details

// starting the session
session_start();

// checking if the user is logged in
if (!isset($_SESSION["user_id"])) {

    // redirecting users who are not logged in
    header("Location: ../auth/employer_login.php");
    exit;
}

// checking if the logged-in user is an employer
if (($_SESSION["role"] ?? "") !== "employer") {

    // preventing workers and admins from accessing this page
    http_response_code(403);
    exit("Access denied.");
}

// generating a CSRF token for the job posting form
if (empty($_SESSION["csrf_token"])) {

    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// getting the employer email from the session
$email = $_SESSION["email"] ?? "";

// setting the title for the shared header
$pageTitle = "Post New Job";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Post New Job | CareMatch AI</title>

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

        <!-- displaying the main job posting content -->
        <main class="cm-layout__content">

            <!-- describing the job posting page -->
            <p class="dashboard-description">
                Create a new healthcare job vacancy.
            </p>
            <!-- displaying the job posting form -->
            <section class="job-form-section">

                <h2>Job Details</h2>

                <!-- displaying a message after a job is published -->
                <?php if (isset($_GET["success"]) && $_GET["success"] === "1"): ?>

                    <p class="success-message" role="status">
                        Job submitted successfully and awaiting admin approval.
                    </p>

                <?php endif; ?>

                <!-- submitting the job details to the PHP handler -->
                <form action="post_job_handler.php"  method="POST"  class="job-form">

                    <!-- sending the CSRF token with the form -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(  $_SESSION["csrf_token"],  ENT_QUOTES,   "UTF-8" ); ?>" >

                    <!-- entering the job title -->
                    <label for="job_title">
                        Job Title
                    </label>

                    <input type="text" id="job_title"   name="job_title"   maxlength="150"  required  >

                    
                    <!-- selecting the healthcare category -->
                    <label for="category">
                        Healthcare Category
                    </label>

                    <select id="category" name="category" required>

                        <option value="">Select category</option>

                        <option value="Nursing">Nursing</option>
                        <option value="Healthcare Assistant">Healthcare Assistant</option>
                        <option value="Home Care">Home Care</option>
                        <option value="Social Care">Social Care</option>
                        <option value="Allied Health">Allied Health</option>
                        <option value="Medical and Clinical">Medical and Clinical</option>
                        <option value="Mental Health">Mental Health</option>
                        <option value="Disability Support">Disability Support</option>
                        <option value="Elderly Care">Elderly Care</option>
                        <option value="Childcare">Childcare</option>
                        <option value="Healthcare Administration">Healthcare Administration</option>
                        <option value="Healthcare Management">Healthcare Management</option>
                        <option value="Pharmacy">Pharmacy</option>
                        <option value="Other">Other</option>

                    </select>


                    <!-- selecting the county where the job is located -->
                    <label for="location">
                        County
                    </label>

                    <select id="location" name="location" required>

                        <option value="">Select county</option>

                        <option value="Carlow">Carlow</option>
                        <option value="Cavan">Cavan</option>
                        <option value="Clare">Clare</option>
                        <option value="Cork">Cork</option>
                        <option value="Donegal">Donegal</option>
                        <option value="Dublin">Dublin</option>
                        <option value="Galway">Galway</option>
                        <option value="Kerry">Kerry</option>
                        <option value="Kildare">Kildare</option>
                        <option value="Kilkenny">Kilkenny</option>
                        <option value="Laois">Laois</option>
                        <option value="Leitrim">Leitrim</option>
                        <option value="Limerick">Limerick</option>
                        <option value="Longford">Longford</option>
                        <option value="Louth">Louth</option>
                        <option value="Mayo">Mayo</option>
                        <option value="Meath">Meath</option>
                        <option value="Monaghan">Monaghan</option>
                        <option value="Offaly">Offaly</option>
                        <option value="Roscommon">Roscommon</option>
                        <option value="Sligo">Sligo</option>
                        <option value="Tipperary">Tipperary</option>
                        <option value="Waterford">Waterford</option>
                        <option value="Westmeath">Westmeath</option>
                        <option value="Wexford">Wexford</option>
                        <option value="Wicklow">Wicklow</option>

                    </select>

                   
                    <!-- selecting the employment type -->
                    <label for="employment_type">
                        Employment Type
                    </label>

                    <select id="employment_type" name="employment_type" required>

                        <option value="">Select employment type</option>

                        <option value="Full-time">Full-time</option>
                        <option value="Part-time">Part-time</option>
                        <option value="Contract">Contract</option>
                        <option value="Temporary">Temporary</option>
                        <option value="Permanent">Permanent</option>
                        <option value="Agency">Agency</option>
                        <option value="Casual">Casual</option>
                        <option value="Internship">Internship</option>

                    </select>


                    <!-- entering the salary -->
                    <label for="salary">
                        Salary (Optional)
                    </label>

                    <input type="text"  id="salary"  name="salary"  maxlength="100"  placeholder="e.g. €35,000 per year" >

                    <!-- entering the job description -->
                    <label for="job_description">
                        Job Description
                    </label>

                    <textarea
                        id="job_description"
                        name="job_description"
                        rows="6"
                        required></textarea>

                    <!-- entering the job requirements -->
                    <label for="requirements">
                        Job Requirements
                    </label>

                    <textarea
                        id="requirements"
                        name="requirements"
                        rows="5"></textarea>

                    <!-- selecting the application deadline -->
                    <label for="application_deadline">
                        Application Deadline (Optional)
                    </label>

                    <input type="date" id="application_deadline"  name="application_deadline" min="<?php echo date('Y-m-d'); ?>" >

                    <!-- button for publishing the job -->
                    <button
                        type="submit"
                        class="post-job-btn">
                        Submit Job for Approval
                    </button>

                </form>

            </section>

        </main>

            <!-- displaying the shared footer -->
            <?php require __DIR__ . "/../includes/footer.php"; ?>

        </div>

    </div>
</body>
</html>
