<?php
$app_slug = 'thread';
$page_title = 'How to Play & Admin Manual - The Thread';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-dark text-brand-orange text-xs font-black uppercase tracking-widest px-3 py-1">Player &amp; Admin Guide</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                Manual &amp; Rules
            </h2>
            <p class="text-xl text-gray-700 font-medium max-w-3xl">
                How to play the weekly 10-question wagering quiz and run your own weekly industry or team quiz season.
            </p>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">01</span>
                <h3 class="font-display font-black text-2xl uppercase">Sign In &amp; Allocate Your $100k Budget</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Passwordless Magic Link:</strong> Enter your email at <a href="/thread/" class="text-brand-orange underline font-semibold">/thread/</a> to receive a single-use 15-minute login link. The first user on a fresh install is automatically promoted to Admin.</li>
                <li><strong>Allocate Before Seeing Questions:</strong> Distribute your $100,000 budget across the 10 categories (up to $50,000 max per category) based on your confidence.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border-alt space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-dark text-brand-orange font-display font-black text-xl px-3 py-1">02</span>
                <h3 class="font-display font-black text-2xl uppercase">Play &amp; Deploy Multipliers</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Answer 10 Questions:</strong> Win the points you wagered in that category when correct; lose your wager when wrong.</li>
                <li><strong>Special Multipliers:</strong> Use one-time tactical tools like <em>The Big Idea (3x)</em> when you&rsquo;re certain or <em>A/B Test (0.5x)</em> to hedge risk on a tough category.</li>
                <li><strong>Earn Badges &amp; Track Performance:</strong> Unlock 12 achievement badges and inspect your percentile rank, historical performance, and Company/Role leaderboards.</li>
            </ul>
        </div>

        <div class="bg-white p-8 messy-border space-y-4">
            <div class="flex items-center gap-4">
                <span class="bg-brand-orange text-white font-display font-black text-xl px-3 py-1">03</span>
                <h3 class="font-display font-black text-2xl uppercase">Running Weekly Quizzes (Admins)</h3>
            </div>
            <ul class="space-y-2.5 text-gray-700 text-sm leading-relaxed list-disc list-inside">
                <li><strong>Admin Panel:</strong> Admins can visit <code class="bg-gray-100 px-1.5 py-0.5 text-xs">/thread/admin/</code> to create new weekly quizzes, edit the 10 categories, add 10 questions with Post-Campaign Analysis notes, and manage user roles.</li>
                <li><strong>Optional Domain Whitelist:</strong> By default, any email can join. Add company domains under <em>Admin &rarr; Domains</em> if you want to restrict an instance to specific organizations.</li>
            </ul>
        </div>

        <div class="pt-4 flex flex-wrap gap-4">
            <a href="/thread/" class="bg-brand-dark text-brand-light px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border hover:bg-brand-orange transition-colors">
                Play The Thread &rarr;
            </a>
            <a href="/thread/api.php" class="bg-white text-brand-dark px-8 py-4 font-bold text-sm uppercase tracking-widest messy-border-alt hover:bg-gray-100 transition-colors">
                API &amp; Endpoints
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
