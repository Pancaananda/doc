# Server Error Logging System

## Overview
Custom error logging system untuk production deployment yang menyimpan semua error dan login attempts ke file log terpisah.

## File Structure

```
doc/
├── logs/
│   ├── .htaccess                    # Protect logs folder
│   ├── error_log.txt                # All PHP errors
│   ├── login_attempts.txt           # Login attempt history
│   └── *.bak                        # Backup log files (auto-rotated)
├── core/
│   └── error_handler.php            # Custom error handler
└── modules/
    └── view_logs.php                # Admin interface untuk view logs
```

## Features

### 1. Custom Error Handler (`core/error_handler.php`)
- **Comprehensive Error Logging**: Menangkap semua PHP errors (E_ALL)
- **Exception Handler**: Menangkap uncaught exceptions
- **Shutdown Handler**: Menangkap fatal errors
- **Auto Log Rotation**: Automatically rotates logs > 5MB
- **Backup Management**: Keeps last 5 backup files
- **Production Ready**: Display errors OFF, logging ON

### 2. Error Log File (`logs/error_log.txt`)
Format:
```
[2025-12-29 14:30:45] [ERROR] [login.php:85] Undefined variable: user
[2025-12-29 14:31:20] [WARNING] [database.php:12] mysqli_connect(): Access denied
[2025-12-29 14:32:10] [FATAL] [admin.php:150] Call to undefined function getData()
[2025-12-29 14:33:05] [INFO] [192.168.1.100] POST /doc/login
```

### 3. Login Attempts Log (`logs/login_attempts.txt`)
Format:
```
[2025-12-29 14:30:45] [192.168.1.100] [admin] [SUCCESS] Login successful
[2025-12-29 14:31:20] [192.168.1.101] [hacker] [FAILED] User not found
[2025-12-29 14:32:10] [192.168.1.102] [admin] [FAILED] Invalid password
[2025-12-29 14:33:05] [192.168.1.103] [spammer] [BLOCKED] Rate limit exceeded
[2025-12-29 14:34:15] [192.168.1.104] [newuser] [PENDING] Account pending approval
```

### 4. Log Viewer Interface (`/doc/view-logs`)
- View error logs dan login attempts
- Filter by number of lines (50, 100, 500, 1000)
- Download full log files
- Clear logs with automatic backup
- Real-time refresh
- Responsive design

## Usage

### 1. Automatic Error Logging
Semua file PHP yang include `error_handler.php` akan automatically log semua errors:

```php
<?php
// Load custom error handler for production
require_once __DIR__ . '/../core/error_handler.php';

// Your code here...
// All errors will be logged automatically
```

### 2. Manual Login Attempt Logging
Untuk log login attempts secara manual:

```php
<?php
// Log successful login
logLoginAttempt($username, 'SUCCESS', 'Login successful');

// Log failed login
logLoginAttempt($username, 'FAILED', 'Invalid password');

// Log rate limit block
logLoginAttempt($username, 'BLOCKED', 'Rate limit exceeded');

// Log pending account
logLoginAttempt($username, 'PENDING', 'Account pending approval');
```

### 3. Manual Error Logging
Untuk log errors secara manual:

```php
<?php
// Log custom error
trigger_error("Custom error message", E_USER_ERROR);

// Or use error_log
error_log("Custom log message");
```

### 4. Viewing Logs
Access log viewer (Admin only):
- URL: `https://yourdomain.com/doc/view-logs`
- Requires: `manage_users` permission
- Features:
  - Switch between Error Log dan Login Attempts
  - Select number of lines to display
  - Download full logs
  - Clear logs (with backup)

## Security Features

### 1. Protected Logs Directory
File `.htaccess` di folder `logs/` mencegah direct access dari browser:
```apache
Order deny,allow
Deny from all
```

### 2. IP Address Logging
- Logs real IP address
- Handles proxy headers (X-Forwarded-For, etc.)
- Prevents IP spoofing

### 3. Rate Limiting Integration
- Tracks failed login attempts
- Automatic blocking after 5 failed attempts
- 15-minute cooldown period

### 4. Automatic Log Rotation
- Prevents log files from growing too large
- Keeps last 5 backup files
- Automatic cleanup of old backups

## Production Deployment

### 1. Set Proper Permissions
```bash
# Give write permission to logs folder
chmod 755 logs
chmod 644 logs/*.txt

# Make sure Apache/PHP can write
chown www-data:www-data logs
chown www-data:www-data logs/*.txt
```

### 2. .htaccess Configuration
Ensure `.htaccess` in logs folder:
```apache
Order deny,allow
Deny from all
```

### 3. PHP Configuration
Error handler automatically sets:
```php
ini_set('display_errors', '0');     // Don't show errors to users
ini_set('log_errors', '1');         // Log errors
error_reporting(E_ALL);              // Log all errors
```

### 4. Monitor Logs Regularly
- Check error logs daily
- Review failed login attempts
- Monitor for security threats
- Investigate repeated errors

## Maintenance

### 1. Manual Log Rotation
```bash
cd logs
mv error_log.txt error_log.txt.$(date +%Y%m%d).bak
touch error_log.txt
chmod 644 error_log.txt
```

### 2. Clear Old Backups
```bash
cd logs
find . -name "*.bak" -mtime +30 -delete
```

### 3. Archive Old Logs
```bash
cd logs
tar -czf logs_backup_$(date +%Y%m%d).tar.gz *.txt
mv logs_backup_*.tar.gz /path/to/backup/
```

### 4. Analyze Login Patterns
```bash
# Count failed logins per IP
grep "FAILED" logs/login_attempts.txt | awk '{print $2}' | sort | uniq -c | sort -nr

# Count blocked IPs
grep "BLOCKED" logs/login_attempts.txt | awk '{print $2}' | sort | uniq -c | sort -nr

# Recent successful logins
grep "SUCCESS" logs/login_attempts.txt | tail -20
```

## Troubleshooting

### 1. Logs Not Writing
```bash
# Check folder permissions
ls -la logs/

# Check file permissions
ls -la logs/*.txt

# Test write permission
touch logs/test.txt
rm logs/test.txt
```

### 2. Logs Growing Too Large
- Automatic rotation at 5MB should prevent this
- If still growing, check rotation function
- Manually rotate if needed

### 3. Can't Access Log Viewer
- Check user has `manage_users` permission
- Check session is valid
- Check file paths in view_logs.php

### 4. Errors Not Being Logged
- Check if error_handler.php is included at top of file
- Check PHP error_reporting setting
- Test with trigger_error()

## Best Practices

1. **Always Load Error Handler First**
   ```php
   <?php
   // FIRST LINE after <?php
   require_once __DIR__ . '/../core/error_handler.php';
   ```

2. **Log Important Actions**
   ```php
   // Log user actions for audit trail
   logLoginAttempt($username, $status, $message);
   logActivity($action, $details);
   ```

3. **Handle Exceptions**
   ```php
   try {
       // Risky operation
   } catch (Exception $e) {
       error_log("Error: " . $e->getMessage());
       // User-friendly message
   }
   ```

4. **Review Logs Regularly**
   - Daily for error patterns
   - Weekly for security threats
   - Monthly for storage cleanup

5. **Keep Backups**
   - Regular backup of log files
   - Store off-server
   - Keep for compliance requirements

## Admin Navigation Link

Add to admin menu in `includes/header.php`:
```php
<?php if (hasPermission('manage_users')): ?>
    <a href="/doc/view-logs" class="nav-link">
        <i class="fas fa-file-alt"></i> Server Logs
    </a>
<?php endif; ?>
```

## Summary

Error logging system ini provides:
- ✅ Comprehensive error logging
- ✅ Login attempt tracking
- ✅ Automatic log rotation
- ✅ Admin interface untuk viewing
- ✅ Security protection
- ✅ Production ready
- ✅ Easy to maintain

Semua errors akan automatically logged, dan admin dapat monitor through web interface.
