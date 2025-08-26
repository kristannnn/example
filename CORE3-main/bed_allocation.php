
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Bed & Linen Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      padding: 20px;
      background-color: #f8f9fa;
    }
    .tab-content {
      margin-top: 20px;
    }
    .table-actions button {
      margin-right: 5px;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2 class="mb-4">Bed & Linen Management</h2>

    <ul class="nav nav-tabs" id="managementTabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active" id="patients-tab" data-bs-toggle="tab" data-bs-target="#patients" type="button" role="tab">Patients</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="beds-tab" data-bs-toggle="tab" data-bs-target="#beds" type="button" role="tab">Bed Availability</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="allocation-tab" data-bs-toggle="tab" data-bs-target="#allocation" type="button" role="tab">Allocation</button>
      </li>
    </ul>

    <div class="tab-content" id="managementTabsContent">
      <div class="tab-pane fade show active" id="patients" role="tabpanel" aria-labelledby="patients-tab">
        <table class="table table-striped table-bordered align-middle mt-3">
          <thead class="table-dark">
            <tr>
              <th>MRN</th>
              <th>First Name</th>
              <th>Middle Initial</th>
              <th>Last Name</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="patientsTableBody">
            </tbody>
        </table>
      </div>

      <div class="tab-pane fade" id="beds" role="tabpanel" aria-labelledby="beds-tab">
        <div class="d-flex justify-content-end my-3">
          <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#addBedModal">Add Room & Bed</button>
        </div>
        <table class="table table-striped table-bordered align-middle">
          <thead class="table-dark">
            <tr>
              <th>Bed ID</th>
              <th>Room</th>
              <th>Bed Type</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="bedAvailabilityBody"></tbody>
        </table>
      </div>

      <div class="tab-pane fade" id="allocation" role="tabpanel" aria-labelledby="allocation-tab">
        <table class="table table-striped table-bordered align-middle mt-3">
          <thead class="table-dark">
            <tr>
              <th>Patient MRN</th>
              <th>Bed ID</th>
              <th>Room</th>
              <th>Type</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="allocationTableBody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="modal fade" id="assignPatientModal" tabindex="-1" aria-labelledby="assignPatientModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <form class="modal-content" id="assignPatientForm">
        <div class="modal-header">
          <h5 class="modal-title">Assign Bed</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p><strong>Patient MRN:</strong> <span id="modalPatientMRN"></span></p>
          <p><strong>Patient Status:</strong> <span id="modalPatientStatus"></span></p>
          <div class="mb-3">
            <label for="bedTypeFilter" class="form-label">Bed Type</label>
            <select class="form-select" id="bedTypeFilter" required>
              <option value="">Select Bed Type</option>
              <option value="General">General</option>
              <option value="Emergency">Emergency</option>
              <option value="ICU">ICU</option>
            </select>
          </div>
          <div class="mb-3">
            <label for="roomSelect" class="form-label">Available Room</label>
            <select class="form-select" id="roomSelect" required></select>
          </div>
          <div class="mb-3">
            <label for="bedSelect" class="form-label">Available Bed</label>
            <select class="form-select" id="bedSelect" required></select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Confirm Assignment</button>
        </div>
      </form>
    </div>
  </div>

  <div class="modal fade" id="addBedModal" tabindex="-1" aria-labelledby="addBedModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <form class="modal-content" id="addBedForm">
        <div class="modal-header">
          <h5 class="modal-title">Add Room & Bed</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="roomNumber" class="form-label">Room Number</label>
            <input type="text" class="form-control" id="roomNumber" required />
          </div>
          <div class="mb-3">
            <label for="bedCount" class="form-label">Number of Beds</label>
            <input type="number" class="form-control" id="bedCount" min="1" required />
          </div>
          <div class="mb-3">
            <label for="bedType" class="form-label">Bed Type</label>
            <select class="form-select" id="bedType" required>
              <option value="General">General</option>
              <option value="Emergency">Emergency</option>
              <option value="ICU">ICU</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Add</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const patientsTableBody = document.getElementById('patientsTableBody');
    const bedAvailabilityBody = document.getElementById('bedAvailabilityBody');
    const allocationTableBody = document.getElementById('allocationTableBody');
    const assignPatientForm = document.getElementById('assignPatientForm');
    const addBedForm = document.getElementById('addBedForm');
    const roomSelect = document.getElementById('roomSelect');
    const bedSelect = document.getElementById('bedSelect');
    const bedTypeFilter = document.getElementById('bedTypeFilter');

    const modalPatientMRN = document.getElementById('modalPatientMRN');
    const modalPatientStatus = document.getElementById('modalPatientStatus');

    let allBeds = []; // To store all beds fetched from the backend
    let allPatients = []; // To store all patients fetched from the backend
    let currentPatientMRN = null; // To store MRN of patient being assigned a bed

    // Function to render patients
    async function renderPatients() {
      try {
        const response = await fetch('bed_Allocation_backend.php?action=get_patients');
        const result = await response.json();
        if (result.success) {
          allPatients = result.data;
          patientsTableBody.innerHTML = '';
          if (allPatients.length > 0) {
            allPatients.forEach(patient => {
              patientsTableBody.innerHTML += `
                <tr>
                  <td>${patient.Medical_Record_Number}</td>
                  <td>${patient.First_Name}</td>
                  <td>${patient.Middle_Initial || ''}</td>
                  <td>${patient.Last_Name}</td>
                  <td id="patientStatus-${patient.Medical_Record_Number}">${patient.Status}</td>
                  <td><button class="btn btn-primary btn-sm assign-bed-btn" data-bs-toggle="modal" data-bs-target="#assignPatientModal" data-mrn="${patient.Medical_Record_Number}" data-status="${patient.Status}">Assign Bed</button></td>
                </tr>
              `;
            });
          } else {
            patientsTableBody.innerHTML = `<tr><td colspan="6">No patients found.</td></tr>`;
          }
        } else {
          console.error('Error fetching patients:', result.message);
          patientsTableBody.innerHTML = `<tr><td colspan="6">Error loading patients: ${result.message}</td></tr>`;
        }
      } catch (error) {
        console.error('Error fetching patients:', error);
        patientsTableBody.innerHTML = `<tr><td colspan="6">Error loading patients.</td></tr>`;
      }
    }

    // Function to render beds
    async function renderBeds() {
      try {
        const response = await fetch('bed_Allocation_backend.php?action=get_beds');
        const result = await response.json();
        if (result.success) {
          allBeds = result.data.map(bed => {
            let displayBedType = '';
            // Parse the bed_number to determine the general type
            if (bed.type.includes('-G-')) {
                displayBedType = 'General';
            } else if (bed.type.includes('-E-')) {
                displayBedType = 'Emergency';
            } else if (bed.type.includes('-I-')) {
                displayBedType = 'ICU';
            } else {
                // Fallback for beds not following the new naming convention, or if 'type' is directly the category
                // You might need to refine this based on your exact `bed_number` generation logic
                displayBedType = 'General'; // Default to General if not explicitly parsed
            }
            return { ...bed, parsedType: displayBedType }; // Add parsedType for filtering
          });

          bedAvailabilityBody.innerHTML = '';
          if (allBeds.length > 0) {
            allBeds.forEach(bed => {
              bedAvailabilityBody.innerHTML += `
                <tr>
                  <td>${bed.id}</td>
                  <td>${bed.room}</td>
                  <td>${bed.parsedType} (${bed.type})</td> <td><span class="badge ${bed.status === 'Available' ? 'bg-success' : 'bg-danger'}">${bed.status}</span></td>
                  <td>
                      <button class="btn btn-sm btn-info" disabled>View Details</button>
                  </td>
                </tr>
              `;
            });
          } else {
            bedAvailabilityBody.innerHTML = `<tr><td colspan="5">No beds found.</td></tr>`;
          }
        } else {
          console.error('Error fetching beds:', result.message);
          bedAvailabilityBody.innerHTML = `<tr><td colspan="5">Error loading beds: ${result.message}</td></tr>`;
        }
      } catch (error) {
        console.error('Error fetching beds:', error);
        bedAvailabilityBody.innerHTML = `<tr><td colspan="5">Error loading beds.</td></tr>`;
      }
    }

    // Function to render allocations
    async function renderAllocations() {
      try {
        const response = await fetch('bed_Allocation_backend.php?action=get_allocations');
        const result = await response.json();
        if (result.success) {
          const allocations = result.data;
          allocationTableBody.innerHTML = '';
          if (allocations.length > 0) {
            allocations.forEach(entry => {
                let displayBedType = '';
                // Parse the bed_number to determine the general type for display
                if (entry.bed.type.includes('-G-')) {
                    displayBedType = 'General';
                } else if (entry.bed.type.includes('-E-')) {
                    displayBedType = 'Emergency';
                } else if (entry.bed.type.includes('-I-')) {
                    displayBedType = 'ICU';
                } else {
                    displayBedType = 'General'; // Default to General if not explicitly parsed
                }
              allocationTableBody.innerHTML += `
                <tr>
                  <td>${entry.mrn}</td>
                  <td>${entry.bed.id}</td>
                  <td>${entry.bed.room}</td>
                  <td>${displayBedType} (${entry.bed.type})</td> <td><span class="badge ${entry.status === 'Active' ? 'bg-primary' : 'bg-secondary'}">${entry.status}</span></td>
                  <td>
                      <button class="btn btn-sm btn-warning" disabled>Discharge</button>
                  </td>
                </tr>
              `;
            });
          } else {
            allocationTableBody.innerHTML = `<tr><td colspan="6">No allocations found.</td></tr>`;
          }
        } else {
          console.error('Error fetching allocations:', result.message);
          allocationTableBody.innerHTML = `<tr><td colspan="6">Error loading allocations: ${result.message}</td></tr>`;
        }
      } catch (error) {
        console.error('Error fetching allocations:', error);
        allocationTableBody.innerHTML = `<tr><td colspan="6">Error loading allocations.</td></tr>`;
      }
    }

    // Update dropdowns based on selected bed type
    function updateDropdowns() {
      const selectedType = bedTypeFilter.value;
      // Filter based on the new 'parsedType' property
      const availableBedsFiltered = allBeds.filter(b => b.status === 'Available' && (selectedType === '' || b.parsedType === selectedType));
      const rooms = [...new Set(availableBedsFiltered.map(b => b.room))].sort();

      roomSelect.innerHTML = '<option value="">Select Room</option>' + rooms.map(room => `<option value="${room}">${room}</option>`).join('');
      bedSelect.innerHTML = '<option value="">Select Bed</option>'; // Clear bed options until room is selected

      if (rooms.length > 0 && selectedType !== '') {
        roomSelect.value = rooms[0]; // Pre-select the first room if available and a type is chosen
        updateBedOptions();
      } else {
          roomSelect.value = ''; // Ensure no room is pre-selected if no type is chosen
      }
    }

    // Update bed options based on selected room
    function updateBedOptions() {
      const selectedRoom = roomSelect.value;
      const selectedType = bedTypeFilter.value; // Get the selected bed type
      // Filter by room, parsedType, and status
      const availableBedsInRoom = allBeds.filter(b => b.room === selectedRoom && b.parsedType === selectedType && b.status === 'Available');
      bedSelect.innerHTML = '<option value="">Select Bed</option>' + availableBedsInRoom.map(b => `<option value="${b.id}">${b.type}</option>`).join(''); // Show original bed_number for clarity
    }

    // Event listeners for dropdowns
    bedTypeFilter.addEventListener('change', updateDropdowns);
    roomSelect.addEventListener('change', updateBedOptions);

    // Handle Assign Patient Form Submission
    assignPatientForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const bedId = bedSelect.value;
      const patientStatus = modalPatientStatus.textContent; // Get patient status from modal

      if (!currentPatientMRN || !bedId || !patientStatus) {
        alert('Please select a patient, a bed type, and a bed.');
        return;
      }

      const formData = new FormData();
      formData.append('action', 'assign_bed');
      formData.append('mrn', currentPatientMRN);
      formData.append('bedId', bedId);
      formData.append('patientStatus', patientStatus);

      try {
        const response = await fetch('bed_Allocation_backend.php', {
          method: 'POST',
          body: formData
        });
        const result = await response.json();

        if (result.success) {
          alert(result.message);
          bootstrap.Modal.getInstance(document.getElementById('assignPatientModal')).hide();
          assignPatientForm.reset();
          // Re-render all tables to reflect changes
          await renderBeds();
          await renderAllocations();
          await renderPatients(); // Re-render patients to potentially update their status display
          updateDropdowns(); // Update dropdowns after bed status changes
        } else {
          alert('Error: ' + result.message);
        }
      } catch (error) {
        console.error('Error assigning bed:', error);
        alert('An error occurred while assigning the bed.');
      }
    });

    // Handle Add Bed Form Submission
    addBedForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const room = document.getElementById('roomNumber').value;
      const count = parseInt(document.getElementById('bedCount').value);
      const type = document.getElementById('bedType').value;

      const formData = new FormData();
      formData.append('action', 'add_bed');
      formData.append('roomNumber', room);
      formData.append('bedCount', count);
      formData.append('bedType', type);

      try {
        const response = await fetch('bed_Allocation_backend.php', {
          method: 'POST',
          body: formData
        });
        const result = await response.json();

        if (result.success) {
          alert(result.message);
          bootstrap.Modal.getInstance(document.getElementById('addBedModal')).hide();
          addBedForm.reset();
          // Re-render beds and update dropdowns after adding new beds
          await renderBeds();
          updateDropdowns();
        } else {
          alert('Error: ' + result.message);
        }
      } catch (error) {
        console.error('Error adding bed:', error);
        alert('An error occurred while adding beds.');
      }
    });

    // Event listener for when the assign patient modal is shown
    document.getElementById('assignPatientModal').addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget; // Button that triggered the modal
      currentPatientMRN = button.getAttribute('data-mrn');
      const patientStatus = button.getAttribute('data-status');

      modalPatientMRN.textContent = currentPatientMRN;
      modalPatientStatus.textContent = patientStatus;

      // Reset filter and update dropdowns when modal opens
      bedTypeFilter.value = ''; // Clear bed type filter
      updateDropdowns();
    });

    // Initial data load on page load
    document.addEventListener('DOMContentLoaded', async () => {
      await renderPatients();
      await renderBeds();
      await renderAllocations();
      updateDropdowns(); // Initialize dropdowns after beds are loaded
    });
  </script>
</body>
</html>