<?php
/**
 * Reports Page - Aggregate Functions and Statistics
 */

require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Reports are admin-only
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}

// Report 1: Posts by Status
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM posts 
    GROUP BY status
");
$postsByStatus = $stmt->fetchAll();

// Report 2: Comments by Status
$stmt = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM comments 
    GROUP BY status
");
$commentsByStatus = $stmt->fetchAll();

// Report 3: Posts by Category with aggregate
$stmt = $pdo->query("
    SELECT c.category_name, COUNT(p.post_id) as total_posts,
           SUM(CASE WHEN p.status = 'published' THEN 1 ELSE 0 END) as published,
           SUM(CASE WHEN p.status = 'draft' THEN 1 ELSE 0 END) as drafts
    FROM categories c
    LEFT JOIN posts p ON c.category_id = p.category_id
    GROUP BY c.category_id
    ORDER BY total_posts DESC
");
$postsByCategory = $stmt->fetchAll();

// Report 4: Users by Role
$stmt = $pdo->query("
    SELECT role, COUNT(*) as count 
    FROM users 
    GROUP BY role
");
$usersByRole = $stmt->fetchAll();

// Report 5: Monthly Posts (Subquery example)
$stmt = $pdo->query("
    SELECT DATE_FORMAT(published_at, '%Y-%m') as month, 
           COUNT(*) as post_count 
    FROM posts 
    WHERE status = 'published' 
    AND published_at IS NOT NULL
    GROUP BY DATE_FORMAT(published_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$monthlyPosts = $stmt->fetchAll();

// Report 6: Top Commented Posts (JOIN example)
$stmt = $pdo->query("
    SELECT p.title, COUNT(c.comment_id) as comment_count 
    FROM posts p
    LEFT JOIN comments c ON p.post_id = c.post_id AND c.status = 'approved'
    WHERE p.status = 'published'
    GROUP BY p.post_id
    ORDER BY comment_count DESC
    LIMIT 10
");
$topCommentedPosts = $stmt->fetchAll();

// Report 7: Average posts per user
$stmt = $pdo->query("
    SELECT AVG(post_count) as avg_posts 
    FROM (
        SELECT user_id, COUNT(*) as post_count 
        FROM posts 
        GROUP BY user_id
    ) as user_posts
");
$avgPosts = $stmt->fetch();

// Report 8: User activity (subquery)
$stmt = $pdo->query("
    SELECT u.username, 
           COALESCE(COUNT(p.post_id), 0) as post_count,
           COALESCE((SELECT COUNT(*) FROM comments WHERE user_id = u.user_id), 0) as comment_count
    FROM users u
    LEFT JOIN posts p ON u.user_id = p.user_id
    GROUP BY u.user_id
    ORDER BY post_count DESC
    LIMIT 10
");
$userActivity = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Blogify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 12px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: #34495e; color: white; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2 sidebar p-0">
                <div class="p-3 text-center border-bottom">
                    <i class="fas fa-blog fa-2x"></i>
                    <h5 class="mt-2">Blogify</h5>
                </div>
                <nav class="nav flex-column">
                    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                    <a href="posts.php"><i class="fas fa-file-alt me-2"></i> Posts</a>
                    <a href="categories.php"><i class="fas fa-folder me-2"></i> Categories</a>
                    <a href="comments.php"><i class="fas fa-comments me-2"></i> Comments</a>
                    <a href="users.php"><i class="fas fa-users me-2"></i> Users</a>
                    <a href="reports.php" class="active"><i class="fas fa-chart-bar me-2"></i> Reports</a>
                    <a href="index.php"><i class="fas fa-home me-2"></i> View Blog</a>
                    <a href="auth.php?action=logout"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <div class="col-md-10 p-4">
                <h2>Reports & Analytics</h2>
                <p class="text-muted">Detailed statistics using aggregate functions, JOINs, and subqueries</p>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?= array_sum(array_column($postsByStatus, 'count')) ?></h3>
                                <p class="mb-0">Total Posts</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?= array_sum(array_column($commentsByStatus, 'count')) ?></h3>
                                <p class="mb-0">Total Comments</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h3><?= round($avgPosts['avg_posts'] ?? 0, 1) ?></h3>
                                <p class="mb-0">Avg Posts/User</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Posts by Status -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header"><h5>Posts by Status</h5></div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>Status</th><th>Count</th><th>%</th></tr></thead>
                                    <tbody>
                                        <?php $totalPosts = array_sum(array_column($postsByStatus, 'count')); ?>
                                        <?php foreach ($postsByStatus as $row): ?>
                                        <tr>
                                            <td><span class="badge bg-<?= $row['status'] === 'published' ? 'success' : ($row['status'] === 'draft' ? 'warning' : 'secondary') ?>"><?= $row['status'] ?></span></td>
                                            <td><?= $row['count'] ?></td>
                                            <td><?= $totalPosts > 0 ? round($row['count'] / $totalPosts * 100, 1) : 0 ?>%</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Comments by Status -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header"><h5>Comments by Status</h5></div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>Status</th><th>Count</th><th>%</th></tr></thead>
                                    <tbody>
                                        <?php $totalComments = array_sum(array_column($commentsByStatus, 'count')); ?>
                                        <?php foreach ($commentsByStatus as $row): ?>
                                        <tr>
                                            <td><span class="badge bg-<?= $row['status'] === 'approved' ? 'success' : ($row['status'] === 'pending' ? 'warning' : 'danger') ?>"><?= $row['status'] ?></span></td>
                                            <td><?= $row['count'] ?></td>
                                            <td><?= $totalComments > 0 ? round($row['count'] / $totalComments * 100, 1) : 0 ?>%</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Posts by Category -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header"><h5>Posts by Category (JOIN)</h5></div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>Category</th><th>Total</th><th>Published</th><th>Drafts</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($postsByCategory as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['category_name']) ?></td>
                                            <td><?= $row['total_posts'] ?></td>
                                            <td><span class="badge bg-success"><?= $row['published'] ?></span></td>
                                            <td><span class="badge bg-warning"><?= $row['drafts'] ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Users by Role -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header"><h5>Users by Role</h5></div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>Role</th><th>Count</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($usersByRole as $row): ?>
                                        <tr>
                                            <td><span class="badge bg-<?= $row['role'] === 'admin' ? 'danger' : ($row['role'] === 'author' ? 'info' : 'secondary') ?>"><?= $row['role'] ?></span></td>
                                            <td><?= $row['count'] ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Top Commented Posts -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header"><h5>Top Commented Posts (JOIN)</h5></div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>Post</th><th>Comments</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($topCommentedPosts as $row): ?>
                                        <tr>
                                            <td><?= substr(htmlspecialchars($row['title']), 0, 30) ?>...</td>
                                            <td><span class="badge bg-primary"><?= $row['comment_count'] ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- User Activity -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header"><h5>User Activity (Subquery)</h5></div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>User</th><th>Posts</th><th>Comments</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($userActivity as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['username']) ?></td>
                                            <td><?= $row['post_count'] ?></td>
                                            <td><?= $row['comment_count'] ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Monthly Posts -->
                    <div class="col-md-12 mb-4">
                        <div class="card">
                            <div class="card-header"><h5>Monthly Posts (Aggregate)</h5></div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <thead><tr><th>Month</th><th>Posts Published</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($monthlyPosts as $row): ?>
                                        <tr>
                                            <td><?= $row['month'] ?></td>
                                            <td><?= $row['post_count'] ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>