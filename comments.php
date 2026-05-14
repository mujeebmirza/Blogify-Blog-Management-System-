<?php
/**
 * Comments Management Page
 * - Admin: sees ALL comments, can approve/reject/delete any
 * - Author: sees comments on THEIR OWN posts, can approve/reject/delete
 */

require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? '';

if (!in_array($user_role, ['admin', 'author'])) {
    header('Location: index.php');
    exit;
}

$success_msg = '';
$error_msg   = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['comment_id'])) {
    $cid = (int)$_POST['comment_id'];

    // Verify the user has permission to act on this comment
    if ($user_role === 'author') {
        // Author can only manage comments on their own posts
        $check = $pdo->prepare("
            SELECT c.comment_id FROM comments c
            JOIN posts p ON c.post_id = p.post_id
            WHERE c.comment_id = ? AND p.user_id = ?
        ");
        $check->execute([$cid, $user_id]);
        if (!$check->fetch()) {
            $error_msg = 'Permission denied.';
            goto skip_action;
        }
    }

    if ($_POST['action'] === 'approve') {
        $pdo->prepare("UPDATE comments SET status = 'approved' WHERE comment_id = ?")->execute([$cid]);
        $success_msg = 'Comment approved and now visible to readers.';
    } elseif ($_POST['action'] === 'reject') {
        $pdo->prepare("UPDATE comments SET status = 'rejected' WHERE comment_id = ?")->execute([$cid]);
        $success_msg = 'Comment rejected.';
    } elseif ($_POST['action'] === 'delete') {
        $pdo->prepare("DELETE FROM comments WHERE comment_id = ?")->execute([$cid]);
        $success_msg = 'Comment deleted.';
    }

    skip_action:
    header('Location: comments.php?success=' . urlencode($success_msg) . '&error=' . urlencode($error_msg));
    exit;
}

// Flash messages from redirect
if (isset($_GET['success']) && $_GET['success']) $success_msg = $_GET['success'];
if (isset($_GET['error'])   && $_GET['error'])   $error_msg   = $_GET['error'];

// Fetch comments
if ($user_role === 'admin') {
    $comments = $pdo->query("
        SELECT c.*, p.title as post_title, p.post_id,
               u.username, u.role as commenter_role
        FROM comments c
        LEFT JOIN posts p ON c.post_id = p.post_id
        LEFT JOIN users u ON c.user_id = u.user_id
        ORDER BY
            CASE c.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END,
            c.created_at DESC
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, p.title as post_title, p.post_id,
               u.username, u.role as commenter_role
        FROM comments c
        JOIN posts p ON c.post_id = p.post_id
        LEFT JOIN users u ON c.user_id = u.user_id
        WHERE p.user_id = ?
        ORDER BY
            CASE c.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END,
            c.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $comments = $stmt->fetchAll();
}

// Count by status
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($comments as $c) $counts[$c['status']] = ($counts[$c['status']] ?? 0) + 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comments – Blogify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar a { color: rgba(255,255,255,0.8); text-decoration: none; padding: 12px 20px; display: block; }
        .sidebar a:hover, .sidebar a.active { background: #34495e; color: white; }
        .comment-text { max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        tr.pending-row { background-color: #fff8e1; }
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
                <span class="badge bg-<?= $user_role === 'admin' ? 'danger' : 'info' ?>"><?= strtoupper($user_role) ?></span>
            </div>
            <nav class="nav flex-column">
                <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                <?php if (in_array($user_role, ['admin', 'author'])): ?>
                <a href="posts.php"><i class="fas fa-file-alt me-2"></i> Posts</a>
                <?php endif; ?>
                <a href="comments.php" class="active"><i class="fas fa-comments me-2"></i> Comments
                    <?php if ($counts['pending'] > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $counts['pending'] ?></span>
                    <?php endif; ?>
                </a>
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
            <h2 class="mb-1"><i class="fas fa-comments me-2"></i>Comments Management</h2>
            <p class="text-muted mb-3">
                <?= $user_role === 'admin'
                    ? 'Managing all comments across the blog.'
                    : 'Managing comments on your posts. Approve or reject reader comments.' ?>
            </p>

            <?php if ($success_msg): ?>
            <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-1"></i><?= htmlspecialchars($success_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($error_msg): ?>
            <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-1"></i><?= htmlspecialchars($error_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-warning text-center p-3">
                        <h3><?= $counts['pending'] ?></h3>
                        <p class="mb-0"><i class="fas fa-clock me-1"></i>Pending Approval</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success text-center p-3">
                        <h3><?= $counts['approved'] ?></h3>
                        <p class="mb-0"><i class="fas fa-check me-1"></i>Approved</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-danger text-center p-3">
                        <h3><?= $counts['rejected'] ?></h3>
                        <p class="mb-0"><i class="fas fa-times me-1"></i>Rejected</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-info text-center p-3">
                        <h3><?= count($comments) ?></h3>
                        <p class="mb-0"><i class="fas fa-list me-1"></i>Total</p>
                    </div>
                </div>
            </div>

            <?php if ($counts['pending'] > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-bell me-1"></i>
                <strong><?= $counts['pending'] ?> comment(s) awaiting your approval.</strong>
                They are highlighted below.
            </div>
            <?php endif; ?>

            <!-- Filter tabs -->
            <ul class="nav nav-tabs mb-3" id="commentTabs">
                <li class="nav-item">
                    <a class="nav-link active" href="#" onclick="filterComments('all', this)">
                        All <span class="badge bg-secondary"><?= count($comments) ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" onclick="filterComments('pending', this)">
                        Pending <span class="badge bg-warning text-dark"><?= $counts['pending'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" onclick="filterComments('approved', this)">
                        Approved <span class="badge bg-success"><?= $counts['approved'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#" onclick="filterComments('rejected', this)">
                        Rejected <span class="badge bg-danger"><?= $counts['rejected'] ?></span>
                    </a>
                </li>
            </ul>

            <div class="card">
                <div class="card-body p-0">
                    <table class="table table-hover mb-0" id="commentsTable">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Post</th>
                                <th>Commenter</th>
                                <th>Role</th>
                                <th>Comment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($comments)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No comments found.</td></tr>
                        <?php endif; ?>

                        <?php foreach ($comments as $comment): ?>
                        <tr class="<?= $comment['status'] === 'pending' ? 'pending-row' : '' ?>"
                            data-status="<?= $comment['status'] ?>">
                            <td><?= $comment['comment_id'] ?></td>
                            <td>
                                <a href="post.php?id=<?= $comment['post_id'] ?>" target="_blank" class="text-decoration-none">
                                    <?= htmlspecialchars(mb_strimwidth($comment['post_title'] ?? 'N/A', 0, 30, '…')) ?>
                                </a>
                            </td>
                            <td><strong><?= htmlspecialchars($comment['username'] ?? 'Guest') ?></strong></td>
                            <td>
                                <span class="badge bg-<?= $comment['commenter_role'] === 'admin' ? 'danger' : ($comment['commenter_role'] === 'author' ? 'primary' : 'secondary') ?>">
                                    <?= strtoupper($comment['commenter_role'] ?? 'GUEST') ?>
                                </span>
                            </td>
                            <td>
                                <span class="comment-text" title="<?= htmlspecialchars($comment['content']) ?>">
                                    <?= htmlspecialchars($comment['content']) ?>
                                </span>
                                <a href="#" class="small text-primary" onclick="showFull(this, '<?= htmlspecialchars(addslashes($comment['content'])) ?>')">read more</a>
                            </td>
                            <td>
                                <span class="badge bg-<?= $comment['status'] === 'approved' ? 'success' : ($comment['status'] === 'pending' ? 'warning text-dark' : 'danger') ?>">
                                    <?= ucfirst($comment['status']) ?>
                                </span>
                            </td>
                            <td><small><?= date('M d, Y', strtotime($comment['created_at'])) ?></small></td>
                            <td>
                                <div class="d-flex gap-1 flex-wrap">
                                <?php if ($comment['status'] === 'pending'): ?>
                                    <!-- Approve -->
                                    <form method="POST">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="comment_id" value="<?= $comment['comment_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                    <!-- Reject -->
                                    <form method="POST">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="comment_id" value="<?= $comment['comment_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-warning" title="Reject">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                <?php elseif ($comment['status'] === 'rejected'): ?>
                                    <!-- Re-approve a rejected comment -->
                                    <form method="POST">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="comment_id" value="<?= $comment['comment_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Approve">
                                            <i class="fas fa-redo"></i> Approve
                                        </button>
                                    </form>
                                <?php endif; ?>
                                    <!-- Delete -->
                                    <form method="POST" onsubmit="return confirm('Delete this comment permanently?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="comment_id" value="<?= $comment['comment_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Full Comment Modal -->
<div class="modal fade" id="commentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Full Comment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="commentModalBody"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function filterComments(status, el) {
        document.querySelectorAll('#commentTabs .nav-link').forEach(l => l.classList.remove('active'));
        el.classList.add('active');
        document.querySelectorAll('#commentsTable tbody tr[data-status]').forEach(row => {
            row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
        });
    }

    function showFull(el, text) {
        event.preventDefault();
        document.getElementById('commentModalBody').textContent = text;
        new bootstrap.Modal(document.getElementById('commentModal')).show();
    }
</script>
</body>
</html>