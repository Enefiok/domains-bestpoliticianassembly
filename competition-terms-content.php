<?php
// Terms and Conditions for the Pitch Competition.
// ONE source: used by the applicant confirmation email AND competition-terms.php.
// Wording is the client's text. Keep the numbering exactly.
//
// TODO(client): confirm clause 2.2 ("44days" = 44 days?), and the Washington (ET)
// voting deadline for applicants in Nigeria and Sierra Leone (clause 5.1).
//
// Blocks anyone from opening this file directly in a browser.
if (!defined('APP_MAIL')) {
    http_response_code(403);
    exit;
}

return [
    // Double quotes here so \u{2014} (em dash) and \u{2013} (en dash) are written as escapes:
    // no special characters in this file, so it cannot be corrupted by an editor or PowerShell.
    'heading' => "TERMS AND CONDITIONS \u{2014} BEST POLITICIANS ASSEMBLY PITCH COMPETITION BANGKOK, March 26-28, 2027",
    'intro'   => 'By submitting an application, the applicant agrees to the following terms:',

    'sections' => [
        [
            'title'   => '1. Eligibility',
            'clauses' => [
                ['1.1', 'Applicants must be between 16 and 50 years old, and must be an entrepreneur, aspiring leader, journalist or aspiring politician.'],
                ['1.2', 'Applicants must be a student or young leader from Nigeria or Sierra Leone, or as otherwise approved by the Organisation.'],
                ['1.3', 'Applicants must provide accurate and verifiable personal information.'],
            ],
        ],
        [
            'title'   => '2. Application Fee',
            'clauses' => [
                ['2.1', 'The application fee is $30.'],
                ['2.2', 'The fee is non-refundable, except where the event is cancelled by the Organisation and refund is issued only through bank transfer 44days after event is cancelled'],
                ['2.3', 'Payment must be made through the official website only.'],
                ['2.4', 'Applicants who apply under Disability Access are not charged the application fee. Disability Access is limited to 10 slots, and proof is requested privately for verification.'],
            ],
        ],
        [
            'title'   => '3. Endorsement / Voting',
            'clauses' => [
                ['3.1', 'Each applicant is required to obtain a minimum of 88 endorsements and a maximum of 200 endorsements.'],
                ['3.2', 'An endorsement is a vote in support of the applicant.'],
                ['3.3', 'Applicants with fewer than 88 endorsements at the close of voting will not be eligible for selection.'],
                ['3.4', 'Endorsements above 200 will not be counted.'],
            ],
        ],
        [
            'title'   => '4. Cost of Endorsement / Vote',
            'clauses' => [
                ['4.1', 'Endorsements / votes are FREE.'],
                ['4.2', 'No representative, agent, volunteer, or staff member of the Organisation is authorised to ask for payment for an endorsement / vote.'],
                ['4.3', 'Each endorsement / vote must be confirmed through the email address of the voter.'],
            ],
        ],
        [
            'title'   => '5. Voting Deadline',
            'clauses' => [
                ['5.1', 'Voting closes on 7 February 2027 at 11:59 PM Washington Time (ET).'],
                ['5.2', 'Endorsements / votes received after this deadline will not be counted.'],
                ['5.3', 'Each endorser / voter may vote once per candidate, unless otherwise stated on the voting platform.'],
            ],
        ],
        [
            'title'   => '6. Verification',
            'clauses' => [
                ['6.1', 'The Organisation reserves the right to verify any endorsement.'],
                ['6.2', 'Endorsements from fake accounts, bots, or duplicate votes will be removed.'],
                ['6.3', 'Any attempt to manipulate votes will result in immediate disqualification without refund.'],
            ],
        ],
        [
            'title'   => '7. Selection and Participation',
            'clauses' => [
                ['7.1', 'Selection will be based on application quality, number of valid endorsements, and pitch performance.'],
                ['7.2', 'The decision of the Selection Committee is final.'],
                ['7.3', 'Visa support will be offered to successful applicants as per the package selected.'],
            ],
        ],
        [
            'title'   => '8. Conduct',
            'clauses' => [
                ['8.1', 'Applicants must conduct themselves respectfully throughout the process.'],
                ['8.2', 'Any form of fraud, misrepresentation, or misconduct will lead to disqualification without refund.'],
            ],
        ],
        [
            'title'   => '9. Privacy',
            'clauses' => [
                ['9.1', 'Personal information provided will be used solely for application, verification, and event purposes.'],
                ['9.2', 'Information about disability is optional, is used only to verify Disability Access, and is not shared outside the Organisation.'],
            ],
        ],
    ],

    'closing' => 'By proceeding with registration, the applicant confirms that they have read, understood, and agreed to these Terms and Conditions.',
    'signoff' => ['Best Politicians Assembly', 'https://www.bestpoliticianassembly.org'],
];