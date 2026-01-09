<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\ResearchArticles;
use App\Models\ResearchArticlesMembers;
use App\Models\ResearchArticlesBudgets;
use App\Models\People;
use App\Models\User;
use App\Models\Business;
use App\Models\Leader;

class ResearchCertificateController extends Controller
{
    /**
     * Generar un certificado en PDF para un miembro de un proyecto de investigación.
     */
    public function getCertificateData($research_article_id, $user_id)
    {
        try {
            // Obtener datos del proyecto y usuario
            $researchArticle = ResearchArticles::where('id', $research_article_id)
                ->firstOrFail();


            $person = People::where('id', $user_id)->first();
            $member = ResearchArticlesMembers::where('user_id', $user_id)->first();
            $totalBudget = ResearchArticlesBudgets::where('research_article_id', $research_article_id)
                ->sum('amount');

            //  Formatear fechas en formato "dd/MM/yyyy"
            $formattedStartDate = $researchArticle->date_ini ? date('d/m/Y', strtotime($researchArticle->date_ini)) : "Fecha no disponible";
            $formattedEndDate = $researchArticle->date_end ? date('d/m/Y', strtotime($researchArticle->date_end)) : "Fecha no disponible";

            //  Formatear presupuesto en el formato correcto: $ 4.685,00
            $formattedBudget = number_format($totalBudget, 2, ',', '.');

            //  Formatear la fecha de emisión
            $issuedDate = now()->format('d/m/Y');

            // Obtener los datos del leader con id 2
            $leader = Leader::find(2);

            // Formatear respuesta en JSON
            return response()->json([
                'member_name' => $person->name,
                'member_dni' => $person->dni,
                'member_email' => $person->email,
                'member_role' => $member->position ?? 'Investigador',
                'member_institution' => $person->institution ?? 'N/A',
                'research_title' => $researchArticle->name_project,
                'research_advance' => $researchArticle->advance,
                'research_code' => $researchArticle->code,
                'research_rcu' => $researchArticle->rcu,
                'research_faculty' => $researchArticle->faculty,
                'research_duration' => $researchArticle->duration,
                'research_start' => $formattedStartDate,
                'research_end' => $formattedEndDate,
                'research_budget' => '$ ' . $formattedBudget,
                // 'research_director' => $researchArticle->members->first()->user->name ?? 'Desconocido',
                'research_director'   => optional($researchArticle->members->firstWhere('position', 'Director'))->user->name ?? 'Desconocido',
                'issued_date' => $issuedDate,
                'leader'            => [
                    'short_name' => $leader ? $leader->short_name : null,
                    'long_name'  => $leader ? $leader->long_name : null,
                    'position'   => $leader ? $leader->position : null,
                ],
            ], 200);
        } catch (\Exception $ex) {
            return response()->json(['error' => 'Error al obtener los datos: ' . $ex->getMessage()], 400);
        }
    }
}
