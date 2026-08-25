-- Annapurna Yojana - Initial Master Data Seed Script for PostgreSQL DB

-- Insert Roles
INSERT INTO roles (id, name, guard_name, description)
VALUES 
  (1, 'ADMIN', 'web', 'System Administrator'),
  (2, 'VERIFIER', 'web', 'Block / Subdivision Level Verifier'),
  (3, 'APPROVER', 'web', 'District Level Approver'),
  (4, 'ENQUIRY_OFFICER', 'web', 'Enquiry Field Officer')
ON CONFLICT (id) DO NOTHING;

-- Insert Test Users (Password: 'password123' bcrypt encoded)
INSERT INTO users (id, name, email, password, mobile_no, scheme_id, is_active, designation, created_at, updated_at)
VALUES 
  (1, 'Admin Officer', 'admin@dbt.gov.in', '$2a$10$E2N8W1E7d8eX9Y.rR5J0.uQvLzX8M2mK9kL5J3h2G1F0E9D8C7B6A', '9876543210', 1, true, 'System Admin', NOW(), NOW()),
  (2, 'Verifier User', 'verifier@dbt.gov.in', '$2a$10$E2N8W1E7d8eX9Y.rR5J0.uQvLzX8M2mK9kL5J3h2G1F0E9D8C7B6A', '9876543211', 1, true, 'Inspector', NOW(), NOW()),
  (3, 'Approver Officer', 'approver@dbt.gov.in', '$2a$10$E2N8W1E7d8eX9Y.rR5J0.uQvLzX8M2mK9kL5J3h2G1F0E9D8C7B6A', '9876543212', 1, true, 'District Social Welfare Officer', NOW(), NOW())
ON CONFLICT (id) DO NOTHING;

-- Insert User Role & Office Mappings
INSERT INTO user_role_scheme_office_mappings (id, user_id, role_id, scheme_id, office_id, district_code, block_ulb_code, is_active)
VALUES 
  (1, 1, 1, 1, 101, 301, 1001, 1),
  (2, 2, 2, 1, 102, 301, 1001, 1),
  (3, 3, 3, 1, 103, 301, 1001, 1)
ON CONFLICT (id) DO NOTHING;

-- Insert Master Districts & Blocks
INSERT INTO m_district (district_code, district_name, state_code)
VALUES 
  (301, 'Kolkata', 19),
  (302, 'North 24 Parganas', 19),
  (303, 'South 24 Parganas', 19),
  (304, 'Howrah', 19)
ON CONFLICT (district_code) DO NOTHING;

INSERT INTO m_block (block_code, block_name, district_code)
VALUES 
  (1001, 'Barasat I', 302),
  (1002, 'Barasat II', 302),
  (1003, 'Bhangar I', 303),
  (1004, 'Bally Jagachha', 304)
ON CONFLICT (block_code) DO NOTHING;
