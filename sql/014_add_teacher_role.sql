-- 014_add_teacher_role.sql
-- Adds or updates the 'teacher' role (rid = 5) for the Teacher Area (v0.9.9.1).
-- Safe to run multiple times (idempotent; updates 'Docente' to 'teacher' if already inserted).

INSERT INTO `rb_roles` (`rid`, `role`) VALUES (5, 'teacher')
ON DUPLICATE KEY UPDATE `role` = 'teacher';
