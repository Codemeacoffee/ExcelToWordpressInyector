<?php

namespace App\Http\Controllers;

use App\Imports\CourseImport;
use App\Services\CourseErrorManagerService;
use App\Services\SharepointService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\JsonResponse;

class CourseUpdateController extends Controller
{

    public function update(Request $request): JsonResponse
    {
        $targetWeb = $request->input('web');

        $sharepointService = new SharepointService("/comun/Documentos Compartidos/02 CURSOS WEB/");
        $sharepointService->setClient();

        $localExcelPath = $sharepointService->downloadCourseExcel(
            "Cursos Web.xlsx",
            "courses.xlsx"
        );

        $recipientsConfig = [
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Desempleados (Acción formativa)' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Desempleados (Certificado profesional)' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Ocupados (Acción formativa)' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Ocupados (Certificado profesional)' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Cataluña' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Línea 1' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Línea 3' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'EOI' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'Gancho' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'SEPE' ],
            [ 'email' => 'marketing2@gabineteventas.com', 'type' => 'GENERAL' ],
        ];

        $errorManager = new CourseErrorManagerService($recipientsConfig);

        Cache::flush();
        Cache::put('errorManager', $errorManager, 86400);

        $import = new CourseImport(
            100,
            $targetWeb,
            "IMAGENES",
            "FICHAS",
            $sharepointService,
            $errorManager
        );

        Excel::import($import, $localExcelPath);

        return response()->json(['success' => true]);
    }

    public function notifyUpdateErrors(): void
    {
        $errorManager = Cache::get('errorManager');

        if($errorManager){
            $errors = $errorManager->getRecipientsWithErrors();

            foreach ($errors as $error){
                if(strlen($error['errors']) > 0){
                    $text = "Han sucedido los siguientes errores durante la actualización web: \n \n".$error['errors'];
                    $email = $error['email'];

                    Mail::raw($text, function ($message) use ($email) {
                        $message
                            ->to($email)
                            ->subject("Errores en la actualización web");
                    });
                }
            }
        }

        Cache::flush();
    }
}
