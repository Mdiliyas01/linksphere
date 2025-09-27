<?php















class AnalyticsController
{
    private $profileViewModel;
    private $linkClickModel;
    private $analyticsSummaryModel;
    private $jwtMiddleware;
    private $emailService;

    public function __construct()
    {
        $this->profileViewModel = new ProfileView();
        $this->linkClickModel = new LinkClick();
        $this->analyticsSummaryModel = new AnalyticsSummary();
        $this->jwtMiddleware = new JWTMiddleware();
        $this->emailService = new EmailService();
    }

    public function overview()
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

            // Get time range from query parameters
            $timeRange = $_GET['timeRange'] ?? '7d';

            // Get profile views data
            $profileViews = $this->profileViewModel->getTotalViews($userId, $timeRange);
            $viewsByDate = $this->profileViewModel->getViewsByUserId($userId, $timeRange);
            $topCountries = $this->profileViewModel->getTopCountries($userId, $timeRange, 5);
            $topCities = $this->profileViewModel->getTopCities($userId, $timeRange, 5);

            // Get link clicks data
            $linkClicks = $this->linkClickModel->getTotalClicks($userId, $timeRange);
            $clicksByDate = $this->linkClickModel->getClicksByUserId($userId, $timeRange);
            $topPlatforms = $this->linkClickModel->getTopPlatforms($userId, $timeRange, 5);

            // Calculate conversion rate
            $conversionRate = 0;
            if ($profileViews['total_views'] > 0) {
                $conversionRate = round(($linkClicks['total_clicks'] / $profileViews['total_views']) * 100, 1);
            }

            // Prepare chart data
            $chartData = $this->prepareChartData($viewsByDate, $clicksByDate, $timeRange);

            echo json_encode([
                'status' => 'success',
                'data' => [
                    'overview' => [
                        'profile_views' => $profileViews['total_views'],
                        'link_clicks' => $linkClicks['total_clicks'],
                        'unique_visitors' => $profileViews['unique_visitors'],
                        'conversion_rate' => $conversionRate . '%'
                    ],
                    'charts' => $chartData,
                    'top_countries' => $topCountries,
                    'top_cities' => $topCities,
                    'top_platforms' => $topPlatforms,
                    'time_range' => $timeRange
                ]
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function links()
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

            $timeRange = $_GET['timeRange'] ?? '7d';

            // Get detailed link analytics
            $clicksByPlatform = $this->linkClickModel->getClicksByPlatform($userId, $timeRange);
            $clicksByDate = $this->linkClickModel->getClicksByUserId($userId, $timeRange);

            echo json_encode([
                'status' => 'success',
                'data' => [
                    'clicks_by_platform' => $clicksByPlatform,
                    'clicks_by_date' => $clicksByDate,
                    'time_range' => $timeRange
                ]
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function visitors()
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

            $timeRange = $_GET['timeRange'] ?? '7d';

            // Get visitor analytics
            $topCountries = $this->profileViewModel->getTopCountries($userId, $timeRange, 10);
            $topCities = $this->profileViewModel->getTopCities($userId, $timeRange, 10);
            $viewsByDate = $this->profileViewModel->getViewsByUserId($userId, $timeRange);

            echo json_encode([
                'status' => 'success',
                'data' => [
                    'top_countries' => $topCountries,
                    'top_cities' => $topCities,
                    'views_by_date' => $viewsByDate,
                    'time_range' => $timeRange
                ]
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function export()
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
            
            if (!$data || !isset($data['format']) || !isset($data['timeRange'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Format and time range are required']);
                return;
            }

            $format = $data['format']; // 'csv' or 'pdf'
            $timeRange = $data['timeRange'];

            // Get analytics data
            $profileViews = $this->profileViewModel->getViewsByUserId($userId, $timeRange);
            $linkClicks = $this->linkClickModel->getClicksByUserId($userId, $timeRange);
            $topCountries = $this->profileViewModel->getTopCountries($userId, $timeRange);
            $topPlatforms = $this->linkClickModel->getTopPlatforms($userId, $timeRange);

            if ($format === 'csv') {
                $this->exportToCSV($userId, $profileViews, $linkClicks, $timeRange);
            } elseif ($format === 'excel') {
                $this->exportToExcel($profileViews, $linkClicks, $topCountries, $topPlatforms, $timeRange);
            } elseif ($format === 'pdf') {
                $this->exportToPDF($profileViews, $linkClicks, $topCountries, $topPlatforms, $timeRange);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid format. Use csv, excel, or pdf']);
            }

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function emailReport()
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
            
            if (!$data || !isset($data['timeRange']) || !isset($data['format'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Time range and format are required']);
                return;
            }

            $timeRange = $data['timeRange'];
            $format = $data['format']; // 'csv' or 'pdf'

            // Get user email from the database
            $userEmail = $this->getUserEmail($userId);
            if (!$userEmail) {
                http_response_code(400);
                echo json_encode(['error' => 'User email not found']);
                return;
            }

            // Generate the report
            $reportData = $this->generateReportData($userId, $timeRange);
            
            if ($format === 'csv') {
                $csvContent = $this->generateCSVContent($userId, $reportData, $timeRange);
                $this->sendCSVEmail($userId, $userEmail, $csvContent, $timeRange);
            } elseif ($format === 'pdf') {
                $this->sendPDFEmail($userId, $userEmail, $reportData, $timeRange);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid format. Use csv or pdf']);
                return;
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Analytics report has been sent to your email address: ' . $userEmail
            ]);

        } catch (\Exception $e) {
            error_log("Email report error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    private function prepareChartData($viewsByDate, $clicksByDate, $timeRange)
    {
        // Create date range for the selected time period
        $dates = [];
        $endDate = date('Y-m-d');
        
        switch ($timeRange) {
            case '7d':
                $startDate = date('Y-m-d', strtotime('-6 days'));
                break;
            case '30d':
                $startDate = date('Y-m-d', strtotime('-29 days'));
                break;
            case '90d':
                $startDate = date('Y-m-d', strtotime('-89 days'));
                break;
            case '1y':
                $startDate = date('Y-m-d', strtotime('-364 days'));
                break;
            default:
                $startDate = date('Y-m-d', strtotime('-6 days'));
        }

        $current = strtotime($startDate);
        $end = strtotime($endDate);

        while ($current <= $end) {
            $dates[] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }

        // Prepare chart data
        $chartData = [];
        foreach ($dates as $date) {
            $views = 0;
            $clicks = 0;

            // Find views for this date
            foreach ($viewsByDate as $view) {
                if ($view['date'] === $date) {
                    $views = $view['views'];
                    break;
                }
            }

            // Find clicks for this date
            foreach ($clicksByDate as $click) {
                if ($click['date'] === $date) {
                    $clicks = $click['clicks'];
                    break;
                }
            }

            $chartData[] = [
                'date' => $date,
                'views' => $views,
                'clicks' => $clicks
            ];
        }

        return $chartData;
    }

    private function exportToCSV($userId, $profileViews, $linkClicks, $timeRange)
    {
        $filename = 'analytics_report_' . $timeRange . '_' . date('Y-m-d') . '.csv';
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // Write CSV header
        fputcsv($output, [
            'User ID',
            'Date',
            'Total Views',
            'Link Clicks',
            'Conversion Rate',
            'Unique Visitors'
        ]);
        
        // Get daily summary data
        $dailySummary = $this->getDailySummaryData($userId, $timeRange);
        
        // Write data rows
        foreach ($dailySummary as $day) {
            $conversionRate = $day['total_views'] > 0 ? round(($day['total_clicks'] / $day['total_views']) * 100, 2) : 0;
            fputcsv($output, [
                $userId,
                $day['date'],
                $day['total_views'],
                $day['total_clicks'],
                $conversionRate . '%',
                $day['unique_visitors']
            ]);
        }
        
        fclose($output);
    }
    
    private function exportToExcel($profileViews, $linkClicks, $topCountries, $topPlatforms, $timeRange)
    {
        try {
            // Include PhpSpreadsheet
            
            // Create new Spreadsheet object
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // Set document properties
            $spreadsheet->getProperties()
                ->setCreator('LinkSphere')
                ->setLastModifiedBy('LinkSphere')
                ->setTitle('Analytics Report - ' . $timeRange)
                ->setSubject('Analytics Report')
                ->setDescription('Analytics report exported from LinkSphere');
            
            // Define headers
            $headers = [
                'Date',
                'Total Views',
                'Click Links',
                'Conversion Rate',
                'Unique Visitors'
            ];
            
            // Set headers with styling
            foreach ($headers as $colIndex => $header) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $sheet->setCellValue($colLetter . '1', $header);
                
                // Style header row
                $sheet->getStyle($colLetter . '1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF']
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '4472C4']
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000']
                        ]
                    ]
                ]);
            }
            
            // Prepare data rows
            $rowIndex = 2;
            foreach ($profileViews as $view) {
                // Find corresponding clicks for this date
                $clicks = 0;
                foreach ($linkClicks as $click) {
                    if ($click['date'] === $view['date']) {
                        $clicks = $click['clicks'];
                        break;
                    }
                }
                
                // Calculate conversion rate
                $conversionRate = $view['views'] > 0 ? ($clicks / $view['views']) * 100 : 0;
                
                // Set data values
                $sheet->setCellValue('A' . $rowIndex, $view['date']);
                $sheet->setCellValue('B' . $rowIndex, $view['views']);
                $sheet->setCellValue('C' . $rowIndex, $clicks);
                $sheet->setCellValue('D' . $rowIndex, number_format($conversionRate, 2) . '%');
                $sheet->setCellValue('E' . $rowIndex, $view['unique_visitors'] ?? 0);
                
                // Style data rows
                $sheet->getStyle('A' . $rowIndex)->getNumberFormat()->setFormatCode('yyyy-mm-dd');
                $sheet->getStyle('B' . $rowIndex . ':E' . $rowIndex)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle('D' . $rowIndex)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                
                // Add borders
                $sheet->getStyle('A' . $rowIndex . ':E' . $rowIndex)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CCCCCC']
                        ]
                    ]
                ]);
                
                $rowIndex++;
            }
            
            // Auto-size columns
            foreach (range('A', 'E') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
            
            // Set row height for header
            $sheet->getRowDimension('1')->setRowHeight(25);
            
            // Create filename
            $filename = 'analytics_' . $timeRange . '_' . date('Y-m-d') . '.xlsx';
            
            // Set headers for download
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            
            // Create Excel file
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            
            exit;
            
        } catch (\Exception $e) {
            error_log('Excel export error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to generate Excel file: ' . $e->getMessage()]);
            exit;
        }
    }
    
    private function getDailySummaryData($userId, $timeRange)
    {
        $profileViews = $this->profileViewModel->getViewsByUserId($userId, $timeRange);
        $linkClicks = $this->linkClickModel->getClicksByUserId($userId, $timeRange);
        
        $summary = [];
        foreach ($profileViews as $view) {
            $clicks = 0;
            foreach ($linkClicks as $click) {
                if ($click['date'] === $view['date']) {
                    $clicks = $click['clicks'];
                    break;
                }
            }
            $summary[] = [
                'date' => $view['date'],
                'total_views' => $view['views'],
                'total_clicks' => $clicks,
                'unique_visitors' => $view['unique_visitors']
            ];
        }
        
        return $summary;
    }

    private function exportToPDF($profileViews, $linkClicks, $topCountries, $topPlatforms, $timeRange)
    {
        // For now, return a message that PDF export is not implemented
        // In a real application, you would use a library like TCPDF or FPDF
        echo json_encode([
            'status' => 'success',
            'message' => 'PDF export functionality will be implemented with TCPDF library',
            'data' => [
                'profile_views' => $profileViews,
                'link_clicks' => $linkClicks,
                'top_countries' => $topCountries,
                'top_platforms' => $topPlatforms
            ]
        ]);
    }

    private function getUserEmail($userId)
    {
        try {
            $database = new Database();
            $pdo = $database->getConnection();
            
            $query = "SELECT email FROM users WHERE id = :user_id";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $result ? $result['email'] : null;
            
        } catch (\Exception $e) {
            error_log("Error getting user email: " . $e->getMessage());
            return null;
        }
    }

    private function generateReportData($userId, $timeRange)
    {
        $profileViews = $this->profileViewModel->getViewsByUserId($userId, $timeRange);
        $linkClicks = $this->linkClickModel->getClicksByUserId($userId, $timeRange);
        
        return [
            'profile_views' => $profileViews,
            'link_clicks' => $linkClicks,
            'time_range' => $timeRange
        ];
    }

    private function generateCSVContent($userId, $reportData, $timeRange)
    {
        $output = fopen('php://temp', 'w+');
        
        // Write CSV header
        fputcsv($output, [
            'User ID',
            'Date',
            'Total Views',
            'Link Clicks',
            'Conversion Rate',
            'Unique Visitors'
        ]);
        
        // Get daily summary data
        $dailySummary = $this->getDailySummaryData($userId, $timeRange);
        
        // Write data rows
        foreach ($dailySummary as $day) {
            $conversionRate = $day['total_views'] > 0 ? round(($day['total_clicks'] / $day['total_views']) * 100, 2) : 0;
            fputcsv($output, [
                $userId,
                $day['date'],
                $day['total_views'],
                $day['total_clicks'],
                $conversionRate . '%',
                $day['unique_visitors']
            ]);
        }
        
        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);
        
        return $csvContent;
    }

    private function sendCSVEmail($userId, $userEmail, $csvContent, $timeRange)
    {
        try {
            $subject = 'LinkSphere Analytics Report - ' . $this->getTimeRangeDisplayText($timeRange);
            $body = $this->getAnalyticsReportEmailBody($timeRange);
            $textBody = $this->getAnalyticsReportEmailTextBody($timeRange);
            
            // Create temporary file for CSV attachment
            $tempFile = tempnam(sys_get_temp_dir(), 'analytics_report_');
            file_put_contents($tempFile, $csvContent);
            
            // Send email with CSV attachment using EmailService
            $result = $this->emailService->sendEmailWithAttachment($userEmail, $subject, $body, $textBody, $tempFile, 'analytics_report.csv');
            
            // Clean up temporary file
            unlink($tempFile);
            
            // Log the result
            if ($result['success']) {
                error_log("CSV email sent successfully: " . $result['message']);
            } else {
                error_log("CSV email failed: " . $result['message']);
            }
            
        } catch (\Exception $e) {
            error_log("Error sending CSV email: " . $e->getMessage());
            throw $e;
        }
    }

    private function sendPDFEmail($userId, $userEmail, $reportData, $timeRange)
    {
        // For now, just send a text email since PDF generation is not implemented
        $subject = 'LinkSphere Analytics Report - ' . $this->getTimeRangeDisplayText($timeRange);
        $body = $this->getAnalyticsReportEmailBody($timeRange) . '<p><strong>Note:</strong> PDF format is not yet available. Please use CSV format for detailed reports.</p>';
        $textBody = $this->getAnalyticsReportEmailTextBody($timeRange) . "\n\nNote: PDF format is not yet available. Please use CSV format for detailed reports.";
        
        // Send email using EmailService
        $result = $this->emailService->sendEmail($userEmail, $subject, $body, $textBody);
        
        // Log the result
        if ($result['success']) {
            error_log("PDF email sent successfully: " . $result['message']);
        } else {
            error_log("PDF email failed: " . $result['message']);
        }
    }

    private function sendEmailWithAttachment($toEmail, $subject, $htmlBody, $textBody, $attachmentPath, $attachmentName)
    {
        try {
            // Use EmailService to send email with attachment
            $result = $this->emailService->sendEmailWithAttachment($toEmail, $subject, $htmlBody, $textBody, $attachmentPath, $attachmentName);
            
            if (!$result['success']) {
                error_log("Email with attachment failed: " . $result['message']);
            }
            
        } catch (\Exception $e) {
            error_log("Error sending email with attachment: " . $e->getMessage());
            throw $e;
        }
    }

    private function sendEmail($toEmail, $subject, $htmlBody, $textBody)
    {
        try {
            // Use EmailService to send email
            $result = $this->emailService->sendEmail($toEmail, $subject, $htmlBody, $textBody);
            
            if (!$result['success']) {
                error_log("Email failed: " . $result['message']);
            }
            
        } catch (\Exception $e) {
            error_log("Error sending email: " . $e->getMessage());
            throw $e;
        }
    }

    private function getTimeRangeDisplayText($timeRange)
    {
        switch ($timeRange) {
            case '7d': return 'Last 7 Days';
            case '30d': return 'Last 30 Days';
            case '90d': return 'Last 90 Days';
            case '1y': return 'Last Year';
            default: return 'Last 7 Days';
        }
    }

    private function getAnalyticsReportEmailBody($timeRange)
    {
        $timeRangeText = $this->getTimeRangeDisplayText($timeRange);
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Analytics Report - LinkSphere</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #1f2937; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9fafb; padding: 30px; border-radius: 0 0 8px 8px; }
                .footer { text-align: center; margin-top: 30px; color: #6b7280; font-size: 14px; }
                .highlight { background: #dbeafe; padding: 15px; border-radius: 6px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>LinkSphere</h1>
                    <p>Analytics Report</p>
                </div>
                <div class='content'>
                    <h2>Your Analytics Report</h2>
                    <p>Here's your analytics report for <strong>{$timeRangeText}</strong>.</p>
                    
                    <div class='highlight'>
                        <h3>📊 Report Contents</h3>
                        <p>The attached CSV file contains:</p>
                        <ul>
                            <li><strong>User ID:</strong> Your unique identifier</li>
                            <li><strong>Date:</strong> Daily breakdown</li>
                            <li><strong>Total Views:</strong> Profile views per day</li>
                            <li><strong>Link Clicks:</strong> Clicks on your links per day</li>
                            <li><strong>Conversion Rate:</strong> Percentage of views that resulted in clicks</li>
                            <li><strong>Unique Visitors:</strong> Distinct visitors per day</li>
                        </ul>
                    </div>
                    
                    <p>This report provides a comprehensive view of your profile performance and helps you understand visitor engagement patterns.</p>
                    
                    <p>If you have any questions about your analytics, please contact our support team.</p>
                </div>
                <div class='footer'>
                    <p>&copy; " . date('Y') . " LinkSphere. All rights reserved.</p>
                    <p>This is an automated email, please do not reply.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    private function getAnalyticsReportEmailTextBody($timeRange)
    {
        $timeRangeText = $this->getTimeRangeDisplayText($timeRange);
        
        return "Your Analytics Report

Here's your analytics report for {$timeRangeText}.

Report Contents:
The attached CSV file contains:
- User ID: Your unique identifier
- Date: Daily breakdown
- Total Views: Profile views per day
- Link Clicks: Clicks on your links per day
- Conversion Rate: Percentage of views that resulted in clicks
- Unique Visitors: Distinct visitors per day

This report provides a comprehensive view of your profile performance and helps you understand visitor engagement patterns.

If you have any questions about your analytics, please contact our support team.

Best regards,
The LinkSphere Team

---
© " . date('Y') . " LinkSphere. All rights reserved.
This is an automated email, please do not reply.";
    }
}
?>
