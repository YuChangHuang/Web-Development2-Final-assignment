<?php

namespace App\Controllers;

abstract class BaseController
{
    protected function jsonResponse($data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * JSON for data that changes when the catalogue is updated: the browser may keep a copy but must ask the
     * server every time (no-cache). The ETag lets it get a short 304 when nothing changed, so an update shows
     * at once, without a hard reload.
     */
    protected function jsonRevalidated($data): void
    {
        $body = json_encode($data);
        $etag = '"' . substr(sha1((string) $body), 0, 20) . '"';
        header('Cache-Control: no-cache');
        header('ETag: ' . $etag);
        $sent = array_map('trim', explode(',', (string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')));
        if (in_array($etag, $sent, true) || in_array('W/' . $etag, $sent, true)) {
            http_response_code(304);
            exit;
        }
        http_response_code(200);
        header('Content-Type: application/json');
        echo $body;
        exit;
    }
}
