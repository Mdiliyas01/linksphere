<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Always set CORS headers first - before any output
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigins = [
    'http://localhost:3000',  // Development server
    'http://localhost:5173',  // Vite dev server alternative port
    'http://localhost/linksphere',  // Production build
    'http://localhost',  // Fallback
    'https://qr.dzyte.com',  // Production domain
    'https://qr.dzyte.com/linksphere'  // Production domain with path
];

if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    // For production, allow the main domain
    header('Access-Control-Allow-Origin: https://qr.dzyte.com');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'preflight']);
    exit;
}

// Set JSON content type for all responses
header('Content-Type: application/json');

// MANUAL LOADING - Load all classes directly
$manualClasses = [
    // Core classes
    __DIR__ . '/config/Database.php',
    
    // Middleware
    __DIR__ . '/app/middleware/SimpleJWT.php',
    __DIR__ . '/app/middleware/JWTMiddleware.php',
    
    // Models
    __DIR__ . '/app/models/User.php',
    __DIR__ . '/app/models/UserProfile.php',
    __DIR__ . '/app/models/UserAvailability.php',
    __DIR__ . '/app/models/SocialLink.php',
    __DIR__ . '/app/models/Booking.php',
    __DIR__ . '/app/models/Support.php',
    __DIR__ . '/app/models/Partnership.php',
    __DIR__ . '/app/models/PasswordReset.php',
    __DIR__ . '/app/models/ProfileView.php',
    __DIR__ . '/app/models/LinkClick.php',
    __DIR__ . '/app/models/AnalyticsSummary.php',
    
    // Controllers
    __DIR__ . '/app/controllers/AuthController.php',
    __DIR__ . '/app/controllers/ProfileController.php',
    __DIR__ . '/app/controllers/AccountController.php',
    __DIR__ . '/app/controllers/AnalyticsController.php',
    __DIR__ . '/app/controllers/BookingController.php',
    __DIR__ . '/app/controllers/CollaborationController.php',
    __DIR__ . '/app/controllers/PartnershipController.php',
    __DIR__ . '/app/controllers/PasswordResetController.php',
    __DIR__ . '/app/controllers/PublicController.php',
    __DIR__ . '/app/controllers/SocialLinkController.php',
    __DIR__ . '/app/controllers/SupportController.php',
    __DIR__ . '/app/controllers/TrackingController.php',
    
    // Services
    __DIR__ . '/app/services/EmailService.php',
    __DIR__ . '/app/services/TokenService.php',
    
    // Utils
    __DIR__ . '/app/utils/UrlHelper.php'
];

// Load all classes manually
foreach ($manualClasses as $file) {
    if (file_exists($file)) {
        require_once $file;
    }
}

// ========================
// Dynamic Path Handling
// ========================
$uri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($uri, PHP_URL_PATH);
$path = trim($path, '/');

// Remove backend folder dynamically
$projectFolder = basename(__DIR__); // e.g., 'backend'
if (strpos($path, $projectFolder) === 0) {
    $path = substr($path, strlen($projectFolder));
    $path = trim($path, '/');
}

// Remove index.php if present
$path = str_replace('index.php/', '', $path);
$path = str_replace('index.php', '', $path);



// Handle base /api endpoint
if (empty($path)) {
    echo json_encode([
        'status' => 'success',
        'message' => 'LinkSphere API is running!',
        'endpoints' => [
            'auth/register' => 'POST - User registration',
            'auth/login' => 'POST - User login',
            'auth/profile' => 'GET - User profile',
            'social-links' => 'GET - Social links',
            'bookings' => 'GET - Bookings',
            'team/members' => 'GET - Team members'
        ],
        'debug' => [
            'original_uri' => $uri,
            'processed_path' => $path
        ]
    ]);
    exit;
}

// Route to appropriate controller based on path
try {
    if (strpos($path, 'auth/') === 0) {
        // Auth routes
        $controller = new AuthController();
        $action = substr($path, 5); // Remove 'auth/' prefix
        
        switch ($action) {
            case 'register':
                if ($method === 'POST') {
                    $controller->register();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'login':
                if ($method === 'POST') {
                    $controller->login();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'me':
                if ($method === 'GET') {
                    $controller->me();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'profile':
                if ($method === 'GET') {
                    $controller->profile();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'forgot-password':
                if ($method === 'POST') {
                    $controller = new PasswordResetController();
                    $controller->forgotPassword();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'reset-password':
                if ($method === 'POST') {
                    $controller = new PasswordResetController();
                    $controller->resetPassword();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'validate-token':
                if ($method === 'GET') {
                    $controller = new PasswordResetController();
                    $controller->validateToken();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['error' => 'Auth endpoint not found']);
                break;
        }
        
         } elseif (strpos($path, 'account/') === 0) {
        // Account routes
        $controller = new AccountController();
        $action = substr($path, 8); // Remove 'account/' prefix
        
        switch ($action) {
            case 'info':
                if ($method === 'GET') {
                    $controller->getAccountInfo();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'profile-settings':
                if ($method === 'POST') {
                    $controller->updateProfileSettings();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'password':
                if ($method === 'POST') {
                    $controller->updatePassword();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'subscription':
                if ($method === 'POST') {
                    $controller->updateSubscription();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'auto-renew':
                if ($method === 'POST') {
                    $controller->updateAutoRenew();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'profile-visibility':
                if ($method === 'POST') {
                    $controller->updateProfileVisibility();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'billing-history':
                if ($method === 'GET') {
                    $controller->getBillingHistory();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'download-invoice':
                if ($method === 'POST') {
                    $controller->downloadInvoice();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'deactivate':
                if ($method === 'POST') {
                    $controller->deactivateAccount();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'delete':
                if ($method === 'POST') {
                    $controller->deleteAccount();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['error' => 'Account endpoint not found']);
                break;
        }
        
     } elseif (strpos($path, 'user/') === 0) {
        // User profile routes
        $controller = new ProfileController();
        $action = substr($path, 5); // Remove 'user/' prefix
        
        if (strpos($action, '/') !== false) {
            // Handle nested routes like user/{id}/profile
            $parts = explode('/', $action);
            
            if (count($parts) >= 2 && is_numeric($parts[0])) {
                $userId = $parts[0];
                $subAction = $parts[1];
                
                switch ($subAction) {
                    case 'profile':
                        if ($method === 'GET') {
                            $controller->getUserProfile($userId);
                        } elseif ($method === 'POST') {
                            $controller->updateUserProfile($userId);
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    case 'upload-profile-pic':
                        if ($method === 'POST') {
                            $controller->uploadProfilePic($userId);
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    case 'basic-info':
                        if ($method === 'GET') {
                            $controller->getUserBasicInfo($userId);
                        } elseif ($method === 'POST' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
                            $controller->updateUserBasicInfo($userId);
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    case 'social-links':
                        if ($method === 'GET') {
                            $controller->getUserSocialLinks($userId);
                        } elseif ($method === 'POST' || ($method === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
                            $controller->updateUserSocialLinks($userId);
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    default:
                        http_response_code(404);
                        echo json_encode(['error' => 'User endpoint not found: ' . $subAction]);
                        break;
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Invalid user route format. Parts: ' . json_encode($parts)]);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'User endpoint not found - no nested route']);
        }
        
    } elseif (strpos($path, 'users/') === 0) {
        // New user routes for profile management
        $controller = new ProfileController();
        $action = substr($path, 6); // Remove 'users/' prefix
        
        if (strpos($action, '/') !== false) {
            // Handle nested routes like users/{id}/profile
            $parts = explode('/', $action);
            
            if (count($parts) >= 2 && is_numeric($parts[0])) {
                $userId = $parts[0];
                $subAction = $parts[1];
                
                switch ($subAction) {
                    case 'profile':
                        if ($method === 'GET') {
                            $controller->getUserProfile($userId);
                        } elseif ($method === 'PUT' || $method === 'POST') {
                            $controller->updateUserProfile($userId);
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    case 'links':
                        if ($method === 'GET') {
                            $controller->getUserSocialLinks($userId);
                        } elseif ($method === 'PUT' || $method === 'POST') {
                            $controller->updateUserSocialLinks($userId);
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    case 'qr':
                        if ($method === 'GET') {
                            $controller->generateQRCode();
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    case 'upload-profile-pic':
                        if ($method === 'POST') {
                            $controller->uploadProfilePic($userId);
                        } else {
                            http_response_code(405);
                            echo json_encode(['error' => 'Method not allowed']);
                        }
                        break;
                        
                    default:
                        http_response_code(404);
                        echo json_encode(['error' => 'Users endpoint not found: ' . $subAction]);
                        break;
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Invalid users route format. Parts: ' . json_encode($parts)]);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Users endpoint not found - no nested route']);
        }
        
    } elseif (strpos($path, 'profile/') === 0) {
        // Profile routes
        $controller = new ProfileController();
        $action = substr($path, 8); // Remove 'profile/' prefix
        
        switch ($action) {
            case 'update':
                if ($method === 'POST') {
                    $controller->updateProfile();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'upload-photo':
                if ($method === 'POST') {
                    $controller->uploadPhoto();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'remove-photo':
                if ($method === 'POST') {
                    $controller->removePhoto();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'get':
                if ($method === 'GET') {
                    $controller->getProfile();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'social-links':
                if ($method === 'GET') {
                    $controller->getSocialLinks();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'social-links/add':
                if ($method === 'POST') {
                    $controller->addSocialLink();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'social-links/update':
                // Accept both PUT and POST with _method=PUT for browser compatibility
                $isPutMethod = ($method === 'PUT');
                if (!$isPutMethod && $method === 'POST') {
                    // Check if it's a JSON request with _method=PUT
                    $input = json_decode(file_get_contents('php://input'), true);
                    $isPutMethod = ($input && isset($input['_method']) && $input['_method'] === 'PUT');
                }
                
                if ($isPutMethod) {
                    $controller->updateSocialLink();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'social-links/delete':
                if ($method === 'POST') {
                    $controller->deleteSocialLink();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'partnerships':
                if ($method === 'GET') {
                    $controller->getPartnerships();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'partnerships/add':
                if ($method === 'POST') {
                    $controller->addPartnership();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'partnerships/update':
                // Accept both PUT and POST with _method=PUT for browser compatibility
                $isPutMethod = ($method === 'PUT');
                if (!$isPutMethod && $method === 'POST') {
                    // Check if it's a JSON request with _method=PUT
                    $input = json_decode(file_get_contents('php://input'), true);
                    $isPutMethod = ($input && isset($input['_method']) && $input['_method'] === 'PUT');
                }
                
                if ($isPutMethod) {
                    $controller->updatePartnership();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'partnerships/delete':
                if ($method === 'POST') {
                    $controller->deletePartnership();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            case 'qr-code':
                if ($method === 'GET') {
                    $controller->generateQRCode();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
                break;
                
            default:
                http_response_code(404);
                echo json_encode(['error' => 'Profile endpoint not found']);
                break;
        }
        
    } elseif (strpos($path, 'bookings') === 0) {
        // Bookings routes
        $controller = new BookingController();
        
        if ($path === 'bookings') {
            if ($method === 'GET') {
                $controller->index();
            } elseif ($method === 'POST') {
                $controller->create();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif ($path === 'bookings/availability') {
            if ($method === 'GET') {
                $controller->availability();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif ($path === 'bookings/update-availability') {
            if ($method === 'POST') {
                $controller->updateAvailability();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif ($path === 'bookings/available-slots') {
            if ($method === 'GET') {
                $controller->availableSlots();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } else {
            // Handle bookings/{id} pattern
            $parts = explode('/', $path);
            if (count($parts) === 2 && is_numeric($parts[1])) {
                $id = $parts[1];
                if ($method === 'GET') {
                    $controller->show($id);
                } elseif ($method === 'PUT') {
                    $controller->update($id);
                } elseif ($method === 'DELETE') {
                    $controller->delete($id);
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Invalid booking ID']);
            }
        }
        
         } elseif (strpos($path, 'analytics/') === 0) {
         // Analytics routes
         $controller = new AnalyticsController();
         $action = substr($path, 10); // Remove 'analytics/' prefix
         
         switch ($action) {
             case 'overview':
                 if ($method === 'GET') {
                     $controller->overview();
                 } else {
                     http_response_code(405);
                     echo json_encode(['error' => 'Method not allowed']);
                 }
                 break;
                 
             case 'links':
                 if ($method === 'GET') {
                     $controller->links();
                 } else {
                     http_response_code(405);
                     echo json_encode(['error' => 'Method not allowed']);
                 }
                 break;
                 
             case 'visitors':
                 if ($method === 'GET') {
                     $controller->visitors();
                 } else {
                     http_response_code(405);
                     echo json_encode(['error' => 'Method not allowed']);
                 }
                 break;
                 
             case 'export':
                 if ($method === 'POST') {
                     $controller->export();
                 } else {
                     http_response_code(405);
                     echo json_encode(['error' => 'Method not allowed']);
                 }
                 break;
                 
             case 'email-report':
                 if ($method === 'POST') {
                     $controller->emailReport();
                 } else {
                     http_response_code(405);
                     echo json_encode(['error' => 'Method not allowed']);
                 }
                 break;
                 
             default:
                 http_response_code(404);
                 echo json_encode(['error' => 'Analytics endpoint not found']);
                 break;
         }
         
     } elseif (strpos($path, 'tracking/') === 0) {
         // Tracking routes
         $controller = new TrackingController();
         $action = substr($path, 9); // Remove 'tracking/' prefix
         
         switch ($action) {
             case 'profile-view':
                 if ($method === 'POST') {
                     $controller->trackProfileView();
                 } else {
                     http_response_code(405);
                     echo json_encode(['error' => 'Method not allowed']);
                 }
                 break;
                 
             case 'link-click':
                 if ($method === 'POST') {
                     $controller->trackLinkClick();
                 } else {
                     http_response_code(405);
                     echo json_encode(['error' => 'Method not allowed']);
                 }
                 break;
                 
             default:
                 http_response_code(404);
                 echo json_encode(['error' => 'Tracking endpoint not found']);
                 break;
         }
        
    } elseif (strpos($path, 'support/') === 0) {
        // Support routes
        $controller = new SupportController();
        $action = substr($path, 8); // Remove 'support/' prefix
        
        // FAQ Management
        if ($action === 'faqs') {
            if ($method === 'GET') {
                $controller->getFAQs();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif (strpos($action, 'faqs/') === 0) {
            $subAction = substr($action, 5); // Remove 'faqs/' prefix
            
            if (strpos($subAction, 'create') === 0) {
                if ($method === 'POST') {
                    $controller->createFAQ();
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
            } elseif (is_numeric($subAction)) {
                $faqId = $subAction;
                if ($method === 'GET') {
                    $controller->getFAQById(['id' => $faqId]);
                } elseif ($method === 'PUT') {
                    $controller->updateFAQ(['id' => $faqId]);
                } elseif ($method === 'DELETE') {
                    $controller->deleteFAQ(['id' => $faqId]);
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'FAQ endpoint not found']);
            }
        } elseif ($action === 'faqs/categories') {
            if ($method === 'GET') {
                $controller->getFAQCategories();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif ($action === 'faqs/search') {
            if ($method === 'GET') {
                $controller->searchFAQs();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        }
        
        // Feedback Management
        elseif ($action === 'feedback') {
            if ($method === 'GET') {
                $controller->getFeedback();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif ($action === 'feedback/create') {
            if ($method === 'POST') {
                $controller->createFeedback();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif ($action === 'feedback/all') {
            if ($method === 'GET') {
                $controller->getAllFeedback();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif (strpos($action, 'feedback/') === 0 && strpos($action, '/status') !== false) {
            $feedbackId = substr($action, 9, -7); // Extract ID from 'feedback/{id}/status'
            if (is_numeric($feedbackId)) {
                if ($method === 'PUT') {
                    $controller->updateFeedbackStatus(['id' => $feedbackId]);
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Invalid feedback ID']);
            }
        }
        
        // Contact Form Management
        elseif ($action === 'contact') {
            if ($method === 'GET') {
                $controller->getContacts();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif ($action === 'contact/create') {
            if ($method === 'POST') {
                $controller->createContact();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } elseif (strpos($action, 'contact/') === 0 && strpos($action, '/status') !== false) {
            $contactId = substr($action, 8, -7); // Extract ID from 'contact/{id}/status'
            if (is_numeric($contactId)) {
                if ($method === 'PUT') {
                    $controller->updateContactStatus(['id' => $contactId]);
                } else {
                    http_response_code(405);
                    echo json_encode(['error' => 'Method not allowed']);
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Invalid contact ID']);
            }
        }
        
        // Support Dashboard
        elseif ($action === 'stats') {
            if ($method === 'GET') {
                $controller->getSupportStats();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        }
        
        // Legacy support ticket routes (keeping for backward compatibility)
        elseif ($action === 'tickets') {
            if ($method === 'GET') {
                // For now, redirect to FAQs
                $controller->getFAQs();
            } else {
                http_response_code(405);
                echo json_encode(['error' => 'Method not allowed']);
            }
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Support endpoint not found']);
        }
        
    } elseif (strpos($path, 'u/') === 0) {
        // Public profile routes - new format /u/{username}
        $controller = new PublicController();
        $username = substr($path, 2); // Remove 'u/' prefix
        
        if ($method === 'GET') {
            $controller->getPublicProfile($username);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        
    } elseif (strpos($path, 'public/profile/') === 0) {
        // Public profile routes
        $controller = new PublicController();
        $username = substr($path, 15); // Remove 'public/profile/' prefix
        
        if ($method === 'GET') {
            $controller->getPublicProfile($username);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        
    } else {
        // Route not found
        http_response_code(404);
        echo json_encode([
            'error' => 'Route not found',
            'message' => 'The requested endpoint does not exist',
            'path' => $path,
            'method' => $method,
            'debug' => [
                'original_uri' => $uri,
                'processed_path' => $path,
                'path_length' => strlen($path)
            ]
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
   
    
