<?php
namespace App\Helpers;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class HttpCache
{
    public static function withETag(Response $resp, string $etag): Response
    {
        $resp->headers->set('ETag', $etag);
        $resp->setPublic();
        $resp->headers->set('Cache-Control', 'public, max-age=60'); // tune per page
        return $resp;
    }

    public static function notModifiedIfMatches(Request $req, string $etag): ?Response
    {
        $ifNone = $req->headers->get('If-None-Match');
        if ($ifNone && trim($ifNone) === $etag) {
            $r = new Response('', 304);
            $r->headers->set('ETag', $etag);
            return $r;
        }
        return null;
    }

    public static function withLastModified(Response $resp, int $unixTime): Response
    {
        $resp->setLastModified((new \DateTime())->setTimestamp($unixTime));
        $resp->setPublic();
        return $resp;
    }

    public static function notModifiedIfUnchanged(Request $req, int $unixTime): ?Response
    {
        $since = $req->headers->get('If-Modified-Since');
        if ($since && strtotime($since) >= $unixTime) {
            return new Response('', 304);
        }
        return null;
    }
}
