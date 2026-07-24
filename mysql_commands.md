# MySQL Command-Line Cheatsheet (DBMS Layer Exercise)

These are the raw commands to run **from the MySQL command-line client** (not phpMyAdmin),
covering the "Database management system: MySQL commands from command prompt" exercise line.

## 1. Connect to MySQL

```bash
mysql -u root -p
```

## 2. Import the schema from the command prompt

```bash
mysql -u root -p < schema.sql
```

Or, if you're already inside the `mysql>` prompt:

```sql
SOURCE /full/path/to/schema.sql;
```

## 3. Basic exploration commands

```sql
SHOW DATABASES;
USE plagiarism_checker;
SHOW TABLES;
DESCRIBE assignments;
DESCRIBE submissions;
DESCRIBE similarity_results;
```

## 4. Query data directly

```sql
-- All open cases
SELECT id, title, deadline, threshold FROM assignments;

-- All submissions for case #1
SELECT s.id, st.name, s.submitted_at
FROM submissions s
JOIN students st ON s.student_id = st.id
WHERE s.assignment_id = 1;

-- Flagged (high-risk) pairs, worst first
SELECT st1.name AS student_a, st2.name AS student_b, r.final_score
FROM similarity_results r
JOIN submissions s1 ON r.submission1_id = s1.id
JOIN submissions s2 ON r.submission2_id = s2.id
JOIN students st1 ON s1.student_id = st1.id
JOIN students st2 ON s2.student_id = st2.id
WHERE r.flagged = 1
ORDER BY r.final_score DESC;
```

## 5. Insert / update / delete directly from the prompt

```sql
INSERT INTO students (name, roll_no) VALUES ('Test Student', 'R999');

UPDATE assignments SET threshold = 50 WHERE id = 1;

DELETE FROM students WHERE roll_no = 'R999';
```

## 6. phpMyAdmin equivalent (second exercise line)

Everything above can also be run through **phpMyAdmin → SQL tab**, or by using
**Import** with `schema.sql` directly — same commands, GUI instead of terminal.

## 7. Python equivalent (fourth exercise line)

See `search.py` in this project — it connects to the same database with
`mysql-connector-python` and runs parameterised versions of these same queries
(search by keyword, by student, list flagged pairs, inspect a case).
