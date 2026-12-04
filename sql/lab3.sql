CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT,
    login VARCHAR(32) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    bg_color CHAR(7) NOT NULL DEFAULT '#ffffff',
    font_color CHAR(7) NOT NULL DEFAULT '#222222',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_users_login (login)
);
CREATE TABLE auth_tokens (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    selector CHAR(18) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_auth_tokens_selector (selector),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);