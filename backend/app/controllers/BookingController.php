<?php









class BookingController
{
    private $bookingModel;
    private $availabilityModel;
    private $emailService;
    private $jwtMiddleware;

    public function __construct()
    {
        $this->bookingModel = new Booking();
        $this->availabilityModel = new UserAvailability();
        $this->emailService = new EmailService();
        $this->jwtMiddleware = new JWTMiddleware();
    }

    public function index()
    {
        try {
            // Authenticate user and get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get status filter from query parameters
            $status = $_GET['status'] ?? null;
            
            // Get bookings
            $bookings = $this->bookingModel->getBookingsByUserId($userId, $status);
            
            // Get booking statistics
            $stats = $this->bookingModel->getBookingStats($userId);
            
            // Get recent bookings for dashboard
            $recentBookings = $this->bookingModel->getRecentBookings($userId, 5);
            
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'bookings' => $bookings,
                    'stats' => $stats,
                    'recent_bookings' => $recentBookings
                ]
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }
    
    public function show($id)
    {
        try {
            // Handle both direct ID parameter and array format
            if (is_array($id)) {
                $id = $id['id'] ?? null;
            }
            
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Booking ID is required']);
                return;
            }

            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get booking
            $booking = $this->bookingModel->getBookingById($id);
            
            if (!$booking) {
                http_response_code(404);
                echo json_encode(['error' => 'Booking not found']);
                return;
            }

            // Verify ownership
            if ($booking['user_id'] != $userId) {
                http_response_code(403);
                echo json_encode(['error' => 'Access denied']);
                return;
            }

            echo json_encode([
                'status' => 'success',
                'data' => $booking
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }
    
    public function create()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data']);
                return;
            }

            // Validate required fields
            $requiredFields = ['client_name', 'client_email', 'meeting_type', 'scheduled_date', 'scheduled_time'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || empty($data[$field])) {
                    http_response_code(400);
                    echo json_encode(['error' => "Field '{$field}' is required"]);
                    return;
                }
            }

            // Set default values
            $bookingData = [
                'user_id' => $userId,
                'client_name' => $data['client_name'],
                'client_email' => $data['client_email'],
                'client_phone' => $data['client_phone'] ?? '',
                'meeting_type' => $data['meeting_type'],
                'scheduled_date' => $data['scheduled_date'],
                'scheduled_time' => $data['scheduled_time'],
                'duration' => $data['duration'] ?? 30,
                'timezone' => $data['timezone'] ?? 'UTC',
                'status' => 'pending',
                'calendly_event_id' => $data['calendly_event_id'] ?? null,
                'notes' => $data['notes'] ?? ''
            ];

            // Create booking
            $bookingId = $this->bookingModel->create($bookingData);
            
            if ($bookingId) {
                // Get the created booking for email
                $createdBooking = $this->bookingModel->getBookingById($bookingId);
                
                // Send confirmation email to client if email is provided
                if (!empty($createdBooking['client_email']) && filter_var($createdBooking['client_email'], FILTER_VALIDATE_EMAIL)) {
                    $emailSent = $this->emailService->sendBookingConfirmation($createdBooking, $createdBooking['client_email'], $createdBooking['client_name']);
                    if ($emailSent) {
                        error_log("Booking confirmation email sent successfully to: {$createdBooking['client_email']}");
                    } else {
                        error_log("Failed to send booking confirmation email to: {$createdBooking['client_email']}");
                    }
                } else {
                    error_log("No valid client email provided for booking confirmation. Email: " . ($createdBooking['client_email'] ?? 'empty'));
                }
                
                // Get user information for owner notification
                $userModel = new User();
                $user = $userModel->findById($userId);
                $ownerEmail = $user['email'] ?? 'owner@example.com';
                $ownerName = $user['full_name'] ?? 'Profile Owner';
                
                // Send notification to profile owner
                $this->emailService->sendBookingNotificationToOwner($createdBooking, $ownerEmail, $ownerName);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Booking created successfully',
                    'data' => [
                        'booking_id' => $bookingId,
                        'booking' => $createdBooking
                    ]
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to create booking']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }
    
    public function update($id)
    {
        try {
            // Handle both direct ID parameter and array format
            if (is_array($id)) {
                $id = $id['id'] ?? null;
            }
            
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Booking ID is required']);
                return;
            }

            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get existing booking
            $existingBooking = $this->bookingModel->getBookingById($id);
            if (!$existingBooking || $existingBooking['user_id'] != $userId) {
                http_response_code(404);
                echo json_encode(['error' => 'Booking not found']);
                return;
            }

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid data']);
                return;
            }

            // Update booking
            $updateData = array_merge($existingBooking, $data);
            $result = $this->bookingModel->updateBooking($id, $updateData);
            
            if ($result) {
                // Get updated booking
                $updatedBooking = $this->bookingModel->getBookingById($id);
                
                // Check if status changed to confirmed and send confirmation email
                if (isset($data['status']) && $data['status'] === 'confirmed' && $existingBooking['status'] !== 'confirmed') {
                    $this->emailService->sendBookingConfirmation($updatedBooking, $updatedBooking['client_email'], $updatedBooking['client_name']);
                } else {
                    // Send general update notification for other changes
                    $this->emailService->sendBookingUpdate($updatedBooking, $updatedBooking['client_email'], $updatedBooking['client_name'], 'updated');
                }
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Booking updated successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update booking']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }
    
    public function delete($id)
    {
        try {
            // Handle both direct ID parameter and array format
            if (is_array($id)) {
                $id = $id['id'] ?? null;
            }
            
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Booking ID is required']);
                return;
            }

            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Verify ownership
            $existingBooking = $this->bookingModel->getBookingById($id);
            if (!$existingBooking || $existingBooking['user_id'] != $userId) {
                http_response_code(404);
                echo json_encode(['error' => 'Booking not found']);
                return;
            }

            // Delete booking
            $result = $this->bookingModel->deleteBooking($id);
            
            if ($result) {
                // Send cancellation notification
                $this->emailService->sendBookingCancellation($existingBooking, $existingBooking['client_email'], $existingBooking['client_name']);
                
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Booking deleted successfully'
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to delete booking']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function availability()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get availability
            $availability = $this->availabilityModel->getWeeklySchedule($userId);
            
            echo json_encode([
                'status' => 'success',
                'data' => $availability
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateAvailability()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['schedule'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Schedule data is required']);
                return;
            }

            // Update availability for each day
            foreach ($data['schedule'] as $schedule) {
                if (isset($schedule['day_of_week'])) {
                    $this->availabilityModel->updateAvailability($userId, $schedule['day_of_week'], $schedule);
                }
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Availability updated successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function availableSlots()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get date from query parameters
            $date = $_GET['date'] ?? date('Y-m-d');
            
            // Get available slots
            $slots = $this->bookingModel->getAvailableSlots($userId, $date);
            
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'date' => $date,
                    'slots' => $slots
                ]
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function upcomingBookings()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get limit from query parameters
            $limit = $_GET['limit'] ?? 10;
            
            // Get upcoming bookings
            $bookings = $this->bookingModel->getUpcomingBookings($userId, $limit);
            
            echo json_encode([
                'status' => 'success',
                'data' => $bookings
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function searchBookings()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get search term from query parameters
            $searchTerm = $_GET['q'] ?? '';
            
            if (empty($searchTerm)) {
                http_response_code(400);
                echo json_encode(['error' => 'Search term is required']);
                return;
            }
            
            // Search bookings
            $bookings = $this->bookingModel->searchBookings($userId, $searchTerm);
            
            echo json_encode([
                'status' => 'success',
                'data' => $bookings
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function calendlyWebhook()
    {
        try {
            // Get POST data from Calendly
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid webhook data']);
                return;
            }

            // Handle Calendly webhook events
            $eventType = $data['event'] ?? '';
            
            switch ($eventType) {
                case 'invitee.created':
                    $this->handleCalendlyBooking($data);
                    break;
                case 'invitee.canceled':
                    $this->handleCalendlyCancellation($data);
                    break;
                case 'invitee.updated':
                    $this->handleCalendlyUpdate($data);
                    break;
                default:
                    // Log unknown event type
                    error_log("Unknown Calendly event type: " . $eventType);
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Webhook processed successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    private function handleCalendlyBooking($data)
    {
        // Extract booking information from Calendly webhook
        $invitee = $data['payload']['invitee'] ?? [];
        $event = $data['payload']['event'] ?? [];
        
        // Create or update booking in our system
        $bookingData = [
            'calendly_event_id' => $event['uuid'] ?? '',
            'client_name' => $invitee['name'] ?? '',
            'client_email' => $invitee['email'] ?? '',
            'scheduled_date' => $invitee['start_time'] ?? '',
            'status' => 'confirmed',
            'notes' => $invitee['questions_and_answers'] ?? ''
        ];
        
        // You would need to determine the user_id from the Calendly event
        // This might require additional logic based on your Calendly setup
        error_log("Calendly booking received: " . json_encode($bookingData));
    }

    private function handleCalendlyCancellation($data)
    {
        // Handle booking cancellation
        $event = $data['payload']['event'] ?? [];
        $calendlyEventId = $event['uuid'] ?? '';
        
        // Update booking status to cancelled
        // You would need to find the booking by calendly_event_id
        error_log("Calendly cancellation received for event: " . $calendlyEventId);
    }

    private function handleCalendlyUpdate($data)
    {
        // Handle booking updates
        $this->handleCalendlyBooking($data);
    }
}
?>
