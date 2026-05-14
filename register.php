<?php
/**
 * Registration Page
 */

require_once 'auth.php';

$error = '';
$success = '';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

define('ADMIN_SECRET_KEY', 'admin@secret123');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username         = trim($_POST['username'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role             = $_POST['role'] ?? 'reader';
    $admin_key        = trim($_POST['admin_key'] ?? '');

    $allowed_roles = ['reader', 'author', 'admin'];
    if (!in_array($role, $allowed_roles)) {
        $role = 'reader';
    }

    if ($role === 'admin' && $admin_key !== ADMIN_SECRET_KEY) {
        $error = 'Invalid admin secret key. Contact the system administrator.';
    }

    if (empty($error)) {
        if (empty($username) || empty($email) || empty($password)) {
            $error = 'Please fill in all required fields';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters';
        } else {
            $result = registerUser($username, $email, $password, $role);
            if ($result['success']) {
                $success = 'Registration successful! You can now <a href="login.php">login</a>.';
            } else {
                $error = $result['message'] ?? 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Blogify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 0;
        }
        .register-card { background: white; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); overflow: hidden; }
        .register-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
        .form-control:focus, .form-select:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25); }
        .btn-register { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; color: white; padding: 12px; font-weight: 600; }
        .btn-register:hover { background: linear-gradient(135deg, #5a6fd6 0%, #6a4190 100%); color: white; }
        #admin-key-group { display: none; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="register-card">
                <div class="register-header">
                    <i class="fas fa-user-plus fa-3x mb-3"></i>
                    <h3>Create Account</h3>
                    <p class="mb-0">Join our blog community</p>
                </div>
                <div class="card-body p-4">

                    <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i><?= $success ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="password" required minlength="6">
                            </div>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="role" id="role" onchange="toggleAdminKey(this.value)">
                                <option value="reader" <?= (($_POST['role'] ?? 'reader') === 'reader') ? 'selected' : '' ?>>Reader – Can read posts and comment</option>
                                <option value="author" <?= (($_POST['role'] ?? '') === 'author') ? 'selected' : '' ?>>Author – Can create and manage own posts</option>
                                <option value="admin"  <?= (($_POST['role'] ?? '') === 'admin')  ? 'selected' : '' ?>>Admin – Full system access</option>
                            </select>
                        </div>
                        <div class="mb-3 p-3 bg-warning bg-opacity-10 border border-warning rounded" id="admin-key-group">
                            <label class="form-label fw-bold"><i class="fas fa-key me-1 text-warning"></i>Admin Secret Key <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-shield-alt"></i></span>
                                <input type="password" class="form-control" name="admin_key" id="admin_key" placeholder="Enter admin secret key">
                            </div>
                            <small class="text-muted mt-1 d-block">Required for admin registration. Contact your system administrator for this key.</small>
                        </div>
                        <button type="submit" class="btn btn-register w-100 mt-1">
                            <i class="fas fa-user-plus me-1"></i> Create Account
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <p class="mb-0">Already have an account? <a href="login.php">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleAdminKey(role) {
        const group = document.getElementById('admin-key-group');
        const input = document.getElementById('admin_key');
        if (role === 'admin') {
            group.style.display = 'block';
            input.required = true;
        } else {
            group.style.display = 'none';
            input.required = false;
            input.value = '';
        }
    }
    toggleAdminKey(document.getElementById('role').value);
</script>
</body>
</html>