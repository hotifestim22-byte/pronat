ALTER TABLE contact_messages
  ADD COLUMN admin_reply TEXT NULL,
  ADD COLUMN replied_at DATETIME NULL;
