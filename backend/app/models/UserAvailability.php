<?php






class UserAvailability
{
    private $conn;
    private $table = 'user_availability';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAvailabilityByUserId($userId)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = :user_id ORDER BY day_of_week ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateAvailability($userId, $dayOfWeek, $data)
    {
        // Check if availability exists for this day
        $checkQuery = "SELECT id FROM " . $this->table . " WHERE user_id = :user_id AND day_of_week = :day_of_week";
        $stmt = $this->conn->prepare($checkQuery);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':day_of_week', $dayOfWeek);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            // Update existing
            $query = "UPDATE " . $this->table . " SET 
                      is_available = :is_available,
                      start_time = :start_time,
                      end_time = :end_time,
                      slot_duration = :slot_duration,
                      updated_at = NOW()
                      WHERE user_id = :user_id AND day_of_week = :day_of_week";
        } else {
            // Insert new
            $dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $dayName = $dayNames[$dayOfWeek] ?? 'Unknown';
            
            $query = "INSERT INTO " . $this->table . " 
                      (user_id, day_of_week, day_name, is_available, start_time, end_time, slot_duration, created_at) 
                      VALUES (:user_id, :day_of_week, :day_name, :is_available, :start_time, :end_time, :slot_duration, NOW())";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->bindParam(':day_of_week', $dayOfWeek);
        $stmt->bindParam(':is_available', $data['is_available'], PDO::PARAM_BOOL);
        $stmt->bindParam(':start_time', $data['start_time']);
        $stmt->bindParam(':end_time', $data['end_time']);
        $stmt->bindParam(':slot_duration', $data['slot_duration']);
        
        if (strpos($query, ':day_name') !== false) {
            $stmt->bindParam(':day_name', $dayName);
        }
        
        return $stmt->execute();
    }

    public function setDefaultAvailability($userId)
    {
        $defaultSchedule = [
            1 => ['day' => 'Monday', 'start' => '09:00:00', 'end' => '17:00:00', 'duration' => 30],
            2 => ['day' => 'Tuesday', 'start' => '09:00:00', 'end' => '17:00:00', 'duration' => 30],
            3 => ['day' => 'Wednesday', 'start' => '09:00:00', 'end' => '17:00:00', 'duration' => 30],
            4 => ['day' => 'Thursday', 'start' => '09:00:00', 'end' => '17:00:00', 'duration' => 30],
            5 => ['day' => 'Friday', 'start' => '09:00:00', 'end' => '17:00:00', 'duration' => 30],
            6 => ['day' => 'Saturday', 'start' => '10:00:00', 'end' => '14:00:00', 'duration' => 30],
            7 => ['day' => 'Sunday', 'start' => '00:00:00', 'end' => '00:00:00', 'duration' => 30]
        ];

        foreach ($defaultSchedule as $dayOfWeek => $schedule) {
            $isAvailable = ($dayOfWeek != 7); // Sunday is unavailable by default
            
            $this->updateAvailability($userId, $dayOfWeek, [
                'is_available' => $isAvailable,
                'start_time' => $schedule['start'],
                'end_time' => $schedule['end'],
                'slot_duration' => $schedule['duration']
            ]);
        }
        
        return true;
    }

    public function getAvailableDays($userId)
    {
        $query = "SELECT day_of_week, day_name FROM " . $this->table . " 
                  WHERE user_id = :user_id AND is_available = 1 
                  ORDER BY day_of_week ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getNextAvailableSlot($userId, $startDate = null)
    {
        if (!$startDate) {
            $startDate = date('Y-m-d');
        }
        
        $currentDate = $startDate;
        $maxDays = 30; // Look ahead up to 30 days
        
        for ($i = 0; $i < $maxDays; $i++) {
            $checkDate = date('Y-m-d', strtotime($currentDate . ' +' . $i . ' days'));
            $dayOfWeek = date('N', strtotime($checkDate)); // PHP's date('N') returns 1=Monday, 7=Sunday
            
            $query = "SELECT * FROM " . $this->table . " 
                      WHERE user_id = :user_id AND day_of_week = :day_of_week AND is_available = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':day_of_week', $dayOfWeek);
            $stmt->execute();
            
            $availability = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($availability) {
                return [
                    'date' => $checkDate,
                    'day_name' => date('l', strtotime($checkDate)),
                    'start_time' => $availability['start_time'],
                    'end_time' => $availability['end_time'],
                    'slot_duration' => $availability['slot_duration']
                ];
            }
        }
        
        return null;
    }

    public function getWeeklySchedule($userId)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE user_id = :user_id ORDER BY day_of_week ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        
        $schedule = [];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        
        // Initialize with default values
        foreach ($days as $index => $day) {
            $dayOfWeek = $index + 1;
            $schedule[] = [
                'day_of_week' => $dayOfWeek,
                'day_name' => $day,
                'is_available' => false,
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'slot_duration' => 30
            ];
        }
        
        // Update with actual data from database
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($results as $row) {
            $dayIndex = $row['day_of_week'] - 1; // Convert to 0-based index
            if (isset($schedule[$dayIndex])) {
                $schedule[$dayIndex] = [
                    'day_of_week' => $row['day_of_week'],
                    'day_name' => $row['day_name'],
                    'is_available' => (bool)$row['is_available'],
                    'start_time' => $row['start_time'],
                    'end_time' => $row['end_time'],
                    'slot_duration' => $row['slot_duration']
                ];
            }
        }
        
        return $schedule;
    }
}
?>
