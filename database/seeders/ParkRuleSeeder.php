<?php

namespace Database\Seeders;

use App\Models\ParkRule;
use Illuminate\Database\Seeder;

class ParkRuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rules = [
            [
                'rule_name' => 'Proper Swimming Pool Attire',
                'rule_descriptions' => 'Proper swimwear (rash guards, swim trunks, bathing suits) is required when entering swimming pools. Cotton t-shirts, denim pants, and undergarments are strictly prohibited in the water.',
            ],
            [
                'rule_name' => 'Outside Food & Corkage Policy',
                'rule_descriptions' => 'Guests may bring their own food and non-alcoholic beverages with zero corkage fee. Free outdoor grilling stations are provided for guest use. Please bring your own charcoal and cooking utensils.',
            ],
            [
                'rule_name' => 'Quiet Hours & Respect',
                'rule_descriptions' => 'Quiet hours are observed from 10:00 PM to 6:00 AM to ensure comfort for overnight guests and nearby nature surroundings. High-volume sound systems must be lowered.',
            ],
            [
                'rule_name' => 'Clean As You Go (CLAYGO)',
                'rule_descriptions' => 'Help maintain the pristine beauty of our park. Please clean up your cottage area before departure and place all trash into labeled waste segregation bins.',
            ],
            [
                'rule_name' => 'Pet Policy & Guidelines',
                'rule_descriptions' => 'Pets are warmly welcome inside the park premises but must be kept on a leash at all times. Pet owners are solely responsible for cleaning up after their pets.',
            ],
            [
                'rule_name' => 'Designated Smoking Areas',
                'rule_descriptions' => 'Smoking and vaping are only permitted in designated smoking zones away from cottages, dining pavilions, and children swimming areas.',
            ],
            [
                'rule_name' => 'Booking & Reservation Policy',
                'rule_descriptions' => "Instant Reservation Confirmation: Your booking is instantly locked upon completion of the reservation procedure and downpayment submission.\nAdvance Reservations: Advance online booking is strongly encouraged to guarantee slot availability for cottages, huts, overnight stays, and private amenities.\nAccurate Guest Information: Guests must supply valid, verifiable contact numbers, full names, and active email addresses to receive check-in passes and reservation notices.\nAmenity Capacity Limits: Each park amenity has an enforced maximum capacity. Any extra visitors beyond the listed limit must be declared and settled at the entrance counter upon arrival.",
            ],
            [
                'rule_name' => 'Payment & 50% Downpayment Policy',
                'rule_descriptions' => "50% Downpayment Required: A non-refundable 50% initial downpayment is mandatory to lock and guarantee your reservation slot.\nRemaining 50% Balance: The remaining 50% balance must be settled upon arrival at the park entrance counter before access to reserved amenities is permitted.\nPayment Channels: Online downpayments may be settled via GCash, QRPh, or supported bank transfers. Front-desk payments accept cash and verified e-wallets.\nProof of Payment: Guests paying online must enter the correct reference number and provide a legible payment screenshot when required for validation.",
            ],
            [
                'rule_name' => 'Cancellation & Rescheduling Policy',
                'rule_descriptions' => "Strictly No Refund: All deposits, downpayments, and reservation fees are strictly final and non-refundable under normal booking conditions.\nRescheduling Requests: Rescheduling is allowed if requested at least forty-eight (48) hours prior to the reserved visit date, subject to slot availability and park management approval.\nNo-Show Policy: Guests who fail to arrive on their scheduled visit date without prior notice automatically forfeit their slot and deposit.\nForce Majeure: In events of severe storms, typhoons, or natural calamities declared by local authorities, bookings may be rescheduled without extra penalty.",
            ],
            [
                'rule_name' => 'Check-in, Visiting Hours & Check-out Policy',
                'rule_descriptions' => "Park Visiting Hours: Daytime visits run from 8:00 AM to 5:00 PM. Overnight stays begin at 6:00 PM with check-out at 8:00 AM the following morning (subject to current park schedule settings).\nQR Pass & Valid ID: Guests must present their generated Booking QR Code (digital or printed) along with at least one valid government or student ID at the entrance counter for express check-in.\nHolding Period: Reserved facilities will be held for up to two (2) hours from the scheduled arrival time. Please notify the park in advance for late arrivals.",
            ],
            [
                'rule_name' => 'Guest Responsibilities & Supervision',
                'rule_descriptions' => "Supervision of Minors: Minors and children must be supervised by a responsible adult at all times, especially near swimming pools and riverbanks.\nRespectful Conduct: Courtesy and respect towards fellow park visitors, nature, and park personnel are required. Harassment or violent misconduct is cause for immediate ejection.",
            ],
            [
                'rule_name' => 'Property Damage & Personal Belongings',
                'rule_descriptions' => "Damage Liability: Guests are held financially accountable for any damage, loss, or breakage caused to park property, furniture, or rental gear due to negligence or misuse.\nPersonal Belongings: Hinaguan Nature Park management is not liable for lost, stolen, or unattended personal items. Please safeguard your belongings.\nItem Turnover: All rented park utensils, cooking equipment, sports materials, or life jackets must be returned in good condition.",
            ],
            [
                'rule_name' => 'Weather & Riverfront Safety Policy',
                'rule_descriptions' => "Riverfront Safety: River water levels and currents vary according to rainfall. Park management reserves the right to temporarily close river access during rapid water surges for safety.\nRain or Shine Operations: Outdoor amenities operate rain or shine unless severe flood alerts or official typhoon warnings are issued.\nLife Vests: Use of personal flotation devices or life vests is strongly encouraged for non-swimmers and children near the river.",
            ],
            [
                'rule_name' => 'Privacy & Personal Information (RA 10173)',
                'rule_descriptions' => "Data Privacy Compliance: In accordance with Republic Act 10173 (Data Privacy Act of 2012), guest information is gathered exclusively for reservation processing, QR pass generation, and park safety communication.\nConfidentiality: Your personal information will never be shared, sold, or disclosed to unauthorized third parties without explicit consent.\nData Security: Reasonable administrative and technical security measures are deployed to safeguard your personal details from unauthorized access.",
            ],
            [
                'rule_name' => 'System Usage & Fair Use Rules',
                'rule_descriptions' => "Legitimate Bookings Only: Creating bogus, spam, or speculative reservations without intention of payment will result in immediate IP banning and customer blacklisting.\nFair Use & Security: Attempting to tamper with reservation forms, bypass security validations, or use automated bots is illegal and strictly prohibited.\nPrice & Information Accuracy: While we endeavor to maintain up-to-date data, park management reserves the right to resolve any clerical errors in pricing or availability prior to booking confirmation.",
            ],
        ];

        foreach ($rules as $rule) {
            ParkRule::firstOrCreate(
                ['rule_name' => $rule['rule_name']],
                ['rule_descriptions' => $rule['rule_descriptions']]
            );
        }
    }
}
