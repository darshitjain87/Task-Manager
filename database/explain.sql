USE task_manager;

SELECT '1. User list, status filter' AS query_name;
EXPLAIN SELECT t.id, t.title, t.description, t.status, t.priority, t.due_date, t.user_id
FROM tasks t WHERE t.status = 'todo' AND t.user_id = 2
ORDER BY t.id DESC LIMIT 10 OFFSET 0;

SELECT '2. User list, no filter' AS query_name;
EXPLAIN SELECT t.id, t.title, t.description, t.status, t.priority, t.due_date, t.user_id
FROM tasks t WHERE t.user_id = 2
ORDER BY t.id DESC LIMIT 10 OFFSET 0;

SELECT '3. User count' AS query_name;
EXPLAIN SELECT COUNT(*) FROM tasks t WHERE t.status = 'todo' AND t.user_id = 2;

SELECT '4. Admin list with owner, status filter' AS query_name;
EXPLAIN SELECT t.id, t.title, t.description, t.status, t.priority, t.due_date, t.user_id, u.email AS owner_email
FROM tasks t LEFT JOIN users u ON u.id = t.user_id
WHERE t.status = 'todo'
ORDER BY t.id DESC LIMIT 10 OFFSET 0;

SELECT '5. Admin list, no filter' AS query_name;
EXPLAIN SELECT t.id, t.title, t.description, t.status, t.priority, t.due_date, t.user_id, u.email AS owner_email
FROM tasks t LEFT JOIN users u ON u.id = t.user_id
ORDER BY t.id DESC LIMIT 10 OFFSET 0;

SELECT '6. Admin count' AS query_name;
EXPLAIN SELECT COUNT(*) FROM tasks t WHERE t.status = 'todo';

SELECT '7. Counts per user' AS query_name;
EXPLAIN SELECT u.id, u.email, COUNT(t.id) AS total,
       COUNT(CASE WHEN t.status = 'todo' THEN 1 END) AS todo
FROM users u LEFT JOIN tasks t ON t.user_id = u.id
GROUP BY u.id, u.email ORDER BY u.id;