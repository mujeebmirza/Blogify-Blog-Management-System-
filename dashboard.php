<?php
/**
 * Dashboard Page - Role-based Access Control
 *
 * Readers should not access the dashboard. Only admin/author.
 */

require_once 'auth.php';

requireAuthor();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'reader';
$username = $_SESSION['username'] ?? '';

if ($user_role === 'admin') {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM posts WHERE status = 'published'");
    $publishedPosts = $stmt->fetch();
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM posts WHERE status = 'draft'");
    $draftPosts = $stmt->fetch();
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $totalUsers = $stmt->fetch();
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM comments WHERE status = 'pending'");
    $pendingComments = $stmt->fetch();
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM comments WHERE status = 'approved'");
    $approvedComments = $stmt->fetch();
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $totalCategories = $stmt->fetch();

    $stmt = $pdo->query("SELECT p.*, u.username FROM posts p LEFT JOIN users u ON p.user_id = u.user_id ORDER BY p.created_at DESC LIMIT 10");
    $recentPosts = $stmt->fetchAll();
} else {
    // author
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM posts WHERE user_id = ? AND status = 'published'");
    $stmt->execute([$user_id]);
    $myPublishedPosts = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM posts WHERE user_id = ? AND status = 'draft'");
    $stmt->execute([$user_id]);
    $myDraftPosts = $stmt->fetch();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM comments c
        JOIN posts p ON p.post_id = c.post_id
        WHERE p.user_id = ? AND c.status = 'pending'
    ");
    $stmt->execute([$user_id]);
    $myPendingComments = $stmt->fetch();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM comments c
        JOIN posts p ON p.post_id = c.post_id
        WHERE p.user_id = ? AND c.status = 'approved'
    ");
    $stmt->execute([$user_id]);
    $myApprovedComments = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT post_id, title, status, created_at FROM posts WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $myPosts = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Blogify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 12px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: #34495e; color: white; }
        .stat-card { border: none; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-icon { font-size: 2rem; opacity: 0.8; }
        .role-badge { font-size: 0.75rem; padding: 5px 10px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="p-3 text-center border-bottom">
                    <i class="fas fa-blog fa-2x"></i>
                    <h5 class="mt-2">Blogify</h5>
                    <span class="badge bg-<?= $user_role === 'admin' ? 'danger' : ($user_role === 'author' ? 'info' : 'secondary') ?> role-badge">
                        <?= strtoupper($user_role) ?>
                    </span>
                </div>
                <nav class="nav flex-column">
                    <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                    
                    <?php if (in_array($user_role, ['admin', 'author'])): ?>
                    <a href="posts.php"><i class="fas fa-file-alt me-2"></i> Posts</a>
                    <?php endif; ?>
                    
                    <?php if (in_array($user_role, ['admin', 'author'])): ?>
                    <a href="comments.php"><i class="fas fa-comments me-2"></i> Comments</a>
                    <?php endif; ?>
                    
                    <?php if ($user_role === 'admin'): ?>
                    <a href="categories.php"><i class="fas fa-folder me-2"></i> Categories</a>
                    <a href="users.php"><i class="fas fa-users me-2"></i> Users</a>
                    <a href="reports.php"><i class="fas fa-chart-bar me-2"></i> Reports</a>
                    <?php endif; ?>

                    <a href="index.php"><i class="fas fa-home me-2"></i> View Blog</a>
                    <a href="auth.php?action=logout"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2 class="mb-2">Dashboard</h2>
                <p class="text-muted">Welcome back, <strong><?= htmlspecialchars($username) ?></strong>! 
                    <span class="badge bg-<?= $user_role === 'admin' ? 'danger' : ($user_role === 'author' ? 'info' : 'secondary') ?>">
                        <?= strtoupper($user_role) ?>
                    </span>
                </p>

                <!-- ==================== ADMIN DASHBOARD ==================== -->
                <?php if ($user_role === 'admin'): ?>
                
                <div class="alert alert-info">
                    <i class="fas fa-crown"></i> <strong>Admin Panel</strong> - You have full access to manage all content.
                </div>

                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <h3><?= $publishedPosts['total'] ?></h3>
                                <p class="mb-0">Published Posts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <h3><?= $draftPosts['total'] ?></h3>
                                <p class="mb-0">Draft Posts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <h3><?= $approvedComments['total'] ?></h3>
                                <p class="mb-0">Comments</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <h3><?= $totalUsers['total'] ?></h3>
                                <p class="mb-0">Users</p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($pendingComments['total'] > 0): ?>
                <div class="alert alert-warning">
                    <h5><i class="fas fa-exclamation-triangle"></i> Pending Actions</h5>
                    <ul class="mb-0">
                        <?php if ($pendingComments['total'] > 0): ?><li><?= $pendingComments['total'] ?> comments awaiting approval</li><?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="card mt-4">
                    <div class="card-header"><h5>All Recent Posts</h5></div>
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead><tr><th>Title</th><th>Author</th><th>Status</th><th>Date</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentPosts as $post): ?>
                                <tr>
                                    <td><?= htmlspecialchars($post['title']) ?></td>
                                    <td><?= htmlspecialchars($post['username']) ?></td>
                                    <td><span class="badge bg-<?= $post['status'] === 'published' ? 'success' : 'warning' ?>"><?= $post['status'] ?></span></td>
                                    <td><?= date('M d, Y', strtotime($post['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ==================== AUTHOR DASHBOARD ==================== -->
                <?php elseif ($user_role === 'author'): ?>
                
                <div class="alert alert-info">
                    <i class="fas fa-pen"></i> <strong>Author Panel</strong> - You can create and manage your own posts. You can view all posts and comments.
                </div>

                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <h3><?= $myPublishedPosts['total'] ?></h3>
                                <p class="mb-0">My Published Posts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <h3><?= $myDraftPosts['total'] ?></h3>
                                <p class="mb-0">My Draft Posts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-secondary text-white">
                            <div class="card-body">
                                <h3><?= $myPendingComments['total'] ?></h3>
                                <p class="mb-0">Pending Comments</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <h3><?= $myApprovedComments['total'] ?></h3>
                                <p class="mb-0">Approved Comments</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">My Posts</h5>
                                <a href="posts.php" class="btn btn-sm btn-primary">Manage My Posts</a>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>Title</th><th>Status</th><th>Date</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($myPosts as $post): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($post['title']) ?></td>
                                            <td><span class="badge bg-<?= $post['status'] === 'published' ? 'success' : 'warning' ?>"><?= $post['status'] ?></span></td>
                                            <td><?= date('M d', strtotime($post['created_at'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>