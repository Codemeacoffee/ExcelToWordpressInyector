<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Shared\Date;

class CourseProcessorService
{

    public function process(array $course, string $targetWeb, CourseErrorManagerService $errorManager): array|false
    {
        $requiredIndexes = range(0, 25);

        foreach ($requiredIndexes as $index) {
            if (!array_key_exists($index, $course)) return false;
        }

        $name = trim($course[0]);
        $crmCode = trim($course[1]);
        $scheduleDays = trim($course[2]);
        $scheduleHours = trim($course[3]);
        $duration = trim($course[4]);
        $startDate = trim($course[5]);
        $endDate = trim($course[6]);
        $themes = trim($course[7]);
        $professionalOuts = trim($course[8]);
        $objective = trim($course[9]);
        $requirements = trim($course[10]);
        $coursePdf = trim($course[11]);
        $fctHours = trim($course[12]);
        $professionalFamily = trim($course[13]);
        $mode = trim($course[14]);
        $employmentStatuses = trim($course[15]);
        $center = trim($course[16]);
        $location = trim($course[17]);
        $trainingType = trim($course[18]);
        $imageName = trim($course[19]);
        $phone = trim($course[20]);
        $whatsapp = trim($course[21]);
        $email = trim($course[22]);
        $financing = trim($course[23]);
        $scholarships = trim($course[24]);
        $webs = trim($course[25]);

        if (
            strlen($name) > 0 && strlen($crmCode) > 0 && strlen($scheduleDays) > 0 && strlen($scheduleHours) > 0 &&
            strlen($duration) > 0 && strlen($startDate) > 0 && strlen($endDate) > 0 &&
            strlen($themes) > 0 && strlen($objective) > 0 && strlen($requirements) > 0 &&
            strlen($professionalFamily) > 0 && strlen($mode) > 0 && strlen($employmentStatuses) > 0 &&
            strlen($center) > 0 && strlen($location) > 0 && strlen($trainingType) > 0 &&
            strlen($phone) > 0 && strlen($whatsapp) > 0 && strlen($email) > 0 && strlen($financing) > 0
        ) {
            if($webs == 'AFS y GrupoAFS'){
                if($targetWeb != 'afs' & $targetWeb != 'grupoafs') return false;
            }else if($webs == 'Aula y GrupoAFS'){
                if($targetWeb != 'aula' & $targetWeb != 'grupoafs') return false;
            }else {
                $errorManager->addError(
                    $crmCode." => Error en el campo WEBS. \n",
                    $trainingType);

                return false;
            }

            $endDateTimestamp = Date::excelToDateTimeObject(intval($endDate))->getTimestamp();

            if(time() > $endDateTimestamp) return false;

            $parsedThemes = array();
            $parsedProfessionalOuts = array();

            foreach (preg_split('/\\n|\\r\\n?/', $themes) as $item) {
                if (strlen($item) > 0) {
                    $parsedThemes[] = ['field_63bd5b84b4b09' => $item];
                }
            }

            foreach (preg_split('/\\n|\\r\\n?/', $professionalOuts) as $item) {
                if (strlen($item) > 0) {
                    $parsedProfessionalOuts[] = ['field_63bd5c77bc622' => $item];
                }
            }

            return [
                'nombre' => $name,
                'codigo_crm' => $crmCode,
                'horario_dias' => $scheduleDays,
                'horario_horas' => $scheduleHours,
                'duracion' => $duration,
                'fecha_inicio' => $startDate,
                'tematica' => $parsedThemes,
                'salidas_profesionales' => $parsedProfessionalOuts,
                'objetivo' => $objective,
                'requisitos' => $requirements,
                'ficha_curso_pdf' => ['name' => $coursePdf],
                'fct_horas' => $fctHours,
                'familia_profesional' => $this->parseProfessionalFamily($professionalFamily, $targetWeb),
                'modalidad' => $this->parseMode($mode),
                'estados_empleo' => $this->parseEmploymentStatus($employmentStatuses, $targetWeb),
                'centro' => $this->parseCenter($center),
                'ubicacion' => $this->parseLocation($location),
                'tipo_formacion' => $this->parseType($trainingType, $targetWeb, $webs),
                'imagen' => ['name' => $imageName],
                'telefono' => $phone,
                'whatsapp' => $whatsapp,
                'email' => $email,
                'financiacion' => $financing,
                'becas' => $scholarships
            ];
        }else{
            if(strlen($crmCode) > 0) $crmCodeText = $crmCode." => Falta uno de los campos requeridos. \n";
            else $crmCodeText = "Falta el Código del CRM. \n";

            $errorManager->addError(
                $crmCodeText,
                $trainingType);
            return false;
        }
    }

    protected function parseProfessionalFamily($professionalFamilies, $web): array
    {
        $parsedProfessionalFamilies = array();

        foreach (preg_split('/\n|\r\n?/', $professionalFamilies) as $current){
            switch ($current){
                case 'Administración y gestión':
                    $parsedProfessionalFamilies[] = 5;
                    break;
                case 'Artes gráficas':
                    $parsedProfessionalFamilies[] = 241;
                    break;
                case 'Comercio y marketing':
                    $parsedProfessionalFamilies[] = 3;
                    break;
                case 'Fabricación mecánica':
                    $parsedProfessionalFamilies[] = 7;
                    break;
                case 'Formación complementaria':
                    $parsedProfessionalFamilies[] = 414;
                    break;
                case 'Hostelería y turismo':
                    $parsedProfessionalFamilies[] = 2;
                    break;
                case 'Imagen personal':
                    if($web == 'afs') $parsedProfessionalFamilies[] = 258;
                    else if ($web == 'aula') $parsedProfessionalFamilies[] = 418;
                    else $parsedProfessionalFamilies[] = 445;
                    break;
                case 'Informática y comunicaciones':
                    $parsedProfessionalFamilies[] = 6;
                    break;
                case 'Sanidad':
                    $parsedProfessionalFamilies[] = 242;
                    break;
                case 'Seguridad y medio ambiente':
                    $parsedProfessionalFamilies[] = 8;
                    break;
                case 'Servicios socioculturales y a la comunidad':
                    $parsedProfessionalFamilies[] = 4;
                    break;
                case 'Transformación digital':
                    if($web == 'grupoafs') $parsedProfessionalFamilies[] = 451;
                    else $parsedProfessionalFamilies[] = 424;
                    break;
            }
        }
        return $parsedProfessionalFamilies;
    }

    protected function parseMode($mode): array
    {
        $parsedModes = array();

        foreach (preg_split('/\n|\r\n?/', $mode) as $current){
            switch ($current){
                case 'Online':
                    $parsedModes[] = 20;
                    break;
                case 'Presencial':
                    $parsedModes[] = 21;
                    break;
            }
        }
        return $parsedModes;
    }

    protected function parseEmploymentStatus($status, $web): array
    {
        $parsedStatuses = array();

        foreach (preg_split('/\n|\r\n?/', $status) as $current){
            switch ($current){
                case 'Personas ocupadas':
                    $parsedStatuses[] = 19;
                    break;
                case 'Personas desempleadas':
                    $parsedStatuses[] = 18;
                    break;
                case 'Personas en puestos de responsabilidad':
                    if($web == 'grupoafs') $parsedStatuses[] = 447;
                    else $parsedStatuses[] = 421;
                    break;
            }
        }
        return $parsedStatuses;
    }

    protected function parseCenter($center): array
    {
        $parsedCenters = array();

        foreach (preg_split('/\n|\r\n?/', $center) as $current){
            switch ($current){
                case 'AFS Carrizal':
                    $parsedCenters[] = 30;
                    break;
                case 'AFS Santa Cruz':
                    $parsedCenters[] = 29;
                    break;
                case 'AULA Carrizal':
                    $parsedCenters[] = 31;
                    break;
                case 'AULA Tamaraceite':
                    $parsedCenters[] = 32;
                    break;
                case 'AULA La Laguna':
                    $parsedCenters[] = 33;
                    break;
                case 'Península':
                    $parsedCenters[] = 37;
                    break;
            }
        }
        return $parsedCenters;
    }

    protected function parseLocation($location): array
    {
        $location = strtolower($location);

        $parsedLocations = array();

        $accepted_values = [
            [
                'location' => 'gran canaria',
                'id' => 23
            ],
            [
                'location' => 'tenerife',
                'id' => 22
            ],
            [
                'location' => 'fuerteventura',
                'id' => 26
            ],
            [
                'location' => 'lanzarote',
                'id' => 27
            ],
            [
                'location' => 'palma',
                'id' => 24
            ],
            [
                'location' => 'gomera',
                'id' => 28
            ],
            [
                'location' => 'hierro',
                'id' => 25
            ],
            [
                'location' => 'península',
                'id' => 38
            ],
            [
                'location' => 'peninsula',
                'id' => 38
            ],
        ];

        foreach ($accepted_values as $value){
            if(str_contains($location, $value['location']))  $parsedLocations[] = $value['id'];
        }
        return $parsedLocations;
    }

    protected function parseType($location, $web, $webs): array
    {
        $parsedLocations = array();

        foreach (preg_split('/\n|\r\n?/', $location) as $current){
            switch ($current){
                case 'Desempleados (Acción formativa)':
                    if($web == 'afs') $parsedLocations[] = 417;
                    else if ($web == 'aula') $parsedLocations[] = 416;
                    else{
                        if($webs == 'AFS y GrupoAFS') $parsedLocations[] = 439;
                        else $parsedLocations[] = 440;
                    }
                    break;
                case 'Desempleados (Certificado profesional)':
                    if($web == 'grupoafs'){
                        if($webs == 'AFS y GrupoAFS') $parsedLocations[] = 251;
                        else $parsedLocations[] = 250;
                    }else $parsedLocations[] = 251;
                    break;
                case 'Ocupados (Acción formativa)':
                    if($web == 'afs') $parsedLocations[] = 253;
                    else if ($web == 'aula') $parsedLocations[] = 252;
                    else{
                        if($webs == 'AFS y GrupoAFS') $parsedLocations[] = 252;
                        else $parsedLocations[] = 436;
                    }
                    break;
                case 'Ocupados (Certificado profesional)':
                    if($web == 'afs') $parsedLocations[] = 252;
                    else if ($web == 'aula') $parsedLocations[] = 253;
                    else{
                        if($webs == 'AFS y GrupoAFS') $parsedLocations[] = 416;
                        else $parsedLocations[] = 253;
                    }
                    break;
                case 'Línea 1':
                    if($web == 'afs') $parsedLocations[] = 416;
                    else if ($web == 'aula') $parsedLocations[] = 415;
                    else{
                        if($webs == 'AFS y GrupoAFS') $parsedLocations[] = 437;
                        else $parsedLocations[] = 438;
                    }
                    break;
                case 'Línea 3':
                    if($web == 'grupoafs'){
                        if($webs == 'AFS y GrupoAFS') $parsedLocations[] = 449;
                        else $parsedLocations[] = 450;
                    }else $parsedLocations[] = 423;
                    break;
                case 'Cataluña':
                    if($web == 'afs') $parsedLocations[] = 257;
                    else if ($web == 'aula') $parsedLocations[] = 250;
                    else{
                        if($webs == 'AFS y GrupoAFS') $parsedLocations[] = 443;
                        else $parsedLocations[] = 444;
                    }
                    break;
                case 'EOI':
                    if($web == 'grupoafs') $parsedLocations[] = 448;
                    else $parsedLocations[] = 422;
                    break;
                case 'Gancho':
                    if($web == 'grupoafs') $parsedLocations[] = 446;
                    else $parsedLocations[] = 419;
                    break;
                case 'SEPE':
                    if($web == 'grupoafs') $parsedLocations[] = 452;
                    else $parsedLocations[] = 425;
                    break;
            }
        }
        return $parsedLocations;
    }
}
