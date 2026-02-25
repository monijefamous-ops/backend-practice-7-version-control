SELECT u.id,
u.first_name,
u.last_name,
u.email,
u.phone,
u.role,
u.age,
u.sex,
d.name as department,
c.name as class
FROM users u
LEFT JOIN user_academic ua ON ua.user_id = u.id
LEFT JOIN departments d ON d.id = ua.department_id
LEFT JOIN classes c ON c.id = ua.class_id
LIMIT ?, ?