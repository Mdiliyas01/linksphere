<?php

class JWTMiddleware
{
    private $secret;

    public function __construct()
    {
        $this->secret = $_ENV['JWT_SECRET'] ?? 'default_secret';
    }

    public function authenticate()
    {
        $headers = $this->getAllHeaders();
        $token = null;

        // Check Authorization header first (case insensitive)
        if (isset($headers['Authorization'])) {
            $token = str_replace('Bearer ', '', $headers['Authorization']);
        } elseif (isset($headers['authorization'])) {
            $token = str_replace('Bearer ', '', $headers['authorization']);
        }
        
        // Check for token in form data
        if (!$token && isset($_POST['authorization'])) {
            $token = str_replace('Bearer ', '', $_POST['authorization']);
        }
        
        // Check for token in GET parameters
        if (!$token && isset($_GET['authorization'])) {
            $token = str_replace('Bearer ', '', $_GET['authorization']);
        }

        if (!$token) {
            http_response_code(401);
            echo json_encode(['error' => 'Access token required']);
            exit();
        }

        try {
            $jwt = new SimpleJWT($this->secret);
            $decoded = $jwt->decode($token);
            return $decoded;
        } catch (Exception $e) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid token']);
            exit();
        }
    }

    /**
     * Get all headers with fallback for environments where getallheaders() is not available
     */
    private function getAllHeaders()
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }
        
        // Fallback for environments where getallheaders() is not available
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) == 'HTTP_') {
                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
            }
        }
        return $headers;
    }

    public function generateToken($payload)
    {
        $issuedAt = time();
        $expire = $issuedAt + ($_ENV['JWT_EXPIRY'] ?? 3600);

        $token = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'data' => $payload
        ];

        $jwt = new SimpleJWT($this->secret);
        return $jwt->encode($token);
    }

    public function requireRole($requiredRole)
    {
        $user = $this->authenticate();
        
        if (!isset($user['data']['role']) || $user['data']['role'] !== $requiredRole) {
            http_response_code(403);
            echo json_encode(['error' => 'Insufficient permissions']);
            exit();
        }

        return $user;
    }
}
