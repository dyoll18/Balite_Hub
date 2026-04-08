<?php
require_once 'includes/db_connect.php';
checkLogin();

if (!isset($_GET['id'])) {
    header("Location: residents.php");
    exit();
}

$residentId = intval($_GET['id']);

// Get resident details
$result = $conn->query("SELECT * FROM residents WHERE id = $residentId");
if ($result->num_rows == 0) {
    header("Location: residents.php");
    exit();
}

$resident = $result->fetch_assoc();

// Get document requests history
$requests = $conn->query("
    SELECT * FROM document_requests 
    WHERE resident_id = $residentId 
    ORDER BY requested_date DESC
");

$pageTitle = 'Profile ni ' . $resident['first_name'] . ' ' . $resident['last_name'];

include 'includes/header.php';

$age = date_diff(date_create($resident['birthdate']), date_create('today'))->y;
?>

<div class="dashboard-header">
    <h2>Resident Profile</h2>
    <p>Detalyadong impormasyon ng residente</p>
</div>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    
    <!-- Profile Card -->
    <div class="content-card">
        <div class="card-header" style="text-align: center; padding: 30px;">
            <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 40px;">
                <i class="fas fa-user"></i>
            </div>
            <h3 style="margin: 0;"><?php echo htmlspecialchars($resident['first_name'] . ' ' . $resident['last_name']); ?></h3>
            <p style="color: #6b7280; margin: 5px 0;"><?php echo $resident['resident_id']; ?></p>
            <span style="display: inline-block; padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: 600; <?php echo $resident['status'] == 'Active' ? 'background: #d1fae5; color: #065f46;' : 'background: #fee2e2; color: #991b1b;'; ?>">
                <?php echo $resident['status']; ?>
            </span>
        </div>
        <div class="card-body">
            <div style="margin-bottom: 15px;">
                <small style="color: #6b7280; display: block; margin-bottom: 5px;">Edad</small>
                <strong><?php echo $age; ?> taon</strong>
            </div>
            <div style="margin-bottom: 15px;">
                <small style="color: #6b7280; display: block; margin-bottom: 5px;">Kasarian</small>
                <strong><?php echo $resident['gender']; ?></strong>
            </div>
            <div style="margin-bottom: 15px;">
                <small style="color: #6b7280; display: block; margin-bottom: 5px;">Estado Sibil</small>
                <strong><?php echo $resident['civil_status']; ?></strong>
            </div>
            <div style="margin-bottom: 15px;">
                <small style="color: #6b7280; display: block; margin-bottom: 5px;">Petsa ng Kapanganakan</small>
                <strong><?php echo date('F d, Y', strtotime($resident['birthdate'])); ?></strong>
            </div>
            <div>
                <small style="color: #6b7280; display: block; margin-bottom: 5px;">Petsa ng Rehistro</small>
                <strong><?php echo date('F d, Y', strtotime($resident['date_registered'])); ?></strong>
            </div>
        </div>
    </div>

    <!-- Details & Requests -->
    <div>
        <!-- Contact Info -->
        <div class="content-card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h3><i class="fas fa-address-card"></i> Contact Information</h3>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <small style="color: #6b7280; display: block; margin-bottom: 5px;">Tirahan</small>
                        <p><?php echo nl2br(htmlspecialchars($resident['address'])); ?></p>
                    </div>
                    <div>
                        <small style="color: #6b7280; display: block; margin-bottom: 5px;">Numero ng Telepono</small>
                        <p><i class="fas fa-phone" style="color: #10b981; margin-right: 5px;"></i> <?php echo $resident['contact_number'] ?: 'N/A'; ?></p>
                        
                        <?php if ($resident['email']): ?>
                        <small style="color: #6b7280; display: block; margin: 15px 0 5px;">Email</small>
                        <p><i class="fas fa-envelope" style="color: #3b82f6; margin-right: 5px;"></i> <?php echo $resident['email']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Document Requests History -->
        <div class="content-card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3><i class="fas fa-file-alt"></i> Kasaysayan ng mga Request</h3>
                <a href="request_document.php?resident_id=<?php echo $resident['id']; ?>" class="btn btn-success" style="padding: 8px 15px; font-size: 12px;">
                    <i class="fas fa-plus"></i> Bagong Request
                </a>
            </div>
            <div class="card-body">
                <?php if ($requests->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Request Code</th>
                                <th>Dokumento</th>
                                <th>Status</th>
                                <th>Petsa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($req = $requests->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo $req['request_code']; ?></strong></td>
                                <td><?php echo $req['document_type']; ?></td>
                                <td>
                                    <span style="padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 600;
                                        <?php 
                                        switch($req['status']) {
                                            case 'Completed': echo 'background: #d1fae5; color: #065f46;'; break;
                                            case 'Pending': echo 'background: #fef3c7; color: #92400e;'; break;
                                            case 'Processing': echo 'background: #dbeafe; color: #1e40af;'; break;
                                            case 'Ready for Pickup': echo 'background: #e0e7ff; color: #3730a3;'; break;
                                            case 'Cancelled': echo 'background: #fee2e2; color: #991b1b;'; break;
                                        }
                                        ?>">
                                        <?php echo $req['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($req['requested_date'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <p style="text-align: center; color: #6b7280; padding: 30px;">
                    <i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 10px; display: block;"></i>
                    Walang document requests
                </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Action Buttons -->
        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <a href="edit_resident.php?id=<?php echo $resident['id']; ?>" class="btn btn-primary" style="flex: 1; text-align: center;">
                <i class="fas fa-edit"></i> I-edit ang Profile
            </a>
            <a href="residents.php" class="btn btn-secondary" style="flex: 1; text-align: center;">
                <i class="fas fa-arrow-left"></i> Bumalik sa Listahan
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>