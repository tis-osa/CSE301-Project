CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'organizer', 'admin') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- T2: venues and events (US-02). Later tasks add columns for approval comments and capacity.
CREATE TABLE IF NOT EXISTS venues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(50) NOT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    venue_id INT NOT NULL,
    organizer_id INT NOT NULL,
    status ENUM('PENDING_APPROVAL', 'OPEN', 'REJECTED', 'CANCELLED', 'ARCHIVED') NOT NULL DEFAULT 'PENDING_APPROVAL',
    capacity INT NULL, -- T7: how many students can STA (save) it, NULL = no limit
    -- T5: DRAFT until the organizer publishes it, PENDING_APPROVAL until the admin decides
    status ENUM('DRAFT', 'PENDING_APPROVAL', 'OPEN', 'REJECTED', 'CANCELLED', 'ARCHIVED') NOT NULL DEFAULT 'DRAFT',
    rejection_comment VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (venue_id) REFERENCES venues(id),
    FOREIGN KEY (organizer_id) REFERENCES users(id),
    INDEX idx_status_date (status, event_date)
) ENGINE=InnoDB;

-- T6: events a student saved to their calendar (US-04) and their notifications (US-05).
-- The primary key stops the same event being saved twice (US-04 AC2).
CREATE TABLE IF NOT EXISTS saved_events (
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    -- T7: CONFIRMED has a place, WAITLIST waits in saved_at order (to the microsecond)
    status ENUM('CONFIRMED', 'WAITLIST') NOT NULL DEFAULT 'CONFIRMED',
    saved_at TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6),
    reminded_at DATETIME NULL,
    PRIMARY KEY (user_id, event_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NULL,
    message VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL,
    INDEX idx_user_read (user_id, read_at)
) ENGINE=InnoDB;