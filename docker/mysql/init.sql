CREATE DATABASE IF NOT EXISTS skillshare
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;
USE skillshare;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    bio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT,
    level ENUM('beginner', 'intermediate', 'advanced') DEFAULT 'beginner',
    availability VARCHAR(120),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchanges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_id INT NOT NULL,
    skill_id INT NOT NULL,
    message TEXT,
    owner_reply TEXT,
    status ENUM('pending', 'accepted', 'declined') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exchange_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exchange_id INT NOT NULL,
    actor_id INT NOT NULL,
    kind ENUM('request', 'reply', 'status', 'note') NOT NULL,
    body TEXT,
    status ENUM('pending', 'accepted', 'declined') DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exchange_id) REFERENCES exchanges(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_exchange_events_exchange_id (exchange_id),
    INDEX idx_exchange_events_actor_id (actor_id)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- демо пароль для всех: "123456"
INSERT INTO users (name, email, password_hash, role, bio) VALUES
    ('Anna Petrova', 'anna@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'admin', 'Frontend dev wants to improve backend.'),
    ('Ivan Sidorov', 'ivan@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Teaches guitar, wants English practice.'),
    ('Maria Volnova', 'maria@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Python mentor, wants UI design tips.'),
    ('Admin', 'admin@gmail.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'admin', 'Администратор площадки'),
    ('Pavel Efimov', 'pavel@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Backend dev, хочет сильнее в архитектуру.'),
    ('Olga Smirnova', 'olga@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'UX-райтер, ищет практику в тестировании.'),
    ('Denis Orlov', 'denis@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Data analyst, хочет изучить управление продуктом.'),
    ('Elena Kuznetsova', 'elena@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'PM, прокачивает дизайн мышление.'),
    ('Artem Vlasov', 'artem@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Барабанщик, хочет войти в IT.'),
    ('Svetlana Markina', 'svetlana@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'QA, ищет собеседования по автоматизации.'),
    ('Sergey Ivanov', 'sergey@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'DevOps начинающий, хочет практику в Kubernetes.'),
    ('Katerina Belaya', 'katerina@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', '3D-художник, интересуется product-менеджментом.'),
    ('Timur Akhmetov', 'timur@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Разрабатывает телеграм-ботов, хочет подтянуть английский.'),
    ('Alina Petrova', 'alina@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Контент-маркетолог, хочет изучить аналитку.'),
    ('Victor Lebedev', 'victor@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Фаундер стартапа, ищет фидбек по пичу.'),
    ('Daria Loginova', 'daria@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'SMM-специалист, хочет разобраться в продуктовой аналитике.'),
    ('Nikolay Popov', 'nikolay@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Мобильный разработчик, учит дизайн.'),
    ('Julia Egorova', 'julia@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'HR, изучает автоматизацию подбора.'),
    ('Roman Zorin', 'roman@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Data engineer, хочет прокачать публичные выступления.'),
    ('Ekaterina Volkova', 'ekaterina@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Product designer, интересуется ML.'),
    ('Max Fomin', 'max@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Fullstack, хочет улучшить английский спикинг.'),
    ('Polina Gerasimova', 'polina@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'BI аналитик, интерес к фронтенду.'),
    ('Gleb Tarasov', 'gleb@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Копирайтер, хочет учить Python.'),
    ('Tatiana Makarova', 'tatiana@example.com', '$2y$12$8TiE1OZuBZV9VFNHinnPS.L25Eld6NmttJx3ATgNFjfq3iKUFJySW', 'user', 'Психолог, хочет освоить проектный менеджмент.');

INSERT INTO skills (user_id, title, description, level, availability) VALUES
    (1, 'React basics', 'Intro sessions on React fundamentals.', 'intermediate', 'Weekends'),
    (2, 'HTML & CSS start', 'Вёрстка простых лендингов.', 'beginner', 'Evenings'),
    (3, 'Python mentoring', 'Pair-programming on Python tasks.', 'advanced', 'Flexible'),
    (5, 'Node.js architecture', 'Разбор API, Express, best practices.', 'intermediate', 'Weeknights'),
    (6, 'UX writing for apps', 'Помощь с текстами в интерфейсах.', 'intermediate', 'Daytime'),
    (7, 'SQL analytics', 'Гипотезы, запросы, визуализация.', 'advanced', 'Evenings'),
    (8, 'Agile for PMs', 'Практика задач, доски, приоритеты.', 'intermediate', 'Mornings'),
    (9, 'Linux basics', 'Командная строка, сети, ssh.', 'beginner', 'Weekends'),
    (10, 'QA automation intro', 'Старт в автотестах, инструменты.', 'intermediate', 'Flexible'),
    (11, 'CI/CD pipelines', 'Docker, k8s основы, деплой.', 'beginner', 'Evenings'),
    (12, 'Unity prototyping', 'Простейшие прототипы и сцены.', 'intermediate', 'Weeknights'),
    (13, 'Telegram bot dev', 'Webhook, FSM, деплой ботов.', 'intermediate', 'Evenings'),
    (14, 'Marketing analytics', 'Настройка метрик, отчёты.', 'intermediate', 'Daytime'),
    (15, 'Product discovery', 'CustDev, JTBD, hypotheses.', 'intermediate', 'Afternoons'),
    (16, 'Product analytics basics', 'События, воронки, retention.', 'intermediate', 'Daytime'),
    (17, 'Android Compose basics', 'UI, списки, навигация.', 'beginner', 'Evenings'),
    (18, 'Tech hiring', 'Собеседования разработчиков.', 'intermediate', 'Flexible'),
    (19, 'ETL pipelines', 'Airflow/DBT основы, пайплайны.', 'advanced', 'Weeknights'),
    (20, 'UI kits in Figma', 'Дизайн систем, компоненты.', 'intermediate', 'Afternoons'),
    (21, 'Next.js starter', 'SSR, API routes, деплой.', 'intermediate', 'Evenings'),
    (22, 'BI dashboards', 'Power BI, DAX, визуализация.', 'intermediate', 'Daytime'),
    (23, 'Technical writing', 'Документация для разработчиков.', 'intermediate', 'Flexible'),
    (24, 'Team facilitation', 'Митинги, ретро, async-коммуникация.', 'beginner', 'Mornings');

INSERT INTO exchanges (requester_id, skill_id, message, status) VALUES
    (2, 1, 'Interested in React for side project.', 'pending'),
    (1, 2, 'Trade React help for guitar lessons?', 'accepted');

INSERT INTO exchange_events (exchange_id, actor_id, kind, body, status) VALUES
    (1, 2, 'request', 'Interested in React for side project.', 'pending'),
    (2, 1, 'request', 'Trade React help for guitar lessons?', 'accepted');
