-- This file contains the SQL schema for your database.
-- It will be updated as you provide new code snippets.

-- Create and use the new database.
CREATE DATABASE lgu_emergency_system;
USE lgu_emergency_system;

-- Schema for the 'users' table, based on the login script.
-- This table stores user authentication and role information.
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL,
    full_name VARCHAR(255) -- New column for the user's full name.
);

-- Schema for the 'incidents' table, used for tracking active incidents.
-- It includes a status and a timestamp for reporting.
CREATE TABLE incidents (
    incident_id INT AUTO_INCREMENT PRIMARY KEY,
    status VARCHAR(50) NOT NULL, -- e.g., 'active', 'resolved'
    reported_at DATETIME NOT NULL
);

-- Schema for the 'messages' table, used for tracking sent messages.
-- This table appears to be a general message log, possibly for direct messages.
CREATE TABLE messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    sent_at DATETIME NOT NULL,
    message_content TEXT
);

-- Schema for the 'citizen_subscriptions' table, used to track citizens who have subscribed.
-- It includes a subscription status and a creation timestamp.
CREATE TABLE citizen_subscriptions (
    subscription_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    subscribed BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Schema for the 'alerts' table, which now includes new columns for the message composer
-- and a new column for manual category overrides.
-- 'message' column stores the content of the alert, and 'created_by' links it to the user.
CREATE TABLE alerts (
    alert_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    category VARCHAR(100),
    region VARCHAR(100),
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    manual_category_id INT,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- New schema for the 'alert_delivery' table, which tracks the status of each notification
-- sent to each recipient across different channels.
CREATE TABLE alert_delivery (
    delivery_id INT AUTO_INCREMENT PRIMARY KEY,
    alert_id INT NOT NULL,
    user_id INT NOT NULL,
    channel VARCHAR(50) NOT NULL,
    status VARCHAR(50) NOT NULL, -- e.g., 'Pending', 'Delivered', 'Failed'
    delivered_at DATETIME,
    FOREIGN KEY (alert_id) REFERENCES alerts(alert_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- New schema for the 'system_settings' table, used to store key-value pairs for
-- system-wide configurations like integrations and language.
CREATE TABLE system_settings (
    setting_key VARCHAR(255) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
);

-- New schema for the 'alert_zones' table, to store different geographical zones
-- for targeted alerts.
CREATE TABLE alert_zones (
    zone_id INT AUTO_INCREMENT PRIMARY KEY,
    zone_name VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- New schema for the 'categories' table, which holds a dictionary of alert categories.
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    created_at DATETIME NOT NULL
);

-- New schema for the 'severity_rules' table, which stores conditions for
-- automatically assigning severity levels to alerts.
CREATE TABLE severity_rules (
    rule_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    condition_text TEXT NOT NULL,
    severity_level VARCHAR(50) NOT NULL,
    created_by INT,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(category_id),
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- New schema for the 'sources' table, which stores the origins of incoming alerts.
CREATE TABLE sources (
    source_id INT AUTO_INCREMENT PRIMARY KEY,
    source_name VARCHAR(255) NOT NULL,
    created_by INT,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- New schema for the 'incoming_alerts' table, which stores raw alerts
-- received from external sources before they are processed.
CREATE TABLE incoming_alerts (
    incoming_alert_id INT AUTO_INCREMENT PRIMARY KEY,
    source_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_id) REFERENCES sources(source_id)
);

-- New schema for the 'channel_config' table, which stores configuration
-- for various communication channels.
CREATE TABLE channel_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sms_api_key VARCHAR(255),
    fb_api_token VARCHAR(255),
    other_channels VARCHAR(255)
);

-- New schema for the 'citizen_reports' table, which stores reports submitted by citizens.
-- It includes a foreign key to the 'users' table for staff assignment.
CREATE TABLE citizen_reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    channel VARCHAR(255),
    message TEXT NOT NULL,
    citizen_name VARCHAR(255),
    location VARCHAR(255), -- New column for the report's location.
    received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_to INT,
    FOREIGN KEY (assigned_to) REFERENCES users(user_id)
);

-- New schema for the 'input_channels' table, which tracks the status of
-- different input channels (e.g., website form, app, etc.).
CREATE TABLE input_channels (
    channel_name VARCHAR(255) PRIMARY KEY,
    enabled BOOLEAN NOT NULL DEFAULT FALSE
);

-- New schema for the 'responses' table, which stores responses sent to citizen reports.
-- It includes a foreign key to the 'users' table for the sender and to 'citizen_reports' for the original message.
CREATE TABLE responses (
    response_id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    response_text TEXT NOT NULL,
    sent_by INT NOT NULL,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES citizen_reports(report_id),
    FOREIGN KEY (sent_by) REFERENCES users(user_id)
);

-- New schema for the 'automation_rules' table, which stores the rules for
-- automatically dispatching alerts.
CREATE TABLE automation_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    condition_text TEXT NOT NULL,
    action_text TEXT NOT NULL,
    approval_required VARCHAR(3) NOT NULL, -- 'Yes' or 'No'
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- New schema for the 'automation_logs' table, which logs the results of
-- automated rule executions.
CREATE TABLE automation_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rule_id INT NOT NULL,
    triggered_condition TEXT NOT NULL,
    alert_sent TEXT NOT NULL,
    status VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rule_id) REFERENCES automation_rules(id)
);

-- New schema for the 'devices' table, to manage connected IoT devices and sensors.
CREATE TABLE devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    device_name VARCHAR(255) NOT NULL,
    device_type VARCHAR(255) NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    status VARCHAR(50) NOT NULL,
    last_checked DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- New schema for the 'agency_api_config' table, to store API keys for external agencies.
CREATE TABLE agency_api_config (
    agency_name VARCHAR(255) PRIMARY KEY,
    api_key VARCHAR(255) NOT NULL
);

-- New schema for the 'delivery_channels' table, to manage alert delivery channels.
CREATE TABLE delivery_channels (
    channel_name VARCHAR(255) PRIMARY KEY,
    enabled BOOLEAN NOT NULL DEFAULT FALSE
);

-- New schema for the 'multilingual_alert_logs' table, which logs the details of sent alerts.
CREATE TABLE multilingual_alert_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    alert_message TEXT NOT NULL,
    languages_sent VARCHAR(255),
    status VARCHAR(50) NOT NULL,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- New schema for the 'fallback_options' table, which stores the fallback language options.
CREATE TABLE fallback_options (
    option VARCHAR(255) PRIMARY KEY,
    active BOOLEAN NOT NULL DEFAULT FALSE
);

-- New schema for the 'supported_languages' table, to store and enable/disable supported languages.
CREATE TABLE supported_languages (
    language_name VARCHAR(255) PRIMARY KEY,
    enabled BOOLEAN NOT NULL DEFAULT FALSE
);

-- New schema for the 'translation_templates' table, for pre-approved phrases and their translations.
CREATE TABLE translation_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phrase TEXT NOT NULL,
    translations JSON NOT NULL, -- Stored as a JSON object
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- New schema for the 'ai_translations' table, to manage pending AI-generated translations for review.
CREATE TABLE ai_translations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    original_text TEXT NOT NULL,
    suggested_translation TEXT NOT NULL,
    target_language VARCHAR(50) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_by VARCHAR(255),
    reviewed_at DATETIME
);

-- New schema for the 'citizen_profiles' table, which stores citizen profiles managed by the admin.
CREATE TABLE citizen_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255),
    contact_number VARCHAR(255),
    email VARCHAR(255),
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- New schema for the 'system_preferences' table, which stores system-wide preferences.
CREATE TABLE system_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    default_language VARCHAR(255),
    default_channel VARCHAR(255),
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- New schema for the 'subscriptions' table, to track user subscriptions for different alert types.
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    alert_type VARCHAR(255) NOT NULL,
    subscribed BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- New schema for the 'registered_citizens' table, used to manage citizen registrations and their approval status.
CREATE TABLE registered_citizens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    contact_number VARCHAR(255) NOT NULL,
    status VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- New schema for the 'activity_logs' table, which stores system activity logs.
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    role VARCHAR(50) NOT NULL,
    event VARCHAR(255) NOT NULL,
    details TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- New schema for the 'security_settings' table, for managing system-wide security configurations.
CREATE TABLE security_settings (
    setting_key VARCHAR(255) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
);

-- New schema for the 'data_integrity_logs' table, for logging the results of data integrity checks.
CREATE TABLE data_integrity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    checked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50) NOT NULL, -- e.g., 'Success', 'Warning', 'Failure'
    details TEXT
);

-- New schema for the 'user_activities' table, to log user actions.
-- This table directly supports the "User Activities" section of the new page.
CREATE TABLE user_activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- New schema for the 'failed_logins' table, to track suspicious login attempts.
-- This table directly supports the "Suspicious Behavior" section of the new page.
CREATE TABLE failed_logins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    attempt_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- New schema for the 'hotline_settings' table to store emergency contact numbers.
CREATE TABLE hotline_settings (
    hotline_type VARCHAR(255) PRIMARY KEY,
    number VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- New schema for the 'notification_settings' table to store system-wide notification configs.
CREATE TABLE notification_settings (
    setting_key VARCHAR(255) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
);

-- New schema for the 'notification_templates' table to store and manage reusable alert templates.
CREATE TABLE notification_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    template_name VARCHAR(255) NOT NULL UNIQUE,
    template_content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- New schema for the 'backup_logs' table to keep a history of system backups.
CREATE TABLE backup_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    backup_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    file_path VARCHAR(255) NOT NULL,
    status VARCHAR(50) NOT NULL -- 'Success', 'Failed'
);
