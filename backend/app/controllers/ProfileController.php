<?php









class ProfileController
{
    private $userModel;
    private $userProfileModel;
    private $socialLinkModel;
    private $partnershipModel;
    private $jwtMiddleware;
    private $uploadDir = '../uploads/profiles/';

    public function __construct()
    {
        $this->userModel = new User();
        $this->userProfileModel = new UserProfile();
        $this->socialLinkModel = new SocialLink();
        $this->partnershipModel = new Partnership();
        $this->jwtMiddleware = new JWTMiddleware();
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * Get profile data including photo URL
     */
    public function getProfile()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            // Get user and profile data
            $user = $this->userModel->findById($user_id);
            $profile = $this->userProfileModel->findByUserId($user_id);

            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Prepare response data
            $responseData = [
                'user' => [
                    'id' => $user['id'],
                    'full_name' => $user['full_name'],
                    'username' => $user['username'],
                    'email' => $user['email']
                ],
                'profile' => [
                    'bio' => $profile['bio'] ?? '',
                    'tagline' => $profile['tagline'] ?? '',
                    'location' => $profile['location'] ?? '',
                    'website' => $profile['website'] ?? '',
                    'profile_photo' => $profile['profile_photo'] ?? null
                ]
            ];

            echo json_encode([
                'status' => 'success',
                'data' => $responseData
            ]);

        } catch (\Exception $e) {
            error_log("Get profile error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Automatically optimize uploaded image for global performance
     */
    private function optimizeImage($sourcePath, $targetPath, $maxSize = 1200, $quality = 85)
    {
        // Check if GD extension is available
        if (!extension_loaded('gd')) {
            // If GD is not available, just copy the file as fallback
            return copy($sourcePath, $targetPath);
        }

        // Get image info
        $imageInfo = getimagesize($sourcePath);
        if (!$imageInfo) {
            return false;
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $type = $imageInfo[2];

        // Create image resource based on type
        switch ($type) {
            case IMAGETYPE_JPEG:
                if (!function_exists('imagecreatefromjpeg')) {
                    return copy($sourcePath, $targetPath);
                }
                $source = imagecreatefromjpeg($sourcePath);
                break;
            case IMAGETYPE_PNG:
                if (!function_exists('imagecreatefrompng')) {
                    return copy($sourcePath, $targetPath);
                }
                $source = imagecreatefrompng($sourcePath);
                break;
            case IMAGETYPE_GIF:
                if (!function_exists('imagecreatefromgif')) {
                    return copy($sourcePath, $targetPath);
                }
                $source = imagecreatefromgif($sourcePath);
                break;
            case IMAGETYPE_WEBP:
                if (!function_exists('imagecreatefromwebp')) {
                    return copy($sourcePath, $targetPath);
                }
                $source = imagecreatefromwebp($sourcePath);
                break;
            default:
                return copy($sourcePath, $targetPath);
        }

        if (!$source) {
            return copy($sourcePath, $targetPath);
        }

        // Calculate new dimensions (maintain aspect ratio, max size)
        $ratio = min($maxSize / $width, $maxSize / $height);
        $newWidth = round($width * $ratio);
        $newHeight = round($height * $ratio);

        // Create square canvas (crop to square if needed)
        $squareSize = max($newWidth, $newHeight);
        $target = imagecreatetruecolor($squareSize, $squareSize);

        // Preserve transparency for PNG
        if ($type == IMAGETYPE_PNG) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 255, 255, 255, 127);
            imagefill($target, 0, 0, $transparent);
        }

        // Calculate crop position (center the image)
        $cropX = ($squareSize - $newWidth) / 2;
        $cropY = ($squareSize - $newHeight) / 2;

        // Resize and crop to square
        imagecopyresampled($target, $source, $cropX, $cropY, 0, 0, $newWidth, $newHeight, $width, $height);

        // Save optimized image
        $success = false;
        switch ($type) {
            case IMAGETYPE_JPEG:
                if (function_exists('imagejpeg')) {
                    $success = imagejpeg($target, $targetPath, $quality);
                }
                break;
            case IMAGETYPE_PNG:
                if (function_exists('imagepng')) {
                    $success = imagepng($target, $targetPath, 9);
                }
                break;
            case IMAGETYPE_GIF:
                if (function_exists('imagegif')) {
                    $success = imagegif($target, $targetPath);
                }
                break;
            case IMAGETYPE_WEBP:
                if (function_exists('imagewebp')) {
                    $success = imagewebp($target, $targetPath, $quality);
                }
                break;
        }

        // Clean up
        if (function_exists('imagedestroy')) {
            imagedestroy($source);
            imagedestroy($target);
        }

        // If optimization failed, fallback to copy
        if (!$success) {
            return copy($sourcePath, $targetPath);
        }

        return $success;
    }



    /**
     * Upload profile photo with automatic optimization
     */
    public function uploadPhoto()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            // Check if file was uploaded
            if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'No file uploaded or upload error'
                ]);
                return;
            }

            $file = $_FILES['photo'];

            // Check if it's an image file
            if (!getimagesize($file['tmp_name'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Please upload a valid image file'
                ]);
                return;
            }

            // Check file size (warn if over 20MB for performance)
            if ($file['size'] > 20 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'File size too large. Please use an image under 20MB for better performance.'
                ]);
                return;
            }

            // Ensure upload directory exists
            if (!is_dir($this->uploadDir)) {
                mkdir($this->uploadDir, 0755, true);
            }

            // Generate unique filename with user_id prefix
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $user_id . '_' . uniqid() . '_' . time() . '.' . $extension;
            $filepath = $this->uploadDir . $filename;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to save uploaded file'
                ]);
                return;
            }

            // Optimize image
            $optimizedPath = $this->uploadDir . 'optimized_' . $filename;
            if (!$this->optimizeImage($filepath, $optimizedPath)) {
                // If optimization fails, delete the uploaded file
                unlink($filepath);
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to optimize image. Please try another image.'
                ]);
                return;
            }

            // Delete original file and keep optimized version
            unlink($filepath);
            $finalFilename = 'optimized_' . $filename;

            // Delete old profile photo if exists
            $oldProfile = $this->userProfileModel->findByUserId($user_id);
            if ($oldProfile && $oldProfile['profile_photo']) {
                $oldPhotoPath = $this->uploadDir . basename($oldProfile['profile_photo']);
                if (file_exists($oldPhotoPath)) {
                    unlink($oldPhotoPath);
                }
            }

            // Update profile photo in database with relative path
            $photoUrl = 'uploads/profiles/' . $finalFilename;
            $updated = $this->userProfileModel->updateProfilePhoto($user_id, $photoUrl);

            if (!$updated) {
                // If update fails, delete the uploaded file
                unlink($filepath);
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update profile photo in database'
                ]);
                return;
            }

            // Return success response
            echo json_encode([
                'status' => 'success',
                'message' => 'Profile photo uploaded and optimized successfully!',
                'data' => [
                    'photo_url' => $photoUrl,
                    'filename' => $finalFilename,
                    'optimized' => true,
                    'message' => 'Your image has been automatically optimized for best performance and quality.'
                ]
            ]);

        } catch (\Exception $e) {
            error_log("Profile photo upload error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Remove profile photo
     */
    public function removePhoto()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            // Get current profile photo
            $profile = $this->userProfileModel->findByUserId($user_id);
            if ($profile && $profile['profile_photo']) {
                // Delete file from server
                $photoPath = $this->uploadDir . basename($profile['profile_photo']);
                if (file_exists($photoPath)) {
                    unlink($photoPath);
                }

                // Update database
                $this->userProfileModel->updateProfilePhoto($user_id, null);
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Profile photo removed successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update profile information
     */
    public function updateProfile()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Log the input for debugging
            error_log("Profile update input: " . json_encode($input));

            // Get existing profile data to compare
            $existingProfile = $this->userProfileModel->findByUserId($user_id);
            $existingUser = $this->userModel->findById($user_id);

            // Update user data only if changed
            $userData = [];
            if (isset($input['full_name']) && $input['full_name'] !== ($existingUser['full_name'] ?? '')) {
                $userData['full_name'] = $input['full_name'];
            }
            if (isset($input['username']) && $input['username'] !== ($existingUser['username'] ?? '')) {
                $userData['username'] = $input['username'];
            }

            if (!empty($userData)) {
                $userResult = $this->userModel->update($user_id, $userData);
                if (!$userResult) {
                    error_log("Failed to update user data for user ID: " . $user_id);
                }
            }

            // Update profile data only if changed
            $profileData = [];
            if (isset($input['bio']) && $input['bio'] !== ($existingProfile['bio'] ?? '')) {
                $profileData['bio'] = $input['bio'];
            }
            if (isset($input['tagline']) && $input['tagline'] !== ($existingProfile['tagline'] ?? '')) {
                $profileData['tagline'] = $input['tagline'];
            }
            if (isset($input['location']) && $input['location'] !== ($existingProfile['location'] ?? '')) {
                $profileData['location'] = $input['location'];
            }
            if (isset($input['website']) && $input['website'] !== ($existingProfile['website'] ?? '')) {
                $profileData['website'] = $input['website'];
            }

            if (!empty($profileData)) {
                $profileResult = $this->userProfileModel->updateProfile($user_id, $profileData);
                if (!$profileResult) {
                    error_log("Failed to update profile data for user ID: " . $user_id);
                }
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Profile updated successfully'
            ]);

        } catch (\Exception $e) {
            error_log("Profile update error: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get social links for user
     */
    public function getSocialLinks()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $socialLinks = $this->socialLinkModel->getByUserId($user_id);

            echo json_encode([
                'status' => 'success',
                'data' => $socialLinks
            ]);

        } catch (\Exception $e) {
            error_log("Get social links error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Add social link
     */
    public function addSocialLink()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Validate required fields
            if (!isset($input['platform']) || empty(trim($input['platform']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Platform is required'
                ]);
                return;
            }

            if (!isset($input['url']) || empty(trim($input['url']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'URL is required'
                ]);
                return;
            }

            // Validate URL format
            if (!filter_var($input['url'], FILTER_VALIDATE_URL)) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid URL format'
                ]);
                return;
            }

            // Check if platform already exists for this user
            if ($this->socialLinkModel->platformExists($user_id, trim($input['platform']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Platform already exists for this user'
                ]);
                return;
            }

            // Get next sort order
            $sortOrder = $this->socialLinkModel->getNextSortOrder($user_id);

            $linkData = [
                'user_id' => $user_id,
                'platform' => trim($input['platform']),
                'url' => trim($input['url']),
                'title' => trim($input['title'] ?? ''),
                'icon' => $input['icon'] ?? trim($input['platform']),
                'color' => $input['color'] ?? 'bg-gray-600',
                'is_custom' => $input['is_custom'] ?? false,
                'sort_order' => $sortOrder
            ];

            $result = $this->socialLinkModel->create($linkData);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link added successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to add social link'
                ]);
            }

        } catch (\Exception $e) {
            error_log("AddSocialLink: Exception caught: " . $e->getMessage());
            error_log("AddSocialLink: Stack trace: " . $e->getTraceAsString());
            
            // Check if it's a JWT authentication error
            if (strpos($e->getMessage(), 'JWT') !== false || strpos($e->getMessage(), 'token') !== false) {
                http_response_code(401);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Authentication failed: ' . $e->getMessage()
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Internal server error: ' . $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Update social link
     */
    public function updateSocialLink()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Verify the link belongs to the user
            $existingLink = $this->socialLinkModel->findById($input['id']);
            if (!$existingLink || $existingLink['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Unauthorized to modify this link'
                ]);
                return;
            }

            // Validate required fields
            if (isset($input['platform']) && empty(trim($input['platform']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Platform cannot be empty'
                ]);
                return;
            }

            if (isset($input['url']) && empty(trim($input['url']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'URL cannot be empty'
                ]);
                return;
            }

            // Validate URL format if provided
            if (isset($input['url']) && !filter_var($input['url'], FILTER_VALIDATE_URL)) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid URL format'
                ]);
                return;
            }

            // Check if platform already exists for this user (excluding current link)
            if (isset($input['platform']) && $this->socialLinkModel->platformExists($user_id, trim($input['platform']), $input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Platform already exists for this user'
                ]);
                return;
            }

            $updateData = [];
            if (isset($input['platform'])) $updateData['platform'] = trim($input['platform']);
            if (isset($input['url'])) $updateData['url'] = trim($input['url']);
            if (isset($input['title'])) $updateData['title'] = trim($input['title']);
            if (isset($input['icon'])) $updateData['icon'] = $input['icon'];
            if (isset($input['color'])) $updateData['color'] = $input['color'];
            if (isset($input['is_custom'])) $updateData['is_custom'] = $input['is_custom'];

            $result = $this->socialLinkModel->update($input['id'], $updateData);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update social link'
                ]);
            }

        } catch (\Exception $e) {
            error_log("Update social link error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete social link
     */
    public function deleteSocialLink()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Verify the link belongs to the user
            $existingLink = $this->socialLinkModel->findById($input['id']);
            if (!$existingLink || $existingLink['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Unauthorized to delete this link'
                ]);
                return;
            }

            $result = $this->socialLinkModel->delete($input['id']);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to delete social link'
                ]);
            }

        } catch (\Exception $e) {
            error_log("Delete social link error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get partnerships for user
     */
    public function getPartnerships()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $partnerships = $this->partnershipModel->getByUserId($user_id);

            echo json_encode([
                'status' => 'success',
                'data' => $partnerships
            ]);

        } catch (\Exception $e) {
            error_log("Get partnerships error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Add partnership
     */
    public function addPartnership()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['partner_name']) || empty(trim($input['partner_name']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Partner name is required'
                ]);
                return;
            }

            // Validate description
            if (!isset($input['description']) || empty(trim($input['description']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Description is required'
                ]);
                return;
            }

            // Validate website URL if provided
            if (isset($input['website']) && !empty(trim($input['website']))) {
                if (!filter_var($input['website'], FILTER_VALIDATE_URL)) {
                    http_response_code(400);
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Invalid website URL format'
                    ]);
                    return;
                }
            }

            $partnershipData = [
                'user_id' => $user_id,
                'partner_name' => trim($input['partner_name']),
                'partner_logo' => $input['partner_logo'] ?? null,
                'description' => trim($input['description']),
                'website' => !empty(trim($input['website'] ?? '')) ? trim($input['website']) : null,
                'start_date' => !empty($input['start_date']) ? $input['start_date'] : null,
                'end_date' => !empty($input['end_date']) ? $input['end_date'] : null,
                'is_active' => true
            ];

            $result = $this->partnershipModel->create($partnershipData);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Partnership added successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to add partnership'
                ]);
            }

        } catch (\Exception $e) {
            error_log("Add partnership error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update partnership
     */
    public function updatePartnership()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Verify the partnership belongs to the user
            $existingPartnership = $this->partnershipModel->findById($input['id']);
            if (!$existingPartnership || $existingPartnership['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Unauthorized to modify this partnership'
                ]);
                return;
            }

            // Validate required fields
            if (isset($input['partner_name']) && empty(trim($input['partner_name']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Partner name cannot be empty'
                ]);
                return;
            }

            if (isset($input['description']) && empty(trim($input['description']))) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Description cannot be empty'
                ]);
                return;
            }

            // Validate website URL if provided
            if (isset($input['website']) && !empty(trim($input['website']))) {
                if (!filter_var($input['website'], FILTER_VALIDATE_URL)) {
                    http_response_code(400);
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Invalid website URL format'
                    ]);
                    return;
                }
            }

            $updateData = [];
            if (isset($input['partner_name'])) $updateData['partner_name'] = trim($input['partner_name']);
            if (isset($input['partner_logo'])) $updateData['partner_logo'] = $input['partner_logo'];
            if (isset($input['description'])) $updateData['description'] = trim($input['description']);
            if (isset($input['website'])) $updateData['website'] = !empty(trim($input['website'])) ? trim($input['website']) : null;
            if (isset($input['start_date'])) $updateData['start_date'] = !empty($input['start_date']) ? $input['start_date'] : null;
            if (isset($input['end_date'])) $updateData['end_date'] = !empty($input['end_date']) ? $input['end_date'] : null;

            $result = $this->partnershipModel->update($input['id'], $updateData);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Partnership updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update partnership'
                ]);
            }

        } catch (\Exception $e) {
            error_log("Update partnership error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete partnership
     */
    public function deletePartnership()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Verify the partnership belongs to the user
            $existingPartnership = $this->partnershipModel->findById($input['id']);
            if (!$existingPartnership || $existingPartnership['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Unauthorized to delete this partnership'
                ]);
                return;
            }

            $result = $this->partnershipModel->delete($input['id']);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Partnership deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to delete partnership'
                ]);
            }

        } catch (\Exception $e) {
            error_log("Delete partnership error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Generate QR code for user's profile
     */
    public function generateQRCode()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            // Get user profile data
            $userProfile = $this->userProfileModel->findByUserId($user_id);
            $user = $this->userModel->findById($user_id);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Generate profile URL using dynamic URL helper
            $profileUrl = UrlHelper::getPublicProfileUrl($user['username'] ?? $user_id);
            
            // Generate QR code using a more reliable service with better error correction
            $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?" . http_build_query([
                'size' => '300x300',
                'data' => $profileUrl,
                'format' => 'png',
                'margin' => '10',
                'ecc' => 'M' // Medium error correction for better scanning
            ]);
            
            // Return the QR code data
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'qr_code_url' => $qrCodeUrl,
                    'profile_url' => $profileUrl,
                    'username' => $user['username'] ?? null
                ]
            ]);

        } catch (\Exception $e) {
            error_log("Generate QR code error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get public profile by username
     */
    public function getPublicProfile($username)
    {
        try {
            // Find user by username
            $user = $this->userModel->findByUsername($username);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Profile not found'
                ]);
                return;
            }

            $user_id = $user['id'];

            // Get profile data
            $profile = $this->userProfileModel->findByUserId($user_id);
            
            // Get social links
            $socialLinks = $this->socialLinkModel->getByUserId($user_id);
            
            // Get partnerships
            $partnerships = $this->partnershipModel->getByUserId($user_id);

            // Prepare response data
            $responseData = [
                'profile' => [
                    'full_name' => $user['full_name'],
                    'username' => $user['username'],
                    'bio' => $profile['bio'] ?? '',
                    'tagline' => $profile['tagline'] ?? '',
                    'location' => $profile['location'] ?? '',
                    'website' => $profile['website'] ?? '',
                    'avatar' => $profile['profile_photo'] ?? null
                ],
                'social_links' => $socialLinks,
                'partnerships' => $partnerships
            ];

            echo json_encode([
                'status' => 'success',
                'data' => $responseData
            ]);

        } catch (\Exception $e) {
            error_log("Get public profile error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Upload profile picture - new endpoint for /api/user/{id}/upload-profile-pic
     */
    public function uploadProfilePic($userId = null)
    {
        try {
            // Get user ID from JWT token if not provided
            if (!$userId) {
                $decoded = $this->jwtMiddleware->authenticate();
                $userId = $decoded['data']['id'];
            }

            // Verify user exists
            $user = $this->userModel->findById($userId);
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Check if file was uploaded
            if (!isset($_FILES['profile_pic']) || $_FILES['profile_pic']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'No file uploaded or upload error'
                ]);
                return;
            }

            $file = $_FILES['profile_pic'];

            // Check if it's an image file
            if (!getimagesize($file['tmp_name'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Please upload a valid image file'
                ]);
                return;
            }

            // Check file size (warn if over 20MB for performance)
            if ($file['size'] > 20 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'File size too large. Please use an image under 20MB for better performance.'
                ]);
                return;
            }

            // Ensure upload directory exists
            if (!is_dir($this->uploadDir)) {
                mkdir($this->uploadDir, 0755, true);
            }

            // Generate unique filename with user_id prefix
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $userId . '_profile.' . $extension;
            $filepath = $this->uploadDir . $filename;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to save uploaded file'
                ]);
                return;
            }

            // Optimize image
            $optimizedPath = $this->uploadDir . 'optimized_' . $filename;
            if (!$this->optimizeImage($filepath, $optimizedPath)) {
                // If optimization fails, delete the uploaded file
                unlink($filepath);
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to optimize image'
                ]);
                return;
            }

            // Delete original file and keep optimized version
            unlink($filepath);
            $finalFilename = 'optimized_' . $filename;

            // Delete old profile photo if exists
            $oldProfile = $this->userProfileModel->findByUserId($userId);
            if ($oldProfile && $oldProfile['profile_photo']) {
                $oldPhotoPath = $this->uploadDir . basename($oldProfile['profile_photo']);
                if (file_exists($oldPhotoPath)) {
                    unlink($oldPhotoPath);
                }
            }

            // Update profile photo in database with relative path
            $photoUrl = 'uploads/profiles/' . $finalFilename;
            
            // Check if profile exists, create if not
            $existingProfile = $this->userProfileModel->findByUserId($userId);
            if (!$existingProfile) {
                // Create profile record if it doesn't exist
                $profileData = [
                    'bio' => '',
                    'tagline' => '',
                    'location' => '',
                    'website' => '',
                    'profile_photo' => $photoUrl
                ];
                $created = $this->userProfileModel->createOrUpdate($userId, $profileData);
                if (!$created) {
                    // If creation fails, delete the uploaded file
                    unlink($optimizedPath);
                    http_response_code(500);
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Failed to create profile record'
                    ]);
                    return;
                }
            } else {
                // Update existing profile
                $updated = $this->userProfileModel->updateProfilePhoto($userId, $photoUrl);
                if (!$updated) {
                    // If update fails, delete the uploaded file
                    unlink($optimizedPath);
                    http_response_code(500);
                    echo json_encode([
                        'status' => 'error',
                        'message' => 'Failed to update profile photo in database'
                    ]);
                    return;
                }
            }

            echo json_encode([
                'status' => 'success',
                'profile_pic' => $photoUrl
            ]);

        } catch (\Exception $e) {
            error_log("Profile picture upload error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get user profile - new endpoint for /api/user/{id}/profile
     */
    public function getUserProfile($userId = null)
    {
        try {
            // Get user ID from JWT token if not provided
            if (!$userId) {
                $decoded = $this->jwtMiddleware->authenticate();
                $userId = $decoded['data']['id'];
            }

            // Get user data
            $user = $this->userModel->findById($userId);
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Get profile data
            $profile = $this->userProfileModel->findByUserId($userId);
            if (!$profile) {
                // Create empty profile if none exists
                $profileData = [
                    'bio' => '',
                    'tagline' => '',
                    'location' => '',
                    'website' => '',
                    'profile_photo' => null
                ];
                $created = $this->userProfileModel->createOrUpdate($userId, $profileData);
                if ($created) {
                    $profile = $this->userProfileModel->findByUserId($userId);
                } else {
                    $profile = [
                        'bio' => '',
                        'tagline' => '',
                        'location' => '',
                        'website' => '',
                        'profile_photo' => null
                    ];
                }
            }

            // Get social links
            $socialLinks = $this->socialLinkModel->findByUserId($userId);

            // Prepare response data
            $responseData = [
                'id' => $user['id'],
                'full_name' => $user['full_name'] ?? '',
                'username' => $user['username'] ?? '',
                'email' => $user['email'] ?? '',
                'tagline' => $user['tagline'] ?? '',
                'location' => $user['location'] ?? '',
                'profile_pic' => $profile['profile_photo'] ?? null,
                'bio' => $profile['bio'] ?? '',
                'website' => $profile['website'] ?? '',
                'social_links' => $socialLinks
            ];

            echo json_encode([
                'status' => 'success',
                'data' => $responseData
            ]);

        } catch (\Exception $e) {
            error_log("Get user profile error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get user basic info - new endpoint for /api/user/{id}/basic-info
     */
    public function getUserBasicInfo($userId = null)
    {
        try {
            // Get user ID from JWT token if not provided
            if (!$userId) {
                $decoded = $this->jwtMiddleware->authenticate();
                $userId = $decoded['data']['id'];
            }

            // Get user data
            $user = $this->userModel->findById($userId);
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Get profile data
            $profile = $this->userProfileModel->findByUserId($userId);
            if (!$profile) {
                // Create empty profile if none exists
                $profile = [
                    'bio' => '',
                    'tagline' => '',
                    'location' => '',
                    'website' => '',
                    'profile_photo' => null
                ];
            }

            // Prepare response data
            $responseData = [
                'id' => $user['id'],
                'name' => $user['full_name'] ?? '',
                'tagline' => $user['tagline'] ?? '',
                'location' => $user['location'] ?? '',
                'profile_pic' => $profile['profile_photo'] ?? null
            ];

            echo json_encode([
                'status' => 'success',
                'data' => $responseData
            ]);

        } catch (\Exception $e) {
            error_log("Get user basic info error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update user basic info - new endpoint for /api/user/{id}/basic-info
     */
    public function updateUserBasicInfo($userId = null)
    {
        try {
            // Get user ID from JWT token if not provided
            if (!$userId) {
                $decoded = $this->jwtMiddleware->authenticate();
                $userId = $decoded['data']['id'];
            }

            // Verify the user exists
            $user = $this->userModel->findById($userId);
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Get input data
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Prepare update data - only update fields that are provided and not null
            $updateData = [];
            if (isset($input['name']) && !empty(trim($input['name']))) $updateData['full_name'] = trim($input['name']);
            if (isset($input['tagline'])) $updateData['tagline'] = trim($input['tagline']);
            if (isset($input['location'])) $updateData['location'] = trim($input['location']);
            if (isset($input['profile_pic'])) $updateData['profile_pic'] = $input['profile_pic'];

            // Only update if we have data to update
            if (empty($updateData)) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'No valid data provided for update'
                ]);
                return;
            }

            // Update user data
            $result = $this->userModel->update($userId, $updateData);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Basic info updated successfully',
                    'user_id' => $userId
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update basic info'
                ]);
            }

        } catch (\Exception $e) {
            error_log("Update user basic info error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get user social links - new endpoint for /api/user/{id}/social-links
     */
    public function getUserSocialLinks($userId = null)
    {
        try {
            // Get user ID from JWT token if not provided
            if (!$userId) {
                $decoded = $this->jwtMiddleware->authenticate();
                $userId = $decoded['data']['id'];
            }

            // Get social links for the user (only active ones)
            $allSocialLinks = $this->socialLinkModel->findByUserId($userId);
            $socialLinks = array_filter($allSocialLinks, function($link) {
                return $link['is_active'] == 1;
            });

            echo json_encode([
                'status' => 'success',
                'data' => array_values($socialLinks) // Re-index array
            ]);

        } catch (\Exception $e) {
            error_log("Get user social links error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update user social links - new endpoint for /api/user/{id}/social-links
     */
    public function updateUserSocialLinks($userId = null)
    {
        try {
            // Get user ID from JWT token if not provided
            if (!$userId) {
                $decoded = $this->jwtMiddleware->authenticate();
                $userId = $decoded['data']['id'];
            }

            // Verify the user exists
            $user = $this->userModel->findById($userId);
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Get input data
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            // Get existing social links for this user
            $existingLinks = $this->socialLinkModel->getByUserId($userId);
            $existingLinksMap = [];
            foreach ($existingLinks as $link) {
                $existingLinksMap[$link['platform']] = $link;
            }

            // Prepare social links data
            $socialLinksData = [];
            $sortOrder = 1;
            $updated = 0;
            $inserted = 0;

            // Process predefined social platforms
            $predefinedPlatforms = ['instagram', 'twitter', 'linkedin', 'github', 'youtube', 'website'];
            foreach ($predefinedPlatforms as $platform) {
                if (isset($input[$platform]) && !empty(trim($input[$platform]))) {
                    $linkData = [
                        'user_id' => $userId,
                        'platform' => $platform,
                        'url' => trim($input[$platform]),
                        'title' => ucfirst($platform),
                        'icon' => $platform,
                        'color' => $this->getPlatformColor($platform),
                        'is_custom' => false,
                        'is_active' => 1,
                        'sort_order' => $sortOrder++
                    ];

                    // Check if platform already exists
                    if (isset($existingLinksMap[$platform])) {
                        // Update existing link
                        if ($this->socialLinkModel->update($existingLinksMap[$platform]['id'], $linkData)) {
                            $updated++;
                        }
                    } else {
                        // Insert new link
                        if ($this->socialLinkModel->create($linkData)) {
                            $inserted++;
                        }
                    }
                } else {
                    // If platform is empty, deactivate existing link instead of deleting
                    if (isset($existingLinksMap[$platform])) {
                        $this->socialLinkModel->update($existingLinksMap[$platform]['id'], ['is_active' => 0]);
                    }
                }
            }

            // Process custom links
            if (isset($input['custom_links']) && is_array($input['custom_links'])) {
                // First, deactivate all existing custom links
                foreach ($existingLinks as $link) {
                    if ($link['is_custom']) {
                        $this->socialLinkModel->update($link['id'], ['is_active' => 0]);
                    }
                }
                
                // Then process new custom links
                foreach ($input['custom_links'] as $customLink) {
                    if (!empty(trim($customLink['title'])) && !empty(trim($customLink['url']))) {
                        $linkData = [
                            'user_id' => $userId,
                            'platform' => 'custom',
                            'url' => trim($customLink['url']),
                            'title' => trim($customLink['title']),
                            'icon' => 'link',
                            'color' => 'bg-gray-600',
                            'is_custom' => true,
                            'is_active' => 1,
                            'sort_order' => $sortOrder++
                        ];

                        // Create new custom link
                        if ($this->socialLinkModel->create($linkData)) {
                            $inserted++;
                        }
                    }
                }
            } else {
                // If no custom links provided, deactivate all existing custom links
                foreach ($existingLinks as $link) {
                    if ($link['is_custom']) {
                        $this->socialLinkModel->update($link['id'], ['is_active' => 0]);
                    }
                }
            }

            $totalProcessed = $updated + $inserted;
            if ($totalProcessed > 0 || $updated > 0) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social links updated successfully',
                    'user_id' => $userId,
                    'links_updated' => $updated,
                    'links_inserted' => $inserted,
                    'total_processed' => $totalProcessed
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update social links'
                ]);
            }

        } catch (\Exception $e) {
            error_log("Update user social links error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update complete user profile - unified endpoint for /api/user/{id}/profile
     */
    public function updateUserProfile($userId = null)
    {
        try {
            // Get user ID from JWT token if not provided
            if (!$userId) {
                $decoded = $this->jwtMiddleware->authenticate();
                $userId = $decoded['data']['id'];
            }

            // Verify the user exists
            $user = $this->userModel->findById($userId);
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Get input data
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid input data'
                ]);
                return;
            }

            $success = true;
            $errors = [];

            // 1. Update basic info in users table
            if (isset($input['full_name']) || isset($input['username']) || isset($input['tagline']) || isset($input['location']) || isset($input['profile_pic'])) {
                $userUpdateData = [];
                if (isset($input['full_name'])) $userUpdateData['full_name'] = trim($input['full_name']);
                if (isset($input['username'])) $userUpdateData['username'] = trim($input['username']);
                if (isset($input['tagline'])) $userUpdateData['tagline'] = trim($input['tagline']);
                if (isset($input['location'])) $userUpdateData['location'] = trim($input['location']);
                if (isset($input['profile_pic'])) $userUpdateData['profile_pic'] = $input['profile_pic'];

                if (!empty($userUpdateData)) {
                    $userResult = $this->userModel->update($userId, $userUpdateData);
                    if (!$userResult) {
                        $success = false;
                        $errors[] = 'Failed to update basic info';
                    }
                }
            }

            // 2. Update profile data in user_profiles table
            if (isset($input['bio']) || isset($input['website'])) {
                $profileUpdateData = [];
                if (isset($input['bio'])) $profileUpdateData['bio'] = trim($input['bio']);
                if (isset($input['website'])) $profileUpdateData['website'] = trim($input['website']);

                if (!empty($profileUpdateData)) {
                    // Check if profile exists, create if not
                    $existingProfile = $this->userProfileModel->findByUserId($userId);
                    if ($existingProfile) {
                        $profileResult = $this->userProfileModel->updateProfile($userId, $profileUpdateData);
                    } else {
                        $profileResult = $this->userProfileModel->createProfile($userId, $profileUpdateData);
                    }
                    
                    if (!$profileResult) {
                        $success = false;
                        $errors[] = 'Failed to update profile data';
                    }
                }
            }

            // 3. Update social links
            if (isset($input['social_links']) && is_array($input['social_links'])) {
                // Get existing social links for this user
                $existingLinks = $this->socialLinkModel->getByUserId($userId);
                $existingLinksMap = [];
                foreach ($existingLinks as $link) {
                    $existingLinksMap[$link['platform']] = $link;
                }

                // Prepare social links data
                $socialLinksData = [];
                $sortOrder = 1;
                $updated = 0;
                $inserted = 0;

                // Process predefined social platforms
                $predefinedPlatforms = ['instagram', 'twitter', 'linkedin', 'github', 'youtube', 'website'];
                foreach ($predefinedPlatforms as $platform) {
                    if (isset($input['social_links'][$platform]) && !empty(trim($input['social_links'][$platform]))) {
                        $linkData = [
                            'user_id' => $userId,
                            'platform' => $platform,
                            'url' => trim($input['social_links'][$platform]),
                            'title' => ucfirst($platform),
                            'icon' => $platform,
                            'color' => $this->getPlatformColor($platform),
                            'is_custom' => false,
                            'is_active' => 1,
                            'sort_order' => $sortOrder++
                        ];

                        // Check if platform already exists
                        if (isset($existingLinksMap[$platform])) {
                            // Update existing link
                            if ($this->socialLinkModel->update($existingLinksMap[$platform]['id'], $linkData)) {
                                $updated++;
                            }
                        } else {
                            // Insert new link
                            if ($this->socialLinkModel->create($linkData)) {
                                $inserted++;
                            }
                        }
                    } else {
                        // If platform is empty, deactivate existing link instead of deleting
                        if (isset($existingLinksMap[$platform])) {
                            $this->socialLinkModel->update($existingLinksMap[$platform]['id'], ['is_active' => 0]);
                        }
                    }
                }

                // Process custom links
                if (isset($input['social_links']['custom_links']) && is_array($input['social_links']['custom_links'])) {
                    foreach ($input['social_links']['custom_links'] as $customLink) {
                        if (!empty(trim($customLink['title'])) && !empty(trim($customLink['url']))) {
                            $linkData = [
                                'user_id' => $userId,
                                'platform' => 'custom',
                                'url' => trim($customLink['url']),
                                'title' => trim($customLink['title']),
                                'icon' => 'link',
                                'color' => 'bg-gray-600',
                                'is_custom' => true,
                                'is_active' => 1,
                                'sort_order' => $sortOrder++
                            ];

                            // For custom links, always insert new ones
                            if ($this->socialLinkModel->create($linkData)) {
                                $inserted++;
                            }
                        }
                    }
                }

                $totalProcessed = $updated + $inserted;
                if ($totalProcessed === 0 && !empty($socialLinksData)) {
                    $success = false;
                    $errors[] = 'Failed to update social links';
                }
            }

            if ($success) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Profile updated successfully',
                    'user_id' => $userId
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Profile update failed: ' . implode(', ', $errors)
                ]);
            }

        } catch (\Exception $e) {
            error_log("Update user profile error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get platform color for social links
     */
    private function getPlatformColor($platform)
    {
        $colors = [
            'instagram' => 'bg-gradient-to-r from-pink-500 to-purple-500',
            'twitter' => 'bg-blue-400',
            'linkedin' => 'bg-blue-600',
            'github' => 'bg-gray-800',
            'youtube' => 'bg-red-600',
            'website' => 'bg-green-600',
            'custom' => 'bg-gray-600'
        ];

        return $colors[$platform] ?? 'bg-gray-600';
    }
}
