<?php
// Shared footer for every email sent through makeMailer()
use PHPMailer\PHPMailer\PHPMailer;

if (!class_exists(PHPMailer::class)) { http_response_code(403); exit; }

function bpFooterBlock(): string
{
    $site = 'https://bestpoliticianassembly.org';
    $a = 'color:#ffffff;font-weight:bold;text-decoration:underline;';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#00005F;">'
        . '<tr><td align="center" style="padding:24px 20px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.9;color:#ffffff;">'
        . '<img src="' . $site . '/assets/images/logo-dark.png" width="90" alt="Best Politicians Assembly" style="display:block;margin:0 auto 10px;border:0;">'
        . '<div style="font-style:italic;font-weight:bold;">Raising the next generations of Politicians</div>'
        . '<div style="margin:10px 0;"><a href="https://www.facebook.com/profile.php?id=61580486464194" style="' . $a . '">Facebook</a> &nbsp;|&nbsp; '
        . '<a href="https://www.instagram.com/bestpoliticians2026" style="' . $a . '">Instagram</a> &nbsp;|&nbsp; '
        . '<a href="https://www.tiktok.com/@user8540388832663" style="' . $a . '">TikTok</a></div>'
        . '<div>1235 Pennsylvania Ave SE, Unit #1387, Washington, DC</div>'
        . '<div>+1 (580) 271-0388 &nbsp;|&nbsp; <a href="' . $site . '" style="' . $a . '">bestpoliticianassembly.org</a></div>'
        . '<div style="margin-top:8px;">&copy; ' . date('Y') . ' Best Politicians Assembly. All rights reserved.</div>'
        . '</td></tr></table>';
}

class BpMailer extends PHPMailer
{
    public function send()
    {
        if ($this->ContentType === 'text/html' && strpos($this->Body, 'bp-footer') === false) {
            $row = '<tr><td class="bp-footer">' . bpFooterBlock() . '</td></tr>';
            $body = preg_replace_callback('~<!-- Footer -->.*?(?=\s*</table>\s*</td></tr>\s*</table>)~s',
                function () use ($row) { return $row; }, $this->Body, 1, $n);
            if ($n !== 1) {
                $block = '<div class="bp-footer" style="max-width:600px;margin:24px auto 0;">' . bpFooterBlock() . '</div>';
                $p = stripos($this->Body, '</body>');
                $body = $p === false ? $this->Body . $block : substr_replace($this->Body, $block, $p, 0);
            }
            $this->Body = $body;
        }
        return parent::send();
    }
}