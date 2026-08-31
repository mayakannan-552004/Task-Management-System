<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';

$uid = $currentUser['id'];
$avatarUrl = getAvatarUrl($currentUser['avatar']);
$deptName = '';
if (!empty($currentUser['department_id'])) {
    $stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
    $stmt->execute([$currentUser['department_id']]);
    $row = $stmt->fetch();
    $deptName = $row['name'] ?? '';
}
?>
<div class="profile-glass-wrap">
<div class="card glass profile-card">
    <div class="card-header">
        <h3>My Profile</h3>
    </div>
    <form id="formProfile" class="profile-form">
        <div class="profile-info-grid">
            <div class="profile-info-item">
                <label class="profile-label" for="profileEmployeeId">Employee ID</label>
                <input type="text" id="profileEmployeeId" name="employee_id" class="input-glass" value="<?= htmlspecialchars($currentUser['employee_id'] ?? '') ?>" placeholder="e.g. EMP001" pattern="EMP\d{3,}" title="Must follow format EMP001">
            </div>
            <div class="profile-info-item">
                <label class="profile-label" for="profileName">Name</label>
                <input type="text" id="profileName" name="name" class="input-glass" value="<?= htmlspecialchars($currentUser['name']) ?>" required minlength="2" maxlength="150">
            </div>
            <div class="profile-info-item">
                <label class="profile-label" for="profileEmail">Email</label>
                <input type="email" id="profileEmail" name="email" class="input-glass" value="<?= htmlspecialchars($currentUser['email']) ?>" required>
            </div>
            <div class="profile-info-item">
                <label class="profile-label" for="profilePosition">Position</label>
                <input type="text" id="profilePosition" name="position" class="input-glass" value="<?= htmlspecialchars($currentUser['position']) ?>" placeholder="e.g. Developer">
            </div>
            <div class="profile-info-item">
                <label class="profile-label" for="profileDept">Department</label>
                <select id="profileDept" name="department_id" class="input-glass">
                    <option value="">Select Department</option>
                    <?php
                    $depts = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC")->fetchAll();
                    foreach ($depts as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $currentUser['department_id'] == $d['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="profile-form-actions">
            <button type="submit" class="btn btn-primary">Save changes</button>
        </div>
    </form>
    <hr class="profile-divider">
    <div class="card-header" style="margin-bottom:8px;">
        <h3>Change password</h3>
    </div>
    <form id="formPassword" class="profile-form">
        <div class="profile-info-grid profile-password-grid">
            <div class="profile-info-item">
                <label class="profile-label" for="currentPassword">Current password</label>
                <input type="password" id="currentPassword" name="current_password" class="input-glass" autocomplete="current-password">
            </div>
            <div class="profile-info-item">
                <label class="profile-label" for="newPassword">New password</label>
                <input type="password" id="newPassword" name="new_password" class="input-glass" autocomplete="new-password" minlength="6">
            </div>
            <div class="profile-info-item">
                <label class="profile-label" for="confirmPassword">Confirm new password</label>
                <input type="password" id="confirmPassword" name="confirm_password" class="input-glass" autocomplete="new-password">
            </div>
        </div>
        <div class="profile-form-actions">
            <button type="submit" class="btn btn-primary">Update password</button>
        </div>
    </form>
    <hr class="profile-divider">
    <div class="card-header" style="margin-bottom:8px;">
        <h3>Profile Photo</h3>
    </div>
    <div class="profile-photo-section">
        <div class="avatar-wrap">
            <?php if ($avatarUrl): ?>
                <img src="<?= htmlspecialchars($avatarUrl) ?>?t=<?= time() ?>" alt="Profile" class="profile-avatar" id="profileAvatarImg">
            <?php else: ?>
                <div class="profile-avatar profile-avatar-placeholder" id="profileAvatarPlaceholder"><?= strtoupper(substr($currentUser['name'], 0, 2)) ?></div>
            <?php endif; ?>
        </div>
        <form id="formAvatar" enctype="multipart/form-data" class="avatar-form">
            <label for="avatar" class="btn btn-primary">Choose Photo</label>
            <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none">
            <span class="muted" style="display:block;margin-top:8px;">JPG, PNG, GIF or WebP. Max 2 MB.</span>
        </form>
        <p class="muted" style="margin-top: 12px;">Your photo will appear in the top bar and profile.</p>
    </div>
</div>
</div>
<script>
document.getElementById('avatar').addEventListener('change', function() {
    if (!this.files || !this.files[0]) return;
    var fd = new FormData();
    fd.append('avatar', this.files[0]);
    fetch((window.BASE_URL || '') + '/employee/avatar_upload.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) {
                var placeholder = document.getElementById('profileAvatarPlaceholder');
                var img = document.getElementById('profileAvatarImg');
                if (img) {
                    img.src = d.url + '?t=' + Date.now();
                } else if (placeholder) {
                    placeholder.outerHTML = '<img src="' + d.url + '?t=' + Date.now() + '" alt="Profile" class="profile-avatar" id="profileAvatarImg">';
                }
                alert(d.message);
                location.reload();
            } else {
                alert(d.message || 'Upload failed.');
            }
        });
});

document.getElementById('formProfile').addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    fetch((window.BASE_URL || '') + '/employee/profile_update.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            alert(d.message);
            if (d.success) location.reload();
        });
});

document.getElementById('formPassword').addEventListener('submit', function(e) {
    e.preventDefault();
    var fd = new FormData(this);
    fd.append('name', document.getElementById('profileName').value);
    fd.append('email', document.getElementById('profileEmail').value);
    fetch((window.BASE_URL || '') + '/employee/profile_update.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            alert(d.message);
            if (d.success) {
                document.getElementById('currentPassword').value = '';
                document.getElementById('newPassword').value = '';
                document.getElementById('confirmPassword').value = '';
            }
        });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
