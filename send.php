<?php
declare(strict_types=1);

// WordPress loads this handler through admin-post.php. Standalone hosting uses PHP mail.
function gs_result(int $status, string $message): never {
    http_response_code($status);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    $contact = defined('ABSPATH') ? home_url('/contact/') : './contact.html';
    $style = defined('ABSPATH') ? get_theme_file_uri('assets/site.css') : './css/site.css';
    $title = $status === 200 ? 'Message submitted' : 'Check your message';
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>'.$title.' | Get Specced</title><link rel="stylesheet" href="'.htmlspecialchars($style).'"><main class="section wrap"><h1>'.$title.'</h1><p>'.htmlspecialchars($message).'</p><p><a href="'.htmlspecialchars($contact).'">Return to Contact</a></p><p><a href="mailto:info@getspecced.com">info@getspecced.com</a></p></main></html>';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    gs_result(405, 'Open the contact page to send a message.');
}
function gs_field(string $key): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) gs_result(422, 'Check your form entries and try again.');
    return trim(defined('ABSPATH') ? wp_unslash($value) : $value);
}
if (gs_field('website') !== '') gs_result(422, 'Please contact us by email.');
$name = gs_field('name');
$email = gs_field('email');
$message = gs_field('message');
if ($name === '' || strlen($name) > 600 || preg_match('/[\r\n]/', $name) ||
    strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email) ||
    strlen($message) > 24000) {
    gs_result(422, 'Go back and check your name and email address. The message can contain up to 6,000 characters.');
}
// Lock one short-lived quota file per client to handle concurrent submissions.
$key = hash('sha256', __FILE__ . ($_SERVER['REMOTE_ADDR'] ?? ''));
$bucket = fopen(sys_get_temp_dir() . '/getspecced-' . $key, 'c+');
if (!$bucket || !flock($bucket, LOCK_EX)) gs_result(503, 'Please try again later or contact us by email.');
$now = time();
$recent = array_values(array_filter(explode(',', stream_get_contents($bucket)), static fn($t) => (int)$t > $now - 900));
if (count($recent) >= 5) gs_result(429, 'Please wait 15 minutes before sending another message, or contact us by email.');
$recent[] = $now;
rewind($bucket);
ftruncate($bucket, 0);
fwrite($bucket, implode(',', $recent));
fclose($bucket);
$recipient = 'info@getspecced.com';
$subject = 'Get Specced website inquiry';
$body = "Name: $name\nEmail: $email\n\n$message";
$headers = ['Reply-To: '.$email, 'Content-Type: text/plain; charset=UTF-8'];
if (defined('ABSPATH')) {
    $sent = wp_mail($recipient, $subject, $body, $headers);
} else {
    $headers[] = 'From: Get Specced <info@getspecced.com>';
    $sent = mail($recipient, $subject, $body, implode("\r\n", $headers));
}
if (!$sent) gs_result(503, 'Your message could not be submitted. Please email us directly.');
gs_result(200, 'Thank you. Your inquiry has been submitted to Get Specced.');
