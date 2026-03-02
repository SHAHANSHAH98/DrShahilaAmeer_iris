<?php
require 'config.php';
check_login();

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed");
    }

    $id = (int) $_POST['id'];
    if ($_POST['action'] == 'toggle') {
        $stmt = $pdo->prepare("UPDATE subscribers SET status = IF(status='active', 'unsubscribed', 'active') WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($_POST['action'] == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM subscribers WHERE id = ?");
        $stmt->execute([$id]);
    }
    header("Location: subscribers.php?msg=Updated");
    exit;
}

// Export CSV logic
if (isset($_GET['export'])) {
    $stmt = $pdo->query("SELECT email, status, created_at FROM subscribers");
    $list = $stmt->fetchAll();
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="subscribers.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Email', 'Status', 'Joined Date']);
    foreach ($list as $row)
        fputcsv($output, $row);
    fclose($output);
    exit;
}

$subscribers = $pdo->query("SELECT * FROM subscribers ORDER BY created_at DESC")->fetchAll();

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">Email Subscribers</h2>
        <p class="text-muted">Manage your community and newsletter growth.</p>
    </div>
    <a href="?export=1" class="btn btn-outline-primary shadow-sm">
        <i class="fas fa-file-export me-2"></i> Export CSV
    </a>
</div>

<div class="table-card p-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Subscriber Email</th>
                    <th>Status</th>
                    <th>Joined At</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subscribers as $row):
                    $rawStatus = $row['status'] ?? 'inactive';
                    $status = !empty($rawStatus) ? $rawStatus : 'inactive';
                    ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($row['email']) ?></td>
                        <td>
                            <span class="badge <?= $status == 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                <?= htmlspecialchars(ucfirst($status)) ?>
                            </span>
                        </td>
                        <td class="text-muted"><?= htmlspecialchars(date('M d, Y', strtotime($row['created_at']))) ?></td>
                        <td class="text-end">
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button type="submit" class="btn btn-sm btn-light border" title="Toggle Status">
                                    <i
                                        class="fas <?= $status == 'active' ? 'fa-user-slash text-warning' : 'fa-user-check text-success' ?>"></i>
                                </button>
                            </form>
                            <form method="POST" class="d-inline"
                                onsubmit="return confirm('Remove subscriber permanentely?')">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-sm btn-light border text-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($subscribers)): ?>
                    <tr>
                        <td colspan="4" class="text-center py-5 text-muted">No subscribers found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>