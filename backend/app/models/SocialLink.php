<?php





class SocialLink
{
    private $conn;
    private $table = 'social_links';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Get all social links for a user
     */
    public function getByUserId($userId)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = :user_id ORDER BY sort_order ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get social link by ID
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
     * Create a new social link
     */
    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, platform, url, title, icon, color, is_custom, is_active, sort_order) 
                  VALUES (:user_id, :platform, :url, :title, :icon, :color, :is_custom, :is_active, :sort_order)";

        $stmt = $this->conn->prepare($query);
        
        // Use bindValue instead of bindParam to avoid reference issues
        $stmt->bindValue(':user_id', $data['user_id']);
        $stmt->bindValue(':platform', $data['platform']);
        $stmt->bindValue(':url', $data['url']);
        $stmt->bindValue(':title', $data['title']);
        $stmt->bindValue(':icon', $data['icon']);
        $stmt->bindValue(':color', $data['color']);
        $stmt->bindValue(':is_custom', $data['is_custom'] ? 1 : 0, \PDO::PARAM_INT);
        $stmt->bindValue(':is_active', $data['is_active'] ?? 1, \PDO::PARAM_INT);
        $stmt->bindValue(':sort_order', $data['sort_order']);

        return $stmt->execute();
    }

    /**
     * Update a social link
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

        // Bind parameters with proper types
        foreach ($values as $key => $value) {
            if ($key === ':is_active' || $key === ':is_custom') {
                $stmt->bindValue($key, $value, \PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }

        return $stmt->execute();
    }

    /**
     * Delete a social link
     */
    public function delete($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    /**
     * Reorder social links
     */
    public function reorderLinks($userId, $links)
    {
        try {
            $this->conn->beginTransaction();

            foreach ($links as $index => $link) {
                $query = "UPDATE " . $this->table . " SET sort_order = :sort_order WHERE id = :id AND user_id = :user_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':sort_order', $index);
                $stmt->bindParam(':id', $link['id']);
                $stmt->bindParam(':user_id', $userId);
                
                if (!$stmt->execute()) {
                    throw new \Exception("Failed to update sort order for link ID: " . $link['id']);
                }
            }

            $this->conn->commit();
            return true;

        } catch (\Exception $e) {
            $this->conn->rollBack();
            error_log("Reorder links error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get next sort order for a user
     */
    public function getNextSortOrder($userId)
    {
        $query = "SELECT MAX(sort_order) as max_order FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return ($result['max_order'] ?? 0) + 1;
    }

    /**
     * Check if platform already exists for user
     */
    public function platformExists($userId, $platform, $excludeId = null)
    {
        $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE user_id = :user_id AND platform = :platform";
        if ($excludeId) {
            $query .= " AND id != :exclude_id";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':platform', $platform);
        if ($excludeId) {
            $stmt->bindParam(':exclude_id', $excludeId);
        }

        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Get social links by user ID (alias for getByUserId)
     */
    public function findByUserId($userId)
    {
        return $this->getByUserId($userId);
    }

    /**
     * Delete all social links for a user
     */
    public function deleteByUserId($userId)
    {
        $query = "DELETE FROM " . $this->table . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);

        return $stmt->execute();
    }
}
