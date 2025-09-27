<?php






class PublicController
{
    private $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function getPublicProfile($username)
    {
        try {
            // First, get the user by username with fallback to users table data
            $stmt = $this->db->prepare("
                SELECT u.id, u.username, u.email, u.full_name, u.tagline, u.location, u.bio, u.website, u.avatar, 
                       up.tagline as up_tagline, up.location as up_location, up.bio as up_bio, up.website as up_website, up.profile_photo
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                WHERE u.username = ?
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Get social links
            $stmt = $this->db->prepare("
                SELECT id, platform, url, title, icon
                FROM social_links
                WHERE user_id = ? AND is_active = 1
                ORDER BY sort_order ASC
            ");
            $stmt->execute([$user['id']]);
            $socialLinks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Enhance social links with platform detection
            foreach ($socialLinks as &$link) {
                $link['detected_platform'] = $this->detectPlatformFromUrl($link['url'], $link['title'], $link['platform']);
            }

            // Get partnerships
            $stmt = $this->db->prepare("
                SELECT id, partner_name as name, description, partner_logo as logo_url, website as website_url
                FROM partnerships
                WHERE user_id = ? AND is_active = 1
                ORDER BY created_at DESC
            ");
            $stmt->execute([$user['id']]);
            $partnerships = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Prepare the response with fallback data
            $profile = [
                'id' => $user['id'],
                'username' => $user['username'],
                'name' => $user['full_name'] ?: $user['username'],
                'tagline' => $user['up_tagline'] ?: $user['tagline'] ?: 'Welcome to my profile!',
                'location' => $user['up_location'] ?: $user['location'] ?: 'Location not set',
                'bio' => $user['up_bio'] ?: $user['bio'] ?: 'Bio coming soon...',
                'website' => $user['up_website'] ?: $user['website'] ?: '',
                'profile_pic' => $user['profile_photo'] ?: $user['avatar'] ?: '',
                'social_links' => $socialLinks,
                'partnerships' => $partnerships
            ];
            
            // Debug logging
            error_log("PublicController - User data: " . json_encode($user));
            error_log("PublicController - Profile photo: " . ($user['profile_photo'] ?: 'null'));
            error_log("PublicController - Avatar: " . ($user['avatar'] ?: 'null'));
            error_log("PublicController - Final profile pic: " . ($profile['profile_pic'] ?: 'null'));
            error_log("PublicController - Social links with platform detection: " . json_encode($socialLinks));

            echo json_encode([
                'status' => 'success',
                'profile' => $profile
            ]);

        } catch (\Exception $e) {
            error_log("Error in getPublicProfile: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    public function showProfile($params)
    {
        $username = $params['username'] ?? null;
        // TODO: Implement get public profile by username
        return json_encode(['message' => "Get public profile for {$username}"]);
    }
    
    /**
     * Detect platform from URL, title, or existing platform
     */
    private function detectPlatformFromUrl($url, $title, $existingPlatform)
    {
        // If platform is already set and not 'custom', use it
        if ($existingPlatform && $existingPlatform !== 'custom') {
            return $existingPlatform;
        }
        
        // Normalize for comparison
        $url = strtolower($url);
        $title = strtolower($title);
        
        // Platform detection patterns - GitHub must come BEFORE LinkedIn to avoid conflicts
        $platforms = [
            'github' => ['github.com', 'github', 'gh'], // GitHub first!
            'instagram' => ['instagram.com', 'igsh', 'instagram'],
            'twitter' => ['twitter.com', 'x.com', 'twitter', 'x'],
            'facebook' => ['facebook.com', 'fb.com', 'facebook', 'fb'],
            'linkedin' => ['linkedin.com', 'linkedin', 'li'],
            'youtube' => ['youtube.com', 'youtu.be', 'youtube', 'yt'],
            'tiktok' => ['tiktok.com', 'tiktok'],
            'snapchat' => ['snapchat.com', 'snapchat', 'snap'],
            'pinterest' => ['pinterest.com', 'pinterest', 'pin'],
            'discord' => ['discord.com', 'discord.gg', 'discord'],
            'reddit' => ['reddit.com', 'reddit'],
            'whatsapp' => ['whatsapp.com', 'wa.me', 'whatsapp'],
            'telegram' => ['t.me', 'telegram.me', 'telegram'],
            'medium' => ['medium.com', 'medium'],
            'behance' => ['behance.net', 'behance'],
            'dribbble' => ['dribbble.com', 'dribbble'],
            'website' => ['http://', 'https://', 'www.']
        ];
        
        // Check URL first
        foreach ($platforms as $platform => $patterns) {
            foreach ($patterns as $pattern) {
                if (strpos($url, $pattern) !== false) {
                    return $platform;
                }
            }
        }
        
        // Check title if URL didn't match
        foreach ($platforms as $platform => $patterns) {
            if (strpos($title, $platform) !== false) {
                return $platform;
            }
        }
        
        // Default to 'website' if no specific platform detected
        return 'website';
    }
}
