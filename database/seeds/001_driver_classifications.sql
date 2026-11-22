INSERT INTO driver_classifications (code, name, description)
VALUES
    ('student_permit', 'Student Permit', 'Driver holding a student permit.'),
    ('non_professional', 'Non-Professional', 'Driver holding a non-professional license.'),
    ('professional', 'Professional', 'Driver holding a professional license.')
ON CONFLICT (code) DO UPDATE
SET name = EXCLUDED.name,
    description = EXCLUDED.description;
