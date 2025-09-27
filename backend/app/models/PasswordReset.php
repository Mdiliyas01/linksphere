<?php






class PasswordReset
{
    private $db;

    public function __construct()
    {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    public function create($data)
    {
        try {
            $sql = "INSERT INTO password_resets (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([
                ':user_id' => $data['user_id'],
                ':token' => $data['token'],
                ':expires_at' => $data['expires_at']
            ]);
        } catch (\PDOException $e) {
            error_log("PasswordReset create error: " . $e->getMessage());
            return false;
        }
    }

    public function findByToken($token)
    {
        try {
            $sql = "SELECT * FROM password_resets WHERE token = :token LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':token' => $token]);
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("PasswordReset findByToken error: " . $e->getMessage());
            return false;
        }
    }

    public function findByUserId($userId)
    {
        try {
            $sql = "SELECT * FROM password_resets WHERE user_id = :user_id ORDER BY created_at DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("PasswordReset findByUserId error: " . $e->getMessage());
            return false;
        }
    }

    public function deleteByToken($token)
    {
        try {
            $sql = "DELETE FROM password_resets WHERE token = :token";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([':token' => $token]);
        } catch (\PDOException $e) {
            error_log("PasswordReset deleteByToken error: " . $e->getMessage());
            return false;
        }
    }

    public function deleteByUserId($userId)
    {
        try {
            $sql = "DELETE FROM password_resets WHERE user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute([':user_id' => $userId]);
        } catch (\PDOException $e) {
            error_log("PasswordReset deleteByUserId error: " . $e->getMessage());
            return false;
        }
    }

    public function deleteExpired()
    {
        try {
            $sql = "DELETE FROM password_resets WHERE expires_at < NOW()";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute();
        } catch (\PDOException $e) {
            error_log("PasswordReset deleteExpired error: " . $e->getMessage());
            return false;
        }
    }
}

