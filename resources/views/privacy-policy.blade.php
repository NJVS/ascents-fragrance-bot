<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-stone-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>Privacy Policy | áscents FRAGRANCE</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full text-stone-800 antialiased py-12 px-4 sm:px-6 lg:px-8">
    <main class="max-w-3xl mx-auto bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <header class="bg-stone-950 text-stone-100 px-8 py-6 border-b border-stone-800 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <img
                    src="{{ asset('images/brand/ascents-logo.png') }}"
                    alt="áscents FRAGRANCE"
                    width="1024"
                    height="353"
                    class="h-10 w-auto object-contain brightness-0 invert"
                />
                <div class="border-l border-stone-800 pl-4">
                    <h1 class="text-sm font-semibold text-white tracking-wide">Privacy Policy</h1>
                    <p class="text-xs text-stone-400">Data Deletion &amp; Messaging Notice</p>
                </div>
            </div>
            <span class="text-xs text-stone-400 shrink-0">Effective: {{ now()->format('F Y') }}</span>
        </header>

        <div class="p-8 space-y-6 text-sm leading-relaxed text-stone-700">
            <section class="space-y-2">
                <h2 class="text-base font-semibold text-stone-900">1. Overview</h2>
                <p>
                    <strong>áscents FRAGRANCE</strong> (<code class="font-mono text-xs bg-stone-100 px-1.5 py-0.5 rounded">@ascents.fragrance</code>) operates an automated customer concierge on Facebook Messenger and Instagram Direct Messages to assist clients inquiring about our Event Perfume Bar and Home Spray Bar giveaway packages.
                </p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-semibold text-stone-900">2. Information We Collect</h2>
                <p>When you send a message to our official Facebook Page or Instagram account, our application receives only the information provided by the Meta Messenger / Instagram Messaging API:</p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Your Meta Page-Scoped User ID (PSID) and basic public profile name (<code class="font-mono text-xs">first_name</code>, <code class="font-mono text-xs">last_name</code>) to greet you properly.</li>
                    <li>The text content and timestamps of messages you send to our page regarding event dates, guest counts, scent selections, and package quotations.</li>
                </ul>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-semibold text-stone-900">3. How We Use Your Information</h2>
                <p>
                    Customer message data is used <strong>solely for responding to your event inquiries, providing package quotations, and coordinating bookings with our team</strong>. We do <strong>not</strong> sell, rent, trade, or share your personal information or conversation history with third-party advertisers or external marketing platforms.
                </p>
            </section>

            <section class="space-y-2">
                <h2 class="text-base font-semibold text-stone-900">4. Data Retention &amp; User Data Deletion Instructions</h2>
                <p>
                    You may request the complete deletion of your conversation history and Page-Scoped ID from our database at any time by:
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Sending the message <strong>"DELETE MY DATA"</strong> directly to our Facebook Page or Instagram account (<code class="font-mono text-xs">@ascents.fragrance</code>), or</li>
                    <li>Contacting our coordinator at <strong>+63 977 762 9410</strong>.</li>
                </ul>
                <p>Upon receiving a deletion request, all associated conversation records are permanently removed within 24 hours.</p>
            </section>

            <footer class="pt-4 border-t border-stone-200 flex items-center justify-between text-xs text-stone-500">
                <span>&copy; {{ now()->year }} áscents FRAGRANCE. All rights reserved.</span>
                <span>Contact: +63 977 762 9410</span>
            </footer>
        </div>
    </main>
</body>
</html>
