<?php

/*
 | The Earn with us programmes, in the order the page shows them.
 |
 | The key is the slug in the URL (/earn-with-us/programmes/{key}) and the
 | value stored on enrolments and leads, so do not rename a key once partners
 | have joined it. Names and descriptions live in lang/{bn,en}/affiliate.php
 | under programmes.{key}.
 |
 | reward_minor   the fixed reward per confirmed result in poisha (BDT x 100);
 |                null shows "set in the Incentive Schedule" until it is decided.
 | courses        the lead form asks which UGV department the student wants.
 | placeholder    a stand-in until the Affiliate Management Cell confirms it:
 |                its page says the details are being finalised. Replace or
 |                remove these before launch.
 */

return [
    'programmes' => [
        'partnership' => ['image' => 'media/affiliate/partnership.svg', 'category' => 'consultancy', 'reward_minor' => null, 'courses' => false, 'placeholder' => false],
        'ambassador' => ['image' => 'media/affiliate/ambassador.svg', 'category' => 'education', 'reward_minor' => null, 'courses' => true, 'placeholder' => false],
        'corporate-training' => ['image' => 'media/affiliate/corporate-training.svg', 'category' => 'training', 'reward_minor' => null, 'courses' => false, 'placeholder' => true],
        'research-collaboration' => ['image' => 'media/affiliate/research-collaboration.svg', 'category' => 'research', 'reward_minor' => null, 'courses' => false, 'placeholder' => true],
        'startup-scout' => ['image' => 'media/affiliate/startup-scout.svg', 'category' => 'innovation', 'reward_minor' => null, 'courses' => false, 'placeholder' => true],
        'internship-placement' => ['image' => 'media/affiliate/internship-placement.svg', 'category' => 'careers', 'reward_minor' => null, 'courses' => false, 'placeholder' => true],
    ],

    /* The smallest withdrawal in poisha. Zero until the Cell sets one. */
    'minimum_withdrawal_minor' => 0,
];
