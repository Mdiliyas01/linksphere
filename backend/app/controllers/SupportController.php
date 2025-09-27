<?php






class SupportController
{
    private $supportModel;
    private $jwtMiddleware;

    public function __construct()
    {
        $this->supportModel = new Support();
        $this->jwtMiddleware = new JWTMiddleware();
    }

    // FAQ Management
    public function getFAQs()
    {
        try {
            $category = $_GET['category'] ?? null;
            $publishedOnly = isset($_GET['published']) ? (bool)$_GET['published'] : true;

            $faqs = $this->supportModel->getFAQs($category, $publishedOnly);

            echo json_encode([
                'status' => 'success',
                'data' => $faqs
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function getFAQById($params)
    {
        try {
            $id = $params['id'] ?? null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'FAQ ID is required']);
                return;
            }

            $faq = $this->supportModel->getFAQById($id);

            if (!$faq) {
                http_response_code(404);
                echo json_encode(['error' => 'FAQ not found']);
                return;
            }

            echo json_encode([
                'status' => 'success',
                'data' => $faq
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function createFAQ()
    {
        try {
            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data']);
                return;
            }

            // Validate required fields
            $requiredFields = ['category', 'question', 'answer'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['error' => "Field '{$field}' is required"]);
                    return;
                }
            }

            // Set default values
            $faqData = [
                'category' => $data['category'],
                'question' => $data['question'],
                'answer' => $data['answer'],
                'is_published' => $data['is_published'] ?? false
            ];

            // Create FAQ
            $faqId = $this->supportModel->createFAQ($faqData);

            if ($faqId) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'FAQ created successfully',
                    'data' => [
                        'faq_id' => $faqId
                    ]
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to create FAQ']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateFAQ($params)
    {
        try {
            $id = $params['id'] ?? null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'FAQ ID is required']);
                return;
            }

            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data']);
                return;
            }

            // Update FAQ
            $result = $this->supportModel->updateFAQ($id, $data);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'FAQ updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update FAQ']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function deleteFAQ($params)
    {
        try {
            $id = $params['id'] ?? null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'FAQ ID is required']);
                return;
            }

            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            // Delete FAQ
            $result = $this->supportModel->deleteFAQ($id);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'FAQ deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to delete FAQ']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function getFAQCategories()
    {
        try {
            $categories = $this->supportModel->getFAQCategories();

            echo json_encode([
                'status' => 'success',
                'data' => $categories
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function searchFAQs()
    {
        try {
            $searchTerm = $_GET['q'] ?? '';

            if (empty($searchTerm)) {
                http_response_code(400);
                echo json_encode(['error' => 'Search term is required']);
                return;
            }

            $faqs = $this->supportModel->searchFAQs($searchTerm);

            echo json_encode([
                'status' => 'success',
                'data' => $faqs
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    // Feedback Management
    public function createFeedback()
    {
        try {
            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data']);
                return;
            }

            // Validate required fields
            $requiredFields = ['subject', 'message', 'feedback_type'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['error' => "Field '{$field}' is required"]);
                    return;
                }
            }

            // Set default values
            $feedbackData = [
                'user_id' => $userId,
                'subject' => $data['subject'],
                'message' => $data['message'],
                'rating' => $data['rating'] ?? 5,
                'feedback_type' => $data['feedback_type'],
                'status' => 'pending'
            ];

            // Create feedback
            $feedbackId = $this->supportModel->createFeedback($feedbackData);

            if ($feedbackId) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Feedback submitted successfully',
                    'data' => [
                        'feedback_id' => $feedbackId
                    ]
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to submit feedback']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function getFeedback()
    {
        try {
            // Authenticate user and get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            $status = $_GET['status'] ?? null;
            $limit = $_GET['limit'] ?? null;

            $feedback = $this->supportModel->getFeedbackByUserId($userId, $limit);

            echo json_encode([
                'status' => 'success',
                'data' => $feedback
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function getAllFeedback()
    {
        try {
            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            $status = $_GET['status'] ?? null;
            $limit = $_GET['limit'] ?? null;

            $feedback = $this->supportModel->getAllFeedback($status, $limit);

            echo json_encode([
                'status' => 'success',
                'data' => $feedback
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateFeedbackStatus($params)
    {
        try {
            $id = $params['id'] ?? null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Feedback ID is required']);
                return;
            }

            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data || !isset($data['status'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Status is required']);
                return;
            }

            // Update feedback status
            $result = $this->supportModel->updateFeedbackStatus($id, $data['status']);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Feedback status updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update feedback status']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    // Contact Form Management
    public function createContact()
    {
        try {
            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data']);
                return;
            }

            // Validate required fields
            $requiredFields = ['name', 'email', 'subject', 'message'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['error' => "Field '{$field}' is required"]);
                    return;
                }
            }

            // Validate email
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid email address']);
                return;
            }

            // Set default values
            $contactData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'subject' => $data['subject'],
                'message' => $data['message'],
                'contact_type' => $data['contact_type'] ?? 'general',
                'status' => 'new'
            ];

            // Create contact
            $contactId = $this->supportModel->createContact($contactData);

            if ($contactId) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Contact form submitted successfully',
                    'data' => [
                        'contact_id' => $contactId
                    ]
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to submit contact form']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function getContacts()
    {
        try {
            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            $status = $_GET['status'] ?? null;
            $limit = $_GET['limit'] ?? null;

            $contacts = $this->supportModel->getAllContacts($status, $limit);

            echo json_encode([
                'status' => 'success',
                'data' => $contacts
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateContactStatus($params)
    {
        try {
            $id = $params['id'] ?? null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Contact ID is required']);
                return;
            }

            // Get user ID from JWT token
            $headers = getallheaders();
            $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;

            if (!$token) {
                http_response_code(401);
                echo json_encode(['error' => 'No token provided']);
                return;
            }

            $decoded = $this->jwtMiddleware->authenticate($token);
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);

            if (!$data || !isset($data['status'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Status is required']);
                return;
            }

            // Update contact status
            $result = $this->supportModel->updateContactStatus($id, $data['status']);

            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Contact status updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update contact status']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    // Support Dashboard
    public function getSupportStats()
    {
        try {
            // Authenticate user and get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            $stats = $this->supportModel->getSupportStats();
            $recentActivity = $this->supportModel->getRecentSupportActivity(5);

            echo json_encode([
                'status' => 'success',
                'data' => [
                    'stats' => $stats,
                    'recent_activity' => $recentActivity
                ]
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }
}
?>
