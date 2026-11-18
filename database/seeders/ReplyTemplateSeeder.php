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
                'trigger_topic' => 'When a client sends an initial inquiry asking "How much?", "Rates and packages?", or "Can you send your pricelist?"',
                'template_body' => "Hi {name}! Packages start at 3,900php! Would you like a detailed price list? Kindly click the link here for more details.\n\nRates and Packages:\nhttps://tinyurl.com/mv92jn8f\n\n✨ Please note that our rates are subject to change. Booking early allows you to lock in our lowest rates before prices increase.✨\n\n[SEND_PACKAGE_IMAGES]\n\nHi {name} 👋 I'm Neil, here's the package for your review, just let me know po which package you prefer and we can make a quotation po for you 😊 Thank you!",
                'is_active' => true,
            ],
            [
                'title' => 'Perfume Bar Packages & Rates (5ml / 10ml / 30ml)',
                'trigger_topic' => 'When a client asks for Perfume Bar rates, 5ml/10ml/30ml packages, or general pricelist',
                'template_body' => "Hello {name}! ✨ Welcome to **áscents FRAGRANCE** 🤍\n\nHere are our **PERFUME BAR (5ml–30ml Luxury Perfume Packages)** in Spray Glass Bottles (25% Oil-Based Inspired Scents):\n\n✨ **CLASSIC (5ml Spray Glass Bottle)**\n• 35 pax: ₱3,900.00\n• 50 pax: ₱5,500.00\n• 100 pax: ₱10,500.00\n• 150 pax: ₱15,300.00\n• 200 pax: ₱19,000.00\n\n🌿 **PREMIUM (10ml Spray Glass Bottle)**\n• 50 pax: ₱6,000.00\n• 70 pax: ₱8,000.00\n• 100 pax: ₱11,000.00\n• 150 pax: ₱16,350.00\n• 200 pax: ₱20,000.00\n\n🥂 **GRAND (30ml Spray Glass Bottle + Free Organza Pouch)**\n• 50 pax: ₱8,000.00\n• 70 pax: ₱11,500.00\n• 100 pax: ₱16,300.00\n• 150 pax: ₱24,300.00\n• 200 pax: ₱32,200.00\n*(For 200pax and above, rates will be provided upon quotation.)*\n\n🎁 **Inclusions & Freebies:** Thematic Bar Set-Up, Personalized Bottle Labels & Claiming Stubs, Fragrance Bar Attendants, 2 Extra Souvenirs for the celebrant/s, 6 Scents of Choice for 150pax+, and **Free Transportation for 200pax+**!\n🎉 **PROMO:** **₱500 OFF** for 3 months+ Early Booking!\n\nMay we know your **Event Date**, **Venue**, and **Target Pax**, {name}? 🤍",
                'is_active' => true,
            ],
            [
                'title' => 'Home Spray Bar Packages & Rates (50ml)',
                'trigger_topic' => 'When a client asks for Home Spray Bar rates, room/linen spray booth, or 50ml packages',
                'template_body' => "Hello {name}! ✨ Here are our **50ML HOME SPRAY BAR Packages**:\n\n🌿 **INTIMATE (30 pax):** ₱5,000.00\n🌿 **TIMELESS (50 pax):** ₱8,000.00\n✨ **ELITE (80 pax):** ₱11,800.00\n✨ **DELUXE (100 pax):** ₱14,500.00\n🥂 **PRESTIGE (150 pax):** ₱21,450.00\n💎 **SUPREME (200 pax):** ₱28,000.00 *(includes Free Transportation!)*\n\n🍾 **Bottle Upgrade:** Add **₱20/pax** for **Chanel Glass Bottle** (standard is 50ml spray plastic bottle in white cap).\n\n🎁 **Inclusions & Freebies:**\n• Thematic Bar Set-Up + Fragrance Bar Attendants\n• Curated Home Spray Scents of Choice\n• Personalized Label Layout for Bottles & Personalized Claiming Stubs\n• Free Organza Pouch as packaging\n• Two (2) Special Souvenirs for the celebrant/s\n• **PROMO:** **₱500 OFF** for 3 months+ Early Booking!\n\nWhich package size fits your celebration best, {name}? 🤍",
                'is_active' => true,
            ],
            [
                'title' => 'Best Seller Scents Menu (Perfume & Home Spray)',
                'trigger_topic' => 'When a client asks for available scents, scent list, men/women perfumes, or home spray scents',
                'template_body' => "Hello {name}! ✨ Here is our **áscents FRAGRANCE Best Seller Scents Menu**:\n\n💐 **5ML–30ML PERFUME SCENTS**\n\n🕺 **FOR MEN:**\n1. Lacoste Red\n2. Bvlgari Extreme\n3. 1 Million Paco Rabanne\n4. Acqua Di Gio\n5. Versace Eros\n\n💃 **FOR WOMEN:**\n1. Lanvin Eclat D'Arpege\n2. Bvlgari Amethyste\n3. Jo Malone Peony & Blush\n4. Chanel No. 5\n5. Ariana Grande Cloud\n\n🏡 **50ML HOME SPRAY SCENTS**:\n1. Sakura Blossom\n2. Vanilla\n3. Powder Fresh\n4. Fresh Bamboo\n5. Cucumber Melon\n6. Lavender\n\nWhich scents would you love to feature at your event, {name}? 🌿🤍",
                'is_active' => true,
            ],
            [
                'title' => 'Sample Quotation Format (When Client Picks a Package or Asks for Quotation)',
                'trigger_topic' => 'When a client asks for a quotation, sample computation, or selects a specific package and pax',
                'template_body' => "Hello {name}, here’s our sample quotation. If you have any other request for change just let us know. \n\nQUOTATION\n\nPackage: Premium 10ml for 100pax\nSubtotal: 11,000\n\nTranspo Fee: 1,500 (can be waived for 200+ pax packages)\n\nDISCOUNT:\n-500pesos off for 3months early booking (Applicable only if event date is at least 3 months from Today's Date)\n\nDownpayment 50% of\nTotal 12,500 = 6,250",
                'is_active' => true,
            ],
            [
                'title' => '50% Downpayment, Transpo Fee & Booking Handover',
                'trigger_topic' => 'When a client wants to book, asks about downpayment, transportation fee, rental extension, or locking in a date',
                'template_body' => "Hello {name}! ✨ We are so excited to be part of your celebration! 🤍\n\nHere are our booking & reservation details:\n• **Downpayment:** To secure your date, we require a **50% downpayment**.\n• **Early Bird Promo:** **₱500 OFF** for bookings made 3 months+ in advance!\n• **Transportation Fee:** Fixed at **₱1,500** (may increase depending on venue location; **FREE for 200pax+ packages**).\n• **Extension of Rental:** Additional **₱500.00/hour**.\n\nKindly share the following so we can prepare your booking:\n1. Full Name:\n2. Event Date & Time:\n3. Venue Name & Location:\n4. Chosen Package (Perfume Bar or Home Spray Bar + Pax):\n\nI've flagged your conversation for our Booking Coordinator to verify date availability and send your official invoice & 50% downpayment details shortly! 🤍 [HUMAN_HANDOVER_REQUIRED]",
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
