<?php






class ProfileView
{
    private $conn;
    private $table = 'profile_views';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, visitor_ip, visitor_location, visitor_country, visitor_city, user_agent, referrer) 
                  VALUES (:user_id, :visitor_ip, :visitor_location, :visitor_country, :visitor_city, :user_agent, :referrer)";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':visitor_ip', $data['visitor_ip']);
        $stmt->bindParam(':visitor_location', $data['visitor_location']);
        $stmt->bindParam(':visitor_country', $data['visitor_country']);
        $stmt->bindParam(':visitor_city', $data['visitor_city']);
        $stmt->bindParam(':user_agent', $data['user_agent']);
        $stmt->bindParam(':referrer', $data['referrer']);

        return $stmt->execute();
    }

    public function getViewsByUserId($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    DATE(viewed_at) as date,
                    COUNT(*) as views,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  GROUP BY DATE(viewed_at)
                  ORDER BY date DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopCountries($userId, $timeRange = '7d', $limit = 10)
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    visitor_country,
                    COUNT(*) as views,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  AND visitor_country IS NOT NULL
                  GROUP BY visitor_country
                  ORDER BY views DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTopCities($userId, $timeRange = '7d', $limit = 10)
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    visitor_city,
                    visitor_country,
                    COUNT(*) as views,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  AND visitor_city IS NOT NULL
                  GROUP BY visitor_city, visitor_country
                  ORDER BY views DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailedViewsForExport($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    viewed_at,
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
                  ORDER BY viewed_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDetailedCountriesForExport($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT 
                    visitor_country,
                    COUNT(*) as views,
                    COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition . "
                  AND visitor_country IS NOT NULL
                  GROUP BY visitor_country
                  ORDER BY views DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalViews($userId, $timeRange = '7d')
    {
        $dateCondition = $this->getDateCondition($timeRange);
        
        $query = "SELECT COUNT(*) as total_views, COUNT(DISTINCT visitor_ip) as unique_visitors
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND " . $dateCondition;

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function getDateCondition($timeRange)
    {
        switch ($timeRange) {
            case '7d':
                return "viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            case '30d':
                return "viewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            case '90d':
                return "viewed_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
            case '1y':
                return "viewed_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
            default:
                return "viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        }
    }
}
?>
