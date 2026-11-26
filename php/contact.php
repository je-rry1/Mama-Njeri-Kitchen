<?php
/**
 * Processes the contact form and stores the message in MySQL.
 */
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.', [], 405);
}

$name    = post('name');
$email   = post('email');
$subject = post('subject');
$message = post('message');
$errors  = [];

if (!preg_match("/^[A-Za-z][A-Za-z\s'.-]{1,59}$/", $name)) {
    $errors['name'] = 'Please enter a valid name.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if (mb_strlen($subject) < 3 || mb_strlen($subject) > 150) {
    $errors['subject'] = 'Subject must be 3-150 characters.';
}
if (mb_strlen($message) < 10 || mb_strlen($message) > 1000) {
    $errors['message'] = 'Message must be 10-1000 characters.';
}
if ($errors) {
    respond(false, 'Please correct the following:', ['errors' => $errors], 422);
}

try {
    $stmt = db()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $subject, $message]);
    respond(true, 'Thank you for your message! We will reply within 24 hours.');
} catch (PDOException $ex) {
    error_log('Contact error: ' . $ex->getMessage());
    respond(false, 'Sorry, your message could not be sent right now. Please try again later.', [], 500);
}
