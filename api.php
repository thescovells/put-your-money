<?php
$app_slug = 'put-your-money';
$page_title = 'API & Endpoints - Put Your Money';
require_once __DIR__ . '/header.php';
?>

<main class="flex-grow">
    <section class="px-6 py-16 md:py-24 max-w-5xl mx-auto space-y-12">
        <div class="space-y-4">
            <span class="inline-block bg-brand-orange text-white text-xs font-black uppercase tracking-widest px-3 py-1">Endpoints &amp; Architecture</span>
            <h2 class="font-display font-black text-4xl md:text-6xl tracking-tighter uppercase leading-none">
                API &amp; Endpoints
            </h2>
            <p class="text-lg text-gray-700 font-medium max-w-3xl">
                Put Your Money uses server-rendered PHP views paired with lightweight JSON AJAX endpoints for real-time quiz gameplay, CSRF-protected state changes, and full organization multi-tenancy.
            </p>
        </div>

        <div class="bg-brand-dark text-brand-light p-6 md:p-8 messy-border space-y-3">
            <h3 class="font-display font-black text-xl uppercase text-brand-orange">Session, CSRF &amp; Multi-Tenant Isolation</h3>
            <ul class="space-y-2 text-sm text-gray-300 list-disc list-inside">
                <li><strong>Session Cookie:</strong> Scoped strictly to <code class="text-white">/put-your-money/</code> under <code class="text-white">put_your_money_session</code> (Secure, HttpOnly, SameSite=Lax).</li>
                <li><strong>CSRF Protection:</strong> All state-changing POST endpoints validate a per-session CSRF token via <code class="text-white">csrf_token</code> or <code class="text-white">X-CSRF-Token</code>.</li>
                <li><strong>Database Prefix:</strong> All tables retain the <code class="text-white">thread_</code> prefix with <code class="text-white">thread_orgs</code>, <code class="text-white">thread_org_members</code>, and <code class="text-white">org_id</code> scoping across quizzes, domains, scores, categories, and roles.</li>
            </ul>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Authentication</h4>
                <code class="block text-xs bg-gray-100 p-2">POST /put-your-money/request_login.php</code>
                <code class="block text-xs bg-gray-100 p-2">GET /put-your-money/login.php?token=&lt;token&gt;</code>
                <p class="text-xs text-gray-600">Generates and validates 15-minute single-use magic links with optional invite code or domain matching.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Organizations</h4>
                <code class="block text-xs bg-gray-100 p-2">POST /put-your-money/org_action.php</code>
                <p class="text-xs text-gray-600">Switches active organization, creates a new organization workspace, or joins an existing organization via invite code.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Live Quiz Gameplay (JSON)</h4>
                <code class="block text-xs bg-gray-100 p-2">GET /put-your-money/get_question.php</code>
                <code class="block text-xs bg-gray-100 p-2">POST /put-your-money/process_answer.php</code>
                <p class="text-xs text-gray-600">Fetches the next org-scoped quiz question, scores wagers &amp; multipliers, triggers the achievement engine, and returns Post-Campaign Analysis.</p>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
