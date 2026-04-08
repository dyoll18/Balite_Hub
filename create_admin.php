<?php
require_once 'includes/db_connect.php';

// Delete old admin users para walang gulo
$conn->query("DELETE FROM users WHERE username = 'admin'");

// New admin details
$new_username = 'admin';
$new_password = 'admin123';  // Ito yung password mo
$full_name = 'Barangay Captain';
$role = 'admin';

// Hash the password properly
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Insert new admin
$query = "INSERT INTO users (username, password, full_name, role) 
          VALUES ('$new_username', '$hashed_password', '$full_name', '$role')";

if ($conn->query($query)) {
    echo "<h2 style='color: green;'>✅ Success!</h2>";
    echo "<p>New admin created:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> $new_username</li>";
    echo "<li><strong>Password:</strong> $new_password</li>";
    echo "<li><strong>Name:</strong> $full_name</li>";
    echo "</ul>";
    echo "<p><a href='index.php' style='background: blue; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login</a></p>";
    
    // Auto delete this file for security
    echo "<script>
        setTimeout(function() {
            alert('Admin created! You can now delete create_admin.php file for security.');
        }, 1000);
    </script>";
} else {
    echo "<h2 style='color: red;'>❌ Error:</h2>";
    echo "<p>" . $conn->error . "</p>";
}
?>