<?php








class PasswordResetController
{
    private $userModel;
    private $passwordResetModel;
    private $emailService;
    private $tokenService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->passwordResetModel = new PasswordReset();
        $this->emailService = new EmailService();
        $this->tokenService = new TokenService();
    }

    public function forgotPassword()
    {
        try {
            // Get POST data
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['email']) || empty($input['email'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Email is required'
                ]);
                return;
            }

            $email = filter_var($input['email'], FILTER_SANITIZE_EMAIL);
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid email format'
                ]);
                return;
            }

            // Check if user exists
            $user = $this->userModel->findByEmail($email);
            if (!$user) {
                // Don't reveal if user exists or not for security
                echo json_encode([
                    'status' => 'success',
                    'message' => 'If an account with that email exists, a password reset link has been sent'
                ]);
                return;
            }

            // Generate unique token
            $token = $this->tokenService->generateToken();
            
            // Set expiry time (15 minutes from now)
            $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

            // Delete any existing reset tokens for this user
            $this->passwordResetModel->deleteByUserId($user['id']);

            // Save new reset token
            $resetData = [
                'user_id' => $user['id'],
                'token' => $token,
                'expires_at' => $expiresAt
            ];

            if (!$this->passwordResetModel->create($resetData)) {
                throw new \Exception('Failed to create reset token');
            }

            // Send email with reset link
            $baseUrl = UrlHelper::getBaseUrl();
            $resetLink = $baseUrl . "/reset-password?token=" . $token;
            
            $emailResponse = $this->emailService->sendPasswordResetEmail(
                $user['email'],
                $user['username'] ?? $user['email'],
                $resetLink
            );

            // Check if email was processed successfully (new response format)
            if (!is_array($emailResponse) || !isset($emailResponse['success']) || !$emailResponse['success']) {
                throw new \Exception('Failed to send reset email');
            }

            // Return success response with email details
            echo json_encode([
                'status' => 'success',
                'message' => 'If an account with that email exists, a password reset link has been sent',
                'email_details' => [
                    'email_id' => $emailResponse['email_id'],
                    'to_email' => $emailResponse['details']['to_email'],
                    'from_email' => $this->emailService->getFromEmail(),
                    'from_name' => $this->emailService->getFromName(),
                    'delivery_method' => $emailResponse['details']['delivery_method'],
                    'timestamp' => $emailResponse['timestamp']
                ]
            ]);

        } catch (\Exception $e) {
            error_log("Forgot password error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error. Please try again later.'
            ]);
        }
    }

    public function resetPassword()
    {
        try {
            // Get POST data
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['token']) || !isset($input['password']) || !isset($input['confirm_password'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Token, password, and confirm password are required'
                ]);
                return;
            }

            $token = $input['token'];
            $password = $input['password'];
            $confirmPassword = $input['confirm_password'];

            // Validate password
            if (strlen($password) < 8) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Password must be at least 8 characters long'
                ]);
                return;
            }

            if ($password !== $confirmPassword) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Passwords do not match'
                ]);
                return;
            }

            // Find reset token
            $resetRecord = $this->passwordResetModel->findByToken($token);
            if (!$resetRecord) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid or expired reset token'
                ]);
                return;
            }

            // Check if token is expired
            if (strtotime($resetRecord['expires_at']) < time()) {
                // Delete expired token
                $this->passwordResetModel->deleteByToken($token);
                
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Reset token has expired. Please request a new one.'
                ]);
                return;
            }

            // Update user password (User model will hash it)
            if (!$this->userModel->updatePassword($resetRecord['user_id'], $password)) {
                throw new \Exception('Failed to update password');
            }

            // Delete used token
            $this->passwordResetModel->deleteByToken($token);

            echo json_encode([
                'status' => 'success',
                'message' => 'Password has been reset successfully. You can now login with your new password.'
            ]);

        } catch (\Exception $e) {
            error_log("Reset password error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error. Please try again later.'
            ]);
        }
    }

    public function validateToken()
    {
        try {
            // Get token from query parameters
            $token = $_GET['token'] ?? '';
            
            if (empty($token)) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Token is required'
                ]);
                return;
            }

            // Find reset token
            $resetRecord = $this->passwordResetModel->findByToken($token);
            if (!$resetRecord) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid reset token'
                ]);
                return;
            }

            // Check if token is expired
            if (strtotime($resetRecord['expires_at']) < time()) {
                // Delete expired token
                $this->passwordResetModel->deleteByToken($token);
                
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Reset token has expired'
                ]);
                return;
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Token is valid',
                'data' => [
                    'user_id' => $resetRecord['user_id'],
                    'expires_at' => $resetRecord['expires_at']
                ]
            ]);

        } catch (\Exception $e) {
            error_log("Validate token error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Internal server error'
            ]);
        }
    }
}

