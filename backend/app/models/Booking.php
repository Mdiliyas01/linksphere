<?php






class Booking
{
    private $conn;
    private $table = 'bookings';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function create($data)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (user_id, client_name, client_email, client_phone, meeting_type, 
                   scheduled_date, scheduled_time, duration, timezone, status, 
                   calendly_event_id, notes, created_at) 
                  VALUES (:user_id, :client_name, :client_email, :client_phone, :meeting_type, 
                          :scheduled_date, :scheduled_time, :duration, :timezone, :status, 
                          :calendly_event_id, :notes, NOW())";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':user_id', $data['user_id']);
        $stmt->bindParam(':client_name', $data['client_name']);
        $stmt->bindParam(':client_email', $data['client_email']);
        $stmt->bindParam(':client_phone', $data['client_phone']);
        $stmt->bindParam(':meeting_type', $data['meeting_type']);
        $stmt->bindParam(':scheduled_date', $data['scheduled_date']);
        $stmt->bindParam(':scheduled_time', $data['scheduled_time']);
        $stmt->bindParam(':duration', $data['duration']);
        $stmt->bindParam(':timezone', $data['timezone']);
        $stmt->bindParam(':status', $data['status']);
        $stmt->bindParam(':calendly_event_id', $data['calendly_event_id']);
        $stmt->bindParam(':notes', $data['notes']);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function getBookingsByUserId($userId, $status = null)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = :user_id";
        
        if ($status) {
            $query .= " AND status = :status";
        }
        
        $query .= " ORDER BY scheduled_date DESC, scheduled_time DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBookingById($id)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateBooking($id, $data)
    {
        $query = "UPDATE " . $this->table . " SET 
                  client_name = :client_name,
                  client_email = :client_email,
                  client_phone = :client_phone,
                  meeting_type = :meeting_type,
                  scheduled_date = :scheduled_date,
                  scheduled_time = :scheduled_time,
                  duration = :duration,
                  timezone = :timezone,
                  status = :status,
                  calendly_event_id = :calendly_event_id,
                  notes = :notes,
                  updated_at = NOW()
                  WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':client_name', $data['client_name']);
        $stmt->bindParam(':client_email', $data['client_email']);
        $stmt->bindParam(':client_phone', $data['client_phone']);
        $stmt->bindParam(':meeting_type', $data['meeting_type']);
        $stmt->bindParam(':scheduled_date', $data['scheduled_date']);
        $stmt->bindParam(':scheduled_time', $data['scheduled_time']);
        $stmt->bindParam(':duration', $data['duration']);
        $stmt->bindParam(':timezone', $data['timezone']);
        $stmt->bindParam(':status', $data['status']);
        $stmt->bindParam(':calendly_event_id', $data['calendly_event_id']);
        $stmt->bindParam(':notes', $data['notes']);

        return $stmt->execute();
    }

    public function updateStatus($id, $status)
    {
        $query = "UPDATE " . $this->table . " SET status = :status, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':status', $status);
        
        return $stmt->execute();
    }

    public function deleteBooking($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }

    public function getAvailableSlots($userId, $date)
    {
        // Get user's availability settings
        $availabilityQuery = "SELECT * FROM user_availability WHERE user_id = :user_id AND day_of_week = :day_of_week";
        $stmt = $this->conn->prepare($availabilityQuery);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':day_of_week', date('N', strtotime($date)));
        $stmt->execute();
        $availability = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$availability || !$availability['is_available']) {
            return [];
        }

        // Get existing bookings for the date
        $bookingsQuery = "SELECT scheduled_time, duration FROM " . $this->table . " 
                         WHERE user_id = :user_id AND scheduled_date = :date AND status != 'cancelled'";
        $stmt = $this->conn->prepare($bookingsQuery);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':date', $date);
        $stmt->execute();
        $existingBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Generate available time slots
        $slots = [];
        $startTime = strtotime($availability['start_time']);
        $endTime = strtotime($availability['end_time']);
        $slotDuration = $availability['slot_duration'] * 60; // Convert to seconds

        for ($time = $startTime; $time <= $endTime - $slotDuration; $time += $slotDuration) {
            $slotTime = date('H:i:s', $time);
            $isAvailable = true;

            // Check if slot conflicts with existing bookings
            foreach ($existingBookings as $booking) {
                $bookingStart = strtotime($booking['scheduled_time']);
                $bookingEnd = $bookingStart + ($booking['duration'] * 60);
                
                if ($time < $bookingEnd && ($time + $slotDuration) > $bookingStart) {
                    $isAvailable = false;
                    break;
                }
            }

            if ($isAvailable) {
                $slots[] = [
                    'time' => $slotTime,
                    'formatted_time' => date('g:i A', $time),
                    'timestamp' => $time
                ];
            }
        }

        return $slots;
    }

    public function getUpcomingBookings($userId, $limit = 10)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND scheduled_date >= CURDATE() 
                  AND status IN ('confirmed', 'pending')
                  ORDER BY scheduled_date ASC, scheduled_time ASC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBookingStats($userId)
    {
        $query = "SELECT 
                    COUNT(*) as total_bookings,
                    COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_bookings,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_bookings,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_bookings,
                    COUNT(CASE WHEN scheduled_date >= CURDATE() THEN 1 END) as upcoming_bookings
                  FROM " . $this->table . " 
                  WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function searchBookings($userId, $searchTerm)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  AND (client_name LIKE :search OR client_email LIKE :search OR meeting_type LIKE :search)
                  ORDER BY scheduled_date DESC, scheduled_time DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':search', '%' . $searchTerm . '%');
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentBookings($userId, $limit = 5)
    {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC 
                  LIMIT :limit";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
