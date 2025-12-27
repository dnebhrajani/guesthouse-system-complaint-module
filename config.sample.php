<?php
// config.sample.php
// Copy this file to config.php and fill in your credentials
// DO NOT commit config.php to version control

return [
    // Email Configuration (SMTP)
    'email' => [
        'enabled' => true,
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_secure' => 'tls',
        'smtp_username' => 'YOUR_EMAIL@gmail.com',
        'smtp_password' => 'YOUR_APP_PASSWORD',
        'from_email' => 'YOUR_EMAIL@gmail.com',
        'from_name' => 'Guesthouse Management',
        'reply_to' => 'support@guesthouse.example.com'
    ],
    
    // SMS Configuration
    'sms' => [
        'enabled' => true,
        'provider' => 'msg91',  // Options: 'msg91', 'twilio', 'textlocal'
        
        'msg91' => [
            'auth_key' => 'YOUR_MSG91_AUTH_KEY',
            'sender_id' => 'GUESTH',
            'route' => '4',
            'template_id' => 'YOUR_TEMPLATE_ID'
        ],
        
        'twilio' => [
            'account_sid' => 'YOUR_TWILIO_ACCOUNT_SID',
            'auth_token' => 'YOUR_TWILIO_AUTH_TOKEN',
            'from_number' => '+1234567890'
        ],
        
        'textlocal' => [
            'api_key' => 'YOUR_TEXTLOCAL_API_KEY',
            'sender' => 'GUESTH'
        ]
    ],
    
    // Set to true for testing (logs to files), false for production (actual sending)
    'demo_mode' => true
];
