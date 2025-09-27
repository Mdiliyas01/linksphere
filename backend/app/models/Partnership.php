<?php





class Partnership
{
    private $conn;
    private $table = 'partnerships';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Get all partnerships for a user
     */
    public function getByUserId($userId)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get partnership by ID
     */
    public function findById($id)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Create a new partnership
     */
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, partner_name, partner_logo, description, website, start_date, end_date, is_active) 
                  VALUES (:user_id, :partner_name, :partner_logo, :description, :website, :start_date, :end_date, :is_active)";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':partner_name', $data['partner_name']);
        $stmt->bindParam(':partner_logo', $data['partner_logo']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':website', $data['website']);
        $stmt->bindParam(':start_date', $data['start_date']);
        $stmt->bindParam(':end_date', $data['end_date']);
        $stmt->bindParam(':is_active', $data['is_active'], \PDO::PARAM_BOOL);

        return $stmt->execute();
    }

    /**
     * Update a partnership
     */
    public function update($id, $data)
    {
        $fields = [];
        $values = [':id' => $id];

        foreach ($data as $key => $value) {
            $fields[] = "{$key} = :{$key}";
            $values[":{$key}"] = $value;
        }

        $query = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        return $stmt->execute($values);
    }

    /**
     * Delete a partnership
     */
    public function delete($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    /**
     * Get active partnerships for a user
     */
    public function getActiveByUserId($userId)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = :user_id AND is_active = 1 ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Search partnerships by name
     */
    public function searchByUserId($userId, $searchTerm)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND (partner_name LIKE :search_term OR description LIKE :search_term)
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $searchPattern = "%{$searchTerm}%";
        
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':search_term', $searchPattern);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get partnerships by date range
     */
    public function getByDateRange($userId, $startDate, $endDate)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND start_date >= :start_date 
                  AND (end_date IS NULL OR end_date <= :end_date)
                  ORDER BY start_date ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
?>

