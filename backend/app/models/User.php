<?php

class User
{
    private $conn;
    private $table = 'users';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (username, email, password, full_name, role, subscription_plan, created_at) 
                  VALUES (:username, :email, :password, :full_name, :role, :subscription_plan, NOW())";

        $stmt = $this->conn->prepare($query);

        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $data['role'] = $data['role'] ?? 'user';
        $data['subscription_plan'] = $data['subscription_plan'] ?? 'free';

        $stmt->bindParam(':username', $data['username']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':password', $data['password']);
        $stmt->bindParam(':full_name', $data['full_name']);
        $stmt->bindParam(':role', $data['role']);
        $stmt->bindParam(':subscription_plan', $data['subscription_plan']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function findByEmail($email)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findById($id)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findByUsername($username)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE username = :username LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $data)
    {
        // Build dynamic UPDATE query based on provided data
        $fields = [];
        $values = [':id' => $id];
        
        foreach ($data as $key => $value) {
            if ($key !== 'id') { // Skip id field
                $fields[] = "{$key} = :{$key}";
                $values[":{$key}"] = $value;
            }
        }
        
        if (empty($fields)) {
            return false; // No fields to update
        }
        
        $fields[] = "updated_at = NOW()";
        
        $query = "UPDATE " . $this->table . " SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        
        return $stmt->execute($values);
    }

    public function updateSubscription($id, $plan)
    {
        $query = "UPDATE " . $this->table . " SET 
                  subscription_plan = :plan, 
                  updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':plan', $plan);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }

    public function updateEmail($id, $email)
    {
        $query = "UPDATE " . $this->table . " SET 
                  email = :email, 
                  email_verified = 0, 
                  updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function updatePassword($id, $newPassword)
    {
        $query = "UPDATE " . $this->table . " SET 
                  password = :password, 
                  updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function updateProfileVisibility($id, $isPublic)
    {
        $query = "UPDATE " . $this->table . " SET 
                  profile_public = :is_public, 
                  updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':is_public', $isPublic, PDO::PARAM_BOOL);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function updateAutoRenew($id, $autoRenew)
    {
        $query = "UPDATE " . $this->table . " SET 
                  auto_renew = :auto_renew, 
                  updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':auto_renew', $autoRenew, PDO::PARAM_BOOL);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function deactivateAccount($id)
    {
        $query = "UPDATE " . $this->table . " SET 
                  status = 'deactivated', 
                  deactivated_at = NOW(), 
                  updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function deleteAccount($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function getBillingHistory($id)
    {
        $query = "SELECT * FROM billing_history WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInvoiceById($invoiceId, $userId)
    {
        $query = "SELECT * FROM billing_history WHERE id = :invoice_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':invoice_id', $invoiceId);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function emailExists($email, $excludeId = null)
    {
        $query = "SELECT COUNT(*) FROM " . $this->table . " WHERE email = :email";
        if ($excludeId) {
            $query .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        if ($excludeId) {
            $stmt->bindParam(':exclude_id', $excludeId);
        }
        $stmt->execute();

        return $stmt->fetchColumn() > 0;
    }
}
