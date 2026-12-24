<?php

return [

    // Google AdSense publisher ID (ca-pub-…). Ads render only when set. docs/SEO.md §5.
    // Free captcha for guest comments; off until both keys are set (App\Support\Turnstile).
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET'),
        // Our own hostnames; a token from anywhere else is refused (D60). Default: the APP_URL host.
        'hostnames' => env('TURNSTILE_HOSTNAMES', parse_url((string) env('APP_URL', ''), PHP_URL_HOST) ?: ''),
    ],

    // D119: Google Analytics 4 tag (public pages of the live site) and read-only reports for the AI team.
    'google' => [
        'measurement_id' => env('GA_MEASUREMENT_ID'),            // G-XXXXXXXXXX (the tag)
        'ga_property' => env('GA_PROPERTY_ID'),                  // numeric property id (the reports)
        'search_console_site' => env('SEARCH_CONSOLE_SITE'),     // sc-domain:hatpakha.com
        'service_account' => env('GOOGLE_SERVICE_ACCOUNT_JSON'), // the service account's JSON key, base64
        // D235: "Google দিয়ে ঢুকুন" (an OAuth client of type "Web application" in Google Cloud Console). Both empty: no button.
        // These live in this same array: a second 'google' key further down once replaced the whole of it and
        // switched Analytics off (2026-11-19).
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    ],

    // D116: the magazine's own social pages (footer link + Organization sameAs) and Meta's domain verification code.
    // D391: posting to the Telegram channel (App\Support\TelegramChannel): the bot BotFather gave, made an admin of the channel
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'channel' => env('TELEGRAM_CHANNEL', '@hatpakhaonline'),
    ],

    'social' => [
        'facebook' => env('FACEBOOK_PAGE_URL', 'https://www.facebook.com/Hatpakhaonline'),
        'instagram' => env('INSTAGRAM_URL', 'https://www.instagram.com/hatpakha/'),
        // D236: the WhatsApp Channel the owner opened (2026-11-18). Followers do not see the owner's number.
        'whatsapp' => env('WHATSAPP_CHANNEL_URL', 'https://whatsapp.com/channel/0029VbA3b0DICVfp4sWcgb1F'),
        // the LinkedIn page the owner opened (2026-11-29); footer link and Organization sameAs
        'linkedin' => env('LINKEDIN_PAGE_URL', 'https://www.linkedin.com/company/hatpakha/'),
        // D357: the X (Twitter) profile the owner opened (2026-12-01); footer link, Organization sameAs and twitter:site
        'x' => env('X_PROFILE_URL', 'https://x.com/Hatpakha'),
        // D431: the Facebook Page's broadcast channel (Messenger), once the owner opens one; posted to by hand from /desk → মার্কেটিং
        'facebook_channel' => env('FACEBOOK_CHANNEL_URL'),
        // D391: the Telegram channel the owner opened (2026-12-06); footer link and Organization sameAs
        'telegram' => env('TELEGRAM_CHANNEL_URL', 'https://t.me/hatpakhaonline'),
        // D394: the Pinterest profile the owner opened (2026-12-06); footer link and Organization sameAs
        'pinterest' => env('PINTEREST_URL', 'https://in.pinterest.com/hatpakha/'),
        // D417: the YouTube channel the owner named (2026-12-12); footer link and Organization sameAs
        'youtube' => env('YOUTUBE_CHANNEL_URL', 'https://www.youtube.com/@Hatpakha'),
        'facebook_domain_verification' => env('FACEBOOK_DOMAIN_VERIFICATION'),
        'pinterest_domain_verify' => env('PINTEREST_DOMAIN_VERIFY'),   // D394: the code Pinterest gives when claiming hatpakha.com
        'facebook_app_id' => env('FACEBOOK_APP_ID'),   // optional: only silences the Sharing Debugger's fb:app_id note
    ],

    // Facebook Page posting (owner, 2026-11-12). Keys only in the GitHub Environment ENV_FILE. Posts go out only from the
    // live site (never staging), and only what the owner approved or what automatic mode (a desk switch) sends.
    // D342: posting to the LinkedIn page. A LinkedIn developer app with "Community Management API" access; the key
    // itself comes from an admin's sign-in in /desk (মার্কেটিং), never from ENV_FILE.
    // D358: posting to X and LinkedIn through Buffer's free plan. The key is made in Buffer (Settings → API) and kept only in
    // ENV_FILE; each channel is found in the Buffer account by itself unless BUFFER_X_CHANNEL_ID / BUFFER_LINKEDIN_CHANNEL_ID name it.
    'buffer' => [
        'key' => env('BUFFER_API_KEY'),
        'x_channel' => env('BUFFER_X_CHANNEL_ID'),
        'linkedin_channel' => env('BUFFER_LINKEDIN_CHANNEL_ID'),
        // D394: Pinterest through Buffer: the boards by the last part of their address (or their name)
        'pinterest_channel' => env('BUFFER_PINTEREST_CHANNEL_ID'),
        'pinterest_board' => env('PINTEREST_PRINTABLES_BOARD', 'free-printable'),
        'pinterest_pieces_board' => env('PINTEREST_PIECES_BOARD', 'bengali-poems-stories'),   // D394: the owner's board for pieces
    ],

    'linkedin' => [
        'client_id' => env('LINKEDIN_CLIENT_ID'),
        'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
        'organization_id' => env('LINKEDIN_ORGANIZATION_ID'),
        'version' => env('LINKEDIN_API_VERSION', '202609'),
    ],

    'facebook_page' => [
        'id' => env('FACEBOOK_PAGE_ID'),
        'token' => env('FACEBOOK_PAGE_TOKEN'),
        'app_secret' => env('FACEBOOK_APP_SECRET'),
        'graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v23.0'),
        // Instagram (owner, 2026-11-12): the professional account linked to the Page; posted with the same Page token.
        'instagram_id' => env('INSTAGRAM_ACCOUNT_ID'),
    ],

    // D111: one slot id per ad spot, created in AdSense; an empty one simply doesn't show.
    // D237: "হাতপাখার পাশে থাকুন": readers may send what they like by UPI. Empty: no page and no link.
    'support' => ['upi' => env('SUPPORT_UPI_ID'), 'name' => env('SUPPORT_UPI_NAME')],   // name: the payee name the UPI app will show, so a reader can check it

    'adsense' => [
        'client' => env('ADSENSE_CLIENT', 'ca-pub-4627594058272769'),
        'force' => (bool) env('ADSENSE_FORCE', false),   // show ads off the live site (testing only)
        'slots' => [
            'home' => env('ADSENSE_SLOT_HOME'),
            'home_2' => env('ADSENSE_SLOT_HOME_2'),
            'article' => env('ADSENSE_SLOT_ARTICLE'),
            'article_2' => env('ADSENSE_SLOT_ARTICLE_2'),
            'article_mid' => env('ADSENSE_SLOT_ARTICLE_MID', env('ADSENSE_SLOT_ARTICLE')),   // D167: the article unit unless its own is set
            'sidebar' => env('ADSENSE_SLOT_SIDEBAR'),
            'list' => env('ADSENSE_SLOT_LIST'),
            // D361 (E): own units so AdSense shows which placement earns; empty, each uses the unit it used before (Ads::FALLBACK)
            'home_3' => env('ADSENSE_SLOT_HOME_3'),
            'games' => env('ADSENSE_SLOT_GAMES'),
            'reference' => env('ADSENSE_SLOT_REFERENCE'),
            'typing' => env('ADSENSE_SLOT_TYPING'),
            'english' => env('ADSENSE_SLOT_ENGLISH'),
            // D379: tool pages: under the tool, and lower down (after the questions / long tables), so AdSense shows which earns
            'tool' => env('ADSENSE_SLOT_TOOL'),
            'tool_faq' => env('ADSENSE_SLOT_TOOL_FAQ'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // D473: Razorpay (India): sponsor bookings, printable bundles and monthly supporters. Key id and secret from the
    // Razorpay dashboard → Account & Settings → API keys; the webhook secret is the one typed when the webhook
    // https://hatpakha.com/hooks/razorpay/ is added there. Without the key id and secret nothing that takes money is shown.
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    // D127: phone notifications (Web Push). Keys from `php artisan hatpakha:vapid`; empty = notifications off.
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'https://hatpakha.com/contact-us/'),
        'daily' => (bool) env('PUSH_DAILY', true),   // D128: the evening note of the day's new pieces (PUSH_DAILY=false stops it)
    ],

];
