<?php
/**
 * Processes the reservation form: validates the input on the server
 * (never trust browser-side validation alone) and stores it in MySQL.
 */
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.', [], 405);
}

$data = [
    'full_name'        => post('full_name'),
    'email'            => post('email'),
    'phone'            => preg_replace('/[\s-]/', '', post('phone')),
    'guests'           => post('guests'),
    'reservation_date' => post('reservation_date'),
    'reservation_time' => post('reservation_time'),
    'occasion'         => post('occasion'),
    'special_requests' => post('special_requests'),
];

$errors = [];

// Name
if (!preg_match("/^[A-Za-z][A-Za-z\s'.-]{1,59}$/", $data['full_name'])) {
    $errors['full_name'] = 'Please enter a valid full name (letters only, 2-60 characters).';
}
// Email
if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 120) {
    $errors['email'] = 'Please enter a valid email address.';
}
// Kenyan phone number
if (!preg_match('/^(?:\+254|254|0)(7|1)\d{8}$/', $data['phone'])) {
    $errors['phone'] = 'Please enter a valid Kenyan phone number.';
}
// Guests
$guests = filter_var($data['guests'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAX_GUESTS]]);
if ($guests === false) {
    $errors['guests'] = 'Number of guests must be between 1 and ' . MAX_GUESTS . '.';
}
// Date
$date = DateTime::createFromFormat('!Y-m-d', $data['reservation_date']);
$today = new DateTime('today');
if (!$date || $date->format('Y-m-d') !== $data['reservation_date']) {
    $errors['reservation_date'] = 'Please choose a valid date.';
} elseif ($date < $today) {
    $errors['reservation_date'] = 'The reservation date cannot be in the past.';
} elseif ($date > (clone $today)->modify('+' . MAX_DAYS_AHEAD . ' days')) {
    $errors['reservation_date'] = 'Bookings are only open up to ' . MAX_DAYS_AHEAD . ' days ahead.';
}
// Time (must be within opening hours of the chosen day)
$time = DateTime::createFromFormat('!H:i', substr($data['reservation_time'], 0, 5));
if (!$time) {
    $errors['reservation_time'] = 'Please choose a valid time.';
} elseif ($date && !isset($errors['reservation_date'])) {
    [$open, $close] = OPENING_HOURS[(int) $date->format('w')];
    $openAt  = DateTime::createFromFormat('!H:i', $open);
    $lastAt  = DateTime::createFromFormat('!H:i', $close)->modify('-' . LAST_BOOKING_BEFORE_CLOSE . ' minutes');
    if ($time < $openAt || $time > $lastAt) {
        $errors['reservation_time'] = sprintf('On that day we take bookings between %s and %s.', $openAt->format('g:i A'), $lastAt->format('g:i A'));
    } elseif ($date == $today && $time->format('H:i') <= date('H:i')) {
        $errors['reservation_time'] = 'That time has already passed today.';
    }
}
// Occasion (whitelist) and special requests
$allowedOccasions = ['', 'Birthday', 'Anniversary', 'Business Meeting', 'Family Choma Sunday', 'Other'];
if (!in_array($data['occasion'], $allowedOccasions, true)) {
    $errors['occasion'] = 'Please choose a valid occasion.';
}
if (mb_strlen($data['special_requests']) > 500) {
    $errors['special_requests'] = 'Special requests must be 500 characters or fewer.';
}

if ($errors) {
    respond(false, 'Please correct the following:', ['errors' => $errors], 422);
}

try {
    $pdo = db();

    // Prevent accidental double bookings (same email, date and time)
    $check = $pdo->prepare('SELECT id FROM reservations WHERE email = ? AND reservation_date = ? AND reservation_time = ? AND status <> \'Cancelled\'');
    $check->execute([$data['email'], $data['reservation_date'], $time->format('H:i:s')]);
    if ($check->fetch()) {
        respond(false, 'You already have a reservation at this date and time.', [], 409);
    }

    $reference = 'SG-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $stmt = $pdo->prepare(
        'INSERT INTO reservations
            (reference, full_name, email, phone, guests, reservation_date, reservation_time, occasion, special_requests)
         VALUES (:reference, :full_name, :email, :phone, :guests, :rdate, :rtime, :occasion, :requests)'
    );
    $stmt->execute([
        ':reference' => $reference,
        ':full_name' => $data['full_name'],
        ':email'     => $data['email'],
        ':phone'     => $data['phone'],
        ':guests'    => $guests,
        ':rdate'     => $data['reservation_date'],
        ':rtime'     => $time->format('H:i:s'),
        ':occasion'  => $data['occasion'] ?: null,
        ':requests'  => $data['special_requests'] ?: null,
    ]);

    $when = $date->format('l, j F Y') . ' at ' . $time->format('g:i A');
    respond(true, "Your table for {$guests} on {$when} has been reserved.", ['reference' => $reference]);
} catch (PDOException $ex) {
    error_log('Reservation error: ' . $ex->getMessage());
    respond(false, 'Sorry, we could not save your reservation right now. Please call us on +254 712 345 678.', [], 500);
}
