-- ============================================================================
-- demo_clear.sql  -  removes ONLY the fake rows added by demo_data.sql.
-- Real patients, workers and vaccines you added yourself are left alone.
-- HOW TO RUN: phpMyAdmin > vaccufind database > SQL tab > paste > Go,
--             or log in as super admin and open  php/loadDemoData.php?action=clear
-- ============================================================================

-- Waiting-list rows go automatically when their patient is deleted (ON DELETE CASCADE),
-- but we delete them first to be explicit.
DELETE FROM waiting WHERE patientID IN (SELECT patientID FROM patient WHERE email LIKE '%@demo.invalid');
DELETE FROM patient WHERE email LIKE '%@demo.invalid';
DELETE FROM medicalworkers WHERE nid LIKE '%-9___';
DELETE FROM essentialworkers WHERE nid LIKE '%-9___';
-- Demo vaccines are removed only when no remaining patient has been given them.
DELETE FROM vaccine WHERE vaccineName IN ('Pfizer-BioNTech', 'AstraZeneca', 'Johnson & Johnson')
  AND vaccineID NOT IN (SELECT vaccineGivenID FROM patient WHERE vaccineGivenID IS NOT NULL);
DELETE FROM adminlogin WHERE username = 'demoadmin';
