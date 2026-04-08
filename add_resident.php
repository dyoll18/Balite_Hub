<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'Magdagdag ng Residente';

$error = '';
$success = '';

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
    
    // Generate unique resident ID
    $residentId = generateResidentId($conn);
    
    $query = "INSERT INTO residents (resident_id, first_name, middle_name, last_name, suffix, birthdate, gender, civil_status, address, contact_number, email, occupation, voter_status, pwd, senior_citizen, status, date_registered) 
              VALUES ('$residentId', '$firstName', '$middleName', '$lastName', '$suffix', '$birthdate', '$gender', '$civilStatus', '$address', '$contactNumber', '$email', '$occupation', '$voterStatus', '$pwd', '$seniorCitizen', 'Active', NOW())";
    
    if ($conn->query($query)) {
        // ADD NOTIFICATION
        addNotification(
            "Bagong residente na naidagdag: $firstName $lastName (ID: $residentId)",
            "resident",
            "residents.php"
        );
        
        $_SESSION['message'] = "Matagumpay na naidagdag ang residente! ID: $residentId";
        header("Location: residents.php");
        exit();
    } else {
        $error = "May naganap na error: " . $conn->error;
    }
}

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Magdagdag ng Bagong Residente</h2>
    <p>Ilagay ang impormasyon ng bagong residente</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error" style="background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-user-plus"></i> Form ng Rehistrasyon</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="" id="addResidentForm">
            <div style="margin-bottom: 30px;">
                <h4 style="color: #1e3a8a; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">
                    <i class="fas fa-user"></i> Personal na Impormasyon
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" required placeholder="Hal: Juan" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                    </div>
                    <div class="form-group">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name" placeholder="Hal: Dela Cruz" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" required placeholder="Hal: Santos" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                    </div>
                    <div class="form-group">
                        <label>Suffix</label>
                        <select name="suffix" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <option value="">Wala</option>
                            <option value="Jr.">Jr.</option>
                            <option value="Sr.">Sr.</option>
                            <option value="II">II</option>
                            <option value="III">III</option>
                            <option value="IV">IV</option>
                        </select>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
                    <div class="form-group">
                        <label>Birthdate *</label>
                        <input type="date" name="birthdate" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                    </div>
                    <div class="form-group">
                        <label>Gender *</label>
                        <select name="gender" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <option value="">Pumili...</option>
                            <option value="Male">Lalaki</option>
                            <option value="Female">Babae</option>
                            <option value="Other">Iba Pa</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Civil Status *</label>
                        <select name="civil_status" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <option value="">Pumili...</option>
                            <option value="Single">Single</option>
                            <option value="Married">May Asawa</option>
                            <option value="Widowed">Balo/Balowa</option>
                            <option value="Separated">Hiwalay</option>
                            <option value="Divorced">Annulled/Divorced</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 30px;">
                <h4 style="color: #1e3a8a; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">
                    <i class="fas fa-home"></i> Tirahan at Contact
                </h4>
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Address *</label>
                    <textarea name="address" required placeholder="Buong address (Purok, Barangay, Lungsod)" rows="3" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;"></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="tel" name="contact_number" placeholder="09XXXXXXXXX" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="halimbawa@email.com" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                    </div>
                    <div class="form-group">
                        <label>Occupation</label>
                        <input type="text" name="occupation" placeholder="Trabaho" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                    </div>
                </div>
            </div>
            
            <div style="margin-bottom: 30px;">
                <h4 style="color: #1e3a8a; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">
                    <i class="fas fa-info-circle"></i> Karagdagang Impormasyon
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div class="form-group">
                        <label>Voter Status</label>
                        <select name="voter_status" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <option value="Not Registered">Hindi Rehistrado</option>
                            <option value="Registered">Rehistrado</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>PWD?</label>
                        <select name="pwd" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <option value="No">Hindi</option>
                            <option value="Yes">Oo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Senior Citizen?</label>
                        <select name="senior_citizen" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 5px;">
                            <option value="No">Hindi</option>
                            <option value="Yes">Oo</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 30px;">
                <a href="residents.php" class="btn btn-secondary" style="padding: 12px 25px; background: #6b7280; color: white; text-decoration: none; border-radius: 5px;">
                    <i class="fas fa-times"></i> Kanselahin
                </a>
                <button type="submit" class="btn btn-success" style="padding: 12px 25px; background: #10b981; color: white; border: none; border-radius: 5px; cursor: pointer;">
                    <i class="fas fa-save"></i> I-save ang Residente
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>