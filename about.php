<?php
$app_slug = 'put-your-money';
$page_title = 'About Put Your Money';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-16">
        <div class="space-y-4">
            <span class="inline-block bg-brand-orange text-white text-xs font-black uppercase tracking-widest px-3 py-1">Joyful Friction &middot; Gamified Knowledge</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                Put your budget where <span class="text-brand-orange">your brain is.</span>
            </h2>
            <p class="text-xl text-gray-700 font-medium max-w-3xl">
                Put Your Money is a multi-tenant weekly 10-question strategic wagering quiz where players allocate a $100,000 confidence budget across 10 categories before seeing the questions—then deploy tactical multipliers to climb Individual, Company, and Role leaderboards within their organization.
            </p>
        </div>

        <!-- The Unscrapable Insight -->
        <div class="bg-brand-dark text-brand-light p-8 md:p-10 messy-border space-y-4">
            <h3 class="text-xs font-black uppercase tracking-[0.2em] text-brand-orange">The Unscrapable Insight</h3>
            <p class="text-2xl md:text-3xl font-display font-bold leading-snug">
                &ldquo;Industry newsletters and internal training updates rarely get read. Turning weekly industry news into a high-stakes budget-wagering game with team leaderboards and collectible badges makes staying sharp genuinely fun.&rdquo;
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="bg-white p-6 messy-border space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">01</div>
                <h4 class="font-display font-bold text-xl uppercase">$100k Confidence Budgeting</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Before answering a single question, allocate your $100,000 budget across 10 categories based on where you back yourself—go All In ($50k) on your specialty or diversify your portfolio.
                </p>
            </div>

            <div class="bg-white p-6 messy-border-alt space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">02</div>
                <h4 class="font-display font-bold text-xl uppercase">Tactical Multipliers &amp; Post-Campaign Analysis</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Leverage one-time-use multipliers like the 3x <em>Big Idea</em> or 0.5x <em>A/B Test</em> hedge, and get instant Post-Campaign Analysis context and source links after every question.
                </p>
            </div>

            <div class="bg-white p-6 messy-border space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">03</div>
                <h4 class="font-display font-bold text-xl uppercase">Achievements &amp; Multi-Tier Leaderboards</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Unlock 12 illustrated achievement badges (<em>Hot Streak</em>, <em>High Roller</em>, <em>Comeback Kid</em>, <em>Perfect Game</em>) and compare scores across Individual, Company, and Role leaderboards.
                </p>
            </div>

            <div class="bg-white p-6 messy-border-alt space-y-3">
                <div class="text-brand-orange font-display font-black text-4xl">04</div>
                <h4 class="font-display font-bold text-xl uppercase">Multi-Tenant Organization Studio</h4>
                <p class="text-gray-700 text-sm leading-relaxed">
                    Spin up your own isolated organization workspace, invite teammates with a code or email domain, and run custom weekly quizzes via <code class="bg-gray-100 px-1.5 py-0.5 text-xs">/put-your-money/admin/</code>.
                </p>
            </div>
        </div>

        <div class="pt-4 flex flex-wrap gap-4">
            <a href="/put-your-money/" class="bg-brand-dark text-brand-light px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border hover:bg-brand-orange transition-colors">
                Play Put Your Money &rarr;
            </a>
            <a href="/put-your-money/manual.php" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border-alt hover:bg-gray-100 transition-colors">
                Read How to Play
            </a>
            <a href="https://github.com/thescovells/put-your-money" target="_blank" rel="noopener noreferrer" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest border-2 border-brand-dark hover:bg-brand-dark hover:text-white transition-colors">
                View Source on GitHub
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
