<?php

return [
    // Sitemap files are cached this long (minutes); saving SEO settings clears the cache.
    'sitemap_cache_minutes' => 60,

    // URLs per sitemap file (the protocol allows 50,000).
    'sitemap_per_file' => 10000,

    // Organization types offered in Settings → SEO → Structured data.
    'organization_types' => [
        'Organization', 'EducationalOrganization', 'CollegeOrUniversity', 'HighSchool', 'School',
        'GovernmentOrganization', 'NewsMediaOrganization', 'LocalBusiness', 'Store', 'NGO',
    ],
];
