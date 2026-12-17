<?php

/*
 * This file is part of the "deployer-tools" Composer package.
 *
 * (c) Konrad Michalik <km@move-elevator.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Deployer;

use Deployer\Utility\Httpie;
use Throwable;

task('msteams:notify', static function () {
    sendMessage(get('msteams_text'), get('msteams_color'));
})->desc('Send ms teams notification');

/**
 * @param string $message message to be displayed in MS Teams
 * @param string $color   Highlight color. Not in use with webhook v2.
 *
 * @return bool false if the message could not be sent, a warning tells why
 */
function sendMessage(string $message = '', string $color = ''): bool
{
    if (!empty(getenv('DEPLOYER_CONFIG_NOTIFICATION_MUTE'))) {
        debug('skipping notification because of DEPLOYER_CONFIG_NOTIFICATION_MUTE environment variable');

        return true;
    }

    $msTeamsWebhook = get('msteams_webhook') ?: getenv('DEPLOYER_CONFIG_NOTIFICATION_MSTEAMS_WEBHOOK');
    if (!$msTeamsWebhook) {
        warning('Missing MS Teams webhook for notification task. Use "msteams_webhook" deployer configuration or "DEPLOYER_CONFIG_NOTIFICATION_MSTEAMS_WEBHOOK" environment variable to define the necessary webhook url.');

        return false;
    }

    if (has('msteams_webhook_version') && 2 == get('msteams_webhook_version')) {
        // Make it possible to define entirely customized messages and only use the simple card as a fallback.
        if (has('msteams_request_body')) {
            $body = get('msteams_request_body');
        } else {
            $body = json_encode([
                'type' => 'message',
                'attachments' => [
                    [
                        'contentType' => 'application/vnd.microsoft.card.adaptive',
                        'content' => [
                            '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
                            'type' => 'AdaptiveCard',
                            'version' => '1.4',
                            'msTeams' => [
                                'width' => 'full',
                            ],
                            'body' => [
                                [
                                    'type' => 'TextBlock',
                                    'text' => $message,
                                    'size' => 'medium',
                                    'wrap' => true,
                                ],
                            ],
                        ],
                    ],
                ],
            ], \JSON_UNESCAPED_SLASHES);
        }
    } else {
        $body = json_encode([
            'themeColor' => $color,
            'text' => $message,
        ]);
    }

    $curlTimeout = getenv('DEPLOYER_CONFIG_NOTIFICATION_MSTEAMS_TIMEOUT') ?: 10;
    // a notification must not fail the deployment, callers that depend on it check the result
    try {
        $response = Httpie::post($msTeamsWebhook)
            ->setopt(\CURLOPT_TIMEOUT, $curlTimeout)
            ->header('Content-Type', 'application/json')
            ->body($body)
            ->send($info);
    } catch (Throwable $exception) {
        warning('Could not send the MS Teams notification: '.$exception->getMessage());

        return false;
    }

    if (($info['http_code'] ?? 0) >= 400) {
        $reason = trim(mb_substr($response->body(), 0, 500));
        warning('MS Teams rejected the notification with HTTP '.$info['http_code'].('' !== $reason ? ': '.$reason : ''));

        return false;
    }

    return true;
}
