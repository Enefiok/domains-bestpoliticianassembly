<?php
// Email layouts for the Pitch Competition:
//   buildSupervisorEmail        - identity / enrolment verification request
//   buildApplicantConfirmEmail  - registration confirmed, terms and conditions below
//   buildVoterReceiptEmail      - receipt after a counted vote
// Same navy header and logo as email-template.php. Each builder returns
// ['subject' => ..., 'html' => ..., 'alt' => ...].
// Blocks anyone from opening this file directly in a browser.
if (!defined('APP_MAIL')) {
    http_response_code(403);
    exit;
}

/* ---------- small helpers ---------- */

// 30 -> "$30", 0 -> "$0", 2.5 -> "$2.5"
function compMoney(float $v): string
{
    return '$' . rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
}

function compEmailP(string $html, string $extraStyle = ''): string
{
    return '<p style="margin:0 0 14px;' . $extraStyle . '">' . $html . '</p>';
}

// Label / value rows. Values are escaped here.
function compEmailDetails(array $rows): string
{
    $out = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 16px;">';
    foreach ($rows as $label => $value) {
        $out .= '<tr><td style="border:1px solid #c9d6e6;background:#f5f8fc;padding:7px 10px;font-weight:bold;width:38%;font-size:13px;">'
              . h((string)$label) . '</td><td style="border:1px solid #c9d6e6;padding:7px 10px;font-size:13px;">'
              . h((string)$value) . '</td></tr>';
    }
    return $out . '</table>';
}

// Plain-text version of an HTML body (for AltBody)
function compAltText(string $bodyHtml): string
{
    $t = preg_replace('#</(p|tr|li|ol|ul|table)>|<br\s*/?>#i', "\n", $bodyHtml);
    $t = preg_replace('#</td>#i', ' ', (string)$t);
    $t = html_entity_decode(strip_tags((string)$t), ENT_QUOTES, 'UTF-8');
    $t = preg_replace('/[ \t]+/', ' ', $t);
    return trim((string)preg_replace("/\n[ \t]*\n[\s]*/", "\n\n", (string)$t));
}

// Full terms from the single source (competition-terms-content.php)
function compTermsHtml(): string
{
    $t = require __DIR__ . '/competition-terms-content.php';

    $out  = '<hr style="border:0;border-top:1px solid #c9d6e6;margin:26px 0 18px;">';
    $out .= '<p style="margin:0 0 10px;font-size:14px;font-weight:bold;color:' . BP_NAVY . ';">' . h($t['heading']) . '</p>';
    $out .= '<p style="margin:0 0 10px;font-size:12px;">' . h($t['intro']) . '</p>';
    foreach ($t['sections'] as $s) {
        $out .= '<p style="margin:12px 0 4px;font-size:12px;font-weight:bold;">' . h($s['title']) . '</p>';
        foreach ($s['clauses'] as $c) {
            $out .= '<p style="margin:0 0 4px;font-size:12px;text-align:justify;">' . h($c[0]) . ' ' . h($c[1]) . '</p>';
        }
    }
    $out .= '<p style="margin:12px 0 4px;font-size:12px;">' . h($t['closing']) . '</p>';
    $out .= '<p style="margin:0;font-size:12px;font-weight:bold;">' . h($t['signoff'][0]) . '<br>' . h($t['signoff'][1]) . '</p>';
    return $out;
}

// The shared frame: navy header with logo on top, white body, navy footer.
function compEmailShell(array $d, string $title, string $headline, string $bodyHtml): string
{
    $accent = BP_NAVY;
    $brand  = h($d['brand']);
    $year   = date('Y');

    ob_start();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
</head>
<body style="margin:0;padding:0;background:#dbe7f0;font-family:Arial,Helvetica,sans-serif;color:#111111;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#dbe7f0;">
<tr><td align="center" style="padding:30px 10px;">

  <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#eef4fa;border-radius:16px;">
  <tr><td style="padding:16px;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-radius:12px;overflow:hidden;background:#ffffff;">

      <!-- Header: logo on top -->
      <tr><td align="center" bgcolor="<?= $accent ?>" style="background:<?= $accent ?>;padding:30px 20px;">
        <img src="<?= h($d['logo_url']) ?>" alt="<?= $brand ?>" width="240" style="display:block;max-width:240px;height:auto;border:0;margin:0 auto 14px;">
        <h1 style="margin:0;font-size:24px;color:#ffffff;font-weight:bold;"><?= h($headline) ?></h1>
      </td></tr>

      <!-- Body -->
      <tr><td style="padding:24px 20px 28px;font-size:14px;line-height:1.6;color:#111111;">
        <?= $bodyHtml ?>
      </td></tr>

      <!-- Footer -->
      <tr><td align="center" bgcolor="<?= $accent ?>" style="background:<?= $accent ?>;padding:20px;color:#ffffff;">
        <p style="margin:0;font-size:11px;font-weight:bold;">&copy; <?= $year ?> <?= $brand ?>. All rights reserved.</p>
      </td></tr>

    </table>
  </td></tr>
  </table>

</td></tr>
</table>
</body>
</html>
    <?php
    return (string)ob_get_clean();
}

/* =====================================================================
   1) Supervisor verification email (sent only after the application fee is verified, or straight away for Disability Access)
   $d   = compEmailData($env)
   $app = a competition_applications row
   ===================================================================== */
function buildSupervisorEmail(array $d, array $app): array
{
    $full      = trim($app['first_name'] . ' ' . $app['last_name']);
    $verifyUrl = $d['site_url'] . '/competition-verify.php?t=' . rawurlencode((string)$app['supervisor_token']);
    $chair     = h($d['chair']);
    $site      = h($d['site_url']);

    $b  = compEmailP(h("Dear Sir/ ma'am"));
    $b .= compEmailP('I hope you are well.');
    $b .= compEmailP('My name is ' . $chair . ', and I am the Chairperson of the Entrepreneurship Board of Best Politicians Assembly. We are organizing the International Leadership Training &amp; Summit in Bangkok, Thailand, March 26-28, 2027, for students and young leaders, entrepreneurs and aspiring politicians');
    $b .= compEmailP('One of your students / mentees has applied to participate:');
    $b .= compEmailP('<strong>Applicant Details:</strong>', 'margin-bottom:6px;');
    $b .= compEmailDetails([
        'Full Name'               => $full,
        'University / Institution' => $app['institution'],
        'Course / Department'     => $app['course'],
        'Level / Year'            => $app['level_year'],
        'Application ID'          => $app['app_code'],
        'Applicant Phone / Email' => $app['email'],
    ]);
    $b .= compEmailP('As part of our selection process, we kindly request you to confirm the following:');
    $b .= '<ol style="margin:0 0 14px;padding-left:22px;">'
        . '<li style="margin:0 0 6px;">Is this person a current student / member under your supervision / mentorship?</li>'
        . '<li style="margin:0 0 6px;">Is the name and institution provided above correct?</li>'
        . '<li style="margin:0 0 6px;">To your knowledge, is the applicant of good character and suitable to represent your institution internationally?</li>'
        . '</ol>';
    $b .= compEmailP(h("Your confirmation will help us verify the applicant's identity and prevent impersonation."));
    $b .= compEmailP('<strong>How to Confirm (30 seconds):</strong>', 'margin-bottom:6px;');
    $b .= compEmailP(h('Please simply reply to this email with "Confirmed" or complete the short verification form here:'));
    $b .= '<div style="margin:0 0 14px;text-align:center;">' . bpButtonHtml($verifyUrl, 'OPEN VERIFICATION FORM', BP_NAVY) . '</div>';
    $b .= compEmailP('Verification link: <a href="' . h($verifyUrl) . '" style="color:' . BP_NAVY . ';">' . h($verifyUrl) . '</a>', 'font-size:12px;word-break:break-all;');
    $b .= compEmailP('All information will be kept confidential and used only for verification purposes.');
    $b .= compEmailP('We would be grateful if you could respond as soon as possible to allow us to finalize the delegate list.');
    $b .= compEmailP('Thank you for your time and support in developing young leaders.');
    $b .= compEmailP('Warm regards,');
    $b .= '<p style="margin:0;">' . $chair . '<br>Chairperson, Entrepreneurship Board<br>Best Politicians Assembly<br>'
        . 'Website: <a href="' . $site . '" style="color:' . BP_NAVY . ';">' . $site . '</a><br>'
        . 'Bangkok Summit: March 26-28, 2027 | ' . h($d['venue']) . '</p>';

    return [
        'subject' => 'Verification Request: Identity & Enrollment Confirmation for ' . $full . ' - Best Politicians Assembly',
        'html'    => compEmailShell($d, 'Verification Request', 'Verification Request', $b),
        'alt'     => compAltText($b),
    ];
}

/* =====================================================================
   2) Applicant confirmation email (terms and conditions follow below the thank-you)
   $app = a competition_applications row (fee_tx_ref, app_code, ...)
   ===================================================================== */
function buildApplicantConfirmEmail(array $d, array $app): array
{
    $full    = trim($app['first_name'] . ' ' . $app['last_name']);
    $voteUrl = $d['site_url'] . '/vote.php?c=' . rawurlencode((string)$app['app_code']);
    $chair   = h($d['chair']);
    $site    = h($d['site_url']);
    $contact = h($d['contact_email']);

    $b  = compEmailP('Dear ' . h($full) . ',');
    $b .= compEmailP("Thank you for registering for the Best Politicians Assembly competition, Bangkok, March 26-28, 2027.");
    $b .= compEmailP('Your registration has been received.');
    $b .= compEmailP('<strong>Registration Details:</strong>', 'margin-bottom:6px;');
    $b .= compEmailDetails([
        'Full Name'         => $full,
        'Application ID'    => $app['app_code'],
        'Amount Paid'       => compMoney((float)($app['fee_amount'] ?? $d['fee'])),
        'Payment Reference' => $app['fee_tx_ref'],
        'Date'              => date('j F Y'),
    ]);
    $b .= compEmailP('<strong>Next Steps:</strong>', 'margin-bottom:6px;');
    $b .= '<ol style="margin:0 0 14px;padding-left:22px;">'
        . '<li style="margin:0 0 6px;"><strong>Verification:</strong> We will contact your supervisor / mentor to verify your identity. This may take 1-2 working days.</li>'
        . '<li style="margin:0 0 6px;"><strong>Confirmation:</strong> Once verified, you will receive your Official Confirmation Letter by email.</li>'
        . '<li style="margin:0 0 6px;"><strong>Preparation:</strong> Please ensure your passport is valid for at least 6 months beyond March 2027.</li>'
        . '<li style="margin:0 0 6px;">Please contact your supervisor, teacher and guidance to follow up on their email response.</li>'
        . '</ol>';
    $b .= compEmailP('Your Application ID will be required for all future correspondence. Please keep this email for your records.');
    $b .= compEmailP('If you have any questions, please contact us at <a href="mailto:' . $contact . '" style="color:' . BP_NAVY . ';font-weight:bold;">' . $contact . '</a>');
    $b .= compEmailP('Thank you for joining us. We look forward to meeting you in Bangkok.');
    // ADDED, needs client OK: the personal voting link (the feature does not work without it).
    // The page shows "not open yet" until the supervisor has confirmed.
    $b .= compEmailP('Your personal voting link: <a href="' . h($voteUrl) . '" style="color:' . BP_NAVY . ';font-weight:bold;">' . h($voteUrl) . '</a>', 'word-break:break-all;');
    $b .= compEmailP('Yours sincerely,');
    $b .= '<p style="margin:0;">' . $chair . '<br>Chairperson<br>Entrepreneurship Board<br>Best Politicians Assembly Team<br>'
        . '<a href="' . $site . '" style="color:' . BP_NAVY . ';">' . $site . '</a></p>';
    $b .= compTermsHtml();

    return [
        'subject' => "Registration Confirmed \u{2014} Best Politicians Assembly, Bangkok 2027",
        'html'    => compEmailShell($d, 'Registration Confirmed', 'Registration Confirmed', $b),
        'alt'     => compAltText($b),
    ];
}

/* =====================================================================
   3) Voter receipt (sent once a vote is counted)
   $vote = competition_votes row (voter_name, vote_ref, paid_at)
   $app  = the candidate's competition_applications row
   ===================================================================== */
function buildVoterReceiptEmail(array $d, array $vote, array $app): array
{
    $candidate = trim($app['first_name'] . ' ' . $app['last_name']);
    $when      = date('j F Y', strtotime((string)($vote['paid_at'] ?? '')) ?: time());
    $chair     = h($d['chair']);
    $site      = h($d['site_url']);

    $b  = compEmailP('Dear ' . h($vote['voter_name']) . ',');
    $b .= compEmailP('Thank you for voting in the Best Politicians Assembly Pitch Competition.');
    $b .= compEmailP('Your vote has been successfully recorded.');
    $b .= compEmailP('<strong>Vote Details:</strong>', 'margin-bottom:6px;');
    $b .= compEmailDetails([
        'Candidate Voted For' => $candidate,
        'Candidate ID'        => $app['app_code'],
        'Date of Vote'        => $when,
        'Voting Reference'    => $vote['vote_ref'],
    ]);
    $b .= compEmailP('Each person is permitted one vote per candidate. Your vote will be included in the final count.');
    $b .= compEmailP('Results will be announced on 7th February, 2027 on our official platforms.');
    $b .= compEmailP('Thank you for supporting young leaders.');
    $b .= compEmailP('Yours sincerely,');
    $b .= '<p style="margin:0;">' . $chair . '<br>Chairperson<br>Entrepreneurship Board<br>Best Politicians Assembly<br>'
        . '<a href="' . $site . '" style="color:' . BP_NAVY . ';">' . $site . '</a></p>';

    return [
        'subject' => "Your Vote Has Been Recorded \u{2014} Best Politicians Assembly",
        'html'    => compEmailShell($d, 'Your Vote Has Been Recorded', 'Your Vote Has Been Recorded', $b),
        'alt'     => compAltText($b),
    ];
}
/* =====================================================================
   4) Vote confirmation email (votes are free: the voter confirms by email)
   $vote = competition_votes row, $app = candidate row, $confirmUrl = signed link
   ===================================================================== */
function buildVoteConfirmEmail(array $d, array $vote, array $app, string $confirmUrl): array
{
    $candidate = trim($app['first_name'] . ' ' . $app['last_name']);
    $chair     = h($d['chair']);
    $site      = h($d['site_url']);

    $b  = compEmailP('Dear ' . h($vote['voter_name']) . ',');
    $b .= compEmailP('Please confirm your free vote for <strong>' . h($candidate) . '</strong> (' . h($app['app_code']) . ') in the Best Politicians Assembly Pitch Competition.');
    $b .= '<div style="margin:0 0 14px;text-align:center;">' . bpButtonHtml($confirmUrl, 'CONFIRM MY VOTE', BP_NAVY) . '</div>';
    $b .= compEmailP('Link: <a href="' . h($confirmUrl) . '" style="color:' . BP_NAVY . ';">' . h($confirmUrl) . '</a>', 'font-size:12px;word-break:break-all;');
    $b .= compEmailP('Your vote is counted only after you confirm. If you did not ask to vote, ignore this email.');
    $b .= compEmailP('Yours sincerely,');
    $b .= '<p style="margin:0;">' . $chair . '<br>Chairperson<br>Entrepreneurship Board<br>Best Politicians Assembly<br>'
        . '<a href="' . $site . '" style="color:' . BP_NAVY . ';">' . $site . '</a></p>';

    return [
        'subject' => 'Please confirm your vote - Best Politicians Assembly',
        'html'    => compEmailShell($d, 'Confirm your vote', 'Confirm your vote', $b),
        'alt'     => compAltText($b),
    ];
}
