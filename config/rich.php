<?php

/*
|--------------------------------------------------------------------------
| UGV RICH domain vocabulary
|--------------------------------------------------------------------------
|
| The fixed lists the public site and the admin panel share: departments
| (whose codes also go into project IDs), the innovation pipeline, and the
| status options a project moves through.
|
*/

return [

    'researcher_registration_departments' => [
        'CSE' => 'Department of Computer Science & Engineering',
        'Civil Engineering' => 'Department of Civil Engineering',
        'EEE' => 'Department of Electrical & Electronics Engineering',
        'Mechanical Engineering' => 'Department of Mechanical Engineering',
        'English' => 'Department of English',
        'BBA' => 'Department of Business Administration',
        'Islamic Studies' => 'Department Of Islamic Studies',
        'Public Health' => 'Public Health',
        'GED' => 'General Education Department (GED)',
    ],

    // UGV's programmes as ugv.edu.bd/courses lists them, by the Admission
    // Ambassador level each earns at. A UGV lead names one of them.
    'ugv_courses' => [
        'undergraduate' => [
            'B.Sc in Computer Science & Engineering (CSE)',
            'B.Sc in Electrical & Electronic Engineering (EEE)',
            'B.Sc in Civil Engineering (CE)',
            'B.Sc in Mechanical Engineering (ME)',
            'Bachelor of Business Administration (BBA)',
            'Bachelor of Arts in English (Hons)',
            'Bachelor of Arts in Islamic Studies',
        ],
        'masters' => [
            'M.Sc in Computer Science & Engineering (1.5 years)',
            'M.Sc in Computer Science & Engineering (2 years)',
            'Master of Business Administration (MBA, 1 year)',
            'Master of Business Administration (MBA, 2 years)',
            'Executive Master of Business Administration (EMBA)',
            'Master of Public Health (MPH)',
            'Master of Arts in English (1 year)',
            'Master of Arts in English (2 years)',
        ],
    ],

    // Kingston International School's classes, as the school names them
    // (name, Bangla name, code, age, the equivalent class, in Bangla), by the
    // Admission PR level each earns at: every class alike.
    'kingston_classes' => [
        'admission' => [
            ['Foundation', 'ফাউন্ডেশন', 'EY1', '3–4', 'Play', 'প্লে'],
            ['Discovery', 'ডিসকভারি', 'EY2', '4–5', 'Nursery', 'নার্সারি'],
            ['Preparation', 'প্রিপারেশন', 'EY3', '5–6', 'KG', 'কেজি'],
            ['Explorer', 'এক্সপ্লোরার', 'L1', '6–7', 'Class 1', 'প্রথম শ্রেণি'],
            ['Thinker', 'থিংকার', 'L2', '7–8', 'Class 2', 'দ্বিতীয় শ্রেণি'],
            ['Creator', 'ক্রিয়েটর', 'L3', '8–9', 'Class 3', 'তৃতীয় শ্রেণি'],
            ['Leader', 'লিডার', 'L4', '9–10', 'Class 4', 'চতুর্থ শ্রেণি'],
            ['Young Scholar', 'ইয়াং স্কলার', 'L5', '10–11', 'Class 5', 'পঞ্চম শ্রেণি'],
        ],
    ],

    // Each admission programme's institution logo, by programme slug.
    'admission_logos' => [
        'ambassador' => 'media/affiliate/ugv-logo.png',
        'kingston-ambassador' => 'media/affiliate/kingston-logo.png',
    ],

    // Department names as the research plan's own tables write them.
    'research_departments' => [
        'English' => 'English',
        'BBA' => 'BBA',
        'CSE' => 'CSE',
        'Mechanical Engineering' => 'Mechanical Engineering',
        'Mechanical' => 'Mechanical',
        'Public Health' => 'Public Health',
        'Islamic Studies' => 'Islamic Studies',
        'Civil Engineering' => 'Civil Engineering',
        'Civil' => 'Civil',
        'EEE' => 'EEE',
    ],

    // code => name. The code is used in project IDs, e.g. RICH-CSE-2026-001.
    'departments' => [
        'CSE' => 'Computer Science & Engineering',
        'EEE' => 'Electrical & Electronic Engineering',
        'ME' => 'Mechanical Engineering',
        'CE' => 'Civil Engineering',
        'BUS' => 'Business Administration',
        'PH' => 'Public Health',
        'ENG' => 'English',
        'IS' => 'Islamic Studies & Humanities',
        'RICH' => 'UGV RICH (cross-departmental)',
    ],

    // The startup journey, in order: what happens to a submitted idea.
    'startup_stages' => [
        'idea' => 'Submit Idea',
        'evaluation' => 'Evaluation',
        'mentorship' => 'Mentorship',
        'prototype' => 'Prototype',
        'business_model' => 'Business Model',
        'funding' => 'Funding Support',
        'startup' => 'Startup',
        'market' => 'Market',
    ],

    // The categories an idea is submitted under, on the Submit your idea form.
    'idea_stages' => [
        'idea' => 'Received',
        'evaluation' => 'First check',
        'delivery' => 'Project phases',
        'deal_agreement' => 'Agreement pending',
    ],

    'idea_categories' => [
        'engineering' => 'Engineering & Technology',
        'business' => 'Business & Entrepreneurship',
        'arts' => 'Arts, Humanities & Social Innovation',
        'other' => 'Others',
    ],

    'idea_areas' => [
        'solar' => 'Solar & Green Mobility',
        'health' => 'Safety & Smart Health',
        'infrastructure' => 'Smart Infrastructure',
        'digital' => 'AI & Digital Knowledge',
        'other' => 'Other',
    ],

    // Who can submit an idea.
    'idea_roles' => [
        'student' => 'Student',
        'faculty' => 'Faculty member',
        'staff' => 'Staff',
        'alumni' => 'Alumni',
        'external' => 'External',
        'public' => 'General public',
        'company' => 'Company / Startup',
    ],

    // key => label, in pipeline order.
    'pipeline_stages' => [
        'idea' => 'Idea Submitted',
        'selected' => 'Selected',
        'research' => 'Research',
        'prototype' => 'Prototype',
        'testing' => 'Testing',
        'patent' => 'Patent / IP',
        'incubation' => 'Incubation',
        'commercialization' => 'Commercialization',
    ],

    // Publication kinds, in the order the Research page lists them.
    'publication_kinds' => [
        'journal' => 'Journal Article',
        'conference' => 'Conference Paper',
        'publication' => 'Other Publication',
        'funded-project' => 'Funded Project / Grant',
    ],

    'project_types' => [
        'innovation' => 'Innovation',
        'research' => 'Research',
        'consultancy' => 'Consultancy',
    ],

    /*
     | The sectors, exactly as the Board of Trustees meeting minutes write them
     | in the "Sector" column: some by code, some spelled out. The department
     | key says which sector runs a service; this says what that sector is
     | called when it is named on a page.
     */
    'sectors' => [
        'CSE' => 'CSE',
        'EEE' => 'EEE',
        'CE' => 'Civil Engineering',
        'ME' => 'Mechanical Engineering',
        'BUS' => 'BBA',
        'ENG' => 'English',
        'PH' => 'Public Health',
        'IS' => 'Islamic Studies & Humanities',
        'RICH' => 'UGV RICH',
    ],

    'patent_statuses' => [
        'none' => 'Not applicable',
        'planned' => 'Planned',
        'filed' => 'Application filed',
        'published' => 'Application published',
        'granted' => 'Granted',
        'copyright' => 'Copyright registered',
        'design' => 'Industrial design registered',
    ],

    'commercialization_statuses' => [
        'none' => 'Not started',
        'exploring' => 'Exploring market',
        'licensing' => 'Available for licensing',
        'incubating' => 'In incubation',
        'startup' => 'Startup formed',
        'market' => 'On the market',
    ],

    // Internship tracks a student membership application can join.
    'internship_tracks' => [
        'electrical' => 'Smart Electrical Systems & Automation Services',
        'ict' => 'Smart ICT Services',
        'infrastructure' => 'Smart Infrastructure Services',
        'mechanical' => 'Smart Mechanical & Automobile Services',
        'business' => 'Business Advisory & Income Tax Services',
        'language' => 'Language Services',
    ],

    // The internship application form: where the applicant is in their studies,
    // how long they can intern, and how they would work.
    'internship_years' => [
        '1' => '1st year',
        '2' => '2nd year',
        '3' => '3rd year',
        '4' => '4th year',
        'final' => 'Final semester',
        'graduate' => 'Recent graduate',
    ],
    'internship_durations' => [
        '1' => '1 month',
        '2' => '2 months',
        '3' => '3 months',
        '6' => '6 months',
    ],
    'internship_modes' => [
        'onsite' => 'On-site',
        'remote' => 'Remote',
        'hybrid' => 'Hybrid',
    ],
];
