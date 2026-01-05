# QR-Based Guesthouse Complaint Management System

> **Project Context:** Developed for the **International Institute of Information Technology, Hyderabad (IIITH)** campus guesthouse to streamline complaint management and enhance guest experience.

A secure, full-stack complaint management system that enables guests to raise and track facility complaints via room-specific QR codes. The system features OTP-based verification for complaint resolution and a hierarchical approval workflow for administrative control.

---

## Quick Start (After Cloning)

```bash
# 1. Install dependencies
composer install

# 2. Run setup script to create required data files
php setup.php

# 3. Configure your settings
cp config.sample.php config.php
# Edit config.php with your SMTP credentials and email addresses

# 4. Start your local server
php -S localhost:8000

# 5. Access the system
# - Guest complaint form: http://localhost:8000/complaint_public.php?room=A-101
# - Admin dashboard: http://localhost:8000/admin_complaint_list.php
```

---

## Project Overview

This complaint management system was designed and implemented for **IIITH's campus guesthouse** to replace manual complaint handling processes. The solution addresses the need for:
- **Guest accessibility** without requiring portal authentication
- **Accountability** through OTP-verified closures
- **Administrative oversight** via approval workflows
- **Audit trails** for facility management

### Problem Statement
Campus guests (visitors, conference attendees, prospective students) needed a streamlined way to report facility issues without navigating complex authentication systems, while administrators required controlled closure mechanisms to prevent premature or unauthorized complaint resolutions.

---

## Key Features

### **QR Code-Based Access**
- Each room has a unique QR code linking to a pre-filled complaint form
- Room number automatically populated from QR scan
- No login required for guest submissions
- Responsive mobile-first design for on-the-go reporting

### **Structured Complaint Processing**
- **Predefined Categories:** Electrical, Plumbing, Cleanliness, Facilities, Food, Staff
- **Dual Contact Validation:** 10-digit phone number (regex validated) + email with format checking
- **Required Fields:** Guest name, at least one contact method, category, description (max 500 chars)
- **POST-Redirect-GET Pattern:** Prevents duplicate submissions via browser back button

### **Admin Dashboard**
- Real-time complaint list with status filters (Open, In Progress, Closed)
- Sortable by creation/update timestamps (IST timezone)
- Action buttons: Mark In Progress, Generate OTP, Request Force Close
- Contact information displayed with icons (phone, email)
- Backward compatible with legacy data structures

### **Security Features**

#### OTP-Based Closure System
- **6-digit OTP generation** with 10-minute expiration
- **SHA-256 hashing** – OTPs never stored in plain text
- **Single-use tokens** – Marked as "used" after verification
- **Admin-invisible OTPs** – Sent directly to guest via email/SMS
- Prevents unauthorized closures and ensures guest confirmation

#### Force Close Approval Workflow
- Admins can **request** (not execute) force closures
- System generates unique approval tokens
- **Head officer receives email** with:
  - Complete complaint details (ID, guest, room, category, description)
  - Clickable Approve/Deny buttons embedded in email
  - Audit trail with timestamps
- Complaints remain in current status until approval granted
- All requests logged to `force_close_requests.json` for accountability

### **Multi-Channel Notifications**

#### Email Integration (PHPMailer)
- SMTP-based delivery (Gmail, institutional email servers)
- HTML-formatted emails with complaint details
- Configurable sender identity
- Demo mode for testing without credentials

#### SMS Integration (Optional)
- Support for Indian gateways: MSG91, TextLocal
- International support: Twilio
- OTP delivery to guest mobile numbers
- Configurable per deployment needs

---

## System Architecture

### **Technology Stack**
- **Backend:** PHP 7.4+ with timezone support (Asia/Kolkata)
- **Frontend:** Vanilla HTML5, CSS3, JavaScript
- **Email Library:** PHPMailer (Composer dependency)
- **Data Storage:** JSON files (development), MySQL-ready schema
- **QR Generation:** Client-side JavaScript library
- **Validation:** Client-side (HTML5) + Server-side (PHP regex)

### **Design Patterns Implemented**
- **POST-Redirect-GET (PRG):** Prevents form resubmission
- **Strategy Pattern:** Interchangeable SMS providers
- **Configuration Object Pattern:** Centralized settings
- **Token-Based Authentication:** Secure approval links

### **Security Measures**
- Input sanitization and validation on all forms
- OTP hashing (SHA-256) before storage
- Readonly room fields when QR-accessed
- Email approval tokens (32-character hex)
- No sensitive data in URLs (except approval tokens)
- Configurable demo mode for safe testing

---

## Complete Workflow

```
┌─────────────────┐
│  Guest Scans QR │
│   (Room A-101)  │
└────────┬────────┘
         │
         ▼
┌─────────────────────────┐
│ Complaint Form Opens    │
│ • Room pre-filled       │
│ • Enter name, contacts  │
│ • Select category       │
│ • Describe issue        │
└────────┬────────────────┘
         │ Submit
         ▼
┌─────────────────────────┐
│  Server Validation      │
│ • Phone: 10 digits      │
│ • Email: valid format   │
│ • Required fields check │
└────────┬────────────────┘
         │ Store
         ▼
┌─────────────────────────┐
│  complaint_storage.json │
│  Status: OPEN           │
└────────┬────────────────┘
         │
         ▼
┌─────────────────────────┐
│  Admin Dashboard        │
│  Views complaint        │
└────────┬────────────────┘
         │ Generate OTP
         ▼
┌─────────────────────────┐
│  OTP Generation         │
│ • Random 6 digits       │
│ • SHA-256 hash stored   │
│ • 10-min expiration     │
└────────┬────────────────┘
         │ Send to Guest
         ▼
┌─────────────────────────┐
│  Email + SMS Delivery   │
│  Guest receives OTP     │
└────────┬────────────────┘
         │ Guest confirms
         ▼
┌─────────────────────────┐
│  Admin Enters OTP       │
│  verify_otp.php         │
└────────┬────────────────┘
         │ Valid
         ▼
┌─────────────────────────┐
│  Status: CLOSED         │
└─────────────────────────┘

         Alternative Path (Force Close)
         
┌─────────────────────────┐
│ Admin Requests Force    │
│ Close (no OTP)          │
└────────┬────────────────┘
         │
         ▼
┌─────────────────────────┐
│ Email to Head Officer   │
│ • Full complaint details│
│ • Approve/Deny buttons  │
└────────┬────────────────┘
         │
         ▼
┌─────────────────────────┐
│ Head Officer Decision   │
│ Approve → CLOSED        │
│ Deny → Stays current    │
└─────────────────────────┘
```

---

## Project Structure

```
complaint_module/
├── complaint_public.php          # Guest-facing complaint form
├── complaint_submit.php          # Form processing & validation
├── admin_complaint_list.php      # Admin dashboard
├── generate_otp.php              # OTP generation logic
├── send_otp.php                  # Email/SMS delivery handler
├── verify_otp.php                # OTP verification & closure
├── request_force_close.php       # Force close approval request
├── approve_force_close.php       # Head officer approval handler
├── generate_qr_codes.html        # QR code generation utility
│
├── config.php                    # Configuration (gitignored)
├── config.sample.php             # Template for setup
│
├── complaint_storage.json        # Complaint data (gitignored)
├── otp_storage.json              # OTP hashes (gitignored)
├── force_close_requests.json     # Approval requests (gitignored)
│
├── composer.json                 # PHP dependencies
├── vendor/                       # PHPMailer library (gitignored)
│
├── .gitignore                    # Protects sensitive files
├── README.md                     # This file
├── EMAIL_SMS_SETUP.md            # Deployment guide
└── QUICK_START.md                # Quick setup instructions
```

---

## Getting Started

### Prerequisites
- PHP 7.4 or higher
- Composer (for PHPMailer)
- Web server (Apache/Nginx) or PHP built-in server
- Gmail account (for email) or institutional SMTP
- (Optional) SMS gateway account for SMS notifications

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/guesthouse-complaint-system.git
   cd guesthouse-complaint-system/complaint_module
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Configure the system**
   ```bash
   cp config.sample.php config.php
   # Edit config.php with your credentials
   ```

4. **Start the server**
   ```bash
   php -S localhost:9000
   ```

5. **Access the application**
   - Guest form: `http://localhost:9000/complaint_public.php`
   - Admin dashboard: `http://localhost:9000/admin_complaint_list.php`
   - QR generator: `http://localhost:9000/generate_qr_codes.html`

### Configuration

Edit `config.php` with your settings:

```php
'email' => [
    'smtp_username' => 'your-email@gmail.com',
    'smtp_password' => 'your-app-password',  // Gmail App Password
],
'head_officer_email' => 'head.officer@iiith.ac.in',
'demo_mode' => false,  // Set true for testing
```

See [EMAIL_SMS_SETUP.md](EMAIL_SMS_SETUP.md) for detailed configuration instructions.

---

## Testing

### Demo Mode
Set `'demo_mode' => true` in config.php to:
- Log emails to `email_log.txt` instead of sending
- Log SMS to `sms_log.txt` instead of sending
- Test full workflow without credentials

### Test Workflow
1. Visit `complaint_public.php?room=A-101`
2. Submit a test complaint
3. Check `admin_complaint_list.php`
4. Generate OTP → Check log files
5. Verify OTP to close complaint

### Generate QR Codes
1. Open `generate_qr_codes.html` in browser
2. Enter your room numbers
3. Update base URL to your server
4. Download PNG files for each room
5. Print and place in rooms

---

## Features Demonstration

### Input Validation
- **Phone:** Must be exactly 10 numeric digits
- **Email:** Standard email regex validation
- **Contact:** At least one method required
- **Description:** Max 500 characters

### Status Lifecycle
```
OPEN → IN_PROGRESS → CLOSED
```

### Timezone Handling
All timestamps in IST (Asia/Kolkata):
```
2025-12-27T15:30:45+05:30
```

---

## Production Deployment

1. **Set up web server** (Apache/Nginx)
2. **Configure HTTPS** (SSL certificate required for production)
3. **Create institutional email** (e.g., guesthouse@iiith.ac.in)
4. **Get Gmail App Password** or configure SMTP
5. **Sign up for SMS gateway** (MSG91 recommended for India)
6. **Update config.php** with production credentials
7. **Set demo_mode to false**
8. **Generate QR codes** with production URL
9. **Print and deploy** QR codes in rooms
10. **Train staff** on admin dashboard

---

## Security Considerations

- OTPs hashed with SHA-256
- Single-use OTP tokens
- 10-minute OTP expiration
- Config.php excluded from version control
- Input sanitization on all forms
- POST-Redirect-GET prevents resubmission
- Readonly room fields when QR-accessed
- Approval workflow for force closures
- Audit trails in JSON storage

---

## Future Enhancements

- [ ] MySQL database migration (schema provided)
- [ ] Complaint analytics dashboard
- [ ] Guest complaint history lookup
- [ ] Mobile app for admin panel
- [ ] Real-time notifications (WebSockets/Push)
- [ ] Image upload for complaints
- [ ] Multi-language support
- [ ] Integration with IIITH portal SSO

---