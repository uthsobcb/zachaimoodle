<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

/**
 * Capabilities.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [
    // Pushing spends the site's FifthEye credits and sends student work to a third party, so it
    // sits with whoever already grades the assignment — not with every enrolled user.
    'local/fiftheye:push' => [
        'riskbitmask'  => RISK_PERSONAL,
        'captype'      => 'write',
        'contextlevel' => CONTEXT_MODULE,
        'archetypes'   => [
            'editingteacher' => CAP_ALLOW,
            'manager'        => CAP_ALLOW,
        ],
    ],
];
