-- TRU Gaming Club Management Portal - database schema
-- Import into an existing, empty database:
--   mysql -u root -p tru_gaming_club < database/schema.sql
--
-- WARNING: this drops and recreates all four tables, deleting any data in them.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- Login accounts. role is either 'admin' or 'member'.
CREATE TABLE users (
    user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'member') NOT NULL DEFAULT 'member',
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Club member profiles, each linked to a login account.
CREATE TABLE members (
    member_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    real_name       VARCHAR(100) NOT NULL,
    gamertag        VARCHAR(50)  NOT NULL,
    email           VARCHAR(100) NOT NULL,
    program         VARCHAR(100) NOT NULL,
    favorite_game   VARCHAR(100) NULL,
    gaming_platform VARCHAR(50)  NULL,
    join_date       DATE         NOT NULL,
    PRIMARY KEY (member_id),
    CONSTRAINT fk_members_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Club events such as tournaments and game nights.
CREATE TABLE events (
    event_id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_name  VARCHAR(100) NOT NULL,
    game_title  VARCHAR(100) NOT NULL,
    event_date  DATETIME     NOT NULL,
    location    VARCHAR(100) NOT NULL,
    max_players INT UNSIGNED NOT NULL,
    PRIMARY KEY (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which members are registered for which events.
-- A member can register for the same event only once.
CREATE TABLE registrations (
    registration_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    member_id       INT UNSIGNED NOT NULL,
    event_id        INT UNSIGNED NOT NULL,
    PRIMARY KEY (registration_id),
    UNIQUE KEY uq_registrations_member_event (member_id, event_id),
    CONSTRAINT fk_registrations_member
        FOREIGN KEY (member_id) REFERENCES members (member_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_registrations_event
        FOREIGN KEY (event_id) REFERENCES events (event_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
