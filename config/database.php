<?php
// config/database.php
// Database configuration and connection

if (!defined('BASE_URL')) {
    define('BASE_URL', '/wowahh/');
}

// Local XAMPP database (change these back when deploying to InfinityFree)
$host = 'localhost';
$dbname = 'egradepro';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// ============================================================
// CORE DATABASE FUNCTIONS
// ============================================================

/**
 * Execute a query with prepared statements
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for prepared statement
 * @return PDOStatement|false Returns statement object or false on error
 */
function executeQuery($sql, $params = []) {
    global $db;
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch(PDOException $e) {
        error_log("Database Error (executeQuery): " . $e->getMessage() . " - SQL: $sql");
        return false;
    }
}

/**
 * Get single record from database
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for prepared statement
 * @return array|null Returns associative array or null if no record found
 */
function getRecord($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    if ($stmt) {
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return null;
}

/**
 * Get multiple records from database
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for prepared statement
 * @return array Returns array of records (empty if none)
 */
function getRecords($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    if ($stmt) {
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    return [];
}

/**
 * Insert record and return last insert ID
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for prepared statement
 * @return int|false Returns last insert ID or false on error
 */
function insertRecord($sql, $params = []) {
    global $db;
    $stmt = executeQuery($sql, $params);
    if ($stmt) {
        return $db->lastInsertId();
    }
    return false;
}

/**
 * Update record and return number of affected rows
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for prepared statement
 * @return int|false Returns number of affected rows or false on error
 */
function updateRecord($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    if ($stmt) {
        return $stmt->rowCount();
    }
    return false;
}

/**
 * Delete record and return number of affected rows
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for prepared statement
 * @return int|false Returns number of affected rows or false on error
 */
function deleteRecord($sql, $params = []) {
    return updateRecord($sql, $params);
}

/**
 * Get count of records in a table
 * @param string $table Table name
 * @param string $where WHERE clause (without the word "WHERE")
 * @param array $params Parameters for prepared statement
 * @return int Returns count
 */
function getCount($table, $where = '', $params = []) {
    $sql = "SELECT COUNT(*) as total FROM $table";
    if ($where) {
        $sql .= " WHERE $where";
    }
    $result = getRecord($sql, $params);
    return $result ? (int)$result['total'] : 0;
}

// ============================================================
// SECURITY & HELPER FUNCTIONS
// ============================================================

/**
 * Sanitize input to prevent XSS
 * @param string|array $input Input to sanitize
 * @return string|array Sanitized input
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Hash password using bcrypt
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password against hash
 * @param string $password Plain text password
 * @param string $hash Hashed password
 * @return bool True if match, false otherwise
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// ============================================================
// CSRF TOKEN FUNCTIONS
// ============================================================

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool True if valid, false otherwise
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token
 * @return string CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// ============================================================
// ACTIVITY LOGGING
// ============================================================

/**
 * Log user activity
 * @param int $userId User ID
 * @param string $module Module name
 * @param string $action Action performed
 * @param string|array $details Additional details
 * @param string|null $ipAddress IP address (optional)
 * @return bool True on success, false on failure
 */
function logActivity($userId, $module, $action, $details = null, $ipAddress = null) {
    global $db;
    
    try {
        // Get IP address if not provided
        if ($ipAddress === null) {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }
        
        // Get user agent
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Convert details to JSON if array
        if (is_array($details)) {
            $details = json_encode($details);
        }
        
        // Use existing column names: log_id, description, created_at
        $query = "INSERT INTO activity_logs (user_id, module, action, description, ip_address, user_agent, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $db->prepare($query);
        $stmt->execute([$userId, $module, $action, $details, $ipAddress, $userAgent]);
        
        return true;
    } catch (PDOException $e) {
        // Fallback to error log if DB insert fails
        error_log("Activity Log Error: " . $e->getMessage());
        error_log("User: $userId, Module: $module, Action: $action");
        return false;
    }
}

// ============================================================
// ADDITIONAL HELPER FUNCTIONS
// ============================================================

/**
 * Check if a record exists
 * @param string $table Table name
 * @param string $where WHERE clause (without the word "WHERE")
 * @param array $params Parameters for prepared statement
 * @return bool True if exists, false otherwise
 */
function recordExists($table, $where, $params = []) {
    $count = getCount($table, $where, $params);
    return $count > 0;
}

/**
 * Get single value from database
 * @param string $sql SQL query with placeholders
 * @param array $params Parameters for prepared statement
 * @return mixed|null Returns value or null
 */
function getValue($sql, $params = []) {
    $result = getRecord($sql, $params);
    if ($result) {
        return reset($result);
    }
    return null;
}

/**
 * Begin transaction
 */
function beginTransaction() {
    global $db;
    return $db->beginTransaction();
}

/**
 * Commit transaction
 */
function commitTransaction() {
    global $db;
    return $db->commit();
}

/**
 * Rollback transaction
 */
function rollbackTransaction() {
    global $db;
    return $db->rollBack();
}

/**
 * Escape string for LIKE queries
 * @param string $string String to escape
 * @return string Escaped string
 */
function escapeLike($string) {
    return str_replace(['%', '_'], ['\%', '\_'], $string);
}

/**
 * Get current timestamp
 * @return string Current timestamp in Y-m-d H:i:s format
 */
function getCurrentTimestamp() {
    return date('Y-m-d H:i:s');
}

/**
 * Format date for display
 * @param string $date Date string
 * @param string $format Format (default: 'M d, Y')
 * @return string Formatted date
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date)) {
        return '';
    }
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

/**
 * Get school name from settings
 * @return string School name
 */
function getSchoolName() {
    $setting = getRecord("SELECT setting_value FROM system_settings WHERE setting_key = 'school_name'");
    return $setting ? $setting['setting_value'] : 'Imelda Integrated Secondary School';
}

// ============================================================
// INITIALIZATION: CREATE DEFAULT TABLES IF NOT EXISTS
// ============================================================

// Create subjects table if not exists
$create_subjects = "
CREATE TABLE IF NOT EXISTS subjects (
    subject_id INT AUTO_INCREMENT PRIMARY KEY,
    subject_code VARCHAR(20) NOT NULL UNIQUE,
    subject_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
executeQuery($create_subjects);

// Create teacher_subjects table if not exists
$create_teacher_subjects = "
CREATE TABLE IF NOT EXISTS teacher_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    subject_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_teacher_subject (teacher_id, subject_id)
)";
executeQuery($create_teacher_subjects);

// Create activity_logs table if not exists (optional)
$create_activity_logs = "
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    module VARCHAR(50),
    action VARCHAR(100),
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
)";
executeQuery($create_activity_logs);

// Insert default subjects if table is empty
$subject_count = getCount('subjects');
if ($subject_count == 0) {
    $default_subjects = [
        ['MATH101', 'General Mathematics'],
        ['MATH102', 'Statistics and Probability'],
        ['ENG101', 'English for Academic Purposes'],
        ['ENG102', 'Creative Writing'],
        ['SCI101', 'General Biology'],
        ['SCI102', 'General Chemistry'],
        ['FIL101', 'Komunikasyon at Pananaliksik'],
        ['FIL102', 'Pagbasa at Pagsusuri'],
        ['AP101', 'Philippine Politics and Governance'],
        ['AP102', 'Understanding Culture, Society and Politics'],
        ['TLE101', 'Computer Systems Servicing'],
        ['MAPEH101', 'Music and Arts'],
        ['PE101', 'Physical Education and Health']
    ];
    
    foreach ($default_subjects as $subject) {
        executeQuery("INSERT IGNORE INTO subjects (subject_code, subject_name) VALUES (?, ?)", $subject);
    }
}

// Create roles table if not exists (for auth)
$create_roles = "
CREATE TABLE IF NOT EXISTS roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
executeQuery($create_roles);

// Insert default roles
$role_count = getCount('roles');
if ($role_count == 0) {
    executeQuery("INSERT IGNORE INTO roles (role_name) VALUES ('Administrator')");
    executeQuery("INSERT IGNORE INTO roles (role_name) VALUES ('Teacher')");
    executeQuery("INSERT IGNORE INTO roles (role_name) VALUES ('Student')");
}
