<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

namespace local_fiftheye;

/**
 * HTTP client for the FifthEye LMS plugin API (`/api/lms/v1`).
 *
 * The direction of travel is one-way: this plugin pushes submissions and polls for approved
 * grades. FifthEye never calls back into Moodle, so there is no web service to enable, no token
 * to mint and no callback URL to expose. See docs/LMS-PLUGIN-API.md in the FifthEye repo.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Thrown when FifthEye answers with an error the caller should show a human.
 */
class api_exception extends \moodle_exception {
    /** @var int HTTP status. 0 when the request never completed. */
    public $httpstatus;

    /** @var string FifthEye's machine-readable `error` field, if it sent one. */
    public $errorcode;

    /**
     * @param int    $httpstatus HTTP status code, 0 if the request failed outright.
     * @param string $errorcode  FifthEye error code, or a local one.
     * @param string $detail     Human-readable detail for the teacher.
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

class client {

    /** @var string Base URL with no trailing slash. */
    private $baseurl;

    /** @var string Bearer key, `fe_lms_…`. */
    private $apikey;

    /**
     * @param string|null $baseurl Override for tests; defaults to the site setting.
     * @param string|null $apikey  Override for tests; defaults to the site setting.
     */
    public function __construct(?string $baseurl = null, ?string $apikey = null) {
        $this->baseurl = rtrim($baseurl ?? (string)get_config('local_fiftheye', 'baseurl'), '/');
        $this->apikey = trim($apikey ?? (string)get_config('local_fiftheye', 'apikey'));
    }

    /**
     * True when an admin has filled in both settings. Checked before any push, so the teacher
     * gets "ask your admin" rather than a 401.
     */
    public function is_configured(): bool {
        return $this->baseurl !== '' && $this->apikey !== '';
    }

    /**
     * Connection check for the settings screen. Costs no credits.
     *
     * @return array Decoded ping body: ok, protocol, install, credits, limits.
     */
    public function ping(): array {
        return $this->request('GET', '/api/lms/v1/ping');
    }

    /**
     * Create a run for one assignment.
     *
     * @param string $idempotencykey Stable per (site, assignment, generation). Re-sending it
     *                               returns the existing run instead of creating a second one,
     *                               which is what makes a timed-out push safe to re-run.
     * @param array  $assignment     externalId, courseExternalId, name, maxGrade.
     * @param string $rubric         Marking instructions, free text.
     * @param array  $questionimage  filename + contentBase64 of the question paper.
     * @return array Run body, including runId.
     */
    public function create_run(string $idempotencykey, array $assignment, string $rubric, array $questionimage): array {
        return $this->request('POST', '/api/lms/v1/runs', [
            'idempotencyKey' => $idempotencykey,
            'assignment'     => $assignment,
            'rubric'         => $rubric,
            'questionImage'  => $questionimage,
        ]);
    }

    /**
     * Push one student's submission. One per request by design — a base64 answer script can fill
     * a serverless request body on its own.
     *
     * @param string $runid
     * @param string $externaluserid       Moodle user id, as an opaque string to FifthEye.
     * @param string $externalsubmissionid Moodle submission id.
     * @param int    $attempt
     * @param array  $files                List of ['filename' => …, 'contentBase64' => …].
     * @return array Response body; `accepted`, `pages` and `rejected` are the interesting parts.
     */
    public function add_submission(string $runid, string $externaluserid, string $externalsubmissionid,
                                   int $attempt, array $files): array {
        return $this->request('PUT', '/api/lms/v1/runs/' . rawurlencode($runid), [
            'externalUserId'       => $externaluserid,
            'externalSubmissionId' => $externalsubmissionid,
            'attempt'              => $attempt,
            'files'                => $files,
        ]);
    }

    /**
     * Poll a run. `results` stays null until a teacher approves in FifthEye — a plugin cannot
     * write an unreviewed AI score into a real gradebook, by design.
     *
     * @param string $runid
     * @return array
     */
    public function get_run(string $runid): array {
        return $this->request('GET', '/api/lms/v1/runs/' . rawurlencode($runid));
    }

    /**
     * One HTTP round trip.
     *
     * Only the public surface of Moodle's curl class is used: `request()` is protected, and
     * `put()` inspects `$params['file']`, which on a raw JSON string is a string-offset read
     * rather than the body we meant. So a PUT is a `post()` carrying a raw body with
     * CURLOPT_CUSTOMREQUEST overriding the method — which is what libcurl honours.
     *
     * @param string     $method GET, POST or PUT.
     * @param string     $path
     * @param array|null $body
     * @return array Decoded JSON body.
     * @throws api_exception
     */
    private function request(string $method, string $path, ?array $body = null): array {
        if (!$this->is_configured()) {
            throw new api_exception(0, 'not_configured', get_string('notconfigured', 'local_fiftheye'));
        }

        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $this->apikey,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);

        $options = [
            // A base64 answer script is a few MB; generous but not unbounded.
            'CURLOPT_TIMEOUT'        => 120,
            'CURLOPT_CONNECTTIMEOUT' => 15,
            'CURLOPT_FOLLOWLOCATION' => 0,
        ];

        $url = $this->baseurl . $path;
        $json = $body === null ? '' : json_encode($body);

        switch ($method) {
            case 'GET':
                $raw = $curl->get($url, [], $options);
                break;
            case 'POST':
                $raw = $curl->post($url, $json, $options);
                break;
            case 'PUT':
                $options['CURLOPT_CUSTOMREQUEST'] = 'PUT';
                $raw = $curl->post($url, $json, $options);
                break;
            default:
                throw new \coding_exception("unsupported method {$method}");
        }

        $info = $curl->get_info();
        $status = (int)($info['http_code'] ?? 0);

        if ($curl->get_errno()) {
            throw new api_exception(0, 'network_error', $curl->error);
        }

        // Moodle's cURL security helper blocks private address ranges by default (127.0.0.0/8,
        // 192.168.0.0/16, 10.0.0.0/8, 172.16.0.0/12 and the literal `localhost`) as SSRF
        // protection. When it fires it returns its message *as the response body* with no HTTP
        // status — so without this branch a self-hosted FifthEye reads as "invalid response"
        // and the admin has nothing to go on.
        if ($status === 0 && is_string($raw) && stripos($raw, 'blocked') !== false) {
            throw new api_exception(0, 'url_blocked', get_string('err_urlblocked', 'local_fiftheye'));
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            // A non-JSON body means a proxy or an error page, not FifthEye. Show a snippet —
            // "invalid response" alone is impossible to diagnose from a support ticket.
            throw new api_exception($status, 'invalid_response', s(substr((string)$raw, 0, 200)));
        }

        if ($status >= 400) {
            $detail = $decoded['details'] ?? [];
            throw new api_exception(
                $status,
                (string)($decoded['error'] ?? 'unknown'),
                is_array($detail) ? implode('; ', $detail) : (string)$detail
            );
        }

        return $decoded;
    }

    /**
     * Scale a FifthEye score onto the assignment's own maximum.
     *
     * Clamped before scaling: a malformed score must not write a negative or over-max grade into
     * a real gradebook. Static and pure so tests/local_fiftheye_scale_test.php can hit it.
     *
     * @param float $score Points earned on the FifthEye scale.
     * @param float $outof FifthEye's denominator (10 today).
     * @param float $max   The assignment's maximum grade.
     * @return float
     */
    public static function scale_grade(float $score, float $outof, float $max): float {
        if ($outof <= 0) {
            return 0.0;
        }
        $fraction = min(max($score / $outof, 0), 1);
        return round($fraction * $max, 2);
    }
}
