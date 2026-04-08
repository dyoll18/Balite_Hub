<?php
require_once 'includes/db_connect.php';
checkLogin();

$pageTitle = 'Mga Residente';

$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// Handle DELETE resident
if (isset($_POST['delete_resident'])) {
    $residentId = intval($_POST['resident_id']);
    
    // Check if resident has pending document requests
    $checkRequests = $conn->query("SELECT COUNT(*) as count FROM document_requests WHERE resident_id = $residentId AND status NOT IN ('Completed', 'Cancelled')");
    $pendingCount = $checkRequests->fetch_assoc()['count'];
    
    if ($pendingCount > 0) {
        $_SESSION['message'] = "Error: Hindi maaaring i-delete ang residente na may pending document requests!";
    } else {
        $conn->query("DELETE FROM residents WHERE id = $residentId");
        $_SESSION['message'] = "Matagumpay na na-delete ang residente!";
    }
    header("Location: residents.php");
    exit();
}

// Search functionality
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$whereClause = $search ? "WHERE (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR resident_id LIKE '%$search%')" : "";

$residents = $conn->query("
    SELECT r.*, 
    (SELECT COUNT(*) FROM document_requests WHERE resident_id = r.id) as total_requests
    FROM residents r 
    $whereClause
    ORDER BY r.date_registered DESC
");

include 'includes/header.php';
?>

<div class="dashboard-header">
    <h2>Mga Residente</h2>
    <p>Pamamahala ng mga rehistradong residente</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-success" style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="content-card">
    <div class="card-header">
        <h3><i class="fas fa-users"></i> Listahan ng mga Residente</h3>
        <a href="add_resident.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Magdagdag
        </a>
    </div>
    <div class="card-body">
        
        <!-- Search Box -->
        <div class="search-filter" style="margin-bottom: 20px;">
            <form method="GET" action="" style="display: flex; gap: 10px;">
                <div class="search-box" style="flex: 1;">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Hanapin ayon sa pangalan o ID..." value="<?php echo htmlspecialchars($search); ?>" style="width: 100%;">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Hanapin
                </button>
                <?php if ($search): ?>
                <a href="residents.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> I-clear
                </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table" id="residentsTable">
                <thead>
                    <tr>
                        <th>Resident ID</th>
                        <th>Pangalan</th>
                        <th>Edad</th>
                        <th>Contact</th>
                        <th>Requests</th>
                        <th style="width: 200px;">Aksyon</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $residents->fetch_assoc()): 
                        // FIX: Check if birth_date exists before calculating age
                        $age = 0;
                        if (!empty($row['birthdate']) && $row['birthdate'] != '0000-00-00') {
                            $birthDate = new DateTime($row['birthdate']);
                            $today = new DateTime();
                            $age = $birthDate->diff($today)->y;
                        } elseif (!empty($row['birthdate']) && $row['birthdate'] != '0000-00-00') {
                            // Fallback to birthdate if birthdate doesn't exist
                            $birthDate = new DateTime($row['birthdate']);
                            $today = new DateTime();
                            $age = $birthDate->diff($today)->y;
                        }
                    ?>
                    <tr>
                        <td><strong><?php echo $row['resident_id']; ?></strong></td>
                        <td>
                            <?php echo htmlspecialchars($row['last_name'] . ', ' . $row['first_name']); ?>
                            <?php if (!empty($row['middle_name'])): ?>
                            <small style="color: #6b7280; display: block;"><?php echo $row['middle_name']; ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $age > 0 ? $age . ' taon' : 'N/A'; ?></td>
                        <td><?php echo !empty($row['contact_number']) ? $row['contact_number'] : 'N/A'; ?></td>
                        <td>
                            <span style="background: #dbeafe; color: #1e40af; padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 600;">
                                <?php echo $row['total_requests']; ?>
                            </span>
                        </td>
                        <td>
                            <!-- FIX: Horizontal button layout with smaller sizes -->
                            <div style="display: flex; gap: 5px; flex-wrap: nowrap; justify-content: center;">
                                <a href="view_resident.php?id=<?php echo $row['id']; ?>" class="btn btn-info" style="padding: 6px 10px; font-size: 12px; background: #3b82f6; color: white; text-decoration: none; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap;">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit_resident.php?id=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding: 6px 10px; font-size: 12px; background: #f59e0b; color: white; text-decoration: none; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="request_document.php?resident_id=<?php echo $row['id']; ?>" class="btn btn-success" style="padding: 6px 10px; font-size: 12px; background: #10b981; color: white; text-decoration: none; border-radius: 4px; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap;">
                                    <i class="fas fa-file-alt"></i>
                                </a>
                                <form method="POST" action="" style="display: inline; margin: 0;" onsubmit="return confirmDelete('<?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>', <?php echo $row['total_requests']; ?>)">
                                    <input type="hidden" name="resident_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="delete_resident" class="btn btn-danger" style="padding: 6px 10px; font-size: 12px; background: #ef4444; color: white; border: none; border-radius: 4px; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if ($residents->num_rows == 0): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #6b7280;">
                            <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                            <?php echo $search ? 'Walang residente na tumutugma sa "' . htmlspecialchars($search) . '"' : 'Walang rehistradong residente'; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmDelete(name, requestCount) {
    if (requestCount > 0) {
        alert('Hindi maaaring i-delete si ' + name + ' dahil mayroon siyang ' + requestCount + ' document request(s).');
        return false;
    }
    return confirm('Sigurado ka bang gusto mong i-delete si ' + name + '?');
}
</script>

<?php include 'includes/footer.php'; ?>