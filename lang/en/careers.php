<?php

/*
| Careers: the /careers listing, role pages and the labels shared with the admin.
*/

return [

    // Dates such as the application deadline (PHP date format, month names translated).
    'date_format' => 'j F Y',

    'workstreams' => [
        'data_management' => 'Data Processing & Management',
        'data_analysis' => 'Data Analysis',
        'digital_solutions' => 'Digital Solutions',
        'ai' => 'Artificial Intelligence',
    ],

    'arrangements' => [
        'remote' => 'Remote',
        'hybrid' => 'Hybrid',
        'on_site' => 'On-site',
    ],

    'engagement_types' => [
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'contract' => 'Contract',
        'temporary' => 'Temporary',
        'internship' => 'Internship',
    ],

    'salary_periods' => [
        'year' => 'year',
        'month' => 'month',
        'hour' => 'hour',
    ],

    'salary' => [
        'from' => 'from :amount',
        'up_to' => 'up to :amount',
        'per' => ':amount per :period',
    ],

    'listing' => [
        'label' => 'Open roles',
        'filters' => 'Filter roles',
        'search' => 'Search',
        'search_placeholder' => 'Role, skill or keyword',
        'workstream' => 'Workstream',
        'arrangement' => 'Work arrangement',
        'location' => 'Location',
        'type' => 'Engagement type',
        'any_workstream' => 'All workstreams',
        'any_arrangement' => 'All arrangements',
        'any_location' => 'All locations',
        'any_type' => 'All types',
        'apply_filters' => 'Show roles',
        'clear' => 'Clear filters',
        'results' => '{0} No roles|{1} :count open role|[2,*] :count open roles',
        'apply_by' => 'Apply by :date',
        'open_until_filled' => 'Open until filled',
        'none_heading' => 'No open roles right now',
        'none_text' => 'New opportunities are published here as soon as they are approved. Join the Talent Network and we can contact you when a suitable role opens.',
        'no_match_heading' => 'No roles match these filters',
        'no_match_text' => 'Try fewer filters or another keyword. You can also join the Talent Network, even without a specific vacancy.',
        'join' => 'Join the Talent Network',
    ],

    'role' => [
        'breadcrumb' => 'Breadcrumb',
        'about' => 'About the role',
        'responsibilities' => 'What you will do',
        'required_skills' => 'What you bring',
        'preferred_skills' => 'Nice to have',
        'details' => 'Role details',
        'workstream' => 'Workstream',
        'arrangement' => 'Work arrangement',
        'location' => 'Location',
        'type' => 'Engagement type',
        'salary' => 'Salary',
        'deadline' => 'Apply by',
        'apply' => 'Apply now',
        'apply_note' => 'Applying takes a few minutes. Have your CV ready as a PDF or Word file.',
        'share' => 'Share this role',
        'share_linkedin' => 'Share on LinkedIn',
        'share_whatsapp' => 'Share on WhatsApp',
        'share_x' => 'Share on X',
        'copy_link' => 'Copy link',
        'copied' => 'Link copied',
        'share_text' => ':title at NOBARI',
        'closed_label' => 'Closed',
        'closed_heading' => 'This role is closed',
        'closed_text' => 'Applications for this role are no longer accepted. Have a look at the open roles, or join the Talent Network so we can contact you about future opportunities.',
        'closed_meta' => ':title (closed)',
        'see_open_roles' => 'See open roles',
        'all_roles' => 'All roles',
        'preview' => 'Preview: this role is not published, so only staff can see this page.',
        'preview_edit' => 'Edit in the admin',
    ],

];
