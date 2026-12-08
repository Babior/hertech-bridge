-- HerTech Bridge | Initial reference data only. Run once after schema.sql.
USE hertech_bridge;
START TRANSACTION;
INSERT INTO session_types (name) VALUES
('Coding workshop'), ('Career talk'), ('Mentoring session');
INSERT INTO survey_question_sets (id, name) VALUES (1, 'STEM interest v1');
INSERT INTO survey_questions (question_set_id, question_text, display_order) VALUES
(1, 'I would consider studying technology in the future.', 1),
(1, 'I am interested in learning how to code.', 2),
(1, 'I believe girls can succeed in technology careers.', 3),
(1, 'I feel confident trying a new technology activity.', 4),
(1, 'I can imagine myself working in a technology-related career.', 5);
COMMIT;
