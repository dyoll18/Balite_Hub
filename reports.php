<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'Mga Ulat';

// Date range filter
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Statistics
$totalRequests = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE DATE(requested_date) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['count'];
$completedRequests = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE status = 'Completed' AND DATE(requested_date) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['count'];
$pendingRequests = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE status = 'Pending' AND DATE(requested_date) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['count'];
$cancelledRequests = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE status = 'Cancelled' AND DATE(requested_date) BETWEEN '$startDate' AND '$endDate'")->fetch_assoc()['count'];

// Document type breakdown
$docTypes = $conn->query("
    SELECT document_type, COUNT(*) as count, 
    SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed
    FROM document_requests 
    WHERE DATE(requested_date) BETWEEN '$startDate' AND '$endDate'
    GROUP BY document_type 
    ORDER BY count DESC
");

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Mga Ulat at Statistics</h2>
    <p>Mga report at analysis ng barangay transactions</p>
</div>

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-filter"></i> Filter ng Petsa</h3>
    </div>
    <div class="card-body">
        <form method="GET" action="" class="form-row">
            <div class="form-group">
                <label>Mula sa Petsa</label>
                <input type="date" name="start_date" value="<?php echo $startDate; ?>">
            </div>
            <div class="form-group">
                <label>Hanggang Petsa</label>
                <input type="date" name="end_date" value="<?php echo $endDate; ?>">
            </div>
            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> I-filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-file-alt"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($totalRequests); ?></h3>
            <p>Kabuuang Requests</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($completedRequests); ?></h3>
            <p>Nakumpleto</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($pendingRequests); ?></h3>
            <p>Nakabinbin</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?php echo number_format($cancelledRequests); ?></h3>
            <p>Nakansela</p>
        </div>
    </div>
</div>

<div class="content-card" style="margin-top: 20px;">
    <div class="card-header">
        <h3><i class="fas fa-chart-pie"></i> Uri ng Dokumento</h3>
    </div>
    <div class="card-body">
        <?php if ($docTypes->num_rows > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Dokumento</th>
                    <th>Bilang</th>
                    <th>Nakumpleto</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $docTypes->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['document_type']; ?></td>
                    <td><strong><?php echo $row['count']; ?></strong></td>
                    <td><?php echo $row['completed']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="text-align: center; color: #6b7280; padding: 20px;">Walang data sa napiling petsa</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>