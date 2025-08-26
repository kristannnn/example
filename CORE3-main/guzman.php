<?php
// admin_dashboard.php (or a file included by it, e.g., api_receiver.php)

// Include your database connection file.
// Assuming 'db.php' connects to the database where 'inpatients' table exists.
include 'config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set default timezone (important for date functions if not already set)
date_default_timezone_set('Asia/Manila');

// Ensure the response is JSON
header('Content-Type: application/json');

// Check if the request is a POST request and comes with the custom header
// The 'X-Requested-With' header is a common way to identify AJAX/API calls.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {

    // Get the raw POST data (JSON payload)
    $json_data = file_get_contents('php://input');
    $data = json_decode($json_data, true); // Decode JSON into an associative array

    // Log received data for debugging
    error_log("admin_dashboard_api: Received payload: " . print_r($data, true));

    // Check if the expected action and data are present
    if (isset($data['action']) && $data['action'] === 'add_appointment' &&
        isset($data['medical_record_number']) &&
        isset($data['first_name']) &&
        isset($data['last_name']) &&
        isset($data['admission_date']) &&
        isset($data['diagnosis'])) {

        $medical_record_number = (int)$data['medical_record_number'];
        $first_name = sanitize_input($data['first_name']);
        $middle_name = isset($data['middle_initial']) ? sanitize_input($data['middle_initial']) : null; // Use middle_initial as Middle_Name for inpatients
        $last_name = sanitize_input($data['last_name']);
        $admission_date = sanitize_input($data['admission_date']);
        $diagnosis = sanitize_input($data['diagnosis']);

        // Since Middle_Name in inpatients is VARCHAR(50) DEFAULT NULL,
        // and you're sending middle_initial (which is often just one char),
        // we'll store the middle_initial as middle_name for inpatients.
        // If the 'patients' table has a full Middle_Name, consider passing that instead.
        // For now, using the middle_initial if provided, else null.

        try {
            // Check if an inpatient record with this Medical_Record_Number already exists
            // This prevents duplicate entries if the external system sends the data multiple times.
            $check_stmt = $conn->prepare("SELECT Inpatient_ID FROM inpatients WHERE Medical_Record_Number = ?");
            if (!$check_stmt) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $check_stmt->bind_param("i", $medical_record_number);
            $check_stmt->execute();
            $check_stmt->store_result();

            if ($check_stmt->num_rows > 0) {
                // Record already exists, return success but note it
                echo json_encode(['status' => 'success', 'message' => 'Inpatient record already exists in this system for MRN: ' . $medical_record_number]);
            } else {
                // Insert into the inpatients table
                $insert_stmt = $conn->prepare(
                    "INSERT INTO inpatients (Medical_Record_Number, First_Name, Middle_Name, Last_Name, Admission_Date, Diagnosis) VALUES (?, ?, ?, ?, ?, ?)"
                );

                if (!$insert_stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }

                $insert_stmt->bind_param("isssss",
                    $medical_record_number,
                    $first_name,
                    $middle_name, // Store middle_initial as Middle_Name in inpatients
                    $last_name,
                    $admission_date,
                    $diagnosis
                );

                if ($insert_stmt->execute()) {
                    echo json_encode(['status' => 'success', 'message' => 'Inpatient record successfully created.']);
                } else {
                    throw new Exception("Execute failed: " . $insert_stmt->error);
                }
                $insert_stmt->close();
            }
            $check_stmt->close();

        } catch (Exception $e) {
            error_log("admin_dashboard_api_error: " . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        }

    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing required data in payload or invalid action.']);
    }

} else {
    // Not a POST request or missing X-Requested-With header
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method or missing required headers.']);
}

// Close the database connection
if (isset($conn) && $conn) {
    $conn->close();
}

// Function to sanitize input data (re-include if this file is standalone)
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

?>