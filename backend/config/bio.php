<?php

return [
    'enabled' => (bool) env('BIO_PAGES_ENABLED', false),
    'hash_key' => env('BIO_ANALYTICS_HASH_KEY', ''),
    'retention_days' => (int) env('BIO_PAGE_RAW_EVENT_RETENTION_DAYS', 30),
    'cache_ttl' => (int) env('BIO_PAGE_CACHE_TTL', 300),
    'reserved' => array_unique(array_merge(explode(',', 'admin,api,login,register,dashboard,settings,analytics,links,domains,pricing,support,help,about,contact,assets,storage,resources,auth,oauth,features,faq,privacy,terms,public,root,247url,247bd,maya-creates,everyday-studio,moderation,staff,www,mail,abuse'), array_filter(explode(',', (string) env('BIO_RESERVED_USERNAMES', ''))))),
];
