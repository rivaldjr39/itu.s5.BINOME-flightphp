-- Données de démonstration pour l'application torrent.
-- Les mots de passe sont stockés sous forme de hash.
-- Les torrents de démonstration restent actifs (deleted_at est NULL par défaut).

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

INSERT OR IGNORE INTO users
    (username, email, email_verified_at, password_hash, role, status, uploaded_bytes, downloaded_bytes)
VALUES
    ('demo', 'demo@example.com', CURRENT_TIMESTAMP, '$2y$10$96/L8yO2DWacpQIa3.VFgunQkY2BkdQgRahtq0ypvUS.oGEAsf2U.', 'user', 'active', 53687091200, 1073741824),
    ('admin', 'admin@example.com', CURRENT_TIMESTAMP, '$2y$10$bGj0JAoM/Of3iMoOF2AiDeX7Celc698/XzoyhyuQzeXAuJUvEj3b6', 'admin', 'active', 53687091200, 1073741824);

UPDATE users
SET email_verified_at = CURRENT_TIMESTAMP
WHERE email_verified_at IS NULL
  AND (
      (username = 'demo' AND email = 'demo@example.com')
      OR (username = 'admin' AND email = 'admin@example.com')
  );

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



WITH test_torrents (
    username, category_slug, status_name, title, description,
    file_name, file_size, seeders, leechers, days_ago
) AS (
    VALUES
        ('demo', 'films', 'published', 'Film libre - Voyage stellaire', 'Film de démonstration pour tester la liste et la fiche détaillée.', 'test-film-voyage-stellaire', 1610612736, 24, 6, 1),
        ('demo', 'films', 'published', 'Documentaire - Les grands océans', 'Documentaire fictif destiné aux essais de navigation.', 'test-documentaire-oceans', 2576980378, 18, 4, 2),
        ('admin', 'films', 'published', 'Court métrage - La forêt calme', 'Court métrage libre de démonstration.', 'test-court-metrage-foret', 786432000, 11, 2, 3),
        ('demo', 'series', 'published', 'Série de test - Saison 1', 'Première saison de la série fictive utilisée pour les tests.', 'test-serie-saison-1', 3221225472, 37, 12, 4),
        ('admin', 'series', 'published', 'Série de test - Saison 2', 'Deuxième saison de la série fictive utilisée pour les tests.', 'test-serie-saison-2', 4294967296, 29, 8, 6),
        ('demo', 'musique', 'published', 'Compilation libre - Acoustique', 'Compilation audio fictive pour tester les téléchargements.', 'test-compilation-acoustique', 891289600, 31, 7, 8),
        ('admin', 'musique', 'published', 'Jazz libre - Session studio', 'Session musicale de test.', 'test-jazz-session-studio', 1288490188, 16, 3, 10),
        ('demo', 'logiciels', 'published', 'Outils open source - Collection A', 'Archive de logiciels libres de démonstration.', 'test-outils-open-source-a', 367001600, 14, 2, 12),
        ('admin', 'logiciels', 'published', 'Outils open source - Collection B', 'Deuxième archive de logiciels libres de démonstration.', 'test-outils-open-source-b', 943718400, 21, 5, 15),
        ('demo', 'jeux', 'published', 'Jeu libre - Pixel Quest', 'Jeu fictif pour les essais de catégorie et de détail.', 'test-jeu-pixel-quest', 2362232013, 42, 16, 20),
        ('admin', 'jeux', 'published', 'Jeu libre - Jardin des robots', 'Jeu de démonstration sans contenu réel associé.', 'test-jeu-jardin-robots', 1879048192, 26, 9, 25),
        ('demo', 'livres', 'published', 'Bibliothèque numérique libre', 'Lot fictif de livres libres pour les tests.', 'test-bibliotheque-numerique', 188743680, 9, 1, 32),
        ('admin', 'autres', 'published', 'Ressources Creative Commons', 'Collection fictive de ressources de test.', 'test-ressources-creative-commons', 471859200, 13, 3, 45),
        ('demo', 'films', 'published', 'Film libre - Expédition polaire', 'Film fictif supplémentaire pour les scénarios de pagination.', 'test-film-expedition-polaire', 3221225472, 17, 4, 58),
        ('admin', 'series', 'published', 'Série de test - Épisode spécial', 'Épisode fictif pour compléter le jeu de données.', 'test-serie-episode-special', 1207959552, 12, 2, 75),
        ('demo', 'musique', 'published', 'Archives musicales libres', 'Archive audio de démonstration.', 'test-archives-musicales-libres', 734003200, 8, 1, 88),
        ('demo', 'films', 'pending', 'Film de test - À modérer A', 'Soumission fictive en attente de modération.', 'test-moderation-film-a', 1073741824, 0, 0, 1),
        ('admin', 'jeux', 'pending', 'Jeu de test - À modérer B', 'Soumission fictive en attente de modération.', 'test-moderation-jeu-b', 2147483648, 0, 0, 3),
        ('demo', 'livres', 'pending', 'Livre de test - À modérer C', 'Soumission fictive en attente de modération.', 'test-moderation-livre-c', 157286400, 0, 0, 10),
        ('admin', 'logiciels', 'rejected', 'Logiciel de test - Rejeté A', 'Soumission fictive pour tester le statut rejeté.', 'test-rejected-software-a', 524288000, 0, 0, 9),
        ('demo', 'autres', 'rejected', 'Archive de test - Rejetée B', 'Soumission fictive pour tester le statut rejeté.', 'test-rejected-archive-b', 314572800, 0, 0, 40)
)
INSERT INTO torrents (
    user_id, category_id, status_id, title, description, file_name,
    file_size, seeders, leechers, created_at, updated_at
)
SELECT
    u.id,
    c.id,
    s.id,
    tt.title,
    tt.description,
    tt.file_name,
    tt.file_size,
    tt.seeders,
    tt.leechers,
    datetime('now', printf('-%d days', tt.days_ago)),
    datetime('now', printf('-%d days', tt.days_ago))
FROM test_torrents tt
JOIN users u ON u.username = tt.username
JOIN categories c ON c.slug = tt.category_slug
JOIN statuses s ON s.name = tt.status_name
WHERE NOT EXISTS (
    SELECT 1
    FROM torrents existing
    WHERE existing.file_name = tt.file_name
);

WITH test_downloads (username, file_name, days_ago) AS (
    VALUES
        ('demo', 'big-buck-bunny', 1),
        ('admin', 'big-buck-bunny', 2),
        ('demo', 'musique-libre', 3),
        ('admin', 'test-film-voyage-stellaire', 1),
        ('demo', 'test-documentaire-oceans', 2),
        ('admin', 'test-court-metrage-foret', 4),
        ('demo', 'test-serie-saison-1', 5),
        ('admin', 'test-serie-saison-2', 7),
        ('demo', 'test-compilation-acoustique', 8),
        ('admin', 'test-jazz-session-studio', 10),
        ('demo', 'test-outils-open-source-a', 12),
        ('admin', 'test-outils-open-source-b', 15),
        ('demo', 'test-jeu-pixel-quest', 20),
        ('admin', 'test-jeu-jardin-robots', 24),
        ('demo', 'test-bibliotheque-numerique', 31),
        ('admin', 'test-ressources-creative-commons', 44),
        ('demo', 'test-film-expedition-polaire', 57),
        ('admin', 'test-serie-episode-special', 74),
        ('demo', 'test-archives-musicales-libres', 87)
)
INSERT OR IGNORE INTO torrent_downloads (user_id, torrent_id, downloaded_at)
SELECT
    u.id,
    t.id,
    datetime('now', printf('-%d days', td.days_ago))
FROM test_downloads td
JOIN users u ON u.username = td.username
JOIN torrents t ON t.file_name = td.file_name
JOIN statuses s ON s.id = t.status_id AND s.name = 'published';

COMMIT;
