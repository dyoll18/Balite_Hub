<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'Dashboard';

// Get statistics
$totalResidents = $conn->query("SELECT COUNT(*) as count FROM residents WHERE status = 'Active'")->fetch_assoc()['count'];
$totalRequests = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE status != 'Completed'")->fetch_assoc()['count'];
$pendingRequests = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE status = 'Pending'")->fetch_assoc()['count'];
$completedToday = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE DATE(requested_date) = CURDATE() AND status = 'Completed'")->fetch_assoc()['count'];

// Get recent requests
$recentRequests = $conn->query("
    SELECT dr.*, r.first_name, r.last_name, r.resident_id as res_id 
    FROM document_requests dr 
    JOIN residents r ON dr.resident_id = r.id 
    ORDER BY dr.requested_date DESC 
    LIMIT 5
");

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Dashboard</h2>
    <p>Maligayang pagdating, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($totalResidents); ?></h3>
            <p>Mga Aktibong Residente</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="fas fa-file-alt"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($totalRequests); ?></h3>
            <p>Kabuuang Request</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon red">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($pendingRequests); ?></h3>
            <p>Nakabinbing Request</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($completedToday); ?></h3>
            <p>Nakumpleto Ngayon</p>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> Mga Kamakailang Request</h3>
        <a href="documents.php" class="btn btn-primary" style="width: auto;">
            <i class="fas fa-eye"></i> Tingnan Lahat
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table" id="recentTable">
                <thead>
                    <tr>
                        <th>Request Code</th>
                        <th>Residente</th>
                        <th>Dokumento</th>
                        <th>Status</th>
                        <th>Petsa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $recentRequests->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo $row['request_code']; ?></strong></td>
                        <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                        <td><?php echo $row['document_type']; ?></td>
                        <td><span class="status-badge <?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($row['requested_date'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($recentRequests->num_rows == 0): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 30px; color: #6b7280;">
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

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-bolt"></i> Mabilis na Aksyon</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
            <a href="add_resident.php" class="btn btn-success" style="justify-content: flex-start; padding: 20px;">
                <i class="fas fa-user-plus" style="font-size: 24px;"></i>
                <div style="text-align: left;">
                    <div style="font-weight: 600;">Magdagdag ng Residente</div>
                    <div style="font-size: 12px; opacity: 0.9; font-weight: 400;">Bagong rehistro</div>
                </div>
            </a>
            
            <a href="request_document.php" class="btn btn-primary" style="justify-content: flex-start; padding: 20px;">
                <i class="fas fa-file-signature" style="font-size: 24px;"></i>
                <div style="text-align: left;">
                    <div style="font-weight: 600;">Request ng Dokumento</div>
                    <div style="font-size: 12px; opacity: 0.9; font-weight: 400;">Bagong request</div>
                </div>
            </a>
            
            <a href="residents.php" class="btn btn-secondary" style="justify-content: flex-start; padding: 20px;">
                <i class="fas fa-search" style="font-size: 24px;"></i>
                <div style="text-align: left;">
                    <div style="font-weight: 600;">Hanapin ang Residente</div>
                    <div style="font-size: 12px; opacity: 0.9; font-weight: 400;">Search</div>
                </div>
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>