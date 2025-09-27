<?php





class UserProfile
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    /**
     * Find profile by user ID
     */
    public function findByUserId($userId)
    {
        try {
            $sql = "SELECT * FROM user_profiles WHERE user_id = ?";
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([$userId]);
            
            return $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("Error finding profile by user ID: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create or update profile
     */
    public function createOrUpdate($userId, $profileData)
    {
        try {
            // Check if profile exists
            $existingProfile = $this->findByUserId($userId);
            
            if ($existingProfile) {
                // Update existing profile
                return $this->updateProfile($userId, $profileData);
            } else {
                // Create new profile
                return $this->createProfile($userId, $profileData);
            }
        } catch (\Exception $e) {
            error_log("Error creating/updating profile: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create new profile
     */
    public function createProfile($userId, $profileData)
    {
        try {
            $sql = "INSERT INTO user_profiles (user_id, bio, tagline, location, website, profile_photo, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([
                $userId,
                $profileData['bio'] ?? null,
                $profileData['tagline'] ?? null,
                $profileData['location'] ?? null,
                $profileData['website'] ?? null,
                $profileData['profile_photo'] ?? null
            ]);
            
            return $this->db->getConnection()->lastInsertId();
        } catch (\PDOException $e) {
            error_log("Error creating profile: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update profile information
     */
    public function updateProfile($userId, $profileData)
    {
        try {
            $sql = "UPDATE user_profiles SET 
                    bio = ?, 
                    tagline = ?, 
                    location = ?, 
                    website = ?, 
                    profile_photo = ?, 
                    updated_at = NOW() 
                    WHERE user_id = ?";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $result = $stmt->execute([
                $profileData['bio'] ?? null,
                $profileData['tagline'] ?? null,
                $profileData['location'] ?? null,
                $profileData['website'] ?? null,
                $profileData['profile_photo'] ?? null,
                $userId
            ]);
            
            return $result;
        } catch (\PDOException $e) {
            error_log("Error updating profile: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update profile photo
     */
    public function updateProfilePhoto($userId, $photoUrl)
    {
        try {
            $sql = "UPDATE user_profiles SET profile_photo = ?, updated_at = NOW() WHERE user_id = ?";
            $stmt = $this->db->getConnection()->prepare($sql);
            $result = $stmt->execute([$photoUrl, $userId]);
            
            return $result;
        } catch (\PDOException $e) {
            error_log("Error updating profile photo: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get profile with user data
     */
    public function getProfileWithUser($userId)
    {
        try {
            $sql = "SELECT up.*, u.full_name, u.username, u.email 
                    FROM user_profiles up 
                    JOIN users u ON up.user_id = u.id 
                    WHERE up.user_id = ?";
            
            $stmt = $this->db->getConnection()->prepare($sql);
            $stmt->execute([$userId]);
            
            return $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("Error getting profile with user: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete profile
     */
    public function deleteProfile($userId)
    {
        try {
            $sql = "DELETE FROM user_profiles WHERE user_id = ?";
            $stmt = $this->db->getConnection()->prepare($sql);
            $result = $stmt->execute([$userId]);
            
            return $result;
        } catch (\PDOException $e) {
            error_log("Error deleting profile: " . $e->getMessage());
            return false;
        }
    }
}
