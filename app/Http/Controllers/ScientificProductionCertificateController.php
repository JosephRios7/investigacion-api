<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleCertificate;
use App\Models\ArticleMember;
use App\Models\Book;
use App\Models\Leader;
use App\Models\Manuscript;
use App\Models\People;
use App\Models\User;
use App\Notifications\ArticleCertificateNotification;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

class ScientificProductionCertificateController extends Controller
{
    public function getProductionCertificateData($user_id) // Eliminar $article_id para obtener todas las publicaciones
    {
        try {
            $person = People::findOrFail($user_id);

            // Obtener todos los artículos y libros del autor
            $articles = Article::whereHas('members', function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })->where('payment', 'paid')        // Filtro de pago
                ->where('validation', 'validated') // Filtro de validación
                ->with(['members.person'])->get();

            $books = Book::whereHas('members', function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })->where('payment', 'paid')        // Filtro de pago
                ->where('validation', 'validated') // Filtro de validación
                ->with(['members.person'])->get();

            $manuscripts = Manuscript::whereHas('members', function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })->with(['members.person'])->get();


            // Procesar coautores para cada publicación
            $processedArticles = [];
            foreach ($articles as $index => $article) {
                $coauthors = $article->members
                    ->where('user_id', '!=', $user_id)
                    ->map(fn($member) => $member->person->name);

                $processedArticles[] = [
                    'nro' => $index + 1,
                    'article_title' => $article->article_title,
                    'journal_name' => $article->journal_name,
                    'issn_code' => $article->issn_code,
                    'indexed_database' => $article->indexed_database,
                    'publication_link' => $article->publication_link ?? 'CARTA DE ACEPTACIÓN',

                    'publication_date' => $article->publication_date
                        ? date('d/m/Y', strtotime($article->publication_date))
                        : 'CARTA DE ACEPTACIÓN',
                    'coauthor' => $this->formatCoauthors($coauthors)
                ];
            }

            $processedBooks = [];
            foreach ($books as $index => $book) {
                $coauthors = $book->members
                    ->where('user_id', '!=', $user_id)
                    ->map(fn($member) => $member->person->name);

                $processedBooks[] = [
                    'nro' => $index + 1,
                    'book_title'       => $book->book_title,
                    'isbn'             => $book->isbn_code ?? 'CARTA DE ACEPTACIÓN',
                    'publication_link' => $book->publication_link ?? 'CARTA DE ACEPTACIÓN',
                    'publication_date' => $book->publication_date
                        ? date('d/m/Y', strtotime($book->publication_date))
                        : 'CARTA DE ACEPTACIÓN',
                    'coauthor' => $this->formatCoauthors($coauthors)
                ];
            }
            $processedManuscripts = [];
            foreach ($manuscripts as $index => $manuscript) {
                $coauthors = $manuscript->members
                    ->where('user_id', '!=', $user_id)
                    ->map(fn($member) => $member->person->name);

                $processedManuscripts[] = [
                    'nro' => $index + 1,
                    'manuscript_title' => $manuscript->manuscript_title,
                    'coauthor' => $this->formatCoauthors($coauthors)
                ];
            }

            $leader = Leader::find(1);

            return response()->json([

                'author_name' => $person->name,
                'author_dni' => $person->dni,
                'author_email' => $person->email,

                'articles' => $processedArticles,
                'books' => $processedBooks, // Implementar similar a artículos
                'manuscripts' => $processedManuscripts,
                'issued_date' => now()->format('d/m/Y'),
                'leader'            => [
                    'short_name' => $leader ? $leader->short_name : null,
                    'long_name'  => $leader ? $leader->long_name : null,
                    'position'   => $leader ? $leader->position : null,
                ],
            ]);
        } catch (Exception $ex) {
            Log::error("❌ Error al obtener los datos: " . $ex->getMessage());
            return response()->json(['error' => 'Error al obtener los datos: ' . $ex->getMessage()], 400);
        }
    }

    private function formatCoauthors($coauthors)
    {
        if ($coauthors->count() > 1) {
            $last = $coauthors->pop();
            return $coauthors->join(', ') . ' & ' . $last;
        }
        return $coauthors->first() ?? '';
    }
}
