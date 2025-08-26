<?php
// hospital_api.php - Combined API for Patient Registration and Bed Allocation

header('Content-Type: application/json');

include 'db.php';
// Select the database for all operations. This is good practice even if already specified in connection.
if (!$conn->select_db('hospital_core3')) {
    $response = ['status' => 'error', 'message' => 'Error selecting database: ' . $conn->error];
    echo json_encode($response);
    exit();
}

$response = ['status' => 'error', 'message' => 'Invalid request.'];

// Determine the action based on GET or POST parameter.
// Using 'action' as the primary dispatcher for the combined API.
$action = $_REQUEST['action'] ?? '';

switch ($action) {
    // --- Patient Registration Logic (from patient_registration_api.php) ---
    case 'register_patient':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $medicalRecordNumber = $_POST['medical_record_number'] ?? '';
            $firstName = $_POST['first_name'] ?? '';
            $middleInitial = $_POST['middle_initial'] ?? null;
            $lastName = $_POST['last_name'] ?? '';
            $birthdate = $_POST['birthdate'] ?? '0000-00-00'; // Set a default valid date for NOT NULL constraint
            $gender = $_POST['gender'] ?? 'Male'; // Set a default for ENUM and NOT NULL constraint
            $contactNumber = $_POST['contact_number'] ?? null;
            $address = $_POST['address'] ?? null;
            $email = $_POST['email'] ?? null;
            $patientType = $_POST['patient_type'] ?? null;
            $status = $_POST['status'] ?? null;
            $diagnosis = $_POST['diagnosis'] ?? 'Undetermined'; // Set a default for NOT NULL constraint

            if (empty($medicalRecordNumber) || empty($patientType) || empty($status)) {
                $response['message'] = 'Medical Record Number, Patient Type, and Status are required.';
                echo json_encode($response);
                exit();
            }

            try {
                // Check if patient already exists in hospital_core3 database
                $check_sql = "SELECT Medical_Record_Number FROM patients WHERE Medical_Record_Number = ?";
                $check_stmt = $conn->prepare($check_sql);
                if ($check_stmt === false) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $check_stmt->bind_param("i", $medicalRecordNumber);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();

                if ($check_result->num_rows > 0) {
                    $response['status'] = 'success';
                    $response['message'] = 'Patient already registered in Core3. Data refreshed (no new entry created).';
                } else {
                    // Patient does not exist, insert new patient
                    // All NOT NULL columns from hospital_core3.sql patient table are included with default values
                    $insert_sql = "INSERT INTO patients (Medical_Record_Number, First_Name, Middle_Initial, Last_Name, Birth_Date, Sex, Email_Address, Contact_Number, Address, Patient_Type, Status, Diagnosis) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $insert_stmt = $conn->prepare($insert_sql);
                    if ($insert_stmt === false) {
                        throw new Exception("Prepare failed: " . $conn->error);
                    }
                    // 'isssssssssss' corresponds to: int, string, string, string, date, enum, string, string, string, enum, enum, string
                    $insert_stmt->bind_param(
                        "isssssssssss",
                        $medicalRecordNumber,
                        $firstName,
                        $middleInitial,
                        $lastName,
                        $birthdate,
                        $gender,
                        $email,
                        $contactNumber,
                        $address,
                        $patientType,
                        $status,
                        $diagnosis
                    );
                    $insert_stmt->execute();

                    if ($insert_stmt->affected_rows > 0) {
                        $response['status'] = 'success';
                        $response['message'] = 'Patient successfully registered in Core3. Ready for assignment.';
                    } else {
                        $response['message'] = 'Failed to register patient in Core3. No rows affected.';
                    }
                    $insert_stmt->close();
                }
                $check_stmt->close();

            } catch (Exception $e) {
                $response['message'] = 'Database error during patient registration: ' . $e->getMessage();
                error_log("Core3 patient_registration_api error: " . $e->getMessage());
            }
        } else {
            $response['message'] = 'Invalid request method for register_patient. Must be POST.';
        }
        break;

    // --- Bed Allocation Logic (from bed_allocation_backend.php) ---
    case 'get_patients':
        $sql = "SELECT Medical_Record_Number, First_Name, Middle_Initial, Last_Name, Status FROM patients";
        $result = $conn->query($sql);

        $patients = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $patients[] = $row;
            }
        }
        $response = ['success' => true, 'data' => $patients];
        break;

    case 'get_beds':
        $sql = "SELECT bed_id, room_number, bed_number, status FROM beds";
        $result = $conn->query($sql);

        $beds = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $beds[] = [
                    'id' => $row['bed_id'],
                    'room' => $row['room_number'],
                    'type' => $row['bed_number'], // 'bed_number' column is used for 'Bed Type' in the original script
                    'status' => $row['status']
                ];
            }
        }
        $response = ['success' => true, 'data' => $beds];
        break;

    case 'add_bed':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $roomNumber = $_POST['roomNumber'] ?? '';
            $bedCount = $_POST['bedCount'] ?? 0;
            $bedType = $_POST['bedType'] ?? ''; // This is the category (General, Emergency, ICU)

            if (empty($roomNumber) || $bedCount <= 0 || empty($bedType)) {
                $response['message'] = 'Invalid input for adding beds. Room Number, Number of Beds, and Bed Type are required.';
                break;
            }

            $conn->begin_transaction();
            try {
                for ($i = 1; $i <= $bedCount; $i++) {
                    // Find the next available unique bed number for this room and type.
                    // This generates a bed_number like "Room12-E-1", "Room12-E-2"
                    $nextBedNumberSuffix = 1;
                    // Use the first letter of bedType for the generated bed number
                    $bedTypeInitial = substr($bedType, 0, 1);
                    $search_pattern_prefix = $roomNumber . '-' . $bedTypeInitial . '-'; // e.g., '12-E-'

                    $check_sql = "SELECT bed_number FROM beds WHERE room_number = ? AND bed_number LIKE ? ORDER BY LENGTH(bed_number) ASC, bed_number ASC";
                    $check_stmt = $conn->prepare($check_sql);
                    if ($check_stmt) {
                        $search_pattern = $search_pattern_prefix . '%';
                        $check_stmt->bind_param("ss", $roomNumber, $search_pattern);
                        $check_stmt->execute();
                        $check_result = $check_stmt->get_result();

                        $existing_suffixes = [];
                        while ($check_row = $check_result->fetch_assoc()) {
                            $parts = explode('-', $check_row['bed_number']);
                            if (count($parts) > 2 && is_numeric(end($parts))) {
                                $existing_suffixes[] = (int)end($parts);
                            }
                        }
                        if (!empty($existing_suffixes)) {
                            $nextBedNumberSuffix = max($existing_suffixes) + 1; // Get the maximum existing suffix and add 1
                        }
                        $check_stmt->close();
                    } else {
                        throw new Exception("Failed to prepare check statement for next bed number: " . $conn->error);
                    }

                    $generatedBedName = $search_pattern_prefix . $nextBedNumberSuffix; // e.g., "12-E-1"

                    // Insert into beds table
                    $stmt = $conn->prepare("INSERT INTO beds (room_number, bed_number, status) VALUES (?, ?, 'Available')");
                    if (!$stmt) {
                        throw new Exception("Failed to prepare insert statement for add_bed: " . $conn->error);
                    }
                    $stmt->bind_param("ss", $roomNumber, $generatedBedName);
                    $stmt->execute();
                    $stmt->close(); // Close statement for each iteration
                }
                $conn->commit();
                $response = ['success' => true, 'message' => "$bedCount beds added successfully to room $roomNumber of type $bedType, with generated unique identifiers."];
            } catch (mysqli_sql_exception $e) {
                $conn->rollback(); // Rollback if any insert fails
                $response['message'] = 'Database error during add_bed transaction: ' . $e->getMessage();
                error_log("Core3 add_bed error: " . $e->getMessage());
            } catch (Exception $e) {
                $conn->rollback(); // Rollback if any insert fails
                $response['message'] = 'Application error during add_bed: ' . $e->getMessage();
                error_log("Core3 add_bed error: " . $e->getMessage());
            }
        } else {
            $response['message'] = 'Invalid request method for add_bed. Must be POST.';
        }
        break;

    case 'assign_bed':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $mrn = $_POST['mrn'] ?? '';
            $bedId = $_POST['bedId'] ?? '';
            // $patientStatus = $_POST['patientStatus'] ?? ''; // This seems to be the patient's overall status, not assignment status. Not used here.

            if (empty($mrn) || empty($bedId)) {
                $response['message'] = 'Missing required fields for bed assignment (Medical Record Number, Bed ID).';
                break;
            }

            $conn->begin_transaction();
            try {
                // 1. Update bed status to 'Occupied' if it's 'Available'
                $stmt_bed = $conn->prepare("UPDATE beds SET status = 'Occupied' WHERE bed_id = ? AND status = 'Available'");
                if (!$stmt_bed) {
                    throw new Exception("Failed to prepare bed update statement: " . $conn->error);
                }
                $stmt_bed->bind_param("i", $bedId);
                $stmt_bed->execute();

                if ($stmt_bed->affected_rows === 0) {
                    // This means the bed was either not found or not 'Available'
                    throw new Exception("Bed with ID $bedId is not available or does not exist.");
                }
                $stmt_bed->close();

                // 2. Get patient details for insertion into patient_assignments
                // Note: Diagnosis column in 'patients' table is NOT NULL. If patient_registration_api.php doesn't insert it,
                // it might be empty here. Ensure your database schema handles this or update the registration logic.
                $stmt_patient = $conn->prepare("SELECT First_Name, Middle_Initial, Last_Name, Diagnosis, Patient_Type FROM patients WHERE Medical_Record_Number = ?");
                if (!$stmt_patient) {
                    throw new Exception("Failed to prepare patient select statement: " . $conn->error);
                }
                $stmt_patient->bind_param("i", $mrn);
                $stmt_patient->execute();
                $patient_result = $stmt_patient->get_result();
                $patient_data = $patient_result->fetch_assoc();
                $stmt_patient->close();

                if (!$patient_data) {
                    throw new Exception("Patient with Medical Record Number $mrn not found.");
                }

                $firstName = $patient_data['First_Name'];
                $middleInitial = $patient_data['Middle_Initial'];
                $lastName = $patient_data['Last_Name'];
                $diagnosis = $patient_data['Diagnosis'] ?? 'N/A'; // Provide a default if Diagnosis might be null
                $patientTypeFromDB = $patient_data['Patient_Type']; // Use patient's actual type from DB for assignment

                // 3. Insert into patient_assignments
                $stmt_assign = $conn->prepare("INSERT INTO patient_assignments (bed_id, Medical_Record_Number, first_name, middle_initial, last_name, diagnosis, patient_type, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$stmt_assign) {
                    throw new Exception("Failed to prepare assignment insert statement: " . $conn->error);
                }
                $assignmentStatus = 'Active'; // Default status for new assignments as per original script
                $stmt_assign->bind_param(
                    "iissssss",
                    $bedId,
                    $mrn,
                    $firstName,
                    $middleInitial,
                    $lastName,
                    $diagnosis,
                    $patientTypeFromDB, // Using the patient type from the patients table
                    $assignmentStatus
                );
                $stmt_assign->execute();

                if ($stmt_assign->affected_rows === 0) {
                    throw new Exception("Failed to create patient assignment record.");
                }
                $stmt_assign->close();

                $conn->commit(); // Commit the transaction if all operations are successful
                $response = ['success' => true, 'message' => "Patient $firstName $lastName (MRN: $mrn) assigned to Bed ID $bedId successfully."];

            } catch (Exception $e) {
                $conn->rollback(); // Rollback the transaction on any error
                $response['message'] = 'Database error during bed assignment: ' . $e->getMessage();
                error_log("Core3 assign_bed error: " . $e->getMessage());
            }
        } else {
            $response['message'] = 'Invalid request method for assign_bed. Must be POST.';
        }
        break;

    case 'get_allocations':
        $sql = "SELECT
                    pa.Medical_Record_Number AS mrn,
                    b.bed_id AS bed_id,
                    b.room_number AS room,
                    b.bed_number AS type, -- 'bed_number' column is used for 'Bed Type' in allocations
                    pa.status AS assignment_status
                FROM
                    patient_assignments pa
                JOIN
                    beds b ON pa.bed_id = b.bed_id
                JOIN
                    patients p ON pa.Medical_Record_Number = p.Medical_Record_Number
                WHERE pa.status = 'Active'"; // Only show active assignments

        $result = $conn->query($sql);

        $allocations = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $allocations[] = [
                    'mrn' => $row['mrn'],
                    'bed' => [
                        'id' => $row['bed_id'],
                        'room' => $row['room'],
                        'type' => $row['type']
                    ],
                    'status' => $row['assignment_status']
                ];
            }
        }
        $response = ['success' => true, 'data' => $allocations];
        break;

    default:
        $response['message'] = 'Unknown action. Available actions: register_patient, get_patients, get_beds, add_bed, assign_bed, get_allocations.';
        break;
}

echo json_encode($response);

// Close the database connection at the very end of the script execution
if (isset($conn)) {
    $conn->close();
}
?>