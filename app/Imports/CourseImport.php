<?php

namespace App\Imports;

use App\Jobs\ProcessCourseJob;
use App\Services\CourseErrorManagerService;
use App\Services\CourseProcessorService;
use App\Services\SharepointService;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Row;
use App\Models\Course;

class CourseImport implements onEachRow, WithChunkReading
{
    use Importable;

    protected int $chunkSize;
    protected string $targetWeb;
    protected string $websiteUrl;
    protected string $sharepointImagesDirectory;
    protected string $sharepointSheetsDirectory;
    protected SharepointService $sharepointService;
    protected CourseErrorManagerService $errorManager;

    public function __construct(
        int $chunkSize,
        string $targetWeb,
        string $sharepointImagesDirectory,
        string $sharepointSheetsDirectory,
        SharepointService $sharepointService,
        CourseErrorManagerService $errorManager)
    {
        $this->chunkSize = $chunkSize;
        $this->targetWeb = $targetWeb;
        $this->sharepointImagesDirectory = $sharepointImagesDirectory;
        $this->sharepointSheetsDirectory = $sharepointSheetsDirectory;
        $this->sharepointService = $sharepointService;
        $this->errorManager = $errorManager;
        $this->websiteUrl = match ($targetWeb) {
            'afs' => "https://afsformacion.com",
            'aula' => "https://www.aulaformacionsuperior.com",
            default => "https://www.grupoafs.com",
        };
    }

    public function onRow(Row $row)
    {
        $courseProcessor = new CourseProcessorService();

        $parsedCourse = $courseProcessor->process($row->toArray(), $this->targetWeb, $this->errorManager);

        if($parsedCourse) ProcessCourseJob::dispatch(
            $parsedCourse,
            $this->sharepointImagesDirectory,
            $this->sharepointSheetsDirectory,
            $this->websiteUrl,
            $this->sharepointService
        );
    }

    public function model(array $row): Course
    {
        return new Course([
            'nombre' => $row[0],
            'codigo_crm' => $row[1],
            'horario_dias' => $row[2],
            'horario_horas' => $row[3],
            'duracion' => $row[4],
            'fecha_inicio' => $row[5],
            'fecha_fin' => $row[6],
            'tematica' => $row[7],
            'salidas_profesionales' => $row[8],
            'objetivo' => $row[9],
            'requisitos' => $row[10],
            'ficha_curso_pdf' => $row[11],
            'fct_horas' => $row[12],
            'familia_profesional' => $row[13],
            'modalidad' => $row[14],
            'estados_empleo' => $row[15],
            'centro' => $row[16],
            'ubicacion' => $row[17],
            'tipo_formacion' => $row[18],
            'imagen' => $row[19],
            'telefono' => $row[20],
            'whatsapp' => $row[21],
            'email' => $row[22],
            'financiacion' => $row[23],
        ]);
    }

    public function chunkSize(): int
    {
        return $this->chunkSize;
    }
}
