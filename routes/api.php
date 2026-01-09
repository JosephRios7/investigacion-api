<?php

use App\Http\Controllers\ArticleCertificateController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArticleObservationController;
use App\Http\Controllers\ArticleUploadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookCertificateController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookObservationController;
use App\Http\Controllers\BookUploadController;
use App\Http\Controllers\DepartamentController;
use App\Http\Controllers\LeaderController;
use App\Http\Controllers\ManuscriptCertificateController;
use App\Http\Controllers\ManuscriptController;
use App\Http\Controllers\ManuscriptEvaluationController;
use App\Http\Controllers\ManuscriptObservationController;
use App\Http\Controllers\ManuscriptUploadController;
use App\Http\Controllers\ModeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\StateController;
use App\Http\Controllers\ResearchArticleController;
use App\Http\Controllers\ResearchArticleAdvanceController;
use App\Http\Controllers\ResearchArticleClosingController;
use App\Http\Controllers\ResearchArticleClosureController;
use App\Http\Controllers\ResearchArticleProductController;
use App\Http\Controllers\ResearchArticleUploadDocController;
use App\Http\Controllers\ResearchCertificateController;
use App\Http\Controllers\ResearchObservationController;
use App\Http\Controllers\ScientificProductionCertificateController;
use App\Models\Article;
use App\Models\Manuscript;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });


// Route::resource('auth', AuthController::class);

Route::post('auth', [AuthController::class, 'store']);
Route::get('/research/download/{id}', [ResearchArticleUploadDocController::class, 'show']);
Route::get('/research_article_products/download/{id}', [ResearchArticleProductController::class, 'show']);

Route::prefix('books')->group(function () {
    // GET: Descargar un documento
    Route::get('documents/{id}/download', [BookUploadController::class, 'download']);
});

// Ruta para mostrar o descargar el archivo de cierre por research_article_id
Route::get('/research/closure/{research_article_id}', [ResearchArticleClosureController::class, 'show']);
// Descargar un archivo específico de articulo
Route::get('/article-uploads/download/{id}', [ArticleUploadController::class, 'download'])->name('article-uploads.download');
// descargar un archivo certificado
Route::get('/book/certificates/download/{bookId}/{userId}', [BookCertificateController::class, 'downloadCertificate']);
// descargar un archivo certificado articulo
Route::get('/article/certificates/download/{bookId}/{userId}', [ArticleCertificateController::class, 'downloadCertificate']);
// Descargar un manuscrito documento por su ID
Route::get('/manuscript-uploads/download/{id}', [ManuscriptUploadController::class, 'download']);
// Descargar un certificado en PDF de manuscript
// GET /api/manuscript/certificates/download/{manuscript_id}/{user_id}
Route::get('manuscript/certificates/download/{manuscript_id}/{user_id}', [ManuscriptCertificateController::class, 'downloadCertificate']);

Route::group(['middleware' => ['auth:api']], function () {

    Route::get('leaders', [LeaderController::class, 'index']);
    Route::get('leaders/{id}', [LeaderController::class, 'show']);
    Route::put('leaders/{id}', [LeaderController::class, 'update']);

    Route::get('/production/certificate-data/{user_id}', [ScientificProductionCertificateController::class, 'getProductionCertificateData']);

    Route::put('/user/profile', [UserController::class, 'updateProfile']);

    Route::delete('auth', [AuthController::class, 'destroy']);
    Route::resource('user', UserController::class);
    Route::resource('role', RoleController::class);
    Route::resource('state', StateController::class);
    Route::resource('departament', DepartamentController::class);
    Route::resource('mode', ModeController::class);
    Route::get('/book/search', [BookController::class, 'search']);
    // Buscar artículos con filtros
    Route::get('/article/search', [ArticleController::class, 'search']);
    Route::resource('book', BookController::class);
    Route::put('/book/{id}', [BookController::class, 'update']);



    //book upload files
    Route::prefix('books')->group(function () {
        Route::post('/{id}/validate', [BookController::class, 'validateBook']);
        // GET: Listar documentos de un Book
        Route::get('{bookId}/documents', [BookUploadController::class, 'getDocuments']);

        // // GET: Descargar un documento
        // Route::get('documents/{id}/download', [BookUploadController::class, 'download']);

        // DELETE: Eliminar un documento
        Route::delete('documents/{id}', [BookUploadController::class, 'destroy']);

        // POST o PUT: Reemplazar archivo
        Route::post('documents/{id}/replace', [BookUploadController::class, 'replaceFile']);
    });

    /// articles
    Route::prefix('article')->group(function () {
        Route::post('/{id}/validate', [ArticleController::class, 'validateArticle']);

        // Listar todos los artículos activos
        Route::get('/', [ArticleController::class, 'index'])->name('articles.index');

        // Mostrar un artículo específico
        Route::get('/{id}', [ArticleController::class, 'show'])->name('articles.show');



        // Crear un nuevo artículo
        Route::post('/', [ArticleController::class, 'store'])->name('articles.store');

        // Actualizar un artículo existente
        Route::put('/{id}', [ArticleController::class, 'update'])->name('articles.update');

        // Marcar un artículo como eliminado
        Route::delete('/{id}', [ArticleController::class, 'destroy'])->name('articles.destroy');

        // Actualizar el estado de publicación del artículo
        Route::put('/{id}/update-status', [ArticleController::class, 'updateStatus'])->name('articles.updateStatus');

        // Subir el comprobante de pago
        Route::post('/{id}/upload-proof-payment', [ArticleController::class, 'uploadProofPayment'])->name('articles.uploadProofPayment');
    });

    Route::get('/article/{book_id}/certificate-data/{user_id}', [ArticleCertificateController::class, 'getCertificateData']);
    Route::post('/article/certificates', [ArticleCertificateController::class, 'uploadCertificate']);
    Route::get('/article/certificates/exist/{bookId}/{userId}', [ArticleCertificateController::class, 'certificateExists']);

    Route::prefix('article-uploads')->group(function () {
        // Obtener documentos (uploads) asociados a un artículo específico
        Route::get('/{articleId}', [ArticleUploadController::class, 'getDocuments'])->name('article-uploads.getDocuments');

        // Eliminar (lógicamente) un archivo
        Route::delete('/{id}', [ArticleUploadController::class, 'destroy'])->name('article-uploads.destroy');

        // Reemplazar un archivo existente
        Route::post('/replace/{id}', [ArticleUploadController::class, 'replaceFile'])->name('article-uploads.replaceFile');
    });

    Route::get('/research/search', [ResearchArticleController::class, 'search']);


    Route::resource('research', ResearchArticleController::class);

    Route::resource('research/advance', ResearchArticleAdvanceController::class);
    Route::resource('research/closing', ResearchArticleClosingController::class);
    Route::resource('research/upload', ResearchArticleUploadDocController::class);

    // Nuevas rutas
    Route::post('/research/storeBySecretary', [ResearchArticleController::class, 'storeBySecretary']);
    // Route::get('/user/{id}', [UserController::class, 'show']);
    //completar usuario actual para director
    Route::get('/user/{id}/person', [UserController::class, 'getPersonData']);

    //buscar persona por dni
    Route::get('/person/dni/{dni}', [UserController::class, 'getPersonDataByDNI']);




    //elimnar research
    Route::delete('/research/{id}', [ResearchArticleController::class, 'destroy']);
    // actualizar research
    Route::put('/research/{id}', [ResearchArticleController::class, 'update']);
    // obtener articulo
    Route::get('/research/{id}', [ResearchArticleController::class, 'show']);

    // obtener miembros de investigacion 
    Route::get('/research/{id}/members', [ResearchArticleController::class, 'getResearchMembers']);



    //archivos
    Route::post('/research/upload', [ResearchArticleUploadDocController::class, 'store']); // Subir
    Route::get('/research/{researchArticleId}/user/{userId}/documents', [ResearchArticleUploadDocController::class, 'getDocumentsByUser']);
    Route::delete('/research/uploads/{id}/delete', [ResearchArticleUploadDocController::class, 'destroy']);


    //observaciones ResearchArticle
    Route::prefix('research/{research_article_id}/observations')->group(function () {
        Route::get('/', [ResearchObservationController::class, 'index']);
        Route::post('/', [ResearchObservationController::class, 'store']);
    });
    Route::prefix('/research/observations')->group(function () {
        Route::put('{id}', [ResearchObservationController::class, 'update']);
        Route::delete('{id}', [ResearchObservationController::class, 'destroy']);
    });

    //observaciones articulo
    Route::prefix('article/{article_id}/observations')->group(function () {
        Route::get('/', [ArticleObservationController::class, 'index']);
        Route::post('/', [ArticleObservationController::class, 'store']);
    });
    Route::prefix('/article/observations')->group(function () {
        Route::put('{id}', [ArticleObservationController::class, 'update']);
        Route::delete('{id}', [ArticleObservationController::class, 'destroy']);
    });

    //observaciones book
    Route::prefix('book/{article_id}/observations')->group(function () {
        Route::get('/', [BookObservationController::class, 'index']);
        Route::post('/', [BookObservationController::class, 'store']);
    });
    Route::prefix('/book/observations')->group(function () {
        Route::put('{id}', [BookObservationController::class, 'update']);
        Route::delete('{id}', [BookObservationController::class, 'destroy']);
    });

    //observaciones Manuscript
    Route::prefix('manuscript/{article_id}/observations')->group(function () {
        Route::get('/', [ManuscriptObservationController::class, 'index']);
        Route::post('/', [ManuscriptObservationController::class, 'store']);
    });
    Route::prefix('/manuscript/observations')->group(function () {
        Route::put('{id}', [ManuscriptObservationController::class, 'update']);
        Route::delete('{id}', [ManuscriptObservationController::class, 'destroy']);
    });

    // Evaluaciones de Manuscript
    Route::prefix('manuscript/{manuscript_id}/evaluations')->group(function () {
        Route::get('/', [ManuscriptEvaluationController::class, 'index']);  // Listar evaluaciones de un artículo
        Route::post('/', [ManuscriptEvaluationController::class, 'store']); // Crear nueva evaluación
    });

    Route::prefix('manuscript/evaluations')->group(function () {
        Route::get('{id}', [ManuscriptEvaluationController::class, 'show']);   // Ver una evaluación
        Route::put('{id}', [ManuscriptEvaluationController::class, 'update']); // Editar evaluación
        Route::delete('{id}', [ManuscriptEvaluationController::class, 'destroy']); // Eliminar evaluación
    });


    //generdar pdf
    Route::get('/research/{research_article_id}/certificate-data/{user_id}', [ResearchCertificateController::class, 'getCertificateData']);


    // BOOK
    //edit user

    Route::put('/book/{id}/status', [BookController::class, 'updateStatus']);
    Route::post('/book/{id}/publish', [BookController::class, 'uploadProofPayment']);

    Route::get('/book/{book_id}/certificate-data/{user_id}', [BookCertificateController::class, 'getCertificateData']);
    Route::post('/book/certificates', [BookCertificateController::class, 'uploadCertificate']);
    Route::get('/book/certificates/exist/{bookId}/{userId}', [BookCertificateController::class, 'certificateExists']);


    Route::prefix('research')->group(function () {
        // Ruta para subir o actualizar el archivo de cierre
        Route::post('/closure', [ResearchArticleClosureController::class, 'store']);


        // Ruta para eliminar (lógica) el archivo de cierre por research_article_id
        Route::delete('/closure/{research_article_id}', [ResearchArticleClosureController::class, 'destroy']);
        Route::put('/{researchArticleId}/impact', [ResearchArticleController::class, 'updateImpact']);
        Route::put('/{researchArticleId}/total_budget', [ResearchArticleController::class, 'updateTotalBudget']);
    });

    Route::get('research_article_products/{researchArticleId}', [ResearchArticleProductController::class, 'getProducts']);
    Route::post('research_article_products/{productId}/file', [ResearchArticleProductController::class, 'updateProductFile']);
    Route::post('research_article_products/{productId}/validate', [ResearchArticleProductController::class, 'validateProduct']);


    //manuscript
    Route::prefix('manuscript')->group(function () {
        Route::post('/{id}/validate', [ManuscriptController::class, 'validateManuscript']);
        // Listar todos los manuscritos
        Route::get('/', [ManuscriptController::class, 'index']);

        // Buscar manuscritos con filtros (por ejemplo, por título o estado)
        Route::get('/search', [ManuscriptController::class, 'search']);

        // Obtener un manuscrito por su ID
        Route::get('/{id}', [ManuscriptController::class, 'show']);

        // Crear un nuevo manuscrito
        Route::post('/', [ManuscriptController::class, 'store']);

        // Actualizar un manuscrito existente
        Route::put('/{id}', [ManuscriptController::class, 'update']);

        // Eliminar (o marcar como eliminado) un manuscrito
        Route::delete('/{id}', [ManuscriptController::class, 'destroy']);

        // Actualizar solo el estado de publicación del manuscrito
        Route::put('/{id}/update-status', [ManuscriptController::class, 'updateStatus']);

        // Subir proof_payment y cambiar el estado a "pagado"
        Route::post('/{id}/upload-proof-payment', [ManuscriptController::class, 'uploadProofPayment']);
        //nota y observacion
        Route::put('/{id}/update-qualification', [ManuscriptController::class, 'updateQualification']);
    });
    Route::prefix('manuscript')->group(function () {
        // Obtener los datos para el certificado de un manuscrito
        // GET /api/manuscript/{manuscript_id}/certificate-data/{user_id}
        Route::get('{manuscript_id}/certificate-data/{user_id}', [ManuscriptCertificateController::class, 'getCertificateData']);

        // Crear o actualizar un certificado
        // POST /api/manuscript/certificates
        Route::post('certificates', [ManuscriptCertificateController::class, 'uploadCertificate']);

        // Verificar si existe un certificado para un manuscrito y usuario
        // GET /api/manuscript/certificates/exist/{manuscript_id}/{user_id}
        Route::get('certificates/exist/{manuscript_id}/{user_id}', [ManuscriptCertificateController::class, 'certificateExists']);
    });

    Route::prefix('manuscript-uploads')->group(function () {
        // Obtener documentos asociados a un manuscrito
        Route::get('/{manuscriptId}', [ManuscriptUploadController::class, 'getDocuments']);

        // Eliminar (lógicamente) un documento
        Route::delete('/{id}', [ManuscriptUploadController::class, 'destroy']);

        // Reemplazar un documento existente
        Route::post('/replace/{id}', [ManuscriptUploadController::class, 'replaceFile']);
    });


    // notificaciones
    //=================================================================
    Route::get('/notifications', [NotificationController::class, 'index']);

    Route::post('/notifications/read', [NotificationController::class, 'markNotificationsAsRead']);

    // Route::resource('linkagecall', LinkageCallController::class);
});
