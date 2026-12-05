<?php

require_once __DIR__ . '/CompanySmtpService.php';

final class CompanyRecruitmentCommunications
{
    private $testMode;

    public function __construct()
    {
        $mode = strtolower(trim($this->environmentValue('RECRUITMENT_COMMUNICATIONS_TEST_MODE')));
        $this->testMode = !in_array($mode, ['false', '0', 'off', 'no'], true);
    }

    public function send($event, array $context)
    {
        $message = $this->composeMessage($event, $context);
        if ($message === null) return;

        if ($this->testMode) {
            error_log('Recruitment outbound email and SMS suppressed by safe testing mode.');
            return;
        }

        $email = trim((string) ($context['student_email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                (new CompanySmtpService())->send($email, $message['subject'], $message['email']);
            } catch (Throwable $exception) {
                error_log('Recruitment email delivery failed: ' . $exception->getMessage());
            }
        } else {
            error_log('Recruitment email skipped because the student email is unavailable.');
        }

        $phone = trim((string) ($context['student_phone'] ?? ''));
        if ($phone === '') {
            error_log('Recruitment SMS skipped because no student phone number is available.');
            return;
        }

        $this->sendSms($phone, $message['sms']);
    }

    private function composeMessage($event, array $context)
    {
        $student = trim((string) ($context['student_name'] ?? ''));
        $company = trim((string) ($context['company_name'] ?? ''));
        $internship = trim((string) ($context['internship_title'] ?? ''));
        $date = $this->formatDate((string) ($context['interview_date'] ?? ''));
        $time = trim((string) ($context['interview_time'] ?? ''));
        $type = trim((string) ($context['interview_type'] ?? ''));
        $link = trim((string) ($context['interview_link'] ?? ''));
        $contactNumber = $this->validCompanyContactNumber($context['company_contact_number'] ?? '');
        $schedule = [
            'interview_date' => $date,
            'interview_time' => $time,
            'interview_type' => $type,
            'interview_link' => $link,
        ];
        $scheduleText = $this->formatSchedule($schedule);
        $greeting = $student !== '' ? "Dear {$student},\r\n\r\n" : "Hello,\r\n\r\n";
        $signature = "\r\n\r\nBest regards,\r\nRecruitment Team\r\n{$company}\r\n\r\nThis is an automated email sent via SkillBridge.";
        $safeInternship = $internship !== '' ? $internship : 'your internship application';
        $contactSentence = $contactNumber !== '' && $company !== ''
            ? "For further assistance, please contact the recruitment team at {$company} on {$contactNumber}."
            : '';
        $contactParagraph = $contactSentence !== '' ? "\r\n\r\n{$contactSentence}" : '';

        switch ($event) {
            case 'interview_scheduled':
                return [
                    'subject' => $this->subject('Interview Invitation', $internship),
                    'email' => $greeting . "The recruitment team at {$company} invites you to interview for {$safeInternship}.\r\n\r\n"
                        . $scheduleText . $contactParagraph . $signature,
                    'sms' => "SkillBridge: {$company} invited you to interview for {$safeInternship} on {$date} at {$time}. Check your email or SkillBridge for details.",
                ];

            case 'interview_rescheduled':
                $previous = $this->formatSchedule((array) ($context['previous_schedule'] ?? []));
                $scheduleParagraphs = [];
                if ($previous !== '') $scheduleParagraphs[] = "Previous schedule:\r\n{$previous}";
                if ($scheduleText !== '') $scheduleParagraphs[] = "Updated schedule:\r\n{$scheduleText}";
                return [
                    'subject' => $this->subject('Interview Rescheduled', $internship),
                    'email' => $greeting . "The recruitment team at {$company} has rescheduled your interview for {$safeInternship}.\r\n\r\n"
                        . implode("\r\n\r\n", $scheduleParagraphs) . $contactParagraph . $signature,
                    'sms' => "SkillBridge: Your {$safeInternship} interview with {$company} is rescheduled to {$date} at {$time}.",
                ];

            case 'hired':
                $startDateValue = trim((string) ($context['hire_start_date'] ?? ''));
                $startDate = $this->formatDate($startDateValue);
                $startDateText = $startDateValue !== '' ? $startDate : '';
                $stipend = trim((string) ($context['hire_stipend'] ?? ''));
                $offerDetails = [];
                if ($startDateText !== '') $offerDetails[] = "Your internship start date is {$startDateText}.";
                if ($stipend !== '') $offerDetails[] = "The recorded stipend is {$stipend}.";
                $offerParagraphs = $offerDetails ? "\r\n\r\n" . implode("\r\n\r\n", $offerDetails) : '';
                $onboardingContact = $contactNumber !== '' && $company !== ''
                    ? "\r\n\r\nFor onboarding assistance, please contact {$company} on {$contactNumber}."
                    : '';
                return [
                    'subject' => $this->subject('Congratulations! You Have Been Selected – ' . $safeInternship, ''),
                    'email' => $greeting . "Following your successful interview, the recruitment team at {$company} is delighted to confirm your selection for {$safeInternship}."
                        . $offerParagraphs . $onboardingContact
                        . "\r\n\r\nWe warmly welcome you to {$company} and look forward to working with you." . $signature,
                    'sms' => "SkillBridge: Congratulations! {$company} selected you for {$safeInternship}. Proposed start date: {$startDate}.",
                ];

            case 'disqualified':
                return [
                    'subject' => $this->subject('Application Update', $internship),
                    'email' => $greeting . "After careful consideration, the recruitment team at {$company} has decided not to move forward with your application for {$safeInternship} at this time. "
                        . "Thank you for the time and effort you invested. We wish you every success in your future search." . $signature,
                    'sms' => "SkillBridge: {$company} will not be moving forward with your {$safeInternship} application. Thank you for your interest.",
                ];

            case 'decision_reversal':
                $currentDecision = trim((string) ($context['current_decision'] ?? 'Under review'));
                $previousDecision = trim((string) ($context['previous_decision'] ?? 'a previous decision'));
                $correction = "We need to correct a previous update about your application for {$safeInternship}. "
                    . "The earlier decision ({$previousDecision}) has been reversed. Your current status is: {$currentDecision}.";
                if ($currentDecision === 'Interview scheduled') {
                    $previousSchedule = (array) ($context['previous_schedule'] ?? []);
                    if ($previousSchedule) {
                        $correction .= "\r\n\r\nPrevious schedule:\r\n" . $this->formatSchedule($previousSchedule)
                            . "\r\n\r\nUpdated schedule:\r\n" . $scheduleText;
                    } else {
                        $correction .= "\r\n\r\nYour interview details are:\r\n" . $scheduleText;
                    }
                } elseif ($currentDecision === 'Hired') {
                    $startDate = $this->formatDate((string) ($context['hire_start_date'] ?? ''));
                    $correction .= "\r\n\r\nCongratulations on your selection by {$company}. Proposed start date: {$startDate}.";
                } elseif ($currentDecision === 'Disqualified') {
                    $correction .= "\r\n\r\nWe regret any confusion and appreciate your interest in {$company}.";
                } else {
                    $correction .= "\r\n\r\nYour application is back under review by {$company}.";
                }
                return [
                    'subject' => $this->subject('Correction to Your Application Update', $internship),
                    'email' => $greeting . $correction . $contactParagraph . $signature,
                    'sms' => "SkillBridge: A previous decision for {$safeInternship} at {$company} was corrected. Current status: {$currentDecision}."
                        . ($currentDecision === 'Interview scheduled' ? " Interview: {$date} at {$time}." : ''),
                ];

            default:
                return null;
        }
    }

    private function formatSchedule(array $schedule)
    {
        $dateValue = trim((string) ($schedule['interview_date'] ?? ''));
        $date = $dateValue !== '' ? $this->formatDate($dateValue) : '';
        $time = trim((string) ($schedule['interview_time'] ?? ''));
        $timeParts = preg_split('/\s*-\s*/', $time, 2);
        $startTime = $this->formatTime((string) ($timeParts[0] ?? ''));
        $endTime = $this->formatTime((string) ($timeParts[1] ?? ''));
        $type = trim((string) ($schedule['interview_type'] ?? ''));
        $link = trim((string) ($schedule['interview_link'] ?? ''));
        $paragraphs = [];
        $timePhrase = '';
        if ($startTime !== '' && $endTime !== '') {
            $timePhrase = "from {$startTime} to {$endTime}";
        } elseif ($startTime !== '') {
            $timePhrase = "at {$startTime}";
        } elseif ($endTime !== '') {
            $timePhrase = "ending at {$endTime}";
        }

        if ($date !== '' && $timePhrase !== '') {
            $paragraphs[] = "The interview is scheduled for {$date}, {$timePhrase}.";
        } elseif ($date !== '') {
            $paragraphs[] = "The interview is scheduled for {$date}.";
        } elseif ($timePhrase !== '') {
            $paragraphs[] = "The interview is scheduled {$timePhrase}.";
        }

        if (preg_match('/video|online|google meet|zoom/i', $type)) {
            $paragraphs[] = $link !== ''
                ? "The interview will be conducted online via {$type}. Please join using this meeting link: {$link}."
                : "The interview will be conducted online via {$type}.";
        } elseif (preg_match('/in[\s-]?person|physical|on[\s-]?site/i', $type)) {
            $paragraphs[] = $link !== ''
                ? "The interview will take place in person at {$link}."
                : "The interview will take place in person.";
        } elseif (stripos($type, 'phone') !== false) {
            $paragraphs[] = 'The interview will be conducted by phone.';
        } elseif ($type !== '') {
            $paragraphs[] = "The interview method is {$type}.";
        }

        return implode("\r\n\r\n", $paragraphs);
    }

    private function formatTime($value)
    {
        $value = trim($value);
        if (preg_match('/^(\d{1,2}):([0-5]\d)\s*(AM|PM)$/i', $value, $matches)) {
            return (int) $matches[1] . ':' . $matches[2] . ' ' . strtoupper($matches[3]);
        }
        return $value;
    }

    private function validCompanyContactNumber($value)
    {
        $number = trim((string) $value);
        if ($number === '' || !preg_match('/^\+?[0-9][0-9 .()\-]*$/', $number)) return '';
        $digits = preg_replace('/\D/', '', $number);
        if (strlen($digits) < 7 || strlen($digits) > 15) return '';
        return $number;
    }

    private function formatDate($value)
    {
        $value = trim($value);
        if ($value === '') return 'Not specified';
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        $errors = DateTime::getLastErrors();
        if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d') !== $value) {
            return $value;
        }
        return $date->format('F j, Y');
    }

    private function subject($prefix, $internship)
    {
        $subject = trim($prefix . ($internship !== '' ? ': ' . $internship : ''));
        return preg_replace('/[\r\n]+/', ' ', $subject);
    }

    private function sendSms($phone, $body)
    {
        $provider = strtolower(trim($this->environmentValue('SMS_PROVIDER')));
        if ($provider !== 'twilio') {
            error_log('Recruitment SMS delivery skipped because no supported SMS provider is configured.');
            return;
        }

        $phone = preg_replace('/[\s().-]/', '', $phone);
        if (!preg_match('/^\+[1-9][0-9]{7,14}$/', $phone)) {
            error_log('Recruitment SMS skipped because the student phone number is not in E.164 format.');
            return;
        }

        $accountSid = trim($this->environmentValue('TWILIO_ACCOUNT_SID'));
        $authToken = trim($this->environmentValue('TWILIO_AUTH_TOKEN'));
        $messagingServiceSid = trim($this->environmentValue('TWILIO_MESSAGING_SERVICE_SID'));
        $fromNumber = trim($this->environmentValue('TWILIO_FROM_NUMBER'));
        if ($accountSid === '' || $authToken === '' || ($messagingServiceSid === '' && $fromNumber === '')) {
            error_log('Recruitment SMS delivery skipped because Twilio configuration is incomplete.');
            return;
        }
        if (!function_exists('curl_init')) {
            error_log('Recruitment SMS delivery requires the PHP cURL extension.');
            return;
        }

        $fields = ['To' => $phone, 'Body' => $body];
        if ($messagingServiceSid !== '') $fields['MessagingServiceSid'] = $messagingServiceSid;
        else $fields['From'] = $fromNumber;
        $endpoint = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($accountSid) . '/Messages.json';
        $curl = curl_init($endpoint);
        if ($curl === false) {
            error_log('Recruitment SMS request could not be initialized.');
            return;
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $accountSid . ':' . $authToken,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($response === false || $status < 200 || $status >= 300) {
            error_log('Recruitment SMS delivery failed with HTTP status ' . $status . ($error !== '' ? ': ' . $error : '.'));
        }
    }

    private function environmentValue($name)
    {
        $value = getenv($name);
        if ($value !== false) return (string) $value;
        return isset($_ENV[$name]) ? (string) $_ENV[$name] : '';
    }
}
