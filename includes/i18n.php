<?php
/**
 * FreightPro — Internationalization (i18n) Helper
 * Supports English ('en') and Hindi ('hi').
 * Active language is persisted in $_SESSION['lang'] and cookie 'fp_lang'.
 */
declare(strict_types=1);

function current_lang(): string
{
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['lang'])) {
        return $_SESSION['lang'] === 'hi' ? 'hi' : 'en';
    }
    if (!empty($_COOKIE['fp_lang'])) {
        return $_COOKIE['fp_lang'] === 'hi' ? 'hi' : 'en';
    }
    return 'en';
}

function set_lang(string $lang): void
{
    $lang = $lang === 'hi' ? 'hi' : 'en';
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['lang'] = $lang;
    }
    if (!headers_sent()) {
        setcookie('fp_lang', $lang, [
            'expires'  => time() + 86400 * 90,
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
}

/**
 * Returns translated string for given key or default if not found.
 */
function __(string $key, ?string $default = null): string
{
    static $dict = [
        'en' => [
            // Navigation
            'nav_dashboard'       => 'Dashboard',
            'nav_analysis'        => 'New Analysis',
            'nav_history'         => 'Analysis History',
            'nav_requests'        => 'My Requests',
            'nav_port_monitoring' => 'Port Monitoring',
            'nav_reference'       => 'Ports & Vessels',
            'nav_analytics'       => 'Analytics',
            'nav_alerts'          => 'Alerts',
            'nav_settings'        => 'Settings',
            'nav_logout'          => 'Logout',

            // Common Actions & Buttons
            'btn_analyse'         => 'Analyse',
            'btn_reset'           => 'Reset',
            'btn_request_charter' => 'Request Charter',
            'btn_save_settings'   => 'Save Settings',
            'btn_search'          => 'Search',
            'btn_clear'           => 'Clear',
            'btn_view_details'    => 'View Details',
            'btn_new_analysis'    => 'New Analysis',
            'btn_all_requests'    => 'All Requests',
            'btn_print'           => 'Print',

            // Labels & Field Names
            'lbl_origin'          => 'Origin (loading) port',
            'lbl_destination'     => 'Destination (discharge) port',
            'lbl_cargo_type'      => 'Cargo type',
            'lbl_cargo_qty'       => 'Cargo quantity (MT)',
            'lbl_contract'        => 'Contract duration',
            'lbl_vessel_pref'     => 'Preferred vessel type',
            'lbl_shipment_window' => 'Departure / laycan period',
            'lbl_target_rate'     => 'Target freight rate (₹/MT)',
            'lbl_predicted_rate'  => 'Predicted Freight Rate',
            'lbl_freight_cost'    => 'Estimated Cargo Freight Cost',
            'lbl_status'          => 'Status',
            'lbl_date'            => 'Date',
            'lbl_remarks'         => 'Operational Remarks / Special Terms',
            'lbl_route'           => 'Route',
            'lbl_charter_id'      => 'Request ID',
            'lbl_recommendation'  => 'Recommendation',
            'lbl_risk_level'      => 'Risk level',
            'lbl_market_guidance' => 'Market guidance',

            // Headings & Page Titles
            'hdr_new_analysis'    => 'Procurement request',
            'hdr_dashboard'       => 'Dashboard',
            'hdr_settings'        => 'Settings',
            'hdr_my_requests'     => 'My Requests',
            'hdr_charter_form'    => 'Submit Charter Request',
            'hdr_history'         => 'Analysis History',
            'hdr_analytics'       => 'Analytics',
            'hdr_reference'       => 'Ports & Vessels',
            'hdr_forecast'        => 'Intelligent Freight Rate Forecast',
            'hdr_port_monitoring' => 'East Coast Port Monitoring Map',
            'hdr_user_profile'    => 'Active User Profile',

            // Settings Options
            'set_language'        => 'Interface Language',
            'set_language_desc'   => 'Select your preferred language. Navigation, headings, forms, buttons, and status indicators will adapt accordingly.',
            'set_default_cargo'   => 'Default Cargo Type',
            'set_default_cargo_desc' => 'Pre-selected cargo in New Analysis and Charter Request forms.',
            'set_default_contract'=> 'Default Contract Structure',
            'set_default_contract_desc' => 'Pre-selected contract type (Spot / Short Term / Medium Term).',
            'set_currency'        => 'Currency & Rate Display',
            'set_success'         => 'Your settings were saved successfully.',

            // Status Badges & Terms
            'status_pending_review' => 'Pending Review',
            'status_under_eval'     => 'Under Evaluation',
            'status_quoted'         => 'Quoted',
            'status_approved'       => 'Approved',
            'status_declined'       => 'Declined',
            'risk_low'              => 'Low',
            'risk_medium'           => 'Medium',
            'risk_high'             => 'High',
        ],
        'hi' => [
            // Navigation
            'nav_dashboard'       => 'डैशबोर्ड',
            'nav_analysis'        => 'नया विश्लेषण',
            'nav_history'         => 'विश्लेषण इतिहास',
            'nav_requests'        => 'मेरे अनुरोध',
            'nav_port_monitoring' => 'पोर्ट मॉनिटरिंग',
            'nav_reference'       => 'बंदरगाह और जहाज़',
            'nav_analytics'       => 'एनालिटिक्स',
            'nav_alerts'          => 'अलर्ट',
            'nav_settings'        => 'सेटिंग्स',
            'nav_logout'          => 'लॉग आउट',

            // Common Actions & Buttons
            'btn_analyse'         => 'विश्लेषण करें',
            'btn_reset'           => 'रीसेट',
            'btn_request_charter' => 'चार्टर अनुरोध सबमिट करें',
            'btn_save_settings'   => 'सेटिंग्स सहेजें',
            'btn_search'          => 'खोजें',
            'btn_clear'           => 'साफ़ करें',
            'btn_view_details'    => 'विवरण देखें',
            'btn_new_analysis'    => 'नया विश्लेषण',
            'btn_all_requests'    => 'सभी अनुरोध',
            'btn_print'           => 'प्रिंट करें',

            // Labels & Field Names
            'lbl_origin'          => 'लोडिंग बंदरगाह (Origin)',
            'lbl_destination'     => 'डिस्चार्ज बंदरगाह (Destination)',
            'lbl_cargo_type'      => 'कार्गो प्रकार',
            'lbl_cargo_qty'       => 'कार्गो मात्रा (MT)',
            'lbl_contract'        => 'अनुबंध प्रकार / अवधि',
            'lbl_vessel_pref'     => 'पसंदीदा जहाज़ प्रकार',
            'lbl_shipment_window' => 'प्रस्थान / लैकैन अवधि',
            'lbl_target_rate'     => 'लक्षित माल भाड़ा दर (₹/MT)',
            'lbl_predicted_rate'  => 'पूर्वानुमानित माल भाड़ा दर',
            'lbl_freight_cost'    => 'अनुमानित कुल भाड़ा लागत',
            'lbl_status'          => 'वर्तमान स्थिति',
            'lbl_date'            => 'तारीख',
            'lbl_remarks'         => 'संचालन टिप्पणी / विशेष शर्तें',
            'lbl_route'           => 'मार्ग (Route)',
            'lbl_charter_id'      => 'अनुरोध आईडी',
            'lbl_recommendation'  => 'सिफ़ारिश',
            'lbl_risk_level'      => 'जोखिम स्तर',
            'lbl_market_guidance' => 'बाज़ार मार्गदर्शन',

            // Headings & Page Titles
            'hdr_new_analysis'    => 'नया माल ढुलाई विश्लेषण',
            'hdr_dashboard'       => 'डैशबोर्ड',
            'hdr_settings'        => 'सिस्टम सेटिंग्स',
            'hdr_my_requests'     => 'मेरे चार्टर अनुरोध',
            'hdr_charter_form'    => 'चार्टर मांग पत्र सबमिट करें',
            'hdr_history'         => 'विश्लेषण इतिहास',
            'hdr_analytics'       => 'माल ढुलाई एनालिटिक्स',
            'hdr_reference'       => 'बंदरगाह एवं जहाज़ विनिर्देश',
            'hdr_forecast'        => 'माल भाड़ा दर पूर्वानुमान',
            'hdr_port_monitoring' => 'पूर्वी तट बंदरगाह निगरानी मानचित्र',
            'hdr_user_profile'    => 'सक्रिय उपयोगकर्ता विवरण',

            // Settings Options
            'set_language'        => 'इंटरफ़ेस भाषा (Language)',
            'set_language_desc'   => 'एप्लिकेशन के लिए भाषा चुनें (अंग्रेजी या हिन्दी)।',
            'set_default_cargo'   => 'डिफ़ॉल्ट कार्गो प्रकार',
            'set_default_cargo_desc' => 'नए विश्लेषण और मांग फॉर्म में स्वतः चयनित कार्गो।',
            'set_default_contract'=> 'डिफ़ॉल्ट अनुबंध संरचना',
            'set_default_contract_desc' => 'पसंदीदा अनुबंध प्रकार (Spot / Short Term / Medium Term)।',
            'set_currency'        => 'मुद्रा और दर प्रदर्शन',
            'set_success'         => 'आपकी सेटिंग्स सफलतापूर्वक सहेज ली गईं।',

            // Status Badges & Terms
            'status_pending_review' => 'समीक्षाधीन (Pending Review)',
            'status_under_eval'     => 'मूल्यांकन में (Under Evaluation)',
            'status_quoted'         => 'दर उद्धृत (Quoted)',
            'status_approved'       => 'स्वीकृत (Approved)',
            'status_declined'       => 'अस्वीकृत (Declined)',
            'risk_low'              => 'कम (Low)',
            'risk_medium'           => 'मध्यम (Medium)',
            'risk_high'             => 'उच्च (High)',
        ],
    ];

    $lang = current_lang();
    if (isset($dict[$lang][$key])) {
        return $dict[$lang][$key];
    }
    return $default ?? ($dict['en'][$key] ?? $key);
}
