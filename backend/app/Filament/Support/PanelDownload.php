<?php

namespace App\Filament\Support;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Livewire ne télécharge que des réponses en flux ou fichier : convertit les PDF générés en mémoire.
 */
class PanelDownload
{
    public static function from(Response $response, string $fileName): StreamedResponse|BinaryFileResponse
    {
        if ($response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return $response;
        }

        return new StreamedResponse(
            function () use ($response): void {
                echo $response->getContent();
            },
            $response->getStatusCode(),
            [
                'Content-Type' => $response->headers->get('Content-Type', 'application/pdf'),
                'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fileName),
            ],
        );
    }
}
