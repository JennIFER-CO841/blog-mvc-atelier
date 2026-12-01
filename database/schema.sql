CREATE DATABASE IF NOT EXISTS blog_mvc
	CHARACTER SET utf8mb4
	COLLATE utf8mb4_unicode_ci;

USE blog_mvc;

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
	id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
	username VARCHAR(50) NOT NULL,
	email VARCHAR(254) NOT NULL,
	password_hash VARCHAR(255) NOT NULL,
	role ENUM('USER', 'AUTHOR', 'ADMIN') NOT NULL DEFAULT 'USER',
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	UNIQUE KEY uq_users_username (username),
	UNIQUE KEY uq_users_email (email),
	KEY idx_users_role_active (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
	id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
	name VARCHAR(100) NOT NULL,
	slug VARCHAR(120) NOT NULL,
	description VARCHAR(500) NULL,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	UNIQUE KEY uq_categories_name (name),
	UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS articles (
	id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
	author_id BIGINT UNSIGNED NULL,
	category_id BIGINT UNSIGNED NULL,
	title VARCHAR(200) NOT NULL,
	slug VARCHAR(220) NOT NULL,
	excerpt TEXT NULL,
	content LONGTEXT NOT NULL,
	cover_image VARCHAR(255) NULL,
	status ENUM('DRAFT', 'PUBLISHED') NOT NULL DEFAULT 'DRAFT',
	published_at DATETIME NULL,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	UNIQUE KEY uq_articles_slug (slug),
	FULLTEXT KEY ft_articles_search (title, content),
	KEY idx_articles_status_published (status, published_at),
	KEY idx_articles_category (category_id),
	KEY idx_articles_author (author_id),
	CONSTRAINT fk_articles_author
		FOREIGN KEY (author_id) REFERENCES users (id)
		ON DELETE SET NULL ON UPDATE CASCADE,
	CONSTRAINT fk_articles_category
		FOREIGN KEY (category_id) REFERENCES categories (id)
		ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
	id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
	article_id BIGINT UNSIGNED NOT NULL,
	user_id BIGINT UNSIGNED NULL,
	author_name VARCHAR(100) NOT NULL,
	author_email VARCHAR(254) NULL,
	content TEXT NOT NULL,
	status ENUM('PENDING', 'APPROVED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
	moderated_by BIGINT UNSIGNED NULL,
	moderated_at DATETIME NULL,
	created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY (id),
	KEY idx_comments_article_status_created (article_id, status, created_at),
	KEY idx_comments_user (user_id),
	KEY idx_comments_status_created (status, created_at),
	CONSTRAINT fk_comments_article
		FOREIGN KEY (article_id) REFERENCES articles (id)
		ON DELETE CASCADE ON UPDATE CASCADE,
	CONSTRAINT fk_comments_user
		FOREIGN KEY (user_id) REFERENCES users (id)
		ON DELETE SET NULL ON UPDATE CASCADE,
	CONSTRAINT fk_comments_moderator
		FOREIGN KEY (moderated_by) REFERENCES users (id)
		ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo account: admin@blog.fr / Admin1234!
-- The password is stored as a PHP password_hash() bcrypt hash.
INSERT IGNORE INTO users (id, username, email, password_hash, role, is_active)
VALUES (1, 'admin', 'admin@blog.fr', '$2y$10$au6nQu4BpdxXnwfPgAZA5eWTLjBjsZ3KuADKNHQINmIWlInxZpq2C', 'ADMIN', 1);

INSERT IGNORE INTO categories (id, name, slug, description)
VALUES
	(1, 'Developpement web', 'developpement-web', 'Conseils et actualites autour du developpement web.'),
	(2, 'PHP et bases de donnees', 'php-bases-de-donnees', 'PHP, PDO et modelisation relationnelle.'),
	(3, 'Securite', 'securite', 'Bonnes pratiques pour securiser une application web.');

INSERT IGNORE INTO articles (id, author_id, category_id, title, slug, excerpt, content, status, published_at)
VALUES
	(1, 1, 1, 'Bienvenue sur le blog', 'bienvenue-sur-le-blog',
	 'Decouvrez les sujets abordes sur ce blog de developpement web.',
	 'Bienvenue sur ce blog. Vous y trouverez des articles sur le developpement web, PHP et la securite des applications.',
	 'PUBLISHED', CURRENT_TIMESTAMP),
	(2, 1, 2, 'Premiers pas avec PDO', 'premiers-pas-avec-pdo',
	 'Utiliser PDO et les requetes preparees pour acceder a une base de donnees.',
	 'PDO fournit une interface commune pour acceder aux bases de donnees. Les requetes preparees permettent de separer les donnees de la requete SQL.',
	 'PUBLISHED', CURRENT_TIMESTAMP),
	(3, 1, 3, 'Proteger les formulaires web', 'proteger-les-formulaires-web',
	 'Quelques bases essentielles pour proteger les formulaires d une application.',
	 'Validez les donnees cote serveur, echappez les valeurs affichees et utilisez un jeton CSRF pour les actions sensibles.',
	 'PUBLISHED', CURRENT_TIMESTAMP);

INSERT IGNORE INTO comments (id, article_id, author_name, author_email, content, status)
VALUES
	(1, 1, 'Lecteur de demonstration', NULL, 'Un premier commentaire approuve pour verifier son affichage.', 'APPROVED'),
	(2, 1, 'Visiteur', 'visiteur@example.test', 'Un commentaire en attente de moderation.', 'PENDING');
