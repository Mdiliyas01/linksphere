<?php






class SocialLinkController
{
    private $socialLinkModel;
    private $jwtMiddleware;

    public function __construct()
    {
        $this->socialLinkModel = new SocialLink();
        $this->jwtMiddleware = new JWTMiddleware();
    }

    /**
     * Get all social links for a user
     */
    public function getSocialLinks()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $socialLinks = $this->socialLinkModel->getByUserId($user_id);
            
            echo json_encode([
                'status' => 'success',
                'data' => $socialLinks
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Add a new social link
     */
    public function addSocialLink()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['platform']) || !isset($input['url'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Platform and URL are required'
                ]);
                return;
            }

            $linkData = [
                'user_id' => $user_id,
                'platform' => $input['platform'],
                'url' => $input['url'],
                'title' => $input['title'] ?? '',
                'icon' => $input['icon'] ?? '',
                'color' => $input['color'] ?? '',
                'is_custom' => $input['is_custom'] ?? false,
                'sort_order' => $input['sort_order'] ?? 0
            ];

            $result = $this->socialLinkModel->create($linkData);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link added successfully',
                    'data' => $linkData
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to add social link'
                ]);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update an existing social link
     */
    public function updateSocialLink()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Link ID is required'
                ]);
                return;
            }

            $linkId = $input['id'];
            
            // Verify the link belongs to the user
            $existingLink = $this->socialLinkModel->findById($linkId);
            if (!$existingLink || $existingLink['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Access denied'
                ]);
                return;
            }

            $updateData = [];
            if (isset($input['platform'])) $updateData['platform'] = $input['platform'];
            if (isset($input['url'])) $updateData['url'] = $input['url'];
            if (isset($input['title'])) $updateData['title'] = $input['title'];
            if (isset($input['icon'])) $updateData['icon'] = $input['icon'];
            if (isset($input['color'])) $updateData['color'] = $input['color'];
            if (isset($input['sort_order'])) $updateData['sort_order'] = $input['sort_order'];

            $result = $this->socialLinkModel->update($linkId, $updateData);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update social link'
                ]);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete a social link
     */
    public function deleteSocialLink()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['id'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Link ID is required'
                ]);
                return;
            }

            $linkId = $input['id'];
            
            // Verify the link belongs to the user
            $existingLink = $this->socialLinkModel->findById($linkId);
            if (!$existingLink || $existingLink['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Access denied'
                ]);
                return;
            }

            $result = $this->socialLinkModel->delete($linkId);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to delete social link'
                ]);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Reorder social links
     */
    public function reorderSocialLinks()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['links'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Links array is required'
                ]);
                return;
            }

            $result = $this->socialLinkModel->reorderLinks($user_id, $input['links']);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social links reordered successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to reorder social links'
                ]);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get social link by platform
     */
    public function getSocialLinkByPlatform($platform)
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $socialLink = $this->socialLinkModel->getByUserIdAndPlatform($user_id, $platform);
            
            if ($socialLink) {
                echo json_encode([
                    'status' => 'success',
                    'data' => $socialLink
                ]);
            } else {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Social link not found for platform: ' . $platform
                ]);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update social link by platform
     */
    public function updateSocialLinkByPlatform($platform)
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['url'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'URL is required'
                ]);
                return;
            }

            // Get existing link by platform
            $existingLink = $this->socialLinkModel->getByUserIdAndPlatform($user_id, $platform);
            if (!$existingLink) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Social link not found for platform: ' . $platform
                ]);
                return;
            }

            $updateData = [];
            if (isset($input['url'])) $updateData['url'] = $input['url'];
            if (isset($input['title'])) $updateData['title'] = $input['title'];
            if (isset($input['icon'])) $updateData['icon'] = $input['icon'];
            if (isset($input['color'])) $updateData['color'] = $input['color'];
            if (isset($input['sort_order'])) $updateData['sort_order'] = $input['sort_order'];

            $result = $this->socialLinkModel->update($existingLink['id'], $updateData);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link updated successfully for platform: ' . $platform
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update social link'
                ]);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete social link by platform
     */
    public function deleteSocialLinkByPlatform($platform)
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            // Get existing link by platform
            $existingLink = $this->socialLinkModel->getByUserIdAndPlatform($user_id, $platform);
            if (!$existingLink) {
                http_response_code(404);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Social link not found for platform: ' . $platform
                ]);
                return;
            }

            $result = $this->socialLinkModel->delete($existingLink['id']);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Social link deleted successfully for platform: ' . $platform
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to delete social link'
                ]);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Server error: ' . $e->getMessage()
            ]);
        }
    }
}
