<?php

return [
    'meta' => [
        'title' => 'Earn with us',
        'description' => 'Join the RICH partner programmes. Refer clients, students and organisations, and earn a fixed reward for every confirmed result.',
    ],

    'steps' => [
        'signup' => [
            'title' => 'Create an account',
            'body' => 'Register with your email. An existing RICH account can be used to join.',
            'action' => 'Sign up',
        ],
        'programme' => [
            'title' => 'Join a programme',
            'body' => 'Choose any programme and join it in one click.',
            'action' => 'View programmes',
        ],
        'earn' => [
            'title' => 'Earn rewards',
            'body' => 'Receive a fixed reward for every confirmed result, paid to your wallet.',
        ],
        'label' => 'How it works',
        'done' => 'Done',
    ],

    'hero' => [
        'title' => 'Earn with every referral to RICH',
        'lede' => 'Join a partner programme and earn on every confirmed referral.',
    ],

    'programmes' => [
        'heading' => 'Choose a partner programme',
        'details' => 'Details',
        'all' => 'All programmes',
        'placeholder' => 'The details of this programme are being finalised by the Affiliate Management Cell.',
        'join_heading' => 'Join this programme',
        'join_guest' => 'Sign up with your email and you join this programme as soon as your account exists.',
        'join_member' => 'Joining is immediate. You are paid for each result RICH confirms.',
        'others' => 'Other programmes',
        'tabs' => 'Programmes',
        'how' => 'How it works',
        'incentive' => 'Incentive',
        'who' => 'Who can join',
        'conduct' => 'Code of conduct',
    ],

    'provisions' => [
        'heading' => 'Programme terms',
        'lede' => 'These terms apply to every partner programme. Select a term to read it in full.',
        'items' => [
            [
                'Administration',
                'The Affiliate Management Cell of RICH runs all partner programmes. It maintains records, verifies referrals and processes rewards.',
            ],
            [
                'Confidentiality',
                'Personal and client information is used solely for the referral and is never shared with third parties.',
            ],
            [
                'No employment relationship',
                'Participation does not create employment. Partners may not sign contracts or accept payments on behalf of the University or RICH.',
            ],
            [
                'Breach and termination',
                'Misrepresentation, fraud or misuse of the University’s name may result in a warning, forfeiture of rewards and removal. Verified rewards already earned remain payable if you withdraw.',
            ],
            [
                'Disputes',
                'The Cell reviews every dispute. The Director’s decision is final.',
            ],
            [
                'Amendments',
                'RICH may revise this policy and the Incentive Schedules with prior notice. Changes take effect from the date of approval.',
            ],
        ],
    ],

    'close' => [
        'heading' => 'Become a RICH partner',
        'lede' => 'Enter your email to begin. We only ask for details we do not already have.',
        'label' => 'Email address',
        'action' => 'Continue',
        'note' => 'Join any programme in one click. Rewards are paid to your wallet for each result RICH confirms.',
    ],

    'process' => [
        'heading' => 'From referral to reward',
        'lede' => 'Every referral follows the same five stages.',
        'alt' => 'Animation: a partner signs up, joins a programme and submits a referral; RICH verifies it and the reward reaches the partner’s wallet.',
        'stages' => [
            [
                'Sign up',
                'Create your partner account with your email.',
            ],
            [
                'Join a programme',
                'Choose a programme and join in one click.',
            ],
            [
                'Submit a referral',
                'Add the client, student or organisation from your dashboard.',
            ],
            [
                'RICH verifies',
                'The Affiliate Management Cell confirms the result.',
            ],
            [
                'Get paid',
                'A fixed reward reaches your wallet, ready to withdraw to bKash or a bank.',
            ],
        ],
    ],

    'join' => [
        'title' => 'Sign up to earn with RICH',
        'email' => [
            'heading' => 'What is your email?',
            'lede' => 'If it already has a RICH account, you can join with it.',
        ],
        'connect' => [
            'heading' => 'This email already has an account',
            'lede' => ':email is registered with RICH. Join us as a partner with this account?',
            'password' => 'Password for this account',
            'action' => 'Yes, join as a partner',
            'keep' => 'Your other roles stay as they are. The account gains the affiliate role.',
            'forgot' => 'Forgot your password?',
        ],
        'create' => [
            'heading' => 'Create your partner account',
            'lede' => 'For :email',
            'name' => 'Full name',
            'phone' => 'Phone',
            'password' => 'Password',
            'password_confirmation' => 'Confirm password',
            'password_hint' => 'At least 8 characters.',
            'action' => 'Create account',
        ],
        'signed_in' => [
            'heading' => 'Join as a partner',
            'lede' => 'You are signed in as :name (:email). Add the affiliate role to this account?',
            'action' => 'Yes, join as a partner',
        ],
        'chosen' => 'You will join the :programme as soon as your account is ready.',
        'change' => 'Use a different email',
        'wrong_password' => 'That password does not match this account.',
        'note' => 'Joining a programme takes one click. You are paid for each result RICH confirms.',
        'back' => 'Back to Earn with us',
    ],

    'reward' => [
        'amount' => 'BDT :amount per confirmed result',
        'schedule' => 'Reward set in the Incentive Schedule',
    ],

    'categories' => [
        'consultancy' => 'Consultancy', 'education' => 'Education', 'training' => 'Training',
        'research' => 'Research', 'innovation' => 'Innovation', 'careers' => 'Careers',
    ],

    'dashboard' => [
        'brand' => 'Affiliate partners',
        'navigation' => 'Partner dashboard',
        'nav' => [
            'dashboard' => 'Dashboard', 'programmes' => 'Programmes', 'leads' => 'My leads',
            'wallet' => 'Wallet', 'profile' => 'Profile', 'menu' => 'Menu', 'close' => 'Close menu',
        ],
        'help' => 'Need help?',
        'help_body' => 'Partner support',
        'sign_out' => 'Sign out',
        'language' => 'বাংলা',
        'welcome' => 'Welcome back, :name',
        'welcome_new' => [
            'created' => 'Your partner account is ready. Join a programme to start earning.',
            'connected' => 'The affiliate role is now on your account. Join a programme to start earning.',
        ],
        'earned_so_far' => 'You have earned :amount so far.',
        'waiting' => '{0} No leads are waiting for confirmation.|{1} One lead is waiting for confirmation.|[2,*] :count leads are waiting for confirmation.',
        'stats' => ['balance' => 'Balance', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'earned' => 'Total earned'],
        'recent' => 'Recent leads',
        'recent_empty' => 'No leads yet. Join a programme, then record each student or client before the admission or deal.',
        'all_leads' => 'All leads',
        'earnings' => 'Earnings',
        'earnings_caption' => 'Rewards paid into your wallet in the last six months, in BDT',
        'code' => 'Partner code',
        'programmes_lead' => 'Join a programme to start earning.',
        'joined' => 'You joined the :programme. Record a lead to start earning.',
        'joined_badge' => 'Joined',
        'join' => 'Join programme',
        'create_lead' => 'Create lead',
        'view' => 'Details',
        'lead_join_first' => 'Join this programme before recording a lead.',
        'lead_saved' => 'Thanks! We will notify you after confirmation.',
        'about' => 'About this programme',
        'how' => 'How to earn',
        'reward_label' => 'Per confirmed result',
        'payout' => 'bKash or bank',
        'payout_label' => 'Payout',
        'back' => 'All programmes',
    ],

    'leads' => [
        'title' => 'My leads',
        'new' => 'New lead',
        'create_title' => 'Create lead',
        'cancel' => 'Cancel',
        'submit' => 'Submit lead',
        'programme' => 'Programme',
        'name' => 'Name',
        'phone' => 'Phone number',
        'interest' => 'What they need',
        'course' => 'Department',
        'course_pick' => 'Choose a department',
        'expected_on' => 'Expected date',
        'date' => 'Date',
        'status' => 'Status',
        'statuses' => [
            'pending' => 'Pending', 'review' => 'Under review', 'confirmed' => 'Confirmed',
            'paid' => 'Paid', 'not_confirmed' => 'Not confirmed',
        ],
        'all' => 'All',
        'filter' => 'Filter by status',
        'empty' => 'No leads here yet.',
        'no_programme' => 'Join a programme first: each lead is recorded under a programme you have joined.',
        'early' => 'Record the lead before the admission or deal, so RICH knows you referred them.',
    ],

    'wallet' => [
        'title' => 'Wallet',
        'available' => 'Available balance',
        'withdraw_to' => 'Withdraw to',
        'bkash' => 'bKash',
        'bank' => 'Bank account',
        'amount' => 'Amount (BDT)',
        'number' => 'bKash number',
        'bank_name' => 'Bank name',
        'account_name' => 'Account name',
        'account_number' => 'Account number',
        'branch' => 'Branch (optional)',
        'request' => 'Request withdrawal',
        'recent' => 'Recent requests',
        'empty' => 'No withdrawal requests yet.',
        'statuses' => ['processing' => 'Processing', 'paid' => 'Paid', 'rejected' => 'Rejected'],
        'requested' => 'Your withdrawal request has been sent. RICH will process it.',
        'too_much' => 'That is more than your available balance.',
        'nothing' => 'Confirmed rewards land here. You can withdraw once there is a balance.',
        'minimum' => 'Minimum withdrawal: :amount',
    ],

    'profile' => [
        'title' => 'Profile',
        'details' => 'Your details',
        'name' => 'Full name',
        'phone' => 'Phone',
        'email' => 'Email',
        'code' => 'Partner code',
        'save' => 'Save changes',
        'saved' => 'Your details have been saved.',
        'password' => 'Change password',
        'current' => 'Current password',
        'new' => 'New password',
        'confirm' => 'Confirm new password',
        'password_save' => 'Update password',
        'password_saved' => 'Your password has been changed.',
    ],
];
