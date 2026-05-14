<?php


require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? '';

// Only admin and author can access posts management
if (!in_array($user_role, ['admin', 'author'])) {
    header('Location: index.php');
    exit;
}

// Helper function to get allowed statuses for a given current status and user role
function getAllowedStatuses($currentStatus, $userRole) {
    if ($userRole === 'admin') {
        return ['draft', 'published', 'archived'];
    }
    switch ($currentStatus) {
        case 'draft':
            return ['draft', 'published'];
        case 'published':
            return ['published', 'archived'];
        case 'archived':
            return ['archived', 'published'];
        default:
            return ['draft', 'published'];
    }
}

// Handle post actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Create new post
    if ($_POST['action'] === 'create') {
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $status = $_POST['status'] ?? 'draft';
        $image_url = trim($_POST['image_url'] ?? '');
        $image_url = $image_url !== '' ? $image_url : null;
        
        if ($user_role !== 'admin' && $status === 'archived') {
            $status = 'draft';
        }
        
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title))) . '-' . time();
        $published_at = $status === 'published' ? date('Y-m-d H:i:s') : null;
        
        $stmt = $pdo->prepare("INSERT INTO posts (user_id, category_id, title, content, slug, status, image_url, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $category_id, $title, $content, $slug, $status, $image_url, $published_at]);
        
        header('Location: posts.php');
        exit;
    }
    
    // Update post
    if ($_POST['action'] === 'update') {
        $post_id = $_POST['post_id'] ?? '';
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $new_status = $_POST['status'] ?? 'draft';
        $image_url = trim($_POST['image_url'] ?? '');
        $image_url = $image_url !== '' ? $image_url : null;
        
        $stmt = $pdo->prepare("SELECT user_id, status FROM posts WHERE post_id = ?");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch();
        
        if (!$post) {
            die('Post not found');
        }
        
        if ($user_role !== 'admin' && $post['user_id'] != $user_id) {
            die('You can only edit your own posts');
        }
        
        if ($user_role !== 'admin') {
            $allowed = getAllowedStatuses($post['status'], $user_role);
            if (!in_array($new_status, $allowed)) {
                die('Invalid status transition');
            }
        }
        
        $published_at = null;
        if ($new_status === 'published' && $post['status'] !== 'published') {
            $published_at = date('Y-m-d H:i:s');
        }
        
        if ($published_at !== null) {
            $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, category_id = ?, status = ?, image_url = ?, published_at = ? WHERE post_id = ?");
            $stmt->execute([$title, $content, $category_id, $new_status, $image_url, $published_at, $post_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, category_id = ?, status = ?, image_url = ? WHERE post_id = ?");
            $stmt->execute([$title, $content, $category_id, $new_status, $image_url, $post_id]);
        }
        
        header('Location: posts.php');
        exit;
    }
    
    // Delete post
    if ($_POST['action'] === 'delete') {
        $post_id = $_POST['post_id'] ?? '';
        
        $stmt = $pdo->prepare("SELECT user_id FROM posts WHERE post_id = ?");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch();
        
        if (!$post) {
            die('Post not found');
        }
        
        if ($user_role !== 'admin' && $post['user_id'] != $user_id) {
            die('You can only delete your own posts');
        }
        
        $stmt = $pdo->prepare("DELETE FROM posts WHERE post_id = ?");
        $stmt->execute([$post_id]);
        
        header('Location: posts.php');
        exit;
    }
}

// Get posts based on role
if ($user_role === 'admin') {
    $stmt = $pdo->query("SELECT p.*, u.username, c.category_name FROM posts p LEFT JOIN users u ON p.user_id = u.user_id LEFT JOIN categories c ON p.category_id = c.category_id ORDER BY p.created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT p.*, u.username, c.category_name FROM posts p LEFT JOIN users u ON p.user_id = u.user_id LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.user_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$user_id]);
}
$posts = $stmt->fetchAll();

// Get categories for dropdown
$stmt = $pdo->query("SELECT * FROM categories ORDER BY category_name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Posts - Blogify</title>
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
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="p-3 text-center border-bottom">
                    <i class="fas fa-blog fa-2x"></i>
                    <h5 class="mt-2">Blogify</h5>
                    <span class="badge bg-<?= $user_role === 'admin' ? 'danger' : 'info' ?>"><?= strtoupper($user_role) ?></span>
                </div>
                <nav class="nav flex-column">
                    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                    <a href="posts.php" class="active"><i class="fas fa-file-alt me-2"></i> Posts</a>
                    <?php if (in_array($user_role, ['admin', 'author'])): ?>
                    <a href="comments.php"><i class="fas fa-comments me-2"></i> Comments</a>
                    <?php endif; ?>
                    <?php if ($user_role === 'admin'): ?>
                    <a href="categories.php"><i class="fas fa-folder me-2"></i> Categories</a>
                    <a href="users.php"><i class="fas fa-users me-2"></i> Users</a>
                    <?php endif; ?>
                    <?php if ($user_role === 'admin'): ?>
                    <a href="reports.php"><i class="fas fa-chart-bar me-2"></i> Reports</a>
                    <?php endif; ?>
                    <a href="index.php"><i class="fas fa-home me-2"></i> View Blog</a>
                    <a href="auth.php?action=logout"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>
                        <?= $user_role === 'admin' ? 'All Posts Management' : 'My Posts' ?>
                    </h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#postModal" onclick="resetModal()">
                        <i class="fas fa-plus"></i> New Post
                    </button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Category</th>
                                    <th>Author</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td><?= $post['post_id'] ?></td>
                                    <td><?= htmlspecialchars($post['title']) ?></td>
                                    <td><?= htmlspecialchars($post['category_name'] ?? 'None') ?></td>
                                    <td><?= htmlspecialchars($post['username']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $post['status'] === 'published' ? 'success' : ($post['status'] === 'draft' ? 'warning' : 'secondary') ?>">
                                            <?= $post['status'] ?>
                                        </span>
                                    </td>
                                    <td><?= date('M d, Y', strtotime($post['created_at'])) ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary edit-post-btn" 
                                                data-id="<?= $post['post_id'] ?>"
                                                data-title="<?= htmlspecialchars($post['title'], ENT_QUOTES) ?>"
                                                data-content="<?= htmlspecialchars($post['content'], ENT_QUOTES) ?>"
                                                data-category="<?= $post['category_id'] ?>"
                                                data-status="<?= $post['status'] ?>"
                                                data-image="<?= htmlspecialchars($post['image_url'] ?? '', ENT_QUOTES) ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($user_role === 'admin' || $post['user_id'] == $user_id): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this post?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="post_id" value="<?= $post['post_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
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

    <!-- Post Modal -->
    <div class="modal fade" id="postModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">New Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="postForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="post_id" id="postId" value="">
                        
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" id="postTitle" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id" id="postCategory">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Content</label>
                            <textarea class="form-control" name="content" id="postContent" rows="10" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Image URL (optional)</label>
                            <input type="url" class="form-control" name="image_url" id="postImageUrl" placeholder="https://example.com/image.jpg">
                            <small class="text-muted">Use a direct image link (jpg/png/webp). Leave empty for no image.</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="postStatus">
                                <!-- Options dynamically populated -->
                            </select>
                            <small class="text-muted" id="statusHint"></small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Post</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const userRole = '<?= $user_role ?>';
        
        function getAllowedStatusOptions(currentStatus) {
            if (userRole === 'admin') {
                return [
                    {value: 'draft', label: 'Draft'},
                    {value: 'published', label: 'Published'},
                    {value: 'archived', label: 'Archived'}
                ];
            }
            switch (currentStatus) {
                case 'draft':
                    return [
                        {value: 'draft', label: 'Draft'},
                        {value: 'published', label: 'Published'}
                    ];
                case 'published':
                    return [
                        {value: 'published', label: 'Published'},
                        {value: 'archived', label: 'Archived'}
                    ];
                case 'archived':
                    return [
                        {value: 'archived', label: 'Archived'},
                        {value: 'published', label: 'Published'}
                    ];
                default:
                    return [
                        {value: 'draft', label: 'Draft'},
                        {value: 'published', label: 'Published'}
                    ];
            }
        }
        
        function populateStatusDropdown(currentStatus, selectedStatus) {
            const statusSelect = document.getElementById('postStatus');
            if (!statusSelect) return;
            const options = getAllowedStatusOptions(currentStatus);
            statusSelect.innerHTML = '';
            for (let opt of options) {
                const option = document.createElement('option');
                option.value = opt.value;
                option.textContent = opt.label;
                if (opt.value === selectedStatus) {
                    option.selected = true;
                }
                statusSelect.appendChild(option);
            }
            
            const hint = document.getElementById('statusHint');
            if (hint) {
                if (userRole !== 'admin') {
                    if (currentStatus === 'draft') {
                        hint.textContent = 'Draft posts can be published. Archived option is not available until published.';
                    } else if (currentStatus === 'published') {
                        hint.textContent = 'Published posts can be archived or stay published. Cannot go back to draft.';
                    } else if (currentStatus === 'archived') {
                        hint.textContent = 'Archived posts can be re-published or stay archived. Cannot go back to draft.';
                    } else {
                        hint.textContent = '';
                    }
                } else {
                    hint.textContent = 'Admin has full control over all statuses.';
                }
            }
        }
        
        function resetModal() {
            document.getElementById('modalTitle').textContent = 'New Post';
            document.getElementById('formAction').value = 'create';
            document.getElementById('postId').value = '';
            document.getElementById('postTitle').value = '';
            document.getElementById('postContent').value = '';
            document.getElementById('postCategory').value = '';
            document.getElementById('postImageUrl').value = '';
            populateStatusDropdown('draft', 'draft');
        }
        
        function openEditModal(id, title, content, category, status, imageUrl) {
            console.log('Opening edit modal for post ID:', id);
            document.getElementById('modalTitle').textContent = 'Edit Post';
            document.getElementById('formAction').value = 'update';
            document.getElementById('postId').value = id;
            document.getElementById('postTitle').value = title;
            document.getElementById('postContent').value = content;
            document.getElementById('postCategory').value = category;
            document.getElementById('postImageUrl').value = imageUrl || '';
            
            populateStatusDropdown(status, status);
            
            const modalEl = document.getElementById('postModal');
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
        
        // Attach click event to all edit buttons using data attributes
        document.addEventListener('DOMContentLoaded', function() {
            const editButtons = document.querySelectorAll('.edit-post-btn');
            console.log('Found edit buttons:', editButtons.length);
            editButtons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const id = this.getAttribute('data-id');
                    const title = this.getAttribute('data-title');
                    const content = this.getAttribute('data-content');
                    const category = this.getAttribute('data-category');
                    const status = this.getAttribute('data-status');
                    const image = this.getAttribute('data-image');
                    openEditModal(id, title, content, category, status, image);
                });
            });
            
            // Ensure modal reset when opened via New Post button
            const newPostBtn = document.querySelector('[data-bs-target="#postModal"]');
            if (newPostBtn) {
                newPostBtn.addEventListener('click', function() {
                    resetModal();
                });
            }
        });
    </script>
</body>
</html>