-- Migration: add fields to branches table
ALTER TABLE branches
  ADD COLUMN phone VARCHAR(40) DEFAULT NULL,
  ADD COLUMN email VARCHAR(150) DEFAULT NULL,
  ADD COLUMN city VARCHAR(120) DEFAULT NULL,
  ADD COLUMN state VARCHAR(120) DEFAULT NULL,
  ADD COLUMN pincode VARCHAR(30) DEFAULT NULL,
  ADD COLUMN country VARCHAR(80) DEFAULT NULL;

-- Note: Run this only if these columns do not already exist.
