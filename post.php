<?php
/**
 * Single Post View Page
 */

require_once 'auth.php';

$postId = $_GET['id'] ?? 0;

$currentUserId = $_SESSION['user_id'] ?? null;
$currentRole = $_SESSION['role'] ?? null;

// Handle like toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_like'])) {
    if (!$currentUserId) {
        header('Location: login.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $currentUserId]);
    $alreadyLiked = (bool)$stmt->fetchColumn();

    if ($alreadyLiked) {
        $stmt = $pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$postId, $currentUserId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)");
        $stmt->execute([$postId, $currentUserId]);
    }

    header('Location: post.php?id=' . $postId);
    exit;
}

// Get post details
// - Public/reader: published only
// - Admin: any status
// - Author: published OR own drafts
$sql = "
    SELECT p.*, u.username as author_name, c.category_name
    FROM posts p
    LEFT JOIN users u ON p.user_id = u.user_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.post_id = ?
";
$params = [$postId];

if ($currentRole === 'admin') {
    // no extra restrictions
} elseif ($currentRole === 'author' && $currentUserId) {
    $sql .= " AND (p.status = 'published' OR (p.status = 'draft' AND p.user_id = ?))";
    $params[] = $currentUserId;
} else {
    $sql .= " AND p.status = 'published'";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$post = $stmt->fetch();

if (!$post) {
    die('Post not found');
}

// Like status + count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM post_likes WHERE post_id = ?");
$stmt->execute([$postId]);
$likeCount = $stmt->fetch();

$userLiked = false;
if ($currentUserId) {
    $stmt = $pdo->prepare("SELECT 1 FROM post_likes WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $currentUserId]);
    $userLiked = (bool)$stmt->fetchColumn();
}

// Get related tags (removed - table not present, but keep if needed)
// $stmt = $pdo->prepare("..."); // tags not used

// Get comments (only approved comments are shown)
$stmt = $pdo->prepare("
    SELECT c.*, u.username 
    FROM comments c
    LEFT JOIN users u ON c.user_id = u.user_id
    WHERE c.post_id = ? AND c.status = 'approved'
    ORDER BY c.created_at DESC
");
$stmt->execute([$postId]);
$comments = $stmt->fetchAll();

// Handle new comment with auto-approval for admin and post author
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $comment = trim($_POST['comment'] ?? '');
    $userId = $currentUserId;

    if (!empty($comment) && $userId) {
        // Determine if comment should be auto-approved
        $autoApprove = false;
        if ($currentRole === 'admin') {
            $autoApprove = true;
        } elseif ($currentUserId && $post['user_id'] == $currentUserId) {
            // Commenter is the author of this post
            $autoApprove = true;
        }

        $status = $autoApprove ? 'approved' : 'pending';

        $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, content, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$postId, $userId, $comment, $status]);

        header('Location: post.php?id=' . $postId);
        exit;
    }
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
    <title><?= htmlspecialchars($post['title']) ?> - Blogify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .post-header { 
            background: white; 
            border-radius: 10px; 
            padding: 30px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
        }
        .post-meta { color: #6c757d; font-size: 0.9rem; }
        .tag-badge { 
            background: #e9ecef; 
            color: #495057; 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-size: 0.85rem;
            text-decoration: none;
        }
        .tag-badge:hover { background: #dee2e6; }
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
                                <a class="dropdown-item <?= ($post['category_id'] ?? 0) == $cat['category_id'] ? 'active' : '' ?>"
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
        <div class="row">
            <div class="col-lg-8">
                <div class="post-header mb-4">
                    <span class="badge bg-primary"><?= htmlspecialchars($post['category_name'] ?? 'Uncategorized') ?></span>
                    <h1 class="mt-3"><?= htmlspecialchars($post['title']) ?></h1>
                    <div class="post-meta mt-2">
                        <i class="fas fa-user"></i> <?= htmlspecialchars($post['author_name']) ?> | 
                        <?php
                            $displayDate = $post['published_at'] ?: $post['created_at'];
                        ?>
                        <i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($displayDate)) ?> |
                        <i class="fas fa-clock"></i> <?= date('H:i', strtotime($displayDate)) ?>
                    </div>

                    <div class="mt-3 d-flex align-items-center gap-2">
                        <form method="POST" class="m-0">
                            <button type="submit" name="toggle_like" value="1" class="btn btn-sm <?= $userLiked ? 'btn-danger' : 'btn-outline-danger' ?>" <?= $currentUserId ? '' : 'disabled' ?> title="<?= $currentUserId ? 'Like/Unlike' : 'Login to like' ?>">
                                <i class="fas fa-heart"></i>
                                <?= (int)($likeCount['total'] ?? 0) ?>
                            </button>
                        </form>
                        <?php if (!$currentUserId): ?>
                            <small class="text-muted">Login to like this post</small>
                        <?php endif; ?>
                        <?php if (($currentRole === 'admin') || ($currentRole === 'author' && $currentUserId === (int)$post['user_id'])): ?>
                            <?php if ($post['status'] !== 'published'): ?>
                                <span class="badge bg-warning"><?= htmlspecialchars($post['status']) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mb-4">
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
                    <img src="<?= htmlspecialchars($imageSrc) ?>" class="card-img-top" alt="<?= htmlspecialchars($post['title']) ?>" style="max-height: 420px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body">
                        <p style="white-space: pre-line;"><?= htmlspecialchars($post['content']) ?></p>
                    </div>
                </div>

                <!-- Comments Section -->
                <div class="card">
                    <div class="card-header">
                        <h5>Comments (<?= count($comments) ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($comments)): ?>
                        <?php foreach ($comments as $comment): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <strong><?= htmlspecialchars($comment['username'] ?? 'Guest') ?></strong>
                            <small class="text-muted"> - <?= date('M d, Y', strtotime($comment['created_at'])) ?></small>
                            <p class="mb-0 mt-2"><?= htmlspecialchars($comment['content']) ?></p>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <p class="text-muted">No comments yet. Be the first to comment!</p>
                        <?php endif; ?>

                        <!-- Comment Form -->
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <form method="POST" class="mt-4">
                            <div class="mb-3">
                                <label class="form-label">Leave a Comment</label>
                                <textarea class="form-control" name="comment" rows="3" required></textarea>
                                <?php if ($currentRole !== 'admin' && $currentUserId != $post['user_id']): ?>
                                <small class="text-muted">Your comment will appear after approval by an admin or post author.</small>
                                <?php else: ?>
                                <small class="text-success">Your comment will be published immediately (admin/post author).</small>
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit Comment</button>
                        </form>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <a href="login.php">Login</a> to leave a comment.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5>About the Author</h5>
                    </div>
                    <div class="card-body">
                        <p><strong><?= htmlspecialchars($post['author_name']) ?></strong></p>
                        <p class="text-muted">Author of this post.</p>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h5>Categories</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <?php foreach ($categories as $cat): ?>
                            <li><a href="index.php?category=<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>