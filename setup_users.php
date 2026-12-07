<?php
/**
 * ONE-TIME USER SETUP SCRIPT
 * Visit this page once to create/reset all default users with correct password hashes.
 * DELETE THIS FILE after running it.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance();
$results = [];

$users = [
    [
        'username'  => 'admin',
        'password'  => 'Admin@2025',
        'full_name' => 'System Administrator',
        'role'      => 'admin',
        'email'     => null,
        'agency'    => null,
    ],
    [
        'username'  => 'staff',
        'password'  => 'Staff@2025',
        'full_name' => 'Staff Officer',
        'role'      => 'staff',
        'email'     => null,
        'agency'    => null,
    ],
    [
        'username'  => 'efcc_user',
        'password'  => 'Agency@2025',
        'full_name' => 'EFCC Representative',
        'role'      => 'agency_user',
        'email'     => 'reports@efcc.gov.ng',
        'agency'    => 'EFCC - Economic and Financial Crimes Commission',
    ],
    [
        'username'  => 'icpc_user',
        'password'  => 'Agency@2025',
        'full_name' => 'ICPC Representative',
        'role'      => 'agency_user',
        'email'     => 'reports@icpc.gov.ng',
        'agency'    => 'ICPC - Independent Corrupt Practices Commission',
    ],
    [
        'username'  => 'ccb_user',
        'password'  => 'Agency@2025',
        'full_name' => 'CCB Representative',
        'role'      => 'agency_user',
        'email'     => 'reports@ccb.gov.ng',
        'agency'    => 'CCB - Code of Conduct Bureau',
    ],
    [
        'username'  => 'cso_user',
        'password'  => 'CSO@2025',
        'full_name' => 'Civil Society Monitor',
        'role'      => 'cso',
        'email'     => 'monitor@tinnigeria.org',
        'agency'    => 'Transparency International Nigeria',
    ],
];

foreach ($users as $u) {
    $hash = password_hash($u['password'], PASSWORD_BCRYPT, ['cost' => 12]);

    // Check if user exists
    $existing = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$u['username']]);

    if ($existing) {
        // Update existing user
        $db->execute(
            "UPDATE users SET password_hash = ?, full_name = ?, role = ?, email = ?, agency_name = ?, is_active = 1, login_attempts = 0, locked_until = NULL WHERE username = ?",
            [$hash, $u['full_name'], $u['role'], $u['email'], $u['agency'], $u['username']]
        );
        $results[] = ['action' => 'UPDATED', 'username' => $u['username'], 'password' => $u['password'], 'role' => $u['role']];
    } else {
        // Insert new user
        $db->execute(
            "INSERT INTO users (username, password_hash, full_name, role, email, agency_name, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)",
            [$u['username'], $hash, $u['full_name'], $u['role'], $u['email'], $u['agency']]
        );
        $results[] = ['action' => 'CREATED', 'username' => $u['username'], 'password' => $u['password'], 'role' => $u['role']];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Setup</title>
<style>
body { font-family: Arial, sans-serif; max-width: 800px; margin: 40px auto; padding: 20px; }
h1 { color: #1e3c72; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th { background: #1e3c72; color: white; padding: 10px; text-align: left; }
td { padding: 10px; border-bottom: 1px solid #ddd; }
.created { color: green; font-weight: bold; }
.updated { color: orange; font-weight: bold; }
.warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 16px; margin-top: 24px; border-radius: 4px; }
.portal-table { margin-top: 30px; }
</style>
</head>
<body>
<h1>✅ User Setup Complete</h1>
<p>All users have been created/updated with correct password hashes.</p>

<table>
    <tr><th>Action</th><th>Username</th><th>Password</th><th>Role</th></tr>
    <?php foreach ($results as $r): ?>
    <tr>
        <td class="<?php echo strtolower($r['action']); ?>"><?php echo $r['action']; ?></td>
        <td><strong><?php echo htmlspecialchars($r['username']); ?></strong></td>
        <td><code><?php echo htmlspecialchars($r['password']); ?></code></td>
        <td><?php echo htmlspecialchars($r['role']); ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<h2 style="margin-top:32px;">Login Credentials & Portal URLs</h2>
<table class="portal-table">
    <tr><th>Portal</th><th>URL</th><th>Username</th><th>Password</th></tr>
    <tr><td>Admin</td><td><a href="admin/login.php">admin/login.php</a></td><td>admin</td><td>Admin@2025</td></tr>
    <tr><td>Staff</td><td><a href="staff/login.php">staff/login.php</a></td><td>staff</td><td>Staff@2025</td></tr>
    <tr><td>EFCC Portal</td><td><a href="agency/login.php">agency/login.php</a></td><td>efcc_user</td><td>Agency@2025</td></tr>
    <tr><td>ICPC Portal</td><td><a href="agency/login.php">agency/login.php</a></td><td>icpc_user</td><td>Agency@2025</td></tr>
    <tr><td>CCB Portal</td><td><a href="agency/login.php">agency/login.php</a></td><td>ccb_user</td><td>Agency@2025</td></tr>
    <tr><td>CSO Portal</td><td><a href="cso/login.php">cso/login.php</a></td><td>cso_user</td><td>CSO@2025</td></tr>
</table>

<div class="warning">
    <strong>⚠️ IMPORTANT — Delete this file after use.</strong><br>
    This file resets passwords and must not remain accessible. Delete
    <code><?php echo __FILE__; ?></code> now.
</div>
</body>
</html>
