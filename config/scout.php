<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Search Engine
    |--------------------------------------------------------------------------
    |
    | This option controls the default search connection that gets used while
    | using Laravel Scout. This connection is used when syncing all models
    | to the search service. You should adjust this based on your needs.
    |
    | Supported: "algolia", "meilisearch", "typesense", "turbopuffer",
    |            "database", "collection", "null"
    |
    */

    'driver' => env('SCOUT_DRIVER', 'collection'),

    /*
    |--------------------------------------------------------------------------
    | Index Prefix
    |--------------------------------------------------------------------------
    |
    | Here you may specify a prefix that will be applied to all search index
    | names used by Scout. This prefix may be useful if you have multiple
    | "tenants" or applications sharing the same search infrastructure.
    |
    */

    'prefix' => env('SCOUT_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Queue Data Syncing
    |--------------------------------------------------------------------------
    |
    | This option allows you to control if the operations that sync your data
    | with your search engines are queued. When this is set to "true" then
    | all automatic data syncing will get queued for better performance.
    |
    */

    'queue' => env('SCOUT_QUEUE', false),

    /*
    |--------------------------------------------------------------------------
    | Database Transactions
    |--------------------------------------------------------------------------
    |
    | This configuration option determines if your data will only be synced
    | with your search indexes after every open database transaction has
    | been committed, thus preventing any discarded data from syncing.
    |
    */

    'after_commit' => false,

    /*
    |--------------------------------------------------------------------------
    | Chunk Sizes
    |--------------------------------------------------------------------------
    |
    | These options allow you to control the maximum chunk size when you are
    | mass importing data into the search engine. This allows you to fine
    | tune each of these chunk sizes based on the power of the servers.
    |
    */

    'chunk' => [
        'searchable' => 500,
        'unsearchable' => 500,
    ],

    /*
    |--------------------------------------------------------------------------
    | Soft Deletes
    |--------------------------------------------------------------------------
    |
    | This option allows to control whether to keep soft deleted records in
    | the search indexes. Maintaining soft deleted records can be useful
    | if your application still needs to search for the records later.
    |
    */

    'soft_delete' => false,

    /*
    |--------------------------------------------------------------------------
    | Identify User
    |--------------------------------------------------------------------------
    |
    | This option allows you to control whether to notify the search engine
    | of the user performing the search. This is sometimes useful if the
    | engine supports any analytics based on this application's users.
    |
    | Supported engines: "algolia"
    |
    */

    'identify' => env('SCOUT_IDENTIFY', false),

    /*
    |--------------------------------------------------------------------------
    | Algolia Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Algolia settings. Algolia is a cloud hosted
    | search engine which works great with Scout out of the box. Just plug
    | in your application ID and admin API key to get started searching.
    |
    */

    'algolia' => [
        'id' => env('ALGOLIA_APP_ID', ''),
        'secret' => env('ALGOLIA_SECRET', ''),
        'index-settings' => [
            // 'users' => [
            //     'searchableAttributes' => ['id', 'name', 'email'],
            //     'attributesForFaceting'=> ['filterOnly(email)'],
            // ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Meilisearch Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Meilisearch settings. Meilisearch is an open
    | source search engine with minimal configuration. Below, you can state
    | the host and key information for your own Meilisearch installation.
    |
    | See: https://www.meilisearch.com/docs/learn/configuration/instance_options#all-instance-options
    |
    */

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
        'key' => env('MEILISEARCH_KEY'),
        'index-settings' => [
            // 'users' => [
            //     'filterableAttributes' => ['id', 'name', 'email'],
            //     'embedders' => [
            //         'default' => [
            //             'source' => 'userProvided',
            //             'dimensions' => 1536,
            //         ],
            //     ],
            // ],
        ],
        'model-settings' => [
            // User::class => [
            //     'embedding' => [
            //         'embedder' => 'default',
            //         'dimensions' => 1536,
            //     ],
            // ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Typesense Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Typesense settings. Typesense is an open
    | source search engine using minimal configuration. Below, you will
    | state the host, key, and schema configuration for the instance.
    |
    */

    'typesense' => [
        'client-settings' => [
            'api_key' => env('TYPESENSE_API_KEY', 'xyz'),
            'nodes' => [
                [
                    'host' => env('TYPESENSE_HOST', 'localhost'),
                    'port' => env('TYPESENSE_PORT', '8108'),
                    'path' => env('TYPESENSE_PATH', ''),
                    'protocol' => env('TYPESENSE_PROTOCOL', 'http'),
                ],
            ],
            'nearest_node' => [
                'host' => env('TYPESENSE_HOST', 'localhost'),
                'port' => env('TYPESENSE_PORT', '8108'),
                'path' => env('TYPESENSE_PATH', ''),
                'protocol' => env('TYPESENSE_PROTOCOL', 'http'),
            ],
            'connection_timeout_seconds' => env('TYPESENSE_CONNECTION_TIMEOUT_SECONDS', 2),
            'healthcheck_interval_seconds' => env('TYPESENSE_HEALTHCHECK_INTERVAL_SECONDS', 30),
            'num_retries' => env('TYPESENSE_NUM_RETRIES', 3),
            'retry_interval_seconds' => env('TYPESENSE_RETRY_INTERVAL_SECONDS', 1),
        ],
        // 'max_total_results' => env('TYPESENSE_MAX_TOTAL_RESULTS', 1000),
        'model-settings' => [
            // User::class => [
            //     'collection-schema' => [
            //         'fields' => [
            //             [
            //                 'name' => 'id',
            //                 'type' => 'string',
            //             ],
            //             [
            //                 'name' => 'name',
            //                 'type' => 'string',
            //             ],
            //             [
            //                 'name' => 'created_at',
            //                 'type' => 'int64',
            //             ],
            //         ],
            //         'default_sorting_field' => 'created_at',
            //     ],
            //     'search-parameters' => [
            //         'query_by' => 'name'
            //     ],
            //     'embedding' => [
            //         'attribute' => 'embedding',
            //         'dimensions' => 1536,
            //     ],
            // ],
        ],
        'import_action' => env('TYPESENSE_IMPORT_ACTION', 'upsert'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Turbopuffer Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your Turbopuffer connection and the schema and
    | searchable attributes defined by each of your application's models.
    | Turbopuffer is a scalable engine with full-text + vector search.
    |
    */

    'turbopuffer' => [
        'api_key' => env('TURBOPUFFER_API_KEY'),
        'region' => env('TURBOPUFFER_REGION', 'gcp-us-central1'),
        'base_url' => env('TURBOPUFFER_BASE_URL'),
        'timeout' => env('TURBOPUFFER_TIMEOUT', 60),
        'connect_timeout' => env('TURBOPUFFER_CONNECT_TIMEOUT', 5),
        'retries' => env('TURBOPUFFER_RETRIES', 3),
        'model-settings' => [
            // User::class => [
            //     'searchable-attributes' => [
            //         'name' => 2,
            //         'email' => 1,
            //     ],
            //     'embedding' => [
            //         'attribute' => 'embedding',
            //         'dimensions' => 1536,
            //     ],
            //     'schema' => [
            //         'name' => ['type' => 'string', 'full_text_search' => true],
            //         'email' => ['type' => 'string', 'full_text_search' => true],
            //         'embedding' => ['type' => '[1536]f32', 'ann' => true],
            //     ],
            // ],
        ],
    ],

    // TODO: add description
    'tntsearch' => [
        // Directory where the TNTSearch index files (SQLite .index files)
        // are written and read from. Defaults to the app's storage path;
        // point it elsewhere if indexes should live e.g. on a separate
        // local volume. Must be a local filesystem path.
        'storage'  => storage_path().'/tntsearch',

        // Master switch for fuzzy (typo-tolerant) matching. When a query returns
        // no exact hits (or 'no_limit' is true), terms are matched by
        // Levenshtein distance instead of an exact match
        'fuzziness' => env('TNTSEARCH_FUZZINESS', false),

        'fuzzy' => [
            // Number of leading characters of the search term that must
            // match exactly before fuzzy comparison kicks in. Higher values
            // narrow the candidate word list and speed up fuzzy lookups.
            'prefix_length' => 2,

            // Caps how many candidate terms (from the index wordlist,
            // ordered by popularity) are pulled and Levenshtein-compared
            // against the search term. Lower is faster but may miss valid
            // fuzzy matches; higher is more thorough but slower.
            'max_expansions' => 50,

            // Maximum Levenshtein (edit) distance — the number of single
            // character insertions, deletions or substitutions — allowed
            // between the search term and a candidate indexed term for it
            // to still count as a match. Lower is stricter (fewer typos
            // tolerated); higher allows looser, less precise matches.
            'distance' => 2,

            // When true, fuzzy matching runs even if the exact search
            // already found results, so fuzzy matches are always added to
            // the result set. When false, fuzzy matching only kicks in as
            // a fallback when the exact search finds nothing.
            'no_limit' => true,
        ],

        // When true, the last word of the query is treated as an
        // incomplete word being typed: instead of requiring an exact
        // match, it is matched as a prefix (term LIKE 'word%') against the
        // wordlist, picking the shortest/most popular matching term. All
        // earlier words in the query still require exact matches. Useful
        // for live/instant search inputs where the final word isn't
        // finished yet. Note this option can be used on a per model
        // basis, see read me examples below.
        'asYouType' => false,

        // When true, queries are parsed as boolean expressions instead of
        // being ranked by relevance: spaces between words mean AND, " or "
        // means OR, a leading "-" before a word means NOT/exclude, and
        // parentheses can be used to group terms. Only documents matching
        // the resulting expression are returned (no relevance ranking).
        //
        // Boolean example:
        //   "php -laravel" -> docs containing "php" but NOT "laravel"
        //   "cat or dog" -> docs containing either "cat" or "dog"
        //
        // When false (default), queries use TNTSearch's normal
        // free-text search: all words are matched and results are ranked
        // by relevance, with no special meaning for "or" or "-".
        //
        // Non-boolean example:
        //   "php -laravel" -> ranked results for the literal words "php" and "laravel"
        'searchBoolean' => env('TNTSEARCH_BOOLEAN', false),

        // Caps how many documents are fetched per matched keyword from the
        // index (ordered by hit_count, i.e. most relevant first), before
        // ranking/intersecting results. This is a per-term limit, not a
        // limit on final results: if a term matches more than maxDocs
        // documents, only the top maxDocs (by popularity) are considered,
        // which can cause AND/OR boolean searches on very common words to
        // miss legitimate matches. Lower values improve performance on
        // large indexes at the cost of search completeness.
        'maxDocs' => env('TNTSEARCH_MAX_DOCS', 500),

        // Words to exclude from the index, e.g. ['a', 'the', 'in']. The stopwords
        // option lets you exclude common words (articles, prepositions) from
        // being indexed, so a search for e.g. "inns" won't fuzzy-match documents
        // that merely contain "in". Note that stopwords are applied at indexing
        // time, so you need to reimport your models after changing them
        'stopwords' => [
            'в', 'без', 'до', 'для', 'за', 'через', 'над', 'по', 'из', 'у', 'около', 'под', 'о', 'про', 'на', 'к', 'перед', 'при',
            'и', 'а', 'но', 'да', 'если', 'что', 'когда', 'или',
            'я', 'ты', 'он', 'мы', 'вы', 'мой', 'твой', 'его', 'её', 'наш', 'это',
            'не', 'же', 'ли', 'бы', 'вот', 'то', 'как', 'более',
        ],
    ],
];
