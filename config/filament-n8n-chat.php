<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable N8n Chat
    |--------------------------------------------------------------------------
    |
    | This option determines if the n8n chat widget should be enabled globally.
    |
    */
    'enabled' => env('N8N_CHAT_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Webhook URL
    |--------------------------------------------------------------------------
    |
    | The webhook URL from your n8n workflow that will handle the chat messages.
    |
    */
    'webhook_url' => env('N8N_CHAT_WEBHOOK_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Webhook API Key
    |--------------------------------------------------------------------------
    |
    | Sent server-side as the "x-api-key" header on every request that the
    | Laravel proxy forwards to the n8n webhook. Never exposed to the browser.
    |
    */
    'api_key' => env('N8N_CHAT_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Timeout
    |--------------------------------------------------------------------------
    |
    | Seconds to wait for the n8n webhook to respond (AI replies and retries can be slow).
    |
    */
    'timeout' => env('N8N_CHAT_TIMEOUT', 120),

    /*
    |--------------------------------------------------------------------------
    | Render Hook Position
    |--------------------------------------------------------------------------
    |
    | Where to inject the chat widget in the page.
    | Options for Filament 4:
    | - 'head-start', 'head-end' (in HTML head)
    | - 'body-start', 'body-end' (in HTML body)
    | - 'footer' (page footer)
    | - 'sidebar-start', 'sidebar-end' (navigation sidebar)
    | - 'topbar-start', 'topbar-end' (top navigation bar)
    | - 'content-start', 'content-end' (main content area)
    |
    */
    'render_hook' => 'body-end',

    /*
    |--------------------------------------------------------------------------
    | Defer Loading
    |--------------------------------------------------------------------------
    |
    | If true, the chat will only load after user interaction.
    | This can improve initial page load performance.
    |
    */
    'defer' => false,

    /*
    |--------------------------------------------------------------------------
    | Show on Guest
    |--------------------------------------------------------------------------
    |
    | Show the chat widget for guest (unauthenticated) users.
    |
    */
    'show_on_guest' => false,

    /*
    |--------------------------------------------------------------------------
    | Show on Authenticated
    |--------------------------------------------------------------------------
    |
    | Show the chat widget for authenticated users.
    |
    */
    'show_on_auth' => true,

    /*
    |--------------------------------------------------------------------------
    | Position
    |--------------------------------------------------------------------------
    |
    | The position of the chat widget and popup bubble.
    | Options: 'right', 'left'
    |
    */
    'position' => 'right',

    /*
    |--------------------------------------------------------------------------
    | Chat Trigger Button Colors
    |--------------------------------------------------------------------------
    |
    | Customize the chat trigger button appearance.
    |
    */
    'trigger_button' => [
        // Background color of the trigger button (hex color)
        'background' => env('N8N_CHAT_TRIGGER_BG', '#764ba2'),

        // Icon color (hex color, usually white works best)
        'icon_color' => env('N8N_CHAT_TRIGGER_ICON', '#FFFFFF'),

        // Hover background color
        'hover_background' => env('N8N_CHAT_TRIGGER_HOVER_BG', '#667eea'),

        // Pulse glow color (used in animation)
        'pulse_color' => env('N8N_CHAT_TRIGGER_PULSE', 'rgba(102, 126, 234, 0.6)'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notification Bubble Colors
    |--------------------------------------------------------------------------
    |
    | Customize the notification popup bubble that appears above the chat button.
    |
    */
    'notification_bubble' => [
        // Gradient start color (top-left)
        'gradient_start' => env('N8N_CHAT_BUBBLE_GRADIENT_START', '#667eea'),

        // Gradient end color (bottom-right)
        'gradient_end' => env('N8N_CHAT_BUBBLE_GRADIENT_END', '#764ba2'),

        // Text color
        'text_color' => env('N8N_CHAT_BUBBLE_TEXT', '#FFFFFF'),

        // Shadow color
        'shadow_color' => env('N8N_CHAT_BUBBLE_SHADOW', 'rgba(102, 126, 234, 0.4)'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Chat Header Colors
    |--------------------------------------------------------------------------
    |
    | Customize the chat window header appearance with gradient colors.
    |
    */
    'chat_header' => [
        // Enable gradient background
        'use_gradient' => env('N8N_CHAT_HEADER_GRADIENT', true),

        // Gradient start color (top-left)
        'gradient_start' => env('N8N_CHAT_HEADER_GRADIENT_START', '#667eea'), //

        // Gradient end color (bottom-right)
        'gradient_end' => env('N8N_CHAT_HEADER_GRADIENT_END', '#764ba2'),

        // Gradient direction (angle in degrees, e.g., 135 for diagonal)
        'gradient_angle' => env('N8N_CHAT_HEADER_GRADIENT_ANGLE', 135),

        // Text color
        'text_color' => env('N8N_CHAT_HEADER_TEXT', '#FFFFFF'),

        // Subtitle text color
        'subtitle_color' => env('N8N_CHAT_HEADER_SUBTITLE', 'rgba(255, 255, 255, 0.8)'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Chat Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options that will be passed to the n8n chat widget.
    |
    */
    'config' => [
        // Initial messages shown when chat opens
        'initialMessages' => [
            'Hello! How can I help you today?',
        ],

        // Default language (en, ar, etc.)
        'defaultLanguage' => 'en',

        // Show previous session messages
        'loadPreviousSession' => true,

        // Allow file uploads
        'allowFileUploads' => false,
        'allowedFileTypes' => '.jpg,.jpeg,.png,.pdf',
        'maxFileSize' => 5, // in MB

        // Enable/disable features
        'showFooter' => false,
        'showTimestamps' => true,
        'showTypingIndicator' => true,
        'enableSoundNotifications' => false,

        // Auto-open settings
        'autoOpen' => [
            'enabled' => false,
            'delay' => 3000, // milliseconds
            'showOnce' => true, // only auto-open once per session
        ],

        // Internationalization (i18n) settings
        // Add translations for each language you support
        'i18n' => [
            'en' => [
                'title' => 'Hi there!',
                'subtitle' => 'I am your AI assistant',
                'footer' => '',
                'getStarted' => 'New Conversation',
                'inputPlaceholder' => 'Type your question...',
            ],
            'ar' => [
                'title' => 'مرحبا بك',
                'subtitle' => 'أنا مساعدك الذكي',
                'footer' => '',
                'getStarted' => 'محادثة جديدة',
                'inputPlaceholder' => 'اكتب سؤالك...',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom CSS
    |--------------------------------------------------------------------------
    |
    | Additional CSS to customize the chat widget appearance.
    | Add your custom CSS as a string here.
    |
    | Note: For security, certain CSS patterns are sanitized:
    | - javascript: URLs
    | - expression() functions
    | - @import rules
    | - behavior: properties
    |
    */
    // Hide the "I am your AI agent" popup bubble shown above the chat button.
    'custom_css' => '#n8n-chat-popup { display: none !important; }',

    /*
    |--------------------------------------------------------------------------
    | Panels
    |--------------------------------------------------------------------------
    |
    | Specify which Filament panels should have the chat widget.
    | Leave empty to show on all panels.
    |
    */
    'panels' => [], // e.g., ['admin', 'app']
];
