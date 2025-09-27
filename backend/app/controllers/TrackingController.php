<?php






class TrackingController
{
    private $profileViewModel;
    private $linkClickModel;

    public function __construct()
    {
        $this->profileViewModel = new ProfileView();
        $this->linkClickModel = new LinkClick();
    }

    public function trackProfileView()
    {
        try {
            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['user_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'User ID is required']);
                return;
            }

            // Get visitor information
            $visitorData = [
                'user_id' => $data['user_id'],
                'visitor_ip' => $this->getVisitorIP(),
                'visitor_location' => $this->getVisitorLocation(),
                'visitor_country' => $this->getVisitorCountry(),
                'visitor_city' => $this->getVisitorCity(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'referrer' => $_SERVER['HTTP_REFERER'] ?? ''
            ];

            // Track the profile view
            $result = $this->profileViewModel->create($visitorData);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Profile view tracked successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to track profile view']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function trackLinkClick()
    {
        try {
            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['user_id']) || !isset($data['link_platform'])) {
                http_response_code(400);
                echo json_encode(['error' => 'User ID and link platform are required']);
                return;
            }

            // Get visitor information
            $visitorData = [
                'user_id' => $data['user_id'],
                'link_id' => $data['link_id'] ?? null,
                'link_platform' => $data['link_platform'],
                'link_url' => $data['link_url'] ?? '',
                'visitor_ip' => $this->getVisitorIP(),
                'visitor_location' => $this->getVisitorLocation(),
                'visitor_country' => $this->getVisitorCountry(),
                'visitor_city' => $this->getVisitorCity(),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'referrer' => $_SERVER['HTTP_REFERER'] ?? ''
            ];

            // Track the link click
            $result = $this->linkClickModel->create($visitorData);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Link click tracked successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to track link click']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    private function getVisitorIP()
    {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    private function getVisitorLocation()
    {
        // In a real application, you would use a geolocation service
        // For now, return a placeholder
        return 'Unknown';
    }

    private function getVisitorCountry()
    {
        // In a real application, you would use a geolocation service
        // For now, return a placeholder
        return 'Unknown';
    }

    private function getVisitorCity()
    {
        // In a real application, you would use a geolocation service
        // For now, return a placeholder
        return 'Unknown';
    }
}
?>
