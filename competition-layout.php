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
    <footer class="bf" role="contentinfo">
<style>
.bf{background:#1a3a6b;color:#c9d6ee;font-size:14px;line-height:1.5}
.bf *{box-sizing:border-box;margin:0}
.bf a{color:#c9d6ee;text-decoration:none}
.bf a:hover{color:#fff}
.bf-in{max-width:1120px;margin:0 auto;padding:28px 20px 16px}
.bf-grid{display:grid;grid-template-columns:1fr 1fr;gap:22px 16px}
.bf-brand,.bf-contact{grid-column:1/-1}
.bf-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
.bf-logo img{display:block;width:72px;height:auto}
.bf .bf-brand p{display:none}
.bf h4{color:#fff;font-size:14px;font-weight:700;margin-bottom:6px}
.bf nav a,.bf-contact a{display:block;padding:3px 0}
.bf-social{display:flex;gap:8px}
.bf .bf-social a{display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:8px;background:rgba(255,255,255,.1);color:#fff;font-size:16px}
.bf .bf-social a:hover{background:rgba(255,255,255,.22)}
.bf-base{border-top:1px solid rgba(255,255,255,.16);margin-top:20px;padding-top:12px;padding-right:56px;font-size:12px}
@media(min-width:860px){.bf-in{padding-top:40px}.bf-grid{grid-template-columns:1.6fr 1fr 1fr 1.4fr;gap:32px}.bf-brand,.bf-contact{grid-column:auto}.bf-head{display:block}.bf .bf-brand p{display:block;max-width:260px;margin:12px 0 16px}.bf-base{display:flex;justify-content:space-between;gap:16px;margin-top:28px}}
</style>
<div class="bf-in">
<div class="bf-grid">
<div class="bf-brand"><div class="bf-head">
<a class="bf-logo" href="index.html"><img src="assets/images/logo1.png" alt="Best Politicians Assembly" width="400" height="366" loading="lazy"></a>
<p>Developing world-class political diplomats, campaign experts and future politicians.</p>
<div class="bf-social">
<a href="https://www.facebook.com/profile.php?id=61580486464194" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><iconify-icon icon="fa6-brands:facebook-f"></iconify-icon></a>
<a href="https://www.instagram.com/bestpoliticians2026" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><iconify-icon icon="fa6-brands:instagram"></iconify-icon></a>
<a href="https://www.tiktok.com/@user8540388832663" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><iconify-icon icon="fa6-brands:tiktok"></iconify-icon></a>
</div>
</div></div>
<nav aria-label="Quick Links"><h4>Quick Links</h4>
<a href="index.html">Home</a>
<a href="who-we-are.html">Who We Are</a>
<a href="what-we-do.html">What We Do</a>
<a href="competition.html">Entrepreneurship</a>
<a href="payment.html">Payment</a>
<a href="contact-us.html">Contact Us</a>
</nav>
<nav aria-label="Destinations"><h4>Destinations</h4>
<a href="register.html">Bangkok, Thailand</a>
<a href="register.html">Warsaw, Poland</a>
<a href="register.html">Belgrade, Serbia</a>
<a href="register.html">London, United Kingdom</a>
</nav>
<div class="bf-contact"><h4>Let's Have A Word</h4>
<a href="mailto:info@bestpoliticianassembly.org">info@bestpoliticianassembly.org</a>
<a href="tel:+15802710388">+1 (580) 271-0388</a>
</div>
</div>
<div class="bf-base">
<p>Washington, DC (Official Address): 1235 Pennsylvania Ave SE, Unit #1387</p>
<p>&copy; 2026. All Rights Reserved | <a href="https://bestpoliticianassembly.org/privacypolicy/">Privacy Policy</a></p>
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