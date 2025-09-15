<?php

namespace App\Jobs;

use App\Services\SharepointService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ProcessCourseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $parsedCourse;
    protected string $sharepointImagesDirectory;
    protected string $sharepointSheetsDirectory;
    protected string $websiteUrl;

    /**
     * Create a new job instance.
     */
    public function __construct(array $parsedCourse, string $sharepointImagesDirectory, string $sharepointSheetsDirectory, string $websiteUrl)
    {
        $this->parsedCourse = $parsedCourse;
        $this->sharepointImagesDirectory = $sharepointImagesDirectory;
        $this->sharepointSheetsDirectory = $sharepointSheetsDirectory;
        $this->websiteUrl = $websiteUrl;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $sharepointService = new SharepointService("/comun/Documentos Compartidos/02 CURSOS WEB/");
        $sharepointService->setClient();

        $courseSheet = $sharepointService->getSharepointFile($this->sharepointSheetsDirectory.'/'.$this->parsedCourse['ficha_curso_pdf']['name']);

        if(!is_string($courseSheet)) $courseSheet = "";

        $this->parsedCourse['ficha_curso_pdf']['file'] = base64_encode($courseSheet);

        $courseImage = $sharepointService->getSharepointFile($this->sharepointImagesDirectory.'/'.$this->parsedCourse['imagen']['name']);

        if(!is_string($courseImage)){
            $errorManager = Cache::get('errorManager');

            if($errorManager){
                $errorManager->addError($this->parsedCourse['codigo_crm']." => Error en el campo IMAGEN. \n", $this->parsedCourse['tipo_formacion']);

                Cache::put('errorManager', $errorManager, 86400);
            }
        }else{
            $this->parsedCourse['imagen']['file'] = base64_encode($courseImage);

            Http::timeout(120)
                ->retry(3, 1000)
                ->withHeaders(['Accept' => 'application/json',])
                ->post(
                    $this->websiteUrl.'/wp-json/course/update',
                    array_merge($this->parsedCourse, ['_secret' => env('WP_SECRET')])
                );
        }
    }
}
