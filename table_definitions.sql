-- -------------------------------------------------------------
-- Table Definitions for Put Your Money (Multi-Tenant)
--
-- Database: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
-- Prefix: thread_ (preserved for backward compatibility)
-- -------------------------------------------------------------

-- Set timezone for the session
SET time_zone = 'Pacific/Auckland';

--
-- Table structure for table `thread_orgs`
-- Stores organizations (tenants) for full multi-tenancy.
--
CREATE TABLE IF NOT EXISTS `thread_orgs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `slug` VARCHAR(150) NOT NULL UNIQUE,
  `invite_code` VARCHAR(32) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_roles`
-- Stores user roles. org_id = NULL indicates shared defaults visible to all orgs.
--
CREATE TABLE IF NOT EXISTS `thread_roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `org_id` INT DEFAULT NULL,
  `role_name` VARCHAR(100) NOT NULL,
  UNIQUE KEY `uniq_org_role` (`org_id`, `role_name`),
  KEY `idx_roles_org` (`org_id`),
  FOREIGN KEY (`org_id`) REFERENCES `thread_orgs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_quizzes`
-- Defines a weekly quiz, scoped to an organization.
--
CREATE TABLE IF NOT EXISTS `thread_quizzes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `org_id` INT NOT NULL DEFAULT 1,
  `title` VARCHAR(255) NOT NULL,
  `start_date` DATETIME NOT NULL,
  `end_date` DATETIME NOT NULL,
  `status` ENUM('Draft', 'Active', 'Closed') NOT NULL DEFAULT 'Draft',
  KEY `idx_quizzes_org` (`org_id`),
  FOREIGN KEY (`org_id`) REFERENCES `thread_orgs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_categories`
-- Stores quiz categories. org_id = NULL indicates shared defaults visible to all orgs.
--
CREATE TABLE IF NOT EXISTS `thread_categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `org_id` INT DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  UNIQUE KEY `uniq_org_category` (`org_id`, `name`),
  KEY `idx_categories_org` (`org_id`),
  FOREIGN KEY (`org_id`) REFERENCES `thread_orgs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_users`
-- Stores core user profile information.
--
CREATE TABLE IF NOT EXISTS `thread_users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `company_name` VARCHAR(255) NOT NULL,
  `role_id` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `is_admin` BOOLEAN NOT NULL DEFAULT 0,
  FOREIGN KEY (`role_id`) REFERENCES `thread_roles`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_org_members`
-- Links users to organizations with per-org role, company_name, and role_id.
--
CREATE TABLE IF NOT EXISTS `thread_org_members` (
  `org_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `role` ENUM('admin', 'member') NOT NULL DEFAULT 'member',
  `company_name` VARCHAR(150) DEFAULT NULL,
  `role_id` INT DEFAULT NULL,
  `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`org_id`, `user_id`),
  KEY `idx_org_members_user` (`user_id`),
  FOREIGN KEY (`org_id`) REFERENCES `thread_orgs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `thread_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`role_id`) REFERENCES `thread_roles`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_domains`
-- Optional per-org whitelist of email domains mapped to company names.
--
CREATE TABLE IF NOT EXISTS `thread_domains` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `org_id` INT NOT NULL DEFAULT 1,
  `domain_name` VARCHAR(255) NOT NULL,
  `company_name` VARCHAR(255) NOT NULL,
  `added_by_admin_id` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_org_domain` (`org_id`, `domain_name`),
  KEY `idx_domains_org` (`org_id`),
  FOREIGN KEY (`org_id`) REFERENCES `thread_orgs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`added_by_admin_id`) REFERENCES `thread_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_auth_tokens`
-- Stores the single-use "magic link" tokens for passwordless login.
--
CREATE TABLE IF NOT EXISTS `thread_auth_tokens` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `token` VARCHAR(255) NOT NULL UNIQUE,
  `expires_at` TIMESTAMP NOT NULL,
  `is_used` BOOLEAN NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `thread_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_questions`
-- Stores the questions, options, correct answer, and post-campaign analysis details.
--
CREATE TABLE IF NOT EXISTS `thread_questions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `question_text` TEXT NOT NULL,
  `option_a` VARCHAR(255) NOT NULL,
  `option_b` VARCHAR(255) NOT NULL,
  `option_c` VARCHAR(255) NOT NULL,
  `option_d` VARCHAR(255) NOT NULL,
  `correct_answer` CHAR(1) NOT NULL,
  `pca_text` TEXT,
  `pca_link` VARCHAR(255),
  FOREIGN KEY (`quiz_id`) REFERENCES `thread_quizzes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `thread_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_user_budgets`
-- Stores the user's $100,000 budget allocation for a specific quiz.
--
CREATE TABLE IF NOT EXISTS `thread_user_budgets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `quiz_id` INT NOT NULL,
  `allocations` JSON NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_quiz_unique` (`user_id`, `quiz_id`),
  FOREIGN KEY (`user_id`) REFERENCES `thread_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`quiz_id`) REFERENCES `thread_quizzes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_user_answers`
-- Logs every individual answer, the investment, and the multiplier used.
--
CREATE TABLE IF NOT EXISTS `thread_user_answers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `question_id` INT NOT NULL,
  `quiz_id` INT NOT NULL,
  `chosen_answer` CHAR(1) NOT NULL,
  `is_correct` BOOLEAN NOT NULL,
  `budget_invested` INT NOT NULL,
  `multiplier_used` DECIMAL(2,1) NOT NULL,
  `budget_won_lost` INT NOT NULL,
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `thread_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`question_id`) REFERENCES `thread_questions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`quiz_id`) REFERENCES `thread_quizzes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Table structure for table `thread_scores`
-- Stores the final, calculated score for each user for each quiz, scoped by org.
--
CREATE TABLE IF NOT EXISTS `thread_scores` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `quiz_id` INT NOT NULL,
  `org_id` INT NOT NULL DEFAULT 1,
  `total_score_budget` INT NOT NULL,
  `completed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_quiz_score_unique` (`user_id`, `quiz_id`),
  KEY `idx_scores_org` (`org_id`),
  FOREIGN KEY (`user_id`) REFERENCES `thread_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`quiz_id`) REFERENCES `thread_quizzes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`org_id`) REFERENCES `thread_orgs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Achievements Tables
-- -------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `thread_achievements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `icon_image_url` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `thread_user_achievements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `achievement_id` INT NOT NULL,
  `date_earned` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `user_achievement_unique` (`user_id`, `achievement_id`),
  FOREIGN KEY (`user_id`) REFERENCES `thread_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`achievement_id`) REFERENCES `thread_achievements`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------------
-- Seed Data
-- -------------------------------------------------------------

-- Default Organization
INSERT IGNORE INTO `thread_orgs` (`id`, `name`, `slug`, `invite_code`) VALUES
(1, 'Default Organization', 'default', 'PYMDEFAULT01');

-- Shared Default Roles (org_id = NULL)
INSERT IGNORE INTO `thread_roles` (`id`, `org_id`, `role_name`) VALUES
(1, NULL, 'Client-Side'),
(2, NULL, 'Media Agency'),
(3, NULL, 'Creative Agency'),
(4, NULL, 'Media Partner'),
(5, NULL, 'Independent / Freelancer');

-- Shared Default Categories (org_id = NULL)
INSERT IGNORE INTO `thread_categories` (`id`, `org_id`, `name`, `description`) VALUES
(1, NULL, 'The Client Brief', 'New Audience Insights, Research Reports'),
(2, NULL, 'Strategy Lab', 'Strategic Frameworks, Case Studies'),
(3, NULL, 'The Big Idea', 'Award-Winning Global Creative, Ad Concepts'),
(4, NULL, 'Channel Planning', 'Media Agency News, Platform Updates'),
(5, NULL, 'Tech & Tools', 'New AI, MarTech, or Production Tech'),
(6, NULL, 'Production Hub', 'Interesting Production News, Behind-the-Scenes'),
(7, NULL, 'Campaign Launch', 'The Best New Local Campaigns'),
(8, NULL, 'Who''s Who?', 'Major People Moves, Account Wins/Losses'),
(9, NULL, 'The Fine Print', 'Regulation, Standards Rulings'),
(10, NULL, 'Global Gold', 'Major International News, Trends');

-- Default active quiz in Organization 1
INSERT IGNORE INTO `thread_quizzes` (`id`, `org_id`, `title`, `start_date`, `end_date`, `status`) VALUES
(1, 1, 'Week 46, 2025', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), 'Active');

-- Achievements Seed Data
INSERT IGNORE INTO `thread_achievements` (`id`, `name`, `description`, `icon_image_url`) VALUES
(1, 'First Blood', 'Complete your very first quiz.', 'assets/images/badges/first_blood.png'),
(2, 'Hot Streak (Bronze)', 'Answer 3 questions correctly in a row within a single quiz.', 'assets/images/badges/hot_streak_bronze.png'),
(3, 'Hot Streak (Silver)', 'Answer 5 questions correctly in a row within a single quiz.', 'assets/images/badges/hot_streak_silver.png'),
(4, 'Hot Streak (Gold)', 'Answer 10 questions correctly in a row.', 'assets/images/badges/hot_streak_gold.png'),
(5, 'High Roller', 'Correctly use the "Big Idea" (3x multiplier) on a question and win.', 'assets/images/badges/high_roller.png'),
(6, 'Top 10 Finish', 'Finish a quiz with a score that places you in the top 10 on that quiz''s leaderboard.', 'assets/images/badges/top_10.png'),
(7, 'Specialist', 'Invest over $30,000 in a single category and answer the question correctly.', 'assets/images/badges/specialist.png'),
(8, 'All In', 'Invest the maximum ($50,000) in a single category and answer the question correctly.', 'assets/images/badges/all_in.png'),
(9, 'Comeback Kid', 'Get the first question of a quiz wrong, but still finish with a final score over $25,000.', 'assets/images/badges/comeback_kid.png'),
(10, 'Diversified Portfolio', 'Complete a quiz where no single category had more than $15,000 allocated to it.', 'assets/images/badges/diversified.png'),
(11, 'The Perfect Game', 'Answer all 10 questions correctly in a single quiz.', 'assets/images/badges/perfect_game.png'),
(12, 'Calculated Risk', 'Use the "A/B Test" (0.5x multiplier) on a question that you answer incorrectly.', 'assets/images/badges/calculated_risk.png');

-- Starter Questions for Quiz 1
INSERT IGNORE INTO `thread_questions` (`quiz_id`, `category_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answer`, `pca_text`, `pca_link`) VALUES
(1, 1, 'What is a key component of a robust client brief?', 'Budget only', 'Creative examples only', 'Clear objectives and target audience', 'Agency contact details', 'C', 'A good client brief provides clear direction, measurable objectives, and a deep understanding of the target audience to guide the agency''s work effectively.', 'https://example.com/client-brief'),
(1, 2, 'Which strategic framework focuses on identifying Strengths, Weaknesses, Opportunities, and Threats?', 'PESTLE Analysis', 'SWOT Analysis', 'Porter''s Five Forces', 'Ansoff Matrix', 'B', 'SWOT analysis is a foundational strategic planning tool used to evaluate an organization''s competitive position.', 'https://example.com/swot-analysis'),
(1, 3, 'Which iconic campaign used the slogan "Just Do It."?', 'Adidas', 'Puma', 'Nike', 'Reebok', 'C', 'Nike''s "Just Do It." campaign, launched in 1988, became one of the most recognizable and inspiring slogans in advertising history.', 'https://example.com/nike-just-do-it'),
(1, 4, 'What is programmatic advertising primarily used for?', 'Buying TV spots directly', 'Automated, data-driven media buying', 'Negotiating print ad rates', 'Creating billboard designs', 'B', 'Programmatic advertising uses automated technology and data to buy and sell ad impressions in real-time, optimizing for specific audience segments.', 'https://example.com/programmatic-advertising'),
(1, 5, 'Which of these is an example of MarTech (Marketing Technology)?', 'Microsoft Word', 'Adobe Photoshop', 'CRM software (e.g., Salesforce)', 'Google Chrome', 'C', 'MarTech refers to software and tools used to plan, execute, and measure marketing campaigns, with CRM being a prime example.', 'https://example.com/martech'),
(1, 6, 'What is a "mood board" primarily used for in production?', 'Tracking budgets', 'Scheduling shoots', 'Visualizing the creative direction and aesthetic', 'Writing scripts', 'C', 'Mood boards are collections of images, textures, and colors used to communicate the visual and emotional tone of a project to a creative team.', 'https://example.com/mood-board'),
(1, 7, 'Which NZ brand is famous for its "Bugger" campaign?', 'Fonterra', 'Toyota', 'Air New Zealand', 'Tip Top', 'B', 'The iconic "Bugger" campaign for Toyota Hilux became a cultural phenomenon in New Zealand, known for its humorous and memorable tagline.', 'https://example.com/toyota-bugger'),
(1, 8, 'What is the primary role of an Account Manager in an agency?', 'Creative direction', 'Financial accounting', 'Client relationship management and project oversight', 'Media buying', 'C', 'Account Managers serve as the main point of contact between the agency and the client, ensuring client needs are met and projects run smoothly.', 'https://example.com/account-manager-role'),
(1, 9, 'What does the ASA stand for in New Zealand advertising?', 'Advertising Standards Authority', 'Advisory Services Agency', 'Association of Sales Advertisers', 'Agency Standards Alliance', 'A', 'The Advertising Standards Authority (ASA) is the self-regulatory body for advertising in New Zealand, responsible for maintaining ethical standards.', 'https://example.com/asa-nz'),
(1, 10, 'Which global trend involves brands creating immersive virtual experiences?', 'Influencer Marketing', 'Experiential Marketing', 'Metaverse Marketing', 'Content Marketing', 'C', 'Metaverse marketing involves leveraging virtual worlds and augmented reality to create engaging and immersive brand experiences for consumers.', 'https://example.com/metaverse-marketing');
