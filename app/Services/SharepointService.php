<?php

namespace App\Services;

use Office365\Runtime\Auth\ClientCredential;
use Office365\SharePoint\ClientContext;
use Office365\SharePoint\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SharepointService
{
    protected string $sharepointDirectory;
    protected ClientContext $client;

    public function __construct($sharepointDirectory)
    {
        $this->sharepointDirectory = $sharepointDirectory;
    }

    public function setClient(): void
    {
        $credentials = new ClientCredential(env('SHAREPOINT_ID'), env('SHAREPOINT_SECRET'));

        $this->client = (new ClientContext(env('SHAREPOINT_BASE_PATH')))->withCredentials($credentials);
    }

    public function downloadCourseExcel($sharepointFileName, $destinationFileName): string|false
    {
        $fileContents = $this->getSharepointFile($sharepointFileName);

        if ($fileContents === false) return false;

        Storage::put($destinationFileName, $fileContents);

        return Storage::path($destinationFileName);
    }

    public function getSharepointFile(string $sharepointFileName): string|false
    {
        try {
            return File::openBinary($this->client, $this->sharepointDirectory . $sharepointFileName);
        } catch (\Exception $e) {
            Log::error('SharePoint download error: ' . $e->getMessage());
            return false;
        }
    }
}
