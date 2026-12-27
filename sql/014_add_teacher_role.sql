-- 014_add_teacher_role.sql
-- Adds the new 'Docente' role (rid = 5) for the Teacher Area (v0.9.9.1).
-- Safe to run multiple times (idempotent).

INSERT IGNORE INTO `rb_roles` (`rid`, `role`) VALUES
  (5, 'Docente');
