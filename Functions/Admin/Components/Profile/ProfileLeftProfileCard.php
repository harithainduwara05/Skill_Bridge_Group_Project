<div class="profile-card">
    <div class="profile-card-header">
        <h3>
            <span class="material-symbols-outlined">badge</span>
            Profile Overview
        </h3>
    </div>
    <div class="profile-card-body">
        <form method="POST" action="" enctype="multipart/form-data" id="photoUploadForm">
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="name" value="<?= htmlspecialchars($adminName) ?>">
            <input type="hidden" name="contact_number" value="<?= htmlspecialchars($adminContact) ?>">
            
            <div class="profile-avatar-section">
                <div class="avatar-uploader-wrapper">
                    <?php if (!empty($photoUrl)): ?>
                        <img src="<?= $photoUrl ?>?v=<?= time() ?>" alt="<?= htmlspecialchars($adminName) ?>" class="profile-photo-preview" id="avatarPreview">
                    <?php else: ?>
                        <div class="profile-photo-initial" id="avatarInitial">
                            <?= htmlspecialchars($initial) ?>
                        </div>
                        <img src="" alt="Preview" class="profile-photo-preview" id="avatarPreview" style="display:none;">
                    <?php endif; ?>

                    <!-- Camera Button -->
                    <label for="profilePhotoInput" class="avatar-upload-btn" title="Upload New Profile Photo">
                        <span class="material-symbols-outlined">photo_camera</span>
                    </label>
                    <input type="file" name="profile_image" id="profilePhotoInput" accept="image/png, image/jpeg, image/jpg, image/webp" style="display:none;" onchange="handlePhotoSelect(this)">
                </div>

                <h2 class="profile-card-name"><?= htmlspecialchars($adminName) ?></h2>
                <p class="profile-card-email"><?= htmlspecialchars($email) ?></p>
                
                <span class="profile-role-badge">
                    <span class="material-symbols-outlined" style="font-size:14px;">admin_panel_settings</span>
                    <?= htmlspecialchars($adminRole) ?>
                </span>

                <?php if (!empty($adminPhoto)): ?>
                    <div style="margin-top:8px;">
                        <button type="button" class="avatar-remove-btn" onclick="openRemovePhotoModal()">
                            <span class="material-symbols-outlined" style="font-size:14px;">delete</span>
                            Remove Photo
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </form>

        <!-- Account Info List -->
        <div class="profile-meta-list">
            <div class="profile-meta-item">
                <span class="profile-meta-label">
                    <span class="material-symbols-outlined">security</span>
                    Access Level
                </span>
                <span class="profile-meta-value" style="color:#10b981;">Full Admin</span>
            </div>
            <div class="profile-meta-item">
                <span class="profile-meta-label">
                    <span class="material-symbols-outlined">verified</span>
                    Account Status
                </span>
                <span class="badge-status-pill active" style="font-size:11px; padding:2px 8px;">Active</span>
            </div>
            <div class="profile-meta-item">
                <span class="profile-meta-label">
                    <span class="material-symbols-outlined">calendar_today</span>
                    Member Since
                </span>
                <span class="profile-meta-value"><?= htmlspecialchars($adminCreated) ?></span>
            </div>
        </div>

    </div>
</div>

<?php if (!empty($adminPhoto)): ?>
<form method="POST" action="" id="removePhotoForm" style="display:none;">
    <input type="hidden" name="action" value="remove_photo">
</form>

<div class="profile-confirm-backdrop" id="removePhotoModal" role="dialog" aria-modal="true" aria-labelledby="removePhotoTitle">
    <div class="profile-confirm-modal">
        <div class="profile-confirm-icon">
            <span class="material-symbols-outlined">delete_forever</span>
        </div>
        <h3 id="removePhotoTitle">Remove Profile Photo?</h3>
        <p>Are you sure you want to remove your profile photo? Your avatar will revert to showing your initials.</p>
        <div class="profile-confirm-actions">
            <button type="button" class="btn-modal-cancel" onclick="closeRemovePhotoModal()">Cancel</button>
            <button type="button" class="btn-modal-danger" onclick="confirmRemovePhoto()">
                <span class="material-symbols-outlined" style="font-size:16px;">delete</span>
                Yes, Remove
            </button>
        </div>
    </div>
</div>
<?php endif; ?>