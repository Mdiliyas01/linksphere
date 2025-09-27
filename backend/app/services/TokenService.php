<?php



class TokenService
{
    /**
     * Generate a secure random token for password reset
     * 
     * @return string
     */
    public function generateToken(): string
    {
        // Generate a cryptographically secure random token
        $bytes = random_bytes(32);
        return bin2hex($bytes);
    }

    /**
     * Generate a UUID v4 token (alternative method)
     * 
     * @return string
     */
    public function generateUUID(): string
    {
        if (function_exists('random_bytes')) {
            $data = random_bytes(16);
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            $data = openssl_random_pseudo_bytes(16);
        } else {
            throw new \Exception('Cannot generate secure random bytes');
        }

        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);    // Set version to 0100
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);    // Set bits 6-7 to 10

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Generate a simple random string (less secure, but fallback)
     * 
     * @param int $length
     * @return string
     */
    public function generateRandomString(int $length = 32): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        
        return $randomString;
    }

    /**
     * Validate token format (basic validation)
     * 
     * @param string $token
     * @return bool
     */
    public function validateToken(string $token): bool
    {
        // Basic validation - token should be at least 32 characters
        return strlen($token) >= 32 && ctype_xdigit($token);
    }
}

