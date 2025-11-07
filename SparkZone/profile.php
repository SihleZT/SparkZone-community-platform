<?php
$page_title = 'My Profile';
require_once 'inc/header.php';
require_once 'inc/db.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $file = $_FILES['profile_picture'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = $file['type'];
        
        if (in_array($fileType, $allowedTypes)) {
            if ($file['size'] <= 5000000) { // 5MB max
                // Create uploads directory if it doesn't exist
                $uploadDir = 'uploads/profile_pictures/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                // Generate unique filename
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
                $filepath = $uploadDir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    // Delete old profile picture if exists
                    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $oldPicture = $stmt->fetchColumn();
                    
                    if ($oldPicture && file_exists($oldPicture)) {
                        unlink($oldPicture);
                    }
                    
                    // Update database
                    $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                    $stmt->execute([$filepath, $user_id]);
                    
                    $success_message = "Profile picture updated successfully!";
                } else {
                    $error_message = "Failed to upload file.";
                }
            } else {
                $error_message = "File size must be less than 5MB.";
            }
        } else {
            $error_message = "Invalid file type. Only JPG, PNG, GIF, and WebP allowed.";
        }
    } else {
        $error_message = "Error uploading file.";
    }
}

// Fetch user details
$stmt = $pdo->prepare("SELECT username, email, location, created_at, profile_picture FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    echo "<p>User not found.</p>";
    exit;
}
?>

<style>
.profile-banner {
    background: linear-gradient(135deg, #ff6600, #ff9a00);
    color: white;
    text-align: center;
    padding: 60px 20px;
    border-radius: 0 0 20px 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.profile-banner h2 {
    margin: 0;
    font-size: 2rem;
}

.profile-section {
    max-width: 800px;
    margin: -50px auto 50px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow: hidden;
    padding: 30px;
}

.profile-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

/* Profile Avatar with Upload */
.profile-avatar-wrapper {
    position: relative;
    margin-bottom: 20px;
}

.profile-avatar {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, #ff6600, #ff9a00);
    background-size: cover;
    background-position: center;
    border: 4px solid #ff6600;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 3rem;
    font-weight: 700;
    overflow: hidden;
}

.profile-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.upload-overlay {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 40px;
    height: 40px;
    background: #ff6600;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    transition: 0.3s;
}

.upload-overlay:hover {
    background: #e65c00;
    transform: scale(1.1);
}

.upload-overlay::before {
    content: "📷";
    font-size: 1.2rem;
}

#profile_picture_input {
    display: none;
}

.profile-info {
    margin-bottom: 20px;
}

.profile-info h3 {
    margin-bottom: 5px;
    color: #333;
}

.profile-info p {
    color: #666;
}

.profile-actions a {
    display: inline-block;
    margin: 10px;
    background: #ff6600;
    color: #fff;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.3s;
}

.profile-actions a:hover {
    background: #e65c00;
}

/* Messages */
.message {
    max-width: 600px;
    margin: 20px auto;
    padding: 15px 20px;
    border-radius: 10px;
    text-align: center;
    font-weight: 500;
}

.message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.user-posts {
    margin-top: 30px;
    width: 100%;
}

.user-posts h3 {
    margin-bottom: 15px;
    color: #333;
}

/* Image Gallery Grid Styles */
.images-section {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 20px;
}

.images-section h2 {
    text-align: center;
    color: #333;
    margin-bottom: 30px;
    font-size: 1.8rem;
}

.image-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.image-item {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: transform 0.3s, box-shadow 0.3s;
}

.image-item:hover {
    transform: translateY(-8px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
}

.image-item img {
    width: 100%;
    height: 250px;
    object-fit: cover;
    display: block;
}

.image-content {
    padding: 15px;
}

.image-content p {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 1rem;
}

.image-content strong {
    color: #ff6600;
}

.image-content small {
    color: #999;
    font-size: 0.85rem;
}

.no-images {
    text-align: center;
    color: #999;
    font-style: italic;
    padding: 60px 20px;
    background: #fafafa;
    border-radius: 15px;
}

/* Loading Spinner */
.uploading-spinner {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 20px 40px;
    border-radius: 10px;
    z-index: 9999;
}

.uploading-spinner.active {
    display: block;
}

/* Alternative Upload Section */
.upload-section {
    margin-top: 30px;
    padding: 20px;
    background: #f8f8f8;
    border-radius: 12px;
    width: 100%;
    max-width: 500px;
}

.upload-section h4 {
    margin: 0 0 15px 0;
    color: #333;
    font-size: 1.1rem;
}

.upload-form-standalone {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.file-input-wrapper {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.file-input-wrapper input[type="file"] {
    display: none;
}

.file-label {
    background: #fff;
    color: #ff6600;
    border: 2px solid #ff6600;
    padding: 10px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
    transition: 0.3s;
}

.file-label:hover {
    background: #ff6600;
    color: white;
}

.file-name {
    color: #666;
    font-size: 0.9rem;
    font-style: italic;
}

.btn-upload {
    background: #ff6600;
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: 0.3s;
}

.btn-upload:hover {
    background: #e65c00;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(255, 102, 0, 0.3);
}

/* Responsive Design */
@media (max-width: 768px) {
    .image-gallery {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .image-item img {
        height: 200px;
    }
    
    .profile-section {
        margin: -30px 20px 30px;
        padding: 20px;
    }
}

@media (max-width: 480px) {
    .image-gallery {
        grid-template-columns: 1fr;
    }
}
</style>

<?php if (isset($success_message)): ?>
<div class="message success"><?php echo $success_message; ?></div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
<div class="message error"><?php echo $error_message; ?></div>
<?php endif; ?>

<div class="profile-banner">
    <h2>My Profile</h2>
</div>

<div class="profile-section">
    <div class="profile-card">
        <div class="profile-avatar-wrapper">
            <div class="profile-avatar">
                <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                    <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
                <?php else: ?>
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                <?php endif; ?>
            </div>
            <form method="POST" enctype="multipart/form-data" id="profile_picture_form">
                <label for="profile_picture_input" class="upload-overlay" title="Change profile picture"></label>
                <input type="file" name="profile_picture" id="profile_picture_input" accept="image/*" onchange="document.getElementById('profile_picture_form').submit();">
            </form>
        </div>
        
        <div class="profile-info">
            <h3><?php echo htmlspecialchars($user['username']); ?></h3>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($user['location'] ?? 'Not specified'); ?></p>
            <p><strong>Joined:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
        </div>

        <div class="profile-actions">
            <a href="edit_profile.php">Edit Profile</a>
            <a href="logout.php">Logout</a>
        </div>

        <!-- Alternative: Dedicated Upload Section -->
        <div class="upload-section">
            <h4>Change Profile Picture</h4>
            <form method="POST" enctype="multipart/form-data" class="upload-form-standalone">
                <div class="file-input-wrapper">
                    <input type="file" name="profile_picture" id="profile_pic_standalone" accept="image/*" required>
                    <label for="profile_pic_standalone" class="file-label">Choose Image</label>
                    <span class="file-name" id="fileName">No file chosen</span>
                </div>
                <button type="submit" class="btn-upload">Upload Picture</button>
            </form>
        </div>
    </div>
</div>

<section class="images-section">
    <h2>My Uploaded Images</h2>
    
    <?php
    // Fetch and display all images for this user
    $stmt = $pdo->prepare("SELECT id, image_path, caption, created_at FROM posts WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($images) > 0) {
        echo '<div class="image-gallery">';
        foreach ($images as $image) {
            echo '<div class="image-item">';
            echo '<img src="' . htmlspecialchars($image['image_path']) . '" alt="' . htmlspecialchars($image['caption']) . '">';
            echo '<div class="image-content">';
            echo '<p><strong>' . htmlspecialchars($image['caption']) . '</strong></p>';
            echo '<p><small>Uploaded: ' . date('F j, Y', strtotime($image['created_at'])) . '</small></p>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    } else {
        echo '<div class="no-images">';
        echo '<p>No images uploaded yet.</p>';
        echo '<p>Start sharing your moments with the community!</p>';
        echo '</div>';
    }
    ?>
</section>

<div class="uploading-spinner" id="uploadingSpinner">
    Uploading profile picture...
</div>

<script>
// Show loading spinner when uploading
document.getElementById('profile_picture_input').addEventListener('change', function() {
    if (this.files.length > 0) {
        document.getElementById('uploadingSpinner').classList.add('active');
    }
});

// Show filename for standalone upload form
const fileInput = document.getElementById('profile_pic_standalone');
if (fileInput) {
    fileInput.addEventListener('change', function() {
        const fileName = this.files[0] ? this.files[0].name : 'No file chosen';
        document.getElementById('fileName').textContent = fileName;
    });
}
</script>

<?php require_once 'inc/footer.php'; ?>