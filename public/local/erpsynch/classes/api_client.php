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

namespace local_erpsynch;

defined('MOODLE_INTERNAL') || die();

/**
 * ERP REST API Client.
 * Handles HTTP requests, cURL initialization, headers, timeouts, and SSL options.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_client {

    /** @var string Base API URL */
    private $baseurl;

    /** @var string Username for API */
    private $username;

    /** @var string Password for API */
    private $password;

    /** @var string API Key / Bearer Token */
    private $apikey;

    /** @var int Timeout in seconds */
    private $timeout;

    /** @var bool SSL Verification flag */
    private $sslverify;

    /** @var bool Debug mode flag */
    private $debugmode;

    /** @var int Active IOMAD company ID */
    private $companyid;

    /** @var string Active session health-check endpoint */
    private $sessionendpoint;

    /**
     * Constructor initializes API configuration settings for the active IOMAD institution.
     *
     * @param int|null $companyid Optional IOMAD institution ID (defaults to active company).
     */
    public function __construct(?int $companyid = null) {
        $config = company_config::get_effective_config($companyid);

        $this->companyid       = (int)$config->companyid;
        $this->baseurl         = !empty($config->apiurl) ? rtrim(trim($config->apiurl), '/') . '/' : company_config::DEFAULT_API_URL;
        $this->username        = !empty($config->username) ? trim($config->username) : '';
        $this->password        = !empty($config->password) ? $config->password : '';
        $this->apikey          = !empty($config->apikey) ? trim($config->apikey) : '';
        $this->timeout         = !empty($config->timeout) ? (int)$config->timeout : 30;
        $this->sslverify       = !empty($config->sslverify);
        $this->debugmode       = !empty($config->debugmode);
        $this->sessionendpoint = !empty($config->session_endpoint) ? ltrim($config->session_endpoint, '/') : 'session/current';
    }

    /**
     * Return the active institution ID bound to this API client.
     *
     * @return int
     */
    public function get_companyid(): int {
        return $this->companyid;
    }

    /**
     * Return the resolved base URL for this institution.
     *
     * @return string
     */
    public function get_baseurl(): string {
        return $this->baseurl;
    }

    /**
     * Check if API Base URL is configured.
     *
     * @return bool
     */
    public function is_configured(): bool {
        return !empty($this->baseurl);
    }

    /**
     * Test connection to the institution's ERP API.
     *
     * @return array Array containing 'success' => bool and 'message' => string.
     */
    public function test_connection(): array {
        if (!$this->is_configured()) {
            return [
                'success' => false,
                'message' => get_string('apiurl_desc', 'local_erpsynch') . ' (API URL is empty)',
            ];
        }

        // Send a ping/health request to the institution's session endpoint.
        $response = $this->get($this->sessionendpoint);
        if ($response['success']) {
            return [
                'success' => true,
                'message' => get_string('status_connected', 'local_erpsynch'),
                'data'    => $response['data'],
            ];
        } else {
            return [
                'success' => false,
                'message' => get_string('status_disconnected', 'local_erpsynch') . ': ' . $response['error'],
            ];
        }
    }

    /**
     * Perform a GET request to the ERP REST API.
     *
     * @param string $endpoint Relative API endpoint (e.g., 'courses/getstudents')
     * @param array  $params   Query parameters
     * @return array Standard response format array.
     */
    public function get(string $endpoint, array $params = []): array {
        $url = $this->baseurl . ltrim($endpoint, '/');
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $this->execute('GET', $url);
    }

    /**
     * Perform a POST request to the ERP REST API.
     *
     * @param string $endpoint Relative API endpoint
     * @param array  $payload  Data payload to be JSON-encoded
     * @return array Standard response format array.
     */
    public function post(string $endpoint, array $payload = []): array {
        $url = $this->baseurl . ltrim($endpoint, '/');
        return $this->execute('POST', $url, $payload);
    }

    /**
     * Execute cURL request.
     *
     * @param string     $method  HTTP method ('GET', 'POST', etc.)
     * @param string     $url     Full URL
     * @param array|null $payload Data payload for POST
     * @return array ['success' => bool, 'data' => mixed, 'error' => string, 'code' => int]
     */
    private function execute(string $method, string $url, array $payload = null): array {
        $ch = curl_init();

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        // Attach API Key / Bearer token if present
        if (!empty($this->apikey)) {
            $headers[] = 'Authorization: Bearer ' . $this->apikey;
            $headers[] = 'X-API-Key: ' . $this->apikey;
        }

        // Attach Basic Auth if username and password are provided
        if (!empty($this->username) && !empty($this->password)) {
            curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($ch, CURLOPT_USERPWD, $this->username . ':' . $this->password);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if (!$this->sslverify) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        } else {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        }

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($payload !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            }
        }

        if ($this->debugmode) {
            debugging("local_erpsynch cURL Request [$method] to URL: $url", DEBUG_DEVELOPER);
        }

        $raw_response = curl_exec($ch);
        $http_code    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error   = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            if ($this->debugmode) {
                debugging("local_erpsynch cURL Error: $curl_error", DEBUG_DEVELOPER);
            }
            return [
                'success' => false,
                'data'    => null,
                'error'   => "cURL Error: $curl_error",
                'code'    => $http_code,
            ];
        }

        $decoded = json_decode($raw_response);

        if ($http_code < 200 || $http_code >= 300) {
            $msg = "HTTP Error $http_code";
            if ($decoded && isset($decoded->message)) {
                $msg .= ": " . $decoded->message;
            }
            return [
                'success' => false,
                'data'    => $decoded,
                'error'   => $msg,
                'code'    => $http_code,
            ];
        }

        return [
            'success' => true,
            'data'    => $decoded,
            'error'   => null,
            'code'    => $http_code,
        ];
    }
}
