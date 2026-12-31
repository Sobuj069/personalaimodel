<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $titles = [
            'privacy' => 'Privacy Policy — Q.U.B.I.T. & Deshi Buzz BD',
            'terms' => 'Terms of Service — Q.U.B.I.T. & Deshi Buzz BD',
            'data-deletion' => 'User Data Deletion Instructions — Q.U.B.I.T. & Deshi Buzz BD',
        ];
        $pageTitle = $titles[$page] ?? $titles['privacy'];
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageTitle }} for social media publishing and analytics integration.">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="Official legal policy and user data protection documentation for Q.U.B.I.T. and Deshi Buzz BD.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <style>
        :root { color-scheme: dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Inter, sans-serif;
            background: #0b0d12;
            color: #e5e7eb;
            line-height: 1.68;
        }
        .wrap { max-width: 820px; margin: 0 auto; padding: 40px 20px 72px; }
        .nav {
            display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between;
            padding-bottom: 20px; margin-bottom: 28px; border-bottom: 1px solid rgba(245, 208, 97, 0.22);
        }
        .brand { font-weight: 800; letter-spacing: 0.08em; color: #f5d061; text-decoration: none; font-size: 16px; }
        .links { display: flex; flex-wrap: wrap; gap: 14px; font-size: 14px; }
        .links a { color: #93c5fd; text-decoration: none; }
        .links a:hover, .links a.active { color: #fde68a; text-decoration: underline; }
        .card {
            background: #131722;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 32px 28px;
        }
        h1 { margin: 0 0 8px; font-size: 28px; color: #ffffff; }
        .updated { font-size: 13px; color: #9ca3af; margin-bottom: 24px; }
        h2 { margin: 26px 0 10px; font-size: 18px; color: #fde68a; }
        p, li { color: #d1d5db; font-size: 15px; }
        ul, ol { padding-left: 22px; }
        code { background: rgba(255,255,255,0.08); padding: 2px 6px; border-radius: 5px; font-size: 13px; }
        .footer { margin-top: 28px; text-align: center; font-size: 13px; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="wrap">
        <header class="nav">
            <a class="brand" href="/privacy">Q.U.B.I.T. // DESHI BUZZ BD</a>
            <nav class="links">
                <a href="/privacy" class="{{ $page === 'privacy' ? 'active' : '' }}">Privacy Policy</a>
                <a href="/terms" class="{{ $page === 'terms' ? 'active' : '' }}">Terms of Service</a>
                <a href="/data-deletion" class="{{ $page === 'data-deletion' ? 'active' : '' }}">Data Deletion</a>
            </nav>
        </header>

        <main class="card">
            @if ($page === 'privacy')
                <h1>Privacy Policy</h1>
                <div class="updated">Last updated: January 1, 2027</div>

                <p>This Privacy Policy describes how <strong>Q.U.B.I.T. Studio</strong> and <strong>Deshi Buzz BD</strong> ("we", "our", or "us") collect, use, store, and protect data when connecting with Meta (Facebook) Graph APIs and Google / YouTube APIs.</p>

                <h2>1. Information We Access</h2>
                <ul>
                    <li><strong>Facebook Page Data:</strong> With explicit authorization from the Page Administrator, we access Page profile metadata (Page ID, name, follower counts), publish authorized video/Reel posts, and read Page &amp; video performance insights (views, reach, watch time, reactions, comments) strictly for creator analytics.</li>
                    <li><strong>Google &amp; YouTube Data:</strong> With OAuth 2.0 consent from the account owner, we access YouTube channel uploads, video analytics, and authorized personal productivity integrations.</li>
                </ul>

                <h2>2. How We Use Information</h2>
                <ul>
                    <li>Publishing creator-owned original 2D animated videos, thumbnails, and captions to our managed Facebook Page and YouTube Channel.</li>
                    <li>Displaying creator analytics, watch-time metrics, and audience retention insights inside the private dashboard.</li>
                    <li>We <strong>never</strong> sell, rent, share, or transfer any Meta or Google user data to third parties or advertisers.</li>
                </ul>

                <h2>3. Data Storage &amp; Security</h2>
                <p>Access tokens and analytics snapshots are stored securely on access-controlled servers over HTTPS. Only the authorized account administrator can access the dashboard.</p>

                <h2>4. Revoking Access &amp; Data Deletion</h2>
                <p>You may revoke access at any time via Facebook Settings (<em>Settings &amp; Privacy &rarr; Settings &rarr; Business Integrations</em>) or Google Account Permissions, or follow our <a href="/data-deletion" style="color:#93c5fd;">User Data Deletion Instructions</a>.</p>

                <h2>5. Contact Us</h2>
                <p>For any privacy questions or requests, contact us at: <strong>johirulsobuj03@gmail.com</strong></p>

            @elseif ($page === 'terms')
                <h1>Terms of Service</h1>
                <div class="updated">Last updated: January 1, 2027</div>

                <p>By accessing or using <strong>Q.U.B.I.T. Studio</strong> ("the Service"), operated for <strong>Deshi Buzz BD</strong>, you agree to these Terms of Service.</p>

                <h2>1. Purpose of the Service</h2>
                <p>The Service is a creator studio management and analytics application used to schedule, publish, and analyze original media content on authorized Facebook Pages and YouTube Channels.</p>

                <h2>2. Authorized Use &amp; Platform Compliance</h2>
                <ul>
                    <li>Users may only connect social media pages and channels that they own or are explicitly authorized to administer.</li>
                    <li>All published content must comply with Meta Community Standards, Meta Platform Terms, and YouTube Terms of Service.</li>
                    <li>Automated spam, unauthorized data scraping, or misuse of platform APIs is strictly prohibited.</li>
                </ul>

                <h2>3. Disclaimers &amp; Limitation of Liability</h2>
                <p>The Service is provided on an "as is" basis. We are not liable for third-party platform outages, API changes, or content moderation actions taken by Meta or Google.</p>

                <h2>4. Contact Information</h2>
                <p>Questions about these Terms may be sent to: <strong>johirulsobuj03@gmail.com</strong></p>

            @else
                <h1>User Data Deletion Instructions</h1>
                <div class="updated">Last updated: January 1, 2027</div>

                <p>In accordance with Meta Platform Terms, you have full control to disconnect your Facebook account/Page and request permanent deletion of all stored tokens and analytics records from <strong>Q.U.B.I.T. Studio</strong>.</p>

                <h2>How to Remove App Access on Facebook</h2>
                <ol>
                    <li>Log in to your Facebook account and open <strong>Settings &amp; Privacy &rarr; Settings</strong>.</li>
                    <li>Navigate to <strong>Security and Login &rarr; Business Integrations</strong> (or <strong>Apps and Websites</strong>).</li>
                    <li>Locate our integration app (<strong>Moutoshihandbag / Deshi Buzz BD</strong>) and click <strong>Remove</strong>.</li>
                </ol>

                <h2>How to Request Complete Server Data Deletion</h2>
                <ol>
                    <li>Inside Q.U.B.I.T. Dashboard &rarr; <strong>System Config</strong>, clear the Facebook Page Access Token and click <strong>Save Config</strong>; <em>or</em></li>
                    <li>Send an email to <strong>johirulsobuj03@gmail.com</strong> with the subject line <code>Data Deletion Request</code> and your Facebook Page ID. All associated tokens, uploads, and metric snapshots will be permanently deleted within 48 hours.</li>
                </ol>
            @endif
        </main>

        <footer class="footer">
            &copy; {{ date('Y') }} Deshi Buzz BD &middot; Q.U.B.I.T. Creator Studio
        </footer>
    </div>
</body>
</html>
