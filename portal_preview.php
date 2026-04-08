<?php
require_once 'includes/db_connect.php';

$pageTitle = 'Barangay Balite Portal';

// Initialize variables
$error = '';
$success = '';
$step = isset($_GET['step']) ? $_GET['step'] : 'register';

// Get current resident info if available (from session or localStorage will handle persistence)
$currentResident = null;
if (isset($_SESSION['temp_resident_id'])) {
    $resId = intval($_SESSION['temp_resident_id']);
    $resResult = $conn->query("SELECT first_name, last_name, middle_name, resident_id FROM residents WHERE id = $resId");
    if ($resResult && $resResult->num_rows > 0) {
        $currentResident = $resResult->fetch_assoc();
    }
}

// Handle resident self-registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_resident'])) {
    $firstName = $conn->real_escape_string($_POST['first_name']);
    $lastName = $conn->real_escape_string($_POST['last_name']);
    $middleName = $conn->real_escape_string($_POST['middle_name']);
    $birthDate = $_POST['birth_date'];
    $gender = $_POST['gender'];
    $civilStatus = $_POST['civil_status'];
    $address = $conn->real_escape_string($_POST['address']);
    $contact = $conn->real_escape_string($_POST['contact']);
    $email = $conn->real_escape_string($_POST['email']);
    
    // Check if resident already exists
    $check = $conn->query("SELECT id FROM residents WHERE first_name = '$firstName' AND last_name = '$lastName' AND birthdate = '$birthDate'");
    if ($check->num_rows > 0) {
        $error = "May existing record na para sa residenteng ito. Mangyaring pumunta sa barangay hall para sa verification.";
    } else {
        $residentId = generateResidentId($conn);
        $query = "INSERT INTO residents (resident_id, first_name, last_name, middle_name, birthdate, gender, civil_status, address, contact_number, email, status, date_registered) 
                  VALUES ('$residentId', '$firstName', '$lastName', '$middleName', '$birthDate', '$gender', '$civilStatus', '$address', '$contact', '$email', 'Active', NOW())";
        
        if ($conn->query($query)) {
            $newResidentId = $conn->insert_id;
            
            // Refresh current resident info
            $resResult = $conn->query("SELECT first_name, last_name, middle_name, resident_id FROM residents WHERE id = $newResidentId");
            $currentResident = $resResult->fetch_assoc();
            
            // ADD NOTIFICATION for admin
            addNotification(
                "Bagong online registration: $firstName $lastName (ID: $residentId)",
                "resident",
                "residents.php"
            );
            
            // Store registration data in session for localStorage backup
            $_SESSION['resident_data'] = [
                'id' => $newResidentId,
                'resident_id' => $residentId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'email' => $email,
                'contact' => $contact
            ];
            
            $success = "Matagumpay na na-register! Ang iyong Resident ID ay: <strong>$residentId</strong>. Maaari ka nang mag-request ng dokumento.";
            $_SESSION['temp_resident_id'] = $newResidentId;
            $_SESSION['is_registered'] = true;
            $step = 'request';
        } else {
            $error = "May naganap na error: " . $conn->error;
        }
    }
}

// Handle document request from public
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['public_request'])) {
    $residentId = intval($_POST['resident_id']);
    $documentType = $conn->real_escape_string($_POST['document_type']);
    $purpose = $conn->real_escape_string($_POST['purpose']);
    $pickupDate = $_POST['pickup_date'];
    
    $requestCode = generateRequestCode($conn);
    
    $query = "INSERT INTO document_requests (request_code, resident_id, document_type, purpose, pickup_date, status, requested_date) 
              VALUES ('$requestCode', $residentId, '$documentType', '$purpose', '$pickupDate', 'Pending', NOW())";
    
    if ($conn->query($query)) {
        // Get resident name for notification
        $resResult = $conn->query("SELECT first_name, last_name FROM residents WHERE id = $residentId");
        $resName = $resResult->fetch_assoc();
        $residentName = $resName['first_name'] . ' ' . $resName['last_name'];
        
        // ADD NOTIFICATION for admin
        addNotification(
            "Bagong online request: $documentType mula kay $residentName",
            "document",
            "documents.php"
        );
        
        $success = "Matagumpay na na-submit ang request!<br>Ang iyong <strong>Request Code ay: $requestCode</strong><br>Please screenshot o itala ito para sa tracking.";
    } else {
        $error = "May naganap na error: " . $conn->error;
    }
}

// Track request status
$trackResult = null;
if (isset($_POST['track_request'])) {
    $trackCode = $conn->real_escape_string($_POST['track_code']);
    $trackResult = $conn->query("
        SELECT dr.*, r.first_name, r.last_name 
        FROM document_requests dr 
        JOIN residents r ON dr.resident_id = r.id 
        WHERE dr.request_code = '$trackCode'
    ");
}

// Check if user is registered via session flag
$isRegistered = isset($_SESSION['is_registered']) && $_SESSION['is_registered'] === true;
?>
<!DOCTYPE html>
<html lang="tl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Online Services</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .public-header {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            color: white;
            padding: 40px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .public-header h1 { font-size: 2.5em; margin-bottom: 10px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        .public-header p { font-size: 1.2em; opacity: 0.9; }
        .portal-container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .portal-tabs {
            display: flex; gap: 10px; margin-bottom: 30px; 
            background: rgba(255,255,255,0.1); padding: 10px; 
            border-radius: 15px; backdrop-filter: blur(10px);
        }
        .portal-tab {
            flex: 1; padding: 15px; background: rgba(255,255,255,0.1);
            border: none; cursor: pointer; font-size: 14px; font-weight: 600;
            color: white; border-radius: 10px; transition: all 0.3s;
        }
        .portal-tab.active { background: white; color: #667eea; }
        .portal-section { display: none; animation: fadeIn 0.5s; }
        .portal-section.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        
        /* User info banner showing who's requesting */
        .user-info-banner {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .user-info-banner .avatar {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }
        .user-info-banner .details h3 {
            margin: 0;
            font-size: 18px;
        }
        .user-info-banner .details p {
            margin: 5px 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        .user-info-banner .resident-id {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 10px;
            text-align: center;
        }
        .user-info-banner .resident-id small {
            display: block;
            opacity: 0.8;
            font-size: 12px;
        }
        .user-info-banner .resident-id strong {
            font-size: 16px;
            letter-spacing: 1px;
        }
        
        /* Unregister button styles */
        .unregister-section {
            text-align: center;
            margin-top: 15px;
            padding: 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }
        .btn-unregister {
            background: transparent;
            color: #fca5a5;
            border: 2px solid #fca5a5;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-unregister:hover {
            background: #ef4444;
            color: white;
            border-color: #ef4444;
        }
        
        .content-card {
            background: white; border-radius: 20px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3); overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white; padding: 20px;
        }
        .card-body { padding: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #374151; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 12px 15px; border: 2px solid #e5e7eb;
            border-radius: 10px; font-size: 14px; transition: all 0.3s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: #3b82f6;
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        @media (max-width: 600px) { 
            .form-row { grid-template-columns: 1fr; } 
            .user-info-banner { flex-direction: column; text-align: center; }
            .user-info-banner .resident-id { margin-left: 0; margin-top: 10px; }
        }
        
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 15px 30px; border: none; border-radius: 10px;
            font-size: 16px; font-weight: 600; cursor: pointer;
            transition: all 0.3s; text-decoration: none;
        }
        .btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; }
        .btn-primary { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white; }
        .btn-secondary { background: #6b7280; color: white; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        
        .alert {
            padding: 20px; border-radius: 15px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 2px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 2px solid #fecaca; }
        
        .track-result {
            background: #f8fafc; padding: 25px; border-radius: 15px;
            margin-top: 20px; border: 2px solid #e2e8f0;
        }
        .status-timeline {
            display: flex; justify-content: space-between; margin-top: 25px;
            position: relative;
        }
        .status-step {
            text-align: center; flex: 1; position: relative;
        }
        .status-step::after {
            content: ''; position: absolute; top: 20px; left: 50%;
            width: 100%; height: 4px; background: #e2e8f0; z-index: 1;
        }
        .status-step:last-child::after { display: none; }
        .status-icon {
            width: 40px; height: 40px; border-radius: 50%;
            background: #e2e8f0; display: flex; align-items: center; justify-content: center;
            margin: 0 auto 10px; position: relative; z-index: 2; transition: all 0.3s;
        }
        .status-step.completed .status-icon { background: #10b981; color: white; }
        .status-step.active .status-icon { background: #3b82f6; color: white; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.1); } }
        
        .request-code-box {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white; padding: 30px; border-radius: 15px;
            text-align: center; margin: 20px 0;
        }
        .request-code-box h2 { font-size: 2.5em; margin: 10px 0; letter-spacing: 3px; }
        
        /* Already registered notice */
        .registered-notice {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
        }
        .registered-notice i {
            font-size: 48px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<div class="public-header">
    <i class="fas fa-landmark" style="font-size: 48px; margin-bottom: 20px;"></i>
    <h1>Barangay Balite Portal</h1>
    <p>Online Document Request System</p>
</div>

<div class="portal-container">

    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <div class="portal-tabs">
        <button class="portal-tab <?php echo $step == 'register' ? 'active' : ''; ?>" onclick="showTab('register')" id="tab-register">
            <i class="fas fa-user-plus"></i> <span id="register-tab-text">Bagong Residente</span>
        </button>
        <button class="portal-tab <?php echo $step == 'request' ? 'active' : ''; ?>" onclick="showTab('request')" id="tab-request">
            <i class="fas fa-file-alt"></i> Request Dokumento
        </button>
        <button class="portal-tab" onclick="showTab('track')">
            <i class="fas fa-search"></i> I-track
        </button>
    </div>

    <!-- Registration Section - Hidden if already registered -->
    <div id="register" class="portal-section <?php echo $step == 'register' ? 'active' : ''; ?>">
        
        <!-- Show this if already registered -->
        <div id="already-registered-notice" class="registered-notice" style="display: none;">
            <i class="fas fa-check-circle"></i>
            <h3>Nakarehistro Ka Na!</h3>
            <p>Ikaw ay nakarehistro na bilang residente. Maaari ka nang mag-request ng dokumento.</p>
            <button class="btn btn-success" onclick="showTab('request')" style="margin-top: 15px;">
                <i class="fas fa-file-alt"></i> Mag-request Ngayon
            </button>
        </div>

        <!-- Registration Form - Hidden if already registered -->
        <div id="registration-form-container">
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-user-plus"></i> Rehistro ng Residente</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="registration-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Apelyido *</label>
                                <input type="text" name="last_name" id="reg-last-name" required>
                            </div>
                            <div class="form-group">
                                <label>Pangalan *</label>
                                <input type="text" name="first_name" id="reg-first-name" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Gitnang Pangalan</label>
                            <input type="text" name="middle_name" id="reg-middle-name">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Petsa ng Kapanganakan *</label>
                                <input type="date" name="birth_date" id="reg-birth-date" required>
                            </div>
                            <div class="form-group">
                                <label>Kasarian *</label>
                                <select name="gender" id="reg-gender" required>
                                    <option value="">Pumili</option>
                                    <option value="Male">Lalaki</option>
                                    <option value="Female">Babae</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Estado Sibil *</label>
                            <select name="civil_status" id="reg-civil-status" required>
                                <option value="">Pumili</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Widowed">Widowed</option>
                                <option value="Separated">Separated</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Tirahan *</label>
                            <textarea name="address" rows="3" required placeholder="House No., Street, Barangay Balite..." id="reg-address"></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Numero ng Telepono *</label>
                                <input type="tel" name="contact" required placeholder="09XXXXXXXXX" id="reg-contact">
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" placeholder="optional@email.com" id="reg-email">
                            </div>
                        </div>
                        
                        <button type="submit" name="register_resident" class="btn btn-success" style="width: 100%; justify-content: center;">
                            <i class="fas fa-save"></i> I-submit ang Rehistro
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Section - Shows user info banner if registered -->
    <div id="request" class="portal-section <?php echo $step == 'request' ? 'active' : ''; ?>">
        
        <!-- User Info Banner - Shows when registered -->
        <div id="user-banner" style="display: none;">
            <div class="user-info-banner">
                <div class="avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="details">
                    <h3>Nagre-request bilang:</h3>
                    <p id="banner-name">Resident Name</p>
                </div>
                <div class="resident-id">
                    <small>Resident ID</small>
                    <strong id="banner-resident-id">RES-0000</strong>
                </div>
            </div>
            
            <!-- Unregister Section -->
            <div class="unregister-section">
                <button class="btn-unregister" onclick="confirmUnregister()">
                    <i class="fas fa-user-times"></i> I-unregister (Magpalit ng Account)
                </button>
                <p style="font-size: 12px; color: #fca5a5; margin-top: 8px;">
                    Warning: Kapag nag-unregister, kailangan mong mag-register ulit para makapag-request.
                </p>
            </div>
        </div>

        <!-- Not Registered Warning -->
        <div id="not-registered-warning" class="alert alert-error" style="margin-bottom: 20px;">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>Kailangan munang mag-register!</strong><br>
                Mangyaring pumunta sa "Bagong Residente" tab para mag-register muna.
            </div>
        </div>
        
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-file-signature"></i> Request ng Dokumento</h3>
            </div>
            <div class="card-body">
                <!-- Form shown only when registered -->
                <div id="request-form-container" style="display: none;">
                    <form method="POST" action="">
                        <input type="hidden" name="resident_id" id="form-resident-id">
                        
                        <div class="form-group">
                            <label>Uri ng Dokumento *</label>
                            <select name="document_type" required>
                                <option value="">-- Pumili ng Dokumento --</option>
                                <option value="Barangay Clearance">Barangay Clearance</option>
                                <option value="Barangay Certificate">Barangay Certificate (Residency)</option>
                                <option value="Certificate of Indigency">Certificate of Indigency</option>
                                <option value="Good Moral Character">Certificate of Good Moral Character</option>
                                <option value="First Time Job Seeker">First Time Job Seeker Certificate</option>
                                <option value="Business Permit">Barangay Business Permit</option>
                                <option value="No Income Certificate">Certificate of No Income</option>
                                <option value="Solo Parent Certificate">Solo Parent Certificate</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Layunin / Purpose *</label>
                            <textarea name="purpose" rows="3" required placeholder="Para saan ang dokumentong ito? (hal: scholarship, trabaho, medical assistance, etc.)"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Petsa ng Pickup *</label>
                            <input type="date" name="pickup_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                            <small style="color: #6b7280;">Note: Minimum 1 day processing time</small>
                        </div>
                        
                        <button type="submit" name="public_request" class="btn btn-success" style="width: 100%; justify-content: center;">
                            <i class="fas fa-paper-plane"></i> I-submit ang Request
                        </button>
                    </form>
                </div>

                <!-- Prompt to register -->
                <div id="register-prompt" style="text-align: center; padding: 40px;">
                    <i class="fas fa-user-lock" style="font-size: 64px; color: #d1d5db; margin-bottom: 20px;"></i>
                    <h3 style="color: #6b7280; margin-bottom: 15px;">Kailangan munang mag-register</h3>
                    <p style="color: #9ca3af; margin-bottom: 25px;">Pumunta sa "Bagong Residente" tab para makapag-request ng dokumento.</p>
                    <button class="btn btn-primary" onclick="showTab('register')" style="justify-content: center;">
                        <i class="fas fa-user-plus"></i> Mag-register Ngayon
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Track Section -->
    <div id="track" class="portal-section">
        <div class="content-card">
            <div class="card-header">
                <h3><i class="fas fa-search"></i> I-track ang Request</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Request Code</label>
                        <input type="text" name="track_code" required placeholder="hal: REQ-2024-0001" style="text-transform: uppercase;">
                    </div>
                    <button type="submit" name="track_request" class="btn btn-primary" style="width: 100%; justify-content: center;">
                        <i class="fas fa-search"></i> Hanapin
                    </button>
                </form>

                <?php if ($trackResult && $trackResult->num_rows > 0): 
                    $track = $trackResult->fetch_assoc();
                    $statuses = ['Pending', 'Processing', 'Ready for Pickup', 'Completed'];
                    $currentStatus = array_search($track['status'], $statuses);
                    if ($currentStatus === false) $currentStatus = -1;
                ?>
                <div class="track-result">
                    <h4 style="margin-bottom: 15px; color: #1e3a8a;"><i class="fas fa-info-circle"></i> Request Details</h4>
                    <p><strong>Request Code:</strong> <span style="color: #3b82f6; font-size: 18px;"><?php echo $track['request_code']; ?></span></p>
                    <p><strong>Residente:</strong> <?php echo $track['first_name'] . ' ' . $track['last_name']; ?></p>
                    <p><strong>Dokumento:</strong> <?php echo $track['document_type']; ?></p>
                    <p><strong>Status:</strong> <span style="padding: 5px 15px; border-radius: 20px; background: #dbeafe; color: #1e40af; font-weight: 600;"><?php echo $track['status']; ?></span></p>
                    <p><strong>Petsa ng Request:</strong> <?php echo date('M d, Y', strtotime($track['requested_date'])); ?></p>
                    <p><strong>Pickup Date:</strong> <?php echo date('M d, Y', strtotime($track['pickup_date'])); ?></p>
                    
                    <div class="status-timeline">
                        <?php foreach ($statuses as $index => $status): 
                            $class = '';
                            if ($index < $currentStatus) $class = 'completed';
                            elseif ($index == $currentStatus) $class = 'active';
                        ?>
                        <div class="status-step <?php echo $class; ?>">
                            <div class="status-icon">
                                <?php if ($index < $currentStatus): ?>
                                    <i class="fas fa-check"></i>
                                <?php elseif ($index == $currentStatus): ?>
                                    <i class="fas fa-clock"></i>
                                <?php else: ?>
                                    <i class="fas fa-circle" style="font-size: 8px;"></i>
                                <?php endif; ?>
                            </div>
                            <small style="font-size: 11px; font-weight: 500;"><?php echo $status; ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php elseif (isset($_POST['track_request'])): ?>
                <div class="alert alert-error" style="margin-top: 20px;">
                    <i class="fas fa-exclamation-circle"></i> Walang nakitang request sa code na ito.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<script>
// Check registration status on page load
document.addEventListener('DOMContentLoaded', function() {
    checkRegistrationStatus();
});

function checkRegistrationStatus() {
    const residentData = localStorage.getItem('barangay_resident_data');
    
    if (residentData) {
        const data = JSON.parse(residentData);
        
        // Hide registration form, show "already registered" notice
        document.getElementById('registration-form-container').style.display = 'none';
        document.getElementById('already-registered-notice').style.display = 'block';
        
        // Update register tab text
        document.getElementById('register-tab-text').textContent = 'Nakarehistro Na';
        document.getElementById('tab-register').style.opacity = '0.7';
        
        // Show user banner in request tab
        document.getElementById('user-banner').style.display = 'block';
        document.getElementById('not-registered-warning').style.display = 'none';
        document.getElementById('register-prompt').style.display = 'none';
        document.getElementById('request-form-container').style.display = 'block';
        
        // Fill in resident data
        document.getElementById('banner-name').textContent = 
            data.first_name + ' ' + (data.middle_name ? data.middle_name + ' ' : '') + data.last_name;
        document.getElementById('banner-resident-id').textContent = data.resident_id;
        document.getElementById('form-resident-id').value = data.id;
        
        // Auto-switch to request tab if they just registered
        if (localStorage.getItem('just_registered') === 'true') {
            localStorage.removeItem('just_registered');
            showTab('request');
        }
    } else {
        // Not registered - show registration form
        document.getElementById('registration-form-container').style.display = 'block';
        document.getElementById('already-registered-notice').style.display = 'none';
        
        // Hide request form, show warning
        document.getElementById('user-banner').style.display = 'none';
        document.getElementById('not-registered-warning').style.display = 'block';
        document.getElementById('register-prompt').style.display = 'block';
        document.getElementById('request-form-container').style.display = 'none';
    }
}

// Handle registration form submission
document.getElementById('registration-form').addEventListener('submit', function(e) {
    // Let the form submit to server, but also save to localStorage for persistence
    const formData = {
        first_name: document.getElementById('reg-first-name').value,
        last_name: document.getElementById('reg-last-name').value,
        middle_name: document.getElementById('reg-middle-name').value,
        birth_date: document.getElementById('reg-birth-date').value,
        gender: document.getElementById('reg-gender').value,
        civil_status: document.getElementById('reg-civil-status').value,
        address: document.getElementById('reg-address').value,
        contact: document.getElementById('reg-contact').value,
        email: document.getElementById('reg-email').value
    };
    
    // Store temporarily until server confirms
    sessionStorage.setItem('pending_registration', JSON.stringify(formData));
});

// Function to confirm and handle unregister
function confirmUnregister() {
    if (confirm('Sigurado ka bang gusto mong mag-unregister?\n\nAng lahat ng iyong impormasyon ay mabubura sa device na ito at kailangan mong mag-register ulit para makapag-request ng dokumento.')) {
        unregisterResident();
    }
}

function unregisterResident() {
    // Clear localStorage
    localStorage.removeItem('barangay_resident_data');
    localStorage.removeItem('just_registered');
    
    // Clear sessionStorage
    sessionStorage.removeItem('pending_registration');
    
    // Reset UI
    document.getElementById('registration-form-container').style.display = 'block';
    document.getElementById('already-registered-notice').style.display = 'none';
    document.getElementById('register-tab-text').textContent = 'Bagong Residente';
    document.getElementById('tab-register').style.opacity = '1';
    
    document.getElementById('user-banner').style.display = 'none';
    document.getElementById('not-registered-warning').style.display = 'block';
    document.getElementById('register-prompt').style.display = 'block';
    document.getElementById('request-form-container').style.display = 'none';
    
    // Clear form fields
    document.getElementById('registration-form').reset();
    
    // Switch to register tab
    showTab('register');
    
    // Show success message (create temporary alert)
    const alert = document.createElement('div');
    alert.className = 'alert alert-success';
    alert.innerHTML = '<i class="fas fa-check-circle"></i> Matagumpay na na-unregister. Maaari ka nang mag-register muli.';
    document.querySelector('.portal-container').insertBefore(alert, document.querySelector('.portal-tabs'));
    
    setTimeout(() => alert.remove(), 5000);
}

function showTab(tabName) {
    document.querySelectorAll('.portal-section').forEach(section => {
        section.classList.remove('active');
    });
    document.querySelectorAll('.portal-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    document.getElementById(tabName).classList.add('active');
    event.target.classList.add('active');
}

// If server returns success, save to localStorage permanently
<?php if ($success && strpos($success, 'Matagumpay na na-register') !== false && isset($_SESSION['resident_data'])): ?>
    const residentData = <?php echo json_encode($_SESSION['resident_data']); ?>;
    localStorage.setItem('barangay_resident_data', JSON.stringify(residentData));
    localStorage.setItem('just_registered', 'true');
<?php endif; ?>
</script>

</body>
</html>