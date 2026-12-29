ALTER TABLE property_images
  ADD COLUMN mime_type VARCHAR(32) NULL,
  ADD COLUMN image_data LONGBLOB NULL;
