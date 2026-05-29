====================================================================
  COMMUNITY RESOURCE MANAGER SYSTEM
  PHP + MySQL | XAMPP-Ready
====================================================================

REQUIREMENTS:
  - XAMPP (Apache + MySQL + PHP 7.4+)
  - Browser (Chrome, Firefox, Edge)

====================================================================
INSTALLATION STEPS
====================================================================

1. COPY FILES
   Copy the entire "community-resource-manager" folder into:
   C:\xampp\htdocs\          (Windows)
   /Applications/XAMPP/htdocs/  (Mac)
   /opt/lampp/htdocs/            (Linux)

2. START XAMPP
   Open XAMPP Control Panel
   Start: Apache  ✓
   Start: MySQL   ✓

3. IMPORT DATABASE
   Open browser → http://localhost/phpmyadmin
   Click "New" → Create database: community_resource_manager
   Click "Import" → Browse → select: database.sql
   Click "Go" to import

4. CONFIGURE DATABASE
   Open: includes/db.php
   Update if needed:
     DB_HOST  = 'localhost'
     DB_USER  = 'root'
     DB_PASS  = ''  (leave empty for default XAMPP)
     DB_NAME  = 'community_resource_manager'

5. UPDATE BASE URL
   Open: includes/db.php
   Change BASE_URL to match your setup:
     define('BASE_URL', 'http://localhost/community-resource-manager/');

6. OPEN THE WEBSITE
   http://localhost/community-resource-manager/

====================================================================
DEFAULT CREDENTIALS
====================================================================

  ADMIN ACCOUNT:
    Email:    admin@crm.local
    Password: [set a strong password in db.php AFTER updating the
               hash in the users table via phpMyAdmin]

  CLIENT ACCOUNTS (demo):
    Email:    amina@example.com
    Email:    james@example.com

  NOTE: The password hash in the database is for demo purposes.
        Use phpMyAdmin to update passwords after installation.
        To generate a proper hash, run this PHP snippet:
          echo password_hash('YourPassword@123', PASSWORD_BCRYPT);

====================================================================
FEATURES
====================================================================

CLIENT FEATURES:
  ✓ Register & Login (with form validation)
  ✓ Browse Services (with dropdown filter by category)
  ✓ Browse Resources (with availability status)
  ✓ Book Services & Resources (with cost estimate)
  ✓ View Own Bookings & Status (pending/approved/rejected)
  ✓ Payments & Dues Tracking
  ✓ Real-time Notifications
  ✓ Profile Management + Password Change
  ✓ English / Kiswahili Language Switch

ADMIN FEATURES:
  ✓ Admin Dashboard with stats
  ✓ Approve / Reject Bookings (with notification to client)
  ✓ Add / Edit / Delete Services
  ✓ Add / Edit / Delete Resources
  ✓ Add / Delete Users (with suspend/activate)
  ✓ Manage Service Providers
  ✓ Generate & Save Reports
  ✓ Send Feedback to Clients
  ✓ Conflict Detection for multiple resource requests
  ✓ Activity Log

SECURITY:
  ✓ Passwords hashed with bcrypt (cost 12)
  ✓ PDO prepared statements (SQL injection prevention)
  ✓ CSRF token protection on all forms
  ✓ Input validation & sanitization
  ✓ Session security (httponly, strict mode)
  ✓ .htaccess protection for sensitive files
  ✓ Role-based access control (client vs admin)

====================================================================
FILE STRUCTURE
====================================================================

  index.php              → Home page
  login.php              → Sign in
  register.php           → Create account
  logout.php             → Sign out
  dashboard.php          → Client dashboard
  services.php           → Browse & book services
  resources.php          → Browse & book resources
  my-bookings.php        → My bookings & requests
  payments.php           → Payments & dues
  notifications.php      → Notifications
  profile.php            → Account settings
  lang.php               → Language switcher

  admin/
    index.php            → Admin dashboard
    bookings.php         → Approve/reject bookings
    services.php         → Manage services
    resources.php        → Manage resources
    users.php            → Manage users
    providers.php        → Manage providers
    reports.php          → Reports
    feedback.php         → Send feedback to clients

  includes/
    db.php               → Database config
    functions.php        → Core helper functions
    header.php           → Page header
    footer.php           → Page footer
    lang/en.php          → English strings
    lang/sw.php          → Kiswahili strings

  css/style.css          → All styles
  js/main.js             → All JavaScript
  database.sql           → Full database schema + seed data
  .htaccess              → Apache security config

====================================================================
SUPPORT
====================================================================

  For issues, check:
  1. XAMPP error logs: C:\xampp\apache\logs\error.log
  2. PHP display_errors: set to On temporarily in php.ini
  3. Ensure database is imported correctly

====================================================================
