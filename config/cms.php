<?php

return [
    // Site-wide settings shown at /admin/settings. type: text | textarea | url | checkbox
    'settings' => [
        'General' => [
            'contact_email' => ['label' => 'Contact email', 'type' => 'text', 'max' => 120, 'default' => ''],
            'contact_phone' => ['label' => 'Contact phone', 'type' => 'text', 'max' => 40, 'default' => ''],
            'contact_address' => ['label' => 'Address', 'type' => 'textarea', 'max' => 300, 'default' => ''],
        ],
        'Homepage' => [
            'home_title' => ['label' => 'Browser title', 'type' => 'text', 'max' => 70, 'default' => ''],
            'home_description' => ['label' => 'Meta description', 'type' => 'textarea', 'max' => 200, 'default' => 'PropNexa: find, buy, rent and invest in apartments, houses, plots and commercial space from verified owners and brokers.'],
            'hero_title' => ['label' => 'Headline', 'type' => 'text', 'max' => 100, 'default' => 'Find, buy, rent and invest in property'],
            'hero_subtitle' => ['label' => 'Sub-headline', 'type' => 'text', 'max' => 160, 'default' => 'Verified owners and brokers, honest prices and one account for every role you play.'],
            'home_show_testimonials' => ['label' => 'Show testimonials on the homepage', 'type' => 'checkbox', 'default' => '1'],
            'home_show_blog' => ['label' => 'Show latest blog posts on the homepage', 'type' => 'checkbox', 'default' => '1'],
        ],
        'Footer' => [
            'footer_about' => ['label' => 'About text', 'type' => 'textarea', 'max' => 300, 'default' => ''],
            'footer_copyright' => ['label' => 'Copyright line', 'type' => 'text', 'max' => 150, 'default' => ''],
        ],
        'Social links (https only)' => [
            'social_facebook' => ['label' => 'Facebook', 'type' => 'url', 'default' => ''],
            'social_instagram' => ['label' => 'Instagram', 'type' => 'url', 'default' => ''],
            'social_x' => ['label' => 'X (Twitter)', 'type' => 'url', 'default' => ''],
            'social_youtube' => ['label' => 'YouTube', 'type' => 'url', 'default' => ''],
            'social_linkedin' => ['label' => 'LinkedIn', 'type' => 'url', 'default' => ''],
        ],
        'SEO and analytics' => [
            'default_meta_description' => ['label' => 'Default meta description', 'type' => 'textarea', 'max' => 200, 'default' => ''],
            'default_og_image' => ['label' => 'Default share image (https URL)', 'type' => 'url', 'default' => ''],
            'google_site_verification' => ['label' => 'Google Search Console verification token', 'type' => 'text', 'max' => 100, 'regex' => '/^[A-Za-z0-9_-]{20,100}$/', 'default' => ''],
            'analytics_id' => ['label' => 'Google Analytics measurement ID (G-XXXXXXXXXX)', 'type' => 'text', 'max' => 20, 'regex' => '/^G-[A-Z0-9]{6,14}$/', 'default' => ''],
        ],
    ],

    'banner_placements' => ['home_top' => 'Homepage, above the search box', 'search_top' => 'Search results and landing pages', 'category_top' => 'Category landing pages'],

    // Content types managed at /admin/cms/{type}. Field types: text, textarea, markdown, select, checkbox, number, datetime, url, slug, image.
    'types' => [
        'pages' => [
            'model' => \App\Models\Page::class, 'label' => 'Pages', 'singular' => 'page', 'super' => false, 'order' => ['sort_order', 'asc'], 'url_prefix' => '/p/',
            'list' => ['title' => 'Title', 'slug' => 'URL', 'status' => 'Status'],
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 150],
                ['name' => 'slug', 'label' => 'URL slug', 'type' => 'slug', 'help' => 'Lowercase letters, numbers and hyphens. Leave blank to build it from the title.'],
                ['name' => 'body', 'label' => 'Content (Markdown)', 'type' => 'markdown', 'required' => true],
                ['name' => 'meta_title', 'label' => 'Search result title', 'type' => 'text', 'max' => 70],
                ['name' => 'meta_description', 'label' => 'Search result description', 'type' => 'textarea', 'max' => 200],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published'], 'default' => 'draft', 'required' => true],
                ['name' => 'show_in_footer', 'label' => 'Link from the footer', 'type' => 'checkbox'],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'default' => 0],
            ],
        ],
        'blog' => [
            'model' => \App\Models\BlogPost::class, 'label' => 'Blog posts', 'singular' => 'post', 'super' => false, 'order' => ['id', 'desc'], 'url_prefix' => '/blog/',
            'list' => ['title' => 'Title', 'status' => 'Status', 'published_at' => 'Publish date'],
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 150],
                ['name' => 'slug', 'label' => 'URL slug', 'type' => 'slug', 'help' => 'Leave blank to build it from the title.'],
                ['name' => 'excerpt', 'label' => 'Short summary', 'type' => 'textarea', 'max' => 300],
                ['name' => 'body', 'label' => 'Content (Markdown)', 'type' => 'markdown', 'required' => true],
                ['name' => 'cover', 'label' => 'Cover image', 'type' => 'image', 'column' => 'cover_path', 'dir' => 'blog'],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published'], 'default' => 'draft', 'required' => true],
                ['name' => 'published_at', 'label' => 'Publish at (India time). A future date schedules the post.', 'type' => 'datetime'],
                ['name' => 'meta_title', 'label' => 'Search result title', 'type' => 'text', 'max' => 70],
                ['name' => 'meta_description', 'label' => 'Search result description', 'type' => 'textarea', 'max' => 200],
            ],
        ],
        'faqs' => [
            'model' => \App\Models\Faq::class, 'label' => 'FAQs', 'singular' => 'FAQ', 'super' => false, 'order' => ['sort_order', 'asc'],
            'list' => ['question' => 'Question', 'category' => 'Category', 'is_active' => 'Active'],
            'fields' => [
                ['name' => 'question', 'label' => 'Question', 'type' => 'text', 'required' => true, 'max' => 250],
                ['name' => 'answer', 'label' => 'Answer (Markdown)', 'type' => 'markdown', 'required' => true],
                ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'required' => true, 'max' => 60, 'default' => 'General'],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'default' => 0],
                ['name' => 'is_active', 'label' => 'Show on the site', 'type' => 'checkbox', 'default' => true],
            ],
        ],
        'testimonials' => [
            'model' => \App\Models\Testimonial::class, 'label' => 'Testimonials', 'singular' => 'testimonial', 'super' => false, 'order' => ['sort_order', 'asc'],
            'list' => ['name' => 'Name', 'city' => 'City', 'is_active' => 'Active'],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 80],
                ['name' => 'role', 'label' => 'Role (for example Owner, Tenant)', 'type' => 'text', 'max' => 80],
                ['name' => 'city', 'label' => 'City', 'type' => 'text', 'max' => 80],
                ['name' => 'quote', 'label' => 'Quote', 'type' => 'textarea', 'required' => true, 'max' => 500],
                ['name' => 'rating', 'label' => 'Rating (1 to 5)', 'type' => 'number', 'min' => 1, 'max' => 5],
                ['name' => 'photo', 'label' => 'Photo', 'type' => 'image', 'column' => 'photo_path', 'dir' => 'testimonials'],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'default' => 0],
                ['name' => 'is_active', 'label' => 'Show on the site', 'type' => 'checkbox', 'default' => true],
            ],
        ],
        'banners' => [
            'model' => \App\Models\Banner::class, 'label' => 'Banners', 'singular' => 'banner', 'super' => true, 'order' => ['id', 'desc'],
            'list' => ['title' => 'Name', 'placement' => 'Placement', 'clicks' => 'Clicks', 'is_active' => 'Active'],
            'fields' => [
                ['name' => 'title', 'label' => 'Internal name', 'type' => 'text', 'required' => true, 'max' => 120],
                ['name' => 'placement', 'label' => 'Placement', 'type' => 'select', 'options' => ['home_top' => 'Homepage, above the search box', 'search_top' => 'Search results and landing pages', 'category_top' => 'Category landing pages'], 'required' => true],
                ['name' => 'image', 'label' => 'Image (wide, for example 1200 x 200)', 'type' => 'image', 'column' => 'image_path', 'dir' => 'banners', 'required_on_create' => true],
                ['name' => 'alt', 'label' => 'Alternative text', 'type' => 'text', 'max' => 150],
                ['name' => 'link_url', 'label' => 'Link (https:// address or a /path on this site)', 'type' => 'url'],
                ['name' => 'new_tab', 'label' => 'Open in a new tab', 'type' => 'checkbox', 'default' => true],
                ['name' => 'starts_at', 'label' => 'Starts (India time, optional)', 'type' => 'datetime'],
                ['name' => 'ends_at', 'label' => 'Ends (India time, optional)', 'type' => 'datetime'],
                ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'default' => 0],
                ['name' => 'is_active', 'label' => 'Active', 'type' => 'checkbox', 'default' => true],
            ],
        ],
    ],
];
