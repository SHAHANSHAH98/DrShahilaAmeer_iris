<?php
require 'config.php';
check_login();

$id = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$id]);
$admin = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $education = trim($_POST['education'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $other_info = trim($_POST['other_info'] ?? '');

    if (empty($email)) {
        $error = "Email cannot be empty.";
    } elseif (!empty($new_password)) {
        if ($new_password !== $confirm_password) {
            $error = "Passwords do not match!";
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET email = ?, password = ?, education = ?, experience = ?, other_info = ? WHERE id = ?");
            if ($stmt->execute([$email, $hashed, $education, $experience, $other_info, $id])) {
                $success = "Profile and password updated successfully.";
            } else {
                $error = "Failed to update profile.";
            }
        }
    } else {
        $stmt = $pdo->prepare("UPDATE admins SET email = ?, education = ?, experience = ?, other_info = ? WHERE id = ?");
        if ($stmt->execute([$email, $education, $experience, $other_info, $id])) {
            $success = "Profile updated successfully.";
        } else {
            $error = "Failed to update profile.";
        }
    }
    
    // Refresh admin data
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$id]);
    $admin = $stmt->fetch();
}

require 'header.php';
?>

<div class="row">
    <div class="col-lg-4">
        <div class="card p-4 text-center mb-4" style="border-radius: 15px; border: none; box-shadow: var(--card-shadow);">
            <div style="width: 100px; height: 100px; background: rgba(16, 128, 162, 0.1); color: #1080a2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 40px; font-weight: 700;">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
            <h4 style="font-weight: 800; color: #2d3748; margin-bottom: 5px;"><?= htmlspecialchars($admin['username']) ?></h4>
            <p class="text-muted" style="margin-bottom: 25px;">System Administrator</p>
            <div class="text-start" style="font-size: 14px;">
                <div class="mb-2"><i class="fas fa-envelope me-2 text-primary"></i> <?= htmlspecialchars($admin['email'] ?? 'No email set') ?></div>
                <div class="mb-2"><i class="fas fa-calendar-alt me-2 text-primary"></i> Joined: <?= date('M Y') ?></div>
            </div>
        </div>
        
        <div class="alert alert-info py-4" style="border-radius: 15px; border: none; font-size: 14px;">
            <i class="fas fa-shield-alt me-2"></i> <strong>Security Tip:</strong> Use a strong, unique password for your CMS dashboard to prevent unauthorized access to medical records and blog content.
        </div>
    </div>
    
    <div class="col-lg-8">
        <div class="table-card p-5">
            <h3 style="font-weight: 800; color: #2d3748; margin-bottom: 30px;">Account Settings</h3>
            
            <?php if ($error): ?>
                <div class="alert alert-danger shadow-sm border-0 mb-4"><i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success shadow-sm border-0 mb-4"><i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($admin['username']) ?>" disabled style="background: #f7fafc;">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Professional Education</label>
                    <textarea name="education" class="form-control" rows="3" placeholder="Describe your medical education..."><?= htmlspecialchars($admin['education'] ?? '') ?></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Experience & Expertise</label>
                    <textarea name="experience" class="form-control" rows="3" placeholder="Medical experience..."><?= htmlspecialchars($admin['experience'] ?? '') ?></textarea>
                </div>

                <div class="mb-5">
                    <label class="form-label">Biography / About Me</label>
                    <textarea name="other_info" class="form-control" rows="4" placeholder="Briefly introduce yourself to patients..."><?= htmlspecialchars($admin['other_info'] ?? '') ?></textarea>
                </div>

                <div style="background: #f7fafc; padding: 30px; border-radius: 12px; margin-bottom: 40px;">
                    <h5 style="font-weight: 700; color: #2d3748; margin-bottom: 20px;"><i class="fas fa-key me-2 text-warning"></i> Change Password</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Leave empty to keep current">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control">
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-5 py-3" style="font-weight: 700; border-radius: 12px; font-size: 16px;">
                        <i class="fas fa-save me-2"></i> Save Profile Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>
