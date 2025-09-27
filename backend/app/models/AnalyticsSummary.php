<?php






class AnalyticsSummary
{
    private $conn;
    private $table = 'analytics_summary';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getOrCreateSummary($userId, $dateType, $dateValue)
    {
        // Try to get existing summary
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND date_type = :date_type 
                  AND date_value = :date_value";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':date_type', $dateType);
        $stmt->bindParam(':date_value', $dateValue);
        $stmt->execute();
        
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$summary) {
            // Create new summary
            $this->createSummary($userId, $dateType, $dateValue);
            return $this->getOrCreateSummary($userId, $dateType, $dateValue);
        }
        
        return $summary;
    }

    public function createSummary($userId, $dateType, $dateValue)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, date_type, date_value, profile_views, link_clicks, unique_visitors, top_countries, top_cities, top_platforms) 
                  VALUES (:user_id, :date_type, :date_value, 0, 0, 0, '[]', '[]', '[]')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':date_type', $dateType);
        $stmt->bindParam(':date_value', $dateValue);
        
        return $stmt->execute();
    }

    public function updateSummary($userId, $dateType, $dateValue, $data)
    {
        $query = "UPDATE " . $this->table . " SET 
                  profile_views = :profile_views,
                  link_clicks = :link_clicks,
                  unique_visitors = :unique_visitors,
                  top_countries = :top_countries,
                  top_cities = :top_cities,
                  top_platforms = :top_platforms,
                  updated_at = NOW()
                  WHERE user_id = :user_id 
                  AND date_type = :date_type 
                  AND date_value = :date_value";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':date_type', $dateType);
        $stmt->bindParam(':date_value', $dateValue);
        $stmt->bindParam(':profile_views', $data['profile_views']);
        $stmt->bindParam(':link_clicks', $data['link_clicks']);
        $stmt->bindParam(':unique_visitors', $data['unique_visitors']);
        $stmt->bindParam(':top_countries', json_encode($data['top_countries']));
        $stmt->bindParam(':top_cities', json_encode($data['top_cities']));
        $stmt->bindParam(':top_platforms', json_encode($data['top_platforms']));
        
        return $stmt->execute();
    }

    public function getWeeklySummary($userId, $weeks = 4)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND date_type = 'weekly'
                  ORDER BY date_value DESC
                  LIMIT :weeks";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':weeks', $weeks, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMonthlySummary($userId, $months = 12)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND date_type = 'monthly'
                  ORDER BY date_value DESC
                  LIMIT :months";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':months', $months, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function clearOldSummaries($userId, $daysToKeep = 365)
    {
        $query = "DELETE FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND date_value < DATE_SUB(NOW(), INTERVAL :days DAY)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':days', $daysToKeep, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
}
?>
