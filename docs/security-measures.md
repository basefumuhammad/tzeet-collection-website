# TZEET COLLECTION – Website Security Measures

## 1. SSL Certificate
The website uses HTTPS to encrypt communication between visitors and the server.

## 2. WordPress Administration
Administrator access is restricted to authorized users. Strong passwords should be used, and unnecessary administrator accounts should be removed.

## 3. Plugin Security
The custom inventory plugin implements:
- WordPress capability checks.
- Nonce verification.
- Input sanitization and validation.
- Prepared database queries where user-supplied values are used.
- Controlled access to inventory management functions.

## 4. Database Security
The website uses a MySQL database managed through the hosting control panel. Database backups should be maintained to support recovery.

## 5. Website Backups
A compressed website backup and SQL database export were created during the project.

## 6. Updates and Maintenance
WordPress core, themes and plugins should be updated regularly. Backups should be taken before major updates.

## 7. Conclusion
These measures help protect the TZEET COLLECTION website, its database and its administration functions.
