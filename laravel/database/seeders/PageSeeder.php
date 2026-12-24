<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/** Policy and help page text (editable later in Dashboard > Pages). */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        $phone = '01669242140';
        $email = 'thesecretmoments.ko@gmail.com';
        $contact = "<p>Call or WhatsApp: <a href=\"tel:+880".substr($phone, 1)."\">{$phone}</a> (10 AM to 10 PM, every day)<br>Email: <a href=\"mailto:{$email}\">{$email}</a></p>";

        $pages = [
            'return-refund-policy' => ['Return & Refund Policy', <<<HTML
<p><em>Last updated: 16 December 2026</em></p>
<p>We want you to be happy with every order from The Secret Moments. Because many of our products are intimate or personal-care items, we follow strict hygiene rules. Please read this policy before you order.</p>
<h2>1. Check your parcel at delivery</h2>
<p>Please check the outer box in front of the delivery person. If the parcel is torn, wet, opened or clearly damaged, you may refuse it and call us at once. You only pay the delivery charge if you refuse a parcel that is in good condition.</p>
<h2>2. Items we replace or refund</h2>
<ul>
<li>You received the wrong product, size or colour.</li>
<li>The product is damaged, broken, leaking or expired on arrival.</li>
<li>An item is missing from your order.</li>
</ul>
<p>Tell us within <strong>48 hours</strong> of delivery with your order number and a clear photo or video of the item and the packaging. We will replace the item or refund you after checking it.</p>
<h2>3. Items we cannot return (hygiene)</h2>
<p>For your safety and the safety of other customers, these items cannot be returned or exchanged once the seal or packet is opened or the item has been tried on or used:</p>
<ul>
<li>Condoms, lubricants, intimate washes and other sexual-wellness products</li>
<li>Personal massagers and toys</li>
<li>Emergency pills, pregnancy test strips and other health products</li>
<li>Bras, panties, nightwear, swimwear and shapewear</li>
<li>Cosmetics, perfumes and skin care</li>
<li>Earrings and other piercing jewelry</li>
<li>Pet food once the bag is opened</li>
</ul>
<h2>4. Change of mind</h2>
<p>If you change your mind, unopened and unused items in their original sealed packaging (not listed in section 3) can be returned within <strong>3 days</strong> of delivery. You pay the return delivery charge.</p>
<h2>5. Size exchange (inner garments)</h2>
<p>If a bra, panty or nightwear item does not fit, we can exchange the size once, within 3 days, only if the item is unworn, unwashed, with all tags and the hygiene sticker in place. Return delivery is paid by the customer; we send the new size.</p>
<h2>6. How refunds are paid</h2>
<ul>
<li>Cash on delivery orders: refund to your bKash or Nagad number within 3 to 7 working days after we receive and check the returned item.</li>
<li>Online (SSLCommerz) payments: refund to the same card or wallet within 7 to 10 working days. Bank processing time may vary.</li>
<li>Delivery charges are refunded only when the mistake was ours (wrong, damaged or missing item).</li>
</ul>
<h2>7. Cancelling an order</h2>
<p>You can cancel any time before the parcel is handed to the courier by calling or messaging us. Once the parcel is shipped, it can only be refused at delivery (delivery charge applies).</p>
<h2>8. Contact</h2>
{$contact}
HTML],
            'privacy-policy' => ['Privacy Policy', <<<HTML
<p><em>Last updated: 16 December 2026</em></p>
<p>The Secret Moments ("we", "us") runs the website thesecretmoments.com. Your privacy matters even more to us because we sell personal and intimate products. This policy explains what we collect and how we protect it.</p>
<h2>1. Who can use this site</h2>
<p>This website is only for adults aged <strong>18 years or older</strong>. We do not knowingly collect information from anyone under 18. If you believe a minor has placed an order, contact us and we will delete the data.</p>
<h2>2. What we collect</h2>
<ul>
<li><strong>Order details:</strong> name, mobile number, delivery address, district and any note you write.</li>
<li><strong>Optional:</strong> email address and an alternative phone number.</li>
<li><strong>Payment:</strong> for online payment, you pay on the secure SSLCommerz page. We never see or store your card, bKash or Nagad PIN or password. We only receive a payment confirmation.</li>
<li><strong>Technical data:</strong> IP address, browser type and pages visited, used for security, stopping fake orders and improving the site.</li>
<li><strong>Your browser:</strong> your bag, wishlist and 18+ confirmation are saved in your own browser (local storage).</li>
</ul>
<h2>3. How we use it</h2>
<ul>
<li>To confirm, pack and deliver your order and to send order SMS (OTP code, confirmation, shipping updates).</li>
<li>To answer your questions and handle returns.</li>
<li>To prevent fraud and fake orders.</li>
<li>To send offers, only if you subscribe. You can unsubscribe at any time.</li>
</ul>
<h2>4. Discreet delivery</h2>
<p>Every parcel is packed in a plain box. The courier label shows a general description such as "Personal care items", never the product names. Our SMS messages do not mention product names.</p>
<h2>5. Who we share data with</h2>
<p>We never sell or rent your data. We share only what is needed:</p>
<ul>
<li>Courier companies (Steadfast, Pathao, RedX or others): your name, phone, address and the amount to collect.</li>
<li>SSLCommerz: the amount and contact details needed to process online payment.</li>
<li>SMS provider: your phone number and the message text.</li>
<li>Government authorities, only when the law of Bangladesh requires it.</li>
</ul>
<h2>6. How long we keep it</h2>
<p>We keep order records for accounting for up to 5 years. OTP codes are deleted after a short time. You can ask us to delete your account and personal data, except records the law requires us to keep.</p>
<h2>7. Security</h2>
<p>The site uses HTTPS encryption. Dashboard access is limited to authorised staff with personal logins, and payment and courier keys are stored encrypted.</p>
<h2>8. Your rights</h2>
<p>You can ask to see, correct or delete your personal data, or to stop marketing messages, by contacting us.</p>
<h2>9. Changes</h2>
<p>We may update this policy. The date at the top shows the latest version.</p>
<h2>10. Contact</h2>
{$contact}
HTML],
            'terms-and-conditions' => ['Terms & Conditions', <<<HTML
<p><em>Last updated: 16 December 2026</em></p>
<p>By using thesecretmoments.com or placing an order, you agree to these terms. Please read them carefully.</p>
<h2>1. Age requirement</h2>
<p>You must be at least <strong>18 years old</strong> to use this website and buy from us. By confirming the age check and placing an order you confirm that you are 18 or older. We may cancel any order if we believe the buyer is under 18.</p>
<h2>2. Products and information</h2>
<p>We sell 100% original products. Photos are for illustration; colour and packaging may vary slightly. Health and wellness products are not a replacement for medical advice. Read the label and instructions before use, and consult a doctor if you have allergies, a medical condition or are pregnant.</p>
<h2>3. Prices</h2>
<p>All prices are in Bangladeshi Taka (৳) and include applicable VAT unless stated. Prices and offers may change without notice. The price shown when you place the order is the price you pay.</p>
<h2>4. Orders and confirmation</h2>
<ul>
<li>After you place an order you receive an order number. Our team may call you to confirm before shipping.</li>
<li>We may cancel an order if a product is out of stock, the price was shown wrongly, the phone number cannot be reached, or the order looks fake or fraudulent. If you paid online, we refund you in full.</li>
<li>Repeated fake orders or refused parcels may lead to the phone number being blocked.</li>
</ul>
<h2>5. Payment</h2>
<p>We accept cash on delivery all over Bangladesh and online payment through SSLCommerz (cards, bKash, Nagad and others) when available. For cash on delivery, please keep the exact amount ready.</p>
<h2>6. Delivery</h2>
<ul>
<li>Inside Dhaka: usually 1 to 2 days. Outside Dhaka: usually 2 to 4 days. Delays can happen during holidays, bad weather or courier issues.</li>
<li>Delivery charges are shown at checkout and may change.</li>
<li>All parcels are sent in plain, discreet packaging without product names.</li>
</ul>
<h2>7. Returns and refunds</h2>
<p>Returns and refunds follow our <a href="/page/return-refund-policy">Return &amp; Refund Policy</a>. Opened intimate and hygiene products cannot be returned.</p>
<h2>8. Promo codes and offers</h2>
<p>Promo codes and flash sales have their own conditions (minimum order, dates, one use per customer). They cannot be exchanged for cash and we may end an offer at any time.</p>
<h2>9. Accounts and OTP</h2>
<p>You are responsible for keeping your phone and OTP codes private. Do not share a verification code with anyone, including people who say they are from our team.</p>
<h2>10. Acceptable use</h2>
<p>Do not misuse the website, try to break its security, place fake orders, or copy our content and images without permission.</p>
<h2>11. Liability</h2>
<p>We are not responsible for problems caused by using a product against its instructions. Our total liability for any order is limited to the amount you paid for it.</p>
<h2>12. Governing law</h2>
<p>These terms are governed by the laws of Bangladesh. Any dispute will be handled by the courts of Dhaka, Bangladesh.</p>
<h2>13. Contact</h2>
{$contact}
HTML],
            'about-us' => ['About Us', "<p>The Secret Moments is a Bangladeshi online shop for sexual wellness, intimate care, lingerie, cosmetics, jewelry and pet food. Our promise is simple: original products, honest prices and 100% discreet delivery to every district of Bangladesh.</p><p>Every order is packed in a plain box with no product name, and our team is ready to help on phone and WhatsApp.</p>{$contact}"],
            'how-to-order' => ['How to Order', "<ol><li>Choose a product and tap <strong>Add to bag</strong> or <strong>Buy now</strong>.</li><li>Open your bag and tap <strong>Checkout</strong>.</li><li>Write your name, mobile number and full address, and pick your delivery area.</li><li>Verify your phone with the 6-digit code we send by SMS.</li><li>Choose cash on delivery or online payment and confirm. You will get an order number to track your parcel.</li></ol><p>Need help? Call or WhatsApp <a href=\"tel:+8801669242140\">{$phone}</a>.</p>"],
            'faq' => ['FAQ', "<h2>Will anyone know what I ordered?</h2><p>No. Parcels are plain with no product names, and our SMS never mention products.</p><h2>How much is delivery?</h2><p>Inside Dhaka ৳60, outside Dhaka ৳120 (shown at checkout).</p><h2>Can I pay cash on delivery?</h2><p>Yes, all over Bangladesh.</p><h2>Are the products original?</h2><p>Yes, 100% original products only.</p><h2>How do I track my order?</h2><p>Use <a href=\"/track\">Track order</a> with your order number and phone number.</p>"],
        ];
        foreach ($pages as $slug => [$title, $html]) {
            Page::updateOrCreate(['slug' => $slug], ['title_en' => $title, 'content_en' => $html, 'is_active' => 1, 'meta_title' => $title.' | The Secret Moments']);
        }
    }
}
