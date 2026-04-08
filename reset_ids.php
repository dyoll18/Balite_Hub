<?php
// WARNING: Only use this for testing/development!
// This will delete ALL requests and reset the auto-increment

require_once 'includes/db_connect.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    die("Admin only!");
}

if (isset($_POST['confirm_reset'])) {
    // Delete all requests
    $conn->query("DELETE FROM document_requests");
    // Reset auto-increment
    $conn->query("ALTER TABLE document_requests AUTO_INCREMENT = 1");
    
    echo "<div style='padding: 20px; background: #d1fae5; color: #065f46;'>Successfully reset all request IDs!</div>";
    echo "<a href='documents.php'>Go back</a>";
    exit();
}
?>

<div style="padding: 40px; max-width: 600px; margin: 0 auto;">
    <h2 style="color: #ef4444;"><i class="fas fa-exclamation-triangle"></i> Warning!</h2>
    <p>This will delete ALL document requests and reset the ID counter to 1.</p>
    <p>This action cannot be undone!</p>
    
    <form method="POST" action="">
        <button type="submit" name="confirm_reset" style="padding: 15px 30px; background: #ef4444; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">
            Yes, Reset All IDs
        </button>
        <a href="documents.php" style="margin-left: 20px; color: #6b7280;">Cancel</a>
    </form>
</div>