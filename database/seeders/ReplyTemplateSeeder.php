<?php

namespace Database\Seeders;

use App\Models\ReplyTemplate;
use Illuminate\Database\Seeder;

class ReplyTemplateSeeder extends Seeder
{
    /**
     * Seed the reply_templates table with official áscents FRAGRANCE packages, pricing, and scents.
     */
    public function run(): void
    {
        $savedReplies = [
            [
                'title' => 'First-Time General Inquiry + Auto-Send Package Posters',
                'trigger_topic' => 'MANDATORY on EVERY client very first message in a conversation (no prior bot replies yet), even if they already mention event details, pax, or a specific question. Always send this 4-part initial template first, then add [NEXT_CHAT] at the end to answer any specific question in their first message.',
                'template_body' => "Hi! ✨ thank you for your message! Can we please ask for the following details so we can assist you better:\n\nType of event:\nDate & Time:\nLocation/ Venue:\nNo. of pax:\nPackage:\n\n[NEXT_CHAT]\n\nHi {name}! Packages start at 3,900php! Would you like a detailed price list? Kindly click the link here for more details.\n\nRates and Packages:\nhttps://tinyurl.com/mv92jn8f\n\n✨ Please note that our rates are subject to change. Booking early allows you to lock in our lowest rates before prices increase.✨\n\n[SEND_CATALOG_COVER]\n\n[NEXT_CHAT]\n\nHi {name} 👋 I'm Neil, here's the package for your review, just let me know po which package you prefer and we can make a quotation po for you 😊 Thank you!\n\n[SEND_PACKAGE_IMAGES]",
                'is_active' => true,
            ],
            [
                'title' => 'Perfume Bar Packages & Rates (5ml / 10ml / 30ml)',
                'trigger_topic' => 'INTERNAL PRICE MATRIX ONLY — NEVER send this full guide/bullet list as a reply! Once you have BOTH pax and bottle ML/package (including multiple sizes like 5ml, 10ml, and 30ml, or 200+ pax), immediately generate a QUOTATION for every requested option.',
                'template_body' => "Hello {name}! ✨ Welcome to áscents FRAGRANCE 🤍\n\nCLASSIC (5ml Spray Glass Bottle)\n- 35 pax: ₱3,900.00\n- 50 pax: ₱5,500.00\n- 100 pax: ₱10,500.00\n- 150 pax: ₱15,300.00\n- 200 pax: ₱19,000.00 (₱95/pax for 200+ pax)\n\nPREMIUM (10ml Spray Glass Bottle)\n- 50 pax: ₱6,000.00\n- 70 pax: ₱8,000.00\n- 100 pax: ₱11,000.00\n- 150 pax: ₱16,350.00\n- 200 pax: ₱20,000.00 (₱100/pax for 200+ pax)\n\nGRAND (30ml Spray Glass Bottle + Free Organza Pouch)\n- 50 pax: ₱8,000.00\n- 70 pax: ₱11,500.00\n- 100 pax: ₱16,300.00\n- 150 pax: ₱24,300.00\n- 200 pax: ₱32,200.00 (₱161/pax for 200+ pax)",
                'is_active' => true,
            ],
            [
                'title' => 'Home Spray Bar Packages & Rates (50ml)',
                'trigger_topic' => 'INTERNAL PRICE MATRIX ONLY — NEVER send this full guide/bullet list as a reply! Once you have BOTH pax and Homespray 50ml, immediately generate a QUOTATION using these exact rates.',
                'template_body' => "Hello {name}! ✨ Official 50ML HOMESPRAY BAR Rates:\n\n- INTIMATE (30 pax): ₱5,000.00\n- TIMELESS (50 pax): ₱8,000.00\n- ELITE (80 pax): ₱11,800.00\n- DELUXE (100 pax): ₱14,500.00\n- PRESTIGE (150 pax): ₱21,450.00\n- SUPREME (200 pax): ₱28,000.00 (Free Transportation)\n\nBottle Upgrade: +₱20/pax for Chanel Glass Bottle (standard is 50ml white-cap plastic spray bottle).",
                'is_active' => true,
            ],
            [
                'title' => 'Best Seller Scents Menu (Perfume & Home Spray)',
                'trigger_topic' => 'When a client asks for available scents, scent list, men/women perfumes, or home spray scents',
                'template_body' => "Hello {name}! ✨ Here is our áscents FRAGRANCE Best Seller Scents Menu:\n\n5ML-30ML PERFUME SCENTS\n\nFOR MEN:\n1. Lacoste Red\n2. Bvlgari Extreme\n3. 1 Million Paco Rabanne\n4. Acqua Di Gio\n5. Versace Eros\n\nFOR WOMEN:\n1. Lanvin Eclat D'Arpege\n2. Bvlgari Amethyste\n3. Jo Malone Peony & Blush\n4. Chanel No. 5\n5. Ariana Grande Cloud\n\n50ML HOME SPRAY SCENTS:\n1. Sakura Blossom\n2. Vanilla\n3. Powder Fresh\n4. Fresh Bamboo\n5. Cucumber Melon\n6. Lavender\n\nWhich scents would you love to feature at your event, {name}? 🌿🤍\n\n[SEND_SCENTS_IMAGE]",
                'is_active' => true,
            ],
            [
                'title' => 'Sample Scents / 10 x 5ml Tester Kit Request',
                'trigger_topic' => 'When a client asks for sample scents, perfume testers, or scent samples to try or present to clients',
                'template_body' => "Hello {name}! ✨ Yes, we can give a 10 pcs 5ml tester kit for you to check and present to your clients! Kindly share your Lalamove details (Receiver Name, Contact Number, and Drop-off Address/Pin) so we can book it, and please note that delivery is shouldered by the client. 🤍\n\n[SEND_SCENTS_IMAGE]",
                'is_active' => true,
            ],
            [
                'title' => 'Sample Quotation Format (When Client Picks a Package or Asks for Quotation)',
                'trigger_topic' => 'ONLY when a client has specified BOTH pax and bottle ML/package and wants a quotation (only include DISCOUNT if event date is 3+ months away). For mixed packages (e.g. 80pax 10ml + 20pax 30ml), combine into ONE QUOTATION with ONE combined Subtotal and ONE Total. Always follow with [NEXT_CHAT], the Inclusions block, and the matching bottle image tag ([SEND_BOTTLE_5ML], [SEND_BOTTLE_10ML], [SEND_BOTTLE_30ML], [SEND_BOTTLE_50ML], or [SEND_BOTTLE_SHOWCASE] for mixed/multiple bottle types).',
                'template_body' => "Hello {name}, here’s our sample quotation. If you have any other request just let us know.\n\nQUOTATION\n\nPackage: Premium 10ml for 100pax\nSubtotal: 11,000\n\nTranspo Fee: 1,500 (waived for 200+ pax packages)\n\nDownpayment 50% of\nTotal 12,500 = 6,250\n\n[NEXT_CHAT]\n\nPREMIUM PACKAGE\n10ml for 100pax\n\nInclusions:\n- 10ml Spray Glass Bottles\n- 2-4hrs Fragrance Bar Setup\n- Personalized Label For Bottles\n- 2 Perfume Bar Attendants\n- Claiming stub for 100 guests\n- Up to 4 Perfume Scents of Choice\n\nFREEBIES:\n- Two (2) Extra Souvenirs for the celebrant/s\n\nOTHER DETAILS:\n- Extension of Rental: 500 per/hr\n- 1,500 pesos for transportation fee\n- To secure your event we need a 50% downpayment to confirm your booking\n\nAfter downpayment, may we request a sample invitation or theme to match with the perfume bottles labels.\n\n[SEND_BOTTLE_10ML]",
                'is_active' => true,
            ],
            [
                'title' => '50% Downpayment, Transpo Fee & Booking Handover',
                'trigger_topic' => 'ONLY AFTER a quotation has already been given in the thread (never on a first-time "how to book?" inquiry before showing packages and sending a quotation!) and the client now asks to pay the 50% downpayment / DP, requests payment details, or wants to lock in a date',
                'template_body' => "Hello {name}! ✨ We are so excited to be part of your celebration! 🤍\n\nHere are our booking & reservation details:\n- Downpayment: 50% downpayment to secure your date.\n- Transportation Fee: ₱1,500 fixed (may vary by location; FREE for 200pax+ packages).\n- Extension of Rental: Additional ₱500.00/hour.\n\nKindly share your Full Name, Event Date & Time, Venue, and Chosen Package + Pax so we can finalize your reservation.\n\nI've flagged your conversation for our Booking Coordinator to verify date availability and send your official invoice & 50% downpayment details shortly! 🤍 [HUMAN_HANDOVER_REQUIRED]",
                'is_active' => true,
            ],
            [
                'title' => 'Our Address / Pick-Up Details or Group Chat Invite (Human Takeover)',
                'trigger_topic' => 'When a client asks for our pick-up address, company/Lalamove pick-up details, or asks us to join their Facebook Messenger or Viber group chat',
                'template_body' => "Hello {name}! ✨ Of course! Let me connect you with our team right now so we can share our exact details and coordinate directly with you (or join your Facebook Messenger / Viber group chat). Someone from our team will reply shortly! 🤍 [HUMAN_HANDOVER_REQUIRED]",
                'is_active' => true,
            ],
            [
                'title' => 'Email / Formal Quotation or Sample Contract Request (Human Takeover)',
                'trigger_topic' => 'When a client asks for an email copy, PDF, formal quotation, or sample contract to send to their client or team',
                'template_body' => "Hello {name}! ✨ Sure! We'll send an email for the contract/formal quotation right away. May we please ask for your email address so our team can send it to you shortly? 🤍 [HUMAN_HANDOVER_REQUIRED]",
                'is_active' => true,
            ],
            [
                'title' => 'Retail / Single Bottle Perfume Purchase Inquiry',
                'trigger_topic' => 'When a client asks for retail or wants to buy individual perfume bottle(s) instead of booking an event booth',
                'template_body' => "Hello {name}! ✨ Thank you for your interest in áscents FRAGRANCE! We are currently working on our retail line, and by January 2027 we will open our store on Shopee. Stay tuned, and let us know if you ever need a fragrance bar for an upcoming event! 🤍",
                'is_active' => true,
            ],
            [
                'title' => 'Booth Size & Cart Dimensions',
                'trigger_topic' => 'When a client asks for booth size, cart dimensions, measurements, or venue space requirements',
                'template_body' => "Hello {name}! ✨ Here are our Scent Bar Cart dimensions:\n- Length: 4 ft\n- Width (depth): 2 ft\n- Height (overall): 3 ft\n\nPlease see the diagram below for reference! 🤍\n\n[SEND_BOOTH_DIMENSIONS]",
                'is_active' => true,
            ],
            [
                'title' => 'Location, Service Area & Delivery/Setup',
                'trigger_topic' => 'When a client asks where we are located/based, what areas we serve, or how delivery and setup work (NOT asking for our exact Lalamove pick-up street address)',
                'template_body' => "We are located here po in Cavite (we also cater Metro Manila and South Events) and regarding our delivery and setup po, our team takes care of everything!\n\nOur transpo fee fixed rate is 1,500pesos. This may change depending on your venue.\n\nLet us know your exact event's location to confirm if we can serve your area.",
                'is_active' => true,
            ],
        ];

        foreach ($savedReplies as $reply) {
            ReplyTemplate::updateOrCreate(
                ['title' => $reply['title']],
                $reply
            );
        }
    }
}
