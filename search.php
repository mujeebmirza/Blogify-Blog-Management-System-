<?php
/**
 * Search Page
 */

require_once 'config/db.php';

$searchQuery = $_GET['q'] ?? '';
$results = [];

if ($searchQuery) {
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as author_name, c.category_name 
        FROM posts p
        LEFT JOIN users u ON p.user_id = u.user_id
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.status = 'published' 
        AND (p.title LIKE ? OR p.content LIKE ?)
        ORDER BY p.published_at DESC
    ");
    $searchTerm = "%$searchQuery%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $results = $stmt->fetchAll();
}

// Get categories for navigation
$stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - Blogify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .post-card { transition: transform 0.3s, box-shadow 0.3s; }
        .post-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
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
                                <a class="dropdown-item" href="index.php?category=<?= $cat['category_id'] ?>">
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
                        <li class="nav-item"><a class="nav-link" href="auth.php?action=logout"><i class="fas fa-sign-out-alt me-1"></i>Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Search Results</h2>
        <p class="text-muted">Showing results for: "<strong><?= htmlspecialchars($searchQuery) ?></strong>"</p>
        
        <form action="search.php" method="GET" class="d-flex mb-4">
            <input class="form-control me-2" type="search" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search posts...">
            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
        </form>
        
        <?php if (empty($results)): ?>
        <div class="alert alert-info">No results found. Try different keywords.</div>
        <?php else: ?>
        <p class="text-muted">Found <?= count($results) ?> result(s)</p>
        
        <?php foreach ($results as $post): ?>
        <div class="card post-card mb-3">
            <div class="card-body">
                <h5 class="card-title">
                    <a href="post.php?id=<?= $post['post_id'] ?>" class="text-decoration-none"><?= htmlspecialchars($post['title']) ?></a>
                </h5>
                <p class="card-text"><?= substr(htmlspecialchars($post['content']), 0, 200) ?>...</p>
                <small class="text-muted">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($post['author_name']) ?> | 
                    <i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($post['published_at'])) ?>
                </small>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
        
        <a href="index.php" class="btn btn-secondary mt-3"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>