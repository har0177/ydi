<?php
/**
 * One path for every public form that writes to the office:
 * the footer / contact page message, the Enquire Now modal and the enrolment form.
 * Saves the message to tblcontact, mails the office and sends the visitor a confirmation.
 */

/**
 * Remove line breaks so a value cannot add mail headers (Bcc:, To:, ...).
 */
function contactHeaderSafe(string $value): string
{
    return trim(preg_replace('/[\r\n]+/', ' ', $value));
}

/**
 * @param array{name?:string,email?:string,subject?:string,message?:string,phone?:string,service?:string} $input raw request values
 * @param string $kind 'contact' (subject required) or 'enquiry' (phone and service required)
 * @return string|null an error to show the visitor, or null when the message went through
 */
function sendContactMessage(array $input, string $kind = 'contact'): ?string
{
    $adminEmail = 'info@ydi.edu.pk';
    $isEnquiry = $kind === 'enquiry';

    $name    = contactHeaderSafe((string) ($input['name'] ?? ''));
    $email   = trim((string) ($input['email'] ?? ''));
    $message = trim((string) ($input['message'] ?? ''));
    $phone   = trim((string) ($input['phone'] ?? ''));
    $service = contactHeaderSafe((string) ($input['service'] ?? ''));
    $subject = $isEnquiry
        ? 'YDI Enquiry: ' . ($service !== '' ? $service : 'Service Enquiry')
        : contactHeaderSafe((string) ($input['subject'] ?? ''));

    if ($name === '' || $email === '' || $message === '') {
        return 'Please fill in all required fields';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Invalid email address';
    }
    if ($isEnquiry) {
        if ($phone === '' || $service === '') {
            return 'Please fill in all required fields';
        }
        if (!preg_match('/^[0-9 +\-()]{6,32}$/', $phone)) {
            return 'Invalid phone number';
        }
    } elseif ($subject === '') {
        return 'Please fill in all required fields';
    }
    if ($phone !== '' && !preg_match('/^[0-9 +\-()]{6,32}$/', $phone)) {
        return 'Invalid phone number';
    }

    $postDate = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    try {
        $db = new database();
        $db->runQuery(
            'INSERT INTO tblcontact (title, name, short_description, email, phone, service, status, post_date, ip) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?)',
            [
                cleanString($subject),
                cleanString($name),
                cleanString($message),
                $email,
                $phone !== '' ? cleanString($phone) : null,
                $service !== '' ? cleanString($service) : null,
                $postDate,
                $ip,
            ]
        );
    } catch (PDOException $e) {
        // The email below is the user-facing path; a failed save does not stop it
        error_log('tblcontact insert failed: ' . $e->getMessage());
    }

    // Plain-text mails: values go in as typed, nothing HTML-encoded
    $body  = $isEnquiry ? "New service enquiry from the YDI website:\n\n" : "New contact form submission:\n\n";
    if ($isEnquiry) {
        $body .= "Service: $service\n";
    }
    $body .= "Name: $name\n";
    if ($phone !== '') {
        $body .= "Phone: $phone\n";
    }
    $body .= "Email: $email\n";
    if (!$isEnquiry) {
        $body .= "Subject: $subject\n";
    }
    $body .= "Date: $postDate\nIP: $ip\n\nMessage:\n$message\n";

    $headers  = "From: YDI Website <$adminEmail>\r\n";
    $headers .= "Reply-To: $name <$email>\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail($adminEmail, "YDI Contact: $subject", $body, $headers);

    $userBody  = "Dear $name,\n\n";
    $userBody .= $isEnquiry
        ? "Thank you for contacting us. Our team will get back to you soon.\n\nYour enquiry:\nService: $service\n"
        : "Thank you for contacting Youth Development Institute, Swat.\n\nWe have received your message and will get back to you shortly.\n\nYour message:\nSubject: $subject\n";
    $userBody .= "$message\n\nBest regards,\nYDI Team\nhttps://ydi.edu.pk";

    $userHeaders  = "From: YDI Swat <$adminEmail>\r\n";
    $userHeaders .= "Content-Type: text/plain; charset=UTF-8\r\n";
    @mail($email, $isEnquiry ? 'Thank you for your enquiry - YDI' : 'Thank you for contacting YDI', $userBody, $userHeaders);

    return null;
}
