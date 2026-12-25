# Put Your Money — Weekly Strategic Wagering Quiz

**Put Your Money** is an open-source, multi-tenant weekly 10-question strategic wagering quiz built by [TheScovells](https://scovell.xyz/). Players allocate a $100,000 confidence budget across 10 categories before seeing the questions, deploy one-time tactical multipliers, unlock 12 achievement badges, and compete on organization-scoped Individual, Company, and Role leaderboards.

> **The Unscrapable Insight:** Industry newsletters and internal training updates rarely get read. Turning weekly industry news into a high-stakes budget-wagering game with team leaderboards and collectible badges makes staying sharp genuinely fun.

- **Live App:** [scovell.xyz/put-your-money](https://scovell.xyz/put-your-money/)
- **All Tools:** [scovell.xyz/tools-database](https://scovell.xyz/tools-database/)
- **Source Code License:** GPL 3.0
- **Written & Visual Content License:** CC BY-SA 4.0

---

## Key Features

- **Full Organization Multi-Tenancy:** Create or join isolated organizations via invite codes or email domains, switch workspaces from the header, and manage each organization independently.
- **$100k Confidence Budgeting:** Allocate points across 10 categories before seeing the questions (up to $50k per category).
- **Tactical Multipliers & Post-Campaign Analysis:** Deploy 3x *Big Idea*, 2x *Strong Insight*, and 0.5x *A/B Test* multipliers with instant explanation cards after each answer.
- **12 Achievement Badges & Multi-Tier Leaderboards:** Track streaks, high-roller wins, personal performance history, and org-scoped Individual / Company / Role rankings.
- **Built-in Organization Admin Studio (`/put-your-money/admin/`):** Manage quizzes, categories, questions, roles, org members, and per-org email domain whitelists.
- **Security Hardened:** Passwordless magic links, strict `/put-your-money/` session cookie (`put_your_money_session`), per-session CSRF protection on all POST endpoints, and 100% prepared SQL statements.

---

## Self-Hosting & Deployment

- **Requirements:** PHP 8.1+ (`mysqli`) and MySQL 8.0+ / MariaDB 10.4+.
- **Database Setup:** Execute `table_definitions.sql` to create the `thread_*` tables (including `thread_orgs` and `thread_org_members`), shared default categories/roles, 12 badges, and a starter quiz.
- **Configuration:**
  - Inside `scovell.xyz`, `config.php` automatically loads `../api/db-config.php`.
  - For standalone hosting, copy `config.example.php` to `config.local.php` and define `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
- **First Run:** Sign in via Magic Link at `/put-your-money/`. New users without an invite code automatically receive their own organization workspace as Org Admin.
