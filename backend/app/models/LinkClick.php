<?php






class LinkClick
{
    private $conn;
    private $table = 'link_clicks';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, link_id, link_platform, link_url, visitor_ip, visitor_location, visitor_country, visitor_city, user_agent, referrer) 
                  VALUES (:user_id, :link_id, :link_platform, :link_url, :visitor_ip, :visitor_location, :visitor_country, :visitor_city, :user_agent, :referrer)";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':link_id', $data['link_id']);
        $stmt->bindParam(':link_platform', $data['link_platform']);
        $stmt->bindParam(':link_url', $data['link_url']);
        $stmt->bindParam(':visitor_ip', $data['visitor_ip']);
        $stmt->bindParam(':visitor_location', $data['visitor_location']);
        $stmt->bindParam(':visitor_country', $data['visitor_country']);
        $stmt->bindParam(':visitor_city', $data['visitor_city']);
        $stmt->bindParam(':user_agent', $data['user_agent']);
        $stmt->bindParam(':referrer', $data['referrer']);

        return $stmt->execute();
    }

    public function getClicksByUserId($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    DATE(clicked_at) as date,
                    COUNT(*) as clicks,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  GROUP BY DATE(clicked_at)
                  ORDER BY date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopPlatforms($userId, $timeRange = '7d', $limit = 10)
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    link_platform,
                    COUNT(*) as clicks,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  AND link_platform IS NOT NULL
                  GROUP BY link_platform
                  ORDER BY clicks DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalClicks($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT COUNT(*) as total_clicks, COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition;

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getDetailedClicksForExport($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    clicked_at,
                    link_platform,
                    link_url,
                    visitor_ip,
                    visitor_country,
                    visitor_city,
                    visitor_location,
                    user_agent,
                    referrer,
                    CASE WHEN visitor_ip IN (
                        SELECT visitor_ip FROM " . $this->table . " 
                        WHERE user_id = :user_id 
                        AND " . $dateCondition . "
                        GROUP BY visitor_ip 
                        HAVING COUNT(*) = 1
                    ) THEN 1 ELSE 0 END as unique_visitor
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  ORDER BY clicked_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailedPlatformsForExport($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    link_platform,
                    COUNT(*) as clicks,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  AND link_platform IS NOT NULL
                  GROUP BY link_platform
                  ORDER BY clicks DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getClicksByPlatform($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    link_platform,
                    COUNT(*) as clicks,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  AND link_platform IS NOT NULL
                  GROUP BY link_platform
                  ORDER BY clicks DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getDateCondition($timeRange)
    {
        switch ($timeRange) {
            case '7d':
                return "clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            case '30d':
                return "clicked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            case '90d':
                return "clicked_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
            case '1y':
                return "clicked_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
            default:
                return "clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        }
    }
}
?>
