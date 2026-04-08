<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'Request ng Dokumento';

$error = '';
$success = '';

// Get resident if pre-selected
$residentId = isset($_GET['resident_id']) ? intval($_GET['resident_id']) : 0;
$resident = null;
if ($residentId) {
    $result = $conn->query("SELECT * FROM residents WHERE id = $residentId");
    $resident = $result->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $residentId = intval($_POST['resident_id']);
    $documentType = $conn->real_escape_string($_POST['document_type']);
    $purpose = $conn->real_escape_string($_POST['purpose']);
    $pickupDate = $_POST['pickup_date'];
    
    $requestCode = generateRequestCode($conn);
    
    $query = "INSERT INTO document_requests (request_code, resident_id, document_type, purpose, pickup_date) 
              VALUES ('$requestCode', $residentId, '$documentType', '$purpose', '$pickupDate')";
    
    if ($conn->query($query)) {
        // ADD NOTIFICATION - Get resident name
        $resResult = $conn->query("SELECT first_name, last_name FROM residents WHERE id = $residentId");
        $resName = $resResult->fetch_assoc();
        $residentName = $resName['first_name'] . ' ' . $resName['last_name'];
        
        addNotification(
            "Bagong document request: $documentType mula kay $residentName",
            "document",
            "documents.php"
        );
        
        $_SESSION['message'] = "Matagumpay na na-submit ang request! Code: $requestCode";
        header("Location: documents.php");
        exit();
    } else {
        $error = "May naganap na error: " . $conn->error;
    }
}

// Get all active residents for dropdown
$residents = $conn->query("SELECT id, resident_id, first_name, last_name FROM residents WHERE status = 'Active' ORDER BY last_name");

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Request ng Dokumento</h2>
    <p>Mag-request ng barangay document</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-file-signature"></i> Form ng Request</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="" id="requestForm">
            <div class="form-section">
                <h4><i class="fas fa-user"></i> Impormasyon ng Residente</h4>
                <div class="form-group">
                    <label>Pumili ng Residente *</label>
                    <select name="resident_id" required style="padding: 12px 15px;">
                        <option value="">-- Pumili ng Residente --</option>
                        <?php while ($row = $residents->fetch_assoc()): ?>
                        <option value="<?php echo $row['id']; ?>" <?php echo ($resident && $resident['id'] == $row['id']) ? 'selected' : ''; ?>>
                            <?php echo $row['resident_id'] . ' - ' . $row['last_name'] . ', ' . $row['first_name']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-section">
                <h4><i class="fas fa-file-alt"></i> Detalye ng Dokumento</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Uri ng Dokumento *</label>
                        <select name="document_type" required>
                            <option value="">-- Pumili --</option>
                            <option value="Barangay Clearance">Barangay Clearance</option>
                            <option value="Barangay Certificate">Barangay Certificate</option>
                            <option value="Certificate of Indigency">Certificate of Indigency</option>
                            <option value="Certificate of Residency">Certificate of Residency</option>
                            <option value="Business Permit">Business Permit</option>
                            <option value="Good Moral Character">Good Moral Character</option>
                            <option value="First Time Job Seeker">First Time Job Seeker</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Petsa ng Pickup *</label>
                        <input type="date" name="pickup_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Layunin / Purpose *</label>
                    <textarea name="purpose" required placeholder="Ilagay ang layunin ng request (hal: scholarship, employment, etc.)"></textarea>
                </div>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                <a href="documents.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Kanselahin
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-paper-plane"></i> I-submit ang Request
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>