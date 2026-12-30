CREATE TABLE IF NOT EXISTS property_shares (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 property_id INT UNSIGNED NOT NULL,
 sender_id INT UNSIGNED NOT NULL,
 recipient_id INT UNSIGNED NOT NULL,
 shared_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_property_shares_pair (property_id,sender_id,recipient_id),
 KEY idx_property_shares_recipient (recipient_id,shared_at),
 CONSTRAINT fk_property_shares_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
 CONSTRAINT fk_property_shares_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_property_shares_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
