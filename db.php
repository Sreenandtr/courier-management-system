<?php
// db.php - Database connection
// Update these values or set environment variables (DB_HOST, DB_USER, DB_PASS, DB_NAME)
$DB_HOST = getenv('DB_HOST') ?: '127.0.0.1';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '';
$DB_NAME = getenv('DB_NAME') ?: 'courier';

// Connect to MySQL server (without selecting DB to avoid failures if DB not created)
$conn = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS);
if (!$conn) {
    error_log('DB connection error: ' . mysqli_connect_error());
    // leave $conn as false so calling code can detect and handle gracefully
    $conn = false;
} else {
    // Try selecting the database; if it doesn't exist, log a message but keep connection
    if (!@mysqli_select_db($conn, $DB_NAME)) {
        error_log("Database '{$DB_NAME}' not selected. Create the database or update db.php.");
    }
}


    /**
     * Ensure branches table exists with expected columns.
     * This is a safe CREATE TABLE IF NOT EXISTS so it won't overwrite existing data.
     */
    function ensure_branches_table($conn) {
            if (!$conn) return false;
            // Create table if missing
            $create = "CREATE TABLE IF NOT EXISTS branches (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(150) NOT NULL,
                phone VARCHAR(40) DEFAULT NULL,
                email VARCHAR(150) DEFAULT NULL,
                address TEXT DEFAULT NULL,
                city VARCHAR(120) DEFAULT NULL,
                state VARCHAR(120) DEFAULT NULL,
                pincode VARCHAR(30) DEFAULT NULL,
                country VARCHAR(80) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            @mysqli_query($conn, $create);

            // Ensure expected columns exist (safe ALTER TABLE if necessary)
            $expected = [
                'phone' => "VARCHAR(40) DEFAULT NULL",
                'email' => "VARCHAR(150) DEFAULT NULL",
                'address' => "TEXT DEFAULT NULL",
                'city' => "VARCHAR(120) DEFAULT NULL",
                'state' => "VARCHAR(120) DEFAULT NULL",
                'pincode' => "VARCHAR(30) DEFAULT NULL",
                'country' => "VARCHAR(80) DEFAULT NULL",
                'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
            ];

            foreach ($expected as $col => $definition) {
                $res = @mysqli_query($conn, "SHOW COLUMNS FROM branches LIKE '" . mysqli_real_escape_string($conn, $col) . "'");
                if (!$res || mysqli_num_rows($res) === 0) {
                    // Column missing, attempt to add
                    $alter = "ALTER TABLE branches ADD COLUMN `" . $col . "` " . $definition;
                    @mysqli_query($conn, $alter);
                }
            }

            return true;
    }

    /**
     * Ensure employees table exists. This stores employee metadata linked to users.
     */
    function ensure_employees_table($conn) {
        if (!$conn) return false;
        $sql = "CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            branch_id INT DEFAULT NULL,
            fullname VARCHAR(200) DEFAULT NULL,
            phone VARCHAR(40) DEFAULT NULL,
            active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        @mysqli_query($conn, $sql);

        // Ensure 'active' column exists
        $res = @mysqli_query($conn, "SHOW COLUMNS FROM employees LIKE 'active'");
        if (!$res || mysqli_num_rows($res) === 0) {
            @mysqli_query($conn, "ALTER TABLE employees ADD COLUMN `active` TINYINT(1) DEFAULT 1");
        }
        // Ensure fullname exists
        $res = @mysqli_query($conn, "SHOW COLUMNS FROM employees LIKE 'fullname'");
        if (!$res || mysqli_num_rows($res) === 0) {
            @mysqli_query($conn, "ALTER TABLE employees ADD COLUMN `fullname` VARCHAR(200) DEFAULT NULL");
        }
        return true;
    }

    /**
     * Ensure users table exists (for admin/user/employee accounts)
     */
    function ensure_users_table($conn) {
        if (!$conn) return false;
        $sql = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(200) NOT NULL,
            email VARCHAR(200) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        @mysqli_query($conn, $sql);

        // ensure email column exists
        $res = @mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'email'");
        if (!$res || mysqli_num_rows($res) === 0) {
            @mysqli_query($conn, "ALTER TABLE users ADD COLUMN email VARCHAR(200) NOT NULL");
        }

        // Remove phone column from users table if it exists (we store phone in employees table)
        $res = @mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'phone'");
        if ($res && mysqli_num_rows($res) > 0) {
            @mysqli_query($conn, "ALTER TABLE users DROP COLUMN `phone`");
        }

        // Remove branch_id from users table if it exists
        $res = @mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'branch_id'");
        if ($res && mysqli_num_rows($res) > 0) {
            @mysqli_query($conn, "ALTER TABLE users DROP COLUMN `branch_id`");
        }

        return true;
    }

    /**
     * Ensure parcels table exists with basic columns used by the app
     */
    function ensure_parcels_table($conn) {
        if (!$conn) return false;
        $sql = "CREATE TABLE IF NOT EXISTS parcels (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tracking_id VARCHAR(120) DEFAULT NULL,
            user_id INT DEFAULT NULL,
            branch_from INT DEFAULT NULL,
            branch_to INT DEFAULT NULL,
            status VARCHAR(80) DEFAULT NULL,
            recipient_name VARCHAR(200) DEFAULT NULL,
            recipient_phone VARCHAR(60) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        @mysqli_query($conn, $sql);

        $expected = [
            'tracking_id' => "VARCHAR(120) DEFAULT NULL",
            'user_id' => "INT DEFAULT NULL",
            'branch_from' => "INT DEFAULT NULL",
            'branch_to' => "INT DEFAULT NULL",
            'status' => "VARCHAR(80) DEFAULT NULL",
            'recipient_name' => "VARCHAR(200) DEFAULT NULL",
            'recipient_phone' => "VARCHAR(60) DEFAULT NULL",
            'sender_name' => "VARCHAR(200) DEFAULT NULL",
            'sender_phone' => "VARCHAR(60) DEFAULT NULL",
            'sender_address' => "TEXT DEFAULT NULL",
            'sender_city' => "VARCHAR(120) DEFAULT NULL",
            'sender_state' => "VARCHAR(120) DEFAULT NULL",
            'sender_pincode' => "VARCHAR(30) DEFAULT NULL",
            'recipient_address' => "TEXT DEFAULT NULL",
            'recipient_city' => "VARCHAR(120) DEFAULT NULL",
            'recipient_state' => "VARCHAR(120) DEFAULT NULL",
            'recipient_pincode' => "VARCHAR(30) DEFAULT NULL",
            'description' => "TEXT DEFAULT NULL",
            'weight' => "VARCHAR(60) DEFAULT NULL",
            'dim_length' => "VARCHAR(60) DEFAULT NULL",
            'dim_width' => "VARCHAR(60) DEFAULT NULL",
            'dim_height' => "VARCHAR(60) DEFAULT NULL",
            'price' => "VARCHAR(60) DEFAULT NULL",
            'created_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
        ];
        foreach ($expected as $col => $def) {
            $res = @mysqli_query($conn, "SHOW COLUMNS FROM parcels LIKE '" . mysqli_real_escape_string($conn,$col) . "'");
            if (!$res || mysqli_num_rows($res) === 0) {
                @mysqli_query($conn, "ALTER TABLE parcels ADD COLUMN `" . $col . "` " . $def);
            }
        }
        return true;
    }

    /**
     * Ensure complaints table exists
     */
    function ensure_complaints_table($conn) {
        if (!$conn) return false;
        $sql = "CREATE TABLE IF NOT EXISTS complaints (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            name VARCHAR(200) DEFAULT NULL,
            email VARCHAR(200) DEFAULT NULL,
            subject VARCHAR(255) DEFAULT NULL,
            message TEXT DEFAULT NULL,
            status VARCHAR(80) DEFAULT 'open',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        @mysqli_query($conn, $sql);

        // Ensure name and email columns exist for backwards compatibility
        $cols = [
            'name' => "VARCHAR(200) DEFAULT NULL",
            'email' => "VARCHAR(200) DEFAULT NULL",
            'subject' => "VARCHAR(255) DEFAULT NULL",
            'message' => "TEXT DEFAULT NULL",
            'status' => "VARCHAR(80) DEFAULT 'open'",
        ];
        foreach ($cols as $col => $def) {
            $res = @mysqli_query($conn, "SHOW COLUMNS FROM complaints LIKE '" . mysqli_real_escape_string($conn, $col) . "'");
            if (!$res || mysqli_num_rows($res) === 0) {
                @mysqli_query($conn, "ALTER TABLE complaints ADD COLUMN `" . $col . "` " . $def);
            }
        }

        return true;
    }

    /**
     * Ensure all expected tables exist. Safe to call on every request.
     */
    function ensure_all_tables($conn) {
        if (!$conn) return false;
        ensure_users_table($conn);
        ensure_branches_table($conn);
        ensure_employees_table($conn);
        ensure_parcels_table($conn);
        ensure_complaints_table($conn);
        return true;
    }
?>
