<?php
defined('PG') or (http_response_code(404) and exit('Page Not Found'));

const APP_NAME = 'PhishGuard';

// Security settings (from the project handout, section 1)
const USERNAME_MIN = 6;
const USERNAME_MAX = 20;
const PASSWORD_MIN = 8;
const PASSWORD_MAX = 64;
const NAME_MAX = 50;
const FORGOT_LINK_AFTER = 2;                 // failed log-ins before "Forgot Password?" appears
const LOCK_TIERS = [1 => 15, 2 => 30, 3 => 60];   // seconds; tier n at 3n consecutive failures
const OTP_TTL = 300;                         // 5 minutes
const OTP_MAX_TRIES = 3;
const OTP_COOLDOWN = 60;                     // seconds between sends
const OTP_MAX_RESENDS = 3;                   // per 15 minutes (so 4 sends in the window)
const OTP_WINDOW = 900;
const IDLE_TIMEOUT = 900;                    // 15 minutes
const IDLE_WARNING = 60;                     // warn 1 minute before
const IP_BLOCK_THRESHOLD = 10;               // failures within window, any account
const IP_BLOCK_WINDOW = 600;                 // 10 minutes
const IP_BLOCK_DURATION = 600;               // 10 minutes
const PASSWORD_HISTORY = 3;
const FLOW_TTL = 900;                        // pre-login flows (OTP, reset) expire after 15 min

const QUESTION_BANK = [
    1 => 'What was the name of your first pet?',
    2 => 'Who was your best friend in elementary school?',
    3 => 'Who was your favorite teacher in high school?',
    4 => 'What is your mother’s maiden first name?',
    5 => 'What street did you live on in Grade 1?',
    6 => 'What was the first song you learned by heart?',
    7 => 'What was the name of your elementary school?',
    8 => 'What dish did you cook for the first time?',
];

const SCAN_TYPES     = ['Links', 'Images', 'Both'];
const SCAM_CHANNELS  = ['SMS / Text Message', 'Email', 'Social Media', 'Phone Call', 'Messaging App'];
const NAME_EXT_CHOICES = ['Jr.', 'Sr.', 'Other'];
const ROMAN_EXT = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];

const COMMON_PASSWORDS = ['password', 'password1', 'password123', '12345678', '123456789', 'qwerty123',
    'qwertyuiop', 'iloveyou1', 'admin123', 'letmein123', 'welcome123', 'abc12345', '11111111'];
