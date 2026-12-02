CREATE TABLE users (
    user_id        INT AUTO_INCREMENT PRIMARY KEY,
    user_email     VARCHAR(100) NOT NULL,
    user_username  VARCHAR(30)  NOT NULL,
    user_fullname  VARCHAR(100) NOT NULL,
    user_password  VARCHAR(255) NOT NULL,
    user_role      ENUM('admin','manager','user') NOT NULL DEFAULT 'user',
    user_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_email (user_email),
    UNIQUE KEY uq_user_username (user_username)
) ENGINE=InnoDB;

CREATE table activity logs (

     activity_log_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 VARCHAR(50)  DEFAULT NULL,
    user_email              VARCHAR(100) DEFAULT NULL,
    activity_log_action     VARCHAR(60)  NOT NULL,
    activity_log_status     ENUM('success','failed') DEFAULT 'success',
    activity_log_ip_address VARCHAR(45)  DEFAULT NULL,
    activity_log_user_agent VARCHAR(255) DEFAULT NULL,
    activity_log_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_sessions (
    session_id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id               INT NOT NULL,
    session_start         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    session_last_activity DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    session_end           DATETIME DEFAULT NULL,
    session_duration      INT DEFAULT NULL,
    CONSTRAINT fk_user_sessions_user_id FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE waste_categories (
    category_id            INT AUTO_INCREMENT PRIMARY KEY,
    category_name          VARCHAR(30) NOT NULL UNIQUE,
    category_points_per_kg INT NOT NULL DEFAULT 10,
    category_created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


CREATE TABLE disposals (
    disposal_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL,
    category_id         INT NOT NULL,
    disposal_weight     DECIMAL(8,2) NOT NULL,
    disposal_points     INT NOT NULL,
    recorded_by         INT DEFAULT NULL,
    disposal_status     ENUM('valid','voided') NOT NULL DEFAULT 'valid',
    disposal_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_disposal_user (user_id),
    INDEX idx_disposal_status (disposal_status),
    CONSTRAINT fk_disposal_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_disposal_category FOREIGN KEY (category_id)
        REFERENCES waste_categories(category_id),
    CONSTRAINT fk_disposal_recorder FOREIGN KEY (recorded_by)
        REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- SEED DATA ------------------------------------------------------------
INSERT INTO waste_categories (category_name, category_points_per_kg) VALUES
    ('Paper', 5), ('Plastic', 10), ('Metal', 15);

-- GREENGAIN123--------
INSERT INTO users (user_email, user_username, user_fullname, user_password, user_role) VALUES
    ('admin@greengain.test',   'admin',   'System Admin',  '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'admin'),
    ('manager@greengain.test', 'manager', 'Collection Manager', '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'manager'),
    ('user@greengain.test',    'user',    'Demo User',     '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'user'),
    

    INSERT INTO disposals (user_id, category_id, disposal_weight, disposal_points, recorded_by) VALUES
    (3, 1, 2.50, 13, 2), (3, 2, 1.20, 12, 2),
    (4, 1, 6.00, 30, 2), (4, 2, 4.50, 45, 2), (4, 3, 2.00, 30, 2),
    (5, 2, 3.00, 30, 2), (5, 3, 1.50, 23, 2),
    (6, 1, 4.00, 20, 2), (6, 3, 3.00, 45, 2),
    (7, 1, 1.00,  5, 2);
