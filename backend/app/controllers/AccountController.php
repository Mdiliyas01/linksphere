<?php






class AccountController
{
    private $userModel;
    private $jwtMiddleware;

    public function __construct()
    {
        $this->userModel = new User();
        $this->jwtMiddleware = new JWTMiddleware();
    }

    public function getAccountInfo()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get user account information
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
                return;
            }

            // Remove sensitive information
            unset($user['password']);
            unset($user['email_verification_token']);

            echo json_encode([
                'status' => 'success',
                'data' => $user
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateProfileSettings()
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

            $updates = [];
            
            // Update name if provided
            if (isset($data['full_name'])) {
                $updates['full_name'] = $data['full_name'];
            }

            // Update username if provided
            if (isset($data['username'])) {
                $updates['username'] = $data['username'];
            }

            // Update email if provided (requires re-verification)
            if (isset($data['email'])) {
                $currentUser = $this->userModel->findById($userId);
                if ($currentUser['email'] !== $data['email']) {
                    // Check if email already exists
                    if ($this->userModel->emailExists($data['email'], $userId)) {
                        http_response_code(400);
                        echo json_encode(['error' => 'Email already exists']);
                        return;
                    }
                    
                    $this->userModel->updateEmail($userId, $data['email']);
                    // In a real application, you would send a verification email here
                }
            }

            // Update other profile fields
            if (!empty($updates)) {
                $this->userModel->update($userId, $updates);
            }

            echo json_encode([
                'status' => 'success',
                'message' => 'Profile settings updated successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updatePassword()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['current_password']) || !isset($data['new_password'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Current password and new password are required']);
                return;
            }

            // Verify current password
            $user = $this->userModel->findById($userId);
            if (!$this->userModel->verifyPassword($data['current_password'], $user['password'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Current password is incorrect']);
                return;
            }

            // Validate new password
            if (strlen($data['new_password']) < 8) {
                http_response_code(400);
                echo json_encode(['error' => 'New password must be at least 8 characters long']);
                return;
            }

            // Update password
            $this->userModel->updatePassword($userId, $data['new_password']);

            echo json_encode([
                'status' => 'success',
                'message' => 'Password updated successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateSubscription()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['plan'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Plan is required']);
                return;
            }

            // Validate plan
            $validPlans = ['free', 'basic', 'premium'];
            if (!in_array($data['plan'], $validPlans)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid plan']);
                return;
            }

            // Update subscription plan
            $this->userModel->updateSubscription($userId, $data['plan']);

            echo json_encode([
                'status' => 'success',
                'message' => 'Subscription plan updated successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateAutoRenew()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['auto_renew'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Auto-renew setting is required']);
                return;
            }

            // Update auto-renew setting
            $this->userModel->updateAutoRenew($userId, (bool)$data['auto_renew']);

            echo json_encode([
                'status' => 'success',
                'message' => 'Auto-renew setting updated successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function updateProfileVisibility()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['is_public'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Profile visibility setting is required']);
                return;
            }

            // Update profile visibility
            $this->userModel->updateProfileVisibility($userId, (bool)$data['is_public']);

            echo json_encode([
                'status' => 'success',
                'message' => 'Profile visibility updated successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function getBillingHistory()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get billing history
            $billingHistory = $this->userModel->getBillingHistory($userId);

            echo json_encode([
                'status' => 'success',
                'data' => $billingHistory
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function downloadInvoice()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get invoice ID from POST data or form data
            $invoiceId = null;
            
            // Check for JSON POST data
            $jsonData = json_decode(file_get_contents('php://input'), true);
            if ($jsonData && isset($jsonData['invoice_id'])) {
                $invoiceId = $jsonData['invoice_id'];
            }
            
            // Check for form POST data
            if (!$invoiceId && isset($_POST['invoice_id'])) {
                $invoiceId = $_POST['invoice_id'];
            }
            
            // Check for GET parameter
            if (!$invoiceId && isset($_GET['invoice_id'])) {
                $invoiceId = $_GET['invoice_id'];
            }
            
            if (!$invoiceId) {
                http_response_code(400);
                echo json_encode(['error' => 'Invoice ID is required']);
                return;
            }

            // Get invoice data and validate ownership
            $invoice = $this->userModel->getInvoiceById($invoiceId, $userId);
            
            if (!$invoice) {
                http_response_code(404);
                echo json_encode(['error' => 'Invoice not found or access denied']);
                return;
            }

            // Get user data for the invoice
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
                return;
            }

            // Generate PDF invoice
            $this->generateInvoicePDF($invoice, $user);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    private function generateInvoicePDF($invoice, $user)
    {
        // Check if TCPDF is available
        if (!class_exists('TCPDF')) {
            // Fallback: Generate HTML invoice and offer download
            $this->generateHTMLInvoice($invoice, $user);
            return;
        }
        
        try {
            // Include TCPDF
        
        // Create new PDF document
        $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('LinkSphere');
        $pdf->SetAuthor('LinkSphere');
        $pdf->SetTitle('Invoice - ' . $invoice['invoice_number']);
        $pdf->SetSubject('Invoice');
        
        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Set margins
        $pdf->SetMargins(20, 20, 20);
        $pdf->SetAutoPageBreak(TRUE, 20);
        
        // Add a page
        $pdf->AddPage();
        
        // Set font
        $pdf->SetFont('helvetica', '', 10);
        
        // Company header
        $pdf->SetFont('helvetica', 'B', 24);
        $pdf->SetTextColor(59, 130, 246); // Primary blue color
        $pdf->Cell(0, 10, 'LinkSphere', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(107, 114, 128); // Gray color
        $pdf->Cell(0, 5, '123 Business Street', 0, 1, 'L');
        $pdf->Cell(0, 5, 'City, State 12345', 0, 1, 'L');
        $pdf->Cell(0, 5, 'Phone: (555) 123-4567', 0, 1, 'L');
        $pdf->Cell(0, 5, 'Email: support@linksphere.com', 0, 1, 'L');
        
        $pdf->Ln(10);
        
        // Invoice details
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->SetTextColor(17, 24, 39); // Dark color
        $pdf->Cell(0, 10, 'INVOICE', 0, 1, 'R');
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(107, 114, 128);
        $pdf->Cell(0, 5, 'Invoice #: ' . $invoice['invoice_number'], 0, 1, 'R');
        $pdf->Cell(0, 5, 'Date: ' . date('F j, Y', strtotime($invoice['created_at'])), 0, 1, 'R');
        $pdf->Cell(0, 5, 'Due Date: ' . date('F j, Y', strtotime($invoice['created_at'])), 0, 1, 'R');
        
        $pdf->Ln(15);
        
        // Customer information
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->Cell(0, 8, 'Bill To:', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(107, 114, 128);
        $pdf->Cell(0, 5, $user['full_name'], 0, 1, 'L');
        $pdf->Cell(0, 5, $user['email'], 0, 1, 'L');
        if (!empty($user['location'])) {
            $pdf->Cell(0, 5, $user['location'], 0, 1, 'L');
        }
        
        $pdf->Ln(15);
        
        // Invoice items table
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->SetFillColor(249, 250, 251); // Light gray background
        
        // Table header
        $pdf->Cell(80, 8, 'Description', 1, 0, 'L', true);
        $pdf->Cell(30, 8, 'Duration', 1, 0, 'C', true);
        $pdf->Cell(30, 8, 'Start Date', 1, 0, 'C', true);
        $pdf->Cell(30, 8, 'End Date', 1, 0, 'C', true);
        $pdf->Cell(30, 8, 'Amount', 1, 1, 'R', true);
        
        // Table row
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(107, 114, 128);
        $pdf->Cell(80, 8, $invoice['plan_name'] . ' Plan', 1, 0, 'L');
        $pdf->Cell(30, 8, $invoice['plan_duration'], 1, 0, 'C');
        $pdf->Cell(30, 8, date('M j, Y', strtotime($invoice['plan_start_date'])), 1, 0, 'C');
        $pdf->Cell(30, 8, date('M j, Y', strtotime($invoice['plan_end_date'])), 1, 0, 'C');
        $pdf->Cell(30, 8, '$' . number_format($invoice['plan_price'], 2), 1, 1, 'R');
        
        $pdf->Ln(10);
        
        // Total
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->Cell(170, 8, 'Total:', 0, 0, 'R');
        $pdf->Cell(30, 8, '$' . number_format($invoice['plan_price'], 2), 1, 1, 'R');
        
        $pdf->Ln(15);
        
        // Payment information
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->Cell(0, 8, 'Payment Information:', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(107, 114, 128);
        $pdf->Cell(0, 5, 'Payment Method: ' . ($invoice['payment_method'] ?? 'N/A'), 0, 1, 'L');
        $pdf->Cell(0, 5, 'Transaction ID: ' . ($invoice['transaction_id'] ?? 'N/A'), 0, 1, 'L');
        $pdf->Cell(0, 5, 'Payment Status: ' . ucfirst($invoice['payment_status']), 0, 1, 'L');
        if ($invoice['payment_date']) {
            $pdf->Cell(0, 5, 'Payment Date: ' . date('F j, Y', strtotime($invoice['payment_date'])), 0, 1, 'L');
        }
        
        $pdf->Ln(15);
        
        // Footer
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(156, 163, 175); // Light gray
        $pdf->Cell(0, 5, 'Thank you for choosing LinkSphere!', 0, 1, 'C');
        $pdf->Cell(0, 5, 'For support, contact us at support@linksphere.com', 0, 1, 'C');
        $pdf->Cell(0, 5, 'Terms and conditions apply. All amounts are in USD.', 0, 1, 'C');
        
            // Output PDF
            $filename = 'Invoice_' . $invoice['invoice_number'] . '_' . date('Y-m-d') . '.pdf';
            $pdf->Output($filename, 'D'); // 'D' for download
            exit;
            
        } catch (\Exception $e) {
            // Fallback to HTML invoice if PDF generation fails
            $this->generateHTMLInvoice($invoice, $user);
        }
    }

    private function generateHTMLInvoice($invoice, $user)
    {
        // Generate HTML invoice as fallback
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Invoice - ' . $invoice['invoice_number'] . '</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; color: #333; }
                .header { border-bottom: 2px solid #3b82f6; padding-bottom: 20px; margin-bottom: 30px; }
                .company-name { font-size: 28px; font-weight: bold; color: #3b82f6; margin-bottom: 10px; }
                .company-info { color: #6b7280; line-height: 1.5; }
                .invoice-title { font-size: 24px; font-weight: bold; text-align: right; margin-bottom: 20px; }
                .invoice-details { text-align: right; color: #6b7280; line-height: 1.5; }
                .customer-section { margin: 30px 0; }
                .customer-title { font-size: 18px; font-weight: bold; margin-bottom: 10px; }
                .customer-info { color: #6b7280; line-height: 1.5; }
                .invoice-table { width: 100%; border-collapse: collapse; margin: 30px 0; }
                .invoice-table th { background-color: #f9fafb; padding: 12px; text-align: left; border: 1px solid #d1d5db; }
                .invoice-table td { padding: 12px; border: 1px solid #d1d5db; }
                .total-row { font-weight: bold; font-size: 16px; }
                .payment-section { margin: 30px 0; }
                .payment-title { font-size: 16px; font-weight: bold; margin-bottom: 10px; }
                .payment-info { color: #6b7280; line-height: 1.5; }
                .footer { text-align: center; color: #9ca3af; font-size: 12px; margin-top: 40px; padding-top: 20px; border-top: 1px solid #e5e7eb; }
                @media print { body { margin: 20px; } }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="company-name">LinkSphere</div>
                <div class="company-info">
                    123 Business Street<br>
                    City, State 12345<br>
                    Phone: (555) 123-4567<br>
                    Email: support@linksphere.com
                </div>
            </div>
            
            <div class="invoice-title">INVOICE</div>
            <div class="invoice-details">
                Invoice #: ' . $invoice['invoice_number'] . '<br>
                Date: ' . date('F j, Y', strtotime($invoice['created_at'])) . '<br>
                Due Date: ' . date('F j, Y', strtotime($invoice['created_at'])) . '
            </div>
            
            <div class="customer-section">
                <div class="customer-title">Bill To:</div>
                <div class="customer-info">
                    ' . $user['full_name'] . '<br>
                    ' . $user['email'] . '<br>
                    ' . (!empty($user['location']) ? $user['location'] : '') . '
                </div>
            </div>
            
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Duration</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>' . $invoice['plan_name'] . ' Plan</td>
                        <td>' . $invoice['plan_duration'] . '</td>
                        <td>' . date('M j, Y', strtotime($invoice['plan_start_date'])) . '</td>
                        <td>' . date('M j, Y', strtotime($invoice['plan_end_date'])) . '</td>
                        <td>$' . number_format($invoice['plan_price'], 2) . '</td>
                    </tr>
                </tbody>
            </table>
            
            <div class="total-row" style="text-align: right;">
                Total: $' . number_format($invoice['plan_price'], 2) . '
            </div>
            
            <div class="payment-section">
                <div class="payment-title">Payment Information:</div>
                <div class="payment-info">
                    Payment Method: ' . ($invoice['payment_method'] ?? 'N/A') . '<br>
                    Transaction ID: ' . ($invoice['transaction_id'] ?? 'N/A') . '<br>
                    Payment Status: ' . ucfirst($invoice['payment_status']) . '<br>
                    ' . ($invoice['payment_date'] ? 'Payment Date: ' . date('F j, Y', strtotime($invoice['payment_date'])) : '') . '
                </div>
            </div>
            
            <div class="footer">
                Thank you for choosing LinkSphere!<br>
                For support, contact us at support@linksphere.com<br>
                Terms and conditions apply. All amounts are in USD.
            </div>
        </body>
        </html>';
        
        // Set headers for HTML download
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="Invoice_' . $invoice['invoice_number'] . '_' . date('Y-m-d') . '.html"');
        
        echo $html;
        exit;
    }

    public function deactivateAccount()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['reason'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Deactivation reason is required']);
                return;
            }

            // Deactivate account
            $this->userModel->deactivateAccount($userId);

            echo json_encode([
                'status' => 'success',
                'message' => 'Account deactivated successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }

    public function deleteAccount()
    {
        try {
            // Get user ID from JWT token
            $decoded = $this->jwtMiddleware->authenticate();
            $userId = $decoded['data']['id'];

            // Get POST data
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['confirmation']) || $data['confirmation'] !== 'DELETE') {
                http_response_code(400);
                echo json_encode(['error' => 'Account deletion must be confirmed with DELETE']);
                return;
            }

            // Delete account
            $this->userModel->deleteAccount($userId);

            echo json_encode([
                'status' => 'success',
                'message' => 'Account deleted successfully'
            ]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
        }
    }
}
