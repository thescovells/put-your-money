<?php
$app_slug = 'thread';
$page_title = 'API & Endpoints - The Thread';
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
                The Thread uses server-rendered PHP views paired with lightweight JSON AJAX endpoints for real-time quiz gameplay and answer processing.
            </p>
        </div>

        <div class="bg-brand-dark text-brand-light p-6 md:p-8 messy-border space-y-3">
            <h3 class="font-display font-black text-xl uppercase text-brand-orange">Session &amp; Isolation</h3>
            <ul class="space-y-2 text-sm text-gray-300 list-disc list-inside">
                <li><strong>Session Cookie:</strong> Scoped strictly to <code class="text-white">/thread/</code> under <code class="text-white">thread_session</code> (HttpOnly, SameSite=Lax).</li>
                <li><strong>Database Prefix:</strong> All 12 tables are prefixed with <code class="text-white">thread_</code>.</li>
            </ul>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Authentication</h4>
                <code class="block text-xs bg-gray-100 p-2">POST /thread/request_login.php</code>
                <code class="block text-xs bg-gray-100 p-2">GET /thread/login.php?token=&lt;token&gt;</code>
                <p class="text-xs text-gray-600">Generates and validates 15-minute single-use magic links.</p>
            </div>
            <div class="bg-white p-6 messy-border space-y-2">
                <h4 class="font-display font-black uppercase text-brand-orange">Live Quiz Gameplay (JSON)</h4>
                <code class="block text-xs bg-gray-100 p-2">GET /thread/get_question.php</code>
                <code class="block text-xs bg-gray-100 p-2">POST /thread/process_answer.php</code>
                <p class="text-xs text-gray-600">Fetches the next quiz question, scores wagers &amp; multipliers, triggers the achievement engine, and returns Post-Campaign Analysis.</p>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>
