<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'I-edit ang Residente';

$error = '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get resident data
$result = $conn->query("SELECT * FROM residents WHERE id = $id");
if ($result->num_rows == 0) {
    header("Location: residents.php");
    exit();
}
$resident = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstName = $conn->real_escape_string($_POST['first_name']);
    $middleName = $conn->real_escape_string($_POST['middle_name']);
    $lastName = $conn->real_escape_string($_POST['last_name']);
    $suffix = $conn->real_escape_string($_POST['suffix']);
    $birthdate = $_POST['birthdate'];
    $gender = $_POST['gender'];
    $civilStatus = $_POST['civil_status'];
    $address = $conn->real_escape_string($_POST['address']);
    $contactNumber = $conn->real_escape_string($_POST['contact_number']);
    $email = $conn->real_escape_string($_POST['email']);
    $occupation = $conn->real_escape_string($_POST['occupation']);
    $voterStatus = $_POST['voter_status'];
    $pwd = $_POST['pwd'];
    $seniorCitizen = $_POST['senior_citizen'];
    $status = $_POST['status'];
    
    $query = "UPDATE residents SET 
              first_name = '$firstName',
              middle_name = '$middleName',
              last_name = '$lastName',
              suffix = '$suffix',
              birthdate = '$birthdate',
              gender = '$gender',
              civil_status = '$civilStatus',
              address = '$address',
              contact_number = '$contactNumber',
              email = '$email',
              occupation = '$occupation',
              voter_status = '$voterStatus',
              pwd = '$pwd',
              senior_citizen = '$seniorCitizen',
              status = '$status'
              WHERE id = $id";
    
    if ($conn->query($query)) {
        $_SESSION['message'] = "Matagumpay na na-update ang impormasyon ng residente!";
        header("Location: residents.php");
        exit();
    } else {
        $error = "May naganap na error: " . $conn->error;
    }
}

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>I-edit ang Residente</h2>
    <p>Resident ID: <?php echo $resident['resident_id']; ?></p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-edit"></i> I-update ang Impormasyon</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="" id="editResidentForm">
            <div class="form-section">
                <h4><i class="fas fa-user"></i> Personal na Impormasyon</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" required value="<?php echo htmlspecialchars($resident['first_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name" value="<?php echo htmlspecialchars($resident['middle_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" required value="<?php echo htmlspecialchars($resident['last_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Suffix</label>
                        <select name="suffix">
                            <option value="">Wala</option>
                            <option value="Jr." <?php echo $resident['suffix'] == 'Jr.' ? 'selected' : ''; ?>>Jr.</option>
                            <option value="Sr." <?php echo $resident['suffix'] == 'Sr.' ? 'selected' : ''; ?>>Sr.</option>
                            <option value="II" <?php echo $resident['suffix'] == 'II' ? 'selected' : ''; ?>>II</option>
                            <option value="III" <?php echo $resident['suffix'] == 'III' ? 'selected' : ''; ?>>III</option>
                            <option value="IV" <?php echo $resident['suffix'] == 'IV' ? 'selected' : ''; ?>>IV</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Birthdate *</label>
                        <input type="date" name="birthdate" required value="<?php echo $resident['birthdate']; ?>">
                    </div>
                    <div class="form-group">
                        <label>Gender *</label>
                        <select name="gender" required>
                            <option value="Male" <?php echo $resident['gender'] == 'Male' ? 'selected' : ''; ?>>Lalaki</option>
                            <option value="Female" <?php echo $resident['gender'] == 'Female' ? 'selected' : ''; ?>>Babae</option>
                            <option value="Other" <?php echo $resident['gender'] == 'Other' ? 'selected' : ''; ?>>Iba Pa</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Civil Status *</label>
                        <select name="civil_status" required>
                            <option value="Single" <?php echo $resident['civil_status'] == 'Single' ? 'selected' : ''; ?>>Single</option>
                            <option value="Married" <?php echo $resident['civil_status'] == 'Married' ? 'selected' : ''; ?>>May Asawa</option>
                            <option value="Widowed" <?php echo $resident['civil_status'] == 'Widowed' ? 'selected' : ''; ?>>Balo/Balowa</option>
                            <option value="Separated" <?php echo $resident['civil_status'] == 'Separated' ? 'selected' : ''; ?>>Hiwalay</option>
                            <option value="Divorced" <?php echo $resident['civil_status'] == 'Divorced' ? 'selected' : ''; ?>>Annulled/Divorced</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" required>
                            <option value="Active" <?php echo $resident['status'] == 'Active' ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo $resident['status'] == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="Deceased" <?php echo $resident['status'] == 'Deceased' ? 'selected' : ''; ?>>Deceased</option>
                            <option value="Moved Out" <?php echo $resident['status'] == 'Moved Out' ? 'selected' : ''; ?>>Moved Out</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h4><i class="fas fa-home"></i> Tirahan at Contact</h4>
                <div class="form-group">
                    <label>Address *</label>
                    <textarea name="address" required><?php echo htmlspecialchars($resident['address']); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="tel" name="contact_number" value="<?php echo htmlspecialchars($resident['contact_number']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($resident['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Occupation</label>
                        <input type="text" name="occupation" value="<?php echo htmlspecialchars($resident['occupation']); ?>">
                    </div>
                </div>
            </div>
            
            <div class="form-section">
                <h4><i class="fas fa-info-circle"></i> Karagdagang Impormasyon</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Voter Status</label>
                        <select name="voter_status">
                            <option value="Not Registered" <?php echo $resident['voter_status'] == 'Not Registered' ? 'selected' : ''; ?>>Hindi Rehistrado</option>
                            <option value="Registered" <?php echo $resident['voter_status'] == 'Registered' ? 'selected' : ''; ?>>Rehistrado</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>PWD?</label>
                        <select name="pwd">
                            <option value="No" <?php echo $resident['pwd'] == 'No' ? 'selected' : ''; ?>>Hindi</option>
                            <option value="Yes" <?php echo $resident['pwd'] == 'Yes' ? 'selected' : ''; ?>>Oo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Senior Citizen?</label>
                        <select name="senior_citizen">
                            <option value="No" <?php echo $resident['senior_citizen'] == 'No' ? 'selected' : ''; ?>>Hindi</option>
                            <option value="Yes" <?php echo $resident['senior_citizen'] == 'Yes' ? 'selected' : ''; ?>>Oo</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                <a href="residents.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Kanselahin
                </a>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> I-update
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>