<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Thrown when FifthEye answers with an error the caller should show a human.
 *
 * Carries the HTTP status and FifthEye's machine-readable error code alongside the message, so
 * callers can branch on them — the poll task treats a 404 as terminal, for instance, rather than
 * retrying a run that will never come back.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_fiftheye;

/**
 * Thrown when FifthEye answers with an error the caller should show a human.
 *
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_exception extends \moodle_exception {
    /** @var int HTTP status. 0 when the request never completed. */
    public $httpstatus;

    /** @var string FifthEye's machine-readable `error` field, if it sent one. */
    public $errorcode;

    /**
     * Build the exception from what FifthEye returned.
     *
     * @param int $httpstatus HTTP status code, 0 if the request failed outright.
     * @param string $errorcode FifthEye error code, or a local one.
     * @param string $detail Human-readable detail for the teacher.
     */
    public function __construct(int $httpstatus, string $errorcode, string $detail = '') {
        $this->httpstatus = $httpstatus;
        $this->errorcode = $errorcode;
        parent::__construct('apierror', 'local_fiftheye', '', (object)[
            'status' => $httpstatus,
            'code'   => $errorcode,
            'detail' => $detail,
        ]);
    }
}
