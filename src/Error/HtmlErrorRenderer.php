<?php

declare(strict_types=1);

namespace Everfrost\Silverweave\Error;

use Everfrost\Silverweave\Http\Response;

final class HtmlErrorRenderer implements ErrorRendererInterface
{
    public function render(ErrorDetails $error): Response
    {
        $heading = sprintf('%d %s', $error->status(), self::escape($error->message()));

        $body = '<!doctype html>'
        . '<html lang="en">'
        . '<head>'
        . '<meta charset="utf-8">'
        . '<title>' . $heading . '</title>'
        . '</head>'
        . '<body>'
        . '<h1>' . $heading . '</h1>';

        if ($error->debugDetails() !== []) {
            $body .= '<dl>';

            foreach ($error->debugDetails() as $name => $value) {
                $body .= '<dt>' . self::escape($name) . '</dt><dd><pre>' . self::escape($value) .'</pre></dd>';
            }

            $body .= '</dl>';
        }

        $body .= '</body></html>';

        $response = Response::html($body, $error->status());

        foreach ($error->headers() as $name => $value) {
            $response = $response->withHeader($name, $value);
        }

        return $response;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
