# The Thread — Weekly Strategic Wagering Quiz

**The Thread** is an open-source, weekly 10-question strategic wagering quiz built by [TheScovells](https://scovell.xyz/). Players allocate a $100,000 confidence budget across 10 categories before seeing the questions, deploy one-time multipliers, unlock 12 achievement badges, and compete on Individual, Company, and Role leaderboards.

> **The Unscrapable Insight:** Industry newsletters and internal training updates rarely get read. Turning weekly industry news into a high-stakes budget-wagering game with agency leaderboards and collectible badges makes staying sharp genuinely fun.

- **Live App:** [scovell.xyz/thread](https://scovell.xyz/thread/)
- **All Tools:** [scovell.xyz/tools-database](https://scovell.xyz/tools-database/)
- **Source Code License:** GPL 3.0
- **Written & Visual Content License:** CC BY-SA 4.0

---

## Key Features

- **$100k Confidence Budgeting:** Allocate points across 10 categories before seeing the questions (up to $50k per category).
- **Tactical Multipliers & Post-Campaign Analysis:** Deploy 3x *Big Idea* and 0.5x *A/B Test* multipliers with instant explanation cards after each answer.
- **12 Achievement Badges & Multi-Tier Leaderboards:** Track streaks, high-roller wins, personal performance history, and Individual / Company / Role rankings.
- **Built-in Admin Studio (`/thread/admin/`):** Manage quizzes, categories, questions, roles, users, and optional email domain whitelists.
- **Passwordless Magic Links & Strict Isolation:** `thread_session` cookie scoped strictly to `/thread/`.

---

## Self-Hosting & Deployment

- **Requirements:** PHP 8.1+ (`mysqli`) and MySQL 8.0+ / MariaDB 10.4+.
- **Database Setup:** Execute `table_definitions.sql` to create the 12 `thread_*` tables, 10 default categories, 12 badges, and starter quiz.
- **Configuration:**
  - Inside `scovell.xyz`, `config.php` automatically loads `../api/db-config.php`.
  - For standalone hosting, copy `config.example.php` to `config.local.php` and define `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
- **First Run:** Sign in via Magic Link at `/thread/`; the first user is automatically promoted to Admin.
