<?php

/*
 * Average on-the-ground prices per destination, in Philippine pesos (PHP).
 * These are approximate mid-range benchmarks (not live rates) used to
 * explain WHY a destination sits at its cost level:
 *
 *   hotel_avg_per_night      – mid-range hotel / inn, per room per night
 *   food_avg_per_day         – three meals a day at local restaurants, per person
 *   transport_avg_per_day    – local getting-around (tricycle, Grab, train…), per person
 *   activities_avg_per_day   – tours, entrance and environmental fees, per person
 *   price_reasons            – one reason per line
 *
 * Every peso amount written in price_reasons is the same value as the matching
 * price field above it, so the reasons never contradict the price boxes.
 * Costs NOT in the boxes (airfare, bus to the destination, arrival fees) are
 * mentioned without amounts. If a price is edited, edit its sentence too.
 *
 * Shared by the backfill migration and DestinationSeeder so both agree.
 */
return [
    'Baguio' => [
        'hotel_avg_per_night'    => 2500,
        'food_avg_per_day'       => 800,
        'transport_avg_per_day'  => 400,
        'activities_avg_per_day' => 500,
        'price_reasons' => implode("\n", [
            'Many hotels, inns and transient houses keep a mid-range room at about ₱2,500 per night, though rates rise on weekends, holidays and during Panagbenga.',
            'Affordable food — night market, carinderias and local cafés — about ₱800 per person per day.',
            'Taxis and jeepneys are cheap, about ₱400 per person per day.',
            'Most parks (Burnham, Mines View, Wright Park) are free or have small fees, about ₱500 per person per day.',
            'Reachable by bus from Manila (4–6 hours), so no flight is needed; the bus fare is not included in these prices.',
        ]),
    ],
    'Batanes' => [
        'hotel_avg_per_night'    => 3500,
        'food_avg_per_day'       => 1200,
        'transport_avg_per_day'  => 1500,
        'activities_avg_per_day' => 1000,
        'price_reasons' => implode("\n", [
            'Few hotels; lodging is mostly homestays and small inns, so a room averages about ₱3,500 per night.',
            'Most goods are shipped in by boat, which raises food to about ₱1,200 per person per day.',
            'No public transport for tourists — getting around means a hired van or tricycle, about ₱1,500 per person per day.',
            'North Batan, South Batan and Sabtang tours with entrance fees add about ₱1,000 per person per day.',
            'Remote island province with only a few flights from Manila/Clark; airfare is not included in these prices but is the biggest extra cost.',
        ]),
    ],
    'Boracay' => [
        'hotel_avg_per_night'    => 4500,
        'food_avg_per_day'       => 1500,
        'transport_avg_per_day'  => 600,
        'activities_avg_per_day' => 1500,
        'price_reasons' => implode("\n", [
            'Premium beach island — beachfront hotels on Stations 1 and 2 average about ₱4,500 per night, higher in peak season (Dec–May).',
            'Restaurants along White Beach are priced for tourists, about ₱1,500 per person per day.',
            'Tricycles and e-trikes around the island cost about ₱600 per person per day.',
            'Water activities (island hopping, parasailing, helmet diving) average about ₱1,500 per person per day.',
            'The boat from Caticlan plus the terminal and environmental fees are paid on arrival and are not included in these prices.',
        ]),
    ],
    'Bohol' => [
        'hotel_avg_per_night'    => 2500,
        'food_avg_per_day'       => 900,
        'transport_avg_per_day'  => 800,
        'activities_avg_per_day' => 800,
        'price_reasons' => implode("\n", [
            'Wide range of lodging — budget inns in Tagbilaran to resorts in Panglao — averages about ₱2,500 per night.',
            'Local food is affordable outside the resort strips, about ₱900 per person per day.',
            'The countryside tour is usually a hired van shared by the group, about ₱800 per person per day.',
            'Entrance fees (Chocolate Hills, tarsier sanctuary) and the Loboc river cruise come to about ₱800 per person per day.',
        ]),
    ],
    'Cebu City' => [
        'hotel_avg_per_night'    => 2200,
        'food_avg_per_day'       => 800,
        'transport_avg_per_day'  => 500,
        'activities_avg_per_day' => 600,
        'price_reasons' => implode("\n", [
            'Major city with many hotels; competition keeps a mid-range room at about ₱2,200 per night.',
            'Local food (lechon, carinderias, street food) is inexpensive, about ₱800 per person per day.',
            'Jeepneys, taxis and Grab are widely available, about ₱500 per person per day.',
            'City sights have small entrance fees, about ₱600 per person per day; side trips like Oslob or Moalboal cost more.',
        ]),
    ],
    'El Nido, Palawan' => [
        'hotel_avg_per_night'    => 4000,
        'food_avg_per_day'       => 1300,
        'transport_avg_per_day'  => 700,
        'activities_avg_per_day' => 1400,
        'price_reasons' => implode("\n", [
            'High international demand and limited power and water infrastructure keep rooms at about ₱4,000 per night.',
            'Supplies come from far away, so food averages about ₱1,300 per person per day.',
            'Tricycles around town cost about ₱700 per person per day.',
            'Island-hopping tours (A–D) plus the eco-tourism fee average about ₱1,400 per person per day.',
            'Remote — a 5–6 hour van ride from Puerto Princesa or a pricey direct flight; that trip is not included in these prices.',
        ]),
    ],
    'Coron, Palawan' => [
        'hotel_avg_per_night'    => 3500,
        'food_avg_per_day'       => 1200,
        'transport_avg_per_day'  => 600,
        'activities_avg_per_day' => 1500,
        'price_reasons' => implode("\n", [
            'Small town with limited hotel supply in peak season — rooms average about ₱3,500 per night.',
            'Most supplies are shipped in, so food is about ₱1,200 per person per day.',
            'Tricycles around town cost about ₱600 per person per day.',
            'Island tours plus the environmental fee at each lake and lagoon average about ₱1,500 per person per day.',
        ]),
    ],
    'Siargao Island' => [
        'hotel_avg_per_night'    => 2500,
        'food_avg_per_day'       => 1000,
        'transport_avg_per_day'  => 700,
        'activities_avg_per_day' => 900,
        'price_reasons' => implode("\n", [
            'A mix of surf hostels and upscale resorts gives a mid-range room of about ₱2,500 per night.',
            'General Luna cafés are pricier than the rest of the island; food averages about ₱1,000 per person per day.',
            'Most visitors rent a motorbike or ride habal-habal, about ₱700 per person per day including fuel.',
            'Surf lessons and island hopping (Naked, Daku, Guyam) average about ₱900 per person per day.',
        ]),
    ],
    'Tagaytay' => [
        'hotel_avg_per_night'    => 2000,
        'food_avg_per_day'       => 700,
        'transport_avg_per_day'  => 300,
        'activities_avg_per_day' => 400,
        'price_reasons' => implode("\n", [
            'Close to Manila (about 2 hours by bus), so most trips are day trips or one-night stays; rooms average about ₱2,000 per night.',
            'Many affordable restaurants (bulalo, local cafés), about ₱700 per person per day.',
            'Jeepneys and tricycles along the ridge cost about ₱300 per person per day.',
            'Picnic Grove, People\'s Park and similar spots have small entrance fees, about ₱400 per person per day.',
        ]),
    ],
    'Davao City' => [
        'hotel_avg_per_night'    => 2000,
        'food_avg_per_day'       => 700,
        'transport_avg_per_day'  => 400,
        'activities_avg_per_day' => 600,
        'price_reasons' => implode("\n", [
            'Large city with plenty of mid-range hotels — about ₱2,000 per night.',
            'Fresh produce and seafood are abundant and cheap, about ₱700 per person per day.',
            'Metered taxis are affordable, about ₱400 per person per day.',
            'Side trips (Samal Island, Eden Nature Park) average about ₱600 per person per day.',
        ]),
    ],
    'Sagada' => [
        'hotel_avg_per_night'    => 1200,
        'food_avg_per_day'       => 500,
        'transport_avg_per_day'  => 300,
        'activities_avg_per_day' => 400,
        'price_reasons' => implode("\n", [
            'Lodging is mostly simple inns and homestays, about ₱1,200 per night.',
            'Small-town eateries keep food at about ₱500 per person per day.',
            'Most places are walkable; jeepney or van rides to trailheads are about ₱300 per person per day.',
            'The environmental fee and required guide fees (split by the group) come to about ₱400 per person per day.',
            'The long overnight bus from Manila is the main extra cost and is not included in these prices.',
        ]),
    ],
    'Bali' => [
        'hotel_avg_per_night'    => 3000,
        'food_avg_per_day'       => 1000,
        'transport_avg_per_day'  => 800,
        'activities_avg_per_day' => 1200,
        'price_reasons' => implode("\n", [
            'Guesthouses and private villas are good value, averaging about ₱3,000 per night.',
            'Local warungs are cheap and tourist restaurants pricier — about ₱1,000 per person per day.',
            'No train system — tourists use a hired driver, Grab/Gojek or a rented scooter, about ₱800 per person per day.',
            'Temple entrance fees and day tours (Ubud, Nusa Penida) average about ₱1,200 per person per day.',
            'Airfare from Manila and the Bali tourist levy paid on entry are not included in these prices.',
        ]),
    ],
    'Bangkok' => [
        'hotel_avg_per_night'    => 2200,
        'food_avg_per_day'       => 700,
        'transport_avg_per_day'  => 400,
        'activities_avg_per_day' => 900,
        'price_reasons' => implode("\n", [
            'A huge hotel supply keeps a mid-range room at about ₱2,200 per night.',
            'Street food is very cheap — about ₱700 per person per day.',
            'BTS Skytrain, MRT and river boats keep transport at about ₱400 per person per day.',
            'Paid sights like the Grand Palace and major temples average about ₱900 per person per day.',
        ]),
    ],
    'Tokyo' => [
        'hotel_avg_per_night'    => 6500,
        'food_avg_per_day'       => 2500,
        'transport_avg_per_day'  => 900,
        'activities_avg_per_day' => 1500,
        'price_reasons' => implode("\n", [
            'One of the world\'s highest-cost cities — even small business hotels average about ₱6,500 per night.',
            'Meals cost more than in Southeast Asia, about ₱2,500 per person per day.',
            'Train fares are charged by distance and add up to about ₱900 per person per day of sightseeing.',
            'Attractions like teamLab, Shibuya Sky and museums average about ₱1,500 per person per day; theme parks cost more.',
        ]),
    ],
    'Singapore' => [
        'hotel_avg_per_night'    => 7000,
        'food_avg_per_day'       => 2000,
        'transport_avg_per_day'  => 600,
        'activities_avg_per_day' => 2000,
        'price_reasons' => implode("\n", [
            'Land is scarce, so hotel rates are among the highest in Southeast Asia — about ₱7,000 per night.',
            'Hawker centres are affordable but restaurants are expensive; food averages about ₱2,000 per person per day.',
            'The MRT is cheap and efficient — about ₱600 per person per day, the one low cost.',
            'Major attractions (Gardens by the Bay domes, Sentosa, Universal Studios) average about ₱2,000 per person per day.',
        ]),
    ],
    'Kuala Lumpur' => [
        'hotel_avg_per_night'    => 2000,
        'food_avg_per_day'       => 700,
        'transport_avg_per_day'  => 400,
        'activities_avg_per_day' => 700,
        'price_reasons' => implode("\n", [
            'Strong hotel competition — even 4-star hotels are affordable; a mid-range room is about ₱2,000 per night.',
            'Mamak stalls and hawker food keep meals cheap, about ₱700 per person per day.',
            'LRT, MRT and Grab are inexpensive, about ₱400 per person per day.',
            'Many sights are free (Batu Caves, Merdeka Square); paid ones like the Petronas Towers deck average about ₱700 per person per day.',
        ]),
    ],
    'Seoul' => [
        'hotel_avg_per_night'    => 4000,
        'food_avg_per_day'       => 1800,
        'transport_avg_per_day'  => 600,
        'activities_avg_per_day' => 1000,
        'price_reasons' => implode("\n", [
            'High-income city — hotels in Myeongdong and Hongdae average about ₱4,000 per night.',
            'Meals cost more than in Southeast Asia, about ₱1,800 per person per day; Korean BBQ costs more.',
            'The subway with a T-money card is affordable, about ₱600 per person per day.',
            'Palaces are cheap, but N Seoul Tower and theme parks bring activities to about ₱1,000 per person per day.',
        ]),
    ],
    'Ho Chi Minh City' => [
        'hotel_avg_per_night'    => 1800,
        'food_avg_per_day'       => 600,
        'transport_avg_per_day'  => 350,
        'activities_avg_per_day' => 600,
        'price_reasons' => implode("\n", [
            'Very low cost of living — good hotels average about ₱1,800 per night.',
            'Street food like pho and banh mi keeps food at about ₱600 per person per day.',
            'Grab bikes and taxis are very cheap, about ₱350 per person per day.',
            'Museums have low fees; Cu Chi tunnels and Mekong day tours average about ₱600 per person per day.',
        ]),
    ],
    'Phuket' => [
        'hotel_avg_per_night'    => 3000,
        'food_avg_per_day'       => 1100,
        'transport_avg_per_day'  => 900,
        'activities_avg_per_day' => 1500,
        'price_reasons' => implode("\n", [
            'Beach-resort pricing — a mid-range room averages about ₱3,000 per night, varying between Patong, Kata and quieter beaches.',
            'Food is affordable away from the beachfront, about ₱1,100 per person per day.',
            'Taxis and tuk-tuks have no meters, so transport is higher than in Bangkok — about ₱900 per person per day.',
            'Island tours (Phi Phi, James Bond Island) average about ₱1,500 per person per day.',
        ]),
    ],
];
