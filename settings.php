<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'Settings';

$message = '';
$error = '';

// Get current user info
$userId = $_SESSION['user_id'];
$userResult = $conn->query("SELECT * FROM users WHERE id = $userId");
$user = $userResult->fetch_assoc();

// Handle profile update
if (isset($_POST['update_profile'])) {
    $fullName = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $contact = $conn->real_escape_string($_POST['contact']);
    
    $conn->query("UPDATE users SET full_name = '$fullName', email = '$email', contact = '$contact' WHERE id = $userId");
    $_SESSION['full_name'] = $fullName;
    $message = "Na-update na ang profile!";
}

// Handle password change
if (isset($_POST['change_password'])) {
    $currentPass = $_POST['current_password'];
    $newPass = $_POST['new_password'];
    $confirmPass = $_POST['confirm_password'];
    
    if (password_verify($currentPass, $user['password'])) {
        if ($newPass === $confirmPass) {
            if (strlen($newPass) >= 6) {
                $hashedPass = password_hash($newPass, PASSWORD_DEFAULT);
                $conn->query("UPDATE users SET password = '$hashedPass' WHERE id = $userId");
                $message = "Matagumpay na napalitan ang password!";
            } else {
                $error = "Ang password ay dapat mayroong 6 na characters pataas!";
            }
        } else {
            $error = "Hindi magkatugma ang bagong password!";
        }
    } else {
        $error = "Mali ang kasalukuyang password!";
    }
}

// Get barangay info (from settings table or create default)
$settingsResult = $conn->query("SELECT * FROM settings WHERE id = 1");
if ($settingsResult->num_rows == 0) {
    $conn->query("INSERT INTO settings (barangay_name, address, captain, contact) VALUES ('Barangay Balite', '', '', '')");
    $settingsResult = $conn->query("SELECT * FROM settings WHERE id = 1");
}
$settings = $settingsResult->fetch_assoc();

// Handle barangay info update
if (isset($_POST['update_barangay'])) {
    $brgyName = $conn->real_escape_string($_POST['barangay_name']);
    $address = $conn->real_escape_string($_POST['address']);
    $captain = $conn->real_escape_string($_POST['captain']);
    $contact = $conn->real_escape_string($_POST['brgy_contact']);
    
    $conn->query("UPDATE settings SET barangay_name = '$brgyName', address = '$address', captain = '$captain', contact = '$contact' WHERE id = 1");
    $message = "Na-update na ang impormasyon ng barangay!";
}

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Settings</h2>
    <p>Pamamahala ng account at sistema</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="content-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 20px;">
    
    <!-- Profile Settings -->
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-user"></i> Profile</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="form-group">
                    <label>Buong Pangalan</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="contact" value="<?php echo htmlspecialchars($user['contact'] ?? ''); ?>">
                </div>
                <button type="submit" name="update_profile" class="btn btn-success">
                    <i class="fas fa-save"></i> I-save ang Profile
                </button>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-lock"></i> Palitan ang Password</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="form-group">
                    <label>Kasalukuyang Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>Bagong Password</label>
                    <input type="password" name="new_password" required minlength="6">
                    <small style="color: #6b7280;">Minimum 6 characters</small>
                </div>
                <div class="form-group">
                    <label>Kumpirmahin ang Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-success">
                    <i class="fas fa-key"></i> Palitan ang Password
                </button>
            </form>
        </div>
    </div>

    <!-- Barangay Info -->
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-landmark"></i> Impormasyon ng Barangay</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="form-group">
                    <label>Pangalan ng Barangay</label>
                    <input type="text" name="barangay_name" value="<?php echo htmlspecialchars($settings['barangay_name'] ?? 'Barangay Balite'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="2"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Punong Barangay</label>
                    <input type="text" name="captain" value="<?php echo htmlspecialchars($settings['captain'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Contact Number ng Barangay</label>
                    <input type="text" name="brgy_contact" value="<?php echo htmlspecialchars($settings['contact'] ?? ''); ?>">
                </div>
                <button type="submit" name="update_barangay" class="btn btn-success">
                    <i class="fas fa-save"></i> I-save
                </button>
            </form>
        </div>
    </div>

    <!-- System Info -->
    <div class="content-card">
        <div class="card-header">
            <h3><i class="fas fa-info-circle"></i> Impormasyon ng Sistema</h3>
        </div>
        <div class="card-body">
            <p><strong>Version:</strong> Balite-Hub v1.0</p>
            <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
            <p><strong>Database:</strong> MySQL</p>
            <p><strong>User Role:</strong> <?php echo ucfirst($_SESSION['role']); ?></p>
            <p><strong>Last Login:</strong> <?php echo date('F d, Y h:i A'); ?></p>
            
            <hr style="margin: 20px 0;">
            
            <a href="logout.php" class="btn btn-danger" style="width: 100%;" onclick="return confirm('Sigurado ka bang gusto mong mag-log out?')">
                <i class="fas fa-sign-out-alt"></i> Mag-log Out
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>