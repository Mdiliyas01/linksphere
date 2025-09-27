<?php

class AuthController
{
    private $userModel;
    private $jwt;

    public function __construct()
    {
        $this->userModel = new User();
        $this->jwt = new JWTMiddleware();
    }

    public function register()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validation
        $validationResult = $this->validateRegistration($data);
        if ($validationResult !== true) {
            http_response_code(400);
            echo json_encode(['error' => $validationResult]);
            return;
        }

        // Check if user already exists
        if ($this->userModel->findByEmail($data['email'])) {
            http_response_code(409);
            echo json_encode(['error' => 'User already exists']);
            return;
        }

        // Create user
        $userId = $this->userModel->create($data);

        if ($userId) {
            $user = $this->userModel->findById($userId);
            unset($user['password']);

            $token = $this->jwt->generateToken([
                'id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role']
            ]);

            echo json_encode([
                'message' => 'User registered successfully',
                'user' => $user,
                'token' => $token
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create user']);
        }
    }

    public function login()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['email']) || !isset($data['password'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Email and password required']);
            return;
        }

        $user = $this->userModel->findByEmail($data['email']);

        if (!$user || !$this->userModel->verifyPassword($data['password'], $user['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid credentials']);
            return;
        }

        unset($user['password']);

        $token = $this->jwt->generateToken([
            'id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role']
        ]);

        echo json_encode([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token
        ]);
    }

    public function profile()
    {
        $user = $this->jwt->authenticate();
        $userData = $this->userModel->findById($user['data']['id']);
        unset($userData['password']);

        echo json_encode($userData);
    }

    /**
     * Get current authenticated user information
     */
    public function me()
    {
        try {
            $decoded = $this->jwt->authenticate();
            $user_id = $decoded['data']['id'];

            $user = $this->userModel->findById($user_id);
            if (!$user) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User not found'
                ]);
                return;
            }

            // Return complete user information for frontend
            $userData = [
                'id' => $user['id'],
                'email' => $user['email'],
                'full_name' => $user['full_name'],
                'username' => $user['username'],
                'role' => $user['role'],
                'subscription_plan' => $user['subscription_plan'],
                'bio' => $user['bio'] ?? null,
                'avatar' => $user['profile_pic'] ?? null,
                'tagline' => $user['tagline'] ?? null,
                'location' => $user['location'] ?? null,
                'website' => $user['website'] ?? null
            ];

            echo json_encode([
                'status' => 'success',
                'data' => $userData
            ]);

        } catch (\Exception $e) {
            error_log("Get current user error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error: ' . $e->getMessage()
            ]);
        }
    }

    public function googleAuth()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['token'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Google token required']);
            return;
        }

        // Verify Google token and get user info
        $googleUser = $this->verifyGoogleToken($data['token']);
        
        if (!$googleUser) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid Google token']);
            return;
        }

        // Check if user exists
        $user = $this->userModel->findByEmail($googleUser['email']);
        
        if ($user) {
            // User exists, log them in
            unset($user['password']);
            $token = $this->jwt->generateToken([
                'id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role']
            ]);

            echo json_encode([
                'message' => 'Login successful',
                'user' => $user,
                'token' => $token
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'User not found. Please register first.']);
        }
    }

    public function googleRegister()
    {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['token'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Google token required']);
            return;
        }

        // Verify Google token and get user info
        $googleUser = $this->verifyGoogleToken($data['token']);
        
        if (!$googleUser) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid Google token']);
            return;
        }

        // Check if user already exists
        if ($this->userModel->findByEmail($googleUser['email'])) {
            http_response_code(409);
            echo json_encode(['error' => 'User already exists']);
            return;
        }

        // Create user with Google data
        $userData = [
            'username' => $googleUser['name'] ?? $googleUser['email'],
            'email' => $googleUser['email'],
            'password' => password_hash(uniqid(), PASSWORD_DEFAULT), // Random password for OAuth users
            'full_name' => $googleUser['name'] ?? $googleUser['email'],
            'role' => 'user'
        ];

        $userId = $this->userModel->create($userData);

        if ($userId) {
            $user = $this->userModel->findById($userId);
            unset($user['password']);

            $token = $this->jwt->generateToken([
                'id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role']
            ]);

            echo json_encode([
                'message' => 'User registered successfully',
                'user' => $user,
                'token' => $token
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create user']);
        }
    }

    private function verifyGoogleToken($token)
    {
        // In a production environment, you should verify the token with Google's API
        // For now, we'll decode the JWT token to get user information
        // This is a simplified implementation - in production, verify with Google
        
        try {
            // Decode the JWT token (this is a simplified approach)
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return false;
            }

            $payload = json_decode(base64_decode($parts[1]), true);
            
            if (!$payload || !isset($payload['email'])) {
                return false;
            }

            return [
                'email' => $payload['email'],
                'name' => $payload['name'] ?? $payload['email'],
                'picture' => $payload['picture'] ?? null
            ];
        } catch (Exception $e) {
            error_log("Google token verification error: " . $e->getMessage());
            return false;
        }
    }

    public function logout()
    {
        // In a real application, you might want to blacklist the token
        // For now, just return success message
        echo json_encode([
            'message' => 'Logged out successfully'
        ]);
    }

    public function updateProfile()
    {
        $user = $this->jwt->authenticate();
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$this->validateProfileUpdate($data)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid profile data']);
            return;
        }

        $updated = $this->userModel->update($user['data']['id'], $data);

        if ($updated) {
            $userData = $this->userModel->findById($user['data']['id']);
            unset($userData['password']);
            echo json_encode([
                'message' => 'Profile updated successfully',
                'user' => $userData
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update profile']);
        }
    }

    private function validateRegistration($data)
    {
        $required = ['username', 'email', 'password', 'full_name'];
        
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return ucfirst($field) . ' is required';
            }
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Invalid email address';
        }

        // Strong password validation
        if (strlen($data['password']) < 8) {
            return 'Password must be at least 8 characters long';
        }

        // Check for uppercase letter
        if (!preg_match('/[A-Z]/', $data['password'])) {
            return 'Password must contain at least one uppercase letter';
        }

        // Check for lowercase letter
        if (!preg_match('/[a-z]/', $data['password'])) {
            return 'Password must contain at least one lowercase letter';
        }

        // Check for number
        if (!preg_match('/\d/', $data['password'])) {
            return 'Password must contain at least one number';
        }

        // Check for special character
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $data['password'])) {
            return 'Password must contain at least one special character (!@#$%^&* etc.)';
        }

        return true;
    }
}
