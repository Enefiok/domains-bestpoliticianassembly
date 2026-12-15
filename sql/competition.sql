-- Run ONCE in phpMyAdmin (SQL tab). Creates two NEW tables. Does not touch `registrations`.
CREATE TABLE competition_applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  app_code VARCHAR(12) NULL UNIQUE,
  first_name VARCHAR(100) NOT NULL,
  last_name  VARCHAR(100) NOT NULL,
  email      VARCHAR(190) NOT NULL UNIQUE,
  phone      VARCHAR(40)  NOT NULL,
  country    VARCHAR(80)  NOT NULL,
  dob        DATE NOT NULL,
  institution VARCHAR(190) NOT NULL,
  course     VARCHAR(190) NOT NULL,
  level_year VARCHAR(60)  NOT NULL,
  supervisor_name  VARCHAR(150) NOT NULL,
  supervisor_email VARCHAR(190) NOT NULL,
  pitch TEXT NULL,
  status ENUM('pending_payment','paid','verified','rejected','disqualified') NOT NULL DEFAULT 'pending_payment',
  supervisor_token CHAR(32) NOT NULL UNIQUE,
  supervisor_response ENUM('pending','confirmed','denied') NOT NULL DEFAULT 'pending',
  supervisor_responded_at DATETIME NULL,
  fee_tx_ref VARCHAR(64) NOT NULL UNIQUE,
  fee_flw_id VARCHAR(32) NULL,
  fee_amount DECIMAL(10,2) NOT NULL,
  fee_paid_at DATETIME NULL,
  terms_accepted_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE competition_votes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL,
  voter_name  VARCHAR(150) NOT NULL,
  voter_email VARCHAR(190) NOT NULL,
  tx_ref VARCHAR(64) NOT NULL UNIQUE,
  flw_id VARCHAR(32) NULL,
  amount DECIMAL(10,2) NOT NULL,
  vote_ref VARCHAR(20) NULL UNIQUE,
  status ENUM('pending','counted','not_counted') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  UNIQUE KEY one_vote_per_candidate (application_id, voter_email),
  FOREIGN KEY (application_id) REFERENCES competition_applications(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;