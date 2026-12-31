<?php
// Shared page frame (head, header, footer) for the server-rendered competition pages.
// Keep it in step with the header and footer of the static pages.
// Blocks anyone from opening this file directly in a browser.
if (!defined('APP_MAIL')) {
    http_response_code(403);
    exit;
}

// Call BEFORE any output. $noindex = true for personal pages (verify, thank-you, vote).
function compPageStart(string $title, bool $noindex = true): void
{
    header('Content-Type: text/html; charset=UTF-8');
    if ($noindex) {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> - Best Politicians Assembly</title>
    <?php if ($noindex): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/tailwind-site.css">
    <script src="https://code.iconify.design/iconify-icon/3.0.0/iconify-icon.min.js"></script>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon-192.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="stylesheet" href="style.css?v=2">
</head>
<body class="bg-white text-gray-800">
<header class="sticky top-0 z-50 bg-[#1a3a6b] shadow-sm" role="banner">
    <div class="mx-auto max-w-[1340px] px-5">
        <div class="flex h-[77px] items-center justify-between">
            <a href="index.html" class="shrink-0 flex items-center group -mr-8" aria-label="Best Politicians Assembly - Home">
                <img 
                    width="300" 
                    height="60" 
                    src="assets/images/logo-dark.png" 
                    alt="Best Politicians Assembly logo - return to homepage"
                    class="h-[60px] w-[300px] object-contain object-left"
                >
            </a>
            <nav class="hidden lg:flex items-center gap-8" aria-label="Main navigation">
                <ul class="flex items-center gap-7 text-sm font-semibold">
                    <li><a href="index.html" class="text-white hover:text-gray-200 transition-colors">Home</a></li>
                    <li class="dropdown-container">
                        <a href="who-we-are.html" class="text-white hover:text-gray-200 transition-colors flex items-center gap-1.5 py-2">
                            About Us
                            <iconify-icon icon="lucide:chevron-down" class="text-xs transition-transform duration-200"></iconify-icon>
                        </a>
                        <div class="dropdown-menu">
                            <a href="who-we-are.html" class="dropdown-item">Who we are</a>
                            <a href="what-we-do.html" class="dropdown-item">What we do</a>
                        </div>
                    </li>
                    <li class="dropdown-container">
                        <a href="register.html" class="text-white hover:text-gray-200 transition-colors flex items-center gap-1.5 py-2">
                            Destinations
                            <iconify-icon icon="lucide:chevron-down" class="text-xs transition-transform duration-200"></iconify-icon>
                        </a>
                        <div class="dropdown-menu">
                            <a href="register.html" class="dropdown-item">Bangkok, Thailand</a>
                            <a href="register.html" class="dropdown-item">Warsaw, Poland</a>
                            <a href="register.html" class="dropdown-item">Belgrade, Serbia</a>
<a href="register.html" class="dropdown-item">London, United Kingdom</a>
                        </div>
                    </li>
                    <li class="dropdown-container">
                        <a href="get-visa.html" class="text-white hover:text-gray-200 transition-colors flex items-center gap-1.5 py-2">
                            Get Visa
                        </a>
                    </li>
                    <li class="dropdown-container">
                        <a href="competition.html" class="text-white hover:text-gray-200 transition-colors flex items-center gap-1.5 py-2">
                            Entrepreneurship
                        </a>
                    </li>
                    <li class="dropdown-container">
                        <a href="terms-and-conditions.html" class="text-white hover:text-gray-200 transition-colors flex items-center gap-1.5 py-2">
                            Information
                            <iconify-icon icon="lucide:chevron-down" class="text-xs transition-transform duration-200"></iconify-icon>
                        </a>
                        <div class="dropdown-menu">
                            <a href="payment.html" class="dropdown-item">Payment</a>
                            <a href="terms-and-conditions.html" class="dropdown-item">Terms and Conditions</a>
                        </div>
                    </li>
                    <li><a href="contact-us.html" class="text-white hover:text-gray-200 transition-colors">Contact Us</a></li>
                </ul>
                <a href="register.html" class="rounded bg-white px-7 py-3 text-sm font-medium text-[#1a3a6b] hover:bg-gray-100 transition-colors shadow-sm">
                    Register Now
                </a>
            </nav>
            <button id="menu-toggle" class="lg:hidden flex items-center justify-center p-2 text-white focus:outline-none cursor-pointer" aria-label="Toggle mobile menu" aria-expanded="false">
                <iconify-icon icon="lucide:menu" class="text-3xl pointer-events-none"></iconify-icon>
            </button>
        </div>
    </div>
    <div id="mobile-menu" class="hidden lg:hidden bg-[#1a3a6b] border-t border-blue-900/60 px-5 py-6 space-y-4 shadow-lg">
        <ul class="flex flex-col space-y-2 text-base font-semibold">
            <li><a href="index.html" class="block text-white hover:text-gray-200 transition-colors py-2">Home</a></li>
            <li class="mobile-dropdown">
                <button class="mobile-dropdown-btn w-full flex items-center justify-between text-white hover:text-gray-200 py-2 focus:outline-none cursor-pointer">
                    <span>About Us</span>
                    <iconify-icon icon="lucide:chevron-down" class="chevron-icon text-sm transition-transform duration-200 pointer-events-none"></iconify-icon>
                </button>
                <div class="mobile-dropdown-menu hidden pl-4 pt-1 pb-2 space-y-2 border-l border-blue-800/60 ml-2 mt-1">
                    <a href="who-we-are.html" class="block text-sm text-gray-200 hover:text-white py-1">Who we are</a>
                    <a href="what-we-do.html" class="block text-sm text-gray-200 hover:text-white py-1">What we do</a>
                </div>
            </li>
            <li class="mobile-dropdown">
                <button class="mobile-dropdown-btn w-full flex items-center justify-between text-white hover:text-gray-200 py-2 focus:outline-none cursor-pointer">
                    <span>Destinations</span>
                    <iconify-icon icon="lucide:chevron-down" class="chevron-icon text-sm transition-transform duration-200 pointer-events-none"></iconify-icon>
                </button>
                <div class="mobile-dropdown-menu hidden pl-4 pt-1 pb-2 space-y-2 border-l border-blue-800/60 ml-2 mt-1">
                    <a href="register.html" class="block text-sm text-gray-200 hover:text-white py-1">Bangkok, Thailand</a>
                    <a href="register.html" class="block text-sm text-gray-200 hover:text-white py-1">Warsaw, Poland</a>
                    <a href="register.html" class="block text-sm text-gray-200 hover:text-white py-1">Belgrade, Serbia</a>
<a href="register.html" class="block text-sm text-gray-200 hover:text-white py-1">London, United Kingdom</a>
                </div>
            </li>
            <li><a href="get-visa.html" class="block text-white hover:text-gray-200 transition-colors py-2">Get Visa</a></li>
            <li><a href="competition.html" class="block text-white hover:text-gray-200 transition-colors py-2">Entrepreneurship</a></li>
            <li class="mobile-dropdown">
                <button class="mobile-dropdown-btn w-full flex items-center justify-between text-white hover:text-gray-200 py-2 focus:outline-none cursor-pointer">
                    <span>Information</span>
                    <iconify-icon icon="lucide:chevron-down" class="chevron-icon text-sm transition-transform duration-200 pointer-events-none"></iconify-icon>
                </button>
                <div class="mobile-dropdown-menu hidden pl-4 pt-1 pb-2 space-y-2 border-l border-blue-800/60 ml-2 mt-1">
                    <a href="payment.html" class="block text-sm text-gray-200 hover:text-white py-1">Payment</a>
                    <a href="terms-and-conditions.html" class="block text-sm text-gray-200 hover:text-white py-1">Terms and Conditions</a>
                </div>
            </li>
            <li><a href="contact-us.html" class="block text-white hover:text-gray-200 transition-colors py-2">Contact Us</a></li>
        </ul>
        <div class="pt-3 border-t border-blue-900/50">
            <a href="register.html" class="block text-center rounded bg-white px-7 py-3 text-sm font-bold text-[#1a3a6b] hover:bg-gray-100 transition-colors shadow-sm">
                Register Now
            </a>
        </div>
    </div>
</header>
    <main id="main-content">
    <?php
}

function compPageEnd(): void
{
    ?>
    </main>
    <footer class="bg-[#1a3a6b] text-white" role="contentinfo">
        <div class="border-b border-blue-900/50">
            <div class="mx-auto max-w-[1070px] px-4 py-8">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-8">
                    <div>
                        <div class="flex items-start justify-between">
                            <h3 class="text-lg font-semibold">Washington, DC <span class="text-sm font-medium text-gray-200">(Official Address)</span></h3>
                            
                        </div>
                        <p class="mt-3 text-sm text-gray-200">1235 Pennsylvania Ave SE, Unit #1387, Washington, DC</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="mx-auto max-w-[1120px] px-4 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">
                <div>
                    <a href="index.html" class="block">
                        <img width="300" height="89" class="h-[47px] w-[185px] object-contain" alt="Best Politicians Assembly logo" src="assets/images/logo-dark.png" loading="lazy">
                    </a>
                    <p class="mt-4 max-w-[245px] text-sm leading-[26px] text-gray-200">
                        Best Politicians Assembly is a dynamic parliamentary simulation organization that transforms individuals, teams, and organizations into world-class political diplomats, campaign experts, and visionary future politicians.
                    </p>
                </div>
                <div>
                    <h4 class="text-xl font-semibold">Quick Links</h4>
                    <div class="mt-4 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                        <a href="index.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> Home
                        </a>
                        <a href="who-we-are.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> Who We Are
                        </a>
                        <a href="what-we-do.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> What We Do
                        </a>
                        <a href="competition.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> Entrepreneurship
                        </a>
                        <a href="contact-us.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> Contact Us
                        </a>
                        <a href="register.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> Register Now
                        </a>
                        <a href="payment.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> Payment
                        </a>
                    </div>
                </div>
                <div>
                    <h4 class="text-xl font-semibold">Destinations</h4>
                    <div class="mt-4 space-y-2 text-sm">
                        <a href="register.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> BANGKOK, THAILAND
                        </a>
                        <a href="register.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> WARSAW, POLAND
                        </a>
                        <a href="register.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> BELGRADE, SERBIA
                        </a>
<a href="register.html" class="flex items-center gap-2 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:chevron-right" class="text-white text-sm"></iconify-icon> LONDON, UNITED KINGDOM
                        </a>
                    </div>
                </div>
                <div>
                    <h4 class="text-xl font-semibold">Let's Have A Word</h4>
                    <div class="mt-4 space-y-4 text-sm">
                        <a href="mailto:info@bestpoliticianassembly.org" class="flex items-center gap-3 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:mail" class="text-white text-xl"></iconify-icon> info@bestpoliticianassembly.org
                        </a>
                        <a href="tel:+15802710388" class="flex items-center gap-3 text-gray-200 hover:text-white transition-colors">
                            <iconify-icon icon="lucide:smartphone" class="text-white text-xl"></iconify-icon> +1 (580) 271-0388
                        </a>
                    </div>
                </div>
            </div>
            <div class="mt-12 pt-6 border-t border-blue-900/50 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-sm text-gray-200">
                    &copy; 2026. All Rights Reserved | <a href="https://bestpoliticianassembly.org/privacypolicy/" class="hover:text-white transition-colors">Privacy Policy</a>
                </p>
                <div class="flex items-center gap-3">
                    <a href="https://www.facebook.com/profile.php?id=61580486464194" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="flex size-10 items-center justify-center rounded-full bg-blue-900/60 text-gray-200 hover:bg-white hover:text-[#1a3a6b] transition-colors">
                        <iconify-icon icon="fa6-brands:facebook-f" class="text-lg"></iconify-icon>
                    </a>
                    <a href="https://www.instagram.com/bestpoliticians2026" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="flex size-10 items-center justify-center rounded-full bg-blue-900/60 text-gray-200 hover:bg-white hover:text-[#1a3a6b] transition-colors">
                        <iconify-icon icon="fa6-brands:instagram" class="text-lg"></iconify-icon>
                    </a>
                    <a href="https://www.tiktok.com/@user8540388832663" target="_blank" rel="noopener noreferrer" aria-label="TikTok" class="flex size-10 items-center justify-center rounded-full bg-blue-900/60 text-gray-200 hover:bg-white hover:text-[#1a3a6b] transition-colors">
                        <iconify-icon icon="fa6-brands:tiktok" class="text-lg"></iconify-icon>
                    </a>
                </div>
            </div>
        </div>
    </footer>
    <script src="script.js"></script>
</body>
</html>
    <?php
}

// A centred white card on the slate background, for short status pages.
function compCardStart(string $maxWidth = '720px'): void
{
    echo '<section class="py-16 bg-slate-50 min-h-[60vh]"><div class="mx-auto px-6" style="max-width:' . h($maxWidth)
       . '"><div class="bg-white rounded-2xl shadow-xl border border-slate-200 p-8 md:p-10">';
}

function compCardEnd(): void
{
    echo '</div></div></section>';
}