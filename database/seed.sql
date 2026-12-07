-- Données de démonstration pour l'application torrent.
-- Les mots de passe sont stockés sous forme de hash.

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

INSERT OR IGNORE INTO users
    (username, email, password_hash, role, status, uploaded_bytes, downloaded_bytes)
VALUES
    ('demo', 'demo@example.com', '$2y$10$96/L8yO2DWacpQIa3.VFgunQkY2BkdQgRahtq0ypvUS.oGEAsf2U.', 'user', 'active', 53687091200, 1073741824),
    ('admin', 'admin@example.com', '$2y$10$bGj0JAoM/Of3iMoOF2AiDeX7Celc698/XzoyhyuQzeXAuJUvEj3b6', 'admin', 'active', 53687091200, 1073741824);

INSERT OR IGNORE INTO torrents
    (user_id, category_id, status_id, title, description,
     file_name, file_size, seeders, leechers)
VALUES
    (
        (SELECT id FROM users WHERE username = 'demo'),
        (SELECT id FROM categories WHERE slug = 'films'),
        (SELECT id FROM statuses WHERE name = 'published'),
        'Big Buck Bunny',
        'Film de démonstration libre de droits.',
        'big-buck-bunny',
        734003200,
        12,
        3
    ),
    (
        (SELECT id FROM users WHERE username = 'demo'),
        (SELECT id FROM categories WHERE slug = 'musique'),
        (SELECT id FROM statuses WHERE name = 'published'),
        'Collection musique libre',
        'Collection de musique libre de droits.',
        'musique-libre',
        524288000,
        8,
        2
    ),
    (
        (SELECT id FROM users WHERE username = 'admin'),
        (SELECT id FROM categories WHERE slug = 'logiciels'),
        (SELECT id FROM statuses WHERE name = 'pending'),
        'Outils open source',
        'Archive de quelques outils open source.',
        'outils-open-source',
        104857600,
        5,
        1
    );

INSERT OR IGNORE INTO sessions
    (user_id, token, ip_address, user_agent, expires_at)
VALUES
    (
        (SELECT id FROM users WHERE username = 'demo'),
        'e028dbaa9db37922a1596d1547f1fa642b9c5cda0ead6ef569c8011da19f51f1',
        '127.0.0.1',
        'Demo browser',
        datetime('now', '+7 days')
    ),
    (
        (SELECT id FROM users WHERE username = 'admin'),
        '6f01f7994ee9cfc23a53766212dc2fe6ace87fc2cbb14e8288d559775165d634',
        '127.0.0.1',
        'Admin browser',
        datetime('now', '+7 days')
    );

COMMIT;
