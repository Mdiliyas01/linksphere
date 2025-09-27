<?php






class PartnershipController
{
    private $partnershipModel;
    private $jwtMiddleware;

    public function __construct()
    {
        $this->partnershipModel = new Partnership();
        $this->jwtMiddleware = new JWTMiddleware();
    }

    /**
     * Get all partnerships for a user
     */
    public function getPartnerships()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $partnerships = $this->partnershipModel->getByUserId($user_id);
            
            echo json_encode([
                'status' => 'success',
                'data' => $partnerships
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
     * Add a new partnership
     */
    public function addPartnership()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $user_id = $decoded['data']['id'];

            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input || !isset($input['partner_name'])) {
                http_response_code(400);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Partner name is required'
                ]);
                return;
            }

            $partnershipData = [
                'user_id' => $user_id,
                'partner_name' => $input['partner_name'],
                'partner_logo' => $input['partner_logo'] ?? '',
                'description' => $input['description'] ?? '',
                'website' => $input['website'] ?? '',
                'start_date' => $input['start_date'] ?? null,
                'end_date' => $input['end_date'] ?? null,
                'is_active' => $input['is_active'] ?? true
            ];

            $result = $this->partnershipModel->create($partnershipData);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Partnership added successfully',
                    'data' => $partnershipData
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to add partnership'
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
     * Update an existing partnership
     */
    public function updatePartnership()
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
                    'message' => 'Partnership ID is required'
                ]);
                return;
            }

            $partnershipId = $input['id'];
            
            // Verify the partnership belongs to the user
            $existingPartnership = $this->partnershipModel->findById($partnershipId);
            if (!$existingPartnership || $existingPartnership['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Access denied'
                ]);
                return;
            }

            $updateData = [];
            if (isset($input['partner_name'])) $updateData['partner_name'] = $input['partner_name'];
            if (isset($input['partner_logo'])) $updateData['partner_logo'] = $input['partner_logo'];
            if (isset($input['description'])) $updateData['description'] = $input['description'];
            if (isset($input['website'])) $updateData['website'] = $input['website'];
            if (isset($input['start_date'])) $updateData['start_date'] = $input['start_date'];
            if (isset($input['end_date'])) $updateData['end_date'] = $input['end_date'];
            if (isset($input['is_active'])) $updateData['is_active'] = $input['is_active'];

            $result = $this->partnershipModel->update($partnershipId, $updateData);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Partnership updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update partnership'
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
     * Delete a partnership
     */
    public function deletePartnership()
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
                    'message' => 'Partnership ID is required'
                ]);
                return;
            }

            $partnershipId = $input['id'];
            
            // Verify the partnership belongs to the user
            $existingPartnership = $this->partnershipModel->findById($partnershipId);
            if (!$existingPartnership || $existingPartnership['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Access denied'
                ]);
                return;
            }

            $result = $this->partnershipModel->delete($partnershipId);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Partnership deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to delete partnership'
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
     * Toggle partnership active status
     */
    public function togglePartnershipStatus()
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
                    'message' => 'Partnership ID is required'
                ]);
                return;
            }

            $partnershipId = $input['id'];
            
            // Verify the partnership belongs to the user
            $existingPartnership = $this->partnershipModel->findById($partnershipId);
            if (!$existingPartnership || $existingPartnership['user_id'] != $user_id) {
                http_response_code(403);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Access denied'
                ]);
                return;
            }

            $newStatus = !$existingPartnership['is_active'];
            $result = $this->partnershipModel->update($partnershipId, ['is_active' => $newStatus]);
            
            if ($result) {
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Partnership status updated successfully',
                    'data' => ['is_active' => $newStatus]
                ]);
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update partnership status'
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
?>
