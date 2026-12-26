<?php

namespace Naif\Saudiaddress\Exceptions;

class ApiRequestException extends SaudiAddressException
{
    /**
     * Query parameters whose values must never appear in exception messages.
     */
    protected const SENSITIVE_QUERY_PARAMETERS = ['api_key', 'PinCode', 'MobileNo'];

    /**
     * @param string $endpoint
     * @param \Throwable $previous
     * @param array $secrets Values (e.g. the API key) to redact from the message
     * @return static
     */
    public static function fromGuzzleException(string $endpoint, $previous, array $secrets = [])
    {
        return new static(
            sprintf('API request to [%s] failed: %s', $endpoint, static::redact($previous->getMessage(), $secrets)),
            (int) $previous->getCode(),
            $previous
        );
    }

    /**
     * @param string $endpoint
     * @param int $statusCode
     * @return static
     */
    public static function unexpectedStatusCode(string $endpoint, int $statusCode)
    {
        return new static(
            sprintf('API request to [%s] returned unexpected status code: %d', $endpoint, $statusCode)
        );
    }

    /**
     * Remove credentials and personal data from a message.
     *
     * Guzzle includes the full request URL (query string included) in its
     * exception messages, which would otherwise leak into logs.
     *
     * @param string $message
     * @param array $secrets
     * @return string
     */
    public static function redact(string $message, array $secrets = []): string
    {
        foreach ($secrets as $secret) {
            $secret = (string) $secret;

            if ($secret === '') {
                continue;
            }

            $message = str_replace(
                array_unique([$secret, urlencode($secret), rawurlencode($secret)]),
                '[REDACTED]',
                $message
            );
        }

        $names = implode('|', array_map(function ($name) {
            return preg_quote($name, '/');
        }, static::SENSITIVE_QUERY_PARAMETERS));

        return (string) preg_replace('/([?&](?:' . $names . ')=)[^&#\s`\'"]*/i', '$1[REDACTED]', $message);
    }
}
