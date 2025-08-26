<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: loginDefault.php");
    exit();
}

// Include primary database connection (config.php, likely for user management)
include 'config.php';

// --- Connect to the second database for diet patients ---
$conn2 = new mysqli("192.168.43.94", "root", "", "logindb"); 
if ($conn2->connect_error) {
    error_log("Failed to connect to second database: " . $conn2->connect_error);
    $error_message = "Could not connect to the diet patient database. Please try again later.";
    $diet = []; // Initialize as empty array to prevent errors if connection fails
} else {
    // Fetch all diet patients for the dropdown from second DB
    $diet = [];
    $query_diet = "SELECT id_mon, name_mon FROM monday_meal";
    $result_diet = $conn2->query($query_diet);

    if ($result_diet) {
        while ($row_diet = $result_diet->fetch_assoc()) {
            $diet[] = $row_diet;
        }
    } else {
        error_log("Error fetching diet patients: " . $conn2->error);
        $error_message = "Error fetching diet patient list.";
    }
}
// --- END second database connection setup ---

// --- Database Table Schema Management ---
// First, check if the table exists to avoid errors on fresh install
$tableExists = $conn->query("SHOW TABLES LIKE 'patient_monitoring'")->num_rows > 0;

// Recreate the patient_monitoring table if it doesn't exist or if its structure is drastically different
// For simplicity and to remove patient_id, we'll ensure it has the correct structure.
// !!! CAUTION: If you have existing data in 'patient_monitoring' that you need,
// you must manually migrate it before running this. This will drop and recreate if conditions are met.
if (!$tableExists) {
    $createTable = "CREATE TABLE `patient_monitoring` (
        `monitoring_id` INT(11) NOT NULL AUTO_INCREMENT,
        `id_mon` INT(11) NOT NULL,       -- Primary identifier now
        `name_mon` VARCHAR(255) NOT NULL, -- Storing name for easier display/history
        `temperature` DECIMAL(4,1) DEFAULT NULL,
        `blood_pressure` VARCHAR(20) DEFAULT NULL,
        `pulse_rate` INT(11) DEFAULT NULL,
        `condition` ENUM('stable','critical','improving','deteriorating') NOT NULL DEFAULT 'stable',
        `monitoring_time` DATETIME NOT NULL,
        `treatment_plan` TEXT DEFAULT NULL,
        `created_by` INT(11) NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
        PRIMARY KEY (`monitoring_id`),
        KEY `id_mon` (`id_mon`),
        -- Add a foreign key constraint to monday_meal for data integrity (optional but good practice)
        CONSTRAINT `fk_monday_meal_id_mon` FOREIGN KEY (`id_mon`) REFERENCES `monday_meal` (`id_mon`) ON DELETE RESTRICT ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

    if (!$conn->query($createTable)) {
        die("Error creating patient_monitoring table: " . $conn->error);
    }
} else {
    // If table exists, ensure necessary columns are present and patient_id is removed (carefully)
    // You might want to run these ALTERs only ONCE or handle data migration.
    // This is for ensuring the schema aligns with the new requirements.

    // Remove patient_id if it exists
    try {
        $conn->query("ALTER TABLE patient_monitoring DROP FOREIGN KEY IF EXISTS patient_monitoring_ibfk_1");
        $conn->query("ALTER TABLE patient_monitoring DROP COLUMN IF EXISTS patient_id");
    } catch (mysqli_sql_exception $e) { /* ignore if column/FK doesn't exist */ }

    // Add treatment_plan column if missing
    try {
        $conn->query("ALTER TABLE patient_monitoring ADD COLUMN treatment_plan TEXT NULL AFTER monitoring_time");
    } catch (mysqli_sql_exception $e) {}

    // Add id_mon column if missing and set it NOT NULL
    try {
        $conn->query("ALTER TABLE patient_monitoring ADD COLUMN `id_mon` INT(11) NULL AFTER `treatment_plan`");
        $conn->query("ALTER TABLE patient_monitoring MODIFY COLUMN `id_mon` INT(11) NOT NULL");
    } catch (mysqli_sql_exception $e) { /* ignore if column exists */ }

    // Add name_mon column if missing and set it NOT NULL
    try {
        $conn->query("ALTER TABLE patient_monitoring ADD COLUMN `name_mon` VARCHAR(255) NULL AFTER `id_mon`");
        $conn->query("ALTER TABLE patient_monitoring MODIFY COLUMN `name_mon` VARCHAR(255) NOT NULL");
    } catch (mysqli_sql_exception $e) { /* ignore if column exists */ }

    // Add foreign key constraint for id_mon if missing (requires id_mon column to exist first)
    try {
         $conn->query("ALTER TABLE patient_monitoring ADD CONSTRAINT `fk_monday_meal_id_mon` FOREIGN KEY (`id_mon`) REFERENCES `monday_meal` (`id_mon`) ON DELETE RESTRICT ON UPDATE CASCADE");
    } catch (mysqli_sql_exception $e) { /* ignore if FK exists */ }

    // Drop old 'notes' column if it exists (from previous iteration)
    try {
        $conn->query("ALTER TABLE patient_monitoring DROP COLUMN IF EXISTS notes");
    } catch (mysqli_sql_exception $e) {}
}
// --- END Database Table Schema Management ---


// Process form submission for adding monitoring record
if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['update_record'])) {
    $temperature = $_POST['temperature'];
    $blood_pressure = $_POST['blood_pressure'];
    $pulse_rate = $_POST['pulse_rate'];
    $condition = $_POST['condition'];
    $monitoring_time = $_POST['monitoring_time'];
    $treatment_plan = isset($_POST['treatment_plan']) ? $_POST['treatment_plan'] : '';
    $created_by = $_SESSION['user_id'];

    // Capture id_mon and derive name_mon
    $id_mon = $_POST['id_mon']; // This will be required now by the form
    $name_mon = null;

    // Find the name_mon corresponding to the selected id_mon
    foreach ($diet as $d_item) {
        if ($d_item['id_mon'] == $id_mon) {
            $name_mon = $d_item['name_mon'];
            break;
        }
    }

    if ($name_mon === null) {
        $error_message = "Invalid Diet Patient selected. Please try again.";
    } else {
        // Prepare and execute SQL statement
        // REMOVED 'patient_id' from INSERT
        $stmt = $conn->prepare("INSERT INTO patient_monitoring (id_mon, name_mon, temperature, blood_pressure, pulse_rate, `condition`, monitoring_time, treatment_plan, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if ($stmt) {
            // UPDATED bind_param: removed 'i' for patient_id, updated order
            $stmt->bind_param("isdsisssi", $id_mon, $name_mon, $temperature, $blood_pressure, $pulse_rate, $condition, $monitoring_time, $treatment_plan, $created_by);

            if ($stmt->execute()) {
                $success_message = "Monitoring record added successfully!";
            } else {
                $error_message = "Error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error_message = "Error preparing statement: " . $conn->error;
        }
    }
}

// Process form submission for updating monitoring record
// Note: This logic doesn't currently allow updating id_mon or name_mon from the modal.
// If needed, you'd add a dropdown to the modal and include them in the UPDATE query.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_record'])) {
    $monitoring_id = $_POST['monitoring_id'];
    $temperature = $_POST['temperature'];
    $blood_pressure = $_POST['blood_pressure'];
    $pulse_rate = $_POST['pulse_rate'];
    $condition = $_POST['condition'];
    $treatment_plan = isset($_POST['treatment_plan']) ? $_POST['treatment_plan'] : '';

    // Prepare and execute SQL statement
    $stmt = $conn->prepare("UPDATE patient_monitoring SET temperature = ?, blood_pressure = ?, pulse_rate = ?, `condition` = ?, treatment_plan = ? WHERE monitoring_id = ?");
    $stmt->bind_param("dsissi", $temperature, $blood_pressure, $pulse_rate, $condition, $treatment_plan, $monitoring_id);

    if ($stmt->execute()) {
        $success_message = "Monitoring record updated successfully!";
    } else {
        $error_message = "Error: " . $stmt->error;
    }

    $stmt->close();
}

// Process record deletion if requested
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $monitoring_id = $_GET['delete'];

    // Prepare and execute delete statement
    $stmt = $conn->prepare("DELETE FROM patient_monitoring WHERE monitoring_id = ?");
    $stmt->bind_param("i", $monitoring_id);

    if ($stmt->execute()) {
        $success_message = "Monitoring record deleted successfully!";
    } else {
        $error_message = "Error: " . $stmt->error;
    }

    $stmt->close();
}

// Fetch all monitoring records
$records = [];
$query_records = "
    SELECT pm.* -- Select all from patient_monitoring
    FROM patient_monitoring pm
    ORDER BY pm.monitoring_time DESC
"; // No JOIN needed with 'patients' anymore
$result_records = $conn->query($query_records);
if ($result_records) {
    while ($row_records = $result_records->fetch_assoc()) {
        $records[] = $row_records;
    }
}

// Close the second database connection
if ($conn2) {
    $conn2->close();
}
// Close the primary database connection
if ($conn) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Monitoring</title>
    <link rel="icon" href="logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="../components/tm.css">
    <style>
        .main-content {
            margin-left: 300px;
            transition: margin-left 0.3s;
            padding: 20px;
            width: calc(100% - 300px);
        }

        #sidebar.collapsed ~ .main-content {
            margin-left: 0;
            width: 100%;
        }

        .container-fluid {
            padding: 0;
            margin: 0;
            width: 100%;
        }

        .card {
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include_once 'index.php'; ?>

    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Patient Monitoring</h5>
                        </div>
                        <div class="card-body">
                            <?php if (isset($success_message)): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <?php echo $success_message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($error_message)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo $error_message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>

                            <form method="POST" class="mb-4">
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Diet Patient</label>
                                        <select name="id_mon" class="form-select" required>
                                            <option value="">Select Diet Patient</option>
                                            <?php foreach ($diet as $diets_item): ?>
                                                <option value="<?php echo $diets_item['id_mon']; ?>">
                                                    <?php echo htmlspecialchars($diets_item['name_mon']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Vital Signs</label>
                                        <div class="input-group">
                                            <input type="number" name="temperature" class="form-control" placeholder="Temp (°C)" step="0.1" min="35.0" max="42.0" required>
                                            <input type="text" name="blood_pressure" class="form-control" placeholder="BP (e.g. 120/80)" pattern="[0-9]{2,3}/[0-9]{2,3}" required>
                                            <input type="number" name="pulse_rate" class="form-control" placeholder="Pulse" min="40" max="220" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Monitoring Time</label>
                                        <input type="datetime-local" name="monitoring_time" class="form-control" value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Condition</label>
                                        <select name="condition" class="form-select" required>
                                            <option value="stable">Stable</option>
                                            <option value="critical">Critical</option>
                                            <option value="improving">Improving</option>
                                            <option value="deteriorating">Deteriorating</option>
                                        </select>
                                    </div>
                                    
                                </div>
                                <button type="submit" class="btn btn-primary">Add Monitoring Record</button>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Diet Patient Name</th> <th>Temperature</th>
                                            <th>Blood Pressure</th>
                                            <th>Pulse Rate</th>
                                            <th>Condition</th>
                                            <th>Monitoring Time</th>
                                            <th>Treatment Plan</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($records) > 0): ?>
                                            <?php foreach ($records as $record): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($record['name_mon'] ?? 'N/A'); ?></td> <td><?php echo $record['temperature']; ?>°C</td>
                                                    <td><?php echo htmlspecialchars($record['blood_pressure']); ?></td>
                                                    <td><?php echo $record['pulse_rate']; ?></td>
                                                    <td>
                                                        <?php if ($record['condition'] === 'stable'): ?>
                                                            <span class="badge bg-success">Stable</span>
                                                        <?php elseif ($record['condition'] === 'critical'): ?>
                                                            <span class="badge bg-danger">Critical</span>
                                                        <?php elseif ($record['condition'] === 'improving'): ?>
                                                            <span class="badge bg-info">Improving</span>
                                                        <?php elseif ($record['condition'] === 'deteriorating'): ?>
                                                            <span class="badge bg-warning">Deteriorating</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($record['monitoring_time'])); ?></td>
                                                    <td><a href='http://192.168.1.14/diet2/module3.php' class='btn btn-info'>View</a></td>
                                                    <td>
                                                        <button class="btn btn-sm btn-primary"
                                                                onclick="editRecord(<?php echo $record['monitoring_id']; ?>,
                                                                '<?php echo $record['temperature']; ?>',
                                                                '<?php echo $record['blood_pressure']; ?>',
                                                                <?php echo $record['pulse_rate']; ?>,
                                                                '<?php echo $record['condition']; ?>',
                                                                '<?php echo addslashes($record['treatment_plan'] ?? ''); ?>')">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <a href="?delete=<?php echo $record['monitoring_id']; ?>"
                                                           class="btn btn-sm btn-danger"
                                                           onclick="return confirm('Are you sure you want to delete this record?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center">No monitoring records found</td> </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editRecordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Monitoring Record</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="editRecordForm">
                        <input type="hidden" name="monitoring_id" id="edit_monitoring_id">
                        <input type="hidden" name="update_record" value="1">
                        <div class="mb-3">
                            <label class="form-label">Vital Signs</label>
                            <div class="input-group">
                                <input type="number" name="temperature" id="edit_temperature" class="form-control" placeholder="Temp (°C)" step="0.1" min="35.0" max="42.0" required>
                                <input type="text" name="blood_pressure" id="edit_blood_pressure" class="form-control" placeholder="BP (e.g. 120/80)" pattern="[0-9]{2,3}/[0-9]{2,3}" required>
                                <input type="number" name="pulse_rate" id="edit_pulse_rate" class="form-control" placeholder="Pulse" min="40" max="220" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Condition</label>
                            <select name="condition" id="edit_condition" class="form-select" required>
                                <option value="stable">Stable</option>
                                <option value="critical">Critical</option>
                                <option value="improving">Improving</option>
                                <option value="deteriorating">Deteriorating</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Treatment Plan</label>
                            <textarea name="treatment_plan" id="edit_treatment_plan" class="form-control" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Record</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editRecord(id, temperature, bp, pulse, condition, notes) {
            document.getElementById('edit_monitoring_id').value = id;
            document.getElementById('edit_temperature').value = temperature;
            document.getElementById('edit_blood_pressure').value = bp;
            document.getElementById('edit_pulse_rate').value = pulse;
            document.getElementById('edit_condition').value = condition;
            document.getElementById('edit_treatment_plan').value = notes;

            new bootstrap.Modal(document.getElementById('editRecordModal')).show();
        }

        document.addEventListener('DOMContentLoaded', function() {
            var sidebar = document.getElementById('sidebar');
            var sidebarToggle = document.getElementById('sidebarToggle');
            var backdrop = document.getElementById('sidebar-backdrop');

            function closeSidebar() {
                sidebar.classList.add('collapsed');
                sidebar.classList.remove('show-backdrop');
                backdrop.style.display = 'none';
            }

            function openSidebar() {
                sidebar.classList.remove('collapsed');
                sidebar.classList.add('show-backdrop');
                backdrop.style.display = 'block';
            }

            sidebarToggle.addEventListener('click', function() {
                if (sidebar.classList.contains('collapsed')) {
                    openSidebar();
                } else {
                    closeSidebar();
                }
            });

            backdrop.addEventListener('click', function() {
                closeSidebar();
            });

            // Sidebar starts open on page load
            sidebar.classList.remove('collapsed');
            sidebar.classList.remove('show-backdrop');
            backdrop.style.display = 'none';
        });
    </script>
</body>
</html>