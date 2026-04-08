<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'Mga Dokumento';

$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// DEBUG: Check if delete was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    error_log("POST received: " . print_r($_POST, true));
}

// Handle status update
if (isset($_POST['update_status'])) {
    $requestId = intval($_POST['request_id']);
    $newStatus = $conn->real_escape_string($_POST['status']);
    $processedBy = $_SESSION['user_id'];
    
    $conn->query("UPDATE document_requests SET status = '$newStatus', processed_by = $processedBy WHERE id = $requestId");
    $_SESSION['message'] = "Na-update na ang status ng request!";
    header("Location: documents.php");
    exit();
}

// Handle DELETE request - FIXED VERSION WITH AUTO_INCREMENT RESET
if (isset($_POST['delete_request']) && isset($_POST['request_id'])) {
    $requestId = intval($_POST['request_id']);
    
    // Only allow deletion if status is Completed or Cancelled
    $check = $conn->query("SELECT status FROM document_requests WHERE id = $requestId");
    if ($check && $check->num_rows > 0) {
        $row = $check->fetch_assoc();
        if (in_array($row['status'], ['Completed', 'Cancelled'])) {
            $deleteResult = $conn->query("DELETE FROM document_requests WHERE id = $requestId");
            if ($deleteResult) {
                // CHECK IF TABLE IS EMPTY - RESET ID TO 1 IF EMPTY
                $countResult = $conn->query("SELECT COUNT(*) as total FROM document_requests");
                if ($countResult) {
                    $countRow = $countResult->fetch_assoc();
                    if ($countRow['total'] == 0) {
                        // Reset auto increment to 1 when table is empty
                        $conn->query("ALTER TABLE document_requests AUTO_INCREMENT = 1");
                    }
                }
                
                $_SESSION['message'] = "Matagumpay na na-delete ang request #$requestId!";
            } else {
                $_SESSION['message'] = "Error sa pag-delete: " . $conn->error;
            }
        } else {
            $_SESSION['message'] = "Error: Puwede lang i-delete ang Completed o Cancelled requests! (Status: " . $row['status'] . ")";
        }
    } else {
        $_SESSION['message'] = "Error: Hindi mahanap ang request #$requestId";
    }
    header("Location: documents.php");
    exit();
}

// Get all requests with resident info
$requests = $conn->query("
    SELECT dr.*, r.first_name, r.last_name, r.resident_id, r.address, u.full_name as processor_name
    FROM document_requests dr 
    JOIN residents r ON dr.resident_id = r.id 
    LEFT JOIN users u ON dr.processed_by = u.id
    ORDER BY dr.requested_date DESC
");

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Mga Request ng Dokumento</h2>
    <p>Pamamahala ng mga request para sa barangay documents</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-success" style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-file-alt"></i> Listahan ng mga Request</h3>
        <a href="request_document.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Bagong Request
        </a>
    </div>
    <div class="card-body">
        <div class="search-filter">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchRequests" placeholder="Hanapin ang request..." onkeyup="searchTable('searchRequests', 'requestsTable')">
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="requestsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Request Code</th>
                        <th>Residente</th>
                        <th>Dokumento</th>
                        <th>Status</th>
                        <th>Petsa</th>
                        <th>Aksyon</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $requests->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><strong><?php echo $row['request_code']; ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?><br>
                            <small style="color: #6b7280;"><?php echo $row['resident_id']; ?></small>
                        </td>
                        <td><?php echo $row['document_type']; ?></td>
                        <td>
                            <span class="status-badge <?php 
                                $statusClass = strtolower(str_replace(' ', '-', $row['status']));
                                echo $statusClass;
                            ?>" style="
                                <?php 
                                if($row['status'] == 'Completed') echo 'background: #d1fae5; color: #065f46;';
                                elseif($row['status'] == 'Cancelled') echo 'background: #fee2e2; color: #991b1b;';
                                elseif($row['status'] == 'Pending') echo 'background: #fef3c7; color: #92400e;';
                                elseif($row['status'] == 'Processing') echo 'background: #dbeafe; color: #1e40af;';
                                elseif($row['status'] == 'Ready for Pickup') echo 'background: #e0e7ff; color: #3730a3;';
                                ?>
                                padding: 5px 10px;
                                border-radius: 20px;
                                font-size: 12px;
                                font-weight: 600;
                            ">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($row['requested_date'])); ?></td>
                        <td>
                            <div style="display: flex; gap: 5px;">
                                <button class="btn btn-primary" onclick="showUpdateModal(<?php echo $row['id']; ?>, '<?php echo $row['request_code']; ?>', '<?php echo $row['status']; ?>')" style="padding: 5px 10px; font-size: 12px;">
                                    <i class="fas fa-edit"></i> Update
                                </button>
                                
                                <?php if (in_array($row['status'], ['Completed', 'Cancelled'])): ?>
                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Sigurado ka bang gusto mong i-delete ang request <?php echo $row['request_code']; ?>?');">
                                    <input type="hidden" name="request_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="delete_request" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px; background: #ef4444; color: white; border: none; border-radius: 5px; cursor: pointer;">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if ($requests->num_rows == 0): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 30px; color: #6b7280;">
                            <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            Walang makitang request
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div id="updateModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 10px; width: 90%; max-width: 500px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <div style="padding: 20px; background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: white; border-radius: 10px 10px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0;"><i class="fas fa-edit"></i> I-update ang Status</h3>
            <button onclick="closeUpdateModal()" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <form method="POST" action="">
            <div style="padding: 20px;">
                <input type="hidden" name="request_id" id="modalRequestId">
                <p>Request Code: <strong id="modalRequestCode"></strong></p>
                
                <div class="form-group">
                    <label>Bagong Status *</label>
                    <select name="status" id="modalStatus" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                        <option value="Pending">Pending</option>
                        <option value="Processing">Processing</option>
                        <option value="Ready for Pickup">Ready for Pickup</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
            </div>
            <div style="padding: 20px; border-top: 1px solid #e5e7eb; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeUpdateModal()" style="padding: 10px 20px; background: #6b7280; color: white; border: none; border-radius: 5px; cursor: pointer;">Kanselahin</button>
                <button type="submit" name="update_status" style="padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 5px; cursor: pointer;">
                    <i class="fas fa-save"></i> I-save
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showUpdateModal(id, code, status) {
    document.getElementById('modalRequestId').value = id;
    document.getElementById('modalRequestCode').textContent = code;
    document.getElementById('modalStatus').value = status;
    document.getElementById('updateModal').style.display = 'flex';
}

function closeUpdateModal() {
    document.getElementById('updateModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('updateModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Search table function
function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const filter = input.value.toUpperCase();
    const table = document.getElementById(tableId);
    const tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) {
        const td = tr[i].getElementsByTagName('td');
        let found = false;
        for (let j = 0; j < td.length; j++) {
            if (td[j]) {
                const txtValue = td[j].textContent || td[j].innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        tr[i].style.display = found ? '' : 'none';
    }
}
</script>

<?php include 'includes/footer.php'; ?>