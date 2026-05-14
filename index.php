<?php
/**
 * Blog Management System - Main Index Page
 */

require_once 'auth.php';

$categoryFilter = isset($_GET['category']) ? (int)$_GET['category'] : null;

$isAdmin = isAdmin();

// Get posts with author info
// - Public/reader/author: published posts only
// - Admin: all posts
$sql = "
    SELECT p.*, u.username as author_name, c.category_name
    FROM posts p
    LEFT JOIN users u ON p.user_id = u.user_id
    LEFT JOIN categories c ON p.category_id = c.category_id
";

$where = [];
$params = [];

if (!$isAdmin) {
    $where[] = "p.status = 'published'";
}

if (!empty($categoryFilter)) {
    $where[] = "p.category_id = ?";
    $params[] = $categoryFilter;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= $isAdmin ? " ORDER BY p.created_at DESC" : " ORDER BY p.published_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Get categories for navigation
$stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name");
$categories = $stmt->fetchAll();

// Get recent posts for sidebar
$stmt = $pdo->query("
    SELECT post_id, title, published_at 
    FROM posts 
    WHERE status = 'published' 
    ORDER BY published_at DESC 
    LIMIT 5
");
$recentPosts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .post-card { transition: transform 0.3s, box-shadow 0.3s; }
        .post-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .post-image { height: 200px; object-fit: cover; }
        .category-badge { font-size: 0.75rem; }
        .sidebar-widget { background: white; border-radius: 10px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .footer { background: #2c3e50; color: white; padding: 40px 0; margin-top: 50px; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fas fa-blog"></i> Blogify</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i>Home</a></li>

                    <!-- Categories Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="categoriesDropdown" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-folder me-1"></i>Categories
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="categoriesDropdown">
                            <li><a class="dropdown-item" href="index.php">
                                <i class="fas fa-th-large me-2 text-muted"></i>All Categories
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php foreach ($categories as $cat): ?>
                            <li>
                                <a class="dropdown-item <?= $categoryFilter == $cat['category_id'] ? 'active' : '' ?>"
                                   href="index.php?category=<?= $cat['category_id'] ?>">
                                    <i class="fas fa-tag me-2 text-muted"></i><?= htmlspecialchars($cat['category_name']) ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                            <?php if (empty($categories)): ?>
                            <li><span class="dropdown-item text-muted">No categories yet</span></li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'author'], true)): ?>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a class="nav-link" href="auth.php?action=logout"><i class="fas fa-sign-out-alt me-1"></i>Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Search Bar -->
    <div class="container mt-4">
        <form action="search.php" method="GET" class="d-flex">
            <input class="form-control me-2" type="search" name="q" placeholder="Search posts..." aria-label="Search">
            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row">
            <!-- Posts Column -->
            <div class="col-lg-8">
                <h2 class="mb-4"><?= $categoryFilter ? 'Category Posts' : 'Latest Posts' ?></h2>
                
                <?php if (empty($posts)): ?>
                <div class="alert alert-info">No posts available yet.</div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                    <div class="card post-card mb-4">
                        <div class="row g-0">
                            <div class="col-md-4">
                                <?php
                                    $imageSrc = null;
                                    if (!empty($post['image_url'])) {
                                        $imageSrc = $post['image_url'];
                                    } elseif (!empty($post['featured_image'])) {
                                        $imageSrc = preg_match('~^https?://~i', $post['featured_image'])
                                            ? $post['featured_image']
                                            : 'uploads/' . $post['featured_image'];
                                    }
                                ?>
                                <?php if ($imageSrc): ?>
                                <img src="<?= htmlspecialchars($imageSrc) ?>" class="img-fluid rounded-start post-image" alt="<?= htmlspecialchars($post['title']) ?>">
                                <?php else: ?>
                                <div class="bg-secondary d-flex align-items-center justify-content-center post-image">
                                    <i class="fas fa-image text-white" style="font-size: 3rem;"></i>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <div class="card-body">
                                    <span class="badge bg-primary category-badge"><?= htmlspecialchars($post['category_name'] ?? 'Uncategorized') ?></span>
                                    <?php if ($isAdmin): ?>
                                        <span class="badge bg-<?= $post['status'] === 'published' ? 'success' : ($post['status'] === 'draft' ? 'warning' : 'secondary') ?> category-badge ms-1">
                                            <?= htmlspecialchars($post['status']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <h5 class="card-title mt-2"><?= htmlspecialchars($post['title']) ?></h5>
                                    <p class="card-text"><?= substr(htmlspecialchars($post['content']), 0, 150) ?>...</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php $displayDate = ($post['published_at'] ?? null) ?: $post['created_at']; ?>
                                            <i class="fas fa-user"></i> <?= htmlspecialchars($post['author_name']) ?> |
                                            <i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($displayDate)) ?>
                                        </small>
                                        <a href="post.php?id=<?= $post['post_id'] ?>" class="btn btn-sm btn-outline-primary">Read More</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Categories Widget -->
                <div class="sidebar-widget">
                    <h5>Categories</h5>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($categories as $cat): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <a href="index.php?category=<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Recent Posts Widget -->
                <div class="sidebar-widget">
                    <h5>Recent Posts</h5>
                    <ul class="list-unstyled">
                        <?php foreach ($recentPosts as $recent): ?>
                        <li class="mb-2">
                            <a href="post.php?id=<?= $recent['post_id'] ?>" class="text-decoration-none">
                                <?= htmlspecialchars($recent['title']) ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Quick Stats -->
                <div class="sidebar-widget">
                    <h5>Quick Stats</h5>
                    <?php
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM posts WHERE status = 'published'");
                    $postCount = $stmt->fetch();
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
                    $userCount = $stmt->fetch();
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM comments WHERE status = 'approved'");
                    $commentCount = $stmt->fetch();
                    ?>
                    <p><i class="fas fa-file-alt"></i> <?= $postCount['total'] ?> Posts</p>
                    <p><i class="fas fa-users"></i> <?= $userCount['total'] ?> Users</p>
                    <p><i class="fas fa-comments"></i> <?= $commentCount['total'] ?> Comments</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container text-center">
            <p>&copy; 2026 Blog Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>