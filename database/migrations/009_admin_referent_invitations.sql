INSERT INTO permissions(code,description)
VALUES ('users.invite','Referentenkonten einladen');

INSERT INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id
FROM roles r CROSS JOIN permissions p
WHERE r.code IN ('admin','superadmin') AND p.code='users.invite';
