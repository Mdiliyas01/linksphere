<?php






class Support
{
    private $conn;
    private $table = 'support'; // This table name is not used directly, sub-tables are used

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function createFAQ($data)
    {
        $query = "INSERT INTO support_faqs 
                  (category, question, answer, is_published, created_at) 
                  VALUES (:category, :question, :answer, :is_published, NOW())";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':category', $data['category']);
        $stmt->bindParam(':question', $data['question']);
        $stmt->bindParam(':answer', $data['answer']);
        $stmt->bindParam(':is_published', $data['is_published'], PDO::PARAM_BOOL);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getFAQs($category = null, $publishedOnly = true)
    {
        $query = "SELECT * FROM support_faqs WHERE 1=1";
        
        if ($publishedOnly) {
            $query .= " AND is_published = 1";
        }
        
        if ($category) {
            $query .= " AND category = :category";
        }
        
        $query .= " ORDER BY category ASC, created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        
        if ($category) {
            $stmt->bindParam(':category', $category);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFAQById($id)
    {
        $query = "SELECT * FROM support_faqs WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateFAQ($id, $data)
    {
        $query = "UPDATE support_faqs SET 
                  category = :category,
                  question = :question,
                  answer = :answer,
                  is_published = :is_published,
                  updated_at = NOW()
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':category', $data['category']);
        $stmt->bindParam(':question', $data['question']);
        $stmt->bindParam(':answer', $data['answer']);
        $stmt->bindParam(':is_published', $data['is_published'], PDO::PARAM_BOOL);

        return $stmt->execute();
    }

    public function deleteFAQ($id)
    {
        $query = "DELETE FROM support_faqs WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }

    public function getFAQCategories()
    {
        $query = "SELECT DISTINCT category FROM support_faqs WHERE is_published = 1 ORDER BY category ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function searchFAQs($searchTerm)
    {
        $query = "SELECT * FROM support_faqs 
                  WHERE is_published = 1 
                  AND (question LIKE :search OR answer LIKE :search OR category LIKE :search)
                  ORDER BY category ASC, created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':search', '%' . $searchTerm . '%');
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createFeedback($data)
    {
        $query = "INSERT INTO support_feedback 
                  (user_id, subject, message, rating, feedback_type, status, created_at) 
                  VALUES (:user_id, :subject, :message, :rating, :feedback_type, :status, NOW())";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':subject', $data['subject']);
        $stmt->bindParam(':message', $data['message']);
        $stmt->bindParam(':rating', $data['rating']);
        $stmt->bindParam(':feedback_type', $data['feedback_type']);
        $stmt->bindParam(':status', $data['status']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getFeedbackByUserId($userId, $limit = null)
    {
        $query = "SELECT * FROM support_feedback WHERE user_id = :user_id ORDER BY created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        
        if ($limit) {
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllFeedback($status = null, $limit = null)
    {
        $query = "SELECT sf.*, u.name as user_name, u.email as user_email 
                  FROM support_feedback sf 
                  LEFT JOIN users u ON sf.user_id = u.id 
                  WHERE 1=1";
        
        if ($status) {
            $query .= " AND sf.status = :status";
        }
        
        $query .= " ORDER BY sf.created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        if ($limit) {
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateFeedbackStatus($id, $status)
    {
        $query = "UPDATE support_feedback SET status = :status, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $status);
        
        return $stmt->execute();
    }

    public function createContact($data)
    {
        $query = "INSERT INTO support_contacts 
                  (name, email, subject, message, contact_type, status, created_at) 
                  VALUES (:name, :email, :subject, :message, :contact_type, :status, NOW())";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':subject', $data['subject']);
        $stmt->bindParam(':message', $data['message']);
        $stmt->bindParam(':contact_type', $data['contact_type']);
        $stmt->bindParam(':status', $data['status']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getContactById($id)
    {
        $query = "SELECT * FROM support_contacts WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllContacts($status = null, $limit = null)
    {
        $query = "SELECT * FROM support_contacts WHERE 1=1";
        
        if ($status) {
            $query .= " AND status = :status";
        }
        
        $query .= " ORDER BY created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        if ($limit) {
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateContactStatus($id, $status)
    {
        $query = "UPDATE support_contacts SET status = :status, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $status);
        
        return $stmt->execute();
    }

    public function getSupportStats()
    {
        $stats = [];
        
        // FAQ stats
        $faqQuery = "SELECT COUNT(*) as total, COUNT(CASE WHEN is_published = 1 THEN 1 END) as published FROM support_faqs";
        $stmt = $this->conn->prepare($faqQuery);
        $stmt->execute();
        $stats['faqs'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Feedback stats
        $feedbackQuery = "SELECT COUNT(*) as total, COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending FROM support_feedback";
        $stmt = $this->conn->prepare($feedbackQuery);
        $stmt->execute();
        $stats['feedback'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Contact stats
        $contactQuery = "SELECT COUNT(*) as total, COUNT(CASE WHEN status = 'new' THEN 1 END) as new FROM support_contacts";
        $stmt = $this->conn->prepare($contactQuery);
        $stmt->execute();
        $stats['contacts'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $stats;
    }

    public function getRecentSupportActivity($limit = 10)
    {
        $query = "SELECT 'feedback' as type, id, subject as title, created_at, status 
                  FROM support_feedback 
                  UNION ALL
                  SELECT 'contact' as type, id, subject as title, created_at, status 
                  FROM support_contacts 
                  ORDER BY created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
