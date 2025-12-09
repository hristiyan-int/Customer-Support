<?php

return [

    'dsn' => env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN')),

    // The release version of your application
    // Example: 1.0.0 or git sha
    'release' => env('SENTRY_RELEASE'),

    // When left empty or null, the environment will be set to the current Laravel environment
    'environment' => env('SENTRY_ENVIRONMENT', env('APP_ENV', 'production')),

    // Breadcrumbs are used to trail events that happened before an error
    'breadcrumbs' => [
        // Capture Laravel logs
        'logs' => true,

        // Capture Laravel cache events
        'cache' => true,

        // Capture Livewire events
        'livewire' => true,

        // Capture SQL queries
        'sql_queries' => true,

        // Capture SQL bindings (parameters)
        'sql_bindings' => true,

        // Capture queue job events
        'queue_info' => true,

        // Capture command events
        'command_info' => true,

        // Capture HTTP requests
        'http_client_requests' => true,
    ],

    // Performance monitoring settings
    'tracing' => [
        // Trace queue jobs as their own transactions
        'queue_job_transactions' => env('SENTRY_TRACE_QUEUE_ENABLED', false),

        // Capture Laravel views as spans
        'views' => true,

        // Capture HTTP client requests as spans
        'http_client_requests' => true,

        // Capture SQL queries as spans
        'sql_queries' => true,

        // SQL query time threshold for span capture (ms)
        'sql_origin_threshold_ms' => 100,

        // Capture Redis commands as spans
        'redis_commands' => env('SENTRY_TRACE_REDIS_COMMANDS', true),

        // Redis time threshold for span capture (ms)
        'redis_origin_threshold_ms' => 200,

        // Capture where sql queries originate from
        'sql_query_origins' => true,

        // Default sample rate for performance monitoring (0.0 - 1.0)
        'default_integrations' => true,
    ],

    // Sample rate for transactions (0.0 - 1.0)
    // 1.0 = 100% of requests are traced
    // 0.1 = 10% of requests are traced (recommended for production)
    'traces_sample_rate' => env('SENTRY_TRACES_SAMPLE_RATE', env('APP_ENV') === 'production' ? 0.1 : 1.0),

    // Profiles sample rate (0.0 - 1.0)
    // Profiling captures detailed performance information
    'profiles_sample_rate' => env('SENTRY_PROFILES_SAMPLE_RATE', 0.0),

    // Send default PII (Personally Identifiable Information)
    // When enabled, Sentry will capture IP addresses and user information
    'send_default_pii' => env('SENTRY_SEND_DEFAULT_PII', false),

    // Controller base namespace for action name resolution
    'controllers_base_namespace' => env('SENTRY_CONTROLLERS_BASE_NAMESPACE', 'App\\Http\\Controllers'),

    // Ignored exceptions - these will not be reported to Sentry
    'ignore_exceptions' => [
        // Common Laravel exceptions that don't need reporting
        Illuminate\Auth\AuthenticationException::class,
        Illuminate\Auth\Access\AuthorizationException::class,
        Illuminate\Database\Eloquent\ModelNotFoundException::class,
        Illuminate\Validation\ValidationException::class,
        Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class,
        Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException::class,
        Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException::class,
    ],

    // Ignored transactions - these routes will not create transactions
    'ignore_transactions' => [
        // Health check endpoints
        'GET /up',
        'GET /health',
        'GET /api/health',
    ],

];
